<?php

function listAll(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM articles ORDER BY published_at DESC, id DESC')->fetchAll();
}

function findByAuthor(PDO $pdo, string $author): array
{
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE author = :author ORDER BY published_at DESC, id DESC');
    $stmt->execute([':author' => $author]);
    return $stmt->fetchAll();
}

function listRecent(PDO $pdo, int $limit): array
{
    $stmt = $pdo->prepare('SELECT * FROM articles ORDER BY published_at DESC, id DESC LIMIT :limit');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function findById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function addArticle(PDO $pdo, string $title, string $content, string $author, string $publishedAt): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO articles (title, content, author, published_at)
         VALUES (:title, :content, :author, :published_at)
         RETURNING id'
    );
    $stmt->execute([
        ':title'        => $title,
        ':content'      => $content,
        ':author'       => $author,
        ':published_at' => $publishedAt,
    ]);
    return (int) $stmt->fetchColumn();
}

function updateArticle(PDO $pdo, int $id, string $title, string $content, string $author, string $publishedAt): int
{
    $stmt = $pdo->prepare(
        'UPDATE articles
            SET title = :title, content = :content, author = :author, published_at = :published_at
          WHERE id = :id'
    );
    $stmt->execute([
        ':title'        => $title,
        ':content'      => $content,
        ':author'       => $author,
        ':published_at' => $publishedAt,
        ':id'           => $id,
    ]);
    return $stmt->rowCount();
}

function deleteArticle(PDO $pdo, int $id): int
{
    $stmt = $pdo->prepare('DELETE FROM articles WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount();
}

function validateArticle(string $title, string $content, string $author, string $date): string
{
    if ($title === '' || $content === '' || $author === '') {
        return 'Усі поля є обов’язковими для заповнення.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return 'Некоректна дата публікації.';
    }
    return '';
}
