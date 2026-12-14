<?php
/**
 * Authentication & Role Authorization Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

const ALLOWED_DIET_PREFERENCES = ['all', 'veg', 'non-veg', 'egg', 'vegan'];

function currentUser(PDO $pdo): ?array
{
    startSecureSession();
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !is_string($userId)) {
        return null;
    }
    $id = (int) $userId;
    if ($id <= 0) {
        return null;
    }

    static $cached = null;
    static $cachedId = null;
    if ($cached !== null && $cachedId === $id) {
        return $cached;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, diet_preference, role, created_at FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user_id']);
        return null;
    }

    $cachedId = $id;
    $cached = [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'diet_preference' => in_array($row['diet_preference'], ALLOWED_DIET_PREFERENCES, true)
            ? (string) $row['diet_preference']
            : 'all',
        'role' => (string) ($row['role'] ?: 'user'),
        'created_at' => (string) $row['created_at'],
    ];
    return $cached;
}

function loginUser(array $user): void
{
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    // Ensure fresh CSRF token after privilege boundary crossing
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logoutUser(): void
{
    startSecureSession();
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function requireAuth(PDO $pdo, bool $isApi = false, ?string $message = null): array
{
    $user = currentUser($pdo);
    if ($user !== null) {
        return $user;
    }

    if ($isApi) {
        jsonResponse([
            'status' => 'error',
            'message' => $message ?? 'Authentication required.',
        ], 401);
    }

    setFlash('info', $message ?? 'Please log in to continue.');
    $requestUri = sanitizeNextUrl($_SERVER['REQUEST_URI'] ?? 'index.php', 'index.php');
    header('Location: login.php?next=' . urlencode($requestUri));
    exit;
}

function requireAdmin(PDO $pdo, bool $isApi = false): array
{
    $user = requireAuth($pdo, $isApi, 'Admin access requires signing in.');
    if ($user['role'] === 'admin') {
        return $user;
    }

    if ($isApi) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Admin privileges are required for this action.',
        ], 403);
    }

    http_response_code(403);
    setFlash('error', 'You do not have permission to access the admin page.');
    header('Location: index.php');
    exit;
}
