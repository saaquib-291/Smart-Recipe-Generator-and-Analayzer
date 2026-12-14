<?php
/**
 * Shared Recipe Query, Normalization & Hydration Helpers
 */

declare(strict_types=1);

function normalizeIngredientName(string $name): string
{
    $clean = strtolower(trim(preg_replace('/\s+/', ' ', $name)));
    $aliases = [
        'eggs' => 'egg',
        'tomatoes' => 'tomato',
        'potatoes' => 'potato',
        'onions' => 'onion',
        'carrots' => 'carrot',
        'bananas' => 'banana',
        'lemons' => 'lemon',
        'bell peppers' => 'bell pepper',
        'peppers' => 'bell pepper',
        'chickpea' => 'chickpeas',
        'oat' => 'oats',
        'chicken' => 'chicken breast',
        'garlic cloves' => 'garlic',
        'bread slices' => 'bread',
        'olive' => 'olive oil',
        'peanut' => 'peanut butter',
        'soy' => 'soy sauce',
        'plain yogurt' => 'yogurt',
        'greek yogurt' => 'yogurt',
        'all purpose flour' => 'flour',
        'all-purpose flour' => 'flour',
        'wheat flour' => 'flour',
    ];
    return $aliases[$clean] ?? $clean;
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
                   i.allergen, i.dietary_flag, i.substitutes_json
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
            'calories_per_100g' => (float) $row['calories_per_100g'],
            'protein_per_100g' => (float) $row['protein_per_100g'],
            'carbs_per_100g' => (float) $row['carbs_per_100g'],
            'fat_per_100g' => (float) $row['fat_per_100g'],
            'allergen' => $row['allergen'],
            'dietary_flag' => $row['dietary_flag'],
            'substitutes' => json_decode((string) ($row['substitutes_json'] ?? '[]'), true) ?: [],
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
