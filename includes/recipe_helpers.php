<?php
/**
 * Shared Recipe Query, Normalization, Nutrition & Hydration Helpers
 */

declare(strict_types=1);

function normalizeIngredientName(string $name): string
{
    $clean = strtolower(trim(preg_replace('/\s+/', ' ', $name)));
    $aliases = [
        'eggs' => 'egg',
        'hen egg' => 'egg',
        'whole egg' => 'egg',
        'egg yolk' => 'egg',
        'egg white' => 'egg',
        'tomatoes' => 'tomato',
        'roma tomato' => 'tomato',
        'cherry tomato' => 'tomato',
        'cherry tomatoes' => 'tomato',
        'tinned tomatoes' => 'tomato',
        'chopped tomatoes' => 'tomato',
        'passata' => 'tomato',
        'tomato puree' => 'tomato',
        'tomato paste' => 'tomato',
        'potatoes' => 'potato',
        'aloo' => 'potato',
        'baby potatoes' => 'potato',
        'onions' => 'onion',
        'red onion' => 'onion',
        'yellow onion' => 'onion',
        'spring onion' => 'onion',
        'spring onions' => 'onion',
        'scallions' => 'onion',
        'shallots' => 'onion',
        'pyaz' => 'onion',
        'carrots' => 'carrot',
        'gajar' => 'carrot',
        'bananas' => 'banana',
        'ripe banana' => 'banana',
        'lemons' => 'lemon',
        'lemon juice' => 'lemon',
        'nimbu' => 'lemon',
        'limes' => 'lime',
        'lime juice' => 'lime',
        'bell peppers' => 'bell pepper',
        'peppers' => 'bell pepper',
        'capsicum' => 'bell pepper',
        'shimla mirch' => 'bell pepper',
        'chili' => 'chili pepper',
        'chilli' => 'chili pepper',
        'jalapeno' => 'chili pepper',
        'cayenne' => 'chili pepper',
        'chickpea' => 'chickpeas',
        'garbanzo' => 'chickpeas',
        'garbanzo beans' => 'chickpeas',
        'chana' => 'chickpeas',
        'chole' => 'chickpeas',
        'lentil' => 'lentils',
        'red lentils' => 'lentils',
        'dal' => 'lentils',
        'kidney beans' => 'beans',
        'black beans' => 'beans',
        'cannellini beans' => 'beans',
        'oat' => 'oats',
        'rolled oats' => 'oats',
        'oatmeal' => 'oats',
        'quinoa' => 'oats',
        'couscous' => 'oats',
        'chicken' => 'chicken breast',
        'chicken thighs' => 'chicken breast',
        'boneless chicken' => 'chicken breast',
        'minced beef' => 'beef',
        'ground beef' => 'beef',
        'steak' => 'beef',
        'bacon' => 'pork',
        'ham' => 'pork',
        'sausage' => 'pork',
        'chorizo' => 'pork',
        'mutton' => 'lamb',
        'minced lamb' => 'lamb',
        'cod' => 'white fish',
        'haddock' => 'white fish',
        'fish' => 'white fish',
        'shrimp' => 'prawns',
        'king prawns' => 'prawns',
        'cottage cheese' => 'paneer',
        'indian cottage cheese' => 'paneer',
        'palak' => 'spinach',
        'baby spinach' => 'spinach',
        'kale' => 'spinach',
        'mushrooms' => 'mushroom',
        'aubergine' => 'eggplant',
        'courgette' => 'zucchini',
        'cauliflower' => 'broccoli',
        'green peas' => 'peas',
        'green beans' => 'peas',
        'sweetcorn' => 'corn',
        'garlic cloves' => 'garlic',
        'garlic clove' => 'garlic',
        'minced garlic' => 'garlic',
        'lehsun' => 'garlic',
        'fresh ginger' => 'ginger',
        'adrak' => 'ginger',
        'bread slices' => 'bread',
        'breadcrumbs' => 'bread',
        'toast' => 'bread',
        'tortilla' => 'bread',
        'olive' => 'olive oil',
        'oil' => 'olive oil',
        'cooking oil' => 'olive oil',
        'vegetable oil' => 'olive oil',
        'sunflower oil' => 'olive oil',
        'sesame oil' => 'olive oil',
        'peanut' => 'peanut butter',
        'soy' => 'soy sauce',
        'soya sauce' => 'soy sauce',
        'fish sauce' => 'soy sauce',
        'yoghurt' => 'yogurt',
        'curd' => 'yogurt',
        'dahi' => 'yogurt',
        'plain yogurt' => 'yogurt',
        'greek yogurt' => 'yogurt',
        'heavy cream' => 'cream',
        'double cream' => 'cream',
        'sour cream' => 'cream',
        'all purpose flour' => 'flour',
        'all-purpose flour' => 'flour',
        'plain flour' => 'flour',
        'wheat flour' => 'flour',
        'cornflour' => 'flour',
        'maida' => 'flour',
        'spaghetti' => 'pasta',
        'penne' => 'pasta',
        'macaroni' => 'pasta',
        'linguine' => 'pasta',
        'rice noodles' => 'noodles',
        'udon' => 'noodles',
        'basmati rice' => 'rice',
        'white rice' => 'rice',
        'cooked rice' => 'rice',
        'chawal' => 'rice',
        'table salt' => 'salt',
        'sea salt' => 'salt',
        'kosher salt' => 'salt',
        'namak' => 'salt',
        'tap water' => 'water',
        'warm water' => 'water',
        'cold water' => 'water',
        'drinking water' => 'water',
        'pepper' => 'black pepper',
        'ground black pepper' => 'black pepper',
        'cumin seeds' => 'cumin',
        'jeera' => 'cumin',
        'haldi' => 'turmeric',
        'turmeric powder' => 'turmeric',
        'cilantro' => 'coriander',
        'parsley' => 'parsley & herbs',
        'basil' => 'parsley & herbs',
        'oregano' => 'parsley & herbs',
        'thyme' => 'parsley & herbs',
        'paprika' => 'paprika & spices',
        'garam masala' => 'paprika & spices',
        'curry powder' => 'paprika & spices',
        'cinnamon' => 'paprika & spices',
        'cheddar' => 'cheese',
        'mozzarella' => 'cheese',
        'parmesan' => 'cheese',
        'feta' => 'cheese',
        'sugar' => 'sugar & honey',
        'honey' => 'sugar & honey',
        'almonds' => 'nuts & seeds',
        'walnuts' => 'nuts & seeds',
        'cashews' => 'nuts & seeds',
        'sesame seeds' => 'nuts & seeds',
        'chocolate' => 'chocolate & cocoa',
        'cocoa powder' => 'chocolate & cocoa',
    ];
    return $aliases[$clean] ?? $clean;
}

