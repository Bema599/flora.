<?php
require_once __DIR__ . "/../includes/init.php";

$message = "";
$data = ["last_name" => "", "first_name" => "", "middle_name" => "", "phone" => "", "email" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($data as $field => $_) {
        $data[$field] = post($field);
    }
    $password = (string)($_POST["password"] ?? "");

    $message = validate_person($data) ?: validate_password($password, (string)($_POST["password_confirm"] ?? ""));

    if ($message === "") {
        try {
            $pdo->prepare("
                INSERT INTO users (last_name, first_name, middle_name, phone, email, password, role)
                VALUES (?, ?, ?, ?, ?, ?, 'guest')
            ")->execute([
                $data["last_name"], $data["first_name"], $data["middle_name"] ?: null,
                $data["phone"], $data["email"], password_hash($password, PASSWORD_DEFAULT),
            ]);

            login_user(["id" => $pdo->lastInsertId(), "first_name" => $data["first_name"], "role" => "guest"]);
            flash("Регистрация прошла успешно! Добро пожаловать ♡");
            redirect("home.php");
        } catch (PDOException $e) {
            if ($e->getCode() !== "23000") {
                throw $e;
            }
            $message = "Этот email уже зарегистрирован!";
        }
    }
}

$pageTitle = "Регистрация";
$pageSubtitle = "Создайте свой аккаунт";
include "../includes/auth-header.php";
?>

    <form method="POST">
        <?= csrf_field() ?>
        <input type="text" name="last_name" placeholder="Фамилия" aria-label="Фамилия" maxlength="100" value="<?= e($data["last_name"]) ?>" required>
        <input type="text" name="first_name" placeholder="Имя" aria-label="Имя" maxlength="100" value="<?= e($data["first_name"]) ?>" required>
        <input type="text" name="middle_name" placeholder="Отчество (если есть)" aria-label="Отчество" maxlength="100" value="<?= e($data["middle_name"]) ?>">
        <input type="tel" name="phone" placeholder="Номер телефона" aria-label="Номер телефона" maxlength="20" value="<?= e($data["phone"]) ?>" required>
        <input type="email" name="email" placeholder="Электронная почта" aria-label="Электронная почта" maxlength="150" value="<?= e($data["email"]) ?>" required>
        <input type="password" name="password" placeholder="Пароль (минимум 6 символов)" aria-label="Пароль" minlength="6" autocomplete="new-password" required>
        <input type="password" name="password_confirm" placeholder="Повторите пароль" aria-label="Повторите пароль" minlength="6" autocomplete="new-password" required>
        <button type="submit">Зарегистрироваться</button>
    </form>

    <div class="register-link">
        Уже есть аккаунт? <a href="login.php">Войти</a><br><br>
        <a href="../index.php">← К выбору входа</a>
    </div>
</div>
</body>
</html>
