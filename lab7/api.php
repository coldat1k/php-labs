<?php
$startTime = microtime(true);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/articles_repository.php';

function sendJsonResponse(bool $success, mixed $dataOrError, int $statusCode, float $startTime): void
{
    $elapsedMs  = round((microtime(true) - $startTime) * 1000, 2);
    $peakMemMb  = round(memory_get_peak_usage(true) / 1024 / 1024, 2);
    $sqlQueries = DbProfiler::getCount();

    header("X-Execution-Time-Ms: {$elapsedMs}");
    header("X-Peak-Memory-Mb: {$peakMemMb}");
    header("X-Sql-Queries: {$sqlQueries}");

    error_log(sprintf(
        '[API %s] Час: %.2f мс | Пам’ять: %.2f МБ | SQL-запитів: %d',
        $_SERVER['REQUEST_URI'] ?? '',
        $elapsedMs,
        $peakMemMb,
        $sqlQueries
    ));

    http_response_code($statusCode);
    $payload = $success
        ? [
            'success' => true,
            'meta'    => [
                'execution_time_ms' => $elapsedMs,
                'peak_memory_mb'    => $peakMemMb,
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
$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;
$author   = isset($_GET['author']) ? trim($_GET['author']) : null;
$recent   = isset($_GET['recent']) ? (int)$_GET['recent'] : null;
$action   = $_GET['action'] ?? null;
$mode     = $_GET['mode'] ?? 'fast';

$rawInput  = file_get_contents('php://input');
$inputData = json_decode($rawInput, true) ?? $_POST;

if ($resource !== 'articles') {
    sendJsonResponse(false, 'Ресурс не знайдено', 404, $startTime);
}

try {
    if ($method === 'GET') {
        if ($id !== null) {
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

        $articles = ($mode === 'slow') ? getArticlesSlow($pdo) : getArticlesFast($pdo);
        sendJsonResponse(true, $articles, 200, $startTime);
    } elseif ($method === 'POST') {
        if ($action === 'publish') {
            $targetId = isset($inputData['id']) ? (int)$inputData['id'] : 0;
            if ($targetId <= 0) {
                sendJsonResponse(false, 'Не вказано коректний id статті', 400, $startTime);
            }
            $updated = publishArticle($pdo, $targetId);
            if (!$updated) {
                sendJsonResponse(false, "Статтю з ID {$targetId} не знайдено", 404, $startTime);
            }
            sendJsonResponse(true, $updated, 200, $startTime);
        }

        if ($action === 'delete') {
            $targetId = isset($inputData['id']) ? (int)$inputData['id'] : 0;
            if ($targetId <= 0) {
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

        if ($title === '' || $content === '' || $authorName === '') {
            sendJsonResponse(false, 'Обов’язкові поля: title, content, author', 400, $startTime);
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