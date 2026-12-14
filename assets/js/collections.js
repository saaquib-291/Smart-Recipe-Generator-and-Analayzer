/**
 * History & Favourites Progressive Enhancement Controller
 */

(function () {
    const { fetchJson, toast } = window.SRG;
    const app = document.getElementById("collections-app");
    if (!app) return;

    const kind = app.getAttribute("data-collection");
    const grid = document.getElementById("collection-grid");
    const clearForm = document.getElementById("clear-history-form");

    function showEmptyIfNeeded() {
        if (!grid) return;
        const remaining = grid.querySelectorAll(".recipe-card").length;
        if (remaining > 0) return;
        grid.className = "";
        if (clearForm) clearForm.hidden = true;
        grid.innerHTML = kind === "history"
            ? `<div class="state-box"><div class="pixel-art-stage" data-pixel-art="dog-wag" aria-hidden="true"></div><p>No viewing history yet. Open any dish from Home to see it appear here.</p><p style="margin-top:1rem;"><a href="index.php" class="btn btn-primary">Explore dishes</a></p></div>`
            : `<div class="state-box"><div class="pixel-art-stage" data-pixel-art="heart-bowl" aria-hidden="true"></div><p>You have not saved any favourite recipes yet.</p><p style="margin-top:1rem;"><a href="index.php" class="btn btn-primary">Browse recipes</a></p></div>`;
        if (window.MosaicUI && typeof window.MosaicUI.hydratePixelArt === "function") {
            window.MosaicUI.hydratePixelArt(grid);
        }
    }

    if (clearForm) {
        clearForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                await fetchJson("api/history.php", {
                    method: "DELETE",
                    body: JSON.stringify({ clear_all: true }),
                });
                grid.innerHTML = "";
                showEmptyIfNeeded();
                toast("Viewing history cleared.", "success");
            } catch (err) {
                toast(err.message, "error");
            }
        });
    }

    if (grid) {
        grid.addEventListener("submit", async (e) => {
            const form = e.target.closest(".remove-item-form");
            if (!form) return;
            e.preventDefault();
            const card = form.closest(".recipe-card");
            const idInput = form.querySelector('input[name="recipe_id"]');
            const recipeId = idInput ? Number(idInput.value) : 0;
            if (!recipeId) return;

            const endpoint = kind === "history" ? "api/history.php" : "api/favorites.php";
            try {
                await fetchJson(endpoint, {
                    method: "DELETE",
                    body: JSON.stringify({ recipe_id: recipeId }),
                });
                if (card) card.remove();
                showEmptyIfNeeded();
                toast(kind === "history" ? "Removed from history." : "Removed from favourites.", "info");
            } catch (err) {
                toast(err.message, "error");
            }
        });
    }
})();
