<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    error_log('[lab4] ' . get_class($e) . ': ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Сталася внутрішня помилка. Спробуйте пізніше.';
});

$dsn = 'pgsql:host=127.0.0.1;port=5432;dbname=practicum4';

$pdo = new PDO($dsn, 'postgres', 'admin', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);
$pdo->exec("SET NAMES 'UTF8'");

return $pdo;
