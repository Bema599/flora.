<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");
$userId = (int)$user["id"];

// Подтверждение получения: только свой заказ и только в статусе «Выполнен»
if ($_SERVER["REQUEST_METHOD"] === "POST" && post("action") === "received") {
    $stmt = $pdo->prepare("
        UPDATE orders SET received_at = NOW()
        WHERE id = ? AND user_id = ? AND status = 'completed' AND received_at IS NULL
    ");
    $stmt->execute([post_int("order_id"), $userId]);

    if ($stmt->rowCount()) {
        flash("Спасибо! Теперь вы можете оставить отзыв ♡");
    }
    redirect("order-history.php");
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

// Отпечаток статусов: страница спрашивает его и перезагружается, когда администратор что-то изменил
$state = md5(json_encode(array_map(fn($o) => [$o["id"], $o["status"]], $orders)));
if (isset($_GET["state"])) {
    header("Content-Type: text/plain");
    header("Cache-Control: no-store");
    exit($state);
}

$itemsByOrder = items_by_order($pdo, array_column($orders, "id"));
$steps = ["new" => 1, "preparing" => 2, "completed" => 3];

$pageTitle = "Мои заказы";
$pageCss = ["order-history"];
include "../includes/guest-header.php";
?>

<main class="order-history">

    <div class="history-heading">
        <h1>Мои заказы</h1>
        <p>История ваших покупок</p>
        <div class="history-count">Всего заказов: <?= count($orders) ?></div>
    </div>

    <?php if (!$orders): ?>
        <div class="empty-orders">
            <div class="empty-icon">🌷</div>
            <h2>Пока заказов нет</h2>
            <p>Здесь будут отображаться ваши оформленные заказы.</p>
            <a href="catalog.php" class="catalog-link">Перейти в каталог</a>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
        <?php
        $stage = order_stage($order["status"]);
        $currentStep = $steps[$stage] ?? 0;
        $items = $itemsByOrder[$order["id"]] ?? [];
        ?>
        <div class="order-card">

            <div class="order-top">
                <h2>Заказ №<?= (int)$order["id"] ?></h2>
                <span class="order-status <?= e($stage) ?>"><?= e(ORDER_STAGES[$stage]) ?></span>
            </div>

            <?php if ($stage === "cancelled"): ?>
                <div class="cancelled-message">К сожалению, этот заказ был отменён.</div>
            <?php else: ?>
                <div class="tracking">
                    <h3>Отслеживание заказа</h3>
                    <div class="tracking-steps">
                        <?php foreach (["Заказ принят", "Готовится", "Выполнен"] as $i => $title): ?>
                            <?php
                            $number = $i + 1;
                            $done = $number < $currentStep || $currentStep === 3;
                            ?>
                            <div class="tracking-step <?= $done ? "completed-step" : ($number === $currentStep ? "active" : "") ?>">
                                <div class="step-circle"><?= $done ? "✓" : $number ?></div>
                                <div class="step-title"><?= $title ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="order-info">
                <?php foreach ([
                    "Дата заказа" => date("d.m.Y H:i", strtotime($order["created_at"])),
                    "Дата и время доставки" => delivery_label($order),
                    "Получатель" => $order["customer_name"],
                    "Телефон" => $order["phone"],
                    "Адрес доставки" => $order["delivery_address"],
                    "Способ оплаты" => payment_label($order),
                ] as $label => $value): ?>
                    <div class="info-item"><strong><?= $label ?></strong><span><?= e($value) ?></span></div>
                <?php endforeach; ?>
            </div>

            <h3 class="products-heading">Состав заказа</h3>
            <?php foreach ($items as $item): ?>
                <div class="order-product">
                    <span>
                        <?= e($item["product_name"]) ?><br>
                        <small><?= money($item["price"]) ?> × <?= (int)$item["quantity"] ?></small>
                        <?php if ($order["received_at"] && $stage === "completed"): ?>
                            <br>
                            <?php if ($item["review_id"]): ?>
                                <small>Отзыв оставлен ♡</small>
                            <?php else: ?>
                                <a href="review.php?item=<?= (int)$item["id"] ?>" class="text-link">Оставить отзыв</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </span>
                    <span><?= money($item["price"] * $item["quantity"]) ?></span>
                </div>
            <?php endforeach; ?>

            <?php if ($order["delivery_price"] > 0): ?>
                <div class="order-product"><span>Доставка</span><span><?= money($order["delivery_price"]) ?></span></div>
            <?php endif; ?>

            <div class="order-total">
                <span>Итого:</span>
                <strong><?= money($order["total_price"]) ?></strong>
            </div>

            <?php if ($stage === "completed" && !$order["received_at"]): ?>
                <form method="POST" class="receive-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="received">
                    <input type="hidden" name="order_id" value="<?= (int)$order["id"] ?>">
                    <p>Вы уже получили заказ? Подтвердите, и сможете оставить отзыв.</p>
                    <button type="submit" class="catalog-link">Я получил(а) заказ</button>
                </form>
            <?php elseif ($order["received_at"]): ?>
                <p class="received-note">Получение подтверждено <?= date("d.m.Y", strtotime($order["received_at"])) ?></p>
            <?php endif; ?>

        </div>
    <?php endforeach; ?>

</main>

<script>
    setInterval(function () {
        if (document.hidden) return;
        fetch("order-history.php?state=1")
            .then(response => response.ok && !response.redirected ? response.text() : "")
            .then(state => { if (state && state !== "<?= $state ?>") location.reload(); })
            .catch(() => {});
    }, 20000);
</script>

<?php include "../includes/guest-footer.php"; ?>
