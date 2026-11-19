<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/articles_repository.php';

initSecureSession();
$csrfToken = getCsrfToken();
$pdo = getDbConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrDie($_POST['csrf_token'] ?? null);
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        http_response_code(400);
        setFlash('error', 'Некоректний ID статті.');
        header('Location: index.php');
        exit;
    }

    $title       = trim($_POST['title'] ?? '');
    $content     = trim($_POST['content'] ?? '');
    $author      = trim($_POST['author'] ?? '');
    $publishedAt = trim($_POST['published_at'] ?? '');

    $errors = validateArticleData($title, $content, $author, $publishedAt);
    if (!empty($errors)) {
        http_response_code(400);
        setFlash('error', implode(' ', $errors));
        header("Location: edit.php?id={$id}");
        exit;
    }

    try {
        $updated = updateArticle($pdo, $id, $title, $content, $author, $publishedAt);
        setFlash($updated ? 'success' : 'error', $updated ? "Статтю #{$id} оновлено." : 'Статтю не знайдено.');
        header('Location: index.php');
        exit;
    } catch (Throwable $e) {
        error_log('Article update error: ' . $e->getMessage());
        setFlash('error', 'Помилка під час оновлення статті.');
        header("Location: edit.php?id={$id}");
        exit;
    }
}

if (!$id || $id <= 0) {
    http_response_code(400);
    exit('Некоректний ідентифікатор статті.');
}

$article = getArticleById($pdo, $id);
if (!$article) {
    http_response_code(404);
    exit('Статтю не знайдено.');
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редагування статті #<?= e($article['id']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Редагування статті #<?= e($article['id']) ?></h1>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <section class="card">
        <form method="POST" action="edit.php">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= e($article['id']) ?>">

            <div class="form-group">
                <label for="title">Заголовок статті *</label>
                <input type="text" id="title" name="title" value="<?= e($article['title']) ?>" maxlength="255" required>
            </div>

            <div class="form-group">
                <label for="author">Автор *</label>
                <input type="text" id="author" name="author" value="<?= e($article['author']) ?>" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="published_at">Дата публікації *</label>
                <input type="date" id="published_at" name="published_at" value="<?= e($article['published_at']) ?>" required>
            </div>

            <div class="form-group">
                <label for="content">Текст статті *</label>
                <textarea id="content" name="content" rows="6" required><?= e($article['content']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Зберегти зміни</button>
            <a href="index.php" class="btn btn-secondary">Скасувати</a>
        </form>
    </section>
</div>
</body>
</html>