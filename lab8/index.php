<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/articles_repository.php';

initSecureSession();
$csrfToken = getCsrfToken();
$pdo = getDbConnection();

if (isset($_GET['delete']) || (isset($_GET['action']) && $_SERVER['REQUEST_METHOD'] === 'GET')) {
    http_response_code(405);
    exit('Помилка 405: зміна або видалення даних через GET-запит заборонено.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrDie($_POST['csrf_token'] ?? null);
    $action = $_POST['action'] ?? 'create';

    try {
        if ($action === 'create') {
            $title       = trim($_POST['title'] ?? '');
            $content     = trim($_POST['content'] ?? '');
            $author      = trim($_POST['author'] ?? '');
            $publishedAt = trim($_POST['published_at'] ?? date('Y-m-d'));

            $errors = validateArticleData($title, $content, $author, $publishedAt);
            if (!empty($errors)) {
                http_response_code(400);
                setFlash('error', implode(' ', $errors));
                header('Location: index.php');
                exit;
            }

            createArticle($pdo, $title, $content, $author, $publishedAt);
            setFlash('success', 'Статтю успішно створено!');
            header('Location: index.php');
            exit;
        }

        if ($action === 'publish') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) {
                http_response_code(400);
                setFlash('error', 'Некоректний ідентифікатор статті.');
                header('Location: index.php');
                exit;
            }

            $updated = publishArticle($pdo, $id);
            setFlash($updated ? 'success' : 'error', $updated ? "Статтю #{$id} опубліковано поточною датою." : 'Статтю не знайдено.');
            header('Location: index.php');
            exit;
        }

        if ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) {
                http_response_code(400);
                setFlash('error', 'Некоректний ідентифікатор статті.');
                header('Location: index.php');
                exit;
            }

            $deleted = deleteArticle($pdo, $id);
            setFlash($deleted ? 'success' : 'error', $deleted ? "Статтю #{$id} успішно видалено." : 'Статтю не знайдено.');
            header('Location: index.php');
            exit;
        }
    } catch (Throwable $e) {
        error_log('Article action error: ' . $e->getMessage());
        setFlash('error', 'Виникла внутрішня помилка під час обробки запиту.');
        header('Location: index.php');
        exit;
    }
}

$authorFilter = trim($_GET['author'] ?? '');
$flash = getFlash();

try {
    $recentArticles = listRecent($pdo, 5, 60);
    $articles = ($authorFilter !== '')
        ? findByAuthor($pdo, $authorFilter)
        : getAllArticlesWithAuthorCounts($pdo);
} catch (Throwable $e) {
    error_log('Article fetch error: ' . $e->getMessage());
    $recentArticles = [];
    $articles = [];
    $flash = ['type' => 'error', 'message' => 'Не вдалося завантажити список статей.'];
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Практична №8 — Захищений Блог / CMS (Варіант 3)</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header class="header">
        <h1>Блог статей — Аудит безпеки (ПР №8)</h1>
        <p class="subtitle">Захист від SQL-ін’єкцій, Stored XSS, CSRF та небезпечних GET-запитів</p>
    </header>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Останні 5 статей (кеш TTL 60 с)</h2>
        <?php if (empty($recentArticles)): ?>
            <p class="muted">Немає статей для відображення.</p>
        <?php else: ?>
            <ul class="recent-list">
                <?php foreach ($recentArticles as $recent): ?>
                    <li>
                        <strong><?= e($recent['title']) ?></strong>
                        <span class="badge"><?= e($recent['author']) ?></span>
                        <span class="date"><?= e($recent['published_at']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="filter-bar">
        <form method="GET" action="index.php" class="filter-form">
            <input type="text" name="author" value="<?= e($authorFilter) ?>" placeholder="Фільтр за точним ім’ям автора (наприклад, Автор_1)...">
            <button type="submit" class="btn btn-primary">Фільтрувати</button>
            <?php if ($authorFilter !== ''): ?>
                <a href="index.php" class="btn btn-secondary">Скинути</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="table-wrap">
<section class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Заголовок та зміст (XSS-захист)</th>
                    <th>Автор (усього статей)</th>
                    <th>Дата</th>
                    <th>Захищені дії (POST + CSRF)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($articles)): ?>
                    <tr><td colspan="5" class="muted">Статей за вашим запитом не знайдено.</td></tr>
                <?php else: ?>
                    <?php foreach ($articles as $index => $article): ?>
                        <tr class="<?= $index >= 10 ? 'hidden-row' : '' ?>">
                            <td><?= e($article['id']) ?></td>
                            <td>
                                <div class="article-title"><?= e($article['title']) ?></div>
                                <div class="article-content"><?= nl2br(e($article['content'])) ?></div>
                            </td>
                            <td>
                                <?= e($article['author']) ?>
                                <span class="badge"><?= e($article['author_articles_count']) ?></span>
                            </td>
                            <td><?= e($article['published_at']) ?></td>
                            <td class="actions-cell">
                                <form method="POST" action="index.php" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="publish">
                                    <input type="hidden" name="id" value="<?= e($article['id']) ?>">
                                    <button type="submit" class="btn btn-success btn-sm">Опублікувати</button>
                                </form>

                                <a href="edit.php?id=<?= e($article['id']) ?>" class="btn btn-warning btn-sm">Редагувати</a>

                                <form method="POST" action="index.php" class="inline-form" onsubmit="return confirm('Ви дійсно хочете видалити цю статтю?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($article['id']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Видалити</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if (count($articles) > 10): ?>
            <div class="table-footer" id="table-footer">
                <button type="button" id="show-all-btn" class="btn btn-secondary">
                    Показати ще (усього <?= count($articles) ?>)
                </button>
            </div>
        <?php endif; ?>
    </section>
    </section>

    <section class="card">
        <h2>Додати нову статтю</h2>
        <form method="POST" action="index.php">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="create">

            <div class="form-group">
                <label for="title">Заголовок статті *</label>
                <input type="text" id="title" name="title" maxlength="255" required>
            </div>

            <div class="form-group">
                <label for="author">Автор *</label>
                <input type="text" id="author" name="author" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="published_at">Дата публікації *</label>
                <input type="date" id="published_at" name="published_at" value="<?= e(date('Y-m-d')) ?>" required>
            </div>

            <div class="form-group">
                <label for="content">Текст статті *</label>
                <textarea id="content" name="content" rows="4" required></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Зберегти статтю</button>
        </form>
    </section>
</div>
<script>
document.getElementById('show-all-btn')?.addEventListener('click', function () {
    document.querySelectorAll('.hidden-row').forEach(row => row.classList.remove('hidden-row'));
    document.getElementById('table-footer')?.remove();
});
</script>
</body>
</html>