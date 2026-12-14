<?php
/**
 * Recipe Detail Page
 * - Left sticky indented dish photo stage
 * - Right scrolling editorial floating header (boxed tags/badges + floating text & action buttons),
 *   redesigned Ingredients panel, redesigned Instructions timeline, and horizontally scrolling Similar Dishes rail
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/recipe_helpers.php';

$pdo = Database::getConnection();
$currentUser = currentUser($pdo);

$recipeId = (int) ($_GET['id'] ?? 0);
if ($recipeId <= 0) {
    setFlash('error', 'Recipe not found.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM recipes WHERE id = ?');
$stmt->execute([$recipeId]);
$recipeRow = $stmt->fetch();

if (!$recipeRow) {
    http_response_code(404);
    renderPageHead('Recipe Not Found', $currentUser, false);
    ?>
    <main class="container page-main">
        <div class="mpt-glass state-box">
            <h1 class="pixel-heading" data-pixel-lines="Not Found" data-pixel-size="sm">
                <span class="sr-only">Recipe not found</span>
            </h1>
            <p class="subtitle">The dish you requested does not exist or may have been removed.</p>
            <p style="margin-top:1.25rem;"><a href="index.php" class="btn btn-primary">Back to Home</a></p>
        </div>
    </main>
    <?php
    renderPageFoot();
    exit;
}

// Increment views count & record logged-in user's history
$pdo->prepare('UPDATE recipes SET views_count = views_count + 1 WHERE id = ?')->execute([$recipeId]);
$recipeRow['views_count'] = (int) $recipeRow['views_count'] + 1;

$userPantrySet = [];
$isFavorite = false;
if ($currentUser !== null) {
    $updHist = $pdo->prepare('UPDATE recipe_history SET viewed_at = CURRENT_TIMESTAMP WHERE user_id = ? AND recipe_id = ?');
    $updHist->execute([$currentUser['id'], $recipeId]);
    if ($updHist->rowCount() === 0) {
        $pdo->prepare('INSERT INTO recipe_history (user_id, recipe_id) VALUES (?, ?)')->execute([$currentUser['id'], $recipeId]);
    }

    $pStmt = $pdo->prepare(
        'SELECT i.name FROM user_ingredients ui INNER JOIN ingredients i ON i.id = ui.ingredient_id WHERE ui.user_id = ?'
    );
    $pStmt->execute([$currentUser['id']]);
    foreach ($pStmt->fetchAll(PDO::FETCH_COLUMN) as $pName) {
        $userPantrySet[normalizeIngredientName((string) $pName)] = true;
    }

    $favCheck = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND recipe_id = ?');
    $favCheck->execute([$currentUser['id'], $recipeId]);
    $isFavorite = (bool) $favCheck->fetch();
}

$ingMap = fetchRecipeIngredientsMap($pdo, [$recipeId]);
$stepsMap = fetchRecipeStepsMap($pdo, [$recipeId]);
$favMap = fetchFavoritesCountMap($pdo, [$recipeId]);

$recipe = hydrateRecipeRow(
    $recipeRow,
    $ingMap[$recipeId] ?? [],
    $stepsMap[$recipeId] ?? [],
    $favMap[$recipeId] ?? 0
);

// Similar Dishes (top 8 for smooth horizontal scrolling)
$otherRows = $pdo->prepare(
    'SELECT r.*, COUNT(f.id) AS fav_count
     FROM recipes r
     LEFT JOIN favorites f ON f.recipe_id = r.id
     WHERE r.id != ?
     GROUP BY r.id'
);
$otherRows->execute([$recipeId]);
$candidates = $otherRows->fetchAll();

$candIds = array_map(static fn (array $r): int => (int) $r['id'], $candidates);
$candIngMap = fetchRecipeIngredientsMap($pdo, $candIds);

$currentIngSet = [];
foreach ($recipe['ingredients'] as $ing) {
    if (!$ing['is_staple']) {
        $currentIngSet[normalizeIngredientName($ing['name'])] = true;
    }
}

$similarScored = [];
foreach ($candidates as $crow) {
    $cid = (int) $crow['id'];
    $hydrated = hydrateRecipeRow($crow, $candIngMap[$cid] ?? [], [], (int) ($crow['fav_count'] ?? 0));
    $score = 0;
    if (strcasecmp($hydrated['region'], $recipe['region']) === 0) {
        $score += 3;
    }
    if (strcasecmp($hydrated['diet_type'], $recipe['diet_type']) === 0) {
        $score += 2;
    }
    foreach ($hydrated['ingredients'] as $cing) {
        if (!$cing['is_staple'] && isset($currentIngSet[normalizeIngredientName($cing['name'])])) {
            $score += 2;
        }
    }
    $similarScored[] = ['score' => $score, 'recipe' => $hydrated];
}

usort($similarScored, static function (array $a, array $b): int {
    if ($a['score'] !== $b['score']) {
        return $b['score'] <=> $a['score'];
    }
    $popA = $a['recipe']['views_count'] + ($a['recipe']['favorites_count'] * 5);
    $popB = $b['recipe']['views_count'] + ($b['recipe']['favorites_count'] * 5);
    return $popB <=> $popA;
});
$similarRecipes = array_map(static fn (array $s): array => $s['recipe'], array_slice($similarScored, 0, 8));

renderPageHead($recipe['title'], $currentUser, false);
?>
<main
    class="container page-main"
    id="recipe-app"
    data-recipe-id="<?= $recipe['id'] ?>"
    data-recipe-title="<?= e($recipe['title']) ?>"
    data-base-servings="<?= $recipe['servings'] ?>"
    data-authenticated="<?= $currentUser !== null ? '1' : '0' ?>"
    data-steps="<?= e(json_encode($recipe['steps'], JSON_UNESCAPED_UNICODE)) ?>"
>
    <div class="recipe-split">
        <!-- Left Sticky Indented Photo Stage -->
        <aside class="recipe-stage-left" aria-label="Dish preview">
            <img
                src="<?= e($recipe['image_url']) ?>"
                alt="<?= e($recipe['title']) ?>"
                class="recipe-stage-img"
            >
            <div class="recipe-stage-vignette" aria-hidden="true"></div>
        </aside>

        <!-- Right Scrolling Content Column -->
        <div class="recipe-scroll-right">
            <!-- Floating Unboxed Title, Description, Boxed Badges, and Floating Action Buttons -->
            <header class="recipe-floating-header">
                <div class="meta-row">
                    <span class="kicker-tag" data-picon="spark"><?= e($recipe['region']) ?> · <?= e($recipe['category']) ?></span>
                    <span class="meta-tag diet-<?= e($recipe['diet_type']) ?>"><?= e($recipe['diet_type']) ?></span>
                    <span class="meta-tag"><?= e($recipe['difficulty']) ?></span>
                </div>

                <h1><?= e($recipe['title']) ?></h1>
                <p class="subtitle"><?= e($recipe['description']) ?></p>

                <div class="meta-row">
                    <span class="meta-tag">Prep: <?= $recipe['prep_time_min'] ?> min</span>
                    <span class="meta-tag">Cook: <?= $recipe['cook_time_min'] ?> min</span>
                    <span class="meta-tag">Total: <?= $recipe['total_time_min'] ?> min</span>
                    <span class="meta-tag"><?= $recipe['calories_per_serving'] ?> kcal / serving</span>
                    <span class="meta-tag">P <?= $recipe['protein_per_serving'] ?>g</span>
                    <span class="meta-tag">C <?= $recipe['carbs_per_serving'] ?>g</span>
                    <span class="meta-tag">F <?= $recipe['fat_per_serving'] ?>g</span>
                </div>

                <div class="recipe-floating-actions">
                    <button type="button" class="btn btn-primary" id="start-cooking-mode" data-picon="bolt">
                        <span>Cooking Mode</span>
                    </button>
                    <button
                        type="button"
                        class="btn <?= $isFavorite ? 'btn-primary' : 'btn-secondary' ?>"
                        id="favorite-toggle-btn"
                        aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>"
                        data-picon="eye"
                    >
                        <span><?= $isFavorite ? 'Favourited' : 'Save to Favourites' ?> (<span id="fav-count-text"><?= $recipe['favorites_count'] ?></span>)</span>
                    </button>
                    <button type="button" class="btn btn-secondary" id="share-recipe-btn" data-picon="arrow">
                        <span>Share</span>
                    </button>
                </div>
                <div id="recipe-action-status" class="muted-text" aria-live="polite"></div>
            </header>

            <!-- Ingredients Section (Right Side) -->
            <section class="mpt-glass recipe-panel" aria-labelledby="ingredients-heading">
                <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:0.75rem;">
                    <div>
                        <span class="kicker-tag" style="margin-bottom:0.5rem;">Pantry Check</span>
                        <h2 id="ingredients-heading" class="pixel-heading pixel-heading-left" data-pixel-lines="Ingredients" data-pixel-size="sm">
                            <span class="sr-only">Ingredients</span>
                        </h2>
                    </div>
                    <div class="servings-control">
                        <label for="servings-input" class="muted-text">Servings</label>
                        <button type="button" id="servings-minus" aria-label="Decrease servings">-</button>
                        <input type="number" id="servings-input" min="1" max="24" value="<?= $recipe['servings'] ?>">
                        <button type="button" id="servings-plus" aria-label="Increase servings">+</button>
                    </div>
                </div>

                <?php if ($currentUser === null): ?>
                    <p class="muted-text" style="margin-top:0.65rem;">
                        <a href="login.php?next=<?= urlencode('recipe.php?id=' . $recipe['id']) ?>">Sign in</a> to mark ingredients you already have in your pantry.
                    </p>
                <?php endif; ?>

                <ul class="ingredient-check-list" id="recipe-ingredients-list">
                    <?php foreach ($recipe['ingredients'] as $ing):
                        $norm = normalizeIngredientName($ing['name']);
                        $hasItem = $currentUser !== null && (isset($userPantrySet[$norm]) || $ing['is_staple']);
                        $itemClass = '';
                        $statusLabel = $ing['is_optional'] ? 'Optional' : '';
                        if ($currentUser !== null) {
                            if ($ing['is_staple']) {
                                $itemClass = 'has-item';
                                $statusLabel = 'Staple';
                            } elseif ($hasItem) {
                                $itemClass = 'has-item';
                                $statusLabel = 'You have';
                            } else {
                                $itemClass = $ing['is_optional'] ? '' : 'missing-item';
                                $statusLabel = $ing['is_optional'] ? 'Optional' : 'Missing';
                            }
                        } elseif ($ing['is_staple']) {
                            $statusLabel = 'Staple';
                        }
                        ?>
                        <li class="ingredient-check-item <?= e($itemClass) ?>">
                            <div style="display:flex; align-items:center; gap:0.45rem; flex-wrap:wrap;">
                                <strong><?= e($ing['name']) ?></strong>
                                <?php if ($statusLabel !== ''): ?>
                                    <span class="meta-tag"><?= e($statusLabel) ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="ing-qty" data-base-qty="<?= e((string) $ing['quantity']) ?>" data-unit="<?= e($ing['unit']) ?>">
                                <?= e((string) (float) $ing['quantity']) ?> <?= e($ing['unit']) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <!-- Instructions Section (Right Side) -->
            <section class="mpt-glass recipe-panel" aria-labelledby="steps-heading">
                <span class="kicker-tag" style="margin-bottom:0.5rem;">Method</span>
                <h2 id="steps-heading" class="pixel-heading pixel-heading-left" data-pixel-lines="Instructions" data-pixel-size="sm">
                    <span class="sr-only">Instructions</span>
                </h2>
                <ol class="steps-list" id="recipe-steps-list">
                    <?php foreach ($recipe['steps'] as $step):
                        $secs = $step['timer_seconds'];
                        ?>
                        <li class="step-card" data-step-number="<?= (int) $step['step_number'] ?>" data-timer-seconds="<?= $secs !== null ? (int) $secs : '' ?>">
                            <div class="step-head">
                                <span class="step-num">Step <?= str_pad((string) $step['step_number'], 2, '0', STR_PAD_LEFT) ?></span>
                                <?php if ($secs !== null && $secs > 0):
                                    $mins = intdiv((int) $secs, 60);
                                    $rem = (int) $secs % 60;
                                    $formatted = sprintf('%02d:%02d', $mins, $rem);
                                    ?>
                                    <div class="timer-box" data-duration="<?= (int) $secs ?>">
                                        <span class="timer-readout"><?= e($formatted) ?></span>
                                        <button type="button" class="btn btn-secondary btn-sm timer-toggle">Start</button>
                                        <button type="button" class="btn btn-secondary btn-sm timer-reset">Reset</button>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <p><?= e($step['instruction']) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
        </div>
    </div>

    <!-- Horizontally Scrolling Similar Dishes -->
    <?php if (!empty($similarRecipes)): ?>
        <section class="discover-section" aria-labelledby="similar-heading">
            <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
                <div>
                    <span class="kicker-tag" data-picon="spark" style="margin-bottom:0.5rem;">Recommendations</span>
                    <h2 id="similar-heading" class="pixel-heading pixel-heading-left" data-pixel-lines="Similar Dishes" data-pixel-size="sm">
                        <span class="sr-only">Similar Dishes</span>
                    </h2>
                </div>
                <span class="muted-text">Scroll horizontally to explore</span>
            </div>
            <div class="similar-rail" role="region" aria-label="Similar dishes">
                <?php foreach ($similarRecipes as $sim): ?>
                    <article class="recipe-card">
                        <a href="recipe.php?id=<?= $sim['id'] ?>" tabindex="-1">
                            <img class="recipe-card-img" src="<?= e($sim['image_url']) ?>" alt="<?= e($sim['title']) ?>" loading="lazy">
                        </a>
                        <div class="recipe-card-body">
                            <div class="meta-row">
                                <span class="meta-tag diet-<?= e($sim['diet_type']) ?>"><?= e($sim['diet_type']) ?></span>
                                <span class="meta-tag"><?= e($sim['region']) ?></span>
                                <span class="meta-tag"><?= $sim['total_time_min'] ?> min</span>
                            </div>
                            <h3 class="recipe-card-title">
                                <a href="recipe.php?id=<?= $sim['id'] ?>"><?= e($sim['title']) ?></a>
                            </h3>
                            <p class="muted-text"><?= e($sim['description']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<!-- Glass Cooking Mode Overlay -->
<div class="cooking-overlay" id="cooking-overlay" role="dialog" aria-modal="true" aria-labelledby="cooking-step-label" hidden>
    <div style="display:flex; justify-content:space-between; align-items:center; gap:1rem; max-width:720px; width:100%; margin:0 auto;">
        <div>
            <strong><?= e($recipe['title']) ?></strong>
            <span class="muted-text" id="cooking-step-label" style="margin-left:0.5rem;">Step 1</span>
        </div>
        <button type="button" class="btn btn-secondary btn-sm" id="cooking-exit-btn">Exit Cooking Mode</button>
    </div>

    <div class="mpt-composer" style="margin:auto; width:min(720px, 100%); padding:2rem;">
        <span class="mpt-sheen" aria-hidden="true"></span>
        <div class="mpt-progress" aria-hidden="true" style="margin-bottom:1.5rem;">
            <span id="cooking-progress-bar" style="transform:scaleX(0.25);"></span>
        </div>
        <div class="cooking-body">
            <p class="cooking-step-text" id="cooking-step-text"></p>
            <div id="cooking-timer-wrap" class="timer-box" style="justify-content:center;" hidden>
                <span class="timer-readout" id="cooking-timer-readout">00:00</span>
                <button type="button" class="btn btn-primary" id="cooking-timer-toggle">Start timer</button>
                <button type="button" class="btn btn-secondary" id="cooking-timer-reset">Reset</button>
            </div>
        </div>
    </div>

    <div class="cooking-footer">
        <button type="button" class="btn btn-secondary" id="cooking-prev-btn">Previous</button>
        <button type="button" class="btn btn-primary" id="cooking-next-btn">Next</button>
    </div>
</div>
<?php
renderPageFoot(['assets/js/recipe.js']);
