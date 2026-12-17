<?php
require_once "auth.php";

// Управление разделами главной страницы магазина
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = post("action");
    $productId = post_int("product_id");

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    $flags = ["new_on" => ["is_new", 1], "new_off" => ["is_new", 0], "popular_on" => ["is_popular", 1], "popular_off" => ["is_popular", 0]];

    if (!$product) {
        flash("Выберите товар.", "error");
    } elseif (isset($flags[$action])) {
        [$column, $value] = $flags[$action];
        $pdo->prepare("UPDATE products SET $column = ? WHERE id = ?")->execute([$value, $productId]);
        flash("Раздел обновлён: «" . $product["name"] . "».");
    } elseif ($action === "sale_set") {
        $percent = post_int("percent");
        $salePrice = round($product["price"] * (1 - $percent / 100), 2);

        if ($percent < 1 || $percent > 99 || $salePrice <= 0 || $salePrice >= $product["price"]) {
            flash("Размер скидки должен быть от 1 до 99%.", "error");
        } else {
            $pdo->prepare("UPDATE products SET sale_price = ? WHERE id = ?")->execute([$salePrice, $productId]);
            flash("Скидка $percent% на «" . $product["name"] . "»: новая цена " . money($salePrice) . ".");
        }
    } elseif ($action === "sale_off") {
        $pdo->prepare("UPDATE products SET sale_price = NULL WHERE id = ?")->execute([$productId]);
        flash("Скидка на «" . $product["name"] . "» убрана.");
    }
    redirect("index.php#content");
}

$p = $pdo->query("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(stock > 0), 0) AS in_stock,
           COALESCE(SUM(stock = 0), 0) AS out_of_stock,
           COALESCE(SUM(stock), 0) AS units,
           COALESCE(SUM(is_new = 1), 0) AS new_count
    FROM products WHERE deleted_at IS NULL
")->fetch();

$o = $pdo->query("
    SELECT COALESCE(SUM(status IN ('new', 'confirmed')), 0) AS new_count,
           COALESCE(SUM(status IN ('preparing', 'ready')), 0) AS preparing,
           COALESCE(SUM(status = 'completed'), 0) AS completed,
           COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
           COALESCE(SUM(CASE WHEN status = 'completed' THEN total_price END), 0) AS revenue
    FROM orders WHERE deleted_at IS NULL OR status = 'completed'
")->fetch();

// Проданные единицы: отменённые заказы не считаются, архивные — только выполненные
$s = $pdo->query("
    SELECT COALESCE(SUM(order_items.quantity), 0) AS units,
           COALESCE(SUM(CASE WHEN orders.status = 'completed' THEN order_items.quantity END), 0) AS completed_units
    FROM order_items JOIN orders ON orders.id = order_items.order_id
    WHERE orders.status <> 'cancelled' AND (orders.deleted_at IS NULL OR orders.status = 'completed')
")->fetch();

$clients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'guest' AND deleted_at IS NULL")->fetchColumn();

$cards = [
    ["Товаров в каталоге", $p["total"], "разных наименований", "products.php"],
    ["В наличии", $p["in_stock"], "на складе " . (int)$p["units"] . " шт.", "products.php"],
    ["Нет в наличии", $p["out_of_stock"], "наименований", "products.php"],
    ["Новинки", $p["new_count"], "отмечено товаров", "#content"],
    ["Продано единиц", $s["units"], "из них в выполненных: " . (int)$s["completed_units"], "orders.php"],
    ["Новые заказы", $o["new_count"], "ждут обработки", "orders.php"],
    ["Готовятся", $o["preparing"], "в обработке", "orders.php"],
    ["Завершённые", $o["completed"], "на " . money($o["revenue"]), "orders.php"],
    ["Отменённые", $o["cancelled"], "заказов", "orders.php"],
    ["Клиенты", $clients, "активных аккаунтов", "users.php"],
];

$products = $pdo->query("SELECT * FROM products WHERE deleted_at IS NULL ORDER BY name, id")->fetchAll();

$sections = [
    ["Новинки", "new", fn($x) => (bool)$x["is_new"]],
    ["Скидки", "sale", fn($x) => $x["sale_price"] !== null],
    ["Популярные", "popular", fn($x) => (bool)$x["is_popular"]],
];

$pageTitle = "Главная панель";
include "../includes/admin-header.php";
?>

<p class="subtitle">Добро пожаловать, <?= e($admin["first_name"]) ?>!</p>

<div class="stats">
    <?php foreach ($cards as [$label, $value, $note, $link]): ?>
        <a class="stat" href="<?= $link ?>">
            <span><?= $label ?></span>
            <strong><?= number_format((int)$value, 0, ".", " ") ?></strong>
            <small><?= e($note) ?></small>
        </a>
    <?php endforeach; ?>
</div>

<h2 id="content">Главная страница магазина</h2>
<p class="subtitle">Клиенты видят изменения сразу. Новости редактируются в разделе <a href="news.php">«Новости»</a>.</p>

<div class="content-grid">
    <?php foreach ($sections as [$title, $key, $belongs]): ?>
        <?php
        $selected = array_filter($products, $belongs);
        $others = array_filter($products, fn($x) => !$belongs($x));
        ?>
        <section class="panel">
            <h2><?= $title ?></h2>

            <?php if (!$selected): ?><p class="empty">Товаров пока нет.</p><?php endif; ?>
            <?php foreach ($selected as $product): ?>
                <div class="content-row">
                    <img src="<?= e(image_url($product["image"])) ?>" alt="">
                    <div>
                        <strong><?= e($product["name"]) ?></strong>
                        <?php if (!$product["is_active"]): ?><small class="status off">Неактивен, клиенты не видят</small><?php endif; ?>
                        <?php if ($key === "sale"): ?>
                            <small><?= money($product["sale_price"]) ?> вместо <?= money($product["price"]) ?></small>
                            <form method="POST" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="sale_set">
                                <input type="hidden" name="product_id" value="<?= (int)$product["id"] ?>">
                                <input type="number" name="percent" min="1" max="99" value="<?= discount_percent($product) ?>" aria-label="Скидка, %" required> %
                                <button class="button secondary small">Изменить</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="<?= $key ?>_off">
                        <input type="hidden" name="product_id" value="<?= (int)$product["id"] ?>">
                        <button class="button secondary small">Убрать</button>
                    </form>
                </div>
            <?php endforeach; ?>

            <?php if ($others): ?>
                <form method="POST" class="add-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $key === "sale" ? "sale_set" : $key . "_on" ?>">
                    <select name="product_id" aria-label="Товар" required>
                        <option value="">Выберите товар</option>
                        <?php foreach ($others as $product): ?>
                            <option value="<?= (int)$product["id"] ?>"><?= e($product["name"]) ?> — <?= money($product["price"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($key === "sale"): ?>
                        <input type="number" name="percent" min="1" max="99" placeholder="Скидка, %" aria-label="Скидка, %" required>
                    <?php endif; ?>
                    <button class="button">Добавить</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

<?php include "../includes/admin-footer.php"; ?>
