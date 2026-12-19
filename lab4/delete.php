<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Видалення змінює дані, тому приймаємо тільки POST (GET-посилання може спрацювати від префетчу чи краулера).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id !== false && $id !== null) {
        deleteArticle($pdo, $id);
    }
}

header('Location: index.php');
exit;
