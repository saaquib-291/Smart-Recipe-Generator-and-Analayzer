/**
 * Profile Page Controller:
 * - Save name & default diet preference
 * - Autocomplete canonical ingredients (deduplicated across aliases)
 * - Grouped category list with add/remove
 */

(function () {
    const { escapeHtml, fetchJson, toast } = window.SRG;

    const profileForm = document.getElementById("profile-form");
    const profileStatus = document.getElementById("profile-status");
    const addForm = document.getElementById("add-ingredient-form");
    const searchInput = document.getElementById("ingredient-search");
    const suggestionsEl = document.getElementById("ingredient-suggestions");
    const feedbackEl = document.getElementById("pantry-feedback");
    const groupsEl = document.getElementById("saved-ingredients-groups");
    const countTag = document.getElementById("saved-count-tag");

    let catalog = [];
    let currentSuggestions = [];
    let activeIdx = -1;

    function setFeedback(message, isError = false) {
        if (feedbackEl) {
            feedbackEl.textContent = message;
            feedbackEl.style.color = isError ? "var(--danger)" : "var(--accent)";
        }
        toast(message, isError ? "error" : "success");
    }

    function renderSavedGroups(items) {
        if (!groupsEl || !countTag) return;
        countTag.textContent = `${items.length} saved`;

        if (items.length === 0) {
            groupsEl.innerHTML = `
                <div class="profile-empty-plain">
                    <div class="pixel-art-stage" data-pixel-art="pantry-crate" aria-hidden="true"></div>
                    <p class="profile-empty-note muted-text">
                        No ingredients saved yet. Search above to add ingredients from your kitchen.
                    </p>
                </div>
            `;
            if (window.MosaicUI && typeof window.MosaicUI.hydratePixelArt === "function") {
                window.MosaicUI.hydratePixelArt(groupsEl);
            }
            return;
        }

        const groups = {};
        items.forEach((item) => {
            const cat = item.category || "Other";
            if (!groups[cat]) groups[cat] = [];
            groups[cat].push(item);
        });

        groupsEl.innerHTML = Object.keys(groups)
            .sort()
            .map((cat) => {
                const chips = groups[cat]
                    .map(
                        (it) => `
                        <span class="saved-chip" data-ingredient-id="${it.id}">
                            <span>${escapeHtml(it.name)}</span>
                            <button type="button" class="remove-ing-btn" data-id="${it.id}" aria-label="Remove ${escapeHtml(it.name)}">&times;</button>
                        </span>
                    `
                    )
                    .join("");
                return `
                    <div class="category-group">
                        <div class="category-title">${escapeHtml(cat)}</div>
                        <div class="chip-group">${chips}</div>
                    </div>
                `;
            })
            .join("");
    }

    async function loadCatalog() {
        try {
            const data = await fetchJson("api/ingredients.php");
            catalog = data.ingredients || [];
        } catch (err) {
            setFeedback(err.message, true);
        }
    }

    function findSuggestions(query) {
        const q = query.trim().toLowerCase();
        if (!q) return [];
        const results = [];
        for (const item of catalog) {
            const nameLower = item.name.toLowerCase();
            const catLower = (item.category || "").toLowerCase();
            const aliases = Array.isArray(item.aliases) ? item.aliases : [];
            const matchedAlias = aliases.find((a) => String(a).toLowerCase().includes(q));

            if (nameLower.includes(q) || catLower.includes(q) || matchedAlias) {
                results.push({
                    item,
                    matchedAlias: nameLower.includes(q) ? null : matchedAlias || null,
                    exact: nameLower === q || aliases.some((a) => String(a).toLowerCase() === q),
                });
            }
        }
        results.sort((a, b) => Number(b.exact) - Number(a.exact) || a.item.name.localeCompare(b.item.name));
        return results.slice(0, 10);
    }

    function hideSuggestions() {
        if (!suggestionsEl || !searchInput) return;
        suggestionsEl.hidden = true;
        suggestionsEl.innerHTML = "";
        searchInput.setAttribute("aria-expanded", "false");
        activeIdx = -1;
    }

    function renderSuggestions(list) {
        currentSuggestions = list;
        activeIdx = -1;
        if (!suggestionsEl || !searchInput) return;

        if (list.length === 0) {
            if (searchInput.value.trim().length > 0) {
                suggestionsEl.innerHTML = `<div class="muted-text" style="padding:0.75rem;">No matching ingredient found in catalog.</div>`;
                suggestionsEl.hidden = false;
                searchInput.setAttribute("aria-expanded", "true");
            } else {
                hideSuggestions();
            }
            return;
        }

        suggestionsEl.innerHTML = list
            .map(({ item, matchedAlias }, idx) => {
                const sub = matchedAlias
                    ? `${escapeHtml(item.category)} · matches "${escapeHtml(matchedAlias)}"`
                    : escapeHtml(item.category);
                return `
                    <button type="button" class="suggestion-item" role="option" data-index="${idx}" data-id="${item.id}">
                        <span><strong>${escapeHtml(item.name)}</strong></span>
                        <span class="muted-text">${sub}</span>
                    </button>
                `;
            })
            .join("");
        suggestionsEl.hidden = false;
        searchInput.setAttribute("aria-expanded", "true");
    }

    async function addIngredient(payload) {
        try {
            const data = await fetchJson("api/user_ingredients.php", {
                method: "POST",
                body: JSON.stringify(payload),
            });
            renderSavedGroups(data.ingredients || []);
            setFeedback(data.message || "Updated pantry.");
            if (searchInput) searchInput.value = "";
            hideSuggestions();
        } catch (err) {
            setFeedback(err.message, true);
        }
    }

    async function removeIngredient(ingredientId) {
        try {
            const data = await fetchJson("api/user_ingredients.php", {
                method: "DELETE",
                body: JSON.stringify({ ingredient_id: ingredientId }),
            });
            renderSavedGroups(data.ingredients || []);
            setFeedback(data.message || "Ingredient removed.");
        } catch (err) {
            setFeedback(err.message, true);
        }
    }

    if (profileForm) {
        const nameInput = document.getElementById("profile-name");
        const dietSelect = document.getElementById("profile-diet");
        let lastSavedName = nameInput ? nameInput.value.trim() : "";
        let lastSavedDiet = dietSelect ? dietSelect.value : "all";
        let saveTimer = null;

        async function saveProfileNow(showToastOnSuccess = true) {
            if (!nameInput || !dietSelect) return;
            const name = nameInput.value.trim();
            const diet = dietSelect.value;

            if (name.length < 2 || name.length > 80) {
                if (profileStatus) {
                    profileStatus.textContent = "Name must be 2 to 80 characters";
                    profileStatus.style.color = "var(--danger)";
                }
                return;
            }
            if (name === lastSavedName && diet === lastSavedDiet) {
                return;
            }

            if (profileStatus) {
                profileStatus.textContent = "Saving...";
                profileStatus.style.color = "var(--text-muted)";
            }

            try {
                const data = await fetchJson("api/profile.php", {
                    method: "POST",
                    body: JSON.stringify({ name, diet_preference: diet }),
                });
                lastSavedName = name;
                lastSavedDiet = diet;
                if (profileStatus) {
                    profileStatus.textContent = "Saved";
                    profileStatus.style.color = "var(--accent)";
                }
                if (showToastOnSuccess) {
                    toast(data.message || "Preferences saved.", "success");
                }
            } catch (err) {
                if (profileStatus) {
                    profileStatus.textContent = err.message;
                    profileStatus.style.color = "var(--danger)";
                }
                toast(err.message, "error");
            }
        }

        if (nameInput) {
            nameInput.addEventListener("input", () => {
                if (saveTimer) clearTimeout(saveTimer);
                if (profileStatus) {
                    profileStatus.textContent = "Editing...";
                    profileStatus.style.color = "var(--text-muted)";
                }
                saveTimer = setTimeout(() => {
                    saveProfileNow(true);
                }, 480);
            });
        }

        if (dietSelect) {
            dietSelect.addEventListener("change", () => {
                if (saveTimer) clearTimeout(saveTimer);
                saveProfileNow(true);
            });
        }

        profileForm.addEventListener("submit", function (e) {
            e.preventDefault();
            if (saveTimer) clearTimeout(saveTimer);
            saveProfileNow(true);
        });
    }

    if (searchInput) {
        searchInput.addEventListener("input", function () {
            renderSuggestions(findSuggestions(searchInput.value));
        });

        searchInput.addEventListener("keydown", function (e) {
            if (suggestionsEl.hidden || currentSuggestions.length === 0) return;
            const buttons = suggestionsEl.querySelectorAll(".suggestion-item");
            if (e.key === "ArrowDown") {
                e.preventDefault();
                activeIdx = (activeIdx + 1) % buttons.length;
            } else if (e.key === "ArrowUp") {
                e.preventDefault();
                activeIdx = (activeIdx - 1 + buttons.length) % buttons.length;
            } else if (e.key === "Enter" && activeIdx >= 0) {
                e.preventDefault();
                const chosen = currentSuggestions[activeIdx];
                if (chosen) addIngredient({ ingredient_id: chosen.item.id });
                return;
            } else if (e.key === "Escape") {
                hideSuggestions();
                return;
            } else {
                return;
            }
            buttons.forEach((b, i) => b.classList.toggle("active", i === activeIdx));
        });
    }

    if (suggestionsEl) {
        suggestionsEl.addEventListener("click", function (e) {
            const btn = e.target.closest(".suggestion-item");
            if (!btn) return;
            const id = Number(btn.getAttribute("data-id"));
            if (id > 0) addIngredient({ ingredient_id: id });
        });
    }

    if (addForm) {
        addForm.addEventListener("submit", function (e) {
            e.preventDefault();
            const raw = searchInput.value.trim();
            if (!raw) return;
            if (activeIdx >= 0 && currentSuggestions[activeIdx]) {
                addIngredient({ ingredient_id: currentSuggestions[activeIdx].item.id });
                return;
            }
            addIngredient({ name: raw });
        });
    }

    if (groupsEl) {
        groupsEl.addEventListener("click", function (e) {
            const btn = e.target.closest(".remove-ing-btn");
            if (!btn) return;
            const id = Number(btn.getAttribute("data-id"));
            if (id > 0) removeIngredient(id);
        });
    }

    document.addEventListener("click", function (e) {
        if (suggestionsEl && !suggestionsEl.hidden && e.target !== searchInput && !suggestionsEl.contains(e.target)) {
            hideSuggestions();
        }
    });

    loadCatalog();
})();
