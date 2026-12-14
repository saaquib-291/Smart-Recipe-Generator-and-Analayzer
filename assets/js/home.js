/**
 * Home Page Controller:
 * - Dual mode composer (Search dish vs My ingredients)
 * - Quick time toggle chip & Parameters popover menu
 * - Smooth scroll to results on submit / chevron click
 * - Compact 6-card Featured Cuisines showcase below the fold linking to cuisines.php
 */

(function () {
    const { escapeHtml, fetchJson } = window.SRG;

    const appEl = document.getElementById("home-app");
    if (!appEl) return;

    const isAuthenticated = appEl.getAttribute("data-authenticated") === "1";
    const savedIngredients = JSON.parse(appEl.getAttribute("data-saved-ingredients") || "[]");
    let currentMode = appEl.getAttribute("data-initial-mode") || "search";

    const composerForm = document.getElementById("hero-composer-form");
    const tabSearch = document.getElementById("tab-search");
    const tabIngredients = document.getElementById("tab-ingredients");
    const quickTimeChip = document.getElementById("quick-time-chip");
    const filtersMenuBtn = document.getElementById("filters-menu-btn");
    const filtersPopover = document.getElementById("filters-popover");
    const activeFiltersLabel = document.getElementById("active-filters-label");
    const heroScrollCue = document.getElementById("hero-scroll-cue");
    const resultsSection = document.getElementById("results-section");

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
    const filterCategory = document.getElementById("filter-category");
    const filterTag = document.getElementById("filter-tag");
    const filterAllergen = document.getElementById("filter-allergen");
    const filterMaxMissing = document.getElementById("filter-max-missing");
    const maxMissingWrap = document.getElementById("max-missing-wrap");
    const filterSort = document.getElementById("filter-sort");

    const resultsHeading = document.getElementById("results-heading");
    const resultsSummary = document.getElementById("results-summary");
    const resultsGrid = document.getElementById("results-grid");
    const loadMoreWrap = document.getElementById("load-more-wrap");
    const loadMoreBtn = document.getElementById("load-more-btn");
    const totalDishesBadge = document.getElementById("total-dishes-badge");
    const featuredCuisinesGrid = document.getElementById("featured-cuisines-grid");

    const selectedIngredients = new Set(savedIngredients.map((item) => item.name));
    let searchDebounce = null;
    let suggestDebounce = null;
    let currentSuggestIdx = -1;
    let currentSuggestList = [];
    let currentOffset = 0;
    const PAGE_LIMIT = 12;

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
            const reasons = Array.isArray(matchMeta.reasons) ? matchMeta.reasons.slice(0, 2).join(" · ") : "";
            if (matchMeta.is_full_match) {
                matchBlock = `<div class="match-banner full"><strong>Ready (${matchMeta.smart_score} score)</strong>${reasons ? `<div class="muted-text" style="color:inherit; margin-top:0.15rem;">${escapeHtml(reasons)}</div>` : ""}</div>`;
            } else {
                const missingNames = (matchMeta.missing_ingredients || []).map((m) => escapeHtml(m.name)).join(", ");
                matchBlock = `<div class="match-banner partial"><strong>Missing (${matchMeta.missing_count}):</strong> ${missingNames}${reasons ? `<div class="muted-text" style="color:inherit; margin-top:0.15rem;">${escapeHtml(reasons)}</div>` : ""}</div>`;
            }
        }

        const topTags = (recipe.dietary_tags || []).filter((t) => t !== recipe.diet_type).slice(0, 2);
        const tagBadges = topTags.map((t) => `<span class="meta-tag">${escapeHtml(t)}</span>`).join("");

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
                        ${tagBadges}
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
            category: filterCategory ? filterCategory.value : "all",
            tag: filterTag ? filterTag.value : "all",
            exclude_allergen: filterAllergen ? filterAllergen.value : "none",
            max_missing: filterMaxMissing ? filterMaxMissing.value : "-1",
            sort: filterSort ? filterSort.value : "smart",
        };
    }

    function updateFilterBadge() {
        const f = getFilters();
        let count = 0;
        if (f.diet !== "all") count++;
        if (f.max_time !== "0") count++;
        if (f.difficulty !== "all") count++;
        if (f.region !== "all") count++;
        if (f.category !== "all") count++;
        if (f.tag !== "all") count++;
        if (f.exclude_allergen !== "none") count++;
        if (f.max_missing !== "-1" && currentMode === "ingredients") count++;
        if (activeFiltersLabel) {
            activeFiltersLabel.textContent = count > 0 ? `Parameters (${count})` : "Parameters";
        }
        if (quickTimeChip) {
            const is25 = f.max_time === "25";
            quickTimeChip.setAttribute("aria-pressed", is25 ? "true" : "false");
        }
    }

    async function runDishSearch(append = false) {
        updateFilterBadge();
        if (!append) {
            currentOffset = 0;
            setLoading("Searching dishes...");
        }
        if (loadMoreWrap) loadMoreWrap.hidden = true;

        const filters = getFilters();
        const sortParam = filters.sort === "smart" ? "popular" : filters.sort;
        const params = new URLSearchParams({
            q: dishSearchInput ? dishSearchInput.value.trim() : "",
            diet: filters.diet,
            max_time: filters.max_time,
            difficulty: filters.difficulty,
            region: filters.region,
            category: filters.category,
            tag: filters.tag,
            exclude_allergen: filters.exclude_allergen,
            sort: sortParam,
            limit: String(PAGE_LIMIT),
            offset: String(currentOffset),
        });

        resultsHeading.textContent = "Matching Dishes";

        try {
            const data = await fetchJson(`api/recipes.php?${params.toString()}`);
            const recipes = data.recipes || [];
            const totalMatching = Number(data.total_matching ?? recipes.length);
            if (totalDishesBadge && typeof data.total_dishes === "number") {
                totalDishesBadge.textContent = `${data.total_dishes} dishes available`;
            }

            if (!append && recipes.length === 0) {
                resultsSummary.textContent = "0 dishes found";
                resultsGrid.innerHTML = `
                    <div class="state-box" style="grid-column:1/-1;">
                        No dishes match your search and parameters. Try loosening your diet, time, region, or tag filters.
                    </div>
                `;
                return;
            }

            const html = recipes.map((r) => recipeCardHtml(r)).join("");
            if (append) {
                resultsGrid.insertAdjacentHTML("beforeend", html);
            } else {
                resultsGrid.innerHTML = html;
            }

            currentOffset += recipes.length;
            resultsSummary.textContent = `Showing ${currentOffset} of ${totalMatching} matching ${totalMatching === 1 ? "dish" : "dishes"}`;
            if (loadMoreWrap) {
                loadMoreWrap.hidden = currentOffset >= totalMatching;
            }
        } catch (err) {
            resultsSummary.textContent = "Error";
            resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;">${escapeHtml(err.message)}</div>`;
        }
    }

    async function runIngredientSuggestions() {
        updateFilterBadge();
        resultsHeading.textContent = "Intelligent Picks From Your Ingredients";
        if (loadMoreWrap) loadMoreWrap.hidden = true;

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

        setLoading("Ranking best matches across parameters...");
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
                    category: filters.category,
                    tag: filters.tag,
                    exclude_allergen: filters.exclude_allergen,
                    max_missing: Number(filters.max_missing),
                    sort: filters.sort,
                    limit: 36,
                }),
            });

            const matches = data.matches || [];
            if (matches.length === 0) {
                resultsSummary.textContent = "0 matching dishes";
                resultsGrid.innerHTML = `
                    <div class="state-box" style="grid-column:1/-1;">
                        No recipes match those selected ingredients and parameters. Try selecting more ingredients or adjusting filters.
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

        tabSearch.setAttribute("aria-selected", isSearch ? "true" : "false");
        tabSearch.setAttribute("aria-checked", isSearch ? "true" : "false");
        tabIngredients.setAttribute("aria-selected", !isSearch ? "true" : "false");
        tabIngredients.setAttribute("aria-checked", !isSearch ? "true" : "false");

        panelSearch.hidden = !isSearch;
        panelIngredients.hidden = isSearch;
        if (maxMissingWrap) maxMissingWrap.hidden = isSearch;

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
                        <span class="muted-text">${escapeHtml(s.region)} · ${escapeHtml(s.category)} · ${s.total_time_min} min</span>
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

    async function loadFeaturedCuisines() {
        if (!featuredCuisinesGrid) return;
        try {
            const data = await fetchJson("api/cuisines.php?featured=6");
            const cuisines = data.cuisines || [];
            if (cuisines.length === 0) {
                featuredCuisinesGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;">No cuisines available yet.</div>`;
                return;
            }

            featuredCuisinesGrid.innerHTML = cuisines
                .map((c) => {
                    const diets = [];
                    if (c.diet_counts.veg) diets.push(`${c.diet_counts.veg} veg`);
                    if (c.diet_counts.vegan) diets.push(`${c.diet_counts.vegan} vegan`);
                    if (c.diet_counts.egg) diets.push(`${c.diet_counts.egg} egg`);
                    if (c.diet_counts["non-veg"]) diets.push(`${c.diet_counts["non-veg"]} non-veg`);
                    return `
                        <article class="cuisine-card">
                            <a href="cuisines.php?region=${encodeURIComponent(c.name)}" tabindex="-1">
                                <img class="recipe-card-img" src="${escapeHtml(c.image_url)}" alt="${escapeHtml(c.name)} cuisine" loading="lazy">
                            </a>
                            <div class="recipe-card-body">
                                <div class="meta-row">
                                    <span class="meta-tag">${c.dish_count} ${c.dish_count === 1 ? "dish" : "dishes"}</span>
                                    <span class="meta-tag">Avg ${c.avg_time_min} min</span>
                                </div>
                                <h3 class="recipe-card-title">
                                    <a href="cuisines.php?region=${encodeURIComponent(c.name)}">${escapeHtml(c.name)}</a>
                                </h3>
                                <p class="muted-text">Popular: ${escapeHtml(c.top_dish_title)}</p>
                                <p class="muted-text">${escapeHtml(diets.join(" · "))}</p>
                            </div>
                        </article>
                    `;
                })
                .join("");
        } catch (err) {
            featuredCuisinesGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;">${escapeHtml(err.message)}</div>`;
        }
    }

    // Popover open/close
    function closeFiltersPopover() {
        if (!filtersPopover || !filtersMenuBtn) return;
        filtersPopover.hidden = true;
        filtersMenuBtn.setAttribute("aria-expanded", "false");
    }

    if (filtersMenuBtn && filtersPopover) {
        filtersMenuBtn.addEventListener("click", (e) => {
            e.stopPropagation();
            const open = filtersPopover.hidden;
            filtersPopover.hidden = !open;
            filtersMenuBtn.setAttribute("aria-expanded", open ? "true" : "false");
        });

        document.addEventListener("click", (e) => {
            if (!filtersPopover.hidden && !filtersPopover.contains(e.target) && !filtersMenuBtn.contains(e.target)) {
                closeFiltersPopover();
            }
        });

        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && !filtersPopover.hidden) {
                closeFiltersPopover();
                filtersMenuBtn.focus();
            }
        });
    }

    if (quickTimeChip) {
        quickTimeChip.addEventListener("click", () => {
            filterTime.value = filterTime.value === "25" ? "0" : "25";
            if (currentMode === "search") runDishSearch();
            else runIngredientSuggestions();
        });
    }

    if (composerForm) {
        composerForm.addEventListener("submit", (e) => {
            e.preventDefault();
            hideDishSuggestions();
            if (currentMode === "search") {
                runDishSearch().then(() => {
                    if (resultsSection) resultsSection.scrollIntoView({ behavior: "smooth", block: "start" });
                });
            } else {
                runIngredientSuggestions().then(() => {
                    if (resultsSection) resultsSection.scrollIntoView({ behavior: "smooth", block: "start" });
                });
            }
        });
    }

    if (heroScrollCue && resultsSection) {
        heroScrollCue.addEventListener("click", () => {
            resultsSection.scrollIntoView({ behavior: "smooth", block: "start" });
        });
    }

    tabSearch.addEventListener("click", () => switchMode("search"));
    tabIngredients.addEventListener("click", () => switchMode("ingredients"));

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener("click", () => runDishSearch(true));
    }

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

    [filterDiet, filterTime, filterDifficulty, filterRegion, filterCategory, filterTag, filterAllergen, filterMaxMissing, filterSort].forEach((sel) => {
        if (!sel) return;
        sel.addEventListener("change", () => {
            if (currentMode === "search") {
                runDishSearch();
            } else {
                runIngredientSuggestions();
            }
        });
    });

    if (currentMode === "ingredients") {
        renderPantryChips();
        runIngredientSuggestions();
    } else {
        runDishSearch();
    }
    loadFeaturedCuisines();
})();
