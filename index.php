<?php
/**
 * Home Page
 * - No top header/navbar; floating profile/theme menu in top right.
 * - First screen: Pixel-face headline + liquid-glass composer (Search by dish vs Suggest from ingredients) + multi-parameter filters.
 * - Below the fold: Compact featured cuisines showcase linking to cuisines.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = Database::getConnection();
$currentUser = currentUser($pdo);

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

$requestedMode = ($_GET['mode'] ?? '') === 'ingredients' ? 'ingredients' : 'search';
if ($requestedMode === 'ingredients' && $currentUser !== null && empty($savedIngredients)) {
    setFlash('info', 'You do not have any saved ingredients yet. Add some here to get pantry-based recipe suggestions.');
    header('Location: profile.php?reason=no_ingredients');
    exit;
}

$defaultDiet = $currentUser['diet_preference'] ?? 'all';
$totalDishes = (int) $pdo->query('SELECT COUNT(*) FROM recipes')->fetchColumn();
$regions = $pdo->query(
    "SELECT DISTINCT COALESCE(NULLIF(region, ''), cuisine) AS reg FROM recipes ORDER BY reg ASC"
)->fetchAll(PDO::FETCH_COLUMN);
$categories = $pdo->query(
    'SELECT DISTINCT category FROM recipes ORDER BY category ASC'
)->fetchAll(PDO::FETCH_COLUMN);

renderPageHead('Home', $currentUser, true);
?>
<main
    class="container page-main"
    id="home-app"
    data-authenticated="<?= $currentUser !== null ? '1' : '0' ?>"
    data-default-diet="<?= e($defaultDiet) ?>"
    data-initial-mode="<?= e($requestedMode) ?>"
    data-saved-ingredients="<?= e(json_encode(array_map(static fn (array $r): array => [
        'id' => (int) $r['id'],
        'name' => (string) $r['name'],
        'category' => (string) $r['category'],
        'is_staple' => (bool) $r['is_staple'],
    ], $savedIngredients), JSON_UNESCAPED_UNICODE)) ?>"
>
    <section class="home-hero" aria-label="Recipe Studio">
        <div class="hero-head">
            <span class="kicker-tag">Smart Recipe Studio</span>
            <h1 class="pixel-heading" data-pixel-lines="What are you|cooking today?">
                <span class="sr-only">What are you cooking today?</span>
            </h1>
            <p class="subtitle">Search <?= (int) $totalDishes ?> recipes across <?= count($regions) ?> cuisines or match intelligently against your saved kitchen ingredients.</p>
        </div>

        <div class="composer-card">
            <div class="composer-top">
                <div class="mode-tabs" role="tablist" aria-label="Recommendation mode">
                    <button
                        type="button"
                        class="mode-tab <?= $requestedMode === 'search' ? 'active' : '' ?>"
                        id="tab-search"
                        role="tab"
                        aria-selected="<?= $requestedMode === 'search' ? 'true' : 'false' ?>"
                        aria-controls="panel-search"
                        data-mode="search"
                    >
                        Search by dish name
                    </button>
                    <button
                        type="button"
                        class="mode-tab <?= $requestedMode === 'ingredients' ? 'active' : '' ?>"
                        id="tab-ingredients"
                        role="tab"
                        aria-selected="<?= $requestedMode === 'ingredients' ? 'true' : 'false' ?>"
                        aria-controls="panel-ingredients"
                        data-mode="ingredients"
                    >
                        Suggest from my ingredients
                    </button>
                </div>

                <a href="cuisines.php" class="btn btn-secondary btn-sm">Browse all <?= count($regions) ?> cuisines</a>
            </div>

            <!-- Mode 1: Dish Search -->
            <div id="panel-search" role="tabpanel" aria-labelledby="tab-search" <?= $requestedMode !== 'search' ? 'hidden' : '' ?>>
                <div class="field autocomplete-wrap">
                    <label for="dish-search-input" class="sr-only">Search by dish, cuisine, tag, or ingredient</label>
                    <div class="composer-input-wrap">
                        <input
                            type="search"
                            id="dish-search-input"
                            class="composer-search-input"
                            autocomplete="off"
                            role="combobox"
                            aria-expanded="false"
                            aria-autocomplete="list"
                            aria-controls="dish-suggestions"
                        >
                        <div class="typing-placeholder" id="composer-typing-ph" aria-hidden="true">
                            <span id="composer-typing-text"></span><span class="typing-caret"></span>
                        </div>
                    </div>
                    <div id="dish-suggestions" class="suggestions-menu" role="listbox" hidden></div>
                </div>
            </div>

            <!-- Mode 2: Suggest from saved ingredients -->
            <div id="panel-ingredients" role="tabpanel" aria-labelledby="tab-ingredients" <?= $requestedMode !== 'ingredients' ? 'hidden' : '' ?>>
                <?php if ($currentUser === null): ?>
                    <div class="state-box">
                        <p>Sign in to view your saved pantry ingredients and get personalized recipe suggestions.</p>
                        <div style="display:flex; justify-content:center; gap:0.6rem; margin-top:1rem; flex-wrap:wrap;">
                            <a href="login.php?next=index.php%3Fmode%3Dingredients" class="btn btn-primary">Login</a>
                            <a href="register.php?next=profile.php" class="btn btn-secondary">Register</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="chip-toolbar">
                        <div>
                            <strong>Your ingredients</strong>
                            <span class="muted-text" id="selected-ing-count"></span>
                        </div>
                        <div class="chip-actions">
                            <button type="button" class="btn btn-secondary btn-sm" id="chips-select-all">Select all</button>
                            <button type="button" class="btn btn-secondary btn-sm" id="chips-clear">Clear</button>
                            <a href="profile.php" class="btn btn-primary btn-sm">Add more ingredients</a>
                        </div>
                    </div>
                    <div class="chip-group" id="pantry-chips" style="margin-top:0.85rem;"></div>
                    <p class="muted-text" style="margin-top:0.7rem;">Common staples (salt, water, oil, black pepper) do not count as missing.</p>
                <?php endif; ?>
            </div>

            <!-- Primary Filters -->
            <div class="filters-grid" aria-label="Recipe filters">
                <div class="field">
                    <label for="filter-diet">Diet</label>
                    <select id="filter-diet">
                        <option value="all" <?= $defaultDiet === 'all' ? 'selected' : '' ?>>All diets</option>
                        <option value="veg" <?= $defaultDiet === 'veg' ? 'selected' : '' ?>>Veg</option>
                        <option value="non-veg" <?= $defaultDiet === 'non-veg' ? 'selected' : '' ?>>Non-Veg</option>
                        <option value="egg" <?= $defaultDiet === 'egg' ? 'selected' : '' ?>>Egg</option>
                        <option value="vegan" <?= $defaultDiet === 'vegan' ? 'selected' : '' ?>>Vegan</option>
                    </select>
                </div>

                <div class="field">
                    <label for="filter-time">Cooking time</label>
                    <select id="filter-time">
                        <option value="0">Any time</option>
                        <option value="15">Under 15 min</option>
                        <option value="25">Under 25 min</option>
                        <option value="40">Under 40 min</option>
                        <option value="60">Under 60 min</option>
                    </select>
                </div>

                <div class="field">
                    <label for="filter-difficulty">Difficulty</label>
                    <select id="filter-difficulty">
                        <option value="all">All levels</option>
                        <option value="Easy">Easy</option>
                        <option value="Medium">Medium</option>
                        <option value="Hard">Hard</option>
                    </select>
                </div>

                <div class="field">
                    <label for="filter-region">Region / Cuisine</label>
                    <select id="filter-region">
                        <option value="all">All regions (<?= count($regions) ?>)</option>
                        <?php foreach ($regions as $reg): ?>
                            <option value="<?= e($reg) ?>"><?= e($reg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Intelligent Multi-Parameter Filters -->
            <details class="more-filters">
                <summary>More picker parameters (category, tags, allergens, sorting)</summary>
                <div class="filters-grid" style="margin-top:0.85rem;">
                    <div class="field">
                        <label for="filter-category">Category / Meal</label>
                        <select id="filter-category">
                            <option value="all">All categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="filter-tag">Style / Dietary Tag</label>
                        <select id="filter-tag">
                            <option value="all">Any tag</option>
                            <option value="high-protein">High-protein</option>
                            <option value="quick">Quick</option>
                            <option value="low-carb">Low-carb</option>
                            <option value="gluten-free">Gluten-free</option>
                            <option value="dairy-free">Dairy-free</option>
                            <option value="spicy">Spicy</option>
                            <option value="light">Light</option>
                            <option value="comfort-food">Comfort food</option>
                            <option value="sweet">Sweet</option>
                            <option value="savory">Savory</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="filter-allergen">Exclude Allergen</label>
                        <select id="filter-allergen">
                            <option value="none">None</option>
                            <option value="dairy">Dairy</option>
                            <option value="gluten">Gluten</option>
                            <option value="eggs">Eggs</option>
                            <option value="peanuts">Peanuts</option>
                            <option value="soy">Soy</option>
                            <option value="fish">Fish</option>
                            <option value="shellfish">Shellfish</option>
                            <option value="tree-nuts">Tree nuts</option>
                        </select>
                    </div>

                    <div class="field" id="max-missing-wrap" <?= $requestedMode !== 'ingredients' ? 'hidden' : '' ?>>
                        <label for="filter-max-missing">Missing ingredients</label>
                        <select id="filter-max-missing">
                            <option value="-1">Any missing count</option>
                            <option value="0">Ready to cook (0 missing)</option>
                            <option value="1">Up to 1 missing</option>
                            <option value="2">Up to 2 missing</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="filter-sort">Rank / Sort by</label>
                        <select id="filter-sort">
                            <option value="smart">Smart recommendation</option>
                            <option value="popular">Most popular</option>
                            <option value="quickest">Quickest first</option>
                            <option value="high_protein">Highest protein</option>
                            <option value="lowest_cal">Lowest calories</option>
                        </select>
                    </div>
                </div>
            </details>
        </div>
    </section>

    <!-- Active Results -->
    <section class="results-section" aria-labelledby="results-heading">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.95rem; flex-wrap:wrap; gap:0.5rem;">
            <h2 id="results-heading">Recipes</h2>
            <span class="muted-text" id="results-summary" aria-live="polite">Loading...</span>
        </div>
        <div id="results-grid" class="recipe-grid" aria-live="polite"></div>
        <div id="load-more-wrap" style="text-align:center; margin-top:1.35rem;" hidden>
            <button type="button" class="btn btn-secondary" id="load-more-btn">Load more recipes</button>
        </div>
    </section>

    <!-- Compact Cuisines Showcase Below the Fold -->
    <section class="discover-section" aria-labelledby="discover-heading">
        <div class="total-banner">
            <div>
                <h2 id="discover-heading">Explore World Cuisines</h2>
                <p class="subtitle">Browse <?= (int) $totalDishes ?> dishes organized across <?= count($regions) ?> culinary regions, diet mixes, and popular classics.</p>
            </div>
            <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap;">
                <span class="meta-tag" id="total-dishes-badge"><?= (int) $totalDishes ?> dishes available</span>
                <a href="cuisines.php" class="btn btn-primary">Explore all <?= count($regions) ?> cuisines</a>
            </div>
        </div>

        <div id="featured-cuisines-grid" class="cuisine-grid">
            <div class="state-box" style="grid-column:1/-1;"><span class="loading-pulse"></span>Loading featured cuisines...</div>
        </div>
    </section>
</main>
<?php
renderPageFoot(['assets/js/home.js']);
