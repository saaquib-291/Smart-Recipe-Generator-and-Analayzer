/**
 * Smart Recipe Generator & Analyzer — Frontend Controller
 */

const state = {
    recipes: [],
    allRecipes: [],
    ingredients: [],
    pantry: [],
    generatorMatches: [],
    analyzerMode: "catalog",
    filters: {
        q: "",
        cuisine: "all",
        diet: "all",
        difficulty: "all",
    },
    generatorFilters: {
        max_time: "0",
        diet: "all",
        difficulty: "all",
        only_ready: false,
    },
};

const els = {
    statusPill: document.getElementById("db-status-pill"),
    statusText: document.getElementById("db-status-text"),
    footerDriver: document.getElementById("footer-driver"),
    statRecipes: document.getElementById("stat-recipes"),
    statIngredients: document.getElementById("stat-ingredients"),
    searchInput: document.getElementById("search-input"),
    filterCuisine: document.getElementById("filter-cuisine"),
    filterDiet: document.getElementById("filter-diet"),
    filterDifficulty: document.getElementById("filter-difficulty"),
    resetBtn: document.getElementById("reset-filters-btn"),
    resultsSummary: document.getElementById("results-summary"),
    recipeGrid: document.getElementById("recipe-grid"),
    ingredientChips: document.getElementById("ingredient-chips"),
    ingredientCountBadge: document.getElementById("ingredient-count-badge"),

    // Generator elements
    pantryForm: document.getElementById("pantry-form"),
    pantryInput: document.getElementById("pantry-input"),
    pantrySuggestions: document.getElementById("pantry-suggestions"),
    pantryClearBtn: document.getElementById("pantry-clear-btn"),
    pantryTags: document.getElementById("pantry-tags"),
    pantryCount: document.getElementById("pantry-count"),
    quickPantryList: document.getElementById("quick-pantry-list"),
    genMaxTime: document.getElementById("gen-max-time"),
    genDiet: document.getElementById("gen-diet"),
    genDifficulty: document.getElementById("gen-difficulty"),
    genOnlyReady: document.getElementById("gen-only-ready"),
    generatorSummary: document.getElementById("generator-summary"),
    generatorGrid: document.getElementById("generator-grid"),

    // Analyzer elements
    modeButtons: document.querySelectorAll("[data-analyzer-mode]"),
    analyzerCatalogForm: document.getElementById("analyzer-catalog-form"),
    analyzerCustomForm: document.getElementById("analyzer-custom-form"),
    analyzerRecipeSelect: document.getElementById("analyzer-recipe-select"),
    analyzerServings: document.getElementById("analyzer-servings"),
    customRecipeTitle: document.getElementById("custom-recipe-title"),
    customRecipeServings: document.getElementById("custom-recipe-servings"),
    customIngredientsText: document.getElementById("custom-ingredients-text"),
    loadSampleCustomBtn: document.getElementById("load-sample-custom"),
    analyzerOutput: document.getElementById("analyzer-output"),

    // Modal & navigation
    modal: document.getElementById("recipe-modal"),
    modalBody: document.getElementById("modal-body"),
    modalClose: document.getElementById("modal-close"),
    modalBackdrop: document.getElementById("modal-backdrop"),
    navLinks: document.querySelectorAll(".nav-link"),
    viewSections: document.querySelectorAll(".view-section"),
};

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

async function fetchJson(url, options = undefined) {
    const response = await fetch(url, options);
    const data = await response.json();
    if (!response.ok) {
        throw new Error(data.message || `HTTP ${response.status}`);
    }
    return data;
}

async function loadHealth() {
    try {
        const data = await fetchJson("api/health.php");
        els.statusPill.classList.add("online");
        els.statusPill.classList.remove("offline");
        els.statusText.textContent = `Connected (${data.db_driver.toUpperCase()})`;
        els.footerDriver.textContent = `PHP ${data.php_version} · ${data.db_driver.toUpperCase()}`;
        els.statRecipes.textContent = data.counts.recipes;
        els.statIngredients.textContent = data.counts.ingredients;
    } catch (err) {
        els.statusPill.classList.add("offline");
        els.statusPill.classList.remove("online");
        els.statusText.textContent = "Disconnected";
    }
}

