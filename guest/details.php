<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

$stmt = $pdo->prepare("
    SELECT products.*, categories.name AS category_name, categories.slug AS category_slug
    FROM products
    JOIN categories ON products.category_id = categories.id
    WHERE products.id = ? AND " . PRODUCT_VISIBLE
);
$stmt->execute([(int)query("id")]);
$product = $stmt->fetch();

if (!$product) {
    flash("Этот товар сейчас недоступен.", "error");
    redirect("catalog.php");
}

$stmt = $pdo->prepare("
    SELECT reviews.*, users.first_name
    FROM reviews JOIN users ON users.id = reviews.user_id
    WHERE reviews.product_id = ? AND reviews.is_published = 1 AND reviews.deleted_at IS NULL
    ORDER BY reviews.created_at DESC, reviews.id DESC
");
$stmt->execute([$product["id"]]);
$reviews = $stmt->fetchAll();

$pageTitle = $product["name"];
$pageCss = ["details"];
include "../includes/guest-header.php";
?>

<main>
    <section class="details-section">

        <a href="catalog.php" class="back-link">← Вернуться в каталог</a>

        <div class="details-container">
            <div class="details-image">
                <img src="<?= e(image_url($product["image"])) ?>" alt="<?= e($product["name"]) ?>">
            </div>

            <div class="details-info">
                <p class="category">
                    <a href="catalog.php?category=<?= urlencode($product["category_slug"]) ?>"><?= e($product["category_name"]) ?></a>
                </p>
                <h1><?= e($product["name"]) ?></h1>
                <p class="description"><?= nl2br(e($product["description"])) ?></p>
                <div class="details-price"><?= price_html($product) ?></div>

                <?php if ($product["stock"] > 0): ?>
                    <p class="stock">В наличии: <?= (int)$product["stock"] ?> шт.</p>
                    <form action="cart.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$product["id"] ?>">
                        <input type="hidden" name="back" value="<?= e(current_page()) ?>">
                        <label class="quantity-label" for="quantity">Количество:</label>
                        <input type="number" id="quantity" name="quantity" class="quantity-input"
                               value="1" min="1" max="<?= (int)$product["stock"] ?>" required>
                        <br>
                        <button type="submit" class="add-button">Добавить в корзину ♡</button>
                    </form>
                <?php else: ?>
                    <p class="stock off">Нет в наличии</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($reviews): ?>
            <div class="details-reviews">
                <h2>Отзывы о товаре</h2>
                <div class="reviews-grid">
                    <?php foreach ($reviews as $review) {
                        include "../includes/review-card.php";
                    } ?>
                </div>
            </div>
        <?php endif; ?>

    </section>
</main>

<?php include "../includes/guest-footer.php"; ?>
