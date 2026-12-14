<?php
/**
 * User Profile Endpoint
 * GET  /api/profile.php
 * POST /api/profile.php  { name, diet_preference }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

try {
    $pdo = Database::getConnection();
    $user = requireAuth($pdo, true);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT i.id, i.name, i.category, i.is_staple, i.dietary_flag
             FROM user_ingredients ui
             INNER JOIN ingredients i ON i.id = ui.ingredient_id
             WHERE ui.user_id = ?
             ORDER BY i.category ASC, i.name ASC'
        );
        $stmt->execute([$user['id']]);
        $items = $stmt->fetchAll();

        jsonResponse([
            'status' => 'ok',
            'user' => $user,
            'ingredients' => array_map(static fn (array $r): array => [
                'id' => (int) $r['id'],
                'name' => (string) $r['name'],
                'category' => (string) $r['category'],
                'is_staple' => (bool) $r['is_staple'],
                'dietary_flag' => (string) $r['dietary_flag'],
            ], $items),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT') {
        $input = readJsonInput();
        if (empty($input)) {
            $input = $_POST;
        }
        requireCsrf(true, is_string($input['csrf_token'] ?? null) ? $input['csrf_token'] : null);

        $name = trim((string) ($input['name'] ?? ''));
        $dietPref = strtolower(trim((string) ($input['diet_preference'] ?? 'all')));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            jsonResponse(['status' => 'error', 'message' => 'Name must be between 2 and 80 characters.'], 422);
        }
        if (!in_array($dietPref, ALLOWED_DIET_PREFERENCES, true)) {
            jsonResponse(['status' => 'error', 'message' => 'Invalid diet preference selected.'], 422);
        }

        $upd = $pdo->prepare('UPDATE users SET name = ?, diet_preference = ? WHERE id = ?');
        $upd->execute([$name, $dietPref, $user['id']]);

        jsonResponse([
            'status' => 'ok',
            'message' => 'Profile updated.',
            'user' => [
                'id' => $user['id'],
                'name' => $name,
                'email' => $user['email'],
                'diet_preference' => $dietPref,
                'role' => $user['role'],
            ],
        ]);
    }

    jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    logServerError($e, 'api/profile');
    jsonResponse(['status' => 'error', 'message' => 'Profile request failed.'], 500);
}
