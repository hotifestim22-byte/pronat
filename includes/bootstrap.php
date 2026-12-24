<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/../config/database.php';

function db(): PDO
{
    return $GLOBALS['pdo'];
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function isValidCsrfToken(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function offerLabelText(string $label): string
{
    return localizedText([
        'new' => 'E re',
        'discount' => 'Zbritje',
        'reserved' => 'E rezervuar',
        'sold' => 'E shitur',
    ][$label] ?? '');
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

function propertyRatingSummary(float $average, int $count): string
{
    if ($count === 0) {
        return '<span class="rating-empty">' . e(localizedText('Nuk ka ende vlerësime')) . '</span>';
    }

    $stars = max(0, min(5, (int)round($average)));
    $ratingCountLabel = localizedText($count === 1 ? 'vlerësim' : 'vlerësime');
    return '<span class="rating-summary"><span class="rating-stars" aria-hidden="true">'
        . str_repeat('★', $stars) . str_repeat('☆', 5 - $stars)
        . '</span><span class="rating-score">' . number_format($average, 1, '.', ',')
        . ' / 5 · ' . $count . ' ' . e($ratingCountLabel) . '</span></span>';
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