async function loadIngredients() {
    try {
        const data = await fetchJson("api/ingredients.php");
        state.ingredients = data.ingredients || [];
        els.ingredientCountBadge.textContent = `${state.ingredients.length} items`;

        els.ingredientChips.innerHTML = state.ingredients
            .map(
                (item) => `
                <button type="button" class="ingredient-chip" data-ingredient="${escapeHtml(item.name)}" title="${escapeHtml(item.category)}">
                    ${escapeHtml(item.name)}
                </button>`
            )
            .join("");

        renderQuickPantryPicker();
    } catch (err) {
        els.ingredientChips.innerHTML = `<p class="muted-text">Could not load ingredients.</p>`;
    }
}

async function loadRecipes(initialLoad = false) {
    const params = new URLSearchParams();
    if (state.filters.q) params.set("q", state.filters.q);
    if (state.filters.cuisine !== "all") params.set("cuisine", state.filters.cuisine);
    if (state.filters.diet !== "all") params.set("diet", state.filters.diet);
    if (state.filters.difficulty !== "all") params.set("difficulty", state.filters.difficulty);

    try {
        const data = await fetchJson(`api/recipes.php?${params.toString()}`);
        state.recipes = data.recipes || [];

        if (initialLoad) {
            state.allRecipes = state.recipes;
            populateAnalyzerSelect(state.allRecipes);

            if (Array.isArray(data.cuisines)) {
                const options = ['<option value="all">All Cuisines</option>'].concat(
                    data.cuisines.map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`)
                );
                els.filterCuisine.innerHTML = options.join("");
            }
        }

        renderRecipes();
    } catch (err) {
        els.resultsSummary.textContent = "Failed to load recipes.";
        els.recipeGrid.innerHTML = `<div class="empty-state">Unable to fetch recipes from the server.</div>`;
    }
}

function renderRecipes() {
    const count = state.recipes.length;
    els.resultsSummary.textContent = `${count} recipe${count === 1 ? "" : "s"} found`;

    if (count === 0) {
        els.recipeGrid.innerHTML = `
            <div class="empty-state">
                <p>No matching recipes found. Try clearing your filters or searching another ingredient.</p>
            </div>`;
        return;
    }

    els.recipeGrid.innerHTML = state.recipes
        .map((recipe) => {
            const tagsHtml = (recipe.dietary_tags || [])
                .slice(0, 3)
                .map((tag) => `<span class="tag">${escapeHtml(tag)}</span>`)
                .join("");

            return `
            <article class="recipe-card" data-recipe-id="${recipe.id}" tabindex="0" role="button" aria-label="View ${escapeHtml(recipe.title)}">
                <div class="card-header">
                    <span class="card-cuisine">${escapeHtml(recipe.cuisine)}</span>
                    <span>${escapeHtml(recipe.category)}</span>
                </div>
                <h3>${escapeHtml(recipe.title)}</h3>
                <p class="recipe-desc">${escapeHtml(recipe.description)}</p>
                <div class="card-tags">${tagsHtml}</div>
                <div class="card-footer">
                    <span>${recipe.total_time_min} min</span>
                    <span>${recipe.servings} serving${recipe.servings > 1 ? "s" : ""}</span>
                    <span>${escapeHtml(recipe.difficulty)}</span>
                    <span>${recipe.ingredients.length} items</span>
                </div>
            </article>`;
        })
        .join("");
}

/* -----------------------------
 * Phase 2: Recipe Generator
 * ----------------------------- */

function hasPantryItem(name) {
    const target = name.trim().toLowerCase();
    return state.pantry.some((item) => item.toLowerCase() === target);
}

function addPantryItems(rawText) {
    const parts = String(rawText)
        .split(",")
        .map((s) => s.trim())
        .filter(Boolean);

    let changed = false;
    for (const part of parts) {
        if (!hasPantryItem(part)) {
            const known = state.ingredients.find((ing) => ing.name.toLowerCase() === part.toLowerCase());
            state.pantry.push(known ? known.name : part);
            changed = true;
        }
    }
    if (changed) {
        renderPantry();
        runGenerator();
    }
}

function togglePantryItem(name) {
    const target = name.trim().toLowerCase();
    const idx = state.pantry.findIndex((item) => item.toLowerCase() === target);
    if (idx >= 0) {
        state.pantry.splice(idx, 1);
    } else {
        state.pantry.push(name);
    }
    renderPantry();
    runGenerator();
}

function renderPantry() {
    els.pantryCount.textContent = state.pantry.length;

    if (state.pantry.length === 0) {
        els.pantryTags.innerHTML = `<span class="muted-text">No ingredients added yet.</span>`;
    } else {
        els.pantryTags.innerHTML = state.pantry
            .map(
                (item) => `
                <span class="pantry-tag">
                    ${escapeHtml(item)}
                    <button type="button" data-remove-pantry="${escapeHtml(item)}" aria-label="Remove ${escapeHtml(item)}">&times;</button>
                </span>`
            )
            .join("");
    }

    renderQuickPantryPicker();
}

function renderQuickPantryPicker() {
    if (!els.quickPantryList) return;
    els.quickPantryList.innerHTML = state.ingredients
        .map((item) => {
            const active = hasPantryItem(item.name) ? " selected" : "";
            return `
            <button type="button" class="ingredient-chip${active}" data-quick-pantry="${escapeHtml(item.name)}">
                ${escapeHtml(item.name)}
            </button>`;
        })
        .join("");
}

function renderAutocomplete(query) {
    const clean = query.trim().toLowerCase();
    if (!clean) {
        els.pantrySuggestions.hidden = true;
        els.pantrySuggestions.innerHTML = "";
        return;
    }

    const matches = state.ingredients
        .filter((item) => item.name.toLowerCase().includes(clean) && !hasPantryItem(item.name))
        .slice(0, 7);

    if (matches.length === 0) {
        els.pantrySuggestions.hidden = true;
        els.pantrySuggestions.innerHTML = "";
        return;
    }

    els.pantrySuggestions.innerHTML = matches
        .map(
            (item) => `
            <button type="button" class="suggestion-item" data-suggest-name="${escapeHtml(item.name)}" role="option">
                <span>${escapeHtml(item.name)}</span>
                <span class="suggestion-cat">${escapeHtml(item.category)}</span>
            </button>`
        )
        .join("");
    els.pantrySuggestions.hidden = false;
}

async function runGenerator() {
    if (state.pantry.length === 0) {
        state.generatorMatches = [];
        els.generatorSummary.textContent = "Add at least one ingredient above to generate matching recipes.";
        els.generatorGrid.innerHTML = "";
        return;
    }

    els.generatorSummary.textContent = "Finding matching recipes...";

    try {
        const data = await fetchJson("api/generate.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                ingredients: state.pantry,
                max_time: Number(state.generatorFilters.max_time),
                diet: state.generatorFilters.diet,
                difficulty: state.generatorFilters.difficulty,
                only_ready: state.generatorFilters.only_ready,
            }),
        });

        state.generatorMatches = data.matches || [];
        renderGeneratorResults(data.summary || { ready: 0, almost_ready: 0, partial: 0 });
    } catch (err) {
        els.generatorSummary.textContent = "Unable to run generator request.";
        els.generatorGrid.innerHTML = `<div class="empty-state">Server error while matching recipes.</div>`;
    }
}

function renderGeneratorResults(summary) {
    const count = state.generatorMatches.length;
    if (count === 0) {
        els.generatorSummary.textContent = "No matching recipes found for your current pantry and filters.";
        els.generatorGrid.innerHTML = `
            <div class="empty-state">
                <p>No recipes matched your selected ingredients and filters. Try adding staples like Onion, Tomato, or Olive Oil, or unchecking "Ready to cook only".</p>
            </div>`;
        return;
    }

    const parts = [`${count} matching recipe${count === 1 ? "" : "s"}`];
    if (summary.ready > 0) parts.push(`${summary.ready} ready to cook`);
    if (summary.almost_ready > 0) parts.push(`${summary.almost_ready} missing 1 item`);
    els.generatorSummary.textContent = parts.join(" · ");

    els.generatorGrid.innerHTML = state.generatorMatches
        .map((recipe) => {
            const m = recipe.match;
            const haveText = m.matched_ingredients.length ? escapeHtml(m.matched_ingredients.join(", ")) : "None";

            const subHtml = m.substitute_matches.length
                ? `<div class="match-sub"><span class="match-row-label">Substitute:</span> ${m.substitute_matches
                      .map((s) => `${escapeHtml(s.use_instead)} for ${escapeHtml(s.missing)}`)
                      .join(", ")}</div>`
                : "";

            const missingHtml = m.missing_required.length
                ? `<div class="match-missing"><span class="match-row-label">Missing:</span> ${m.missing_required
                      .map((miss) => {
                          const swap = miss.substitutes && miss.substitutes.length
                              ? ` (sub: ${escapeHtml(miss.substitutes[0])})`
                              : "";
                          return `${escapeHtml(miss.name)}${swap}`;
                      })
                      .join(", ")}</div>`
                : "";

            return `
            <article class="recipe-card" data-gen-recipe-id="${recipe.id}" tabindex="0" role="button" aria-label="View ${escapeHtml(recipe.title)}">
                <div class="card-header">
                    <span class="card-cuisine">${escapeHtml(recipe.cuisine)}</span>
                    <span class="match-badge ${escapeHtml(m.status_code)}">${m.percent}% · ${escapeHtml(m.status)}</span>
                </div>
                <h3>${escapeHtml(recipe.title)}</h3>
                <div class="progress-track" aria-hidden="true">
                    <div class="progress-fill" style="width: ${m.percent}%"></div>
                </div>
                <div class="match-breakdown">
                    <div><span class="match-row-label">Have:</span> ${haveText}</div>
                    ${subHtml}
                    ${missingHtml}
                </div>
                <div class="card-footer">
                    <span>${recipe.total_time_min} min</span>
                    <span>${recipe.servings} serving${recipe.servings > 1 ? "s" : ""}</span>
                    <span>${escapeHtml(recipe.difficulty)}</span>
                </div>
            </article>`;
        })
        .join("");
}

/* -----------------------------
 * Phase 3: Recipe Analyzer
 * ----------------------------- */

function populateAnalyzerSelect(recipes) {
    if (!els.analyzerRecipeSelect) return;
    if (!recipes.length) {
        els.analyzerRecipeSelect.innerHTML = `<option value="">No recipes available</option>`;
        return;
    }

    els.analyzerRecipeSelect.innerHTML = recipes
        .map((r) => `<option value="${r.id}">${escapeHtml(r.title)} (${escapeHtml(r.cuisine)})</option>`)
        .join("");

    // Default to first recipe's serving count and preload first analysis
    const first = recipes[0];
    els.analyzerServings.value = first.servings;
    analyzeCatalogRecipe(first.id, first.servings);
}

function switchAnalyzerMode(mode) {
    state.analyzerMode = mode;
    els.modeButtons.forEach((btn) => {
        btn.classList.toggle("active", btn.dataset.analyzerMode === mode);
    });
    els.analyzerCatalogForm.hidden = mode !== "catalog";
    els.analyzerCustomForm.hidden = mode !== "custom";
}

async function analyzeCatalogRecipe(recipeId, servings) {
    if (!recipeId) return;
    els.analyzerOutput.innerHTML = `<div class="empty-state">Running analysis...</div>`;

    try {
        const data = await fetchJson(`api/analyze.php?recipe_id=${encodeURIComponent(recipeId)}&servings=${encodeURIComponent(servings)}`);
        renderAnalysisReport(data.analysis);
    } catch (err) {
        els.analyzerOutput.innerHTML = `<div class="empty-state">${escapeHtml(err.message)}</div>`;
    }
}

async function analyzeCustomRecipe() {
    const ingredientsText = els.customIngredientsText.value.trim();
    if (!ingredientsText) {
        els.analyzerOutput.innerHTML = `<div class="empty-state">Enter at least one ingredient line to analyze.</div>`;
        return;
    }

    els.analyzerOutput.innerHTML = `<div class="empty-state">Parsing ingredients and computing nutrition...</div>`;

    try {
        const data = await fetchJson("api/analyze.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                title: els.customRecipeTitle.value.trim() || "Custom Recipe",
                servings: Number(els.customRecipeServings.value) || 2,
                ingredients_text: ingredientsText,
            }),
        });
        renderAnalysisReport(data.analysis);
    } catch (err) {
        els.analyzerOutput.innerHTML = `<div class="empty-state">${escapeHtml(err.message)}</div>`;
    }
}

function renderAnalysisReport(a) {
    if (!a) return;

    const tagsHtml = (a.dietary_labels || [])
        .map((label) => `<span class="tag">${escapeHtml(label)}</span>`)
        .join("");

    const allergensHtml = a.allergens.length
        ? a.allergens
              .map(
                  (al) =>
                      `<span class="allergen-pill">${escapeHtml(al.name)} (${escapeHtml(al.sources.join(", "))})</span>`
              )
              .join("")
        : `<p class="muted-text">No common tracked allergens detected.</p>`;

    const swapsHtml = a.swap_suggestions.length
        ? `<ul class="report-list">${a.swap_suggestions
              .map(
                  (s) =>
                      `<li><strong>${escapeHtml(s.ingredient)}</strong> &rarr; ${escapeHtml(s.substitute)} (${escapeHtml(s.reason)})</li>`
              )
              .join("")}</ul>`
        : `<p class="muted-text">No allergen-driven substitutions needed.</p>`;

    const insightsHtml = (a.insights || [])
        .map((line) => `<li>${escapeHtml(line)}</li>`)
        .join("");

    const rowsHtml = (a.ingredients || [])
        .map((ing) => {
            const flag = ing.matched_in_db
                ? ""
                : `<span class="unmatched-note">(untracked)</span>`;
            const weightText = ing.matched_in_db ? `${ing.grams} g` : "—";
            return `
            <tr>
                <td>${escapeHtml(ing.name)}${flag}</td>
                <td>${ing.quantity} ${escapeHtml(ing.unit)}</td>
                <td>${weightText}</td>
                <td>${ing.matched_in_db ? `${ing.calories} kcal` : "—"}</td>
                <td>${ing.matched_in_db ? `${ing.protein_g} g` : "—"}</td>
                <td>${ing.matched_in_db ? `${ing.carbs_g} g` : "—"}</td>
                <td>${ing.matched_in_db ? `${ing.fat_g} g` : "—"}</td>
            </tr>`;
        })
        .join("");

    const scaleNote = a.scale_factor !== 1
        ? ` · scaled ${a.scale_factor}x from ${a.base_servings} serving(s)`
        : "";

    els.analyzerOutput.innerHTML = `
        <div class="report-wrap">
            <div class="report-card">
                <div class="report-head">
                    <div>
                        <h2>${escapeHtml(a.title)}</h2>
                        <div class="report-sub">
                            Calculated for ${a.servings} serving(s)${scaleNote} · ~${a.totals.weight_g} g total weight
                        </div>
                    </div>
                    <div class="card-tags">${tagsHtml}</div>
                </div>

                <div class="nutrition-grid">
                    <div class="metric-box">
                        <div class="metric-label">Calories / Serving</div>
                        <div class="metric-value">${a.per_serving.calories} kcal</div>
                        <div class="metric-sub">${a.totals.calories} kcal total</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-label">Protein / Serving</div>
                        <div class="metric-value">${a.per_serving.protein_g} g</div>
                        <div class="metric-sub">${a.totals.protein_g} g total</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-label">Carbs / Serving</div>
                        <div class="metric-value">${a.per_serving.carbs_g} g</div>
                        <div class="metric-sub">${a.totals.carbs_g} g total</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-label">Fat / Serving</div>
                        <div class="metric-value">${a.per_serving.fat_g} g</div>
                        <div class="metric-sub">${a.totals.fat_g} g total</div>
                    </div>
                </div>

                <div class="macro-bar" aria-label="Macronutrient calorie distribution">
                    <div class="macro-seg-protein" style="width: ${a.macro_split_pct.protein}%"></div>
                    <div class="macro-seg-carbs" style="width: ${a.macro_split_pct.carbs}%"></div>
                    <div class="macro-seg-fat" style="width: ${a.macro_split_pct.fat}%"></div>
                </div>
                <div class="macro-legend">
                    <span><span class="legend-dot macro-seg-protein"></span>Protein ${a.macro_split_pct.protein}%</span>
                    <span><span class="legend-dot macro-seg-carbs"></span>Carbs ${a.macro_split_pct.carbs}%</span>
                    <span><span class="legend-dot macro-seg-fat"></span>Fat ${a.macro_split_pct.fat}%</span>
                </div>
            </div>

            <div class="report-two-col">
                <div class="report-card">
                    <h3>Allergens &amp; Dietary Swaps</h3>
                    <div style="margin-bottom: 0.75rem;">${allergensHtml}</div>
                    ${swapsHtml}
                </div>
                <div class="report-card">
                    <h3>Summary Insights</h3>
                    <ul class="report-list">${insightsHtml}</ul>
                </div>
            </div>

            <div class="report-card">
                <h3>Scaled Ingredient Breakdown (${a.servings} serving${a.servings > 1 ? "s" : ""})</h3>
                <div class="table-wrap">
                    <table class="breakdown-table">
                        <thead>
                            <tr>
                                <th>Ingredient</th>
                                <th>Amount</th>
                                <th>Est. Weight</th>
                                <th>Calories</th>
                                <th>Protein</th>
                                <th>Carbs</th>
                                <th>Fat</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

function openInAnalyzer(recipeId, servings) {
    closeRecipeModal();
    switchView("analyzer");
    switchAnalyzerMode("catalog");
    els.analyzerRecipeSelect.value = String(recipeId);
    els.analyzerServings.value = String(servings || 2);
    analyzeCatalogRecipe(recipeId, servings || 2);
}

/* -----------------------------
 * Recipe Detail Modal
 * ----------------------------- */

function openRecipeModal(recipe) {
    if (!recipe) return;

    const match = recipe.match || null;
    const matchedSet = new Set((match?.matched_ingredients || []).map((n) => n.toLowerCase()));
    const subMap = new Map((match?.substitute_matches || []).map((s) => [s.missing.toLowerCase(), s.use_instead]));
    const missMap = new Map((match?.missing_required || []).map((m) => [m.name.toLowerCase(), m.substitutes || []]));

    const ingredientsHtml = recipe.ingredients
        .map((ing) => {
            const opt = ing.is_optional ? " (optional)" : "";
            let statusBadge = "";
            if (match) {
                const key = ing.name.toLowerCase();
                if (matchedSet.has(key)) {
                    statusBadge = `<span class="modal-ing-status have">In pantry</span>`;
                } else if (subMap.has(key)) {
                    statusBadge = `<span class="modal-ing-status sub">Use ${escapeHtml(subMap.get(key))}</span>`;
                } else if (missMap.has(key)) {
                    const subs = missMap.get(key);
                    const hint = subs.length ? ` · sub: ${escapeHtml(subs[0])}` : "";
                    statusBadge = `<span class="modal-ing-status miss">Missing${hint}</span>`;
                }
            }
            return `<li><span>${escapeHtml(ing.name)}${opt}${statusBadge}</span><span>${ing.quantity} ${escapeHtml(ing.unit)}</span></li>`;
        })
        .join("");

    const stepsHtml = recipe.instructions
        .map((step) => `<li>${escapeHtml(step)}</li>`)
        .join("");

    els.modalBody.innerHTML = `
        <div class="modal-top">
            <div class="modal-kicker">${escapeHtml(recipe.cuisine)} &middot; ${escapeHtml(recipe.category)}</div>
            <h2 id="modal-title">${escapeHtml(recipe.title)}</h2>
            <div class="modal-specs">
                Prep ${recipe.prep_time_min} min &middot; Cook ${recipe.cook_time_min} min &middot; ${recipe.servings} serving(s) &middot; ${escapeHtml(recipe.difficulty)}
            </div>
        </div>
        <p class="recipe-desc">${escapeHtml(recipe.description)}</p>

        <div class="modal-section">
            <h3>Ingredients (${recipe.ingredients.length})</h3>
            <ul class="modal-ingredients">${ingredientsHtml}</ul>
        </div>

        <div class="modal-section">
            <h3>Preparation Steps</h3>
            <ol class="modal-steps">${stepsHtml}</ol>
        </div>

        <div class="modal-actions">
            <button type="button" class="btn btn-primary" id="modal-analyze-btn">Analyze Nutrition &amp; Scale</button>
        </div>
    `;

    const analyzeBtn = document.getElementById("modal-analyze-btn");
    if (analyzeBtn) {
        analyzeBtn.addEventListener("click", () => openInAnalyzer(recipe.id, recipe.servings));
    }

    els.modal.hidden = false;
}

function closeRecipeModal() {
    els.modal.hidden = true;
}

function switchView(viewName) {
    els.navLinks.forEach((link) => {
        link.classList.toggle("active", link.dataset.view === viewName);
    });
    els.viewSections.forEach((section) => {
        const isTarget = section.id === `view-${viewName}`;
        section.hidden = !isTarget;
        section.classList.toggle("active", isTarget);
    });
}

function bindEvents() {
    let searchTimer = null;
    els.searchInput.addEventListener("input", (e) => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            state.filters.q = e.target.value.trim();
            loadRecipes(false);
        }, 180);
    });

    els.filterCuisine.addEventListener("change", (e) => {
        state.filters.cuisine = e.target.value;
        loadRecipes(false);
    });

    els.filterDiet.addEventListener("change", (e) => {
        state.filters.diet = e.target.value;
        loadRecipes(false);
    });

    els.filterDifficulty.addEventListener("change", (e) => {
        state.filters.difficulty = e.target.value;
        loadRecipes(false);
    });

    els.resetBtn.addEventListener("click", () => {
        state.filters = { q: "", cuisine: "all", diet: "all", difficulty: "all" };
        els.searchInput.value = "";
        els.filterCuisine.value = "all";
        els.filterDiet.value = "all";
        els.filterDifficulty.value = "all";
        loadRecipes(false);
    });

    els.ingredientChips.addEventListener("click", (e) => {
        const chip = e.target.closest(".ingredient-chip");
        if (!chip) return;
        const name = chip.dataset.ingredient || "";
        els.searchInput.value = name;
        state.filters.q = name;
        loadRecipes(false);
        els.searchInput.scrollIntoView({ behavior: "smooth", block: "center" });
    });

    els.recipeGrid.addEventListener("click", (e) => {
        const card = e.target.closest(".recipe-card");
        if (!card) return;
        const recipe = state.recipes.find((r) => r.id === Number(card.dataset.recipeId));
        openRecipeModal(recipe);
    });

    els.recipeGrid.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
            const card = e.target.closest(".recipe-card");
            if (card) {
                e.preventDefault();
                const recipe = state.recipes.find((r) => r.id === Number(card.dataset.recipeId));
                openRecipeModal(recipe);
            }
        }
    });

    // Generator events
    els.pantryForm.addEventListener("submit", (e) => {
        e.preventDefault();
        const val = els.pantryInput.value.trim();
        if (!val) return;
        addPantryItems(val);
        els.pantryInput.value = "";
        els.pantrySuggestions.hidden = true;
    });

    els.pantryInput.addEventListener("input", (e) => {
        renderAutocomplete(e.target.value);
    });

    els.pantrySuggestions.addEventListener("click", (e) => {
        const item = e.target.closest("[data-suggest-name]");
        if (!item) return;
        addPantryItems(item.dataset.suggestName);
        els.pantryInput.value = "";
        els.pantrySuggestions.hidden = true;
        els.pantryInput.focus();
    });

    document.addEventListener("click", (e) => {
        if (!e.target.closest(".autocomplete-wrap")) {
            els.pantrySuggestions.hidden = true;
        }
    });

    els.pantryTags.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-remove-pantry]");
        if (!btn) return;
        togglePantryItem(btn.dataset.removePantry);
    });

    els.quickPantryList.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-quick-pantry]");
        if (!btn) return;
        togglePantryItem(btn.dataset.quickPantry);
    });

    document.querySelectorAll(".preset-btn").forEach((btn) => {
        btn.addEventListener("click", () => {
            state.pantry = [];
            addPantryItems(btn.dataset.items || "");
        });
    });

    els.pantryClearBtn.addEventListener("click", () => {
        state.pantry = [];
        els.pantryInput.value = "";
        renderPantry();
        runGenerator();
    });

    els.genMaxTime.addEventListener("change", (e) => {
        state.generatorFilters.max_time = e.target.value;
        runGenerator();
    });

    els.genDiet.addEventListener("change", (e) => {
        state.generatorFilters.diet = e.target.value;
        runGenerator();
    });

    els.genDifficulty.addEventListener("change", (e) => {
        state.generatorFilters.difficulty = e.target.value;
        runGenerator();
    });

    els.genOnlyReady.addEventListener("change", (e) => {
        state.generatorFilters.only_ready = e.target.checked;
        runGenerator();
    });

    els.generatorGrid.addEventListener("click", (e) => {
        const card = e.target.closest("[data-gen-recipe-id]");
        if (!card) return;
        const recipe = state.generatorMatches.find((r) => r.id === Number(card.dataset.genRecipeId));
        openRecipeModal(recipe);
    });

    els.generatorGrid.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
            const card = e.target.closest("[data-gen-recipe-id]");
            if (card) {
                e.preventDefault();
                const recipe = state.generatorMatches.find((r) => r.id === Number(card.dataset.genRecipeId));
                openRecipeModal(recipe);
            }
        }
    });

    // Analyzer events
    els.modeButtons.forEach((btn) => {
        btn.addEventListener("click", () => switchAnalyzerMode(btn.dataset.analyzerMode));
    });

    els.analyzerRecipeSelect.addEventListener("change", () => {
        const id = Number(els.analyzerRecipeSelect.value);
        const found = state.allRecipes.find((r) => r.id === id);
        if (found) {
            els.analyzerServings.value = found.servings;
            analyzeCatalogRecipe(id, found.servings);
        }
    });

    els.analyzerCatalogForm.addEventListener("submit", (e) => {
        e.preventDefault();
        analyzeCatalogRecipe(
            Number(els.analyzerRecipeSelect.value),
            Number(els.analyzerServings.value) || 2
        );
    });

    els.analyzerServings.addEventListener("change", () => {
        const id = Number(els.analyzerRecipeSelect.value);
        if (id) {
            analyzeCatalogRecipe(id, Number(els.analyzerServings.value) || 2);
        }
    });

    els.analyzerCustomForm.addEventListener("submit", (e) => {
        e.preventDefault();
        analyzeCustomRecipe();
    });

    els.loadSampleCustomBtn.addEventListener("click", () => {
        els.customRecipeTitle.value = "High-Protein Paneer Scramble";
        els.customRecipeServings.value = "2";
        els.customIngredientsText.value = [
            "200 g Paneer",
            "2 medium Tomato",
            "1 medium Onion",
            "1 tbsp Olive Oil",
            "3 cloves Garlic",
            "50 g Spinach",
        ].join("\n");
        analyzeCustomRecipe();
    });

    // Modal & Navigation
    els.modalClose.addEventListener("click", closeRecipeModal);
    els.modalBackdrop.addEventListener("click", closeRecipeModal);
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && !els.modal.hidden) {
            closeRecipeModal();
        }
    });

    els.navLinks.forEach((link) => {
        link.addEventListener("click", () => switchView(link.dataset.view));
    });
}

async function init() {
    bindEvents();
    renderPantry();
    await Promise.all([loadHealth(), loadIngredients(), loadRecipes(true)]);
}

init();
