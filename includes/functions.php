<?php

// ---------- Вывод ----------

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function money($value): string
{
    $value = (float)$value;
    $decimals = abs($value - round($value)) < 0.005 ? 0 : 2;
    return number_format($value, $decimals, ".", " ") . " сом";
}

function full_name(array $user): string
{
    return trim(implode(" ", array_filter([
        $user["last_name"] ?? "",
        $user["first_name"] ?? "",
        $user["middle_name"] ?? "",
    ])));
}

function image_url(?string $image): string
{
    return "../" . ($image ?: "images/no-image.svg");
}

function stars(int $rating): string
{
    return str_repeat("★", $rating) . str_repeat("☆", 5 - $rating);
}

function redirect(string $url): void
{
    header("Location: " . $url);
    exit;
}

function post(string $key): string
{
    $value = $_POST[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

function post_int(string $key): int
{
    return (int)filter_var(post($key), FILTER_VALIDATE_INT);
}

function query(string $key): string
{
    $value = $_GET[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

// ---------- Сообщения ----------

function flash(string $text, string $type = "success"): void
{
    $_SESSION["flash"] = ["text" => $text, "type" => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $flash;
}

// ---------- Защита форм ----------

function csrf_field(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION["csrf"] . '">';
}

function check_csrf(): void
{
    // При превышении post_max_size PHP отбрасывает всю форму целиком
    if (empty($_POST) && (int)($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        flash("Файл слишком большой. Максимум 5 МБ.", "error");
        redirect(basename($_SERVER["SCRIPT_NAME"]));
    }

    $token = $_POST["csrf"] ?? "";
    if (!is_string($token) || empty($_SESSION["csrf"]) || !hash_equals($_SESSION["csrf"], $token)) {
        flash("Форма устарела. Отправьте её ещё раз.", "error");
        redirect(basename($_SERVER["SCRIPT_NAME"]));
    }
}

// ---------- Доступ ----------

function login_user(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION["csrf"]);
    $_SESSION["user_id"] = (int)$user["id"];
    $_SESSION["user_name"] = $user["first_name"];
    $_SESSION["role"] = $user["role"];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), "", time() - 3600, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    }
    session_destroy();
}

// Роль и архивирование проверяются по базе при каждом запросе
function require_role(PDO $pdo, string $role): array
{
    if (empty($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== $role) {
        redirect("login.php");
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = ? AND deleted_at IS NULL");
    $stmt->execute([$_SESSION["user_id"], $role]);
    $user = $stmt->fetch();

    if (!$user) {
        logout_user();
        redirect("login.php");
    }

    return $user;
}

// ---------- Проверка данных ----------

function valid_phone(string $phone): bool
{
    $digits = strlen(preg_replace('/\D/', '', $phone));
    return preg_match('/^\+?[\d\s()\-]{9,19}$/', $phone) && $digits >= 9 && $digits <= 15;
}

function validate_person(array $data): string
{
    if ($data["last_name"] === "" || $data["first_name"] === "" || $data["phone"] === "" || $data["email"] === "") {
        return "Заполните все обязательные поля.";
    }
    foreach (["last_name", "first_name", "middle_name"] as $field) {
        if (mb_strlen($data[$field]) > 100) {
            return "Слишком длинное ФИО.";
        }
    }
    if (!valid_phone($data["phone"])) {
        return "Введите правильный номер телефона, например +996 555 123 456.";
    }
    if (!filter_var($data["email"], FILTER_VALIDATE_EMAIL) || strlen($data["email"]) > 150) {
        return "Введите правильный email.";
    }
    return "";
}

// password_hash использует только первые 72 байта
function validate_password(string $password, string $confirm): string
{
    if (strlen($password) < 6) {
        return "Пароль должен содержать минимум 6 символов.";
    }
    if (strlen($password) > 72) {
        return "Пароль слишком длинный.";
    }
    if ($password !== $confirm) {
        return "Пароли не совпадают.";
    }
    return "";
}

// Полный номер карты на сервер не отправляется: браузер передаёт только последние 4 цифры
function read_card(): array
{
    $card = [
        "holder" => post("card_holder"),
        "brand" => post("card_brand"),
        "last4" => post("card_last4"),
        "expiry" => post("card_expiry"),
    ];
    $error = "";

    if ($card["holder"] === "" || mb_strlen($card["holder"]) > 150 ||
        !in_array($card["brand"], CARD_BRANDS, true) ||
        !preg_match('/^\d{4}$/', $card["last4"])) {
        $error = "Проверьте правильность введённых данных карты.";
    } elseif (!preg_match('/^(0[1-9]|1[0-2])\/(20\d{2})$/', $card["expiry"], $m)) {
        $error = "Срок действия укажите в формате ММ/ГГГГ.";
    } elseif ($m[2] . $m[1] < date("Ym")) {
        $error = "Срок действия карты истёк.";
    }

    return [$card, $error];
}

// ---------- Загрузка изображений ----------

// Возвращает [путь|null, ошибка]. Файл не выбран — [null, ""].
function save_image(string $field, string $folder): array
{
    $file = $_FILES[$field] ?? null;

    if (!$file || is_array($file["error"]) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return [null, ""];
    }
    if (in_array($file["error"], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file["size"] > 5 * 1024 * 1024) {
        return [null, "Размер фотографии не должен превышать 5 МБ."];
    }
    if ($file["error"] !== UPLOAD_ERR_OK) {
        return [null, "Ошибка загрузки фотографии."];
    }

    // Тип определяем по содержимому, а не по имени файла
    $types = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);

    if (!isset($types[$mime]) || @getimagesize($file["tmp_name"]) === false) {
        return [null, "Разрешены только JPG, PNG и WEBP."];
    }

    $directory = __DIR__ . "/../uploads/" . $folder;
    if (!is_dir($directory) && !@mkdir($directory, 0775, true)) {
        return [null, "Папка uploads/$folder недоступна."];
    }

    $name = bin2hex(random_bytes(16)) . "." . $types[$mime];
    if (!@move_uploaded_file($file["tmp_name"], $directory . "/" . $name)) {
        return [null, "Не удалось сохранить фотографию. Проверьте права на папку uploads/$folder."];
    }

    return ["uploads/$folder/$name", ""];
}

function delete_image(?string $path): void
{
    if ($path && preg_match('#^uploads/(products|reviews|news)/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) {
        @unlink(__DIR__ . "/../" . $path);
    }
}

// ---------- Товары ----------

const PRODUCT_VISIBLE = "products.is_active = 1 AND products.deleted_at IS NULL";
const PRODUCT_PRICE = "COALESCE(products.sale_price, products.price)";

function product_price(array $product): float
{
    return (float)($product["sale_price"] ?? $product["price"]);
}

function discount_percent(array $product): int
{
    if ($product["sale_price"] === null || (float)$product["price"] <= 0) {
        return 0;
    }
    return (int)round((1 - $product["sale_price"] / $product["price"]) * 100);
}

function fetch_products(PDO $pdo, string $where, string $order, int $limit): array
{
    return $pdo->query("
        SELECT products.*, categories.name AS category_name
        FROM products
        JOIN categories ON categories.id = products.category_id
        WHERE " . PRODUCT_VISIBLE . " AND $where
        ORDER BY $order
        LIMIT $limit
    ")->fetchAll();
}

function price_html(array $product): string
{
    if ($product["sale_price"] === null) {
        return '<span class="product-price">' . money($product["price"]) . "</span>";
    }
    return '<span class="product-price">' . money($product["sale_price"])
        . ' <s class="old-price">' . money($product["price"]) . "</s></span>";
}

// Адрес текущей страницы, на которую корзина вернёт покупателя
function current_page(): string
{
    return basename($_SERVER["SCRIPT_NAME"])
        . (empty($_GET) ? "" : "?" . http_build_query($_GET));
}
