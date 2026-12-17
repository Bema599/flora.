<?php
// Общая загрузка для всех страниц: настройки, база, сессия, функции
require_once __DIR__ . "/../config/shop.php";

set_exception_handler(function (Throwable $e) {
    error_log("Flora: " . $e);
    if (!headers_sent()) {
        http_response_code(500);
    }

    $code = $e instanceof PDOException ? (string)$e->getCode() : "";
    echo in_array($code, ["42S22", "42S02"], true)
        ? "База данных не обновлена. Выполните файл database/migration.sql в phpMyAdmin."
        : "Произошла ошибка. Попробуйте ещё раз позже.";
});

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/functions.php";
require_once __DIR__ . "/orders.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        "httponly" => true,
        "samesite" => "Lax",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "path" => "/",
    ]);
    session_start();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
}
