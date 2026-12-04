<?php

// Thông tin kết nối đang được quản lý tập trung trong commons/env.php.
require_once __DIR__ . '/../commons/env.php';

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    DB_HOST,
    DB_PORT,
    DB_NAME
);

$pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

// Thiết lập charset và múi giờ cho phiên kết nối hiện tại.
$pdo->exec('SET NAMES utf8mb4');
$pdo->exec("SET time_zone = '+07:00'");

return $pdo;
