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

        <!-- Recipe Generator (Phase 2) -->
        <section id="view-generator" class="view-section" hidden>
            <div class="page-head">
                <div>
                    <h1>Recipe Generator</h1>
                    <p class="subtitle">Add the ingredients you have on hand to find recipes you can make and see substitution options.</p>
                </div>
                <div class="summary-stats" aria-label="Pantry summary">
                    <span><strong id="pantry-count">0</strong> selected</span>
                </div>
            </div>

            <div class="generator-box">
                <form id="pantry-form" class="pantry-input-row" autocomplete="off">
                    <div class="autocomplete-wrap">
                        <label for="pantry-input" class="sr-only">Add an ingredient</label>
                        <input
                            type="text"
                            id="pantry-input"
                            placeholder="Type an ingredient (e.g., Egg, Tomato, Paneer) or comma-separated list..."
                        >
                        <div id="pantry-suggestions" class="suggestions-menu" hidden role="listbox"></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Add</button>
                    <button type="button" id="pantry-clear-btn" class="btn btn-secondary">Clear</button>
                </form>

                <div class="preset-row">
                    <span class="muted-text">Quick fill:</span>
                    <button type="button" class="text-btn preset-btn" data-items="Egg,Onion,Tomato,Butter">Omelette basics</button>
                    <button type="button" class="text-btn preset-btn" data-items="Pasta,Tomato,Garlic,Onion,Olive Oil">Pasta pantry</button>
                    <button type="button" class="text-btn preset-btn" data-items="Rice,Carrot,Bell Pepper,Onion,Garlic,Soy Sauce,Olive Oil">Fried rice</button>
                    <button type="button" class="text-btn preset-btn" data-items="Spinach,Paneer,Onion,Tomato,Garlic,Ginger,Cumin,Turmeric,Olive Oil">Indian skillet</button>
                </div>

                <div id="pantry-tags" class="pantry-tags" aria-live="polite"></div>

                <div class="generator-filters">
                    <select id="gen-max-time" aria-label="Maximum cooking time">
                        <option value="0">Any Time</option>
                        <option value="15">Under 15 min</option>
                        <option value="25">Under 25 min</option>
                        <option value="40">Under 40 min</option>
                    </select>

                    <select id="gen-diet" aria-label="Dietary preference">
                        <option value="all">All Diets</option>
                        <option value="vegetarian">Vegetarian</option>
                        <option value="vegan">Vegan</option>
                        <option value="gluten-free">Gluten-Free</option>
                        <option value="dairy-free">Dairy-Free</option>
                        <option value="high-protein">High-Protein</option>
                    </select>

                    <select id="gen-difficulty" aria-label="Difficulty level">
                        <option value="all">All Levels</option>
                        <option value="Easy">Easy</option>
                        <option value="Medium">Medium</option>
                        <option value="Hard">Hard</option>
                    </select>

                    <label class="checkbox-label">
                        <input type="checkbox" id="gen-only-ready">
                        <span>Ready to cook only</span>
                    </label>
                </div>

                <details class="quick-pick-details">
                    <summary>Pick from tracked ingredients</summary>
                    <div id="quick-pantry-list" class="ingredient-list"></div>
                </details>
            </div>

            <div class="results-meta">
                <span id="generator-summary">Add at least one ingredient above to generate matching recipes.</span>
            </div>

            <div id="generator-grid" class="recipe-grid" aria-live="polite"></div>
        </section>

        <!-- Recipe Analyzer (Phase 3) -->
        <section id="view-analyzer" class="view-section" hidden>
            <div class="page-head">
                <div>
                    <h1>Recipe Analyzer</h1>
                    <p class="subtitle">Compute nutrition per serving, detect allergens, and scale ingredient quantities.</p>
                </div>
                <div class="mode-switch" role="tablist" aria-label="Analyzer mode">
                    <button type="button" class="mode-btn active" data-analyzer-mode="catalog">Catalog Recipe</button>
                    <button type="button" class="mode-btn" data-analyzer-mode="custom">Custom Recipe</button>
                </div>
            </div>

            <div class="analyzer-controls">
                <form id="analyzer-catalog-form" class="analyzer-form-row">
                    <div class="field-grow">
                        <label for="analyzer-recipe-select" class="field-label">Select Recipe</label>
                        <select id="analyzer-recipe-select">
                            <option value="">Loading recipes...</option>
                        </select>
                    </div>
                    <div class="field-compact">
                        <label for="analyzer-servings" class="field-label">Servings</label>
                        <input type="number" id="analyzer-servings" min="1" max="20" value="2">
                    </div>
                    <div class="field-action">
                        <button type="submit" class="btn btn-primary">Analyze</button>
                    </div>
                </form>

                <form id="analyzer-custom-form" class="custom-analyzer-form" hidden>
                    <div class="analyzer-form-row">
                        <div class="field-grow">
                            <label for="custom-recipe-title" class="field-label">Recipe Title</label>
                            <input type="text" id="custom-recipe-title" placeholder="e.g., High-Protein Paneer Scramble">
                        </div>
                        <div class="field-compact">
                            <label for="custom-recipe-servings" class="field-label">Servings</label>
                            <input type="number" id="custom-recipe-servings" min="1" max="20" value="2">
                        </div>
                    </div>

                    <div>
                        <label for="custom-ingredients-text" class="field-label">Ingredients (one per line with quantity &amp; unit)</label>
                        <textarea
                            id="custom-ingredients-text"
                            rows="5"
                            placeholder="200 g Paneer&#10;2 medium Tomato&#10;1 medium Onion&#10;1 tbsp Olive Oil&#10;3 cloves Garlic"
                        ></textarea>
                    </div>

                    <div class="custom-actions">
                        <button type="submit" class="btn btn-primary">Analyze Custom Recipe</button>
                        <button type="button" id="load-sample-custom" class="btn btn-secondary">Load Sample</button>
                    </div>
                </form>
            </div>

            <div id="analyzer-output" aria-live="polite">
                <div class="empty-state">Select a recipe or enter custom ingredients above to view the analysis report.</div>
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
