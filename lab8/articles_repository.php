<?php
require_once __DIR__ . '/cache.php';

function getAllArticlesWithAuthorCounts(PDO $pdo): array
{
    $articles = $pdo->query("SELECT id, title, content, author, published_at FROM articles ORDER BY published_at DESC, id DESC")->fetchAll();
    $countsByAuthor = $pdo->query("SELECT author, COUNT(*) AS cnt FROM articles GROUP BY author")->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach ($articles as &$article) {
        $article['author_articles_count'] = (int)($countsByAuthor[$article['author']] ?? 0);
    }

    return $articles;
}

function findByAuthor(PDO $pdo, string $author): array
{
    $stmt = $pdo->prepare("SELECT id, title, content, author, published_at FROM articles WHERE author = :author ORDER BY published_at DESC, id DESC");
    $stmt->execute([':author' => $author]);
    $articles = $stmt->fetchAll();

    $count = count($articles);
    foreach ($articles as &$article) {
        $article['author_articles_count'] = $count;
    }

    return $articles;
}

function listRecent(PDO $pdo, int $limit = 5, int $ttlSeconds = 60): array
{
    $cacheKey = "recent_articles_{$limit}";
    $cached = cacheGet($cacheKey, $ttlSeconds);

    if ($cached !== null) {
        return $cached;
    }

    $stmt = $pdo->prepare("SELECT id, title, content, author, published_at FROM articles ORDER BY published_at DESC, id DESC LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $recent = $stmt->fetchAll();

    cacheSet($cacheKey, $recent);
    return $recent;
}

function getArticleById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, title, content, author, published_at FROM articles WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createArticle(PDO $pdo, string $title, string $content, string $author, string $publishedAt): array
{
    $stmt = $pdo->prepare("INSERT INTO articles (title, content, author, published_at) VALUES (:title, :content, :author, :published_at) RETURNING id, title, content, author, published_at");
    $stmt->execute([
        ':title'        => $title,
        ':content'      => $content,
        ':author'       => $author,
        ':published_at' => $publishedAt,
    ]);

    cacheInvalidateAll();
    return $stmt->fetch();
}

function updateArticle(PDO $pdo, int $id, string $title, string $content, string $author, string $publishedAt): ?array
{
    $stmt = $pdo->prepare("UPDATE articles SET title = :title, content = :content, author = :author, published_at = :published_at WHERE id = :id RETURNING id, title, content, author, published_at");
    $stmt->execute([
        ':id'           => $id,
        ':title'        => $title,
        ':content'      => $content,
        ':author'       => $author,
        ':published_at' => $publishedAt,
    ]);

    $updated = $stmt->fetch();
    if ($updated) {
        cacheInvalidateAll();
    }
    return $updated ?: null;
}

function publishArticle(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("UPDATE articles SET published_at = CURRENT_DATE WHERE id = :id RETURNING id, title, content, author, published_at");
    $stmt->execute([':id' => $id]);
    $updated = $stmt->fetch();

    if ($updated) {
        cacheInvalidateAll();
    }
    return $updated ?: null;
}

function deleteArticle(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $deleted = $stmt->rowCount() > 0;

    if ($deleted) {
        cacheInvalidateAll();
    }
    return $deleted;
}