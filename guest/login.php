<?php
require_once __DIR__ . "/../includes/init.php";

if (!empty($_SESSION["user_id"]) && ($_SESSION["role"] ?? "") === "guest") {
    redirect("home.php");
}

$message = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = post("email");

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify((string)($_POST["password"] ?? ""), $user["password"])) {
        $message = "Неправильный email или пароль!";
    } elseif ($user["role"] !== "guest") {
        $message = "Это учётная запись администратора. Войдите через форму администратора.";
    } elseif ($user["deleted_at"] !== null) {
        $message = "Аккаунт отключён. Свяжитесь с магазином.";
    } else {
        login_user($user);
        redirect("home.php");
    }
}

$pageTitle = "Вход";
$pageSubtitle = "Добро пожаловать обратно!";
include "../includes/auth-header.php";
?>

    <form method="POST">
        <?= csrf_field() ?>
        <input type="email" name="email" placeholder="Электронная почта" aria-label="Электронная почта" value="<?= e($email) ?>" autocomplete="email" required>
        <input type="password" name="password" placeholder="Пароль" aria-label="Пароль" autocomplete="current-password" required>
        <button type="submit">Войти</button>
    </form>

    <div class="register-link">
        Нет аккаунта? <a href="register.php">Зарегистрироваться</a><br><br>
        <a href="../index.php">← К выбору входа</a>
    </div>
</div>
</body>
</html>
