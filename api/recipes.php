<?php
/**
 * Recipes Catalog, Live Suggestions, Multi-Parameter Search & Popular-by-Region Endpoint
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

try {
    $pdo = Database::getConnection();

    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $stmt = $pdo->prepare('SELECT * FROM recipes WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            jsonResponse(['status' => 'error', 'message' => 'Recipe not found.'], 404);
        }

        $ingMap = fetchRecipeIngredientsMap($pdo, [$id]);
        $stepsMap = fetchRecipeStepsMap($pdo, [$id]);
        $favMap = fetchFavoritesCountMap($pdo, [$id]);

        jsonResponse([
            'status' => 'ok',
            'recipe' => hydrateRecipeRow($row, $ingMap[$id] ?? [], $stepsMap[$id] ?? [], $favMap[$id] ?? 0),
        ]);
    }

    if (($_GET['suggest'] ?? '') === '1') {
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q === '') {
            jsonResponse(['status' => 'ok', 'suggestions' => []]);
        }
        $like = '%' . strtolower($q) . '%';
        $stmt = $pdo->prepare(
            'SELECT id, title, region, category, diet_type, difficulty, prep_time_min, cook_time_min, image_url
             FROM recipes
             WHERE LOWER(title) LIKE ? OR LOWER(region) LIKE ? OR LOWER(dietary_tags) LIKE ?
             ORDER BY CASE WHEN LOWER(title) LIKE ? THEN 0 WHEN LOWER(title) LIKE ? THEN 1 ELSE 2 END, views_count DESC, title ASC
             LIMIT 10'
        );
        $stmt->execute([$like, $like, $like, strtolower($q) . '%', $like]);
        $suggestions = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'title' => (string) $r['title'],
            'region' => (string) $r['region'],
            'category' => (string) $r['category'],
            'diet_type' => (string) $r['diet_type'],
            'difficulty' => (string) $r['difficulty'],
            'total_time_min' => (int) $r['prep_time_min'] + (int) $r['cook_time_min'],
            'image_url' => (string) ($r['image_url'] ?: DEFAULT_RECIPE_IMAGE),
        ], $stmt->fetchAll());

        jsonResponse(['status' => 'ok', 'suggestions' => $suggestions]);
    }

    $where = [];
    $params = [];

    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . strtolower($q) . '%';
        $where[] = "(LOWER(r.title) LIKE ? OR LOWER(r.description) LIKE ? OR LOWER(r.region) LIKE ? OR LOWER(r.category) LIKE ? OR LOWER(r.dietary_tags) LIKE ? OR EXISTS (
            SELECT 1 FROM recipe_ingredients ri2
            INNER JOIN ingredients i2 ON i2.id = ri2.ingredient_id
            WHERE ri2.recipe_id = r.id AND LOWER(i2.name) LIKE ?
        ))";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $region = trim((string) ($_GET['region'] ?? $_GET['cuisine'] ?? ''));
    if ($region !== '' && strtolower($region) !== 'all') {
        $where[] = "LOWER(COALESCE(NULLIF(r.region, ''), r.cuisine)) = ?";
        $params[] = strtolower($region);
    }

    $category = trim((string) ($_GET['category'] ?? ''));
    if ($category !== '' && strtolower($category) !== 'all') {
        $where[] = 'LOWER(r.category) = ?';
        $params[] = strtolower($category);
    }

    $diet = strtolower(trim((string) ($_GET['diet'] ?? 'all')));
    if ($diet !== '' && $diet !== 'all') {
        $where[] = 'LOWER(r.diet_type) = ?';
        $params[] = $diet;
    }

    $tag = strtolower(trim((string) ($_GET['tag'] ?? 'all')));
    if ($tag !== '' && $tag !== 'all') {
        $where[] = 'LOWER(r.dietary_tags) LIKE ?';
        $params[] = '%' . $tag . '%';
    }

    $difficulty = trim((string) ($_GET['difficulty'] ?? ''));
    if ($difficulty !== '' && strtolower($difficulty) !== 'all') {
        $where[] = 'LOWER(r.difficulty) = ?';
        $params[] = strtolower($difficulty);
    }

    $maxTime = (int) ($_GET['max_time'] ?? 0);
    if ($maxTime > 0) {
        $where[] = '(r.prep_time_min + r.cook_time_min) <= ?';
        $params[] = $maxTime;
    }

    $excludeAllergen = strtolower(trim((string) ($_GET['exclude_allergen'] ?? 'none')));
    $sort = strtolower(trim((string) ($_GET['sort'] ?? 'popular')));
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 24;
    $offset = max(0, (int) ($_GET['offset'] ?? 0));

    $sql = 'SELECT r.*, COUNT(f.id) AS fav_count
            FROM recipes r
            LEFT JOIN favorites f ON f.recipe_id = r.id';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' GROUP BY r.id ORDER BY (r.views_count + COUNT(f.id) * 5) DESC, r.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
    $ingMap = fetchRecipeIngredientsMap($pdo, $ids);

    $recipes = [];
    foreach ($rows as $row) {
        $rid = (int) $row['id'];
        $hydrated = hydrateRecipeRow($row, $ingMap[$rid] ?? [], [], (int) ($row['fav_count'] ?? 0));
        if ($excludeAllergen !== '' && $excludeAllergen !== 'none' && $excludeAllergen !== 'all') {
            if (in_array($excludeAllergen, array_map('strtolower', $hydrated['allergens']), true)) {
                continue;
            }
        }
        $recipes[] = $hydrated;
    }

    if ($sort === 'quickest') {
        usort($recipes, static fn (array $a, array $b): int => $a['total_time_min'] <=> $b['total_time_min'] ?: $a['id'] <=> $b['id']);
    } elseif ($sort === 'high_protein') {
        usort($recipes, static fn (array $a, array $b): int => $b['protein_per_serving'] <=> $a['protein_per_serving']);
    } elseif ($sort === 'lowest_cal') {
        usort($recipes, static fn (array $a, array $b): int => $a['calories_per_serving'] <=> $b['calories_per_serving']);
    } elseif ($sort === 'title') {
        usort($recipes, static fn (array $a, array $b): int => strcmp($a['title'], $b['title']));
    }

    $totalMatching = count($recipes);
    if ($limit > 0) {
        $recipes = array_slice($recipes, $offset, $limit);
    }

    $totalDishes = (int) $pdo->query('SELECT COUNT(*) FROM recipes')->fetchColumn();
    $regions = $pdo->query(
        "SELECT DISTINCT COALESCE(NULLIF(region, ''), cuisine) AS reg FROM recipes ORDER BY reg ASC"
    )->fetchAll(PDO::FETCH_COLUMN);
    $categories = $pdo->query(
        'SELECT DISTINCT category FROM recipes ORDER BY category ASC'
    )->fetchAll(PDO::FETCH_COLUMN);

    $payload = [
        'status' => 'ok',
        'count' => count($recipes),
        'total_matching' => $totalMatching,
        'total_dishes' => $totalDishes,
        'regions' => $regions,
        'categories' => $categories,
        'recipes' => $recipes,
    ];

    if (($_GET['include_popular'] ?? '') === '1') {
        $popRows = $pdo->query(
            "SELECT r.*, COUNT(f.id) AS fav_count
             FROM recipes r
             LEFT JOIN favorites f ON f.recipe_id = r.id
             GROUP BY r.id
             ORDER BY COALESCE(NULLIF(r.region, ''), r.cuisine) ASC, (r.views_count + COUNT(f.id) * 5) DESC, r.views_count DESC, r.id ASC"
        )->fetchAll();

        $popIds = array_map(static fn (array $r): int => (int) $r['id'], $popRows);
        $popIngMap = fetchRecipeIngredientsMap($pdo, $popIds);
        $byRegion = [];
        foreach ($popRows as $prow) {
            $rid = (int) $prow['id'];
            $hydrated = hydrateRecipeRow($prow, $popIngMap[$rid] ?? [], [], (int) ($prow['fav_count'] ?? 0));
            $reg = $hydrated['region'];
            if (!isset($byRegion[$reg])) {
                $byRegion[$reg] = [];
            }
            if (count($byRegion[$reg]) < 4) {
                $byRegion[$reg][] = $hydrated;
            }
        }
        $payload['popular_by_region'] = $byRegion;
    }

    jsonResponse($payload);
} catch (Throwable $e) {
    logServerError($e, 'api/recipes');
    jsonResponse(['status' => 'error', 'message' => 'Unable to load recipes.'], 500);
}
