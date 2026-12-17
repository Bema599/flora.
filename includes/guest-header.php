<?php
// Ожидает $pageTitle и, при необходимости, $pageCss (имена файлов из css/pages)
$currentPage = basename($_SERVER["SCRIPT_NAME"]);
$flash = take_flash();

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(cart_items.quantity), 0)
    FROM cart JOIN cart_items ON cart_items.cart_id = cart.id
    WHERE cart.user_id = ?
");
$stmt->execute([$user["id"]]);
$cartCount = (int)$stmt->fetchColumn();

$menu = [
    "home.php" => "Главная",
    "catalog.php" => "Каталог",
    "cart.php" => "Корзина ♡" . ($cartCount ? " ($cartCount)" : ""),
    "order-history.php" => "Мои заказы",
    "profile.php" => "Профиль",
    "contacts.php" => "Контакты",
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Flora</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <?php foreach ($pageCss ?? [] as $css): ?>
        <link rel="stylesheet" href="../css/pages/<?= e($css) ?>.css">
    <?php endforeach; ?>
    <link rel="stylesheet" href="../css/shop.css">
</head>
<body>

<header class="header">
    <a href="home.php" class="logo">flora<span>.</span></a>

    <nav class="navigation">
        <?php foreach ($menu as $file => $label): ?>
            <a href="<?= $file ?>"<?= $file === $currentPage ? ' class="active"' : "" ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <a href="logout.php" class="header-button">Выйти</a>
</header>

<?php if ($flash): ?>
    <div class="toast <?= e($flash["type"]) ?>" role="status"><?= e($flash["text"]) ?></div>
<?php endif; ?>
