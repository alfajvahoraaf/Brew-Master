<?php

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isset($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1;
}

function redirect(string $url): void
{
    header("Location: $url");
    exit();
}

function requireLogin(string $loginUrl = 'login.php'): void
{
    if (!isLoggedIn()) {
        redirect($loginUrl);
    }
}

function requireAdmin(string $loginUrl = 'login.php'): void
{
    if (!isLoggedIn() || !isAdmin()) {
        redirect($loginUrl);
    }
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function sanitize($data): string
{
    return htmlspecialchars(trim((string)($data ?? '')), ENT_QUOTES, 'UTF-8');
}

function formatDate($date): string
{
    if (empty($date)) {
        return 'N/A';
    }
    $ts = strtotime((string)$date);
    return $ts ? date('M d, Y', $ts) : 'N/A';
}

function validateEmail($email): bool
{
    return (bool)filter_var(trim((string)($email ?? '')), FILTER_VALIDATE_EMAIL);
}

/**
 * Resolve a product image path whether it is an external URL or a local file path.
 */
function resolveImageUrl(?string $path, string $prefix = ''): string
{
    $path = trim((string)($path ?? ''));
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    if (strpos($path, 'images/') === 0 || strpos($path, 'uploads/') === 0) {
        return $prefix . $path;
    }
    return $prefix . 'images/' . basename($path);
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Prevent CSV formula injection when exporting spreadsheet cells.
 */
function csvSafe($value): string
{
    $str = (string)($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}
