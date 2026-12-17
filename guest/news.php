<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ? AND is_published = 1 AND deleted_at IS NULL");
$stmt->execute([(int)query("id")]);
$item = $stmt->fetch();

if (!$item) {
    redirect("home.php");
}

$pageTitle = $item["title"];
include "../includes/guest-header.php";
?>

<main class="narrow-page">
    <a href="home.php" class="back-link">← На главную</a>
    <article class="news-full">
        <?php if ($item["image"]): ?>
            <img src="<?= e(image_url($item["image"])) ?>" alt="">
        <?php endif; ?>
        <small><?= date("d.m.Y", strtotime($item["created_at"])) ?></small>
        <h1><?= e($item["title"]) ?></h1>
        <p><?= nl2br(e($item["text"])) ?></p>
    </article>
</main>

<?php include "../includes/guest-footer.php"; ?>
