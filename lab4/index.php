<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $published_at = $_POST['published_at'] ?? date('Y-m-d');

    if (empty($title) || empty($content) || empty($author)) {
        $error = 'Усі поля є обов’язковими для заповнення!';
    } else {
        $stmt = $pdo->prepare("INSERT INTO articles (title, content, author, published_at) VALUES (:title, :content, :author, :published_at)");
        $stmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':author' => $author,
            ':published_at' => $published_at
        ]);
        header('Location: index.php');
        exit;
    }
}

$stmt = $pdo->query("SELECT * FROM articles ORDER BY published_at DESC");
$articles = $stmt->fetchAll();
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

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Заголовок</th>
                <th>Автор</th>
                <th>Дата</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($articles as $article): ?>
                <tr>
                    <td><?= htmlspecialchars($article['id']) ?></td>
                    <td><strong><?= htmlspecialchars($article['title']) ?></strong></td>
                    <td><?= htmlspecialchars($article['author']) ?></td>
                    <td><?= htmlspecialchars($article['published_at']) ?></td>
                    <td class="actions">
                        <a href="edit.php?id=<?= $article['id'] ?>" class="btn btn-sm">Редагувати</a>
                        <a href="delete.php?id=<?= $article['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Видалити статтю?');">Видалити</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="card">
        <h2>Додати нову статтю</h2>
        <?php if ($error): ?>
            <p style="color: red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="post" action="index.php">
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