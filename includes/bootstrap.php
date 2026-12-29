<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';

function db(): PDO
{
    return $GLOBALS['pdo'];
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function currentLanguage(): string
{
    $language = $_GET['lang'] ?? $_SESSION['lang'] ?? 'sq';
    if (!is_string($language) || !in_array($language, ['sq', 'en', 'de', 'it'], true)) {
        $language = 'sq';
    }

    $_SESSION['lang'] = $language;
    return $language;
}

function localizedText(string $text): string
{
    return $text;
}

function propertyUploadDirectory(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
}

function propertyImageUrl(string $imagePath): string
{
    $fileName = basename(str_replace(['/', '\\'], '/', $imagePath));
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $basePath = rtrim(dirname($scriptName), '/');
    if ($basePath === '' || $basePath === '.' || $basePath === '/') {
        $basePath = '';
    }

    return $basePath . '/image.php?file=' . rawurlencode($fileName);
}

function offerLabelText(string $label): string
{
    return [
        'new' => 'E re',
        'discount' => 'Zbritje',
        'reserved' => 'E rezervuar',
        'sold' => 'E shitur',
    ][$label] ?? '';
}

function offerLabelClass(string $label): string
{
    return [
        'new' => 'text-bg-info',
        'discount' => 'text-bg-danger',
        'reserved' => 'text-bg-warning',
        'sold' => 'text-bg-secondary',
    ][$label] ?? 'text-bg-secondary';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        redirect('/login.php');
    }
    return $user;
}

function requireRole(array $roles): array
{
    $user = requireLogin();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Nuk keni leje për këtë faqe.');
    }
    return $user;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

