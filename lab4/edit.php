<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null) {
    header('Location: index.php');
    exit;
}

$article = findById($pdo, $id);
if ($article === null) {
    http_response_code(404);
    echo 'Статтю не знайдено.';
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author  = trim($_POST['author'] ?? '');
    $date    = trim($_POST['published_at'] ?? '');

    $error = validateArticle($title, $content, $author, $date);
    if ($error === '') {
        updateArticle($pdo, $id, $title, $content, $author, $date);
        header('Location: index.php');
        exit;
    }
    // Показуємо у формі те, що ввів користувач
    $article = ['id' => $id, 'title' => $title, 'content' => $content, 'author' => $author, 'published_at' => $date];
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагування статті</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Редагувати статтю #<?= (int) $article['id'] ?></h1>
    <?php if ($error): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post" action="edit.php?id=<?= (int) $article['id'] ?>">
        <div class="form-group">
            <label for="title">Заголовок статті</label>
            <input type="text" id="title" name="title" value="<?= htmlspecialchars($article['title']) ?>" required>
        </div>
        <div class="form-group">
            <label for="author">Автор</label>
            <input type="text" id="author" name="author" value="<?= htmlspecialchars($article['author']) ?>" required>
        </div>
        <div class="form-group">
            <label for="published_at">Дата публікації</label>
            <input type="date" id="published_at" name="published_at" value="<?= htmlspecialchars($article['published_at']) ?>" required>
        </div>
        <div class="form-group">
            <label for="content">Текст статті</label>
            <textarea id="content" name="content" rows="6" required><?= htmlspecialchars($article['content']) ?></textarea>
        </div>
        <button type="submit" class="btn">Оновити статтю</button>
        <a href="index.php" class="btn btn-danger">Скасувати</a>
    </form>
</div>
</body>
</html>
