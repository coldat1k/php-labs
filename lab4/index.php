<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$author = trim($_GET['author'] ?? '');
$limitRaw = trim($_GET['limit'] ?? '');

if ($author !== '') {
    $articles = findByAuthor($pdo, $author);
    $heading  = 'Статті автора: ' . $author;
} elseif ($limitRaw !== '') {
    $limit = filter_var($limitRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    if ($limit === false) {
        $limit = 5;
    }
    $articles = listRecent($pdo, $limit);
    $heading  = 'Останні статті: ' . $limit;
} else {
    $articles = listAll($pdo);
    $heading  = 'Усі статті';
}

$errors = [
    'empty' => 'Усі поля є обов’язковими для заповнення.',
    'date'  => 'Некоректна дата публікації.',
];
$error = $errors[$_GET['error'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Практична №4 — PDO & MySQL</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Управління статтями (PDO / CRUD)</h1>

    <form method="get" action="index.php" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
        <div class="form-group" style="margin:0">
            <label for="f-author">За автором</label>
            <input type="text" id="f-author" name="author" value="<?= htmlspecialchars($author) ?>">
        </div>
        <button type="submit" class="btn">Знайти</button>
    </form>
    <form method="get" action="index.php" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; margin-top:10px;">
        <div class="form-group" style="margin:0">
            <label for="f-limit">Останні N статей</label>
            <input type="number" id="f-limit" name="limit" min="1" max="100" value="5">
        </div>
        <button type="submit" class="btn">Показати</button>
        <a href="index.php" class="btn btn-danger">Скинути</a>
    </form>

    <h2 style="margin-top:25px"><?= htmlspecialchars($heading) ?></h2>
    <table>
        <thead>
            <tr><th>#</th><th>Заголовок</th><th>Автор</th><th>Дата</th><th>Дії</th></tr>
        </thead>
        <tbody>
            <?php foreach ($articles as $article): ?>
                <tr>
                    <td><?= (int) $article['id'] ?></td>
                    <td><strong><?= htmlspecialchars($article['title']) ?></strong></td>
                    <td><?= htmlspecialchars($article['author']) ?></td>
                    <td><?= htmlspecialchars($article['published_at']) ?></td>
                    <td class="actions">
                        <a href="edit.php?id=<?= (int) $article['id'] ?>" class="btn btn-sm">Редагувати</a>
                        <form method="post" action="delete.php" onsubmit="return confirm('Видалити статтю?');">
                            <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Видалити</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$articles): ?>
                <tr><td colspan="5">Нічого не знайдено.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="card">
        <h2>Додати нову статтю</h2>
        <?php if ($error): ?>
            <p style="color: red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="post" action="add.php">
            <div class="form-group">
                <label for="title">Заголовок статті</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="author">Автор</label>
                <input type="text" id="author" name="author" required>
            </div>
            <div class="form-group">
                <label for="published_at">Дата публікації</label>
                <input type="date" id="published_at" name="published_at" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label for="content">Текст статті</label>
                <textarea id="content" name="content" rows="4" required></textarea>
            </div>
            <button type="submit" class="btn">Зберегти статтю</button>
        </form>
    </div>
</div>
</body>
</html>
