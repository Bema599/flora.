<?php
require_once "auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $actions = [
        "publish" => ["is_published = 1", "Отзыв опубликован."],
        "hide" => ["is_published = 0", "Отзыв скрыт."],
        "delete" => ["deleted_at = NOW()", "Отзыв удалён."],
        "restore" => ["deleted_at = NULL", "Отзыв восстановлен."],
    ];
    if (isset($actions[post("action")])) {
        [$set, $text] = $actions[post("action")];
        $pdo->prepare("UPDATE reviews SET $set WHERE id = ?")->execute([post_int("id")]);
        flash($text);
    }
    redirect("reviews.php");
}

$all = $pdo->query("
    SELECT reviews.*, users.first_name, users.last_name, users.middle_name
    FROM reviews JOIN users ON users.id = reviews.user_id
    ORDER BY reviews.created_at DESC, reviews.id DESC
")->fetchAll();
$lists = [
    ["Все отзывы", array_filter($all, fn($r) => $r["deleted_at"] === null), false],
    ["Удалённые отзывы", array_filter($all, fn($r) => $r["deleted_at"] !== null), true],
];

$pageTitle = "Отзывы";
include "../includes/admin-header.php";
?>

<p class="subtitle">На сайте видны только опубликованные отзывы.</p>

<?php foreach ($lists as [$title, $reviews, $deleted]): ?>
    <section class="panel">
        <h2><?= $title ?> (<?= count($reviews) ?>)</h2>
        <?php if (!$reviews): ?><p class="empty">Здесь пока пусто.</p><?php endif; ?>

        <?php foreach ($reviews as $review): ?>
            <article class="record">
                <?php if ($review["image"]): ?>
                    <a href="<?= e(image_url($review["image"])) ?>" target="_blank"><img src="<?= e(image_url($review["image"])) ?>" alt="Фото к отзыву" loading="lazy"></a>
                <?php endif; ?>
                <div class="record-body">
                    <div class="stars" aria-label="Оценка <?= (int)$review["rating"] ?> из 5"><?= stars((int)$review["rating"]) ?></div>
                    <strong><?= e($review["product_name"]) ?></strong>
                    <small><?= e(full_name($review)) ?> · заказ №<?= (int)$review["order_id"] ?> · <?= date("d.m.Y H:i", strtotime($review["created_at"])) ?></small>
                    <p><?= nl2br(e($review["text"])) ?></p>
                    <span class="status<?= $review["is_published"] && !$deleted ? "" : " off" ?>"><?= $deleted ? "Удалён" : ($review["is_published"] ? "Опубликован" : "Скрыт") ?></span>
                </div>
                <form method="POST" class="record-actions">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$review["id"] ?>">
                    <?php if ($deleted): ?>
                        <button name="action" value="restore" class="button small">Восстановить</button>
                    <?php else: ?>
                        <?php if ($review["is_published"]): ?>
                            <button name="action" value="hide" class="button secondary small">Скрыть</button>
                        <?php else: ?>
                            <button name="action" value="publish" class="button small">Опубликовать</button>
                        <?php endif; ?>
                        <button name="action" value="delete" class="button danger small" onclick="return confirm('Удалить отзыв?');">Удалить</button>
                    <?php endif; ?>
                </form>
            </article>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>

<?php include "../includes/admin-footer.php"; ?>
