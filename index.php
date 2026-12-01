<?php
require_once __DIR__ . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Recipe Generator &amp; Analyzer</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container header-inner">
            <a href="#catalog" class="brand">Smart Recipe Studio</a>

            <nav class="nav" aria-label="Primary Navigation">
                <button type="button" class="nav-link active" data-view="catalog">Catalog</button>
                <button type="button" class="nav-link" data-view="generator">Generator</button>
                <button type="button" class="nav-link" data-view="analyzer">Analyzer</button>
            </nav>

            <div class="status" id="db-status-pill">
                <span class="status-dot" aria-hidden="true"></span>
                <span id="db-status-text">Checking...</span>
            </div>
        </div>
    </header>

    <main class="container main">
        <!-- Recipe Catalog -->
        <section id="view-catalog" class="view-section active">
            <div class="page-head">
                <div>
                    <h1>Recipe Catalog</h1>
                    <p class="subtitle">Browse recipes, filter by dietary requirements, or search by ingredient.</p>
                </div>
                <div class="summary-stats" aria-label="Catalog summary">
                    <span><strong id="stat-recipes">--</strong> recipes</span>
                    <span class="sep">&middot;</span>
                    <span><strong id="stat-ingredients">--</strong> ingredients</span>
                </div>
            </div>

            <div class="filter-bar">
                <div class="search-wrap">
                    <label for="search-input" class="sr-only">Search recipes or ingredients</label>
                    <input
                        type="search"
                        id="search-input"
                        placeholder="Search recipes or ingredients (e.g., paneer, pasta, egg)..."
                        autocomplete="off"
                    >
                </div>

                <select id="filter-cuisine" aria-label="Filter by cuisine">
                    <option value="all">All Cuisines</option>
                </select>

                <select id="filter-diet" aria-label="Filter by diet">
                    <option value="all">All Diets</option>
                    <option value="vegetarian">Vegetarian</option>
                    <option value="vegan">Vegan</option>
                    <option value="gluten-free">Gluten-Free</option>
                    <option value="dairy-free">Dairy-Free</option>
                    <option value="high-protein">High-Protein</option>
                </select>

                <select id="filter-difficulty" aria-label="Filter by difficulty">
                    <option value="all">All Levels</option>
                    <option value="Easy">Easy</option>
                    <option value="Medium">Medium</option>
                    <option value="Hard">Hard</option>
                </select>

                <button type="button" id="reset-filters-btn" class="btn btn-secondary">Clear</button>
            </div>

            <div class="results-meta">
                <span id="results-summary">Loading recipes...</span>
            </div>

            <div id="recipe-grid" class="recipe-grid" aria-live="polite"></div>

            <section class="ingredients-section">
                <div class="section-head">
                    <h2>Available Ingredients</h2>
                    <span class="muted-text" id="ingredient-count-badge">0 items</span>
                </div>
                <div id="ingredient-chips" class="ingredient-list"></div>
            </section>
        </section>

        <!-- Generator Placeholder (Phase 2) -->
        <section id="view-generator" class="view-section" hidden>
            <div class="page-head">
                <div>
                    <h1>Recipe Generator</h1>
                    <p class="subtitle">Match available pantry ingredients against the recipe database.</p>
                </div>
            </div>
            <div class="panel-box">
                <h2>Phase 2 Module</h2>
                <p>
                    This module will accept a list of ingredients on hand, calculate ingredient match percentages,
                    rank viable dishes, and recommend ingredient substitutions where items are missing.
                </p>
                <button type="button" class="btn btn-primary switch-to-catalog">Return to Catalog</button>
            </div>
        </section>

        <!-- Analyzer Placeholder (Phase 3) -->
        <section id="view-analyzer" class="view-section" hidden>
            <div class="page-head">
                <div>
                    <h1>Recipe Analyzer</h1>
                    <p class="subtitle">Estimate nutritional values, allergens, and scaled ingredient quantities.</p>
                </div>
            </div>
            <div class="panel-box">
                <h2>Phase 3 Module</h2>
                <p>
                    This module will compute calories and macronutrients per serving, detect common allergens
                    (dairy, gluten, eggs, soy, peanuts), and scale ingredient amounts by serving count.
                </p>
                <button type="button" class="btn btn-primary switch-to-catalog">Return to Catalog</button>
            </div>
        </section>
    </main>

    <!-- Recipe Detail Modal -->
    <div id="recipe-modal" class="modal" hidden role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-backdrop" id="modal-backdrop"></div>
        <div class="modal-dialog">
            <button type="button" class="modal-close" id="modal-close" aria-label="Close">&times;</button>
            <div id="modal-body"></div>
        </div>
    </div>

    <footer class="footer">
        <div class="container footer-inner">
            <span>Smart Recipe Generator &amp; Analyzer</span>
            <span id="footer-driver">PHP PDO Backend</span>
        </div>
    </footer>

    <script src="assets/js/app.js"></script>
</body>
</html>
