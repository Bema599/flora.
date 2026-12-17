<?php
require_once __DIR__ . "/../includes/init.php";

if (!empty($_SESSION["user_id"]) && ($_SESSION["role"] ?? "") === "admin") {
    redirect("index.php");
}

$message = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = post("email");

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' AND deleted_at IS NULL");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify((string)($_POST["password"] ?? ""), $user["password"])) {
        login_user($user);
        redirect("index.php");
    }
    $message = "Неправильный email или пароль!";
}

$pageTitle = "Вход администратора";
$pageSubtitle = "Вход в панель администратора";
include "../includes/auth-header.php";
?>

    <form method="POST">
        <?= csrf_field() ?>
        <input type="email" name="email" placeholder="Электронная почта" aria-label="Электронная почта" value="<?= e($email) ?>" autocomplete="email" required>
        <input type="password" name="password" placeholder="Пароль" aria-label="Пароль" autocomplete="current-password" required>
        <button type="submit">Войти</button>
    </form>

    <div class="register-link">
        <a href="../index.php">← К выбору входа</a>
    </div>
</div>
</body>
</html>
