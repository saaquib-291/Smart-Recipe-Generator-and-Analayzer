<?php
/**
 * Cuisines Directory & Metadata Endpoint
 * GET /api/cuisines.php
 * GET /api/cuisines.php?featured=6
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';

try {
    $pdo = Database::getConnection();

    $rows = $pdo->query(
        "SELECT r.id, r.title, COALESCE(NULLIF(r.region, ''), r.cuisine) AS reg,
                r.category, r.diet_type, r.prep_time_min, r.cook_time_min,
                r.image_url, r.views_count, COUNT(f.id) AS fav_count
         FROM recipes r
         LEFT JOIN favorites f ON f.recipe_id = r.id
         GROUP BY r.id
         ORDER BY (r.views_count + COUNT(f.id) * 5) DESC, r.id ASC"
    )->fetchAll();

    $byRegion = [];
    foreach ($rows as $row) {
        $reg = trim((string) $row['reg']) ?: 'Global';
        $totalMin = (int) $row['prep_time_min'] + (int) $row['cook_time_min'];
        $pop = (int) $row['views_count'] + ((int) $row['fav_count'] * 5);
        $diet = strtolower((string) ($row['diet_type'] ?: 'veg'));
        $cat = (string) $row['category'];

        if (!isset($byRegion[$reg])) {
            $byRegion[$reg] = [
                'name' => $reg,
                'dish_count' => 0,
                'time_sum' => 0,
                'total_popularity' => 0,
                'top_dish_id' => (int) $row['id'],
                'top_dish_title' => (string) $row['title'],
                'image_url' => (string) ($row['image_url'] ?: DEFAULT_RECIPE_IMAGE),
                'diet_counts' => ['veg' => 0, 'vegan' => 0, 'egg' => 0, 'non-veg' => 0],
                'categories' => [],
            ];
        }

        $byRegion[$reg]['dish_count']++;
        $byRegion[$reg]['time_sum'] += $totalMin;
        $byRegion[$reg]['total_popularity'] += $pop;
        if (isset($byRegion[$reg]['diet_counts'][$diet])) {
            $byRegion[$reg]['diet_counts'][$diet]++;
        }
        if ($cat !== '' && !in_array($cat, $byRegion[$reg]['categories'], true)) {
            $byRegion[$reg]['categories'][] = $cat;
        }
    }

    $cuisines = [];
    foreach ($byRegion as $c) {
        $c['avg_time_min'] = (int) round($c['time_sum'] / max(1, $c['dish_count']));
        $c['categories'] = array_slice($c['categories'], 0, 3);
        unset($c['time_sum']);
        $cuisines[] = $c;
    }

    $featured = isset($_GET['featured']) ? (int) $_GET['featured'] : 0;
    if ($featured > 0) {
        usort($cuisines, static function (array $a, array $b): int {
            if ($a['dish_count'] !== $b['dish_count']) {
                return $b['dish_count'] <=> $a['dish_count'];
            }
            return $b['total_popularity'] <=> $a['total_popularity'];
        });
        $cuisines = array_slice($cuisines, 0, $featured);
    } else {
        usort($cuisines, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));
    }

    jsonResponse([
        'status' => 'ok',
        'count' => count($cuisines),
        'total_dishes' => count($rows),
        'cuisines' => $cuisines,
    ]);
} catch (Throwable $e) {
    logServerError($e, 'api/cuisines');
    jsonResponse(['status' => 'error', 'message' => 'Unable to load cuisines directory.'], 500);
}
