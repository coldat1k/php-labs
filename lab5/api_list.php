<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/db.php';

    $search = trim($_GET['q'] ?? '');

    if ($search !== '') {
        $stmt = $pdo->prepare("SELECT id, title, content, author, published_at FROM articles WHERE title ILIKE :q ORDER BY published_at DESC, id DESC");
        $stmt->execute([':q' => "%$search%"]);
    } else {
        $stmt = $pdo->query("SELECT id, title, content, author, published_at FROM articles ORDER BY published_at DESC, id DESC");
    }

    $articles = $stmt->fetchAll();
    echo json_encode($articles, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Помилка виконання: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}