function isStapleIngredientName(string $name, bool $isStapleFlag = false): bool
{
    if ($isStapleFlag) {
        return true;
    }
    $norm = normalizeIngredientName($name);
    return in_array($norm, ['salt', 'water', 'olive oil', 'black pepper'], true)
        || str_contains($norm, 'oil')
        || $norm === 'salt'
        || $norm === 'water';
}

function fetchRecipeIngredientsMap(PDO $pdo, array $recipeIds): array
{
    if (empty($recipeIds)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($recipeIds), '?'));
    $sql = "SELECT ri.recipe_id, ri.quantity, ri.unit, ri.grams_approx, ri.is_optional,
                   i.id AS ingredient_id, i.name, i.category, i.calories_per_100g,
                   i.protein_per_100g, i.carbs_per_100g, i.fat_per_100g,
                   i.allergen, i.dietary_flag, i.substitutes_json, i.aliases_json, i.is_staple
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
            'is_staple' => isStapleIngredientName((string) $row['name'], (bool) ($row['is_staple'] ?? false)),
            'calories_per_100g' => (float) $row['calories_per_100g'],
            'protein_per_100g' => (float) $row['protein_per_100g'],
            'carbs_per_100g' => (float) $row['carbs_per_100g'],
            'fat_per_100g' => (float) $row['fat_per_100g'],
            'allergen' => $row['allergen'],
            'dietary_flag' => $row['dietary_flag'],
            'substitutes' => json_decode((string) ($row['substitutes_json'] ?? '[]'), true) ?: [],
            'aliases' => json_decode((string) ($row['aliases_json'] ?? '[]'), true) ?: [],
        ];
    }
    return $map;
}

function fetchRecipeStepsMap(PDO $pdo, array $recipeIds): array
{
    if (empty($recipeIds)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($recipeIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT id, recipe_id, step_number, instruction, timer_seconds
         FROM recipe_steps
         WHERE recipe_id IN ({$placeholders})
         ORDER BY step_number ASC, id ASC"
    );
    $stmt->execute($recipeIds);

    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $rid = (int) $row['recipe_id'];
        $map[$rid][] = [
            'id' => (int) $row['id'],
            'step_number' => (int) $row['step_number'],
            'instruction' => (string) $row['instruction'],
            'timer_seconds' => $row['timer_seconds'] !== null ? (int) $row['timer_seconds'] : null,
        ];
    }
    return $map;
}

