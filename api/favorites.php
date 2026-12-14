<?php
/**
 * Favourites Endpoint
 * GET    /api/favorites.php
 * POST   /api/favorites.php  { recipe_id, action?: 'toggle'|'add'|'remove' }
 * DELETE /api/favorites.php  { recipe_id } OR ?recipe_id=...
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
            'SELECT r.*, f.created_at AS favorited_at,
                    (SELECT COUNT(*) FROM favorites f2 WHERE f2.recipe_id = r.id) AS fav_count
             FROM favorites f
             INNER JOIN recipes r ON r.id = f.recipe_id
             WHERE f.user_id = ?
             ORDER BY f.created_at DESC, f.id DESC'
        );
        $stmt->execute([$user['id']]);
        $rows = $stmt->fetchAll();

        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $ingMap = fetchRecipeIngredientsMap($pdo, $ids);

        $recipes = [];
        foreach ($rows as $row) {
            $rid = (int) $row['id'];
            $item = hydrateRecipeRow($row, $ingMap[$rid] ?? [], [], (int) ($row['fav_count'] ?? 0));
            $item['favorited_at'] = (string) $row['favorited_at'];
            $recipes[] = $item;
        }

        jsonResponse([
            'status' => 'ok',
            'count' => count($recipes),
            'recipes' => $recipes,
        ]);
    }

    $input = readJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }
    requireCsrf(true, is_string($input['csrf_token'] ?? null) ? $input['csrf_token'] : null);

    $recipeId = (int) ($input['recipe_id'] ?? $_GET['recipe_id'] ?? 0);
    if ($recipeId <= 0) {
        jsonResponse(['status' => 'error', 'message' => 'Valid recipe_id is required.'], 422);
    }

    if ($method === 'POST') {
        $action = strtolower(trim((string) ($input['action'] ?? 'toggle')));
        $existsStmt = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND recipe_id = ?');
        $existsStmt->execute([$user['id'], $recipeId]);
        $existing = $existsStmt->fetch();

        $isFav = false;
        if ($action === 'remove' || ($action === 'toggle' && $existing)) {
            $del = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?');
            $del->execute([$user['id'], $recipeId]);
            $isFav = false;
        } else {
            $checkRec = $pdo->prepare('SELECT id FROM recipes WHERE id = ?');
            $checkRec->execute([$recipeId]);
            if (!$checkRec->fetch()) {
                jsonResponse(['status' => 'error', 'message' => 'Recipe not found.'], 404);
            }
            if (!$existing) {
                $ins = $pdo->prepare('INSERT INTO favorites (user_id, recipe_id) VALUES (?, ?)');
                $ins->execute([$user['id'], $recipeId]);
            }
            $isFav = true;
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM favorites WHERE recipe_id = ?');
        $countStmt->execute([$recipeId]);
        $favCount = (int) $countStmt->fetchColumn();

        jsonResponse([
            'status' => 'ok',
            'is_favorite' => $isFav,
            'favorites_count' => $favCount,
        ]);
    }

    if ($method === 'DELETE') {
        $del = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?');
        $del->execute([$user['id'], $recipeId]);
        jsonResponse([
            'status' => 'ok',
            'is_favorite' => false,
        ]);
    }

    jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    logServerError($e, 'api/favorites');
    jsonResponse(['status' => 'error', 'message' => 'Unable to update favourites.'], 500);
}
