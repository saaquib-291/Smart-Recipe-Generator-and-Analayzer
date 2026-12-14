<?php
/**
 * Recipes Catalog, Live Suggestions & Popular-by-Region Endpoint
 * GET /api/recipes.php
 * GET /api/recipes.php?id=1
 * GET /api/recipes.php?suggest=1&q=pas
 * GET /api/recipes.php?q=...&diet=...&max_time=...&difficulty=...&region=...&include_popular=1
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

    // Fast autocomplete suggestions by dish name
    if (($_GET['suggest'] ?? '') === '1') {
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q === '') {
            jsonResponse(['status' => 'ok', 'suggestions' => []]);
        }
        $like = '%' . strtolower($q) . '%';
        $stmt = $pdo->prepare(
            'SELECT id, title, region, diet_type, difficulty, prep_time_min, cook_time_min, image_url
             FROM recipes
             WHERE LOWER(title) LIKE ?
             ORDER BY CASE WHEN LOWER(title) LIKE ? THEN 0 ELSE 1 END, views_count DESC, title ASC
             LIMIT 8'
        );
        $stmt->execute([$like, strtolower($q) . '%']);
        $suggestions = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'title' => (string) $r['title'],
            'region' => (string) $r['region'],
            'diet_type' => (string) $r['diet_type'],
            'difficulty' => (string) $r['difficulty'],
            'total_time_min' => (int) $r['prep_time_min'] + (int) $r['cook_time_min'],
            'image_url' => (string) ($r['image_url'] ?: 'assets/images/recipes/default.svg'),
        ], $stmt->fetchAll());

        jsonResponse(['status' => 'ok', 'suggestions' => $suggestions]);
    }

    $where = [];
    $params = [];

    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . strtolower($q) . '%';
        $where[] = '(LOWER(r.title) LIKE ? OR LOWER(r.description) LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }

    $region = trim((string) ($_GET['region'] ?? $_GET['cuisine'] ?? ''));
    if ($region !== '' && strtolower($region) !== 'all') {
        $where[] = 'LOWER(COALESCE(NULLIF(r.region, \'\'), r.cuisine)) = ?';
        $params[] = strtolower($region);
    }

    $diet = strtolower(trim((string) ($_GET['diet'] ?? 'all')));
    if ($diet !== '' && $diet !== 'all') {
        $where[] = 'LOWER(r.diet_type) = ?';
        $params[] = $diet;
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
    $stepsMap = fetchRecipeStepsMap($pdo, $ids);

    $recipes = [];
    foreach ($rows as $row) {
        $rid = (int) $row['id'];
        $recipes[] = hydrateRecipeRow($row, $ingMap[$rid] ?? [], $stepsMap[$rid] ?? [], (int) ($row['fav_count'] ?? 0));
    }

    $totalDishes = (int) $pdo->query('SELECT COUNT(*) FROM recipes')->fetchColumn();
    $regions = $pdo->query(
        "SELECT DISTINCT COALESCE(NULLIF(region, ''), cuisine) AS reg FROM recipes ORDER BY reg ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    $payload = [
        'status' => 'ok',
        'count' => count($recipes),
        'total_dishes' => $totalDishes,
        'regions' => $regions,
        'recipes' => $recipes,
    ];

    if (($_GET['include_popular'] ?? '') === '1') {
        $popRows = $pdo->query(
            'SELECT r.*, COUNT(f.id) AS fav_count
             FROM recipes r
             LEFT JOIN favorites f ON f.recipe_id = r.id
             GROUP BY r.id
             ORDER BY COALESCE(NULLIF(r.region, \'\'), r.cuisine) ASC, (r.views_count + COUNT(f.id) * 5) DESC, r.views_count DESC, r.id ASC'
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