function fetchFavoritesCountMap(PDO $pdo, array $recipeIds): array
{
    if (empty($recipeIds)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($recipeIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT recipe_id, COUNT(*) AS fav_count FROM favorites WHERE recipe_id IN ({$placeholders}) GROUP BY recipe_id"
    );
    $stmt->execute($recipeIds);

    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[(int) $row['recipe_id']] = (int) $row['fav_count'];
    }
    return $map;
}

function computeRecipeNutritionSummary(array $ingredients, int $servings): array
{
    $serv = max(1, $servings);
    $kcal = 0.0;
    $protein = 0.0;
    $carbs = 0.0;
    $fat = 0.0;
    $allergens = [];

    foreach ($ingredients as $ing) {
        $factor = ((float) ($ing['grams_approx'] ?? 0)) / 100.0;
        $kcal += $factor * (float) ($ing['calories_per_100g'] ?? 0);
        $protein += $factor * (float) ($ing['protein_per_100g'] ?? 0);
        $carbs += $factor * (float) ($ing['carbs_per_100g'] ?? 0);
        $fat += $factor * (float) ($ing['fat_per_100g'] ?? 0);
        if (!empty($ing['allergen'])) {
            $allergens[(string) $ing['allergen']] = true;
        }
    }

    return [
        'calories_per_serving' => (int) round($kcal / $serv),
        'protein_per_serving' => round($protein / $serv, 1),
        'carbs_per_serving' => round($carbs / $serv, 1),
        'fat_per_serving' => round($fat / $serv, 1),
        'allergens' => array_keys($allergens),
    ];
}

function hydrateRecipeRow(array $row, array $ingredients, array $steps = [], int $favCount = 0): array
{
    $tags = array_values(array_filter(array_map('trim', explode(',', (string) $row['dietary_tags']))));
    $instructions = !empty($steps)
        ? array_map(static fn (array $s): string => $s['instruction'], $steps)
        : (json_decode((string) ($row['instructions_json'] ?? '[]'), true) ?: []);

    if (empty($steps) && !empty($instructions)) {
        foreach (array_values($instructions) as $idx => $text) {
            $steps[] = [
                'id' => null,
                'step_number' => $idx + 1,
                'instruction' => (string) $text,
                'timer_seconds' => null,
            ];
        }
    }

    $region = trim((string) ($row['region'] ?? ''));
    if ($region === '') {
        $region = (string) ($row['cuisine'] ?? 'Global');
    }

    $imageUrl = trim((string) ($row['image_url'] ?? ''));
    if ($imageUrl === '') {
        $imageUrl = defined('DEFAULT_RECIPE_IMAGE')
            ? DEFAULT_RECIPE_IMAGE
            : 'https://www.themealdb.com/images/media/meals/wvqpwt1468339226.jpg';
    }

    $servings = max(1, (int) $row['servings']);
    $nutrition = computeRecipeNutritionSummary($ingredients, $servings);

    return [
        'id' => (int) $row['id'],
        'title' => (string) $row['title'],
        'slug' => (string) $row['slug'],
        'description' => (string) $row['description'],
        'cuisine' => (string) $row['cuisine'],
        'region' => $region,
        'category' => (string) $row['category'],
        'prep_time_min' => (int) $row['prep_time_min'],
        'cook_time_min' => (int) $row['cook_time_min'],
        'total_time_min' => (int) $row['prep_time_min'] + (int) $row['cook_time_min'],
        'servings' => $servings,
        'difficulty' => (string) $row['difficulty'],
        'diet_type' => (string) ($row['diet_type'] ?: 'veg'),
        'dietary_tags' => $tags,
        'allergens' => $nutrition['allergens'],
        'calories_per_serving' => $nutrition['calories_per_serving'],
        'protein_per_serving' => $nutrition['protein_per_serving'],
        'carbs_per_serving' => $nutrition['carbs_per_serving'],
        'fat_per_serving' => $nutrition['fat_per_serving'],
        'instructions' => $instructions,
        'steps' => $steps,
        'image_url' => $imageUrl,
        'views_count' => (int) ($row['views_count'] ?? 0),
        'favorites_count' => $favCount,
        'ingredients' => $ingredients,
    ];
}
