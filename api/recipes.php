<?php
/**
 * Recipes Catalog Endpoint
 * GET /api/recipes.php
 * GET /api/recipes.php?id=1
 * GET /api/recipes.php?q=...&cuisine=...&diet=...&difficulty=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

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
