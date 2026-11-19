<?php
$startTime = microtime(true);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/articles_repository.php';

initSecureSession();

function sendJsonResponse(bool $success, mixed $dataOrError, int $statusCode, float $startTime): void
{
    $elapsedMs  = round((microtime(true) - $startTime) * 1000, 2);
    $sqlQueries = DbProfiler::getCount();

    header("X-Execution-Time-Ms: {$elapsedMs}");
    header("X-Sql-Queries: {$sqlQueries}");

    http_response_code($statusCode);
    $payload = $success
        ? [
            'success' => true,
            'meta'    => [
                'execution_time_ms' => $elapsedMs,
                'sql_queries'       => $sqlQueries,
            ],
            'data'    => $dataOrError,
        ]
        : [
            'success' => false,
            'error'   => $dataOrError,
        ];

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo      = getDbConnection();
$method   = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;

if ($resource === 'csrf' && $method === 'GET') {
    sendJsonResponse(true, ['csrf_token' => getCsrfToken()], 200, $startTime);
}

if ($resource !== 'articles') {
    sendJsonResponse(false, 'Ресурс не знайдено', 404, $startTime);
}

$id     = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
$author = isset($_GET['author']) ? trim($_GET['author']) : null;
$recent = isset($_GET['recent']) ? filter_var($_GET['recent'], FILTER_VALIDATE_INT) : null;
$action = $_GET['action'] ?? null;

$rawInput  = file_get_contents('php://input');
$inputData = json_decode($rawInput, true) ?? $_POST;

try {
    if ($method === 'GET') {
        if ($id !== null) {
            if (!$id || $id <= 0) {
                sendJsonResponse(false, 'Некоректний ID', 400, $startTime);
            }
            $article = getArticleById($pdo, $id);
            if (!$article) {
                sendJsonResponse(false, "Статтю з ID {$id} не знайдено", 404, $startTime);
            }
            sendJsonResponse(true, $article, 200, $startTime);
        }

        if ($author !== null && $author !== '') {
            sendJsonResponse(true, findByAuthor($pdo, $author), 200, $startTime);
        }

        if ($recent !== null && $recent > 0) {
            sendJsonResponse(true, listRecent($pdo, $recent, 60), 200, $startTime);
        }

        sendJsonResponse(true, getAllArticlesWithAuthorCounts($pdo), 200, $startTime);
    } elseif ($method === 'POST') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($inputData['csrf_token'] ?? null);
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if ($sessionToken === '' || !hash_equals($sessionToken, (string)$token)) {
            sendJsonResponse(false, 'Недійсний або відсутній CSRF-токен', 403, $startTime);
        }

        if ($action === 'publish') {
            $targetId = filter_var($inputData['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$targetId || $targetId <= 0) {
                sendJsonResponse(false, 'Не вказано коректний id статті', 400, $startTime);
            }
            $updated = publishArticle($pdo, $targetId);
            if (!$updated) {
                sendJsonResponse(false, "Статтю з ID {$targetId} не знайдено", 404, $startTime);
            }
            sendJsonResponse(true, $updated, 200, $startTime);
        }

        if ($action === 'delete') {
            $targetId = filter_var($inputData['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$targetId || $targetId <= 0) {
                sendJsonResponse(false, 'Не вказано коректний id статті', 400, $startTime);
            }
            if (!deleteArticle($pdo, $targetId)) {
                sendJsonResponse(false, "Статтю з ID {$targetId} не знайдено", 404, $startTime);
            }
            sendJsonResponse(true, ['deleted_id' => $targetId], 200, $startTime);
        }

        $title       = trim($inputData['title'] ?? '');
        $content     = trim($inputData['content'] ?? '');
        $authorName  = trim($inputData['author'] ?? '');
        $publishedAt = trim($inputData['published_at'] ?? date('Y-m-d'));

        $errors = validateArticleData($title, $content, $authorName, $publishedAt);
        if (!empty($errors)) {
            sendJsonResponse(false, implode(' ', $errors), 400, $startTime);
        }

        $created = createArticle($pdo, $title, $content, $authorName, $publishedAt);
        sendJsonResponse(true, $created, 201, $startTime);
    } else {
        sendJsonResponse(false, 'Метод не підтримується', 405, $startTime);
    }
} catch (Throwable $e) {
    error_log('API execution error: ' . $e->getMessage());
    sendJsonResponse(false, 'Внутрішня помилка сервера', 500, $startTime);
}