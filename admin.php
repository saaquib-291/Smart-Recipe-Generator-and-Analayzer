<?php
/**
 * Protected Admin Page: Manage Recipes, Ingredients, and Steps
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = Database::getConnection();
$currentUser = requireAdmin($pdo, false);

renderPageHead('Admin Panel', $currentUser, false);
?>
<main class="container page-main" id="admin-app">
    <section class="mpt-sec-head" style="padding-top:1rem;">
        <span class="kicker-tag" data-picon="bolt">Protected Workspace</span>
        <h1 class="pixel-heading" data-pixel-lines="Admin Studio">
            <span class="sr-only">Admin Management</span>
        </h1>
        <p class="mpt-lede">Add, edit, and delete recipes, ingredients, and cooking steps.</p>

        <div class="admin-tabs" role="tablist" aria-label="Admin sections" style="justify-content:center; margin-bottom:0;">
            <button type="button" class="btn btn-primary admin-tab" role="tab" aria-selected="true" data-tab="recipes" data-picon="window"><span>Recipes</span></button>
            <button type="button" class="btn btn-secondary admin-tab" role="tab" aria-selected="false" data-tab="ingredients" data-picon="bars"><span>Ingredients</span></button>
            <button type="button" class="btn btn-secondary admin-tab" role="tab" aria-selected="false" data-tab="steps" data-picon="check"><span>Recipe Steps</span></button>
        </div>
    </section>

    <div id="admin-feedback" class="muted-text" style="margin-bottom:1rem;" aria-live="polite"></div>

    <!-- Recipes Tab -->
    <section id="tab-panel-recipes" class="grid-two" style="align-items:start;">
        <div class="mpt-glass">
            <span class="mpt-feature-num" aria-hidden="true">01</span>
            <h2 id="recipe-form-title">Add Recipe</h2>
            <form id="admin-recipe-form" class="stack-form">
                <input type="hidden" id="rec-id" value="0">

                <div class="field">
                    <label for="rec-title">Title</label>
                    <input type="text" id="rec-title" required>
                </div>

                <div class="field">
                    <label for="rec-desc">Description</label>
                    <textarea id="rec-desc" rows="2" required></textarea>
                </div>

                <div class="grid-two">
                    <div class="field">
                        <label for="rec-region">Region</label>
                        <input type="text" id="rec-region" placeholder="e.g. Indian, Italian" required>
                    </div>
                    <div class="field">
                        <label for="rec-category">Category</label>
                        <input type="text" id="rec-category" value="Dinner" required>
                    </div>
                </div>

                <div class="grid-three">
                    <div class="field">
                        <label for="rec-diet">Diet Type</label>
                        <select id="rec-diet">
                            <option value="veg">Veg</option>
                            <option value="non-veg">Non-Veg</option>
                            <option value="egg">Egg</option>
                            <option value="vegan">Vegan</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="rec-difficulty">Difficulty</label>
                        <select id="rec-difficulty">
                            <option value="Easy">Easy</option>
                            <option value="Medium">Medium</option>
                            <option value="Hard">Hard</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="rec-servings">Servings</label>
                        <input type="number" id="rec-servings" min="1" value="2" required>
                    </div>
                </div>

                <div class="grid-two">
                    <div class="field">
                        <label for="rec-prep">Prep Time (min)</label>
                        <input type="number" id="rec-prep" min="0" value="10" required>
                    </div>
                    <div class="field">
                        <label for="rec-cook">Cook Time (min)</label>
                        <input type="number" id="rec-cook" min="0" value="15" required>
                    </div>
                </div>

                <div class="field">
                    <label for="rec-image">Image URL</label>
                    <input type="text" id="rec-image" placeholder="https://www.themealdb.com/images/media/meals/...">
                </div>

                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.4rem;">
                        <strong>Ingredients</strong>
                        <button type="button" class="btn btn-secondary btn-sm" id="add-rec-ing-row">Add row</button>
                    </div>
                    <div id="rec-ingredients-rows" class="stack-form" style="margin-top:0.5rem; gap:0.5rem;"></div>
                </div>

                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.4rem;">
                        <strong>Steps</strong>
                        <button type="button" class="btn btn-secondary btn-sm" id="add-rec-step-row">Add step</button>
                    </div>
                    <div id="rec-steps-rows" class="stack-form" style="margin-top:0.5rem; gap:0.5rem;"></div>
                </div>

                <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary" id="save-recipe-btn">Save Recipe</button>
                    <button type="button" class="btn btn-secondary" id="reset-recipe-form">Reset</button>
                </div>
            </form>
        </div>

        <div class="mpt-glass table-wrap">
            <span class="mpt-feature-num" aria-hidden="true">02</span>
            <h2>Existing Recipes</h2>
            <table style="margin-top:0.75rem;">
                <thead>
                    <tr>
                        <th>Recipe</th>
                        <th>Meta</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="admin-recipes-tbody"></tbody>
            </table>
        </div>
    </section>

    <!-- Ingredients Tab -->
    <section id="tab-panel-ingredients" class="grid-two" style="align-items:start;" hidden>
        <div class="mpt-glass">
            <span class="mpt-feature-num" aria-hidden="true">01</span>
            <h2 id="ing-form-title">Add Ingredient</h2>
            <form id="admin-ing-form" class="stack-form">
                <input type="hidden" id="ing-id" value="0">

                <div class="grid-two">
                    <div class="field">
                        <label for="ing-name">Name</label>
                        <input type="text" id="ing-name" required>
                    </div>
                    <div class="field">
                        <label for="ing-category">Category</label>
                        <input type="text" id="ing-category" placeholder="Vegetable, Protein, Dairy..." required>
                    </div>
                </div>

                <div class="grid-two">
                    <div class="field">
                        <label for="ing-diet">Dietary Flag</label>
                        <select id="ing-diet">
                            <option value="vegan">Vegan</option>
                            <option value="veg">Veg</option>
                            <option value="egg">Egg</option>
                            <option value="non-veg">Non-Veg</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="ing-allergen">Allergen (optional)</label>
                        <input type="text" id="ing-allergen" placeholder="dairy, gluten, eggs...">
                    </div>
                </div>

                <div class="field">
                    <label style="display:inline-flex; align-items:center; gap:0.5rem; cursor:pointer;">
                        <input type="checkbox" id="ing-staple" style="width:auto;">
                        <span>Common pantry staple (excluded from missing count)</span>
                    </label>
                </div>

                <div class="field">
                    <label for="ing-aliases">Aliases (comma-separated)</label>
                    <input type="text" id="ing-aliases" placeholder="e.g. tomatoes, roma tomato">
                </div>

                <div class="field">
                    <label for="ing-subs">Substitutes (comma-separated)</label>
                    <input type="text" id="ing-subs" placeholder="e.g. Tofu, Halloumi">
                </div>

                <div class="grid-two">
                    <div class="field">
                        <label for="ing-kcal">Calories / 100g</label>
                        <input type="number" step="0.1" id="ing-kcal" value="0">
                    </div>
                    <div class="field">
                        <label for="ing-protein">Protein / 100g</label>
                        <input type="number" step="0.1" id="ing-protein" value="0">
                    </div>
                    <div class="field">
                        <label for="ing-carbs">Carbs / 100g</label>
                        <input type="number" step="0.1" id="ing-carbs" value="0">
                    </div>
                    <div class="field">
                        <label for="ing-fat">Fat / 100g</label>
                        <input type="number" step="0.1" id="ing-fat" value="0">
                    </div>
                </div>

                <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">Save Ingredient</button>
                    <button type="button" class="btn btn-secondary" id="reset-ing-form">Reset</button>
                </div>
            </form>
        </div>

        <div class="mpt-glass table-wrap">
            <span class="mpt-feature-num" aria-hidden="true">02</span>
            <h2>Ingredients Catalog</h2>
            <table style="margin-top:0.75rem;">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category / Staple</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="admin-ings-tbody"></tbody>
            </table>
        </div>
    </section>

    <!-- Steps Tab -->
    <section id="tab-panel-steps" class="mpt-glass" hidden>
        <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
            <div>
                <h2>Manage Recipe Steps</h2>
                <p class="muted-text">Select a recipe to add, edit, or delete individual cooking steps and optional timers.</p>
            </div>
            <div class="field" style="min-width:260px;">
                <label for="steps-recipe-select">Recipe</label>
                <select id="steps-recipe-select"></select>
            </div>
        </div>

        <form id="admin-step-form" class="grid-three" style="margin-top:1.25rem; align-items:end;">
            <input type="hidden" id="step-id" value="0">
            <div class="field">
                <label for="step-instruction">Step instruction</label>
                <input type="text" id="step-instruction" required>
            </div>
            <div class="field">
                <label for="step-timer">Timer (seconds, optional)</label>
                <input type="number" id="step-timer" min="0" placeholder="e.g. 300">
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary">Save Step</button>
                <button type="button" class="btn btn-secondary" id="reset-step-form">Reset</button>
            </div>
        </form>

        <div class="table-wrap" style="margin-top:1.25rem;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Instruction</th>
                        <th>Timer</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="admin-steps-tbody"></tbody>
            </table>
        </div>
    </section>
</main>
<?php
renderPageFoot(['assets/js/admin.js']);
