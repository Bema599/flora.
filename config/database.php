<?php
$host = "localhost";
$dbname = "flora14";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Время Бишкека, чтобы даты в PHP и MySQL совпадали
    $pdo->exec("SET time_zone = '+06:00'");

} catch (PDOException $e) {
    // Подробности только в журнал сервера, посетителю их видеть нельзя
    error_log("Flora DB: " . $e->getMessage());
    http_response_code(503);
    die("Не удалось подключиться к базе данных. Проверьте, что MySQL запущен и база flora_db импортирована.");
}
