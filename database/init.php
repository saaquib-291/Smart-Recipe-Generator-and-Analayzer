<?php
/**
 * Idempotent database schema creator, migrator, and seeder.
 * Supports both MySQL and SQLite via PDO.
 */

declare(strict_types=1);

function getTableColumns(PDO $pdo, string $driver, string $table): array
{
    if ($driver === 'sqlite') {
        $stmt = $pdo->query("PRAGMA table_info({$table})");
        $cols = [];
        foreach ($stmt->fetchAll() as $row) {
            $cols[] = strtolower((string) $row['name']);
        }
        return $cols;
    }

    $stmt = $pdo->prepare(
        'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    return array_map(static fn ($c) => strtolower((string) $c), $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function addColumnIfMissing(PDO $pdo, string $driver, string $table, string $column, string $definition): void
{
    $cols = getTableColumns($pdo, $driver, $table);
    if (!in_array(strtolower($column), $cols, true)) {
        $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
    }
}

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
            substitutes_json TEXT DEFAULT NULL,
            aliases_json TEXT DEFAULT NULL,
            is_staple TINYINT(1) NOT NULL DEFAULT 0
        ){$engineSuffix}",

        "CREATE TABLE IF NOT EXISTS recipes (
            id {$autoInc},
            title VARCHAR(150) NOT NULL,
            slug VARCHAR(160) NOT NULL UNIQUE,
            description TEXT NOT NULL,
            cuisine VARCHAR(60) NOT NULL,
            region VARCHAR(60) NOT NULL DEFAULT '',
            category VARCHAR(60) NOT NULL,
            prep_time_min INT NOT NULL DEFAULT 10,
            cook_time_min INT NOT NULL DEFAULT 15,
            servings INT NOT NULL DEFAULT 2,
            difficulty VARCHAR(30) NOT NULL DEFAULT 'Easy',
            diet_type VARCHAR(20) NOT NULL DEFAULT 'veg',
            dietary_tags VARCHAR(200) NOT NULL DEFAULT '',
            instructions_json TEXT NOT NULL,
            image_url VARCHAR(255) DEFAULT NULL,
            image_emoji VARCHAR(16) NOT NULL DEFAULT '',
            views_count INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ){$engineSuffix}",

        "CREATE TABLE IF NOT EXISTS recipe_steps (
            id {$autoInc},
            recipe_id INT NOT NULL,
            step_number INT NOT NULL,
            instruction TEXT NOT NULL,
            timer_seconds INT DEFAULT NULL,
            FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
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
            diet_preference VARCHAR(20) NOT NULL DEFAULT 'all',
            role VARCHAR(20) NOT NULL DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ){$engineSuffix}",

        "CREATE TABLE IF NOT EXISTS user_ingredients (
            id {$autoInc},
            user_id INT NOT NULL,
            ingredient_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (user_id, ingredient_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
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

        "CREATE TABLE IF NOT EXISTS recipe_history (
            id {$autoInc},
            user_id INT NOT NULL,
            recipe_id INT NOT NULL,
            viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (user_id, recipe_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
        ){$engineSuffix}",
    ];

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    // Idempotent column migrations for existing databases
    addColumnIfMissing($pdo, $driver, 'ingredients', 'aliases_json', 'TEXT DEFAULT NULL');
    addColumnIfMissing($pdo, $driver, 'ingredients', 'is_staple', 'TINYINT(1) NOT NULL DEFAULT 0');

    addColumnIfMissing($pdo, $driver, 'recipes', 'region', "VARCHAR(60) NOT NULL DEFAULT ''");
    addColumnIfMissing($pdo, $driver, 'recipes', 'diet_type', "VARCHAR(20) NOT NULL DEFAULT 'veg'");
    addColumnIfMissing($pdo, $driver, 'recipes', 'image_url', 'VARCHAR(255) DEFAULT NULL');
    addColumnIfMissing($pdo, $driver, 'recipes', 'views_count', 'INT NOT NULL DEFAULT 0');

    addColumnIfMissing($pdo, $driver, 'users', 'diet_preference', "VARCHAR(20) NOT NULL DEFAULT 'all'");
    addColumnIfMissing($pdo, $driver, 'users', 'role', "VARCHAR(20) NOT NULL DEFAULT 'user'");

    $count = (int) $pdo->query('SELECT COUNT(*) FROM ingredients')->fetchColumn();
    if ($count === 0) {
        seedInitialData($pdo);
    } else {
        $needsUpgrade = (int) $pdo->query("SELECT COUNT(*) FROM recipes WHERE region = '' OR image_url IS NULL OR image_url LIKE 'assets/images/recipes/%'")->fetchColumn() > 0
            || (int) $pdo->query("SELECT COUNT(*) FROM ingredients WHERE aliases_json IS NULL")->fetchColumn() > 0;
        if ($needsUpgrade) {
            migrateExistingSeededData($pdo);
        }

        $recCount = (int) $pdo->query('SELECT COUNT(*) FROM recipes')->fetchColumn();
        if ($recCount < 50 && is_file(__DIR__ . '/catalog_200.json')) {
            migrateCatalogExpansion($pdo);
        }
    }

    ensureDefaultAdmin($pdo);
}

