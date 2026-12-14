/**
 * Recipe Page Controller:
 * - Dynamic servings scaling
 * - Per-step countdown timers
 * - Full-screen Cooking Mode (Previous / Next + timer + keyboard shortcuts)
 * - Favourite toggle & Share button
 */

(function () {
    const { fetchJson, toast } = window.SRG;

    const appEl = document.getElementById("recipe-app");
    if (!appEl) return;

    const recipeId = Number(appEl.getAttribute("data-recipe-id"));
    const recipeTitle = appEl.getAttribute("data-recipe-title") || "Recipe";
    const baseServings = Math.max(1, Number(appEl.getAttribute("data-base-servings")) || 1);
    const isAuthenticated = appEl.getAttribute("data-authenticated") === "1";
    const steps = JSON.parse(appEl.getAttribute("data-steps") || "[]");

    const servingsInput = document.getElementById("servings-input");
    const servingsMinus = document.getElementById("servings-minus");
    const servingsPlus = document.getElementById("servings-plus");
    const favBtn = document.getElementById("favorite-toggle-btn");
    const favCountText = document.getElementById("fav-count-text");
    const shareBtn = document.getElementById("share-recipe-btn");
    const actionStatus = document.getElementById("recipe-action-status");

    // Cooking Mode elements
    const startCookingBtn = document.getElementById("start-cooking-mode");
    const cookingOverlay = document.getElementById("cooking-overlay");
    const cookingExitBtn = document.getElementById("cooking-exit-btn");
    const cookingStepLabel = document.getElementById("cooking-step-label");
    const cookingStepText = document.getElementById("cooking-step-text");
    const cookingProgressBar = document.getElementById("cooking-progress-bar");
    const cookingPrevBtn = document.getElementById("cooking-prev-btn");
    const cookingNextBtn = document.getElementById("cooking-next-btn");
    const cookingTimerWrap = document.getElementById("cooking-timer-wrap");
    const cookingTimerReadout = document.getElementById("cooking-timer-readout");
    const cookingTimerToggle = document.getElementById("cooking-timer-toggle");
    const cookingTimerReset = document.getElementById("cooking-timer-reset");

    function setStatus(msg, isError = false) {
        if (actionStatus) {
            actionStatus.textContent = msg;
            actionStatus.style.color = isError ? "var(--danger)" : "var(--accent)";
        }
        toast(msg, isError ? "error" : "success");
    }

    function formatQuantity(val) {
        const rounded = Math.round(val * 100) / 100;
        if (Math.abs(rounded - Math.round(rounded)) < 0.01) {
            return String(Math.round(rounded));
        }
        return String(Number(rounded.toFixed(2)));
    }

    function updateServings(target) {
        const clamped = Math.max(1, Math.min(24, Math.round(target)));
        servingsInput.value = String(clamped);
        const factor = clamped / baseServings;
        document.querySelectorAll(".ing-qty").forEach((el) => {
            const baseQty = Number(el.getAttribute("data-base-qty")) || 0;
            const unit = el.getAttribute("data-unit") || "";
            el.textContent = `${formatQuantity(baseQty * factor)} ${unit}`.trim();
        });
    }

    if (servingsInput) {
        servingsInput.addEventListener("input", () => {
            const val = Number(servingsInput.value);
            if (val >= 1) updateServings(val);
        });
        servingsMinus.addEventListener("click", () => updateServings(Number(servingsInput.value) - 1));
        servingsPlus.addEventListener("click", () => updateServings(Number(servingsInput.value) + 1));
    }

    // Timer helpers
    function formatSeconds(totalSeconds) {
        const secs = Math.max(0, Math.floor(totalSeconds));
        const m = Math.floor(secs / 60);
        const s = secs % 60;
        return `${String(m).padStart(2, "0")}:${String(s).padStart(2, "0")}`;
    }

    function playChime() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = "sine";
            osc.frequency.value = 880;
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.55);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.6);
        } catch (_) {
            // Audio optional
        }
    }

    // Inline step timers
    document.querySelectorAll(".step-card .timer-box").forEach((box) => {
        const duration = Number(box.getAttribute("data-duration")) || 0;
        const readout = box.querySelector(".timer-readout");
        const toggleBtn = box.querySelector(".timer-toggle");
        const resetBtn = box.querySelector(".timer-reset");
        let remaining = duration;
        let interval = null;

        function stop() {
            if (interval) {
                clearInterval(interval);
                interval = null;
            }
            toggleBtn.textContent = remaining === 0 ? "Done" : "Start";
        }

        toggleBtn.addEventListener("click", () => {
            if (interval) {
                stop();
                toggleBtn.textContent = "Resume";
                return;
            }
            if (remaining <= 0) remaining = duration;
            toggleBtn.textContent = "Pause";
            interval = setInterval(() => {
                remaining -= 1;
                readout.textContent = formatSeconds(remaining);
                if (remaining <= 0) {
                    stop();
                    playChime();
                    setStatus("Step timer finished.");
                }
            }, 1000);
        });

        resetBtn.addEventListener("click", () => {
            stop();
            remaining = duration;
            readout.textContent = formatSeconds(remaining);
            toggleBtn.textContent = "Start";
        });
    });

    // Cooking Mode
    let cookingIdx = 0;
    let cookingDuration = 0;
    let cookingRemaining = 0;
    let cookingInterval = null;

    function stopCookingTimer() {
        if (cookingInterval) {
            clearInterval(cookingInterval);
            cookingInterval = null;
        }
        if (cookingTimerToggle) {
            cookingTimerToggle.textContent = cookingRemaining === 0 && cookingDuration > 0 ? "Done" : "Start timer";
        }
    }

    function renderCookingStep() {
        stopCookingTimer();
        if (steps.length === 0) return;
        const step = steps[cookingIdx];
        cookingStepLabel.textContent = `Step ${cookingIdx + 1} of ${steps.length}`;
        cookingStepText.textContent = step.instruction || "";
        if (cookingProgressBar) {
            cookingProgressBar.style.transform = `scaleX(${(cookingIdx + 1) / Math.max(1, steps.length)})`;
        }

        cookingPrevBtn.disabled = cookingIdx === 0;
        cookingNextBtn.textContent = cookingIdx === steps.length - 1 ? "Finish" : "Next";

        const secs = Number(step.timer_seconds || 0);
        if (secs > 0) {
            cookingDuration = secs;
            cookingRemaining = secs;
            cookingTimerReadout.textContent = formatSeconds(secs);
            cookingTimerToggle.textContent = "Start timer";
            cookingTimerWrap.hidden = false;
        } else {
            cookingDuration = 0;
            cookingRemaining = 0;
            cookingTimerWrap.hidden = true;
        }
    }

    function openCookingMode() {
        if (steps.length === 0) return;
        cookingIdx = 0;
        renderCookingStep();
        cookingOverlay.hidden = false;
        document.body.style.overflow = "hidden";
        cookingExitBtn.focus();
    }

    function closeCookingMode() {
        stopCookingTimer();
        cookingOverlay.hidden = true;
        document.body.style.overflow = "";
        if (startCookingBtn) startCookingBtn.focus();
    }

    if (startCookingBtn && cookingOverlay) {
        startCookingBtn.addEventListener("click", openCookingMode);
        cookingExitBtn.addEventListener("click", closeCookingMode);

        cookingPrevBtn.addEventListener("click", () => {
            if (cookingIdx > 0) {
                cookingIdx -= 1;
                renderCookingStep();
            }
        });

        cookingNextBtn.addEventListener("click", () => {
            if (cookingIdx < steps.length - 1) {
                cookingIdx += 1;
                renderCookingStep();
            } else {
                closeCookingMode();
            }
        });

        cookingTimerToggle.addEventListener("click", () => {
            if (cookingInterval) {
                stopCookingTimer();
                cookingTimerToggle.textContent = "Resume";
                return;
            }
            if (cookingRemaining <= 0) cookingRemaining = cookingDuration;
            cookingTimerToggle.textContent = "Pause";
            cookingInterval = setInterval(() => {
                cookingRemaining -= 1;
                cookingTimerReadout.textContent = formatSeconds(cookingRemaining);
                if (cookingRemaining <= 0) {
                    stopCookingTimer();
                    playChime();
                }
            }, 1000);
        });

        cookingTimerReset.addEventListener("click", () => {
            stopCookingTimer();
            cookingRemaining = cookingDuration;
            cookingTimerReadout.textContent = formatSeconds(cookingRemaining);
        });

        document.addEventListener("keydown", (e) => {
            if (cookingOverlay.hidden) return;
            if (e.key === "Escape") {
                closeCookingMode();
            } else if (e.key === "ArrowRight") {
                cookingNextBtn.click();
            } else if (e.key === "ArrowLeft" && cookingIdx > 0) {
                cookingPrevBtn.click();
            }
        });
    }

    // Favourite toggle
    if (favBtn) {
        favBtn.addEventListener("click", async () => {
            if (!isAuthenticated) {
                window.location.href = `login.php?next=${encodeURIComponent(`recipe.php?id=${recipeId}`)}`;
                return;
            }
            try {
                const data = await fetchJson("api/favorites.php", {
                    method: "POST",
                    body: JSON.stringify({ recipe_id: recipeId, action: "toggle" }),
                });
                const isFav = Boolean(data.is_favorite);
                favBtn.setAttribute("aria-pressed", isFav ? "true" : "false");
                favBtn.classList.toggle("btn-primary", isFav);
                favBtn.classList.toggle("btn-secondary", !isFav);
                const labelSpan = favBtn.querySelector("span:last-child");
                if (labelSpan) {
                    labelSpan.innerHTML = `${isFav ? "Favourited" : "Save to Favourites"} (<span id="fav-count-text">${data.favorites_count}</span>)`;
                }
                setStatus(isFav ? "Saved to your favourites." : "Removed from favourites.");
            } catch (err) {
                setStatus(err.message, true);
            }
        });
    }

    // Share button
    if (shareBtn) {
        shareBtn.addEventListener("click", async () => {
            const url = window.location.href;
            if (navigator.share) {
                try {
                    await navigator.share({ title: recipeTitle, url });
                    setStatus("Recipe link shared.");
                    return;
                } catch (_) {
                    // user canceled or fallback to clipboard
                }
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                try {
                    await navigator.clipboard.writeText(url);
                    setStatus("Recipe link copied to clipboard.");
                    return;
                } catch (_) {
                    // fallback below
                }
            }
            setStatus(`Copy this link: ${url}`);
        });
    }
})();
