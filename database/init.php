<?php
/**
 * Idempotent database schema creator and seeder.
 * Supports both MySQL and SQLite via PDO.
 */

declare(strict_types=1);

function ensureDatabaseInitialized(PDO $pdo, string $driver): void
{
    $autoInc = $driver === 'sqlite'
        ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
        : 'INT AUTO_INCREMENT PRIMARY KEY';

    $engineSuffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    $statements = [
        "CREATE TABLE IF NOT EXISTS ingredients (
            id {$autoInc},
            name VARCHAR(100) NOT NULL UNIQUE,
            category VARCHAR(60) NOT NULL,
            calories_per_100g DECIMAL(6,2) NOT NULL DEFAULT 0,
            protein_per_100g DECIMAL(6,2) NOT NULL DEFAULT 0,
            carbs_per_100g DECIMAL(6,2) NOT NULL DEFAULT 0,
            fat_per_100g DECIMAL(6,2) NOT NULL DEFAULT 0,
            allergen VARCHAR(60) DEFAULT NULL,
            dietary_flag VARCHAR(30) NOT NULL DEFAULT 'vegan',
            substitutes_json TEXT DEFAULT NULL
        ){$engineSuffix}",

        "CREATE TABLE IF NOT EXISTS recipes (
            id {$autoInc},
            title VARCHAR(150) NOT NULL,
            slug VARCHAR(160) NOT NULL UNIQUE,
            description TEXT NOT NULL,
            cuisine VARCHAR(60) NOT NULL,
            category VARCHAR(60) NOT NULL,
            prep_time_min INT NOT NULL DEFAULT 10,
            cook_time_min INT NOT NULL DEFAULT 15,
            servings INT NOT NULL DEFAULT 2,
            difficulty VARCHAR(30) NOT NULL DEFAULT 'Easy',
            dietary_tags VARCHAR(200) NOT NULL DEFAULT '',
            instructions_json TEXT NOT NULL,
            image_emoji VARCHAR(16) NOT NULL DEFAULT '🍽️',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ){$engineSuffix}",

        "CREATE TABLE IF NOT EXISTS recipe_ingredients (
            id {$autoInc},
            recipe_id INT NOT NULL,
            ingredient_id INT NOT NULL,
            quantity DECIMAL(8,2) NOT NULL DEFAULT 1,
            unit VARCHAR(30) NOT NULL DEFAULT 'unit',
            grams_approx DECIMAL(8,2) NOT NULL DEFAULT 100,
            is_optional TINYINT(1) NOT NULL DEFAULT 0,
            FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
            FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
        ){$engineSuffix}",

        "CREATE TABLE IF NOT EXISTS users (
            id {$autoInc},
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ){$engineSuffix}",

        "CREATE TABLE IF NOT EXISTS favorites (
            id {$autoInc},
            user_id INT NOT NULL,
            recipe_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (user_id, recipe_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
        ){$engineSuffix}",
    ];

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM ingredients')->fetchColumn();
    if ($count > 0) {
        return;
    }

    seedInitialData($pdo);
}

function seedInitialData(PDO $pdo): void
{
    $seed = require __DIR__ . '/seed_data.php';

    $pdo->beginTransaction();
    try {
        $ingStmt = $pdo->prepare(
            'INSERT INTO ingredients
            (name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $ingredientIds = [];
        foreach ($seed['ingredients'] as $item) {
            [$name, $cat, $kcal, $protein, $carbs, $fat, $allergen, $dietFlag, $subs] = $item;
            $ingStmt->execute([
                $name,
                $cat,
                $kcal,
                $protein,
                $carbs,
                $fat,
                $allergen,
                $dietFlag,
                json_encode($subs, JSON_UNESCAPED_UNICODE),
            ]);
            $ingredientIds[strtolower($name)] = (int) $pdo->lastInsertId();
        }

        $recStmt = $pdo->prepare(
            'INSERT INTO recipes
            (title, slug, description, cuisine, category, prep_time_min, cook_time_min, servings, difficulty, dietary_tags, instructions_json, image_emoji)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $riStmt = $pdo->prepare(
            'INSERT INTO recipe_ingredients
            (recipe_id, ingredient_id, quantity, unit, grams_approx, is_optional)
            VALUES (?, ?, ?, ?, ?, ?)'
        );

        foreach ($seed['recipes'] as $recipe) {
            $recStmt->execute([
                $recipe['title'],
                $recipe['slug'],
                $recipe['description'],
                $recipe['cuisine'],
                $recipe['category'],
                $recipe['prep_time_min'],
                $recipe['cook_time_min'],
                $recipe['servings'],
                $recipe['difficulty'],
                $recipe['dietary_tags'],
                json_encode($recipe['instructions'], JSON_UNESCAPED_UNICODE),
                $recipe['image_emoji'],
            ]);
            $recipeId = (int) $pdo->lastInsertId();

            foreach ($recipe['ingredients'] as $ri) {
                [$ingName, $qty, $unit, $grams, $isOpt] = $ri;
                $ingId = $ingredientIds[strtolower($ingName)] ?? null;
                if ($ingId === null) {
                    continue;
                }
                $riStmt->execute([$recipeId, $ingId, $qty, $unit, $grams, $isOpt ? 1 : 0]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

