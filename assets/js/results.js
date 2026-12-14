/**
 * Results Page Controller:
 * - Handles search mode (with Load More pagination) and intelligent ingredients mode
 * - Syncs parameter & chip changes cleanly to URL and refreshes results
 */

(function () {
    const { escapeHtml, fetchJson, showNoResultsModal } = window.SRG;

    const appEl = document.getElementById("results-app");
    if (!appEl) return;

    const isAuthenticated = appEl.getAttribute("data-authenticated") === "1";
    const savedIngredients = JSON.parse(appEl.getAttribute("data-saved-ingredients") || "[]");
    const initialSelected = JSON.parse(appEl.getAttribute("data-initial-selected") || "[]");
    let currentMode = appEl.getAttribute("data-mode") || "search";

    const composerForm = document.getElementById("results-composer-form");
    const tabSearch = document.getElementById("res-tab-search");
    const tabIngredients = document.getElementById("res-tab-ingredients");
    const panelSearch = document.getElementById("results-panel-search");
    const panelIngredients = document.getElementById("results-panel-ingredients");

    const searchInput = document.getElementById("res-search-input");
    const pantryChipsEl = document.getElementById("res-pantry-chips");
    const ingCountEl = document.getElementById("res-ing-count");
    const selectAllBtn = document.getElementById("res-select-all");
    const clearBtn = document.getElementById("res-clear-chips");

    const quickTimeChip = document.getElementById("res-quick-time");
    const paramsBtn = document.getElementById("res-params-btn");
    const paramsMenu = document.getElementById("res-params-menu");
    const paramsLabel = document.getElementById("res-params-label");

    const filterDiet = document.getElementById("res-diet");
    const filterTime = document.getElementById("res-time");
    const filterDifficulty = document.getElementById("res-difficulty");
    const filterRegion = document.getElementById("res-region");
    const filterCategory = document.getElementById("res-category");
    const filterTag = document.getElementById("res-tag");
    const filterAllergen = document.getElementById("res-allergen");
    const filterSort = document.getElementById("res-sort");
    const filterMaxMissing = document.getElementById("res-max-missing");
    const maxMissingWrap = document.getElementById("res-max-missing-wrap");

    const listHeading = document.getElementById("results-list-heading");
    const resultsSummary = document.getElementById("results-summary");
    const resultsGrid = document.getElementById("results-grid");
    const loadMoreWrap = document.getElementById("load-more-wrap");
    const loadMoreBtn = document.getElementById("load-more-btn");

    const selectedIngredients = new Set(initialSelected);
    let currentOffset = 0;
    const PAGE_LIMIT = 24;
    let searchDebounce = null;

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
                    <img class="recipe-card-img" src="${escapeHtml(recipe.image_url)}" alt="${escapeHtml(recipe.title)}" loading="lazy">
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

    function getFilters() {
        return {
            diet: filterDiet.value,
            max_time: filterTime.value,
            difficulty: filterDifficulty.value,
            region: filterRegion.value,
            category: filterCategory.value,
            tag: filterTag.value,
            exclude_allergen: filterAllergen.value,
            max_missing: filterMaxMissing ? filterMaxMissing.value : "-1",
            sort: filterSort.value,
        };
    }

    function syncUrlAndBadge() {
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
        if (paramsLabel) paramsLabel.textContent = count > 0 ? `Parameters (${count})` : "Parameters";
        if (quickTimeChip) quickTimeChip.setAttribute("aria-pressed", f.max_time === "25" ? "true" : "false");

        const url = new URL(window.location.href);
        url.searchParams.set("mode", currentMode);
        if (currentMode === "search") {
            const q = searchInput ? searchInput.value.trim() : "";
            if (q) url.searchParams.set("q", q);
            else url.searchParams.delete("q");
            url.searchParams.delete("ingredients");
        } else {
            url.searchParams.delete("q");
            const picked = Array.from(selectedIngredients);
            if (picked.length > 0) url.searchParams.set("ingredients", picked.join(","));
            else url.searchParams.delete("ingredients");
        }
        url.searchParams.set("diet", f.diet);
        url.searchParams.set("max_time", f.max_time);
        url.searchParams.set("difficulty", f.difficulty);
        url.searchParams.set("region", f.region);
        url.searchParams.set("category", f.category);
        url.searchParams.set("tag", f.tag);
        url.searchParams.set("exclude_allergen", f.exclude_allergen);
        url.searchParams.set("sort", f.sort);
        if (currentMode === "ingredients") url.searchParams.set("max_missing", f.max_missing);
        else url.searchParams.delete("max_missing");
        window.history.replaceState({}, "", url.toString());
    }

    function resetParameters() {
        if (searchInput) searchInput.value = "";
        filterDiet.value = "all";
        filterTime.value = "0";
        filterDifficulty.value = "all";
        filterRegion.value = "all";
        filterCategory.value = "all";
        filterTag.value = "all";
        filterAllergen.value = "none";
        filterSort.value = "smart";
        if (filterMaxMissing) filterMaxMissing.value = "-1";
        if (currentMode === "search") runSearch();
        else runIngredients();
    }

    function setLoading(msg) {
        resultsSummary.textContent = msg;
        resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;"><span class="loading-pulse"></span>${escapeHtml(msg)}</div>`;
    }

    async function runSearch(append = false) {
        syncUrlAndBadge();
        listHeading.textContent = "Dishes Found";
        if (!append) {
            currentOffset = 0;
            setLoading("Searching recipes...");
        }
        if (loadMoreWrap) loadMoreWrap.hidden = true;

        const f = getFilters();
        const sortParam = f.sort === "smart" ? "popular" : f.sort;
        const params = new URLSearchParams({
            q: searchInput ? searchInput.value.trim() : "",
            diet: f.diet,
            max_time: f.max_time,
            difficulty: f.difficulty,
            region: f.region,
            category: f.category,
            tag: f.tag,
            exclude_allergen: f.exclude_allergen,
            sort: sortParam,
            limit: String(PAGE_LIMIT),
            offset: String(currentOffset),
        });

        try {
            const data = await fetchJson(`api/recipes.php?${params.toString()}`);
            const recipes = data.recipes || [];
            const totalMatching = Number(data.total_matching ?? recipes.length);

            if (!append && recipes.length === 0) {
                resultsSummary.textContent = "0 dishes found";
                resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;"><div class="pixel-art-stage" data-pixel-art="pan-sizzle" aria-hidden="true"></div><p>No dishes match your search and parameters. Try loosening your filters.</p></div>`;
                if (window.MosaicUI && typeof window.MosaicUI.hydratePixelArt === "function") {
                    window.MosaicUI.hydratePixelArt(resultsGrid);
                }
                showNoResultsModal({
                    title: "No matches found",
                    message: "No dishes matched your current search or filter parameters.",
                    onReset: resetParameters,
                });
                return;
            }

            const html = recipes.map((r) => recipeCardHtml(r)).join("");
            if (append) resultsGrid.insertAdjacentHTML("beforeend", html);
            else resultsGrid.innerHTML = html;

            currentOffset += recipes.length;
            resultsSummary.textContent = `Showing ${currentOffset} of ${totalMatching} matching ${totalMatching === 1 ? "dish" : "dishes"}`;
            if (loadMoreWrap) loadMoreWrap.hidden = currentOffset >= totalMatching;
        } catch (err) {
            resultsSummary.textContent = "Error";
            resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;">${escapeHtml(err.message)}</div>`;
        }
    }

    async function runIngredients() {
        syncUrlAndBadge();
        listHeading.textContent = "Matched Recipes";
        if (loadMoreWrap) loadMoreWrap.hidden = true;

        const picked = Array.from(selectedIngredients);
        if (picked.length === 0) {
            resultsSummary.textContent = "Select at least one ingredient";
            resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;"><div class="pixel-art-stage" data-pixel-art="pantry-crate" aria-hidden="true"></div><p>No ingredients selected. Select chips above or click "Select all".</p></div>`;
            if (window.MosaicUI && typeof window.MosaicUI.hydratePixelArt === "function") {
                window.MosaicUI.hydratePixelArt(resultsGrid);
            }
            return;
        }

        setLoading("Ranking best matches across parameters...");
        const f = getFilters();

        try {
            const data = await fetchJson("api/generate.php", {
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
                    limit: 40,
                }),
            });

            const matches = data.matches || [];
            if (matches.length === 0) {
                resultsSummary.textContent = "0 matching dishes";
                resultsGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;"><div class="pixel-art-stage" data-pixel-art="pan-sizzle" aria-hidden="true"></div><p>No recipes match those selected ingredients and parameters.</p></div>`;
                if (window.MosaicUI && typeof window.MosaicUI.hydratePixelArt === "function") {
                    window.MosaicUI.hydratePixelArt(resultsGrid);
                }
                showNoResultsModal({
                    title: "No matches found",
                    message: "No recipes matched those selected ingredients and filter parameters.",
                    onReset: resetParameters,
                });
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

    function renderChips() {
        if (!pantryChipsEl) return;
        pantryChipsEl.innerHTML = savedIngredients
            .map((item) => {
                const isSel = selectedIngredients.has(item.name);
                return `<button type="button" class="ingredient-chip ${isSel ? "selected" : ""}" data-name="${escapeHtml(item.name)}" aria-pressed="${isSel ? "true" : "false"}">${escapeHtml(item.name)}</button>`;
            })
            .join("");
        if (ingCountEl) ingCountEl.textContent = `(${selectedIngredients.size} of ${savedIngredients.length})`;
    }

    function switchMode(mode) {
        if (mode === "ingredients") {
            if (!isAuthenticated) {
                window.location.href = "login.php?next=" + encodeURIComponent("results.php?mode=ingredients");
                return;
            }
            if (savedIngredients.length === 0) {
                window.location.href = "profile.php?reason=no_ingredients";
                return;
            }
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

        if (isSearch) runSearch();
        else {
            renderChips();
            runIngredients();
        }
    }

    if (paramsBtn && paramsMenu) {
        paramsBtn.addEventListener("click", (e) => {
            e.stopPropagation();
            const open = paramsMenu.hidden;
            paramsMenu.hidden = !open;
            paramsBtn.setAttribute("aria-expanded", open ? "true" : "false");
        });
        document.addEventListener("click", (e) => {
            if (!paramsMenu.hidden && !paramsMenu.contains(e.target) && !paramsBtn.contains(e.target)) {
                paramsMenu.hidden = true;
                paramsBtn.setAttribute("aria-expanded", "false");
            }
        });
    }

    if (quickTimeChip) {
        quickTimeChip.addEventListener("click", () => {
            filterTime.value = filterTime.value === "25" ? "0" : "25";
            if (currentMode === "search") runSearch();
            else runIngredients();
        });
    }

    if (composerForm) {
        composerForm.addEventListener("submit", (e) => {
            e.preventDefault();
            if (currentMode === "search") runSearch();
            else runIngredients();
        });
    }

    if (searchInput) {
        searchInput.addEventListener("input", () => {
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(() => runSearch(), 220);
        });
    }

    if (pantryChipsEl) {
        pantryChipsEl.addEventListener("click", (e) => {
            const chip = e.target.closest(".ingredient-chip");
            if (!chip) return;
            const name = chip.getAttribute("data-name");
            if (!name) return;
            if (selectedIngredients.has(name)) selectedIngredients.delete(name);
            else selectedIngredients.add(name);
            renderChips();
            runIngredients();
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener("click", () => {
            savedIngredients.forEach((it) => selectedIngredients.add(it.name));
            renderChips();
            runIngredients();
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener("click", () => {
            selectedIngredients.clear();
            renderChips();
            runIngredients();
        });
    }

    if (loadMoreBtn) loadMoreBtn.addEventListener("click", () => runSearch(true));
    tabSearch.addEventListener("click", () => switchMode("search"));
    tabIngredients.addEventListener("click", () => switchMode("ingredients"));

    [filterDiet, filterTime, filterDifficulty, filterRegion, filterCategory, filterTag, filterAllergen, filterMaxMissing, filterSort].forEach((sel) => {
        if (!sel) return;
        sel.addEventListener("change", () => {
            if (currentMode === "search") runSearch();
            else runIngredients();
        });
    });

    if (currentMode === "ingredients") {
        renderChips();
        runIngredients();
    } else {
        runSearch();
    }
})();
