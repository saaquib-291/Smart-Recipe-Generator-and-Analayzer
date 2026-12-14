<?php
/**
 * Smart Ingredient-to-Recipe Matcher Endpoint
 * POST /api/generate.php  { ingredients: [...], diet, max_time, difficulty, region }
 * GET  /api/generate.php?ingredients=egg,tomato,onion&diet=all&max_time=30&region=all
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

function pantryHasIngredient(string $target, array $pantrySet): bool
{
    $normTarget = normalizeIngredientName($target);
    if (isset($pantrySet[$normTarget])) {
        return true;
    }

    foreach (array_keys($pantrySet) as $pantryItem) {
        if (strlen($pantryItem) >= 3 && str_contains($normTarget, $pantryItem)) {
            return true;
        }
    }
    return false;
}

try {
    $pdo = Database::getConnection();

    $input = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = readJsonInput();
        if (empty($input)) {
            $input = $_POST;
        }
    } else {
        $input = $_GET;
    }

    $rawIngredients = $input['ingredients'] ?? [];
    if (is_string($rawIngredients)) {
        $rawIngredients = array_filter(array_map('trim', explode(',', $rawIngredients)));
    }
    if (!is_array($rawIngredients)) {
        $rawIngredients = [];
    }

    $pantrySet = [];
    $pantryList = [];
    foreach ($rawIngredients as $item) {
        $label = trim((string) $item);
        if ($label === '') {
            continue;
        }
        $norm = normalizeIngredientName($label);
        if (!isset($pantrySet[$norm])) {
            $pantrySet[$norm] = $label;
            $pantryList[] = $label;
        }
    }

    if (empty($pantrySet)) {
        jsonResponse([
            'status' => 'ok',
            'pantry' => [],
            'count' => 0,
            'summary' => ['full' => 0, 'partial' => 0],
            'matches' => [],
        ]);
    }

    $diet = strtolower(trim((string) ($input['diet'] ?? 'all')));
    $difficulty = trim((string) ($input['difficulty'] ?? 'all'));
    $region = trim((string) ($input['region'] ?? 'all'));
    $maxTime = (int) ($input['max_time'] ?? 0);

    $where = [];
    $params = [];

    if ($diet !== '' && $diet !== 'all') {
        $where[] = 'LOWER(r.diet_type) = ?';
        $params[] = $diet;
    }
    if ($difficulty !== '' && strtolower($difficulty) !== 'all') {
        $where[] = 'LOWER(r.difficulty) = ?';
        $params[] = strtolower($difficulty);
    }
    if ($region !== '' && strtolower($region) !== 'all') {
        $where[] = "LOWER(COALESCE(NULLIF(r.region, ''), r.cuisine)) = ?";
        $params[] = strtolower($region);
    }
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
    $sql .= ' GROUP BY r.id ORDER BY r.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
    $ingMap = fetchRecipeIngredientsMap($pdo, $ids);

    $matches = [];
    $summary = ['full' => 0, 'partial' => 0];

    foreach ($rows as $row) {
        $rid = (int) $row['id'];
        $recipe = hydrateRecipeRow($row, $ingMap[$rid] ?? [], [], (int) ($row['fav_count'] ?? 0));

        $matchedRequired = [];
        $staplesIgnored = [];
        $substituteMatches = [];
        $missingRequired = [];
        $nonStapleRequiredTotal = 0;
        $scoreSum = 0.0;

        foreach ($recipe['ingredients'] as $ing) {
            $isOptional = (bool) $ing['is_optional'];
            $isStaple = (bool) ($ing['is_staple'] ?? false);

            // Common staples (salt, water, oil) do not count as missing
            if ($isStaple) {
                $staplesIgnored[] = $ing['name'];
                continue;
            }

            if ($isOptional) {
                continue;
            }

            $nonStapleRequiredTotal++;

            if (pantryHasIngredient($ing['name'], $pantrySet)) {
                $matchedRequired[] = $ing['name'];
                $scoreSum += 1.0;
                continue;
            }

            $matchedSub = null;
            foreach ($ing['substitutes'] as $sub) {
                if (pantryHasIngredient((string) $sub, $pantrySet)) {
                    $matchedSub = (string) $sub;
                    break;
                }
            }

            if ($matchedSub !== null) {
                $substituteMatches[] = [
                    'missing' => $ing['name'],
                    'use_instead' => $matchedSub,
                ];
                $scoreSum += 0.85;
            } else {
                $missingRequired[] = [
                    'name' => $ing['name'],
                    'quantity' => $ing['quantity'],
                    'unit' => $ing['unit'],
                ];
            }
        }

        // Skip recipes where the user has none of the non-staple ingredients
        if (empty($matchedRequired) && empty($substituteMatches)) {
            continue;
        }
        if ($nonStapleRequiredTotal === 0) {
            continue;
        }

        $missingCount = count($missingRequired);
        $isFullMatch = ($missingCount === 0);
        $matchPercent = (int) min(100, round(($scoreSum / $nonStapleRequiredTotal) * 100));

        if ($isFullMatch) {
            $summary['full']++;
        } else {
            $summary['partial']++;
        }

        $matches[] = [
            'recipe' => $recipe,
            'is_full_match' => $isFullMatch,
            'match_percent' => $matchPercent,
            'matched_count' => count($matchedRequired),
            'required_count' => $nonStapleRequiredTotal,
            'missing_count' => $missingCount,
            'matched_ingredients' => $matchedRequired,
            'staples_ignored' => $staplesIgnored,
            'substitute_matches' => $substituteMatches,
            'missing_ingredients' => $missingRequired,
        ];
    }

    // Full matches first, then higher match percentage, then fewer missing, then popularity
    usort($matches, static function (array $a, array $b): int {
        if ($a['is_full_match'] !== $b['is_full_match']) {
            return $a['is_full_match'] ? -1 : 1;
        }
        if ($a['match_percent'] !== $b['match_percent']) {
            return $b['match_percent'] <=> $a['match_percent'];
        }
        if ($a['missing_count'] !== $b['missing_count']) {
            return $a['missing_count'] <=> $b['missing_count'];
        }
        $popA = $a['recipe']['views_count'] + ($a['recipe']['favorites_count'] * 5);
        $popB = $b['recipe']['views_count'] + ($b['recipe']['favorites_count'] * 5);
        return $popB <=> $popA;
    });

    jsonResponse([
        'status' => 'ok',
        'pantry' => $pantryList,
        'count' => count($matches),
        'summary' => $summary,
        'matches' => $matches,
    ]);
} catch (Throwable $e) {
    logServerError($e, 'api/generate');
    jsonResponse(['status' => 'error', 'message' => 'Unable to generate recipe matches.'], 500);
}
