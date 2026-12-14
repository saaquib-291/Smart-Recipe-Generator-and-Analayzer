<?php
/**
 * User Saved Ingredients (Pantry) Endpoint
 * GET    /api/user_ingredients.php
 * POST   /api/user_ingredients.php  { ingredient_id } OR { name }
 * DELETE /api/user_ingredients.php  { ingredient_id } OR ?ingredient_id=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

function resolveCanonicalIngredient(PDO $pdo, ?int $ingredientId, string $rawName): ?array
{
    if ($ingredientId !== null && $ingredientId > 0) {
        $stmt = $pdo->prepare('SELECT id, name, category, is_staple, dietary_flag FROM ingredients WHERE id = ?');
        $stmt->execute([$ingredientId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    $clean = trim($rawName);
    if ($clean === '') {
        return null;
    }

    $norm = normalizeIngredientName($clean);
    $lower = strtolower($clean);

    $rows = $pdo->query('SELECT id, name, category, is_staple, dietary_flag, aliases_json FROM ingredients')->fetchAll();
    foreach ($rows as $row) {
        $rowLower = strtolower((string) $row['name']);
        if ($rowLower === $lower || $rowLower === $norm || normalizeIngredientName((string) $row['name']) === $norm) {
            return $row;
        }
        $aliases = json_decode((string) ($row['aliases_json'] ?? '[]'), true) ?: [];
        foreach ($aliases as $alias) {
            $aLower = strtolower(trim((string) $alias));
            if ($aLower === $lower || $aLower === $norm) {
                return $row;
            }
        }
    }

    return null;
}

function fetchUserIngredientsList(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT i.id, i.name, i.category, i.is_staple, i.dietary_flag
         FROM user_ingredients ui
         INNER JOIN ingredients i ON i.id = ui.ingredient_id
         WHERE ui.user_id = ?
         ORDER BY i.category ASC, i.name ASC'
    );
    $stmt->execute([$userId]);

    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'category' => (string) $row['category'],
            'is_staple' => isStapleIngredientName((string) $row['name'], (bool) $row['is_staple']),
            'dietary_flag' => (string) $row['dietary_flag'],
        ];
    }
    return $items;
}

try {
    $pdo = Database::getConnection();
    $user = requireAuth($pdo, true);
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $items = fetchUserIngredientsList($pdo, $user['id']);
        jsonResponse([
            'status' => 'ok',
            'count' => count($items),
            'ingredients' => $items,
        ]);
    }

    $input = readJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }
    requireCsrf(true, is_string($input['csrf_token'] ?? null) ? $input['csrf_token'] : null);

    if ($method === 'POST') {
        $ingredientId = isset($input['ingredient_id']) ? (int) $input['ingredient_id'] : null;
        $rawName = (string) ($input['name'] ?? '');
        $resolved = resolveCanonicalIngredient($pdo, $ingredientId, $rawName);

        if ($resolved === null) {
            jsonResponse([
                'status' => 'error',
                'message' => 'Please select a recognized ingredient from the autocomplete list.',
            ], 422);
        }

        $targetId = (int) $resolved['id'];
        $check = $pdo->prepare('SELECT id FROM user_ingredients WHERE user_id = ? AND ingredient_id = ?');
        $check->execute([$user['id'], $targetId]);
        $alreadyExists = (bool) $check->fetch();

        if (!$alreadyExists) {
            $ins = $pdo->prepare('INSERT INTO user_ingredients (user_id, ingredient_id) VALUES (?, ?)');
            $ins->execute([$user['id'], $targetId]);
        }

        $items = fetchUserIngredientsList($pdo, $user['id']);
        jsonResponse([
            'status' => 'ok',
            'already_exists' => $alreadyExists,
            'message' => $alreadyExists
                ? "{$resolved['name']} is already in your pantry."
                : "Added {$resolved['name']} to your pantry.",
            'added' => [
                'id' => $targetId,
                'name' => (string) $resolved['name'],
                'category' => (string) $resolved['category'],
            ],
            'count' => count($items),
            'ingredients' => $items,
        ], $alreadyExists ? 200 : 201);
    }

    if ($method === 'DELETE') {
        $ingredientId = (int) ($input['ingredient_id'] ?? $_GET['ingredient_id'] ?? 0);
        if ($ingredientId <= 0) {
            jsonResponse(['status' => 'error', 'message' => 'Valid ingredient_id is required.'], 422);
        }

        $del = $pdo->prepare('DELETE FROM user_ingredients WHERE user_id = ? AND ingredient_id = ?');
        $del->execute([$user['id'], $ingredientId]);

        $items = fetchUserIngredientsList($pdo, $user['id']);
        jsonResponse([
            'status' => 'ok',
            'message' => 'Ingredient removed from your pantry.',
            'count' => count($items),
            'ingredients' => $items,
        ]);
    }

    jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    logServerError($e, 'api/user_ingredients');
    jsonResponse(['status' => 'error', 'message' => 'Unable to update pantry ingredients.'], 500);
}
