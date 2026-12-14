/**
 * Home Page Controller:
 * - Dual mode composer (Search dish vs My ingredients)
 * - Quick time toggle chip & Parameters popover menu
 * - Submits cleanly to dedicated results.php with all parameters
 * - Compact 6-card Featured Cuisines showcase below the fold linking to cuisines.php
 */

(function () {
    const { escapeHtml, fetchJson, toast, showNoResultsModal } = window.SRG;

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
    const featuresSection = document.getElementById("features-section");
    const discoverSection = document.getElementById("discover-section");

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

    const featuredCuisinesGrid = document.getElementById("featured-cuisines-grid");

    const selectedIngredients = new Set(savedIngredients.map((item) => item.name));
    let suggestDebounce = null;
    let currentSuggestIdx = -1;
    let currentSuggestList = [];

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
            quickTimeChip.setAttribute("aria-pressed", f.max_time === "25" ? "true" : "false");
        }
    }

    function resetAllParameters() {
        if (dishSearchInput) dishSearchInput.value = "";
        filterDiet.value = "all";
        filterTime.value = "0";
        filterDifficulty.value = "all";
        filterRegion.value = "all";
        if (filterCategory) filterCategory.value = "all";
        if (filterTag) filterTag.value = "all";
        if (filterAllergen) filterAllergen.value = "none";
        if (filterMaxMissing) filterMaxMissing.value = "-1";
        if (filterSort) filterSort.value = "smart";
        updateFilterBadge();
    }

    async function navigateToResults() {
        if (currentMode === "search") {
            const q = dishSearchInput ? dishSearchInput.value.trim() : "";
            if (q === "") {
                composerForm.setAttribute("data-nudge", "true");
                setTimeout(() => composerForm.removeAttribute("data-nudge"), 500);
                if (dishSearchInput) dishSearchInput.focus();
                toast("Type a dish, cuisine, or ingredient before searching.", "warning");
                return;
            }
        }

        if (currentMode === "ingredients") {
            if (!isAuthenticated) {
                window.location.href = "login.php?next=" + encodeURIComponent("index.php?mode=ingredients");
                return;
            }
            if (selectedIngredients.size === 0) {
                composerForm.setAttribute("data-nudge", "true");
                setTimeout(() => composerForm.removeAttribute("data-nudge"), 500);
                toast("Select at least one ingredient to find matching recipes.", "warning");
                return;
            }
        }

        const f = getFilters();
        const params = new URLSearchParams({
            mode: currentMode,
            diet: f.diet,
            max_time: f.max_time,
            difficulty: f.difficulty,
            region: f.region,
            category: f.category,
            tag: f.tag,
            exclude_allergen: f.exclude_allergen,
            sort: f.sort,
        });

        try {
            if (currentMode === "search") {
                const q = dishSearchInput ? dishSearchInput.value.trim() : "";
                if (q) params.set("q", q);
                const checkParams = new URLSearchParams(params);
                checkParams.set("limit", "1");
                const check = await fetchJson(`api/recipes.php?${checkParams.toString()}`);
                if (Number(check.total_matching ?? (check.recipes || []).length) === 0) {
                    showNoResultsModal({
                        title: "No matches found",
                        message: q
                            ? `No recipes matched "${q}" with your selected parameters.`
                            : "No recipes matched your selected parameters.",
                        onReset: resetAllParameters,
                    });
                    return;
                }
            } else {
                const picked = Array.from(selectedIngredients);
                params.set("ingredients", picked.join(","));
                params.set("max_missing", f.max_missing);
                const check = await fetchJson("api/generate.php", {
                    method: "POST",
                    body: JSON.stringify({
                        ingredients: picked,
                        diet: f.diet,
                        max_time: Number(f.max_time),
                        difficulty: f.difficulty,
                        region: f.region,
                        category: f.category,
                        tag: f.tag,
                        exclude_allergen: f.exclude_allergen,
                        max_missing: Number(f.max_missing),
                        sort: f.sort,
                        limit: 1,
                    }),
                });
                if ((check.matches || []).length === 0) {
                    showNoResultsModal({
                        title: "No matches found",
                        message: "No recipes matched those selected ingredients and parameters.",
                        onReset: resetAllParameters,
                    });
                    return;
                }
            }
        } catch (_) {
            // proceed to results page on transient error
        }

        window.location.href = `results.php?${params.toString()}`;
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

        updateFilterBadge();
        if (!isSearch) renderPantryChips();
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
                .map((c, idx) => {
                    const diets = [];
                    if (c.diet_counts.veg) diets.push(`${c.diet_counts.veg} veg`);
                    if (c.diet_counts.vegan) diets.push(`${c.diet_counts.vegan} vegan`);
                    if (c.diet_counts.egg) diets.push(`${c.diet_counts.egg} egg`);
                    if (c.diet_counts["non-veg"]) diets.push(`${c.diet_counts["non-veg"]} non-veg`);
                    const num = String(idx + 1).padStart(2, "0");
                    return `
                        <article class="cuisine-card">
                            <span class="mpt-feature-num" aria-hidden="true">${num}</span>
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
            updateFilterBadge();
        });
    }

    if (composerForm) {
        composerForm.addEventListener("submit", (e) => {
            e.preventDefault();
            hideDishSuggestions();
            navigateToResults();
        });
    }

    if (heroScrollCue && (featuresSection || discoverSection)) {
        heroScrollCue.addEventListener("click", () => {
            (featuresSection || discoverSection).scrollIntoView({ behavior: "smooth", block: "start" });
        });
    }

    tabSearch.addEventListener("click", () => switchMode("search"));
    tabIngredients.addEventListener("click", () => switchMode("ingredients"));

    if (dishSearchInput) {
        dishSearchInput.addEventListener("input", () => {
            clearTimeout(suggestDebounce);
            suggestDebounce = setTimeout(() => fetchDishSuggestions(dishSearchInput.value), 160);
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
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener("click", () => {
            savedIngredients.forEach((it) => selectedIngredients.add(it.name));
            renderPantryChips();
        });
    }

    if (clearChipsBtn) {
        clearChipsBtn.addEventListener("click", () => {
            selectedIngredients.clear();
            renderPantryChips();
        });
    }

    [filterDiet, filterTime, filterDifficulty, filterRegion, filterCategory, filterTag, filterAllergen, filterMaxMissing, filterSort].forEach((sel) => {
        if (!sel) return;
        sel.addEventListener("change", updateFilterBadge);
    });

    updateFilterBadge();
    if (currentMode === "ingredients") {
        renderPantryChips();
    }
    loadFeaturedCuisines();
})();
