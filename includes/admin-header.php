<?php
// Ожидает $pageTitle; $error — необязательное сообщение об ошибке
$currentPage = basename($_SERVER["SCRIPT_NAME"]);
$flash = take_flash();
$menu = [
    "index.php" => "Главная",
    "products.php" => "Товары",
    "orders.php" => "Заказы",
    "users.php" => "Пользователи",
    "reviews.php" => "Отзывы",
    "news.php" => "Новости",
    "logout.php" => "Выход",
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Flora Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
<div class="layout">

    <aside class="sidebar">
        <div class="logo">Flora ♡</div>
        <nav>
            <?php foreach ($menu as $file => $label): ?>
                <a href="<?= $file ?>"<?= $file === $currentPage ? ' class="active"' : "" ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="main">
        <h1><?= e($pageTitle) ?></h1>

        <?php if (!empty($error)): ?>
            <div class="message error" role="alert"><?= e($error) ?></div>
        <?php elseif ($flash): ?>
            <div class="message <?= e($flash["type"]) ?>" role="status"><?= e($flash["text"]) ?></div>
        <?php endif; ?>