function seedInitialData(PDO $pdo): void
{
    $seed = require __DIR__ . '/seed_data.php';

    $pdo->beginTransaction();
    try {
        $ingStmt = $pdo->prepare(
            'INSERT INTO ingredients
            (name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json, aliases_json, is_staple)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $ingredientIds = [];
        foreach ($seed['ingredients'] as $item) {
            [$name, $cat, $kcal, $protein, $carbs, $fat, $allergen, $dietFlag, $subs, $aliases, $isStaple] = $item;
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
                json_encode($aliases, JSON_UNESCAPED_UNICODE),
                $isStaple ? 1 : 0,
            ]);
            $ingredientIds[strtolower($name)] = (int) $pdo->lastInsertId();
        }

        $recStmt = $pdo->prepare(
            'INSERT INTO recipes
            (title, slug, description, cuisine, region, category, prep_time_min, cook_time_min, servings, difficulty, diet_type, dietary_tags, instructions_json, image_url, image_emoji, views_count)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $riStmt = $pdo->prepare(
            'INSERT INTO recipe_ingredients
            (recipe_id, ingredient_id, quantity, unit, grams_approx, is_optional)
            VALUES (?, ?, ?, ?, ?, ?)'
        );

        $stepStmt = $pdo->prepare(
            'INSERT INTO recipe_steps (recipe_id, step_number, instruction, timer_seconds) VALUES (?, ?, ?, ?)'
        );

        foreach ($seed['recipes'] as $recipe) {
            $stepTexts = array_map(static fn (array $s): string => $s['instruction'], $recipe['steps']);
            $recStmt->execute([
                $recipe['title'],
                $recipe['slug'],
                $recipe['description'],
                $recipe['cuisine'],
                $recipe['region'],
                $recipe['category'],
                $recipe['prep_time_min'],
                $recipe['cook_time_min'],
                $recipe['servings'],
                $recipe['difficulty'],
                $recipe['diet_type'],
                $recipe['dietary_tags'],
                json_encode($stepTexts, JSON_UNESCAPED_UNICODE),
                $recipe['image_url'],
                $recipe['image_emoji'] ?? '',
                $recipe['views_count'] ?? 0,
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

            foreach ($recipe['steps'] as $idx => $step) {
                $stepStmt->execute([
                    $recipeId,
                    $idx + 1,
                    $step['instruction'],
                    $step['timer_seconds'],
                ]);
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

function migrateExistingSeededData(PDO $pdo): void
{
    $seed = require __DIR__ . '/seed_data.php';

    $pdo->beginTransaction();
    try {
        $findIng = $pdo->prepare('SELECT id, aliases_json FROM ingredients WHERE LOWER(name) = ?');
        $insertIng = $pdo->prepare(
            'INSERT INTO ingredients
            (name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json, aliases_json, is_staple)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $updateIng = $pdo->prepare(
            'UPDATE ingredients SET aliases_json = ?, is_staple = ?, dietary_flag = ? WHERE id = ?'
        );

        foreach ($seed['ingredients'] as $item) {
            [$name, $cat, $kcal, $protein, $carbs, $fat, $allergen, $dietFlag, $subs, $aliases, $isStaple] = $item;
            $findIng->execute([strtolower($name)]);
            $existing = $findIng->fetch();
            if (!$existing) {
                $insertIng->execute([
                    $name,
                    $cat,
                    $kcal,
                    $protein,
                    $carbs,
                    $fat,
                    $allergen,
                    $dietFlag,
                    json_encode($subs, JSON_UNESCAPED_UNICODE),
                    json_encode($aliases, JSON_UNESCAPED_UNICODE),
                    $isStaple ? 1 : 0,
                ]);
            } elseif ($existing['aliases_json'] === null || $existing['aliases_json'] === '') {
                $updateIng->execute([
                    json_encode($aliases, JSON_UNESCAPED_UNICODE),
                    $isStaple ? 1 : 0,
                    $dietFlag,
                    (int) $existing['id'],
                ]);
            }
        }

        $seedRecipesBySlug = [];
        foreach ($seed['recipes'] as $sr) {
            $seedRecipesBySlug[$sr['slug']] = $sr;
        }

        $recipes = $pdo->query('SELECT id, slug, cuisine, region, diet_type, image_url, instructions_json, views_count FROM recipes')->fetchAll();
        $updateRecipe = $pdo->prepare(
            'UPDATE recipes SET region = ?, diet_type = ?, image_url = ?, views_count = ?, image_emoji = ? WHERE id = ?'
        );
        $countSteps = $pdo->prepare('SELECT COUNT(*) FROM recipe_steps WHERE recipe_id = ?');
        $insertStep = $pdo->prepare(
            'INSERT INTO recipe_steps (recipe_id, step_number, instruction, timer_seconds) VALUES (?, ?, ?, ?)'
        );

        foreach ($recipes as $row) {
            $rid = (int) $row['id'];
            $slug = (string) $row['slug'];
            $seedMatch = $seedRecipesBySlug[$slug] ?? null;

            $region = trim((string) $row['region']) !== ''
                ? (string) $row['region']
                : ($seedMatch['region'] ?? (string) $row['cuisine']);

            $dietType = $seedMatch['diet_type'] ?? (trim((string) $row['diet_type']) !== '' ? (string) $row['diet_type'] : 'veg');
            $currentImg = trim((string) ($row['image_url'] ?? ''));
            $isOldLocalSvg = str_starts_with($currentImg, 'assets/images/recipes/');
            $imageUrl = ($currentImg !== '' && !$isOldLocalSvg)
                ? $currentImg
                : ($seedMatch['image_url'] ?? DEFAULT_RECIPE_IMAGE);
            $views = (int) $row['views_count'] > 0
                ? (int) $row['views_count']
                : (int) ($seedMatch['views_count'] ?? 0);

            $updateRecipe->execute([$region, $dietType, $imageUrl, $views, '', $rid]);

            $countSteps->execute([$rid]);
            if ((int) $countSteps->fetchColumn() === 0) {
                if ($seedMatch !== null) {
                    foreach ($seedMatch['steps'] as $idx => $step) {
                        $insertStep->execute([$rid, $idx + 1, $step['instruction'], $step['timer_seconds']]);
                    }
                } else {
                    $decoded = json_decode((string) $row['instructions_json'], true) ?: [];
                    foreach (array_values($decoded) as $idx => $text) {
                        $insertStep->execute([$rid, $idx + 1, (string) $text, null]);
                    }
                }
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

function migrateCatalogExpansion(PDO $pdo): void
{
    $seed = require __DIR__ . '/seed_data.php';

    $pdo->beginTransaction();
    try {
        $ingredientIds = [];
        foreach ($pdo->query('SELECT id, name FROM ingredients')->fetchAll() as $row) {
            $ingredientIds[strtolower((string) $row['name'])] = (int) $row['id'];
        }

        $ingStmt = $pdo->prepare(
            'INSERT INTO ingredients
            (name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json, aliases_json, is_staple)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($seed['ingredients'] as $item) {
            [$name, $cat, $kcal, $protein, $carbs, $fat, $allergen, $dietFlag, $subs, $aliases, $isStaple] = $item;
            $key = strtolower((string) $name);
            if (!isset($ingredientIds[$key])) {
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
                    json_encode($aliases, JSON_UNESCAPED_UNICODE),
                    $isStaple ? 1 : 0,
                ]);
                $ingredientIds[$key] = (int) $pdo->lastInsertId();
            }
        }

        $existingSlugs = [];
        foreach ($pdo->query('SELECT slug FROM recipes')->fetchAll(PDO::FETCH_COLUMN) as $s) {
            $existingSlugs[(string) $s] = true;
        }

        $recStmt = $pdo->prepare(
            'INSERT INTO recipes
            (title, slug, description, cuisine, region, category, prep_time_min, cook_time_min, servings, difficulty, diet_type, dietary_tags, instructions_json, image_url, image_emoji, views_count)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $riStmt = $pdo->prepare(
            'INSERT INTO recipe_ingredients
            (recipe_id, ingredient_id, quantity, unit, grams_approx, is_optional)
            VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stepStmt = $pdo->prepare(
            'INSERT INTO recipe_steps (recipe_id, step_number, instruction, timer_seconds) VALUES (?, ?, ?, ?)'
        );

        foreach ($seed['recipes'] as $recipe) {
            if (isset($existingSlugs[$recipe['slug']])) {
                continue;
            }
            $stepTexts = array_map(static fn (array $s): string => $s['instruction'], $recipe['steps']);
            $recStmt->execute([
                $recipe['title'],
                $recipe['slug'],
                $recipe['description'],
                $recipe['cuisine'],
                $recipe['region'],
                $recipe['category'],
                $recipe['prep_time_min'],
                $recipe['cook_time_min'],
                $recipe['servings'],
                $recipe['difficulty'],
                $recipe['diet_type'],
                $recipe['dietary_tags'],
                json_encode($stepTexts, JSON_UNESCAPED_UNICODE),
                $recipe['image_url'],
                $recipe['image_emoji'] ?? '',
                $recipe['views_count'] ?? 0,
            ]);
            $recipeId = (int) $pdo->lastInsertId();
            $existingSlugs[$recipe['slug']] = true;

            foreach ($recipe['ingredients'] as $ri) {
                [$ingName, $qty, $unit, $grams, $isOpt] = $ri;
                $ingId = $ingredientIds[strtolower((string) $ingName)] ?? null;
                if ($ingId === null) {
                    continue;
                }
                $riStmt->execute([$recipeId, $ingId, $qty, $unit, $grams, $isOpt ? 1 : 0]);
            }

            foreach ($recipe['steps'] as $idx => $step) {
                $stepStmt->execute([
                    $recipeId,
                    $idx + 1,
                    $step['instruction'],
                    $step['timer_seconds'],
                ]);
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

function ensureDefaultAdmin(PDO $pdo): void
{
    $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($adminCount > 0) {
        return;
    }

    $email = getenv('SRG_ADMIN_EMAIL') ?: 'admin@smartchef.local';
    $password = getenv('SRG_ADMIN_PASS') ?: 'Admin@12345';
    $name = 'Admin Chef';

    $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
    $check->execute([strtolower($email)]);
    $existing = $check->fetch();

    if ($existing) {
        $upd = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
        $upd->execute([(int) $existing['id']]);
        return;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, diet_preference, role) VALUES (?, ?, ?, 'all', 'admin')"
    );
    $stmt->execute([$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
}
