<?php
/**
 * Ingredients Catalog Endpoint
 * GET /api/ingredients.php
 * GET /api/ingredients.php?q=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

try {
    $pdo = Database::getConnection();
    $query = trim((string) ($_GET['q'] ?? ''));

    $rows = $pdo->query(
        'SELECT id, name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json, aliases_json, is_staple
         FROM ingredients
         ORDER BY category ASC, name ASC'
    )->fetchAll();

    $normQuery = $query !== '' ? normalizeIngredientName($query) : '';
    $lowerQuery = strtolower($query);

    $result = [];
    foreach ($rows as $row) {
        $aliases = json_decode((string) ($row['aliases_json'] ?? '[]'), true) ?: [];
        $subs = json_decode((string) ($row['substitutes_json'] ?? '[]'), true) ?: [];

        if ($query !== '') {
            $nameLower = strtolower((string) $row['name']);
            $catLower = strtolower((string) $row['category']);
            $aliasMatch = false;
            foreach ($aliases as $alias) {
                $aLower = strtolower((string) $alias);
                if (str_contains($aLower, $lowerQuery) || ($normQuery !== '' && str_contains($aLower, $normQuery))) {
                    $aliasMatch = true;
                    break;
                }
            }
            $matches = str_contains($nameLower, $lowerQuery)
                || str_contains($nameLower, $normQuery)
                || str_contains($catLower, $lowerQuery)
                || $aliasMatch;
            if (!$matches) {
                continue;
            }
        }

        $result[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'category' => (string) $row['category'],
            'calories_per_100g' => (float) $row['calories_per_100g'],
            'protein_per_100g' => (float) $row['protein_per_100g'],
            'carbs_per_100g' => (float) $row['carbs_per_100g'],
            'fat_per_100g' => (float) $row['fat_per_100g'],
            'allergen' => $row['allergen'],
            'dietary_flag' => (string) $row['dietary_flag'],
            'is_staple' => isStapleIngredientName((string) $row['name'], (bool) $row['is_staple']),
            'substitutes' => $subs,
            'aliases' => $aliases,
        ];
    }

    jsonResponse([
        'status' => 'ok',
        'count' => count($result),
        'ingredients' => $result,
    ]);
} catch (Throwable $e) {
    logServerError($e, 'api/ingredients');
    jsonResponse(['status' => 'error', 'message' => 'Unable to load ingredients.'], 500);
}
