<?php
/**
 * Auth Status & Session API
 * GET  /api/auth.php -> returns current user + CSRF token
 * POST /api/auth.php -> login / register / logout
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

try {
    $pdo = Database::getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $user = currentUser($pdo);
        jsonResponse([
            'status' => 'ok',
            'authenticated' => $user !== null,
            'user' => $user,
            'csrf_token' => csrfToken(),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
    }

    $input = readJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }

    requireCsrf(true, is_string($input['csrf_token'] ?? null) ? $input['csrf_token'] : null);

    $action = strtolower(trim((string) ($input['action'] ?? '')));

    if ($action === 'logout') {
        logoutUser();
        jsonResponse(['status' => 'ok', 'authenticated' => false, 'csrf_token' => csrfToken()]);
    }

    if ($action === 'login') {
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            jsonResponse(['status' => 'error', 'message' => 'Email and password are required.'], 422);
        }

        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, diet_preference, role FROM users WHERE LOWER(email) = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            jsonResponse(['status' => 'error', 'message' => 'Invalid email or password.'], 401);
        }

        loginUser($user);
        jsonResponse([
            'status' => 'ok',
            'user' => currentUser($pdo),
            'csrf_token' => csrfToken(),
        ]);
    }

    if ($action === 'register') {
        $name = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $dietPref = (string) ($input['diet_preference'] ?? 'all');
        if (!in_array($dietPref, ALLOWED_DIET_PREFERENCES, true)) {
            $dietPref = 'all';
        }

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            jsonResponse(['status' => 'error', 'message' => 'Name must be between 2 and 80 characters.'], 422);
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['status' => 'error', 'message' => 'Valid email is required.'], 422);
        }
        if (strlen($password) < 6) {
            jsonResponse(['status' => 'error', 'message' => 'Password must be at least 6 characters.'], 422);
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            jsonResponse(['status' => 'error', 'message' => 'An account with this email already exists.'], 409);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO users (name, email, password_hash, diet_preference, role) VALUES (?, ?, ?, ?, 'user')"
        );
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $dietPref]);
        $userId = (int) $pdo->lastInsertId();
        loginUser(['id' => $userId]);

        jsonResponse([
            'status' => 'ok',
            'user' => currentUser($pdo),
            'csrf_token' => csrfToken(),
        ], 201);
    }

    jsonResponse(['status' => 'error', 'message' => 'Unsupported auth action.'], 400);
} catch (Throwable $e) {
    logServerError($e, 'api/auth');
    jsonResponse(['status' => 'error', 'message' => 'Authentication request failed.'], 500);
}
