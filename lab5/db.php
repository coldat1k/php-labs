<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

$host = '127.0.0.1';
$port = '5432';
$db   = 'practicum4';
$user = 'postgres';
$pass = 'admin';

$dsn = "pgsql:host=$host;port=$port;dbname=$db";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['error' => 'Помилка підключення до БД: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}