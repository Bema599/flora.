<?php
require_once "auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = post("action");
    $orderId = post_int("order_id");

    if ($action === "status") {
        try {
            $changed = change_order_status($pdo, $orderId, post("status"), (int)$admin["id"]);
            flash($changed ? "Статус заказа №$orderId: «" . ORDER_STAGES[post("status")] . "»." : "Статус заказа №$orderId не изменился.");
        } catch (ShopException $e) {
            flash($e->getMessage(), "error");
        }
    } elseif ($action === "archive") {
        // В архив уходят только закрытые заказы: иначе списанный товар «зависнет»
        $stmt = $pdo->prepare("UPDATE orders SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL AND status IN ('completed', 'cancelled')");
        $stmt->execute([$orderId]);
        $stmt->rowCount()
            ? flash("Заказ №$orderId перемещён в архив.")
            : flash("В архив можно переместить только завершённый или отменённый заказ.", "error");
    } elseif ($action === "restore") {
        $pdo->prepare("UPDATE orders SET deleted_at = NULL WHERE id = ?")->execute([$orderId]);
        flash("Заказ №$orderId восстановлен.");
    }
    redirect("orders.php");
}

$all = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC, id DESC")->fetchAll();
$itemsByOrder = items_by_order($pdo, array_column($all, "id"));

$columns = ["new" => [], "preparing" => [], "completed" => [], "cancelled" => []];
$archive = [];
foreach ($all as $order) {
    if ($order["deleted_at"] !== null) {
        $archive[] = $order;
    } else {
        $columns[order_stage($order["status"])][] = $order;
    }
}

$history = [];
foreach ($pdo->query("
    SELECT h.*, users.first_name, users.role
    FROM order_status_history h LEFT JOIN users ON users.id = h.changed_by
    ORDER BY h.id
") as $row) {
    $history[$row["order_id"]][] = $row;
}

// Состав собранных вручную букетов, если он есть
$bouquets = [];
foreach ($pdo->query("SELECT * FROM bouquet_items ORDER BY id") as $row) {
    $bouquets[$row["order_item_id"]][] = $row;
}

$titles = ["new" => "Новые заказы", "preparing" => "Готовятся", "completed" => "Завершённые", "cancelled" => "Отменённые"];

$pageTitle = "Заказы";
include "../includes/admin-header.php";
?>

<p class="subtitle">При отмене заказа списанные товары возвращаются на склад автоматически.</p>

<div class="board">
    <?php foreach ($columns as $stage => $orders): ?>
        <section class="board-column <?= $stage ?>">
            <h2><?= $titles[$stage] ?> <span><?= count($orders) ?></span></h2>

            <?php if (!$orders): ?><p class="empty">Заказов нет.</p><?php endif; ?>

            <?php foreach ($orders as $order): ?>
                <?php $items = $itemsByOrder[$order["id"]] ?? []; ?>
                <article class="order" id="order<?= (int)$order["id"] ?>">
                    <div class="order-head">
                        <strong>Заказ №<?= (int)$order["id"] ?></strong>
                        <small><?= date("d.m.Y H:i", strtotime($order["created_at"])) ?></small>
                    </div>
                    <span class="badge"><?= ORDER_STAGES[$stage] ?></span>
                    <?php if ($order["received_at"]): ?><span class="badge">Получен клиентом</span><?php endif; ?>

                    <dl>
                        <dt>Получатель</dt><dd><?= e($order["customer_name"]) ?></dd>
                        <dt>Телефон</dt><dd><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $order["phone"])) ?>"><?= e($order["phone"]) ?></a></dd>
                        <?php if ($order["email"]): ?><dt>Email</dt><dd><?= e($order["email"]) ?></dd><?php endif; ?>
                        <dt>Адрес</dt><dd><?= e($order["delivery_address"]) ?></dd>
                        <dt>Доставка</dt><dd><?= e(delivery_label($order)) ?></dd>
                        <dt>Оплата</dt><dd><?= e(payment_label($order)) ?></dd>
                        <?php if ($order["comment"]): ?><dt>Комментарий</dt><dd><?= e($order["comment"]) ?></dd><?php endif; ?>
                    </dl>

                    <ul class="order-items">
                        <?php foreach ($items as $item): ?>
                            <li>
                                <span><?= e($item["product_name"]) ?> × <?= (int)$item["quantity"] ?></span>
                                <span class="nowrap"><?= money($item["price"] * $item["quantity"]) ?></span>
                            </li>
                            <?php foreach ($bouquets[$item["id"]] ?? [] as $flower): ?>
                                <li class="sub">↳ <?= e($flower["flower_name"]) ?> × <?= (int)$flower["quantity"] ?></li>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </ul>
                    <div class="order-sum">
                        <span>Товаров: <?= array_sum(array_column($items, "quantity")) ?> шт.</span>
                        <strong><?= money($order["total_price"]) ?></strong>
                    </div>

                    <?php if (!$order["received_at"]): ?>
                        <form method="POST" class="status-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="order_id" value="<?= (int)$order["id"] ?>">
                            <select name="status" aria-label="Статус заказа">
                                <?php foreach (ORDER_STAGES as $value => $label): ?>
                                    <option value="<?= $value ?>"<?= $stage === $value ? " selected" : "" ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="button small">Сохранить</button>
                        </form>
                    <?php endif; ?>

                    <details class="history">
                        <summary>История статусов</summary>
                        <?php foreach ($history[$order["id"]] ?? [] as $row): ?>
                            <p><?= date("d.m.Y H:i", strtotime($row["created_at"])) ?> —
                                <?= e(ORDER_STAGES[order_stage($row["new_status"])] ?? $row["new_status"]) ?>
                                <?php if ($row["first_name"]): ?>(<?= $row["role"] === "admin" ? "администратор" : "клиент" ?> <?= e($row["first_name"]) ?>)<?php endif; ?>
                            </p>
                        <?php endforeach; ?>
                    </details>

                    <?php if ($stage === "completed" || $stage === "cancelled"): ?>
                        <form method="POST" onsubmit="return confirm('Переместить заказ в архив?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="archive">
                            <input type="hidden" name="order_id" value="<?= (int)$order["id"] ?>">
                            <button type="submit" class="link-button">В архив</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</div>

<section class="panel">
    <h2>Архив заказов (<?= count($archive) ?>)</h2>
    <?php if (!$archive): ?>
        <p class="empty">В архиве пока нет заказов.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>№</th><th>Дата</th><th>Получатель</th><th>Телефон</th><th>Сумма</th><th>Статус</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($archive as $order): ?>
                        <tr>
                            <td><?= (int)$order["id"] ?></td>
                            <td><?= date("d.m.Y H:i", strtotime($order["created_at"])) ?></td>
                            <td><?= e($order["customer_name"]) ?></td>
                            <td><?= e($order["phone"]) ?></td>
                            <td class="nowrap"><?= money($order["total_price"]) ?></td>
                            <td><?= ORDER_STAGES[order_stage($order["status"])] ?></td>
                            <td>
                                <form method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="restore">
                                    <input type="hidden" name="order_id" value="<?= (int)$order["id"] ?>">
                                    <button type="submit" class="button small">Восстановить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include "../includes/admin-footer.php"; ?>
