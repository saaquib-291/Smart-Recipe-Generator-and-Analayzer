<?php
/**
 * Home Page
 * - No top header/navbar; floating profile/theme menu in top right.
 * - First screen (100svh): Pixel-face headline + 720px liquid-glass composer + bottom tools & filter popover.
 * - Below the hero: Active search/ingredient match results + compact 6-cuisine showcase linking to cuisines.php.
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
$totalCuisines = count($regions);
$totalCategories = count($categories);
$totalIngredients = (int) $pdo->query('SELECT COUNT(*) FROM ingredients')->fetchColumn();
$vegFriendlyCount = (int) $pdo->query("SELECT COUNT(*) FROM recipes WHERE diet_type IN ('veg', 'vegan')")->fetchColumn();
$quickDishesCount = (int) $pdo->query('SELECT COUNT(*) FROM recipes WHERE (prep_time_min + cook_time_min) <= 30')->fetchColumn();
$totalStepsCount = (int) $pdo->query('SELECT COUNT(*) FROM recipe_steps')->fetchColumn();
$sampleDishTitles = $pdo->query(
    'SELECT title FROM recipes ORDER BY views_count DESC, id ASC LIMIT 8'
)->fetchAll(PDO::FETCH_COLUMN);

$heroHeadlines = [
    'What are you|cooking today?',
    'Turn your pantry|into dinner.',
    "Dinner starts|with what's on hand.",
    'From shelf staples|to the table.',
    'Pick a cuisine,|follow the steps.',
    'Open the fridge,|make a meal.',
    'Fresh ideas for|hungry nights.',
    'One pot, one pan,|or less.',
    'See what fits|your pantry now.',
    'Thirty cuisines,|step by step.',
    'Cook with what|you already own.',
    'Less waste, more|weeknight meals.',
    'Craving spicy,|warm, or crisp?',
    'Find a dish worth|making tonight.',
    'Breakfast to|late-night plates.',
    'Got twenty minutes|and a pan?',
];

$prevHero = (string) ($_SESSION['home_hero_msg'] ?? '');
$remaining = isset($_SESSION['home_hero_remaining']) ? (int) $_SESSION['home_hero_remaining'] : 0;

if ($prevHero === '' || !in_array($prevHero, $heroHeadlines, true) || $remaining <= 0) {
    $pool = array_values(array_filter(
        $heroHeadlines,
        static fn (string $msg): bool => $msg !== $prevHero
    ));
    $activeHeroHeadline = $pool[random_int(0, count($pool) - 1)];
    $_SESSION['home_hero_msg'] = $activeHeroHeadline;
    $_SESSION['home_hero_remaining'] = random_int(0, 2);
} else {
    $activeHeroHeadline = $prevHero;
    $_SESSION['home_hero_remaining'] = $remaining - 1;
}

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
    <!-- 100svh Mosaic Hero -->
    <section class="mpt-hero" aria-label="Recipe Studio">
        <div class="hero-head">
            <h1 class="pixel-heading" data-pixel-lines="<?= e($activeHeroHeadline) ?>">
                <span class="sr-only"><?= e(str_replace('|', ' ', $activeHeroHeadline)) ?></span>
            </h1>
        </div>

        <div class="mpt-composer-wrap">
            <form class="mpt-composer" id="hero-composer-form" autocomplete="off">
                <span class="mpt-sheen" aria-hidden="true"></span>

                <!-- Mode 1: Borderless Dish Search Input -->
                <div id="panel-search" role="tabpanel" aria-labelledby="tab-search" <?= $requestedMode !== 'search' ? 'hidden' : '' ?>>
                    <div class="mpt-field autocomplete-wrap">
                        <label for="dish-search-input" class="sr-only">Search by dish, cuisine, tag, or ingredient</label>
                        <input
                            type="search"
                            id="dish-search-input"
                            class="mpt-input"
                            data-typing-samples="<?= e(json_encode(array_values($sampleDishTitles), JSON_UNESCAPED_UNICODE)) ?>"
                            role="combobox"
                            aria-expanded="false"
                            aria-autocomplete="list"
                            aria-controls="dish-suggestions"
                        >
                        <span class="mpt-ph" id="composer-typing-ph" aria-hidden="true">
                            <span id="composer-typing-text"></span><span class="mpt-caret"></span>
                        </span>
                        <div id="dish-suggestions" class="suggestions-menu" role="listbox" hidden></div>
                    </div>
                </div>

                <!-- Mode 2: Saved Ingredients Selector -->
                <div id="panel-ingredients" role="tabpanel" aria-labelledby="tab-ingredients" <?= $requestedMode !== 'ingredients' ? 'hidden' : '' ?>>
                    <?php if ($currentUser === null): ?>
                        <div class="state-box" style="padding:1.25rem;">
                            <p>Sign in to view your saved pantry ingredients and get personalized recipe suggestions.</p>
                            <div style="display:flex; justify-content:center; gap:0.6rem; margin-top:0.85rem; flex-wrap:wrap;">
                                <a href="login.php?next=index.php%3Fmode%3Dingredients" class="btn btn-primary btn-sm">Login</a>
                                <a href="register.php?next=profile.php" class="btn btn-secondary btn-sm">Register</a>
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
                                <a href="profile.php" class="btn btn-primary btn-sm">Add more</a>
                            </div>
                        </div>
                        <div class="chip-group" id="pantry-chips" style="margin-top:0.75rem;"></div>
                        <p class="muted-text" style="margin-top:0.6rem; font-size:0.8rem;">Common staples (salt, water, oil, black pepper) do not count as missing.</p>
                    <?php endif; ?>
                </div>

                <!-- Composer Bottom Toolbar -->
                <div class="mpt-tools">
                    <div class="mpt-chips" role="tablist" aria-label="Picker modes and quick toggles">
                        <button
                            type="button"
                            class="mpt-chip"
                            id="tab-search"
                            role="tab"
                            aria-selected="<?= $requestedMode === 'search' ? 'true' : 'false' ?>"
                            aria-checked="<?= $requestedMode === 'search' ? 'true' : 'false' ?>"
                            aria-controls="panel-search"
                            data-mode="search"
                            data-picon="spark"
                        >
                            <span>Search dish</span>
                        </button>
                        <button
                            type="button"
                            class="mpt-chip"
                            id="tab-ingredients"
                            role="tab"
                            aria-selected="<?= $requestedMode === 'ingredients' ? 'true' : 'false' ?>"
                            aria-checked="<?= $requestedMode === 'ingredients' ? 'true' : 'false' ?>"
                            aria-controls="panel-ingredients"
                            data-mode="ingredients"
                            data-picon="bars"
                        >
                            <span>My ingredients</span>
                        </button>
                        <button
                            type="button"
                            class="mpt-chip"
                            id="quick-time-chip"
                            aria-pressed="false"
                            data-picon="window"
                        >
                            <span>Under 25m</span>
                        </button>
                    </div>

                    <div class="mpt-right">
                        <button
                            type="button"
                            class="mpt-model"
                            id="filters-menu-btn"
                            aria-haspopup="dialog"
                            aria-expanded="false"
                            aria-controls="filters-popover"
                            data-picon="bolt"
                        >
                            <span id="active-filters-label">Parameters</span>
                            <svg class="mpt-chev" viewBox="0 0 10 6" aria-hidden="true">
                                <path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>

                        <!-- Popover Parameter Drawer -->
                        <div class="mpt-menu" id="filters-popover" role="dialog" aria-label="Picker parameters" hidden>
                            <div class="filters-grid" style="grid-template-columns:repeat(2, minmax(0, 1fr));">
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
                                    <label for="filter-time">Max time</label>
                                    <select id="filter-time">
                                        <option value="0">Any time</option>
                                        <option value="15">Under 15m</option>
                                        <option value="25">Under 25m</option>
                                        <option value="40">Under 40m</option>
                                        <option value="60">Under 60m</option>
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
                                    <label for="filter-region">Cuisine</label>
                                    <select id="filter-region">
                                        <option value="all">All (<?= count($regions) ?>)</option>
                                        <?php foreach ($regions as $reg): ?>
                                            <option value="<?= e($reg) ?>"><?= e($reg) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field">
                                    <label for="filter-category">Category</label>
                                    <select id="filter-category">
                                        <option value="all">All</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field">
                                    <label for="filter-tag">Tag</label>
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
                                    <label for="filter-allergen">No allergen</label>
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

                                <div class="field">
                                    <label for="filter-sort">Rank by</label>
                                    <select id="filter-sort">
                                        <option value="smart">Smart match</option>
                                        <option value="popular">Popular</option>
                                        <option value="quickest">Quickest</option>
                                        <option value="high_protein">High protein</option>
                                        <option value="lowest_cal">Low calories</option>
                                    </select>
                                </div>

                                <div class="field" id="max-missing-wrap" style="grid-column:1/-1;" <?= $requestedMode !== 'ingredients' ? 'hidden' : '' ?>>
                                    <label for="filter-max-missing">Missing ingredients</label>
                                    <select id="filter-max-missing">
                                        <option value="-1">Any missing count</option>
                                        <option value="0">Ready to cook (0 missing)</option>
                                        <option value="1">Up to 1 missing</option>
                                        <option value="2">Up to 2 missing</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="mpt-send" aria-label="Search recipes" data-picon="arrow"></button>
                    </div>
                </div>
            </form>

            <p class="mpt-hint">
                <kbd>Enter</kbd> to find recipes <span aria-hidden="true">/</span>
                <a href="cuisines.php">Explore all <?= count($regions) ?> cuisines</a>
            </p>
        </div>

        <button type="button" class="mpt-cue" id="hero-scroll-cue" aria-label="Scroll to features and metrics" data-picon="down"></button>
    </section>

    <!-- Template Features & Live Catalog Metrics Section -->
    <section class="mpt-section mpt-features" id="features-section" aria-labelledby="features-heading">
        <div class="mpt-sec-head">
            <h2 id="features-heading" class="pixel-heading" data-pixel-lines="Built for your kitchen" data-pixel-size="sm" data-pixel-reveal="features">
                <span class="sr-only">Built for your kitchen</span>
            </h2>
            <p class="mpt-lede">
                <?= $totalDishes ?> recipes across <?= $totalCuisines ?> cuisines and <?= $totalIngredients ?> canonical ingredients, structured for fast pantry matching and step-by-step cooking.
            </p>
        </div>

        <ul class="mpt-features-grid">
            <li class="mpt-feature mpt-glass mpt-tilt">
                <span class="mpt-feature-metric"><?= $totalDishes ?> Recipes</span>
                <span class="mpt-feature-icon" data-picon="window" aria-hidden="true"></span>
                <h3>Complete Dish Catalog</h3>
                <p>Full recipes across <?= $totalCategories ?> categories with prep and cook timings, calories, macros, and allergen labels.</p>
            </li>
            <li class="mpt-feature mpt-glass mpt-tilt">
                <span class="mpt-feature-metric"><?= $totalCuisines ?> Cuisines</span>
                <span class="mpt-feature-icon" data-picon="spark" aria-hidden="true"></span>
                <h3>Global Regional Coverage</h3>
                <p>Explore regional classics and everyday staples organized cleanly inside the World Cuisines directory.</p>
            </li>
            <li class="mpt-feature mpt-glass mpt-tilt">
                <span class="mpt-feature-metric"><?= $totalIngredients ?> Ingredients</span>
                <span class="mpt-feature-icon" data-picon="bars" aria-hidden="true"></span>
                <h3>Canonical Pantry Matcher</h3>
                <p>Alias-aware ingredient matching ranks full matches first and excludes household staples from missing counts.</p>
            </li>
            <li class="mpt-feature mpt-glass mpt-tilt">
                <span class="mpt-feature-metric"><?= $quickDishesCount ?> Quick Meals</span>
                <span class="mpt-feature-icon" data-picon="bolt" aria-hidden="true"></span>
                <h3>30 Minutes or Less</h3>
                <p>Filter instantly by max cooking time, difficulty, nutrition sort, or missing count for weeknight meals.</p>
            </li>
            <li class="mpt-feature mpt-glass mpt-tilt">
                <span class="mpt-feature-metric"><?= $vegFriendlyCount ?> Veg &amp; Vegan</span>
                <span class="mpt-feature-icon" data-picon="check" aria-hidden="true"></span>
                <h3>Diet-First Filtering</h3>
                <p>Save veg, non-veg, egg, or vegan preferences in your profile to apply them automatically across search.</p>
            </li>
            <li class="mpt-feature mpt-glass mpt-tilt">
                <span class="mpt-feature-metric"><?= $totalStepsCount ?> Steps</span>
                <span class="mpt-feature-icon" data-picon="eye" aria-hidden="true"></span>
                <h3>Timers &amp; Cooking Mode</h3>
                <p>Scale ingredient quantities by serving size, start built-in countdown timers, and step cleanly through dishes.</p>
            </li>
        </ul>
    </section>

    <!-- Compact Cuisines Showcase Below the Fold -->
    <section class="discover-section" id="discover-section" aria-labelledby="discover-heading">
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
