<?php
require_once __DIR__ . "/../includes/init.php";
$user = require_role($pdo, "guest");

$userId = (int)$user["id"];
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = post("action");

    if ($action === "profile") {
        foreach (["last_name", "first_name", "middle_name", "phone", "email"] as $field) {
            $user[$field] = post($field);
        }
        $error = validate_person($user);

        if ($error === "") {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
            $check->execute([$user["email"], $userId]);

            if ($check->fetch()) {
                $error = "Этот email уже используется.";
            } else {
                $pdo->prepare("UPDATE users SET last_name = ?, first_name = ?, middle_name = ?, phone = ?, email = ? WHERE id = ?")
                    ->execute([$user["last_name"], $user["first_name"], $user["middle_name"] ?: null, $user["phone"], $user["email"], $userId]);
                $_SESSION["user_name"] = $user["first_name"];
                flash("Личные данные успешно обновлены!");
            }
        }
    } elseif ($action === "password") {
        $password = (string)($_POST["password"] ?? "");

        if (!password_verify((string)($_POST["current_password"] ?? ""), $user["password"])) {
            $error = "Текущий пароль введён неверно.";
        } else {
            $error = validate_password($password, (string)($_POST["password_confirm"] ?? ""));
        }
        if ($error === "") {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);
            flash("Пароль изменён!");
        }
    } elseif ($action === "address") {
        $user["address"] = post("address");

        if ($user["address"] === "" || mb_strlen($user["address"]) > 255) {
            $error = "Введите адрес доставки (до 255 символов).";
        } else {
            $pdo->prepare("UPDATE users SET address = ? WHERE id = ?")->execute([$user["address"], $userId]);
            flash("Адрес доставки сохранён!");
        }
    } elseif ($action === "delete_address") {
        $pdo->prepare("UPDATE users SET address = NULL WHERE id = ?")->execute([$userId]);
        flash("Адрес доставки удалён.");
    } elseif ($action === "card") {
        [$card, $error] = read_card();
        if ($error === "") {
            $pdo->prepare("UPDATE users SET card_holder = ?, card_brand = ?, card_last4 = ?, card_expiry = ? WHERE id = ?")
                ->execute([$card["holder"], $card["brand"], $card["last4"], $card["expiry"], $userId]);
            flash("Банковская карта успешно сохранена!");
        }
    } elseif ($action === "delete_card") {
        $pdo->prepare("UPDATE users SET card_holder = NULL, card_brand = NULL, card_last4 = NULL, card_expiry = NULL WHERE id = ?")
            ->execute([$userId]);
        flash("Банковская карта удалена.");
    }

    if ($error === "") {
        redirect("profile.php");
    }
}

$pageTitle = "Мой профиль";
$pageCss = ["profile"];
include "../includes/guest-header.php";
?>

<main class="profile-section">

    <div class="profile-heading"><h1>Мой профиль</h1></div>

    <div class="profile-container">

        <?php if ($error !== ""): ?>
            <div class="profile-message profile-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="profile-card">
            <h2>Личная информация</h2>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="profile-grid">
                    <?php foreach ([
                        ["last_name", "Фамилия", "text", 100, true],
                        ["first_name", "Имя", "text", 100, true],
                        ["middle_name", "Отчество (если есть)", "text", 100, false],
                        ["phone", "Номер телефона", "tel", 20, true],
                        ["email", "Email", "email", 150, true],
                    ] as [$name, $label, $type, $max, $required]): ?>
                        <div class="profile-field">
                            <label for="<?= $name ?>"><?= $label ?></label>
                            <input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" maxlength="<?= $max ?>"
                                   value="<?= e($user[$name]) ?>"<?= $required ? " required" : "" ?>>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="profile-button">Сохранить изменения</button>
            </form>
        </div>

        <div class="profile-card">
            <h2>Адрес доставки</h2>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="address">
                <div class="profile-field full">
                    <label for="address">Адрес</label>
                    <input type="text" id="address" name="address" maxlength="255" placeholder="Введите ваш адрес" value="<?= e($user["address"]) ?>" required>
                </div>
                <button type="submit" class="profile-button">Сохранить адрес</button>
            </form>
            <?php if (!empty($user["address"])): ?>
                <form method="POST" class="spaced" onsubmit="return confirm('Удалить сохранённый адрес?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_address">
                    <button type="submit" class="profile-delete-button">Удалить адрес</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="profile-card">
            <h2>Смена пароля</h2>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="profile-grid">
                    <div class="profile-field full">
                        <label for="current_password">Текущий пароль</label>
                        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                    </div>
                    <div class="profile-field">
                        <label for="password">Новый пароль</label>
                        <input type="password" id="password" name="password" minlength="6" autocomplete="new-password" required>
                    </div>
                    <div class="profile-field">
                        <label for="password_confirm">Повторите пароль</label>
                        <input type="password" id="password_confirm" name="password_confirm" minlength="6" autocomplete="new-password" required>
                    </div>
                </div>
                <button type="submit" class="profile-button">Изменить пароль</button>
            </form>
        </div>

        <div class="profile-card">
            <h2>Моя банковская карта</h2>

            <?php if (!empty($user["card_last4"])): ?>
                <div class="profile-saved-card">
                    <strong><?= e($user["card_brand"]) ?> **** <?= e($user["card_last4"]) ?></strong><br>
                    Владелец: <?= e($user["card_holder"]) ?><br>
                    Срок действия: <?= e($user["card_expiry"]) ?>
                </div>
                <form method="POST" onsubmit="return confirm('Удалить сохранённую карту?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_card">
                    <button type="submit" class="profile-delete-button">Удалить карту</button>
                </form>
                <p class="profile-note">Чтобы привязать другую карту, заполните форму ниже.</p>
            <?php else: ?>
                <p class="profile-note">У вас пока нет сохранённой банковской карты.</p>
            <?php endif; ?>

            <form method="POST" class="spaced">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="card">
                <?php include "../includes/card-fields.php"; ?>
                <button type="submit" class="profile-button">Сохранить карту</button>
                <p class="profile-note">
                    Это демонстрация, а не настоящая привязка карты. Полный номер не покидает ваш браузер:
                    сохраняются только последние четыре цифры, владелец, платёжная система и срок действия.
                </p>
            </form>
        </div>

    </div>
</main>

<script src="../js/card.js"></script>

<?php include "../includes/guest-footer.php"; ?>
