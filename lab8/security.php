<?php

function initSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function getCsrfToken(): string
{
    initSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfOrDie(?string $providedToken): void
{
    initSecureSession();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($sessionToken === '' || !hash_equals($sessionToken, (string)$providedToken)) {
        http_response_code(403);
        exit('Помилка безпеки: недійсний або відсутній CSRF-токен (403 Forbidden).');
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function validateArticleData(string $title, string $content, string $author, string $publishedAt): array
{
    $errors = [];
    $strLen = function_exists('mb_strlen') ? 'mb_strlen' : 'strlen';

    if ($title === '') {
        $errors[] = 'Заголовок статті не може бути порожнім.';
    } elseif ($strLen($title) > 255) {
        $errors[] = 'Заголовок статті не може перевищувати 255 символів.';
    }

    if ($content === '') {
        $errors[] = 'Текст статті не може бути порожнім.';
    }

    if ($author === '') {
        $errors[] = 'Ім’я автора обов’язкове.';
    } elseif ($strLen($author) > 100) {
        $errors[] = 'Ім’я автора не може перевищувати 100 символів.';
    }

    $dateObj = DateTime::createFromFormat('Y-m-d', $publishedAt);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $publishedAt) {
        $errors[] = 'Некоректний формат дати публікації (очікується РРРР-ММ-ДД).';
    }

    return $errors;
}

function setFlash(string $type, string $message): void
{
    initSecureSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    initSecureSession();
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}