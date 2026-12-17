<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

$newProducts = fetch_products($pdo, "products.is_new = 1", "products.created_at DESC, products.id DESC", 4);
$saleProducts = fetch_products($pdo, "products.sale_price IS NOT NULL", "products.sale_price / products.price, products.id", 4);

// Популярные: сначала выбранные администратором, затем самые продаваемые
$popularProducts = fetch_products($pdo, "(products.is_popular = 1 OR products.id IN (SELECT order_items.product_id FROM order_items JOIN orders ON orders.id = order_items.order_id WHERE orders.status <> 'cancelled' AND order_items.product_id IS NOT NULL))",
    "products.is_popular DESC, (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = products.id AND o.status <> 'cancelled') DESC, products.id", 4);

$sections = [
    ["НОВИНКИ", "Новое в", "коллекции", $newProducts, "catalog.php?sort=new"],
    ["СПЕЦИАЛЬНЫЕ ПРЕДЛОЖЕНИЯ", "Скидки", "для вас", $saleProducts, "catalog.php?sale=1"],
    ["ВЫБОР ПОКУПАТЕЛЕЙ", "Популярные", "букеты", $popularProducts, "catalog.php"],
];

$news = $pdo->query("
    SELECT * FROM news WHERE is_published = 1 AND deleted_at IS NULL
    ORDER BY created_at DESC, id DESC LIMIT 3
")->fetchAll();

$reviews = $pdo->query("
    SELECT reviews.*, users.first_name
    FROM reviews JOIN users ON users.id = reviews.user_id
    WHERE reviews.is_published = 1 AND reviews.deleted_at IS NULL
    ORDER BY reviews.created_at DESC, reviews.id DESC LIMIT 6
")->fetchAll();

$pageTitle = "Цветы с любовью";
$pageCss = ["catalog"];
include "../includes/guest-header.php";
?>

<main>

    <section class="welcome" style="padding: 20px 7%; background: #fff5f2;">
        <p>Добро пожаловать, <?= e($user["first_name"]) ?>! ♡</p>
    </section>

    <section class="hero">
        <div class="hero-text">
            <p class="eyebrow">FLOWER BOUTIQUE · EST. 2026</p>
            <h1>Цветы, которые<br>говорят <span>за вас.</span></h1>
            <p class="hero-description">
                Искусство создавать эмоции. Авторские букеты для особенных моментов вашей жизни.
            </p>
            <a href="catalog.php" class="main-button">Смотреть коллекцию →</a>
            <div class="hero-note"><span>✿</span> Создано с любовью для вас</div>
        </div>
        <div class="hero-image">
            <img src="https://images.unsplash.com/photo-1520763185298-1b434c919102?w=1000" alt="Авторский букет Flora">
        </div>
    </section>

    <!-- ФИЛОСОФИЯ -->
    <section class="about" id="about">
        <div class="about-image">
            <img src="https://images.unsplash.com/photo-1523438885200-e635ba2c371e?w=800" alt="Цветочная композиция">
        </div>
        <div class="about-text">
            <p class="eyebrow">НАША ФИЛОСОФИЯ</p>
            <h2>Больше, чем<br>просто <span>цветы.</span></h2>
            <p>
                Flora — это место, где каждый букет создаётся с вниманием к деталям.
                Мы верим, что цветы способны передать самые искренние чувства без слов.
            </p>
            <a href="catalog.php" class="text-link">Познакомиться с коллекцией →</a>
        </div>
    </section>

    <!-- НОВОСТИ -->
    <?php if ($news): ?>
        <section class="home-section tinted">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">НОВОСТИ МАГАЗИНА</p>
                    <h2>Что <span>нового</span></h2>
                </div>
            </div>
            <div class="news-grid">
                <?php foreach ($news as $item): ?>
                    <a href="news.php?id=<?= (int)$item["id"] ?>" class="news-card">
                        <?php if ($item["image"]): ?>
                            <img src="<?= e(image_url($item["image"])) ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <div>
                            <small><?= date("d.m.Y", strtotime($item["created_at"])) ?></small>
                            <h3><?= e($item["title"]) ?></h3>
                            <p><?= e(mb_strimwidth($item["text"], 0, 140, "…")) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- НОВИНКИ, СКИДКИ, ПОПУЛЯРНОЕ -->
    <?php foreach ($sections as [$eyebrow, $title, $accent, $products, $link]): ?>
        <?php if ($products): ?>
            <section class="home-section">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><?= $eyebrow ?></p>
                        <h2><?= $title ?> <span><?= $accent ?></span></h2>
                    </div>
                    <a href="<?= $link ?>" class="text-link">Смотреть все →</a>
                </div>
                <div class="products-grid">
                    <?php foreach ($products as $product) {
                        include "../includes/product-card.php";
                    } ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="home-more">
        <a href="catalog.php" class="main-button">Посмотреть весь каталог</a>
    </div>

    <!-- КАТЕГОРИИ -->
    <section class="categories">
        <div class="section-heading">
            <div>
                <p class="eyebrow">НАШ АССОРТИМЕНТ</p>
                <h2>Найди свой <span>цветок</span></h2>
            </div>
            <p>Для каждого чувства<br>есть свой букет.</p>
        </div>
        <div class="category-grid">
            <a href="catalog.php?category=ready-bouquets" class="category-card">
                <img src="https://images.unsplash.com/photo-1525310072745-f49212b5ac6d?w=600" alt="Готовые букеты">
                <div class="category-overlay"><h3>Готовые букеты</h3><span>Посмотреть →</span></div>
            </a>
            <a href="catalog.php?category=flowers" class="category-card">
                <img src="https://images.unsplash.com/photo-1490750967868-88aa4486c946?w=600" alt="Отдельные цветы">
                <div class="category-overlay"><h3>Отдельные цветы</h3><span>Посмотреть →</span></div>
            </a>
            <a href="catalog.php?category=author-bouquets" class="category-card">
                <img src="https://images.unsplash.com/photo-1487530811176-3780de880c2d?w=600" alt="Авторские букеты">
                <div class="category-overlay"><h3>Авторские</h3><span>Посмотреть →</span></div>
            </a>
        </div>
    </section>

    <!-- ОТЗЫВЫ -->
    <section class="home-section" id="reviews">
        <div class="section-heading">
            <div>
                <p class="eyebrow">НАМ ДОВЕРЯЮТ</p>
                <h2>Отзывы <span>клиентов</span></h2>
            </div>
        </div>
        <?php if ($reviews): ?>
            <div class="reviews-grid">
                <?php foreach ($reviews as $review) {
                    include "../includes/review-card.php";
                } ?>
            </div>
        <?php else: ?>
            <p class="muted">Отзывов пока нет. Оставить первый можно в разделе «Мои заказы» после получения заказа.</p>
        <?php endif; ?>
    </section>

    <section class="advantages">
        <div class="advantage-item">
            <span>✿</span><h3>Свежие цветы</h3><p>Тщательно отбираем каждый цветок.</p>
        </div>
        <div class="advantage-item">
            <span>♡</span><h3>С любовью</h3><p>Каждый букет собирается с заботой.</p>
        </div>
        <div class="advantage-item">
            <span>✧</span><h3>Уникальный стиль</h3><p>Красивые композиции на любой случай.</p>
        </div>
    </section>

</main>

<?php include "../includes/guest-footer.php"; ?>
