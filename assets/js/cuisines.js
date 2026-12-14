/**
 * Cuisines Directory Page Controller
 */

(function () {
    const { escapeHtml, fetchJson, showNoResultsModal } = window.SRG;

    const app = document.getElementById("cuisines-app");
    if (!app) return;

    let activeRegion = app.getAttribute("data-initial-region") || "";
    let allCuisines = [];

    const composerForm = document.getElementById("cuisine-composer-form");
    const searchInput = document.getElementById("cuisine-search");
    const dietSelect = document.getElementById("cuisine-diet");
    const categorySelect = document.getElementById("cuisine-category");
    const sortSelect = document.getElementById("cuisine-sort");
    const quickDietBtns = document.querySelectorAll("[data-quick-diet]");
    const paramsBtn = document.getElementById("cuisine-params-btn");
    const paramsMenu = document.getElementById("cuisine-params-menu");

    const cuisinesSummary = document.getElementById("cuisines-summary");
    const cuisinesGrid = document.getElementById("cuisines-grid");

    const selectedSection = document.getElementById("selected-cuisine-section");
    const selectedHeading = document.getElementById("selected-cuisine-heading");
    const selectedMeta = document.getElementById("selected-cuisine-meta");
    const selectedGrid = document.getElementById("selected-cuisine-grid");
    const clearSelectedBtn = document.getElementById("clear-selected-cuisine");

    function dietClass(dietType) {
        const d = String(dietType || "veg").toLowerCase();
        if (d === "vegan") return "diet-vegan";
        if (d === "egg") return "diet-egg";
        if (d === "non-veg") return "diet-non-veg";
        return "diet-veg";
    }

    function syncQuickDietChips() {
        const val = dietSelect.value;
        quickDietBtns.forEach((btn) => {
            btn.setAttribute("aria-pressed", btn.getAttribute("data-quick-diet") === val ? "true" : "false");
        });
    }

    function renderCuisinesGrid() {
        const q = (searchInput ? searchInput.value : "").trim().toLowerCase();
        const filtered = allCuisines.filter((c) => {
            if (!q) return true;
            return c.name.toLowerCase().includes(q)
                || c.top_dish_title.toLowerCase().includes(q)
                || (c.categories || []).some((cat) => cat.toLowerCase().includes(q));
        });

        cuisinesSummary.textContent = `${filtered.length} ${filtered.length === 1 ? "cuisine" : "cuisines"}`;

        if (filtered.length === 0) {
            cuisinesGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;"><div class="pixel-art-stage" data-pixel-art="empty-plate" aria-hidden="true"></div><p>No cuisines match "${escapeHtml(q)}".</p></div>`;
            if (window.MosaicUI && typeof window.MosaicUI.hydratePixelArt === "function") {
                window.MosaicUI.hydratePixelArt(cuisinesGrid);
            }
            return;
        }

        cuisinesGrid.innerHTML = filtered
            .map((c, idx) => {
                const isSelected = activeRegion.toLowerCase() === c.name.toLowerCase();
                const diets = [];
                if (c.diet_counts.veg) diets.push(`${c.diet_counts.veg} veg`);
                if (c.diet_counts.vegan) diets.push(`${c.diet_counts.vegan} vegan`);
                if (c.diet_counts.egg) diets.push(`${c.diet_counts.egg} egg`);
                if (c.diet_counts["non-veg"]) diets.push(`${c.diet_counts["non-veg"]} non-veg`);
                const cats = (c.categories || []).map((cat) => `<span class="meta-tag">${escapeHtml(cat)}</span>`).join("");
                const num = String(idx + 1).padStart(2, "0");

                return `
                    <article class="cuisine-card ${isSelected ? "active" : ""}" data-region="${escapeHtml(c.name)}">
                        <span class="mpt-feature-num" aria-hidden="true">${num}</span>
                        <a href="cuisines.php?region=${encodeURIComponent(c.name)}" class="select-cuisine-link" data-region="${escapeHtml(c.name)}" tabindex="-1">
                            <img class="recipe-card-img" src="${escapeHtml(c.image_url)}" alt="${escapeHtml(c.name)} cuisine" loading="lazy">
                        </a>
                        <div class="recipe-card-body">
                            <div class="meta-row">
                                <span class="meta-tag">${c.dish_count} ${c.dish_count === 1 ? "dish" : "dishes"}</span>
                                <span class="meta-tag">Avg ${c.avg_time_min} min</span>
                                ${cats}
                            </div>
                            <h3 class="recipe-card-title">
                                <a href="cuisines.php?region=${encodeURIComponent(c.name)}" class="select-cuisine-link" data-region="${escapeHtml(c.name)}">
                                    ${escapeHtml(c.name)}
                                </a>
                            </h3>
                            <p class="muted-text">Top dish: ${escapeHtml(c.top_dish_title)}</p>
                            <p class="muted-text">${escapeHtml(diets.join(" · "))}</p>
                            <div style="margin-top:auto; padding-top:0.5rem;">
                                <button type="button" class="btn ${isSelected ? "btn-primary" : "btn-secondary"} btn-sm select-cuisine-btn" data-region="${escapeHtml(c.name)}">
                                    ${isSelected ? "Viewing dishes" : "View dishes"}
                                </button>
                            </div>
                        </div>
                    </article>
                `;
            })
            .join("");
    }

    async function loadSelectedCuisineDishes() {
        if (!activeRegion) {
            selectedSection.hidden = true;
            return;
        }
        selectedSection.hidden = false;
        selectedHeading.textContent = `${activeRegion} Dishes`;
        selectedMeta.textContent = "Loading...";
        selectedGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;"><span class="loading-pulse"></span>Loading ${escapeHtml(activeRegion)} recipes...</div>`;

        const params = new URLSearchParams({
            region: activeRegion,
            diet: dietSelect.value,
            category: categorySelect.value,
            sort: sortSelect.value,
            limit: "50",
        });

        try {
            const data = await fetchJson(`api/recipes.php?${params.toString()}`);
            const recipes = data.recipes || [];
            selectedMeta.textContent = `${recipes.length} ${recipes.length === 1 ? "dish" : "dishes"} matching your filters`;

            if (recipes.length === 0) {
                selectedGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;"><div class="pixel-art-stage" data-pixel-art="pan-sizzle" aria-hidden="true"></div><p>No ${escapeHtml(activeRegion)} dishes match those diet/category filters.</p></div>`;
                if (window.MosaicUI && typeof window.MosaicUI.hydratePixelArt === "function") {
                    window.MosaicUI.hydratePixelArt(selectedGrid);
                }
                showNoResultsModal({
                    title: "No matches found",
                    message: `No ${activeRegion} dishes matched your selected diet or category filters.`,
                    onReset: () => {
                        dietSelect.value = "all";
                        categorySelect.value = "all";
                        syncQuickDietChips();
                        loadSelectedCuisineDishes();
                    },
                });
                return;
            }

            selectedGrid.innerHTML = recipes
                .map((r) => {
                    const topTags = (r.dietary_tags || []).filter((t) => t !== r.diet_type).slice(0, 2);
                    const tagBadges = topTags.map((t) => `<span class="meta-tag">${escapeHtml(t)}</span>`).join("");
                    return `
                        <article class="recipe-card">
                            <a href="recipe.php?id=${r.id}" tabindex="-1">
                                <img class="recipe-card-img" src="${escapeHtml(r.image_url)}" alt="${escapeHtml(r.title)}" loading="lazy">
                            </a>
                            <div class="recipe-card-body">
                                <div class="meta-row">
                                    <span class="meta-tag ${dietClass(r.diet_type)}">${escapeHtml(r.diet_type)}</span>
                                    <span class="meta-tag">${escapeHtml(r.category)}</span>
                                    <span class="meta-tag">${r.total_time_min} min</span>
                                    <span class="meta-tag">${r.calories_per_serving} kcal</span>
                                    ${tagBadges}
                                </div>
                                <h3 class="recipe-card-title">
                                    <a href="recipe.php?id=${r.id}">${escapeHtml(r.title)}</a>
                                </h3>
                                <p class="muted-text">${escapeHtml(r.description)}</p>
                            </div>
                        </article>
                    `;
                })
                .join("");
        } catch (err) {
            selectedMeta.textContent = "Error";
            selectedGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;">${escapeHtml(err.message)}</div>`;
        }
    }

    function selectRegion(region) {
        activeRegion = region;
        const url = new URL(window.location.href);
        if (region) url.searchParams.set("region", region);
        else url.searchParams.delete("region");
        window.history.replaceState({}, "", url.toString());
        renderCuisinesGrid();
        loadSelectedCuisineDishes();
        if (region) selectedSection.scrollIntoView({ behavior: "smooth", block: "start" });
    }

    async function init() {
        try {
            const data = await fetchJson("api/cuisines.php");
            allCuisines = data.cuisines || [];
            renderCuisinesGrid();
            if (activeRegion) loadSelectedCuisineDishes();
        } catch (err) {
            cuisinesGrid.innerHTML = `<div class="state-box" style="grid-column:1/-1;">${escapeHtml(err.message)}</div>`;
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

    quickDietBtns.forEach((btn) => {
        btn.addEventListener("click", () => {
            dietSelect.value = btn.getAttribute("data-quick-diet") || "all";
            syncQuickDietChips();
            if (activeRegion) loadSelectedCuisineDishes();
        });
    });

    if (composerForm) {
        composerForm.addEventListener("submit", (e) => {
            e.preventDefault();
            renderCuisinesGrid();
            if (activeRegion) loadSelectedCuisineDishes();
        });
    }

    cuisinesGrid.addEventListener("click", (e) => {
        const trigger = e.target.closest(".select-cuisine-btn, .select-cuisine-link");
        if (!trigger) return;
        e.preventDefault();
        const region = trigger.getAttribute("data-region");
        if (region) selectRegion(region);
    });

    if (clearSelectedBtn) clearSelectedBtn.addEventListener("click", () => selectRegion(""));
    if (searchInput) searchInput.addEventListener("input", renderCuisinesGrid);

    [dietSelect, categorySelect, sortSelect].forEach((sel) => {
        sel.addEventListener("change", () => {
            syncQuickDietChips();
            if (activeRegion) loadSelectedCuisineDishes();
        });
    });

    syncQuickDietChips();
    init();
})();
