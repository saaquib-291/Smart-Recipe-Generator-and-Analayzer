<?php
/**
 * World Cuisines Directory Page
 * - Centered pixel-face header + 720px .mpt-composer filter bar
 * - 30-cuisine glass grid with numbered indices & 3D card tilt
 * - Interactive per-cuisine dish explorer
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
    <section class="mpt-sec-head" style="padding-top:1.25rem;">
        <span class="kicker-tag" data-picon="spark">Culinary Atlas</span>
        <h1 class="pixel-heading" data-pixel-lines="World Cuisines">
            <span class="sr-only">World Cuisines</span>
        </h1>
        <p class="mpt-lede">
            Explore <?= count($regions) ?> cuisines, <?= (int) $totalDishes ?> recipes, and <?= count($categories) ?> categories. Pick any cuisine card to inspect its dishes.
        </p>
    </section>

    <!-- 720px Mosaic Composer Filter Bar -->
    <div class="mpt-composer-wrap" style="margin:0 auto 2.5rem;">
        <form class="mpt-composer" id="cuisine-composer-form" autocomplete="off">
            <span class="mpt-sheen" aria-hidden="true"></span>
            <div class="mpt-field">
                <label for="cuisine-search" class="sr-only">Filter cuisines or top dishes</label>
                <input
                    type="search"
                    id="cuisine-search"
                    class="mpt-input"
                    placeholder="Filter cuisines by name, category, or signature dish (e.g., Indian, Pasta, Thai)..."
                >
            </div>

            <div class="mpt-tools">
                <div class="mpt-chips" role="group" aria-label="Quick diet filters">
                    <button type="button" class="mpt-chip" data-quick-diet="all" aria-pressed="<?= $defaultDiet === 'all' ? 'true' : 'false' ?>" data-picon="window">
                        <span>All diets</span>
                    </button>
                    <button type="button" class="mpt-chip" data-quick-diet="veg" aria-pressed="<?= $defaultDiet === 'veg' ? 'true' : 'false' ?>" data-picon="spark">
                        <span>Veg</span>
                    </button>
                    <button type="button" class="mpt-chip" data-quick-diet="vegan" aria-pressed="<?= $defaultDiet === 'vegan' ? 'true' : 'false' ?>" data-picon="check">
                        <span>Vegan</span>
                    </button>
                </div>

                <div class="mpt-right">
                    <button
                        type="button"
                        class="mpt-model"
                        id="cuisine-params-btn"
                        aria-haspopup="dialog"
                        aria-expanded="false"
                        aria-controls="cuisine-params-menu"
                        data-picon="bolt"
                    >
                        <span>Parameters</span>
                        <svg class="mpt-chev" viewBox="0 0 10 6" aria-hidden="true">
                            <path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div class="mpt-menu" id="cuisine-params-menu" role="dialog" aria-label="Cuisine dish filters" hidden>
                        <div class="filters-grid" style="grid-template-columns:1fr;">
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
                    </div>

                    <button type="submit" class="mpt-send" aria-label="Apply filter" data-picon="arrow"></button>
                </div>
            </div>
        </form>
    </div>

    <!-- Selected Cuisine Dishes -->
    <section id="selected-cuisine-section" style="margin-bottom:3rem;" <?= $selectedRegion === '' ? 'hidden' : '' ?> aria-live="polite">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.15rem;">
            <div>
                <h2 id="selected-cuisine-heading">Cuisine Dishes</h2>
                <p class="muted-text" id="selected-cuisine-meta"></p>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" id="clear-selected-cuisine">Show all cuisines only</button>
        </div>
        <div id="selected-cuisine-grid" class="recipe-grid"></div>
    </section>

    <!-- All Cuisines Directory -->
    <section aria-labelledby="all-cuisines-heading">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.15rem;">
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
