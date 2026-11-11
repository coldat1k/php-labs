<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: index.php');
    exit;
}

// Отримання статті за ID
$stmt = $pdo->prepare("SELECT * FROM articles WHERE id = :id");
$stmt->execute([':id' => $id]);
$article = $stmt->fetch();

if (!$article) {
    die("Статтю не знайдено!");
}

// Обробка оновлення (UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $published_at = $_POST['published_at'] ?? date('Y-m-d');

    $updateStmt = $pdo->prepare("UPDATE articles SET title = :title, content = :content, author = :author, published_at = :published_at WHERE id = :id");
    $updateStmt->execute([
        ':title' => $title,
        ':content' => $content,
        ':author' => $author,
        ':published_at' => $published_at,
        ':id' => $id
    ]);

    header('Location: index.php');
    exit;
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
    <h1>Редагувати статтю #<?= htmlspecialchars($article['id']) ?></h1>

    <form method="post" action="edit.php?id=<?= htmlspecialchars($article['id']) ?>">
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