<?php // Карточка отзыва. Ожидает $review. ?>
<article class="review-card">
    <?php if ($review["image"]): ?>
        <img src="<?= e(image_url($review["image"])) ?>" alt="Фото к отзыву: <?= e($review["product_name"]) ?>" loading="lazy">
    <?php endif; ?>
    <div class="review-body">
        <div class="stars" aria-label="Оценка <?= (int)$review["rating"] ?> из 5"><?= stars((int)$review["rating"]) ?></div>
        <p class="review-text"><?= nl2br(e($review["text"])) ?></p>
        <p class="review-product"><?= e($review["product_name"]) ?></p>
        <p class="review-meta"><?= e($review["first_name"]) ?> · <?= date("d.m.Y", strtotime($review["created_at"])) ?></p>
    </div>
</article>
