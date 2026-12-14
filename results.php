<?php
/**
 * Dedicated Results Page
 * - Displays search results (mode=search) or intelligent pantry matches (mode=ingredients)
 * - Supports live query/chip/parameter refinement and URL sync
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = Database::getConnection();
$currentUser = currentUser($pdo);

$mode = ($_GET['mode'] ?? '') === 'ingredients' ? 'ingredients' : 'search';
$savedIngredients = [];

if ($currentUser !== null) {
    $stmt = $pdo->prepare(
        'SELECT i.id, i.name, i.category, i.is_staple
         FROM user_ingredients ui
         INNER JOIN ingredients i ON i.id = ui.ingredient_id
         WHERE ui.user_id = ?
         ORDER BY i.name ASC'
    );
    $stmt->execute([$currentUser['id']]);
    $savedIngredients = $stmt->fetchAll();
}

if ($mode === 'ingredients') {
    if ($currentUser === null) {
        setFlash('info', 'Please sign in to get recipe suggestions from your saved ingredients.');
        $next = sanitizeNextUrl($_SERVER['REQUEST_URI'] ?? 'results.php?mode=ingredients', 'results.php?mode=ingredients');
        header('Location: login.php?next=' . urlencode($next));
        exit;
    }
    if (empty($savedIngredients)) {
        setFlash('info', 'You do not have any saved ingredients yet. Add some here to get pantry-based recipe suggestions.');
        header('Location: profile.php?reason=no_ingredients');
        exit;
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$defaultDiet = $currentUser['diet_preference'] ?? 'all';
$diet = strtolower(trim((string) ($_GET['diet'] ?? $defaultDiet)));
if (!in_array($diet, ALLOWED_DIET_PREFERENCES, true)) {
    $diet = 'all';
}
$maxTime = (int) ($_GET['max_time'] ?? 0);
$difficulty = trim((string) ($_GET['difficulty'] ?? 'all'));
$region = trim((string) ($_GET['region'] ?? 'all'));
$category = trim((string) ($_GET['category'] ?? 'all'));
$tag = strtolower(trim((string) ($_GET['tag'] ?? 'all')));
$excludeAllergen = strtolower(trim((string) ($_GET['exclude_allergen'] ?? 'none')));
$maxMissing = isset($_GET['max_missing']) && $_GET['max_missing'] !== '' ? (int) $_GET['max_missing'] : -1;
$sort = strtolower(trim((string) ($_GET['sort'] ?? 'smart')));

$selectedCsv = trim((string) ($_GET['ingredients'] ?? ''));
$initialSelected = $selectedCsv !== ''
    ? array_values(array_filter(array_map('trim', explode(',', $selectedCsv))))
    : array_map(static fn (array $r): string => (string) $r['name'], $savedIngredients);

$regions = $pdo->query(
    "SELECT DISTINCT COALESCE(NULLIF(region, ''), cuisine) AS reg FROM recipes ORDER BY reg ASC"
)->fetchAll(PDO::FETCH_COLUMN);
$categories = $pdo->query(
    'SELECT DISTINCT category FROM recipes ORDER BY category ASC'
)->fetchAll(PDO::FETCH_COLUMN);

$pixelTitle = $mode === 'ingredients' ? 'Pantry Matches' : 'Recipe Results';

renderPageHead($pixelTitle, $currentUser, false);
?>
<main
    class="container page-main"
    id="results-app"
    data-mode="<?= e($mode) ?>"
    data-authenticated="<?= $currentUser !== null ? '1' : '0' ?>"
    data-saved-ingredients="<?= e(json_encode(array_map(static fn (array $r): array => [
        'id' => (int) $r['id'],
        'name' => (string) $r['name'],
    ], $savedIngredients), JSON_UNESCAPED_UNICODE)) ?>"
    data-initial-selected="<?= e(json_encode($initialSelected, JSON_UNESCAPED_UNICODE)) ?>"
>
    <section class="mpt-sec-head" style="padding-top:1rem;">
        <span class="kicker-tag" data-picon="spark"><?= $mode === 'ingredients' ? 'Ingredient Matcher' : 'Recipe Search' ?></span>
        <h1 class="pixel-heading" data-pixel-lines="<?= e($pixelTitle) ?>">
            <span class="sr-only"><?= e($pixelTitle) ?></span>
        </h1>
        <p class="mpt-lede" id="results-subtitle">
            <?= $mode === 'ingredients'
                ? 'Full matches appear first, followed by partial matches showing what non-staple ingredients are missing.'
                : 'Refine your search query, region, diet, or nutrition parameters below.' ?>
        </p>
    </section>

    <!-- Refine Bar -->
    <div class="mpt-composer-wrap" style="margin:0 auto 2.25rem;">
        <form class="mpt-composer" id="results-composer-form" autocomplete="off">
            <span class="mpt-sheen" aria-hidden="true"></span>

            <div id="results-panel-search" <?= $mode !== 'search' ? 'hidden' : '' ?>>
                <div class="mpt-field">
                    <label for="res-search-input" class="sr-only">Search recipes</label>
                    <input
                        type="search"
                        id="res-search-input"
                        class="mpt-input"
                        value="<?= e($q) ?>"
                        placeholder="Search by dish, cuisine, tag, or ingredient..."
                    >
                </div>
            </div>

            <div id="results-panel-ingredients" <?= $mode !== 'ingredients' ? 'hidden' : '' ?>>
                <div class="chip-toolbar">
                    <div>
                        <strong>Selected ingredients</strong>
                        <span class="muted-text" id="res-ing-count"></span>
                    </div>
                    <div class="chip-actions">
                        <button type="button" class="btn btn-secondary btn-sm" id="res-select-all">Select all</button>
                        <button type="button" class="btn btn-secondary btn-sm" id="res-clear-chips">Clear</button>
                        <a href="profile.php" class="btn btn-primary btn-sm">Edit pantry</a>
                    </div>
                </div>
                <div class="chip-group" id="res-pantry-chips" style="margin-top:0.75rem;"></div>
            </div>

            <div class="mpt-tools">
                <div class="mpt-chips" role="tablist" aria-label="Results mode">
                    <button type="button" class="mpt-chip" id="res-tab-search" role="tab" aria-selected="<?= $mode === 'search' ? 'true' : 'false' ?>" aria-checked="<?= $mode === 'search' ? 'true' : 'false' ?>" data-picon="spark">
                        <span>Search dish</span>
                    </button>
                    <button type="button" class="mpt-chip" id="res-tab-ingredients" role="tab" aria-selected="<?= $mode === 'ingredients' ? 'true' : 'false' ?>" aria-checked="<?= $mode === 'ingredients' ? 'true' : 'false' ?>" data-picon="bars">
                        <span>My ingredients</span>
                    </button>
                    <button type="button" class="mpt-chip" id="res-quick-time" aria-pressed="<?= $maxTime === 25 ? 'true' : 'false' ?>" data-picon="window">
                        <span>Under 25m</span>
                    </button>
                </div>

                <div class="mpt-right">
                    <button
                        type="button"
                        class="mpt-model"
                        id="res-params-btn"
                        aria-haspopup="dialog"
                        aria-expanded="false"
                        aria-controls="res-params-menu"
                        data-picon="bolt"
                    >
                        <span id="res-params-label">Parameters</span>
                        <svg class="mpt-chev" viewBox="0 0 10 6" aria-hidden="true">
                            <path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div class="mpt-menu" id="res-params-menu" role="dialog" aria-label="Results parameters" hidden>
                        <div class="filters-grid" style="grid-template-columns:repeat(2, minmax(0, 1fr));">
                            <div class="field">
                                <label for="res-diet">Diet</label>
                                <select id="res-diet">
                                    <option value="all" <?= $diet === 'all' ? 'selected' : '' ?>>All diets</option>
                                    <option value="veg" <?= $diet === 'veg' ? 'selected' : '' ?>>Veg</option>
                                    <option value="non-veg" <?= $diet === 'non-veg' ? 'selected' : '' ?>>Non-Veg</option>
                                    <option value="egg" <?= $diet === 'egg' ? 'selected' : '' ?>>Egg</option>
                                    <option value="vegan" <?= $diet === 'vegan' ? 'selected' : '' ?>>Vegan</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="res-time">Max time</label>
                                <select id="res-time">
                                    <option value="0" <?= $maxTime === 0 ? 'selected' : '' ?>>Any time</option>
                                    <option value="15" <?= $maxTime === 15 ? 'selected' : '' ?>>Under 15m</option>
                                    <option value="25" <?= $maxTime === 25 ? 'selected' : '' ?>>Under 25m</option>
                                    <option value="40" <?= $maxTime === 40 ? 'selected' : '' ?>>Under 40m</option>
                                    <option value="60" <?= $maxTime === 60 ? 'selected' : '' ?>>Under 60m</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="res-difficulty">Difficulty</label>
                                <select id="res-difficulty">
                                    <option value="all" <?= strtolower($difficulty) === 'all' ? 'selected' : '' ?>>All levels</option>
                                    <option value="Easy" <?= strcasecmp($difficulty, 'Easy') === 0 ? 'selected' : '' ?>>Easy</option>
                                    <option value="Medium" <?= strcasecmp($difficulty, 'Medium') === 0 ? 'selected' : '' ?>>Medium</option>
                                    <option value="Hard" <?= strcasecmp($difficulty, 'Hard') === 0 ? 'selected' : '' ?>>Hard</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="res-region">Cuisine</label>
                                <select id="res-region">
                                    <option value="all">All (<?= count($regions) ?>)</option>
                                    <?php foreach ($regions as $reg): ?>
                                        <option value="<?= e($reg) ?>" <?= strcasecmp($region, $reg) === 0 ? 'selected' : '' ?>><?= e($reg) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="res-category">Category</label>
                                <select id="res-category">
                                    <option value="all">All</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= e($cat) ?>" <?= strcasecmp($category, $cat) === 0 ? 'selected' : '' ?>><?= e($cat) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="res-tag">Tag</label>
                                <select id="res-tag">
                                    <?php
                                    $tagsList = [
                                        'all' => 'Any tag',
                                        'high-protein' => 'High-protein',
                                        'quick' => 'Quick',
                                        'low-carb' => 'Low-carb',
                                        'gluten-free' => 'Gluten-free',
                                        'dairy-free' => 'Dairy-free',
                                        'spicy' => 'Spicy',
                                        'light' => 'Light',
                                        'comfort-food' => 'Comfort food',
                                        'sweet' => 'Sweet',
                                        'savory' => 'Savory',
                                    ];
                                    foreach ($tagsList as $val => $lbl):
                                        ?>
                                        <option value="<?= e($val) ?>" <?= $tag === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="res-allergen">No allergen</label>
                                <select id="res-allergen">
                                    <?php
                                    $allergensList = [
                                        'none' => 'None',
                                        'dairy' => 'Dairy',
                                        'gluten' => 'Gluten',
                                        'eggs' => 'Eggs',
                                        'peanuts' => 'Peanuts',
                                        'soy' => 'Soy',
                                        'fish' => 'Fish',
                                        'shellfish' => 'Shellfish',
                                        'tree-nuts' => 'Tree nuts',
                                    ];
                                    foreach ($allergensList as $val => $lbl):
                                        ?>
                                        <option value="<?= e($val) ?>" <?= $excludeAllergen === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="res-sort">Rank by</label>
                                <select id="res-sort">
                                    <option value="smart" <?= $sort === 'smart' ? 'selected' : '' ?>>Smart match</option>
                                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Popular</option>
                                    <option value="quickest" <?= $sort === 'quickest' ? 'selected' : '' ?>>Quickest</option>
                                    <option value="high_protein" <?= $sort === 'high_protein' ? 'selected' : '' ?>>High protein</option>
                                    <option value="lowest_cal" <?= $sort === 'lowest_cal' ? 'selected' : '' ?>>Low calories</option>
                                </select>
                            </div>
                            <div class="field" id="res-max-missing-wrap" style="grid-column:1/-1;" <?= $mode !== 'ingredients' ? 'hidden' : '' ?>>
                                <label for="res-max-missing">Missing ingredients</label>
                                <select id="res-max-missing">
                                    <option value="-1" <?= $maxMissing === -1 ? 'selected' : '' ?>>Any missing count</option>
                                    <option value="0" <?= $maxMissing === 0 ? 'selected' : '' ?>>Ready to cook (0 missing)</option>
                                    <option value="1" <?= $maxMissing === 1 ? 'selected' : '' ?>>Up to 1 missing</option>
                                    <option value="2" <?= $maxMissing === 2 ? 'selected' : '' ?>>Up to 2 missing</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="mpt-send" aria-label="Update results" data-picon="arrow"></button>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Grid -->
    <section aria-labelledby="results-list-heading">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:0.5rem;">
            <h2 id="results-list-heading"><?= $mode === 'ingredients' ? 'Matched Recipes' : 'Dishes Found' ?></h2>
            <span class="muted-text" id="results-summary" aria-live="polite">Loading...</span>
        </div>
        <div id="results-grid" class="recipe-grid" aria-live="polite"></div>
        <div id="load-more-wrap" style="text-align:center; margin-top:1.5rem;" hidden>
            <button type="button" class="btn btn-secondary" id="load-more-btn">Load more recipes</button>
        </div>
    </section>
</main>
<?php
renderPageFoot(['assets/js/results.js']);
