<?php
// Вся работа с заказами и складом. Других мест, где меняется остаток из-за заказа, нет.

// Ошибка, текст которой можно показать пользователю
class ShopException extends Exception
{
}

// Старые значения confirmed и ready сводятся к видимым этапам
function order_stage(string $status): string
{
    return ["confirmed" => "new", "ready" => "preparing"][$status] ?? $status;
}

function cart_id(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("INSERT IGNORE INTO cart (user_id) VALUES (?)");
    $stmt->execute([$userId]);

    $stmt = $pdo->prepare("SELECT id FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function cart_items(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare("
        SELECT cart_items.id AS item_id, cart_items.quantity, products.*,
               (" . PRODUCT_VISIBLE . ") AS available
        FROM cart
        JOIN cart_items ON cart_items.cart_id = cart.id
        JOIN products ON products.id = cart_items.product_id
        WHERE cart.user_id = ?
        ORDER BY cart_items.id DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Почему позицию нельзя заказать (пустая строка — можно)
function cart_item_problem(array $item): string
{
    if (!$item["available"]) {
        return "Товар больше не продаётся. Удалите его из корзины.";
    }
    if ((int)$item["stock"] < 1) {
        return "Нет в наличии. Удалите товар из корзины.";
    }
    if ((int)$item["quantity"] > (int)$item["stock"]) {
        return "На складе осталось " . (int)$item["stock"] . " шт. Уменьшите количество.";
    }
    return "";
}

function cart_total(array $items): float
{
    $total = 0.0;
    foreach ($items as $item) {
        $total += product_price($item) * (int)$item["quantity"];
    }
    return round($total, 2);
}

// Доступные интервалы на дату. Для сегодняшнего дня начавшиеся интервалы убираются.
function delivery_slots(string $date): array
{
    if ($date !== date("Y-m-d")) {
        return DELIVERY_SLOTS;
    }
    return array_values(array_filter(DELIVERY_SLOTS, fn($slot) => substr($slot, 0, 5) > date("H:i")));
}

function add_status_history(PDO $pdo, int $orderId, ?string $old, string $new, int $userId): void
{
    $pdo->prepare("
        INSERT INTO order_status_history (order_id, old_status, new_status, changed_by)
        VALUES (?, ?, ?, ?)
    ")->execute([$orderId, $old, $new, $userId]);
}

// Списание со склада. Вызывать только внутри транзакции.
function take_stock(PDO $pdo, array $quantities): void
{
    ksort($quantities); // единый порядок блокировок, чтобы не было взаимных блокировок
    $take = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

    foreach ($quantities as $productId => $quantity) {
        $take->execute([$quantity, $productId, $quantity]);

        if ($take->rowCount() !== 1) {
            $stmt = $pdo->prepare("SELECT name, stock FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            throw new ShopException(
                "Недостаточно товара «" . ($product["name"] ?? "?") . "». Доступно: " . (int)($product["stock"] ?? 0) . " шт."
            );
        }
    }
}

// Создаёт заказ из корзины: всё или ничего.
function create_order(PDO $pdo, int $userId, array $data, float $expectedTotal): int
{
    $pdo->beginTransaction();

    try {
        // Блокировка корзины: двойное нажатие кнопки не создаст второй заказ
        $stmt = $pdo->prepare("SELECT id FROM cart WHERE user_id = ? FOR UPDATE");
        $stmt->execute([$userId]);
        $cartId = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT product_id, quantity FROM cart_items WHERE cart_id = ? ORDER BY product_id FOR UPDATE");
        $stmt->execute([$cartId]);
        $quantities = array_map("intval", $stmt->fetchAll(PDO::FETCH_KEY_PAIR));

        if (!$quantities) {
            throw new ShopException("Корзина пуста.");
        }

        // Блокировка товаров: одновременные заказы ждут друг друга
        $marks = implode(",", array_fill(0, count($quantities), "?"));
        $stmt = $pdo->prepare("
            SELECT products.*, (" . PRODUCT_VISIBLE . ") AS available
            FROM products WHERE id IN ($marks) ORDER BY id FOR UPDATE
        ");
        $stmt->execute(array_keys($quantities));
        $products = $stmt->fetchAll();

        foreach ($products as &$product) {
            $product["quantity"] = $quantities[(int)$product["id"]];
            $problem = cart_item_problem($product);
            if ($problem !== "") {
                throw new ShopException("«" . $product["name"] . "»: " . $problem);
            }
        }
        unset($product);

        $total = round(cart_total($products) + DELIVERY_PRICE, 2);
        if (abs($total - $expectedTotal) >= 0.01) {
            throw new ShopException("Цены или состав корзины изменились. Новая сумма: " . money($total) . ". Проверьте заказ и подтвердите ещё раз.");
        }

        take_stock($pdo, $quantities);

        $pdo->prepare("
            INSERT INTO orders
                (user_id, customer_name, phone, email, delivery_address, delivery_date, delivery_time,
                 comment, delivery_price, total_price, payment_method, card_label, status, stock_deducted)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', 1)
        ")->execute([
            $userId, $data["customer_name"], $data["phone"], $data["email"] ?: null,
            $data["delivery_address"], $data["delivery_date"], $data["delivery_time"],
            $data["comment"], DELIVERY_PRICE, $total, $data["payment_method"], $data["card_label"],
        ]);
        $orderId = (int)$pdo->lastInsertId();

        // Снимок названия и цены на момент заказа
        $insert = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, quantity, price)
            VALUES (?, ?, ?, ?, ?)
        ");
        foreach ($products as $product) {
            $insert->execute([$orderId, $product["id"], $product["name"], $product["quantity"], product_price($product)]);
        }

        add_status_history($pdo, $orderId, null, "new", $userId);
        $pdo->prepare("DELETE FROM cart_items WHERE cart_id = ?")->execute([$cartId]);

        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Меняет статус и склад вместе. Флаг stock_deducted не даёт вернуть или списать товар дважды.
function change_order_status(PDO $pdo, int $orderId, string $newStatus, int $adminId): bool
{
    if (!isset(ORDER_STAGES[$newStatus])) {
        throw new ShopException("Неизвестный статус.");
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND deleted_at IS NULL FOR UPDATE");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new ShopException("Заказ не найден.");
        }
        if (order_stage($order["status"]) === $newStatus) {
            $pdo->commit();
            return false;
        }
        if ($order["received_at"] !== null) {
            throw new ShopException("Клиент уже подтвердил получение, статус изменить нельзя.");
        }

        $deducted = (int)$order["stock_deducted"];

        $stmt = $pdo->prepare("
            SELECT product_id, SUM(quantity) FROM order_items
            WHERE order_id = ? AND product_id IS NOT NULL
            GROUP BY product_id ORDER BY product_id
        ");
        $stmt->execute([$orderId]);
        $quantities = array_map("intval", $stmt->fetchAll(PDO::FETCH_KEY_PAIR));

        if ($newStatus === "cancelled" && $deducted) {
            $return = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            foreach ($quantities as $productId => $quantity) {
                $return->execute([$quantity, $productId]);
            }
            $deducted = 0;
        } elseif ($order["status"] === "cancelled" && !$deducted) {
            // Отменённый заказ возобновлён: товар снова нужен
            take_stock($pdo, $quantities);
            $deducted = 1;
        }

        $pdo->prepare("UPDATE orders SET status = ?, stock_deducted = ? WHERE id = ?")
            ->execute([$newStatus, $deducted, $orderId]);
        add_status_history($pdo, $orderId, $order["status"], $newStatus, $adminId);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Позиции сразу для многих заказов: [order_id => [items]]
function items_by_order(PDO $pdo, array $orderIds): array
{
    if (!$orderIds) {
        return [];
    }
    $marks = implode(",", array_fill(0, count($orderIds), "?"));
    $stmt = $pdo->prepare("
        SELECT order_items.*, reviews.id AS review_id
        FROM order_items
        LEFT JOIN reviews ON reviews.order_item_id = order_items.id
        WHERE order_items.order_id IN ($marks)
        ORDER BY order_items.id
    ");
    $stmt->execute($orderIds);

    $result = [];
    foreach ($stmt->fetchAll() as $item) {
        $result[$item["order_id"]][] = $item;
    }
    return $result;
}

function payment_label(array $order): string
{
    if ($order["payment_method"] === "cash") {
        return "Наличными курьеру";
    }
    return "Банковской картой" . ($order["card_label"] ? " (" . $order["card_label"] . ")" : "");
}

function delivery_label(array $order): string
{
    if (!$order["delivery_date"]) {
        return "Не указаны";
    }
    return date("d.m.Y", strtotime($order["delivery_date"])) . ", " . $order["delivery_time"];
}
