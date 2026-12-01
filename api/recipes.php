<?php
/**
 * Recipes Catalog Endpoint (Phase 1)
 * GET /api/recipes.php
 * GET /api/recipes.php?id=1
 * GET /api/recipes.php?q=...&cuisine=...&diet=...&difficulty=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function fetchRecipeIngredientsMap(PDO $pdo, array $recipeIds): array
{
    if (empty($recipeIds)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($recipeIds), '?'));
    $sql = "SELECT ri.recipe_id, ri.quantity, ri.unit, ri.grams_approx, ri.is_optional,
                   i.id AS ingredient_id, i.name, i.category, i.calories_per_100g,
                   i.protein_per_100g, i.carbs_per_100g, i.fat_per_100g, i.allergen, i.dietary_flag
            FROM recipe_ingredients ri
            INNER JOIN ingredients i ON i.id = ri.ingredient_id
            WHERE ri.recipe_id IN ({$placeholders})
            ORDER BY ri.is_optional ASC, ri.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($recipeIds);

    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $rid = (int) $row['recipe_id'];
        $map[$rid][] = [
            'ingredient_id' => (int) $row['ingredient_id'],
            'name' => $row['name'],
            'category' => $row['category'],
            'quantity' => (float) $row['quantity'],
            'unit' => $row['unit'],
            'grams_approx' => (float) $row['grams_approx'],
            'is_optional' => (bool) $row['is_optional'],
            'allergen' => $row['allergen'],
            'dietary_flag' => $row['dietary_flag'],
        ];
    }
    return $map;
}

function hydrateRecipeRow(array $row, array $ingredients): array
{
    $tags = array_values(array_filter(array_map('trim', explode(',', (string) $row['dietary_tags']))));
    return [
        'id' => (int) $row['id'],
        'title' => $row['title'],
        'slug' => $row['slug'],
        'description' => $row['description'],
        'cuisine' => $row['cuisine'],
        'category' => $row['category'],
        'prep_time_min' => (int) $row['prep_time_min'],
        'cook_time_min' => (int) $row['cook_time_min'],
        'total_time_min' => (int) $row['prep_time_min'] + (int) $row['cook_time_min'],
        'servings' => (int) $row['servings'],
        'difficulty' => $row['difficulty'],
        'dietary_tags' => $tags,
        'instructions' => json_decode((string) $row['instructions_json'], true) ?: [],
        'image_emoji' => $row['image_emoji'],
        'ingredients' => $ingredients,
    ];
}

try {
    $pdo = Database::getConnection();

    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $stmt = $pdo->prepare('SELECT * FROM recipes WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            jsonResponse(['status' => 'error', 'message' => 'Recipe not found'], 404);
        }

        $ingMap = fetchRecipeIngredientsMap($pdo, [$id]);
        jsonResponse([
            'status' => 'ok',
            'recipe' => hydrateRecipeRow($row, $ingMap[$id] ?? []),
        ]);
    }

    $where = [];
    $params = [];

    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . strtolower($q) . '%';
        $where[] = '(LOWER(r.title) LIKE ? OR LOWER(r.description) LIKE ? OR EXISTS (
            SELECT 1 FROM recipe_ingredients ri2
            INNER JOIN ingredients i2 ON i2.id = ri2.ingredient_id
            WHERE ri2.recipe_id = r.id AND LOWER(i2.name) LIKE ?
        ))';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $cuisine = trim((string) ($_GET['cuisine'] ?? ''));
    if ($cuisine !== '' && strtolower($cuisine) !== 'all') {
        $where[] = 'LOWER(r.cuisine) = ?';
        $params[] = strtolower($cuisine);
    }

    $diet = trim((string) ($_GET['diet'] ?? ''));
    if ($diet !== '' && strtolower($diet) !== 'all') {
        $where[] = 'LOWER(r.dietary_tags) LIKE ?';
        $params[] = '%' . strtolower($diet) . '%';
    }

    $difficulty = trim((string) ($_GET['difficulty'] ?? ''));
    if ($difficulty !== '' && strtolower($difficulty) !== 'all') {
        $where[] = 'LOWER(r.difficulty) = ?';
        $params[] = strtolower($difficulty);
    }

    $sql = 'SELECT r.* FROM recipes r';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY r.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
    $ingMap = fetchRecipeIngredientsMap($pdo, $ids);

    $recipes = [];
    foreach ($rows as $row) {
        $rid = (int) $row['id'];
        $recipes[] = hydrateRecipeRow($row, $ingMap[$rid] ?? []);
    }

    $cuisines = $pdo->query('SELECT DISTINCT cuisine FROM recipes ORDER BY cuisine ASC')->fetchAll(PDO::FETCH_COLUMN);

    jsonResponse([
        'status' => 'ok',
        'count' => count($recipes),
        'cuisines' => $cuisines,
        'recipes' => $recipes,
    ]);
} catch (Throwable $e) {
    jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}

