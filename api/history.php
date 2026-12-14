<?php
/**
 * Viewing History Endpoint
 * GET    /api/history.php
 * DELETE /api/history.php  { recipe_id } OR { clear_all: true } OR ?recipe_id=... / ?clear_all=1
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

try {
    $pdo = Database::getConnection();
    $user = requireAuth($pdo, true);
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT r.*, h.viewed_at,
                    (SELECT COUNT(*) FROM favorites f WHERE f.recipe_id = r.id) AS fav_count
             FROM recipe_history h
             INNER JOIN recipes r ON r.id = h.recipe_id
             WHERE h.user_id = ?
             ORDER BY h.viewed_at DESC, h.id DESC'
        );
        $stmt->execute([$user['id']]);
        $rows = $stmt->fetchAll();

        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $ingMap = fetchRecipeIngredientsMap($pdo, $ids);

        $recipes = [];
        foreach ($rows as $row) {
            $rid = (int) $row['id'];
            $item = hydrateRecipeRow($row, $ingMap[$rid] ?? [], [], (int) ($row['fav_count'] ?? 0));
            $item['viewed_at'] = (string) $row['viewed_at'];
            $recipes[] = $item;
        }

        jsonResponse([
            'status' => 'ok',
            'count' => count($recipes),
            'recipes' => $recipes,
        ]);
    }

    if ($method === 'DELETE' || $method === 'POST') {
        $input = readJsonInput();
        if (empty($input)) {
            $input = $_POST;
        }
        requireCsrf(true, is_string($input['csrf_token'] ?? null) ? $input['csrf_token'] : null);

        $clearAll = filter_var($input['clear_all'] ?? $_GET['clear_all'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($clearAll) {
            $del = $pdo->prepare('DELETE FROM recipe_history WHERE user_id = ?');
            $del->execute([$user['id']]);
            jsonResponse(['status' => 'ok', 'message' => 'History cleared.', 'count' => 0]);
        }

        $recipeId = (int) ($input['recipe_id'] ?? $_GET['recipe_id'] ?? 0);
        if ($recipeId <= 0) {
            jsonResponse(['status' => 'error', 'message' => 'Valid recipe_id is required.'], 422);
        }

        $del = $pdo->prepare('DELETE FROM recipe_history WHERE user_id = ? AND recipe_id = ?');
        $del->execute([$user['id'], $recipeId]);
        jsonResponse(['status' => 'ok', 'message' => 'Removed from history.']);
    }

    jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    logServerError($e, 'api/history');
    jsonResponse(['status' => 'error', 'message' => 'Unable to manage history.'], 500);
}
