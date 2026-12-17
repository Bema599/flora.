<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();

$selectedCategory = query("category") ?: "all";
$search = mb_substr(query("q"), 0, 100);
$onlySale = query("sale") === "1";

$sortOptions = [
    "new" => ["Сначала новые", "products.created_at DESC, products.id DESC"],
    "price_asc" => ["Сначала дешевле", PRODUCT_PRICE . " ASC, products.id"],
    "price_desc" => ["Сначала дороже", PRODUCT_PRICE . " DESC, products.id"],
];
$sort = isset($sortOptions[query("sort")]) ? query("sort") : "new";

$where = [PRODUCT_VISIBLE];
$params = [];

if ($selectedCategory !== "all") {
    $where[] = "categories.slug = ?";
    $params[] = $selectedCategory;
}
if ($search !== "") {
    $where[] = "products.name LIKE ?";
    $params[] = "%" . addcslashes($search, "%_\\") . "%";
}
if ($onlySale) {
    $where[] = "products.sale_price IS NOT NULL";
}

$stmt = $pdo->prepare("
    SELECT products.*, categories.name AS category_name
    FROM products
    JOIN categories ON products.category_id = categories.id
    WHERE " . implode(" AND ", $where) . "
    ORDER BY " . $sortOptions[$sort][1]
);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Ссылка на категорию с сохранением поиска и сортировки
$categoryUrl = fn($slug) => "catalog.php?" . http_build_query(array_filter([
    "category" => $slug,
    "q" => $search,
    "sort" => $sort === "new" ? "" : $sort,
    "sale" => $onlySale ? "1" : "",
]));

$pageTitle = "Каталог";
$pageCss = ["catalog"];
include "../includes/guest-header.php";
?>

<main>
    <section class="catalog-section">

        <div class="catalog-heading">
            <h1>Наш каталог</h1>
            <p>Выберите цветы, которые расскажут о ваших чувствах ♡</p>
        </div>

        <div class="category-list">
            <a href="<?= e($categoryUrl("all")) ?>" class="<?= $selectedCategory === "all" ? "active" : "" ?>">Все товары</a>
            <?php foreach ($categories as $category): ?>
                <a href="<?= e($categoryUrl($category["slug"])) ?>"
                   class="<?= $selectedCategory === $category["slug"] ? "active" : "" ?>"><?= e($category["name"]) ?></a>
            <?php endforeach; ?>
        </div>

        <form method="GET" class="catalog-filters">
            <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Поиск по названию" aria-label="Поиск по названию" maxlength="100">
            <select name="sort" aria-label="Сортировка" onchange="this.form.submit()">
                <?php foreach ($sortOptions as $value => [$label]): ?>
                    <option value="<?= $value ?>"<?= $sort === $value ? " selected" : "" ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <label>
                <input type="checkbox" name="sale" value="1" onchange="this.form.submit()"<?= $onlySale ? " checked" : "" ?>>
                Со скидкой
            </label>
            <button type="submit" class="product-button">Найти</button>
        </form>

        <?php if ($products): ?>
            <div class="products-grid">
                <?php foreach ($products as $product) {
                    include "../includes/product-card.php";
                } ?>
            </div>
        <?php else: ?>
            <div class="empty-catalog">
                <h2>Здесь пока нет товаров ♡</h2>
                <p>Попробуйте другую категорию или <a href="catalog.php" class="text-link">сбросьте фильтры</a>.</p>
            </div>
        <?php endif; ?>

    </section>
</main>

<?php include "../includes/guest-footer.php"; ?>
