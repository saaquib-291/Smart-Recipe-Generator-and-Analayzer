<?php
/**
 * Admin CRUD API (Protected: role === 'admin' + CSRF)
 * Supports recipes, ingredients, and recipe steps.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/recipe_helpers.php';

function slugifyTitle(string $title): string
{
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title) ?? '', '-'));
    return $slug !== '' ? $slug : 'recipe';
}

function makeUniqueSlug(PDO $pdo, string $baseSlug, ?int $ignoreId = null): string
{
    $slug = $baseSlug;
    $suffix = 2;
    while (true) {
        if ($ignoreId !== null) {
            $stmt = $pdo->prepare('SELECT id FROM recipes WHERE slug = ? AND id != ?');
            $stmt->execute([$slug, $ignoreId]);
        } else {
            $stmt = $pdo->prepare('SELECT id FROM recipes WHERE slug = ?');
            $stmt->execute([$slug]);
        }
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $baseSlug . '-' . $suffix;
        $suffix++;
    }
}

function syncRecipeInstructionsJson(PDO $pdo, int $recipeId): void
{
    $stmt = $pdo->prepare('SELECT instruction FROM recipe_steps WHERE recipe_id = ? ORDER BY step_number ASC, id ASC');
    $stmt->execute([$recipeId]);
    $texts = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $pdo->prepare('UPDATE recipes SET instructions_json = ? WHERE id = ?')
        ->execute([json_encode($texts, JSON_UNESCAPED_UNICODE), $recipeId]);
}

try {
    $pdo = Database::getConnection();
    $admin = requireAdmin($pdo, true);
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $rows = $pdo->query('SELECT * FROM recipes ORDER BY id DESC')->fetchAll();
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $ingMap = fetchRecipeIngredientsMap($pdo, $ids);
        $stepsMap = fetchRecipeStepsMap($pdo, $ids);
        $favMap = fetchFavoritesCountMap($pdo, $ids);

        $recipes = [];
        foreach ($rows as $row) {
            $rid = (int) $row['id'];
            $recipes[] = hydrateRecipeRow($row, $ingMap[$rid] ?? [], $stepsMap[$rid] ?? [], $favMap[$rid] ?? 0);
        }

        $ingredients = $pdo->query(
            'SELECT id, name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json, aliases_json, is_staple
             FROM ingredients ORDER BY category ASC, name ASC'
        )->fetchAll();

        foreach ($ingredients as &$ing) {
            $ing['id'] = (int) $ing['id'];
            $ing['is_staple'] = (bool) $ing['is_staple'];
            $ing['calories_per_100g'] = (float) $ing['calories_per_100g'];
            $ing['protein_per_100g'] = (float) $ing['protein_per_100g'];
            $ing['carbs_per_100g'] = (float) $ing['carbs_per_100g'];
            $ing['fat_per_100g'] = (float) $ing['fat_per_100g'];
            $ing['aliases'] = json_decode((string) ($ing['aliases_json'] ?? '[]'), true) ?: [];
            $ing['substitutes'] = json_decode((string) ($ing['substitutes_json'] ?? '[]'), true) ?: [];
            unset($ing['aliases_json'], $ing['substitutes_json']);
        }

        jsonResponse([
            'status' => 'ok',
            'admin' => $admin,
            'recipes' => $recipes,
            'ingredients' => $ingredients,
        ]);
    }

    $input = readJsonInput();
    if (empty($input)) {
        $input = $_POST;
    }
    requireCsrf(true, is_string($input['csrf_token'] ?? null) ? $input['csrf_token'] : null);

    $resource = strtolower(trim((string) ($input['resource'] ?? $_GET['resource'] ?? '')));

    if ($resource === 'recipe') {
        if ($method === 'DELETE') {
            $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                jsonResponse(['status' => 'error', 'message' => 'Valid recipe id is required.'], 422);
            }
            $pdo->prepare('DELETE FROM recipes WHERE id = ?')->execute([$id]);
            jsonResponse(['status' => 'ok', 'message' => 'Recipe deleted.']);
        }

        if ($method === 'POST' || $method === 'PUT') {
            $id = (int) ($input['id'] ?? 0);
            $title = trim((string) ($input['title'] ?? ''));
            $description = trim((string) ($input['description'] ?? ''));
            $region = trim((string) ($input['region'] ?? 'Global'));
            $category = trim((string) ($input['category'] ?? 'Dinner'));
            $dietType = strtolower(trim((string) ($input['diet_type'] ?? 'veg')));
            $difficulty = trim((string) ($input['difficulty'] ?? 'Easy'));
            $prepMin = max(0, (int) ($input['prep_time_min'] ?? 10));
            $cookMin = max(0, (int) ($input['cook_time_min'] ?? 15));
            $servings = max(1, (int) ($input['servings'] ?? 2));
            $imageUrl = trim((string) ($input['image_url'] ?? ''));
            if ($imageUrl === '') {
                $imageUrl = 'assets/images/recipes/default.svg';
            }

            if (mb_strlen($title) < 2 || mb_strlen($title) > 150) {
                jsonResponse(['status' => 'error', 'message' => 'Title must be between 2 and 150 characters.'], 422);
            }
            if ($description === '') {
                jsonResponse(['status' => 'error', 'message' => 'Description is required.'], 422);
            }
            if (!in_array($dietType, ['veg', 'non-veg', 'egg', 'vegan'], true)) {
                jsonResponse(['status' => 'error', 'message' => 'Invalid diet type.'], 422);
            }
            if (!in_array($difficulty, ['Easy', 'Medium', 'Hard'], true)) {
                jsonResponse(['status' => 'error', 'message' => 'Invalid difficulty level.'], 422);
            }

            $ingredients = is_array($input['ingredients'] ?? null) ? $input['ingredients'] : [];
            $steps = is_array($input['steps'] ?? null) ? $input['steps'] : [];

            $cleanSteps = [];
            foreach ($steps as $st) {
                $text = trim((string) ($st['instruction'] ?? ''));
                if ($text === '') {
                    continue;
                }
                $timer = isset($st['timer_seconds']) && $st['timer_seconds'] !== '' && (int) $st['timer_seconds'] > 0
                    ? (int) $st['timer_seconds']
                    : null;
                $cleanSteps[] = ['instruction' => $text, 'timer_seconds' => $timer];
            }

            $stepTexts = array_map(static fn (array $s): string => $s['instruction'], $cleanSteps);
            $slug = makeUniqueSlug($pdo, slugifyTitle($title), $id > 0 ? $id : null);

            $pdo->beginTransaction();
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE recipes
                         SET title = ?, slug = ?, description = ?, cuisine = ?, region = ?, category = ?,
                             prep_time_min = ?, cook_time_min = ?, servings = ?, difficulty = ?, diet_type = ?,
                             dietary_tags = ?, instructions_json = ?, image_url = ?
                         WHERE id = ?'
                    );
                    $stmt->execute([
                        $title,
                        $slug,
                        $description,
                        $region,
                        $region,
                        $category,
                        $prepMin,
                        $cookMin,
                        $servings,
                        $difficulty,
                        $dietType,
                        $dietType,
                        json_encode($stepTexts, JSON_UNESCAPED_UNICODE),
                        $imageUrl,
                        $id,
                    ]);
                    $recipeId = $id;
                    $pdo->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = ?')->execute([$recipeId]);
                    $pdo->prepare('DELETE FROM recipe_steps WHERE recipe_id = ?')->execute([$recipeId]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO recipes
                         (title, slug, description, cuisine, region, category, prep_time_min, cook_time_min, servings, difficulty, diet_type, dietary_tags, instructions_json, image_url, image_emoji, views_count)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)'
                    );
                    $stmt->execute([
                        $title,
                        $slug,
                        $description,
                        $region,
                        $region,
                        $category,
                        $prepMin,
                        $cookMin,
                        $servings,
                        $difficulty,
                        $dietType,
                        $dietType,
                        json_encode($stepTexts, JSON_UNESCAPED_UNICODE),
                        $imageUrl,
                        '',
                    ]);
                    $recipeId = (int) $pdo->lastInsertId();
                }

                $riStmt = $pdo->prepare(
                    'INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit, grams_approx, is_optional)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($ingredients as $ing) {
                    $ingId = (int) ($ing['ingredient_id'] ?? 0);
                    if ($ingId <= 0) {
                        continue;
                    }
                    $qty = max(0.01, (float) ($ing['quantity'] ?? 1));
                    $unit = trim((string) ($ing['unit'] ?? 'unit')) ?: 'unit';
                    $grams = max(1.0, (float) ($ing['grams_approx'] ?? 100));
                    $isOpt = !empty($ing['is_optional']) ? 1 : 0;
                    $riStmt->execute([$recipeId, $ingId, $qty, $unit, $grams, $isOpt]);
                }

                $stepStmt = $pdo->prepare(
                    'INSERT INTO recipe_steps (recipe_id, step_number, instruction, timer_seconds) VALUES (?, ?, ?, ?)'
                );
                foreach ($cleanSteps as $idx => $cs) {
                    $stepStmt->execute([$recipeId, $idx + 1, $cs['instruction'], $cs['timer_seconds']]);
                }

                $pdo->commit();
                jsonResponse([
                    'status' => 'ok',
                    'message' => $id > 0 ? 'Recipe updated.' : 'Recipe created.',
                    'id' => $recipeId,
                ], $id > 0 ? 200 : 201);
            } catch (Throwable $txErr) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $txErr;
            }
        }
    }

    if ($resource === 'ingredient') {
        if ($method === 'DELETE') {
            $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                jsonResponse(['status' => 'error', 'message' => 'Valid ingredient id is required.'], 422);
            }
            $pdo->prepare('DELETE FROM ingredients WHERE id = ?')->execute([$id]);
            jsonResponse(['status' => 'ok', 'message' => 'Ingredient deleted.']);
        }

        if ($method === 'POST' || $method === 'PUT') {
            $id = (int) ($input['id'] ?? 0);
            $name = trim((string) ($input['name'] ?? ''));
            $category = trim((string) ($input['category'] ?? 'Vegetable'));
            $dietFlag = strtolower(trim((string) ($input['dietary_flag'] ?? 'vegan')));
            $isStaple = !empty($input['is_staple']) ? 1 : 0;
            $kcal = max(0.0, (float) ($input['calories_per_100g'] ?? 0));
            $protein = max(0.0, (float) ($input['protein_per_100g'] ?? 0));
            $carbs = max(0.0, (float) ($input['carbs_per_100g'] ?? 0));
            $fat = max(0.0, (float) ($input['fat_per_100g'] ?? 0));
            $allergen = trim((string) ($input['allergen'] ?? '')) ?: null;

            $rawAliases = $input['aliases'] ?? [];
            if (is_string($rawAliases)) {
                $rawAliases = array_values(array_filter(array_map('trim', explode(',', $rawAliases))));
            }
            $rawSubs = $input['substitutes'] ?? [];
            if (is_string($rawSubs)) {
                $rawSubs = array_values(array_filter(array_map('trim', explode(',', $rawSubs))));
            }

            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                jsonResponse(['status' => 'error', 'message' => 'Ingredient name must be between 2 and 100 characters.'], 422);
            }

            // Duplicate check
            if ($id > 0) {
                $dup = $pdo->prepare('SELECT id FROM ingredients WHERE LOWER(name) = ? AND id != ?');
                $dup->execute([strtolower($name), $id]);
            } else {
                $dup = $pdo->prepare('SELECT id FROM ingredients WHERE LOWER(name) = ?');
                $dup->execute([strtolower($name)]);
            }
            if ($dup->fetch()) {
                jsonResponse(['status' => 'error', 'message' => 'An ingredient with that name already exists.'], 409);
            }

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE ingredients
                     SET name = ?, category = ?, calories_per_100g = ?, protein_per_100g = ?, carbs_per_100g = ?, fat_per_100g = ?,
                         allergen = ?, dietary_flag = ?, substitutes_json = ?, aliases_json = ?, is_staple = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $name,
                    $category,
                    $kcal,
                    $protein,
                    $carbs,
                    $fat,
                    $allergen,
                    $dietFlag,
                    json_encode($rawSubs, JSON_UNESCAPED_UNICODE),
                    json_encode($rawAliases, JSON_UNESCAPED_UNICODE),
                    $isStaple,
                    $id,
                ]);
                jsonResponse(['status' => 'ok', 'message' => 'Ingredient updated.', 'id' => $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO ingredients
                     (name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json, aliases_json, is_staple)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $name,
                    $category,
                    $kcal,
                    $protein,
                    $carbs,
                    $fat,
                    $allergen,
                    $dietFlag,
                    json_encode($rawSubs, JSON_UNESCAPED_UNICODE),
                    json_encode($rawAliases, JSON_UNESCAPED_UNICODE),
                    $isStaple,
                ]);
                jsonResponse(['status' => 'ok', 'message' => 'Ingredient added.', 'id' => (int) $pdo->lastInsertId()], 201);
            }
        }
    }

    if ($resource === 'step') {
        if ($method === 'DELETE') {
            $stepId = (int) ($input['id'] ?? $_GET['id'] ?? 0);
            if ($stepId <= 0) {
                jsonResponse(['status' => 'error', 'message' => 'Valid step id is required.'], 422);
            }
            $rowStmt = $pdo->prepare('SELECT recipe_id FROM recipe_steps WHERE id = ?');
            $rowStmt->execute([$stepId]);
            $row = $rowStmt->fetch();
            if (!$row) {
                jsonResponse(['status' => 'error', 'message' => 'Step not found.'], 404);
            }
            $recipeId = (int) $row['recipe_id'];
            $pdo->prepare('DELETE FROM recipe_steps WHERE id = ?')->execute([$stepId]);

            // Renumber remaining steps
            $rem = $pdo->prepare('SELECT id FROM recipe_steps WHERE recipe_id = ? ORDER BY step_number ASC, id ASC');
            $rem->execute([$recipeId]);
            $updNum = $pdo->prepare('UPDATE recipe_steps SET step_number = ? WHERE id = ?');
            foreach ($rem->fetchAll(PDO::FETCH_COLUMN) as $idx => $sid) {
                $updNum->execute([$idx + 1, (int) $sid]);
            }
            syncRecipeInstructionsJson($pdo, $recipeId);
            jsonResponse(['status' => 'ok', 'message' => 'Step deleted.']);
        }

        if ($method === 'POST' || $method === 'PUT') {
            $stepId = (int) ($input['id'] ?? 0);
            $recipeId = (int) ($input['recipe_id'] ?? 0);
            $instruction = trim((string) ($input['instruction'] ?? ''));
            $timer = isset($input['timer_seconds']) && $input['timer_seconds'] !== '' && (int) $input['timer_seconds'] > 0
                ? (int) $input['timer_seconds']
                : null;

            if ($recipeId <= 0 || $instruction === '') {
                jsonResponse(['status' => 'error', 'message' => 'Recipe and instruction text are required.'], 422);
            }

            if ($stepId > 0) {
                $stepNum = max(1, (int) ($input['step_number'] ?? 1));
                $pdo->prepare('UPDATE recipe_steps SET step_number = ?, instruction = ?, timer_seconds = ? WHERE id = ? AND recipe_id = ?')
                    ->execute([$stepNum, $instruction, $timer, $stepId, $recipeId]);
                syncRecipeInstructionsJson($pdo, $recipeId);
                jsonResponse(['status' => 'ok', 'message' => 'Step updated.']);
            } else {
                $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(step_number), 0) FROM recipe_steps WHERE recipe_id = ?');
                $maxStmt->execute([$recipeId]);
                $nextNum = (int) $maxStmt->fetchColumn() + 1;
                $pdo->prepare('INSERT INTO recipe_steps (recipe_id, step_number, instruction, timer_seconds) VALUES (?, ?, ?, ?)')
                    ->execute([$recipeId, $nextNum, $instruction, $timer]);
                syncRecipeInstructionsJson($pdo, $recipeId);
                jsonResponse(['status' => 'ok', 'message' => 'Step added.', 'id' => (int) $pdo->lastInsertId()], 201);
            }
        }
    }

    jsonResponse(['status' => 'error', 'message' => 'Unsupported admin resource or method.'], 400);
} catch (Throwable $e) {
    logServerError($e, 'api/admin');
    jsonResponse(['status' => 'error', 'message' => 'Admin operation failed.'], 500);
}
