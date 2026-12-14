<?php
/**
 * Smart Recipe Generator Endpoint (Phase 2)
 * POST /api/generate.php  { ingredients: [...], diet, max_time, difficulty, only_ready }
 * GET  /api/generate.php?ingredients=egg,tomato,onion&diet=all&max_time=30
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

/**
 * Check if a candidate ingredient (or normalized token) exists in the pantry set.
 */
function pantryHasIngredient(string $target, array $pantrySet): bool
{
    $normTarget = normalizeIngredientName($target);
    if (isset($pantrySet[$normTarget])) {
        return true;
    }

    // Partial word match for descriptive items like "chicken" -> "chicken breast"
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
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '{}', true);
        if (is_array($decoded)) {
            $input = $decoded;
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
            'summary' => ['ready' => 0, 'almost_ready' => 0, 'partial' => 0],
            'matches' => [],
        ]);
    }

    $diet = trim((string) ($input['diet'] ?? 'all'));
    $difficulty = trim((string) ($input['difficulty'] ?? 'all'));
    $maxTime = (int) ($input['max_time'] ?? 0);
    $onlyReady = filter_var($input['only_ready'] ?? false, FILTER_VALIDATE_BOOLEAN);

    $where = [];
    $params = [];

    if ($diet !== '' && strtolower($diet) !== 'all') {
        $where[] = 'LOWER(dietary_tags) LIKE ?';
        $params[] = '%' . strtolower($diet) . '%';
    }
    if ($difficulty !== '' && strtolower($difficulty) !== 'all') {
        $where[] = 'LOWER(difficulty) = ?';
        $params[] = strtolower($difficulty);
    }
    if ($maxTime > 0) {
        $where[] = '(prep_time_min + cook_time_min) <= ?';
        $params[] = $maxTime;
    }

    $sql = 'SELECT * FROM recipes';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
    $ingMap = fetchRecipeIngredientsMap($pdo, $ids);

    $matches = [];
    $summary = ['ready' => 0, 'almost_ready' => 0, 'partial' => 0];

    foreach ($rows as $row) {
        $rid = (int) $row['id'];
        $recipe = hydrateRecipeRow($row, $ingMap[$rid] ?? []);

        $matchedRequired = [];
        $matchedOptional = [];
        $substituteMatches = [];
        $missingRequired = [];
        $missingOptional = [];
        $requiredTotal = 0;
        $scoreSum = 0.0;

        foreach ($recipe['ingredients'] as $ing) {
            $isOptional = (bool) $ing['is_optional'];
            if (!$isOptional) {
                $requiredTotal++;
            }

            if (pantryHasIngredient($ing['name'], $pantrySet)) {
                if ($isOptional) {
                    $matchedOptional[] = $ing['name'];
                } else {
                    $matchedRequired[] = $ing['name'];
                    $scoreSum += 1.0;
                }
                continue;
            }

            // Check if user's pantry contains a valid substitute for this ingredient
            $matchedSub = null;
            foreach ($ing['substitutes'] as $sub) {
                if (pantryHasIngredient($sub, $pantrySet)) {
                    $matchedSub = $sub;
                    break;
                }
            }

            if ($matchedSub !== null && !$isOptional) {
                $substituteMatches[] = [
                    'missing' => $ing['name'],
                    'use_instead' => $matchedSub,
                ];
                $scoreSum += 0.85;
            } elseif ($isOptional) {
                $missingOptional[] = $ing['name'];
            } else {
                $missingRequired[] = [
                    'name' => $ing['name'],
                    'quantity' => $ing['quantity'],
                    'unit' => $ing['unit'],
                    'substitutes' => $ing['substitutes'],
                ];
            }
        }

        // Skip recipes with zero overlap (neither exact nor substitute)
        $anyOverlap = !empty($matchedRequired) || !empty($matchedOptional) || !empty($substituteMatches);
        if (!$anyOverlap || $requiredTotal === 0) {
            continue;
        }

        $missingCount = count($missingRequired);
        if ($onlyReady && $missingCount > 0) {
            continue;
        }

        $matchPercent = (int) min(100, round(($scoreSum / $requiredTotal) * 100));

        if ($missingCount === 0 && empty($substituteMatches)) {
            $status = 'Ready to cook';
            $statusCode = 'ready';
            $summary['ready']++;
        } elseif ($missingCount === 0) {
            $status = 'Ready with substitute';
            $statusCode = 'ready';
            $summary['ready']++;
        } elseif ($missingCount === 1) {
            $status = 'Missing 1 ingredient';
            $statusCode = 'almost';
            $summary['almost_ready']++;
        } else {
            $status = "Missing {$missingCount} ingredients";
            $statusCode = 'partial';
            $summary['partial']++;
        }

        $recipe['match'] = [
            'percent' => $matchPercent,
            'status' => $status,
            'status_code' => $statusCode,
            'required_total' => $requiredTotal,
            'matched_count' => count($matchedRequired),
            'matched_ingredients' => array_values(array_unique(array_merge($matchedRequired, $matchedOptional))),
            'substitute_matches' => $substituteMatches,
            'missing_required' => $missingRequired,
            'missing_optional' => $missingOptional,
        ];

        $matches[] = $recipe;
    }

    usort($matches, static function (array $a, array $b): int {
        $cmp = $b['match']['percent'] <=> $a['match']['percent'];
        if ($cmp !== 0) {
            return $cmp;
        }
        $cmpMissing = count($a['match']['missing_required']) <=> count($b['match']['missing_required']);
        if ($cmpMissing !== 0) {
            return $cmpMissing;
        }
        return $a['total_time_min'] <=> $b['total_time_min'];
    });

    jsonResponse([
        'status' => 'ok',
        'pantry' => $pantryList,
        'count' => count($matches),
        'summary' => $summary,
        'matches' => $matches,
    ]);
} catch (Throwable $e) {
    jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}
