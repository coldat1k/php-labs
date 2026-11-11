<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

function sendResponse(bool $success, $dataOrError, int $statusCode = 200): void {
    http_response_code($statusCode);
    $payload = $success ? ['success' => true, 'data' => $dataOrError] : ['success' => false, 'error' => $dataOrError];
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$method   = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;
$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action   = $_GET['action'] ?? null;

$rawInput = file_get_contents('php://input');
$inputData = json_decode($rawInput, true) ?? $_POST;

if ($resource !== 'articles') {
    sendResponse(false, 'Resource not found or unsupported', 404);
}

try {
    if ($method === 'GET') {
        if ($id !== null) {
            getArticleById($pdo, $id);
        } else {
            getArticlesList($pdo);
        }
    } elseif ($method === 'POST') {
        if ($action === 'publish') {
            publishArticle($pdo, $inputData);
        } else {
            createArticle($pdo, $inputData);
        }
    } else {
        sendResponse(false, 'Method Not Allowed', 405);
    }
} catch (Throwable $e) {
    sendResponse(false, 'Server error: ' . $e->getMessage(), 500);
}

function getArticlesList(PDO $pdo): void {
    $stmt = $pdo->query("SELECT * FROM articles ORDER BY published_at DESC, id DESC");
    $articles = $stmt->fetchAll();
    sendResponse(true, $articles, 200);
}

function getArticleById(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $article = $stmt->fetch();

    if (!$article) {
        sendResponse(false, "Article with ID $id not found", 404);
    }

    sendResponse(true, $article, 200);
}

function createArticle(PDO $pdo, array $input): void {
    $title   = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');
    $author  = trim($input['author'] ?? '');
    $date    = trim($input['published_at'] ?? date('Y-m-d'));

    if (empty($title) || empty($content) || empty($author)) {
        sendResponse(false, 'Missing required fields: title, content, author are required', 400);
    }

    $stmt = $pdo->prepare("INSERT INTO articles (title, content, author, published_at) VALUES (:title, :content, :author, :published_at) RETURNING id");
    $stmt->execute([
        ':title'        => $title,
        ':content'      => $content,
        ':author'       => $author,
        ':published_at' => $date
    ]);

    $newId = $stmt->fetchColumn();

    $getStmt = $pdo->prepare("SELECT * FROM articles WHERE id = :id");
    $getStmt->execute([':id' => $newId]);
    
    sendResponse(true, $getStmt->fetch(), 201);
}

function publishArticle(PDO $pdo, array $input): void {
    $id = isset($input['id']) ? (int)$input['id'] : null;

    if (!$id) {
        sendResponse(false, 'Missing required field: id', 400);
    }

    $stmt = $pdo->prepare("UPDATE articles SET published_at = CURRENT_DATE WHERE id = :id RETURNING *");
    $stmt->execute([':id' => $id]);
    $updatedArticle = $stmt->fetch();

    if (!$updatedArticle) {
        sendResponse(false, "Article with ID $id not found", 404);
    }

    sendResponse(true, $updatedArticle, 200);
}