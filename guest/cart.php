<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

$userId = (int)$user["id"];
$cartId = cart_id($pdo, $userId);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = post("action");

    // Добавление товара: остаток на складе здесь не меняется, он списывается при заказе
    if ($action === "add") {
        $productId = post_int("product_id");
        $quantity = post_int("quantity");
        $back = preg_match('/^(home|catalog|details)\.php(\?[\w=&%.+\-]*)?$/', post("back")) ? post("back") : "cart.php";

        $stmt = $pdo->prepare("SELECT name, stock FROM products WHERE id = ? AND " . PRODUCT_VISIBLE);
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        $stmt = $pdo->prepare("SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
        $stmt->execute([$cartId, $productId]);
        $inCart = (int)$stmt->fetchColumn();

        if (!$product || $product["stock"] < 1) {
            flash("Этот товар сейчас недоступен.", "error");
        } elseif ($quantity < 1) {
            flash("Некорректное количество товара.", "error");
        } elseif ($inCart + $quantity > (int)$product["stock"]) {
            flash("Недостаточно товара на складе. Доступно: " . (int)$product["stock"] . " шт."
                . ($inCart ? " В корзине уже $inCart шт." : ""), "error");
        } else {
            $pdo->prepare("
                INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE quantity = ?
            ")->execute([$cartId, $productId, $quantity, $inCart + $quantity]);
            flash("«" . $product["name"] . "» добавлен в корзину ♡");
        }
        redirect($back);
    }

    // Изменение количества: кнопки − и + присылают step, поле — quantity
    if ($action === "update") {
        $stmt = $pdo->prepare("
            SELECT cart_items.id, cart_items.quantity, products.stock
            FROM cart_items JOIN products ON products.id = cart_items.product_id
            WHERE cart_items.id = ? AND cart_items.cart_id = ?
        ");
        $stmt->execute([post_int("item_id"), $cartId]);
        $item = $stmt->fetch();

        if ($item) {
            $step = post_int("step");
            $quantity = $step ? (int)$item["quantity"] + $step : post_int("quantity");

            // Уменьшать можно всегда, даже если на складе осталось ещё меньше
            if ($quantity < 1) {
                flash("Количество не может быть меньше 1. Чтобы убрать товар, нажмите «Удалить».", "error");
            } elseif ($quantity > (int)$item["stock"] && $quantity >= (int)$item["quantity"]) {
                flash("Недостаточно товара на складе. Доступно: " . (int)$item["stock"] . " шт.", "error");
            } else {
                $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?")->execute([$quantity, $item["id"]]);
            }
        }
    }

    if ($action === "remove") {
        $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND cart_id = ?")->execute([post_int("item_id"), $cartId]);
        flash("Товар удалён из корзины.");
    }

    redirect("cart.php");
}

$items = cart_items($pdo, $userId);
$total = cart_total($items);
$hasProblems = (bool)array_filter($items, "cart_item_problem");

$pageTitle = "Корзина";
$pageCss = ["cart"];
include "../includes/guest-header.php";
?>

<main>
    <section class="cart-section">

        <div class="cart-heading">
            <h1>Моя корзина ♡</h1>
            <p>Ваши любимые цветы уже здесь</p>
        </div>

        <div class="cart-list">
            <?php if ($items): ?>

                <?php foreach ($items as $item): ?>
                    <?php $problem = cart_item_problem($item); ?>
                    <article class="cart-item">
                        <img src="<?= e(image_url($item["image"])) ?>" alt="<?= e($item["name"]) ?>">

                        <div>
                            <h3>
                                <?php if ($item["available"]): ?>
                                    <a href="details.php?id=<?= (int)$item["id"] ?>"><?= e($item["name"]) ?></a>
                                <?php else: ?>
                                    <?= e($item["name"]) ?>
                                <?php endif; ?>
                            </h3>
                            <p>Цена: <?= price_html($item) ?></p>
                            <div class="cart-price">Сумма: <?= money(product_price($item) * $item["quantity"]) ?></div>
                            <?php if ($problem): ?>
                                <p class="cart-problem"><?= e($problem) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="cart-actions">
                            <form action="cart.php" method="POST" class="quantity-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="item_id" value="<?= (int)$item["item_id"] ?>">
                                <!-- Enter в поле нажимает первую кнопку формы, поэтому она без step -->
                                <button type="submit" class="visually-hidden" tabindex="-1">Обновить</button>
                                <button type="submit" name="step" value="-1" class="step-button" aria-label="Уменьшить"
                                    <?= $item["quantity"] <= 1 ? "disabled" : "" ?> formnovalidate>−</button>
                                <input type="number" name="quantity" value="<?= (int)$item["quantity"] ?>" min="1"
                                       max="<?= max(1, (int)$item["stock"]) ?>" aria-label="Количество" required
                                       onchange="this.form.submit()">
                                <button type="submit" name="step" value="1" class="step-button" aria-label="Увеличить"
                                    <?= $item["quantity"] >= $item["stock"] ? "disabled" : "" ?> formnovalidate>+</button>
                            </form>
                            <form action="cart.php" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="item_id" value="<?= (int)$item["item_id"] ?>">
                                <button type="submit" class="small-button remove-button">Удалить</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>

                <div class="cart-summary">
                    <p>Товары: <?= money($total) ?></p>
                    <p>Доставка: <?= DELIVERY_PRICE > 0 ? money(DELIVERY_PRICE) : "бесплатно" ?></p>
                    <h2>Итого: <?= money($total + DELIVERY_PRICE) ?></h2>
                    <?php if ($hasProblems): ?>
                        <p class="cart-problem">Чтобы оформить заказ, исправьте отмеченные товары.</p>
                    <?php else: ?>
                        <a href="order.php" class="checkout-button">Оформить заказ</a>
                    <?php endif; ?>
                </div>

                <a href="catalog.php" class="continue-link">← Продолжить покупки</a>

            <?php else: ?>
                <div class="empty-cart">
                    <h2>Ваша корзина пока пуста ♡</h2>
                    <p>Выберите понравившиеся цветы в нашем каталоге.</p>
                    <br>
                    <a href="catalog.php" class="checkout-button">Перейти в каталог</a>
                </div>
            <?php endif; ?>
        </div>

    </section>
</main>

<?php include "../includes/guest-footer.php"; ?>
