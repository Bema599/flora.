<?php $flash = take_flash(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Flora</title>
    <link rel="stylesheet" href="../css/auth.css">
</head>
<body>
<div class="login-box">
    <h1>Flora</h1>
    <p><?= e($pageSubtitle) ?></p>
    <?php $message = $message !== "" ? $message : ($flash["text"] ?? ""); ?>
    <?php if ($message !== ""): ?>
        <div class="message" role="alert"><?= e($message) ?></div>
    <?php endif; ?>
