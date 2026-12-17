<?php
// Подключается первой строкой каждой страницы админ-панели
require_once __DIR__ . "/../includes/init.php";

$admin = require_role($pdo, "admin");
