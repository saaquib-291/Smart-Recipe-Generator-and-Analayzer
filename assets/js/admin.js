/**
 * Admin Management Controller:
 * - Recipes CRUD (with dynamic ingredient & step rows)
 * - Ingredients CRUD
 * - Individual Recipe Steps CRUD
 */

(function () {
    const { escapeHtml, fetchJson, toast } = window.SRG;

    const app = document.getElementById("admin-app");
    if (!app) return;

    const feedback = document.getElementById("admin-feedback");
    const tabs = document.querySelectorAll(".admin-tab");
    const panels = {
        recipes: document.getElementById("tab-panel-recipes"),
        ingredients: document.getElementById("tab-panel-ingredients"),
        steps: document.getElementById("tab-panel-steps"),
    };

    let recipes = [];
    let ingredients = [];

    function setFeedback(msg, isError = false) {
        if (feedback) {
            feedback.textContent = msg;
            feedback.style.color = isError ? "var(--danger)" : "var(--accent)";
        }
        toast(msg, isError ? "error" : "success");
    }

    function switchTab(name) {
        tabs.forEach((btn) => {
            const active = btn.getAttribute("data-tab") === name;
            btn.classList.toggle("btn-primary", active);
            btn.classList.toggle("btn-secondary", !active);
            btn.setAttribute("aria-selected", active ? "true" : "false");
        });
        Object.keys(panels).forEach((k) => {
            panels[k].hidden = k !== name;
        });
    }

    tabs.forEach((btn) => {
        btn.addEventListener("click", () => switchTab(btn.getAttribute("data-tab")));
    });

    // Dynamic ingredient & step rows for Recipe form
    const recIngRows = document.getElementById("rec-ingredients-rows");
    const recStepsRows = document.getElementById("rec-steps-rows");

    function buildIngredientOptions(selectedId = 0) {
        return ingredients
            .map((ing) => `<option value="${ing.id}" ${Number(ing.id) === Number(selectedId) ? "selected" : ""}>${escapeHtml(ing.name)}</option>`)
            .join("");
    }

    function addRecipeIngredientRow(data = {}) {
        const row = document.createElement("div");
        row.className = "rec-ing-row";
        row.style.cssText = "display:grid; grid-template-columns:1.5fr 0.7fr 0.7fr auto; gap:0.4rem; align-items:center;";
        row.innerHTML = `
            <select class="ri-id">${buildIngredientOptions(data.ingredient_id || 0)}</select>
            <input type="number" step="0.01" min="0.01" class="ri-qty" value="${escapeHtml(data.quantity ?? 1)}" placeholder="Qty">
            <input type="text" class="ri-unit" value="${escapeHtml(data.unit ?? "g")}" placeholder="Unit">
            <button type="button" class="btn btn-danger btn-sm remove-row-btn">&times;</button>
        `;
        row.querySelector(".remove-row-btn").addEventListener("click", () => row.remove());
        recIngRows.appendChild(row);
    }

    function addRecipeStepRow(data = {}) {
        const row = document.createElement("div");
        row.className = "rec-step-row";
        row.style.cssText = "display:grid; grid-template-columns:1.8fr 0.8fr auto; gap:0.4rem; align-items:center;";
        row.innerHTML = `
            <input type="text" class="rs-text" value="${escapeHtml(data.instruction ?? "")}" placeholder="Step instruction">
            <input type="number" min="0" class="rs-timer" value="${escapeHtml(data.timer_seconds ?? "")}" placeholder="Timer (sec)">
            <button type="button" class="btn btn-danger btn-sm remove-row-btn">&times;</button>
        `;
        row.querySelector(".remove-row-btn").addEventListener("click", () => row.remove());
        recStepsRows.appendChild(row);
    }

    document.getElementById("add-rec-ing-row").addEventListener("click", () => addRecipeIngredientRow());
    document.getElementById("add-rec-step-row").addEventListener("click", () => addRecipeStepRow());

    function resetRecipeForm() {
        document.getElementById("recipe-form-title").textContent = "Add Recipe";
        document.getElementById("rec-id").value = "0";
        document.getElementById("admin-recipe-form").reset();
        recIngRows.innerHTML = "";
        recStepsRows.innerHTML = "";
        if (ingredients.length > 0) addRecipeIngredientRow();
        addRecipeStepRow();
    }

    function resetIngForm() {
        document.getElementById("ing-form-title").textContent = "Add Ingredient";
        document.getElementById("ing-id").value = "0";
        document.getElementById("admin-ing-form").reset();
    }

    function resetStepForm() {
        document.getElementById("step-id").value = "0";
        document.getElementById("step-instruction").value = "";
        document.getElementById("step-timer").value = "";
    }

    document.getElementById("reset-recipe-form").addEventListener("click", resetRecipeForm);
    document.getElementById("reset-ing-form").addEventListener("click", resetIngForm);
    document.getElementById("reset-step-form").addEventListener("click", resetStepForm);

    function renderRecipesTable() {
        const tbody = document.getElementById("admin-recipes-tbody");
        if (recipes.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="muted-text">No recipes found.</td></tr>`;
            return;
        }
        tbody.innerHTML = recipes
            .map(
                (r) => `
                <tr>
                    <td>
                        <strong><a href="recipe.php?id=${r.id}">${escapeHtml(r.title)}</a></strong>
                        <div class="muted-text">${escapeHtml(r.region)} · ${escapeHtml(r.diet_type)}</div>
                    </td>
                    <td class="muted-text">${r.total_time_min} min · ${escapeHtml(r.difficulty)}<br>${(r.steps || []).length} steps</td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm edit-rec-btn" data-id="${r.id}">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm del-rec-btn" data-id="${r.id}">Delete</button>
                    </td>
                </tr>
            `
            )
            .join("");
    }

    function renderIngredientsTable() {
        const tbody = document.getElementById("admin-ings-tbody");
        if (ingredients.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="muted-text">No ingredients found.</td></tr>`;
            return;
        }
        tbody.innerHTML = ingredients
            .map(
                (i) => `
                <tr>
                    <td><strong>${escapeHtml(i.name)}</strong></td>
                    <td class="muted-text">${escapeHtml(i.category)}${i.is_staple ? " · Staple" : ""}</td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm edit-ing-btn" data-id="${i.id}">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm del-ing-btn" data-id="${i.id}">Delete</button>
                    </td>
                </tr>
            `
            )
            .join("");
    }

    function renderStepsTab() {
        const select = document.getElementById("steps-recipe-select");
        const prevVal = select.value;
        select.innerHTML = recipes
            .map((r) => `<option value="${r.id}">${escapeHtml(r.title)}</option>`)
            .join("");
        if (prevVal && recipes.some((r) => String(r.id) === prevVal)) {
            select.value = prevVal;
        }
        renderSelectedRecipeSteps();
    }

    function renderSelectedRecipeSteps() {
        const select = document.getElementById("steps-recipe-select");
        const tbody = document.getElementById("admin-steps-tbody");
        const recipe = recipes.find((r) => String(r.id) === select.value);
        if (!recipe || !recipe.steps || recipe.steps.length === 0) {
            tbody.innerHTML = `<tr><td colspan="4" class="muted-text">No steps for this recipe yet.</td></tr>`;
            return;
        }
        tbody.innerHTML = recipe.steps
            .map(
                (st) => `
                <tr>
                    <td>${st.step_number}</td>
                    <td>${escapeHtml(st.instruction)}</td>
                    <td class="muted-text">${st.timer_seconds ? `${st.timer_seconds}s` : "-"}</td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm edit-step-btn" data-id="${st.id}" data-num="${st.step_number}">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm del-step-btn" data-id="${st.id}">Delete</button>
                    </td>
                </tr>
            `
            )
            .join("");
    }

    document.getElementById("steps-recipe-select").addEventListener("change", () => {
        resetStepForm();
        renderSelectedRecipeSteps();
    });

    async function loadAdminData() {
        try {
            const data = await fetchJson("api/admin.php");
            recipes = data.recipes || [];
            ingredients = data.ingredients || [];
            renderRecipesTable();
            renderIngredientsTable();
            renderStepsTab();
            if (recIngRows.children.length === 0) resetRecipeForm();
        } catch (err) {
            setFeedback(err.message, true);
        }
    }

    // Recipe Submit
    document.getElementById("admin-recipe-form").addEventListener("submit", async (e) => {
        e.preventDefault();
        const ingPayload = Array.from(recIngRows.querySelectorAll(".rec-ing-row")).map((row) => ({
            ingredient_id: Number(row.querySelector(".ri-id").value),
            quantity: Number(row.querySelector(".ri-qty").value) || 1,
            unit: row.querySelector(".ri-unit").value.trim() || "g",
            grams_approx: 100,
            is_optional: false,
        }));
        const stepPayload = Array.from(recStepsRows.querySelectorAll(".rec-step-row"))
            .map((row) => ({
                instruction: row.querySelector(".rs-text").value.trim(),
                timer_seconds: row.querySelector(".rs-timer").value.trim(),
            }))
            .filter((s) => s.instruction !== "");

        const payload = {
            resource: "recipe",
            id: Number(document.getElementById("rec-id").value),
            title: document.getElementById("rec-title").value.trim(),
            description: document.getElementById("rec-desc").value.trim(),
            region: document.getElementById("rec-region").value.trim(),
            category: document.getElementById("rec-category").value.trim(),
            diet_type: document.getElementById("rec-diet").value,
            difficulty: document.getElementById("rec-difficulty").value,
            servings: Number(document.getElementById("rec-servings").value),
            prep_time_min: Number(document.getElementById("rec-prep").value),
            cook_time_min: Number(document.getElementById("rec-cook").value),
            image_url: document.getElementById("rec-image").value.trim(),
            ingredients: ingPayload,
            steps: stepPayload,
        };

        try {
            const res = await fetchJson("api/admin.php", { method: "POST", body: JSON.stringify(payload) });
            setFeedback(res.message || "Recipe saved.");
            resetRecipeForm();
            await loadAdminData();
        } catch (err) {
            setFeedback(err.message, true);
        }
    });

    // Recipe Edit/Delete clicks
    document.getElementById("admin-recipes-tbody").addEventListener("click", async (e) => {
        const editBtn = e.target.closest(".edit-rec-btn");
        if (editBtn) {
            const id = Number(editBtn.getAttribute("data-id"));
            const rec = recipes.find((r) => r.id === id);
            if (!rec) return;
            document.getElementById("recipe-form-title").textContent = `Edit Recipe: ${rec.title}`;
            document.getElementById("rec-id").value = String(rec.id);
            document.getElementById("rec-title").value = rec.title;
            document.getElementById("rec-desc").value = rec.description;
            document.getElementById("rec-region").value = rec.region;
            document.getElementById("rec-category").value = rec.category;
            document.getElementById("rec-diet").value = rec.diet_type;
            document.getElementById("rec-difficulty").value = rec.difficulty;
            document.getElementById("rec-servings").value = String(rec.servings);
            document.getElementById("rec-prep").value = String(rec.prep_time_min);
            document.getElementById("rec-cook").value = String(rec.cook_time_min);
            document.getElementById("rec-image").value = rec.image_url || "";
            recIngRows.innerHTML = "";
            (rec.ingredients || []).forEach((ing) => addRecipeIngredientRow(ing));
            recStepsRows.innerHTML = "";
            (rec.steps || []).forEach((st) => addRecipeStepRow(st));
            window.scrollTo({ top: 0, behavior: "smooth" });
            return;
        }

        const delBtn = e.target.closest(".del-rec-btn");
        if (delBtn) {
            const id = Number(delBtn.getAttribute("data-id"));
            if (!confirm("Delete this recipe?")) return;
            try {
                const res = await fetchJson(`api/admin.php?resource=recipe&id=${id}`, { method: "DELETE" });
                setFeedback(res.message || "Recipe deleted.");
                await loadAdminData();
            } catch (err) {
                setFeedback(err.message, true);
            }
        }
    });

    // Ingredient Submit
    document.getElementById("admin-ing-form").addEventListener("submit", async (e) => {
        e.preventDefault();
        const payload = {
            resource: "ingredient",
            id: Number(document.getElementById("ing-id").value),
            name: document.getElementById("ing-name").value.trim(),
            category: document.getElementById("ing-category").value.trim(),
            dietary_flag: document.getElementById("ing-diet").value,
            allergen: document.getElementById("ing-allergen").value.trim(),
            is_staple: document.getElementById("ing-staple").checked,
            aliases: document.getElementById("ing-aliases").value,
            substitutes: document.getElementById("ing-subs").value,
            calories_per_100g: Number(document.getElementById("ing-kcal").value) || 0,
            protein_per_100g: Number(document.getElementById("ing-protein").value) || 0,
            carbs_per_100g: Number(document.getElementById("ing-carbs").value) || 0,
            fat_per_100g: Number(document.getElementById("ing-fat").value) || 0,
        };

        try {
            const res = await fetchJson("api/admin.php", { method: "POST", body: JSON.stringify(payload) });
            setFeedback(res.message || "Ingredient saved.");
            resetIngForm();
            await loadAdminData();
        } catch (err) {
            setFeedback(err.message, true);
        }
    });

    document.getElementById("admin-ings-tbody").addEventListener("click", async (e) => {
        const editBtn = e.target.closest(".edit-ing-btn");
        if (editBtn) {
            const id = Number(editBtn.getAttribute("data-id"));
            const ing = ingredients.find((i) => i.id === id);
            if (!ing) return;
            document.getElementById("ing-form-title").textContent = `Edit Ingredient: ${ing.name}`;
            document.getElementById("ing-id").value = String(ing.id);
            document.getElementById("ing-name").value = ing.name;
            document.getElementById("ing-category").value = ing.category;
            document.getElementById("ing-diet").value = ing.dietary_flag;
            document.getElementById("ing-allergen").value = ing.allergen || "";
            document.getElementById("ing-staple").checked = Boolean(ing.is_staple);
            document.getElementById("ing-aliases").value = (ing.aliases || []).join(", ");
            document.getElementById("ing-subs").value = (ing.substitutes || []).join(", ");
            document.getElementById("ing-kcal").value = String(ing.calories_per_100g);
            document.getElementById("ing-protein").value = String(ing.protein_per_100g);
            document.getElementById("ing-carbs").value = String(ing.carbs_per_100g);
            document.getElementById("ing-fat").value = String(ing.fat_per_100g);
            return;
        }

        const delBtn = e.target.closest(".del-ing-btn");
        if (delBtn) {
            const id = Number(delBtn.getAttribute("data-id"));
            if (!confirm("Delete this ingredient?")) return;
            try {
                const res = await fetchJson(`api/admin.php?resource=ingredient&id=${id}`, { method: "DELETE" });
                setFeedback(res.message || "Ingredient deleted.");
                await loadAdminData();
            } catch (err) {
                setFeedback(err.message, true);
            }
        }
    });

    // Individual Step Submit
    document.getElementById("admin-step-form").addEventListener("submit", async (e) => {
        e.preventDefault();
        const select = document.getElementById("steps-recipe-select");
        const stepId = Number(document.getElementById("step-id").value);
        const recipe = recipes.find((r) => String(r.id) === select.value);
        const existingStep = recipe && recipe.steps ? recipe.steps.find((s) => s.id === stepId) : null;

        const payload = {
            resource: "step",
            id: stepId,
            recipe_id: Number(select.value),
            step_number: existingStep ? existingStep.step_number : 1,
            instruction: document.getElementById("step-instruction").value.trim(),
            timer_seconds: document.getElementById("step-timer").value.trim(),
        };

        try {
            const res = await fetchJson("api/admin.php", { method: "POST", body: JSON.stringify(payload) });
            setFeedback(res.message || "Step saved.");
            resetStepForm();
            await loadAdminData();
        } catch (err) {
            setFeedback(err.message, true);
        }
    });

    document.getElementById("admin-steps-tbody").addEventListener("click", async (e) => {
        const select = document.getElementById("steps-recipe-select");
        const recipe = recipes.find((r) => String(r.id) === select.value);
        const editBtn = e.target.closest(".edit-step-btn");
        if (editBtn && recipe) {
            const id = Number(editBtn.getAttribute("data-id"));
            const step = (recipe.steps || []).find((s) => s.id === id);
            if (!step) return;
            document.getElementById("step-id").value = String(step.id);
            document.getElementById("step-instruction").value = step.instruction;
            document.getElementById("step-timer").value = step.timer_seconds || "";
            return;
        }

        const delBtn = e.target.closest(".del-step-btn");
        if (delBtn) {
            const id = Number(delBtn.getAttribute("data-id"));
            if (!confirm("Delete this step?")) return;
            try {
                const res = await fetchJson(`api/admin.php?resource=step&id=${id}`, { method: "DELETE" });
                setFeedback(res.message || "Step deleted.");
                await loadAdminData();
            } catch (err) {
                setFeedback(err.message, true);
            }
        }
    });

    loadAdminData();
})();
