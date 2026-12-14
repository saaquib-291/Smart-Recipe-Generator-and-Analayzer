<?php
/**
 * World Cuisines Directory Page
 * - Displays all culinary regions with dish counts, diet breakdowns, average cook times, and top dishes
 * - Interactive cuisine selection & multi-parameter dish explorer
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = Database::getConnection();
$currentUser = currentUser($pdo);

$selectedRegion = trim((string) ($_GET['region'] ?? ''));
$defaultDiet = $currentUser['diet_preference'] ?? 'all';
$totalDishes = (int) $pdo->query('SELECT COUNT(*) FROM recipes')->fetchColumn();
$categories = $pdo->query('SELECT DISTINCT category FROM recipes ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);
$regions = $pdo->query("SELECT DISTINCT COALESCE(NULLIF(region, ''), cuisine) AS reg FROM recipes ORDER BY reg ASC")->fetchAll(PDO::FETCH_COLUMN);

renderPageHead('World Cuisines', $currentUser, false);
?>
<main
    class="container page-main"
    id="cuisines-app"
    data-initial-region="<?= e($selectedRegion) ?>"
    data-default-diet="<?= e($defaultDiet) ?>"
>
    <section class="hero-head" style="margin:0 auto 2rem; padding-top:1.5rem;">
        <span class="kicker-tag">Culinary Atlas</span>
        <h1 class="pixel-heading" data-pixel-lines="World Cuisines">
            <span class="sr-only">World Cuisines</span>
        </h1>
        <p class="subtitle">
            Explore <?= count($regions) ?> cuisines, <?= (int) $totalDishes ?> recipes, and <?= count($categories) ?> meal categories. Select any cuisine card to inspect its dishes.
        </p>
    </section>

    <!-- Cuisine & Dish Filter Bar -->
    <section class="mpt-composer" aria-label="Cuisine directory filters" style="margin:0 auto 2.25rem; width:min(920px, 100%);">
        <span class="mpt-sheen" aria-hidden="true"></span>
        <div class="filters-grid">
            <div class="field">
                <label for="cuisine-search">Find a cuisine</label>
                <input type="search" id="cuisine-search" placeholder="Filter cuisines (e.g., Indian, Thai, Mexican)...">
            </div>

            <div class="field">
                <label for="cuisine-diet">Diet</label>
                <select id="cuisine-diet">
                    <option value="all" <?= $defaultDiet === 'all' ? 'selected' : '' ?>>All diets</option>
                    <option value="veg" <?= $defaultDiet === 'veg' ? 'selected' : '' ?>>Veg</option>
                    <option value="non-veg" <?= $defaultDiet === 'non-veg' ? 'selected' : '' ?>>Non-Veg</option>
                    <option value="egg" <?= $defaultDiet === 'egg' ? 'selected' : '' ?>>Egg</option>
                    <option value="vegan" <?= $defaultDiet === 'vegan' ? 'selected' : '' ?>>Vegan</option>
                </select>
            </div>

            <div class="field">
                <label for="cuisine-category">Category</label>
                <select id="cuisine-category">
                    <option value="all">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="cuisine-sort">Sort dishes by</label>
                <select id="cuisine-sort">
                    <option value="popular">Most popular</option>
                    <option value="quickest">Quickest first</option>
                    <option value="high_protein">Highest protein</option>
                    <option value="lowest_cal">Lowest calories</option>
                </select>
            </div>
        </div>
    </section>

    <!-- Selected Cuisine Dishes (shows when a cuisine is clicked or ?region=... is set) -->
    <section id="selected-cuisine-section" style="margin-bottom:2.5rem;" <?= $selectedRegion === '' ? 'hidden' : '' ?> aria-live="polite">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
            <div>
                <h2 id="selected-cuisine-heading">Cuisine Dishes</h2>
                <p class="muted-text" id="selected-cuisine-meta"></p>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" id="clear-selected-cuisine">Show all cuisines only</button>
        </div>
        <div id="selected-cuisine-grid" class="recipe-grid"></div>
    </section>

    <!-- All Cuisines Grid -->
    <section aria-labelledby="all-cuisines-heading">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
            <h2 id="all-cuisines-heading">All Cuisines</h2>
            <span class="muted-text" id="cuisines-summary">Loading cuisines...</span>
        </div>
        <div id="cuisines-grid" class="cuisine-grid" aria-live="polite">
            <div class="state-box" style="grid-column:1/-1;"><span class="loading-pulse"></span>Loading cuisines...</div>
        </div>
    </section>
</main>
<?php
renderPageFoot(['assets/js/cuisines.js']);
