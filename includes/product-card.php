<?php
// Карточка товара для каталога и главной. Ожидает $product.
$productUrl = "details.php?id=" . (int)$product["id"];
$discount = discount_percent($product);
?>
<article class="product-card">
    <a href="<?= $productUrl ?>" class="product-photo">
        <img src="<?= e(image_url($product["image"])) ?>" alt="<?= e($product["name"]) ?>" loading="lazy">
        <span class="badges">
            <?php if ($product["is_new"]): ?><span class="badge">Новинка</span><?php endif; ?>
            <?php if ($discount): ?><span class="badge sale">−<?= $discount ?>%</span><?php endif; ?>
        </span>
    </a>

    <div class="product-info">
        <div class="product-category"><?= e($product["category_name"]) ?></div>
        <h3><a href="<?= $productUrl ?>"><?= e($product["name"]) ?></a></h3>
        <p class="product-description"><?= e(mb_strimwidth($product["description"] ?? "", 0, 90, "…")) ?></p>

        <div class="product-prices">
            <?= price_html($product) ?>
            <span class="product-stock<?= $product["stock"] > 0 ? "" : " off" ?>">
                <?= $product["stock"] > 0 ? "Осталось: " . (int)$product["stock"] . " шт." : "Нет в наличии" ?>
            </span>
        </div>

        <div class="product-bottom">
            <a href="<?= $productUrl ?>" class="product-button light">Подробнее</a>

            <?php if ($product["stock"] > 0): ?>
                <form action="cart.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product["id"] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="back" value="<?= e(current_page()) ?>">
                    <button type="submit" class="product-button">В корзину</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
