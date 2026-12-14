<?php
/**
 * Security, Session, CSRF, Escaping & Flash Helpers
 */

declare(strict_types=1);

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) === '443');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $candidate = null): bool
{
    startSecureSession();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    $token = $candidate;
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    }

    if (!is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}

function requireCsrf(bool $isApi = false, ?string $candidate = null): void
{
    if (verifyCsrf($candidate)) {
        return;
    }

    if ($isApi) {
        jsonResponse(['status' => 'error', 'message' => 'Invalid or expired security token. Please refresh and try again.'], 403);
    }

    http_response_code(403);
    setFlash('error', 'Your session token expired. Please try submitting the form again.');
    $back = sanitizeNextUrl($_SERVER['HTTP_REFERER'] ?? '', 'index.php');
    header('Location: ' . $back);
    exit;
}

function setFlash(string $type, string $message): void
{
    startSecureSession();
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consumeFlash(): ?array
{
    startSecureSession();
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function sanitizeNextUrl(?string $next, string $fallback = 'index.php'): string
{
    $raw = trim((string) $next);
    if ($raw === '') {
        return $fallback;
    }

    // If full URL from same host (e.g. HTTP_REFERER), extract path + query
    if (preg_match('#^https?://#i', $raw)) {
        $parsed = parse_url($raw);
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if (!is_array($parsed) || ($parsed['host'] ?? '') !== '' && strcasecmp((string) ($parsed['host'] ?? ''), explode(':', $host)[0]) !== 0) {
            return $fallback;
        }
        $path = ltrim((string) ($parsed['path'] ?? ''), '/');
        $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
        $raw = $path . $query;
    }

    if ($raw === '' || str_starts_with($raw, '//') || str_contains($raw, '://') || str_contains($raw, '\\') || preg_match('/[\r\n]/', $raw)) {
        return $fallback;
    }

    return ltrim($raw, '/');
}

function readJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function logServerError(Throwable $e, string $context = ''): void
{
    $prefix = $context !== '' ? "[{$context}] " : '';
    error_log($prefix . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
}
