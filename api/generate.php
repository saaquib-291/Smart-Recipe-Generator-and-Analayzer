<?php
/**
 * Intelligent Multi-Parameter Recipe Picker Endpoint
 * POST /api/generate.php
 * GET  /api/generate.php?ingredients=egg,tomato,onion&...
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
    $category = trim((string) ($input['category'] ?? 'all'));
    $tag = strtolower(trim((string) ($input['tag'] ?? 'all')));
    $excludeAllergen = strtolower(trim((string) ($input['exclude_allergen'] ?? 'none')));
    $maxMissing = isset($input['max_missing']) && $input['max_missing'] !== '' ? (int) $input['max_missing'] : -1;
    $maxTime = (int) ($input['max_time'] ?? 0);
    $sort = strtolower(trim((string) ($input['sort'] ?? 'smart')));
    $limit = max(1, min(100, (int) ($input['limit'] ?? 40)));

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
    if ($category !== '' && strtolower($category) !== 'all') {
        $where[] = 'LOWER(r.category) = ?';
        $params[] = strtolower($category);
    }
    if ($tag !== '' && $tag !== 'all') {
        $where[] = 'LOWER(r.dietary_tags) LIKE ?';
        $params[] = '%' . $tag . '%';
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

        // Allergen exclusion filter
        if ($excludeAllergen !== '' && $excludeAllergen !== 'none' && $excludeAllergen !== 'all') {
            if (in_array($excludeAllergen, array_map('strtolower', $recipe['allergens']), true)) {
                continue;
            }
        }

        $matchedRequired = [];
        $staplesIgnored = [];
        $substituteMatches = [];
        $missingRequired = [];
        $nonStapleRequiredTotal = 0;
        $scoreSum = 0.0;

        foreach ($recipe['ingredients'] as $ing) {
            $isOptional = (bool) $ing['is_optional'];
            $isStaple = (bool) ($ing['is_staple'] ?? false);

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

        if (empty($matchedRequired) && empty($substituteMatches)) {
            continue;
        }
        if ($nonStapleRequiredTotal === 0) {
            continue;
        }

        $missingCount = count($missingRequired);
        if ($maxMissing >= 0 && $missingCount > $maxMissing) {
            continue;
        }

        $isFullMatch = ($missingCount === 0);
        $coverage = $scoreSum / $nonStapleRequiredTotal;
        $matchPercent = (int) min(100, round($coverage * 100));

        // Multi-parameter intelligent scoring (0..100)
        $usedCount = count($matchedRequired) + count($substituteMatches);
        $pantryUtilization = min(1.0, $usedCount / max(1, count($pantrySet)));
        $timeBonus = max(0.0, 1.0 - ($recipe['total_time_min'] / 120.0));
        $proteinBonus = min(1.0, $recipe['protein_per_serving'] / 35.0);
        $popBonus = min(1.0, ($recipe['views_count'] + $recipe['favorites_count'] * 5) / 150.0);

        $smartScore = (int) min(100, round(
            (0.55 * $coverage + 0.18 * $pantryUtilization + 0.12 * $timeBonus + 0.08 * $proteinBonus + 0.07 * $popBonus) * 100
        ));

        $reasons = [];
        $reasons[] = "Uses {$usedCount} of your ingredients";
        if ($recipe['total_time_min'] <= 25) {
            $reasons[] = "Quick {$recipe['total_time_min']} min";
        }
        if ($recipe['protein_per_serving'] >= 20) {
            $reasons[] = "High protein ({$recipe['protein_per_serving']}g)";
        }
        if (!empty($substituteMatches)) {
            $firstSub = $substituteMatches[0];
            $reasons[] = "Swap: {$firstSub['use_instead']} for {$firstSub['missing']}";
        }

        if ($isFullMatch) {
            $summary['full']++;
        } else {
            $summary['partial']++;
        }

        $matches[] = [
            'recipe' => $recipe,
            'is_full_match' => $isFullMatch,
            'match_percent' => $matchPercent,
            'smart_score' => $smartScore,
            'matched_count' => count($matchedRequired),
            'required_count' => $nonStapleRequiredTotal,
            'missing_count' => $missingCount,
            'matched_ingredients' => $matchedRequired,
            'staples_ignored' => $staplesIgnored,
            'substitute_matches' => $substituteMatches,
            'missing_ingredients' => $missingRequired,
            'reasons' => $reasons,
        ];
    }

    // Full matches always first, then sort by selected strategy
    usort($matches, static function (array $a, array $b) use ($sort): int {
        if ($a['is_full_match'] !== $b['is_full_match']) {
            return $a['is_full_match'] ? -1 : 1;
        }
        if ($sort === 'quickest') {
            if ($a['recipe']['total_time_min'] !== $b['recipe']['total_time_min']) {
                return $a['recipe']['total_time_min'] <=> $b['recipe']['total_time_min'];
            }
        } elseif ($sort === 'high_protein') {
            if ($a['recipe']['protein_per_serving'] !== $b['recipe']['protein_per_serving']) {
                return $b['recipe']['protein_per_serving'] <=> $a['recipe']['protein_per_serving'];
            }
        } elseif ($sort === 'lowest_cal') {
            if ($a['recipe']['calories_per_serving'] !== $b['recipe']['calories_per_serving']) {
                return $a['recipe']['calories_per_serving'] <=> $b['recipe']['calories_per_serving'];
            }
        } elseif ($sort === 'popular') {
            $popA = $a['recipe']['views_count'] + ($a['recipe']['favorites_count'] * 5);
            $popB = $b['recipe']['views_count'] + ($b['recipe']['favorites_count'] * 5);
            if ($popA !== $popB) {
                return $popB <=> $popA;
            }
        }

        if ($a['smart_score'] !== $b['smart_score']) {
            return $b['smart_score'] <=> $a['smart_score'];
        }
        if ($a['match_percent'] !== $b['match_percent']) {
            return $b['match_percent'] <=> $a['match_percent'];
        }
        return $a['missing_count'] <=> $b['missing_count'];
    });

    $totalMatching = count($matches);
    $matches = array_slice($matches, 0, $limit);

    jsonResponse([
        'status' => 'ok',
        'pantry' => $pantryList,
        'count' => count($matches),
        'total_matching' => $totalMatching,
        'summary' => $summary,
        'matches' => $matches,
    ]);
} catch (Throwable $e) {
    logServerError($e, 'api/generate');
    jsonResponse(['status' => 'error', 'message' => 'Unable to generate recipe matches.'], 500);
}
