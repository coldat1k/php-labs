<?php
$host = '127.0.0.1';
$db   = 'practicum4';
$user = 'postgres';
$pass = 'admin';
$charset = 'utf8mb4';

$dsn = "pgsql:host=127.0.0.1;port=5432;dbname=practicum4";$options = 
[
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Помилка підключення до бази даних: " . $e->getMessage());
}