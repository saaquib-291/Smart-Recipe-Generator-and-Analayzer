<?php
/**
 * Smart Recipe Analyzer Endpoint (Phase 3)
 * GET  /api/analyze.php?recipe_id=1&servings=2
 * POST /api/analyze.php  { recipe_id, servings } OR { title, servings, ingredients_text }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

function fetchAllIngredientsIndex(PDO $pdo): array
{
    $rows = $pdo->query(
        'SELECT id, name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json
         FROM ingredients'
    )->fetchAll();

    $index = [];
    foreach ($rows as $row) {
        $item = [
            'ingredient_id' => (int) $row['id'],
            'name' => $row['name'],
            'category' => $row['category'],
            'calories_per_100g' => (float) $row['calories_per_100g'],
            'protein_per_100g' => (float) $row['protein_per_100g'],
            'carbs_per_100g' => (float) $row['carbs_per_100g'],
            'fat_per_100g' => (float) $row['fat_per_100g'],
            'allergen' => $row['allergen'],
            'dietary_flag' => $row['dietary_flag'],
            'substitutes' => json_decode((string) ($row['substitutes_json'] ?? '[]'), true) ?: [],
        ];
        $index[normalizeIngredientName($row['name'])] = $item;
    }
    return $index;
}

function estimateGrams(float $qty, string $unit, string $ingredientName): float
{
    $u = strtolower(trim($unit));
    $name = strtolower($ingredientName);

    $unitWeights = [
        'g' => 1.0,
        'gram' => 1.0,
        'grams' => 1.0,
        'kg' => 1000.0,
        'ml' => 1.0,
        'l' => 1000.0,
        'tbsp' => 14.0,
        'tablespoon' => 14.0,
        'tablespoons' => 14.0,
        'tsp' => 4.0,
        'teaspoon' => 4.0,
        'teaspoons' => 4.0,
        'cup' => 180.0,
        'cups' => 180.0,
        'clove' => 3.0,
        'cloves' => 3.0,
        'slice' => 30.0,
        'slices' => 30.0,
        'inch' => 10.0,
        'small' => 70.0,
        'medium' => 110.0,
        'large' => 140.0,
    ];

    if (isset($unitWeights[$u])) {
        return round($qty * $unitWeights[$u], 1);
    }

    // Piece / unit defaults tailored to common ingredients
    $pieceWeights = [
        'egg' => 50.0,
        'tomato' => 120.0,
        'onion' => 110.0,
        'potato' => 150.0,
        'banana' => 120.0,
        'carrot' => 60.0,
        'bell pepper' => 120.0,
        'lemon' => 60.0,
        'bread' => 30.0,
    ];
    foreach ($pieceWeights as $key => $g) {
        if (str_contains($name, $key)) {
            return round($qty * $g, 1);
        }
    }

    return round($qty * 100.0, 1);
}

function findIngredientInIndex(string $rawName, array $index): ?array
{
    $norm = normalizeIngredientName($rawName);
    if (isset($index[$norm])) {
        return $index[$norm];
    }

    foreach ($index as $key => $item) {
        if (strlen($key) >= 3 && (str_contains($norm, $key) || str_contains($key, $norm))) {
            return $item;
        }
    }
    return null;
}

function parseCustomIngredientLines(string $text, array $index): array
{
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    $unitPattern = 'kg|grams|gram|g|ml|l|tablespoons|tablespoon|tbsp|teaspoons|teaspoon|tsp|cups|cup|cloves|clove|slices|slice|medium|small|large|pcs|pc|inch';
    $parsed = [];

    foreach ($lines as $rawLine) {
        $line = trim($rawLine);
        if ($line === '') {
            continue;
        }

        $qty = 1.0;
        $unit = 'unit';
        $namePart = $line;

        if (preg_match('/^(\d+(?:\.\d+)?)\s*(' . $unitPattern . ')?\b\s*(?:of\s+)?(.+)$/i', $line, $m)) {
            $qty = (float) $m[1];
            $unit = !empty($m[2]) ? strtolower($m[2]) : 'pc';
            $namePart = trim($m[3]);
        }

        $namePart = trim($namePart, " \t\n\r\0\x0B,-");
        if ($namePart === '') {
            continue;
        }

        $matched = findIngredientInIndex($namePart, $index);
        if ($matched !== null) {
            $grams = estimateGrams($qty, $unit, $matched['name']);
            $parsed[] = array_merge($matched, [
                'quantity' => $qty,
                'unit' => $unit,
                'grams_approx' => $grams,
                'is_optional' => false,
                'matched_in_db' => true,
            ]);
        } else {
            $parsed[] = [
                'ingredient_id' => 0,
                'name' => ucfirst($namePart),
                'category' => 'Unrecognized',
                'quantity' => $qty,
                'unit' => $unit,
                'grams_approx' => 0.0,
                'is_optional' => false,
                'calories_per_100g' => 0.0,
                'protein_per_100g' => 0.0,
                'carbs_per_100g' => 0.0,
                'fat_per_100g' => 0.0,
                'allergen' => null,
                'dietary_flag' => 'unknown',
                'substitutes' => [],
                'matched_in_db' => false,
            ];
        }
    }

    return $parsed;
}

function analyzeRecipeData(string $title, int $baseServings, int $targetServings, array $ingredients, int $totalTimeMin = 0): array
{
    $baseServings = max(1, $baseServings);
    $targetServings = max(1, min(20, $targetServings));
    $scale = $targetServings / $baseServings;

    $totals = [
        'calories' => 0.0,
        'protein_g' => 0.0,
        'carbs_g' => 0.0,
        'fat_g' => 0.0,
        'weight_g' => 0.0,
    ];

    $allergenMap = [];
    $dietRank = 0; // 0 = vegan, 1 = vegetarian, 2 = non-veg
    $hasUnknown = false;
    $swapSuggestions = [];
    $breakdown = [];

    foreach ($ingredients as $ing) {
        $matched = $ing['matched_in_db'] ?? true;
        $scaledQty = round(((float) $ing['quantity']) * $scale, 2);
        $scaledGrams = round(((float) $ing['grams_approx']) * $scale, 1);
        $factor = $scaledGrams / 100.0;

        $kcal = round(((float) $ing['calories_per_100g']) * $factor, 1);
        $protein = round(((float) $ing['protein_per_100g']) * $factor, 1);
        $carbs = round(((float) $ing['carbs_per_100g']) * $factor, 1);
        $fat = round(((float) $ing['fat_per_100g']) * $factor, 1);

        if ($matched) {
            $totals['calories'] += $kcal;
            $totals['protein_g'] += $protein;
            $totals['carbs_g'] += $carbs;
            $totals['fat_g'] += $fat;
            $totals['weight_g'] += $scaledGrams;
        } else {
            $hasUnknown = true;
        }

        if (!empty($ing['allergen'])) {
            $a = strtolower((string) $ing['allergen']);
            $allergenMap[$a][] = $ing['name'];
        }

        $flag = strtolower((string) ($ing['dietary_flag'] ?? 'vegan'));
        if ($flag === 'non-veg') {
            $dietRank = max($dietRank, 2);
        } elseif ($flag === 'vegetarian') {
            $dietRank = max($dietRank, 1);
        }

        if (!empty($ing['allergen']) && !empty($ing['substitutes'])) {
            $swapSuggestions[] = [
                'ingredient' => $ing['name'],
                'reason' => ucfirst((string) $ing['allergen']) . ' allergen',
                'substitute' => $ing['substitutes'][0],
            ];
        }

        $breakdown[] = [
            'name' => $ing['name'],
            'category' => $ing['category'],
            'quantity' => $scaledQty,
            'unit' => $ing['unit'],
            'grams' => $scaledGrams,
            'calories' => $kcal,
            'protein_g' => $protein,
            'carbs_g' => $carbs,
            'fat_g' => $fat,
            'is_optional' => (bool) ($ing['is_optional'] ?? false),
            'allergen' => $ing['allergen'],
            'matched_in_db' => $matched,
        ];
    }

    $perServing = [
        'calories' => round($totals['calories'] / $targetServings, 0),
        'protein_g' => round($totals['protein_g'] / $targetServings, 1),
        'carbs_g' => round($totals['carbs_g'] / $targetServings, 1),
        'fat_g' => round($totals['fat_g'] / $targetServings, 1),
    ];

    $macroKcal = ($totals['protein_g'] * 4) + ($totals['carbs_g'] * 4) + ($totals['fat_g'] * 9);
    $macroPct = $macroKcal > 0
        ? [
            'protein' => (int) round(($totals['protein_g'] * 4 / $macroKcal) * 100),
            'carbs' => (int) round(($totals['carbs_g'] * 4 / $macroKcal) * 100),
            'fat' => (int) round(($totals['fat_g'] * 9 / $macroKcal) * 100),
        ]
        : ['protein' => 0, 'carbs' => 0, 'fat' => 0];

    $dietaryLabels = [];
    if (!$hasUnknown) {
        if ($dietRank === 0) {
            $dietaryLabels[] = 'Vegan';
        } elseif ($dietRank === 1) {
            $dietaryLabels[] = 'Vegetarian';
        } else {
            $dietaryLabels[] = 'Non-Vegetarian';
        }
        if (!isset($allergenMap['gluten'])) {
            $dietaryLabels[] = 'Gluten-Free';
        }
        if (!isset($allergenMap['dairy'])) {
            $dietaryLabels[] = 'Dairy-Free';
        }
    }
    if ($perServing['protein_g'] >= 18 || $macroPct['protein'] >= 22) {
        $dietaryLabels[] = 'High-Protein';
    }
    if ($perServing['calories'] > 0 && $perServing['calories'] <= 350) {
        $dietaryLabels[] = 'Light Meal';
    }

    $allergens = [];
    foreach ($allergenMap as $name => $sources) {
        $allergens[] = [
            'name' => ucfirst($name),
            'sources' => array_values(array_unique($sources)),
        ];
    }

    $insights = [];
    if ($perServing['calories'] > 0) {
        $insights[] = "Provides ~{$perServing['calories']} kcal and {$perServing['protein_g']}g protein per serving.";
    }
    if ($macroPct['protein'] >= 25) {
        $insights[] = "Strong protein share ({$macroPct['protein']}% of total calories).";
    } elseif ($macroPct['carbs'] >= 60) {
        $insights[] = "Carbohydrate-forward meal ({$macroPct['carbs']}% of calories) — suited for quick energy.";
    }
    if (!empty($allergens)) {
        $names = implode(', ', array_column($allergens, 'name'));
        $insights[] = "Contains common allergen(s): {$names}.";
    } else {
        $insights[] = "No tracked common allergens (dairy, gluten, eggs, soy, peanuts) detected.";
    }
    if ($hasUnknown) {
        $insights[] = "One or more custom items were not in the nutrition database and were excluded from macro totals.";
    }

    return [
        'title' => $title,
        'base_servings' => $baseServings,
        'servings' => $targetServings,
        'scale_factor' => round($scale, 2),
        'total_time_min' => $totalTimeMin,
        'totals' => [
            'calories' => round($totals['calories'], 0),
            'protein_g' => round($totals['protein_g'], 1),
            'carbs_g' => round($totals['carbs_g'], 1),
            'fat_g' => round($totals['fat_g'], 1),
            'weight_g' => round($totals['weight_g'], 0),
        ],
        'per_serving' => $perServing,
        'macro_split_pct' => $macroPct,
        'dietary_labels' => $dietaryLabels,
        'allergens' => $allergens,
        'swap_suggestions' => $swapSuggestions,
        'insights' => $insights,
        'ingredients' => $breakdown,
    ];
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

    $recipeId = (int) ($input['recipe_id'] ?? 0);

    if ($recipeId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM recipes WHERE id = ?');
        $stmt->execute([$recipeId]);
        $row = $stmt->fetch();

        if (!$row) {
            jsonResponse(['status' => 'error', 'message' => 'Recipe not found'], 404);
        }

        $ingMap = fetchRecipeIngredientsMap($pdo, [$recipeId]);
        $recipe = hydrateRecipeRow($row, $ingMap[$recipeId] ?? []);
        $targetServings = (int) ($input['servings'] ?? $recipe['servings']);
        if ($targetServings <= 0) {
            $targetServings = $recipe['servings'];
        }

        $analysis = analyzeRecipeData(
            $recipe['title'],
            $recipe['servings'],
            $targetServings,
            $recipe['ingredients'],
            $recipe['total_time_min']
        );

        jsonResponse([
            'status' => 'ok',
            'mode' => 'catalog',
            'recipe_id' => $recipeId,
            'analysis' => $analysis,
        ]);
    }

    $customText = trim((string) ($input['ingredients_text'] ?? ''));
    if ($customText === '') {
        jsonResponse(['status' => 'error', 'message' => 'Provide recipe_id or ingredients_text'], 400);
    }

    $title = trim((string) ($input['title'] ?? '')) ?: 'Custom Recipe';
    $baseServings = max(1, (int) ($input['servings'] ?? 2));
    $targetServings = max(1, (int) ($input['target_servings'] ?? $baseServings));

    $index = fetchAllIngredientsIndex($pdo);
    $parsedIngredients = parseCustomIngredientLines($customText, $index);

    if (empty($parsedIngredients)) {
        jsonResponse(['status' => 'error', 'message' => 'No valid ingredient lines found'], 400);
    }

    $analysis = analyzeRecipeData($title, $baseServings, $targetServings, $parsedIngredients);

    jsonResponse([
        'status' => 'ok',
        'mode' => 'custom',
        'analysis' => $analysis,
    ]);
} catch (Throwable $e) {
    jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}
