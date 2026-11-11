<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Метод не підтримується'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$title = trim($input['title'] ?? '');
$content = trim($input['content'] ?? '');
$author = trim($input['author'] ?? '');
$published_at = trim($input['published_at'] ?? date('Y-m-d'));

if (empty($title) || empty($content) || empty($author)) {
    http_response_code(400);
    echo json_encode(['error' => 'Заповніть усі обов’язкові поля!'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO articles (title, content, author, published_at) VALUES (:title, :content, :author, :published_at) RETURNING id");
    $stmt->execute([
        ':title' => $title,
        ':content' => $content,
        ':author' => $author,
        ':published_at' => $published_at
    ]);

    $newId = $stmt->fetchColumn();

    http_response_code(201);
    echo json_encode([
        'status' => 'success',
        'article' => [
            'id' => $newId,
            'title' => $title,
            'content' => $content,
            'author' => $author,
            'published_at' => $published_at
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Помилка збереження запису: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}