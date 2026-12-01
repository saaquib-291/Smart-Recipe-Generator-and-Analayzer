/**
 * Smart Recipe Generator & Analyzer — Frontend Controller
 */

const state = {
    recipes: [],
    ingredients: [],
    filters: {
        q: "",
        cuisine: "all",
        diet: "all",
        difficulty: "all",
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

async function fetchJson(url) {
    const response = await fetch(url);
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }
    return response.json();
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
    } catch (err) {
        els.ingredientChips.innerHTML = `<p class="muted-text">Could not load ingredients.</p>`;
    }
}

async function loadRecipes(populateCuisines = false) {
    const params = new URLSearchParams();
    if (state.filters.q) params.set("q", state.filters.q);
    if (state.filters.cuisine !== "all") params.set("cuisine", state.filters.cuisine);
    if (state.filters.diet !== "all") params.set("diet", state.filters.diet);
    if (state.filters.difficulty !== "all") params.set("difficulty", state.filters.difficulty);

    try {
        const data = await fetchJson(`api/recipes.php?${params.toString()}`);
        state.recipes = data.recipes || [];

        if (populateCuisines && Array.isArray(data.cuisines)) {
            const options = ['<option value="all">All Cuisines</option>'].concat(
                data.cuisines.map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`)
            );
            els.filterCuisine.innerHTML = options.join("");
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

function openRecipeModal(recipeId) {
    const recipe = state.recipes.find((r) => r.id === Number(recipeId));
    if (!recipe) return;

    const ingredientsHtml = recipe.ingredients
        .map((ing) => {
            const opt = ing.is_optional ? " (optional)" : "";
            return `<li><span>${escapeHtml(ing.name)}${opt}</span><span>${ing.quantity} ${escapeHtml(ing.unit)}</span></li>`;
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
    `;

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
        if (card) openRecipeModal(card.dataset.recipeId);
    });

    els.recipeGrid.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
            const card = e.target.closest(".recipe-card");
            if (card) {
                e.preventDefault();
                openRecipeModal(card.dataset.recipeId);
            }
        }
    });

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

    document.querySelectorAll(".switch-to-catalog").forEach((btn) => {
        btn.addEventListener("click", () => switchView("catalog"));
    });
}

async function init() {
    bindEvents();
    await Promise.all([loadHealth(), loadIngredients(), loadRecipes(true)]);
}

init();
