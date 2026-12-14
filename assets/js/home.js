/**
 * Home Page Controller:
 * - Dual mode: Dish Search (with live suggestions) vs. Suggest from Saved Ingredients
 * - Redirects logged-in users with 0 saved ingredients to profile.php?reason=no_ingredients
 * - Shared filters: diet, cooking time, difficulty, region
 * - Below-the-fold: Total dishes count & Popular dishes by region
 */

(function () {
    const { escapeHtml, fetchJson } = window.SRG;

    const appEl = document.getElementById("home-app");
    if (!appEl) return;

    const isAuthenticated = appEl.getAttribute("data-authenticated") === "1";
    const savedIngredients = JSON.parse(appEl.getAttribute("data-saved-ingredients") || "[]");
    let currentMode = appEl.getAttribute("data-initial-mode") || "search";

    const tabSearch = document.getElementById("tab-search");
    const tabIngredients = document.getElementById("tab-ingredients");
    const panelSearch = document.getElementById("panel-search");
    const panelIngredients = document.getElementById("panel-ingredients");

    const dishSearchInput = document.getElementById("dish-search-input");
    const dishSuggestionsEl = document.getElementById("dish-suggestions");
    const pantryChipsEl = document.getElementById("pantry-chips");
    const selectedIngCountEl = document.getElementById("selected-ing-count");
    const selectAllBtn = document.getElementById("chips-select-all");
    const clearChipsBtn = document.getElementById("chips-clear");

    const filterDiet = document.getElementById("filter-diet");
    const filterTime = document.getElementById("filter-time");
    const filterDifficulty = document.getElementById("filter-difficulty");
    const filterRegion = document.getElementById("filter-region");

    const resultsHeading = document.getElementById("results-heading");
    const resultsSummary = document.getElementById("results-summary");
    const resultsGrid = document.getElementById("results-grid");
    const totalDishesBadge = document.getElementById("total-dishes-badge");
    const popularContainer = document.getElementById("popular-regions-container");

    const selectedIngredients = new Set(savedIngredients.map((item) => item.name));
    let searchDebounce = null;
    let suggestDebounce = null;
    let currentSuggestIdx = -1;
    let currentSuggestList = [];

    function dietClass(dietType) {
        const d = String(dietType || "veg").toLowerCase();
        if (d === "vegan") return "diet-vegan";
        if (d === "egg") return "diet-egg";
        if (d === "non-veg") return "diet-non-veg";
        return "diet-veg";
    }

    function recipeCardHtml(recipe, matchMeta = null) {
        const totalTime = Number(recipe.total_time_min || (Number(recipe.prep_time_min) + Number(recipe.cook_time_min)));
        let matchBlock = "";
        if (matchMeta) {
            if (matchMeta.is_full_match) {
                matchBlock = `<div class="match-banner full">All non-staple ingredients ready (${matchMeta.match_percent}% match)</div>`;
            } else {
                const missingNames = (matchMeta.missing_ingredients || []).map((m) => escapeHtml(m.name)).join(", ");
                matchBlock = `<div class="match-banner partial">Missing (${matchMeta.missing_count}): ${missingNames}</div>`;
            }
        }

        return `
            <article class="recipe-card">
                <a href="recipe.php?id=${recipe.id}" tabindex="-1">
                    <img
                        class="recipe-card-img"
                        src="${escapeHtml(recipe.image_url || "https://www.themealdb.com/images/media/meals/wvqpwt1468339226.jpg")}"
                        alt="${escapeHtml(recipe.title)}"
                        loading="lazy"
                    >
                </a>
                <div class="recipe-card-body">
                    <div class="meta-row">
                        <span class="meta-tag ${dietClass(recipe.diet_type)}">${escapeHtml(recipe.diet_type)}</span>
                        <span class="meta-tag">${escapeHtml(recipe.region)}</span>
                        <span class="meta-tag">${totalTime} min</span>
                        <span class="meta-tag">${escapeHtml(recipe.difficulty)}</span>
                    </div>
                    <h3 class="recipe-card-title">
                        <a href="recipe.php?id=${recipe.id}">${escapeHtml(recipe.title)}</a>
                    </h3>
                    <p class="muted-text">${escapeHtml(recipe.description)}</p>
                    ${matchBlock}
                </div>
            </article>
        `;
    }

    function setLoading(message = "Loading recipes...") {
        resultsSummary.textContent = message;
        resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;"><span class="loading-pulse"></span>${escapeHtml(message)}</div>`;
    }

    function getFilters() {
        return {
            diet: filterDiet.value,
            max_time: filterTime.value,
            difficulty: filterDifficulty.value,
            region: filterRegion.value,
        };
    }

    async function runDishSearch() {
        const filters = getFilters();
        const params = new URLSearchParams({
            q: dishSearchInput ? dishSearchInput.value.trim() : "",
            diet: filters.diet,
            max_time: filters.max_time,
            difficulty: filters.difficulty,
            region: filters.region,
        });

        resultsHeading.textContent = "Matching Dishes";
        setLoading("Searching dishes...");

        try {
            const data = await fetchJson(`api/recipes.php?${params.toString()}`);
            const recipes = data.recipes || [];
            if (totalDishesBadge && typeof data.total_dishes === "number") {
                totalDishesBadge.textContent = `${data.total_dishes} dishes available`;
            }

            if (recipes.length === 0) {
                resultsSummary.textContent = "0 dishes found";
                resultsGrid.innerHTML = `
                    <div class="state-box" style="grid-column:1/-1;">
                        No dishes match your search and filters. Try broadening your diet, time, or region filter.
                    </div>
                `;
                return;
            }

            resultsSummary.textContent = `${recipes.length} ${recipes.length === 1 ? "dish" : "dishes"} found`;
            resultsGrid.innerHTML = recipes.map((r) => recipeCardHtml(r)).join("");
        } catch (err) {
            resultsSummary.textContent = "Error";
            resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;">${escapeHtml(err.message)}</div>`;
        }
    }

    async function runIngredientSuggestions() {
        resultsHeading.textContent = "Suggested From Your Ingredients";
        if (!isAuthenticated) {
            resultsSummary.textContent = "Sign in required";
            resultsGrid.innerHTML = "";
            return;
        }

        const picked = Array.from(selectedIngredients);
        if (picked.length === 0) {
            resultsSummary.textContent = "Select at least one ingredient";
            resultsGrid.innerHTML = `
                <div class="state-box" style="grid-column:1/-1;">
                    No ingredients selected. Select chips above or click "Select all" to see matching recipes.
                </div>
            `;
            return;
        }

        setLoading("Finding recipes from your selection...");
        const filters = getFilters();

        try {
            const data = await fetchJson("api/generate.php", {
                method: "POST",
                body: JSON.stringify({
                    ingredients: picked,
                    diet: filters.diet,
                    max_time: Number(filters.max_time),
                    difficulty: filters.difficulty,
                    region: filters.region,
                }),
            });

            const matches = data.matches || [];
            if (matches.length === 0) {
                resultsSummary.textContent = "0 matching dishes";
                resultsGrid.innerHTML = `
                    <div class="state-box" style="grid-column:1/-1;">
                        No recipes match those selected ingredients and filters. Try selecting more ingredients or adjusting filters.
                    </div>
                `;
                return;
            }

            const fullCount = data.summary ? data.summary.full : 0;
            const partialCount = data.summary ? data.summary.partial : 0;
            resultsSummary.textContent = `${fullCount} full match · ${partialCount} partial match`;
            resultsGrid.innerHTML = matches.map((m) => recipeCardHtml(m.recipe, m)).join("");
        } catch (err) {
            resultsSummary.textContent = "Error";
            resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;">${escapeHtml(err.message)}</div>`;
        }
    }

    function renderPantryChips() {
        if (!pantryChipsEl) return;
        pantryChipsEl.innerHTML = savedIngredients
            .map((item) => {
                const isSel = selectedIngredients.has(item.name);
                return `
                    <button
                        type="button"
                        class="ingredient-chip ${isSel ? "selected" : ""}"
                        data-name="${escapeHtml(item.name)}"
                        aria-pressed="${isSel ? "true" : "false"}"
                    >
                        ${escapeHtml(item.name)}
                    </button>
                `;
            })
            .join("");

        if (selectedIngCountEl) {
            selectedIngCountEl.textContent = `(${selectedIngredients.size} of ${savedIngredients.length} selected)`;
        }
    }

    function switchMode(mode) {
        if (mode === "ingredients" && isAuthenticated && savedIngredients.length === 0) {
            window.location.href = "profile.php?reason=no_ingredients";
            return;
        }

        currentMode = mode;
        const isSearch = mode === "search";

        tabSearch.classList.toggle("active", isSearch);
        tabSearch.setAttribute("aria-selected", isSearch ? "true" : "false");
        tabIngredients.classList.toggle("active", !isSearch);
        tabIngredients.setAttribute("aria-selected", !isSearch ? "true" : "false");

        panelSearch.hidden = !isSearch;
        panelIngredients.hidden = isSearch;

        if (isSearch) {
            runDishSearch();
        } else {
            renderPantryChips();
            runIngredientSuggestions();
        }
    }

    function hideDishSuggestions() {
        if (!dishSuggestionsEl || !dishSearchInput) return;
        dishSuggestionsEl.hidden = true;
        dishSuggestionsEl.innerHTML = "";
        dishSearchInput.setAttribute("aria-expanded", "false");
        currentSuggestIdx = -1;
        currentSuggestList = [];
    }

    async function fetchDishSuggestions(q) {
        const clean = q.trim();
        if (!clean) {
            hideDishSuggestions();
            return;
        }
        try {
            const data = await fetchJson(`api/recipes.php?suggest=1&q=${encodeURIComponent(clean)}`);
            const items = data.suggestions || [];
            currentSuggestList = items;
            currentSuggestIdx = -1;
            if (items.length === 0) {
                hideDishSuggestions();
                return;
            }
            dishSuggestionsEl.innerHTML = items
                .map(
                    (s, idx) => `
                    <a href="recipe.php?id=${s.id}" class="suggestion-item" role="option" data-index="${idx}">
                        <span><strong>${escapeHtml(s.title)}</strong></span>
                        <span class="muted-text">${escapeHtml(s.region)} · ${s.total_time_min} min</span>
                    </a>
                `
                )
                .join("");
            dishSuggestionsEl.hidden = false;
            dishSearchInput.setAttribute("aria-expanded", "true");
        } catch (_) {
            hideDishSuggestions();
        }
    }

    async function loadPopularByRegion() {
        if (!popularContainer) return;
        try {
            const data = await fetchJson("api/recipes.php?include_popular=1");
            if (totalDishesBadge && typeof data.total_dishes === "number") {
                totalDishesBadge.textContent = `${data.total_dishes} dishes available`;
            }
            const byRegion = data.popular_by_region || {};
            const regions = Object.keys(byRegion);
            if (regions.length === 0) {
                popularContainer.innerHTML = `<div class="state-box">No regional dishes available yet.</div>`;
                return;
            }

            popularContainer.innerHTML = regions
                .map((reg) => {
                    const cards = byRegion[reg].map((r) => recipeCardHtml(r)).join("");
                    return `
                        <div class="region-block">
                            <div class="region-head">
                                <h3>${escapeHtml(reg)}</h3>
                                <span class="muted-text">${byRegion[reg].length} ${byRegion[reg].length === 1 ? "dish" : "dishes"}</span>
                            </div>
                            <div class="recipe-grid">${cards}</div>
                        </div>
                    `;
                })
                .join("");
        } catch (err) {
            popularContainer.innerHTML = `<div class="state-box">${escapeHtml(err.message)}</div>`;
        }
    }

    // Event wiring
    tabSearch.addEventListener("click", () => switchMode("search"));
    tabIngredients.addEventListener("click", () => switchMode("ingredients"));

    if (dishSearchInput) {
        dishSearchInput.addEventListener("input", () => {
            clearTimeout(suggestDebounce);
            clearTimeout(searchDebounce);
            suggestDebounce = setTimeout(() => fetchDishSuggestions(dishSearchInput.value), 160);
            searchDebounce = setTimeout(() => runDishSearch(), 220);
        });

        dishSearchInput.addEventListener("keydown", (e) => {
            if (dishSuggestionsEl.hidden || currentSuggestList.length === 0) return;
            const links = dishSuggestionsEl.querySelectorAll(".suggestion-item");
            if (e.key === "ArrowDown") {
                e.preventDefault();
                currentSuggestIdx = (currentSuggestIdx + 1) % links.length;
            } else if (e.key === "ArrowUp") {
                e.preventDefault();
                currentSuggestIdx = (currentSuggestIdx - 1 + links.length) % links.length;
            } else if (e.key === "Enter" && currentSuggestIdx >= 0) {
                e.preventDefault();
                links[currentSuggestIdx].click();
                return;
            } else if (e.key === "Escape") {
                hideDishSuggestions();
                return;
            } else {
                return;
            }
            links.forEach((el, i) => el.classList.toggle("active", i === currentSuggestIdx));
        });
    }

    document.addEventListener("click", (e) => {
        if (dishSuggestionsEl && !dishSuggestionsEl.hidden && e.target !== dishSearchInput && !dishSuggestionsEl.contains(e.target)) {
            hideDishSuggestions();
        }
    });

    if (pantryChipsEl) {
        pantryChipsEl.addEventListener("click", (e) => {
            const chip = e.target.closest(".ingredient-chip");
            if (!chip) return;
            const name = chip.getAttribute("data-name");
            if (!name) return;
            if (selectedIngredients.has(name)) {
                selectedIngredients.delete(name);
            } else {
                selectedIngredients.add(name);
            }
            renderPantryChips();
            runIngredientSuggestions();
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener("click", () => {
            savedIngredients.forEach((it) => selectedIngredients.add(it.name));
            renderPantryChips();
            runIngredientSuggestions();
        });
    }

    if (clearChipsBtn) {
        clearChipsBtn.addEventListener("click", () => {
            selectedIngredients.clear();
            renderPantryChips();
            runIngredientSuggestions();
        });
    }

    [filterDiet, filterTime, filterDifficulty, filterRegion].forEach((sel) => {
        sel.addEventListener("change", () => {
            if (currentMode === "search") {
                runDishSearch();
            } else {
                runIngredientSuggestions();
            }
        });
    });

    // Initial load
    if (currentMode === "ingredients") {
        renderPantryChips();
        runIngredientSuggestions();
    } else {
        runDishSearch();
    }
    loadPopularByRegion();
})();
