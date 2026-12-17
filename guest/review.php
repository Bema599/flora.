<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

// Отзыв возможен только на полученный товар из своего выполненного заказа
$stmt = $pdo->prepare("
    SELECT order_items.*, reviews.id AS review_id, products.image
    FROM order_items
    JOIN orders ON orders.id = order_items.order_id
    LEFT JOIN reviews ON reviews.order_item_id = order_items.id
    LEFT JOIN products ON products.id = order_items.product_id
    WHERE order_items.id = ? AND orders.user_id = ?
      AND orders.status = 'completed' AND orders.received_at IS NOT NULL
");
$stmt->execute([(int)query("item"), $user["id"]]);
$item = $stmt->fetch();

if (!$item || $item["review_id"]) {
    flash($item ? "Вы уже оставили отзыв на этот товар." : "Отзыв можно оставить только после получения заказа.", "error");
    redirect("order-history.php");
}

$error = "";
$rating = 0;
$text = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rating = post_int("rating");
    $text = post("text");

    if ($rating < 1 || $rating > 5) {
        $error = "Поставьте оценку от 1 до 5 звёзд.";
    } elseif (mb_strlen($text) < 3 || mb_strlen($text) > 2000) {
        $error = "Напишите отзыв: от 3 до 2000 символов.";
    } else {
        [$image, $error] = save_image("image", "reviews");

        if ($error === "") {
            try {
                $pdo->prepare("
                    INSERT INTO reviews (user_id, order_id, order_item_id, product_id, product_name, rating, text, image)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([$user["id"], $item["order_id"], $item["id"], $item["product_id"], $item["product_name"], $rating, $text, $image]);
                flash("Спасибо за отзыв! Он опубликован на главной странице ♡");
            } catch (PDOException $e) {
                delete_image($image);
                if ($e->getCode() !== "23000") {
                    throw $e;
                }
                flash("Вы уже оставили отзыв на этот товар.", "error");
            }
            redirect("order-history.php");
        }
    }
}

$pageTitle = "Отзыв";
$pageCss = ["profile"];
include "../includes/guest-header.php";
?>

<main class="profile-section">
    <div class="profile-heading"><h1>Ваш отзыв</h1></div>

    <div class="profile-container">
        <?php if ($error !== ""): ?>
            <div class="profile-message profile-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="profile-card">
            <?= csrf_field() ?>
            <div class="review-item">
                <img src="<?= e(image_url($item["image"])) ?>" alt="">
                <div>
                    <h2><?= e($item["product_name"]) ?></h2>
                    <p class="muted">Заказ №<?= (int)$item["order_id"] ?></p>
                </div>
            </div>

            <fieldset class="rating-input">
                <legend>Оценка</legend>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>"<?= $rating === $i ? " checked" : "" ?> required>
                    <label for="star<?= $i ?>" title="<?= $i ?> из 5"><span class="visually-hidden"><?= $i ?> из 5</span>★</label>
                <?php endfor; ?>
            </fieldset>

            <div class="profile-field full">
                <label for="text">Текст отзыва</label>
                <textarea id="text" name="text" rows="5" minlength="3" maxlength="2000" required><?= e($text) ?></textarea>
            </div>
            <div class="profile-field full">
                <label for="image">Фотография букета (необязательно)</label>
                <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                <small class="muted">JPG, PNG или WEBP, до 5 МБ</small>
            </div>

            <button type="submit" class="profile-button">Опубликовать отзыв</button>
            <a href="order-history.php" class="continue-link">Отмена</a>
        </form>
    </div>
</main>

<?php include "../includes/guest-footer.php"; ?>
