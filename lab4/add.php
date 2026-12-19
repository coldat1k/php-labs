<?php
$pdo = require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$title   = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$author  = trim($_POST['author'] ?? '');
$date    = trim($_POST['published_at'] ?? '');

$error = validateArticle($title, $content, $author, $date);
if ($error !== '') {
    header('Location: index.php?error=' . ($title === '' || $content === '' || $author === '' ? 'empty' : 'date'));
    exit;
}

addArticle($pdo, $title, $content, $author, $date);
header('Location: index.php');
exit;
