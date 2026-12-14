/**
 * Floating navigation dropdown, back button, theme/accent switcher, toast notifications, and CSRF helper.
 */

(function () {
    const toggle = document.getElementById("profile-menu-toggle");
    const dropdown = document.getElementById("profile-dropdown");
    const backBtn = document.getElementById("floating-back-btn");

    function closeDropdown() {
        if (!toggle || !dropdown) return;
        dropdown.hidden = true;
        toggle.setAttribute("aria-expanded", "false");
    }

    function openDropdown() {
        if (!toggle || !dropdown) return;
        dropdown.hidden = false;
        toggle.setAttribute("aria-expanded", "true");
    }

    if (toggle && dropdown) {
        toggle.addEventListener("click", function (e) {
            e.stopPropagation();
            if (dropdown.hidden) {
                openDropdown();
            } else {
                closeDropdown();
            }
        });

        document.addEventListener("click", function (e) {
            if (!dropdown.hidden && !dropdown.contains(e.target) && !toggle.contains(e.target)) {
                closeDropdown();
            }
        });

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && !dropdown.hidden) {
                closeDropdown();
                toggle.focus();
            }
        });
    }

    if (backBtn) {
        backBtn.addEventListener("click", function () {
            if (document.referrer) {
                try {
                    const ref = new URL(document.referrer);
                    if (ref.origin === window.location.origin && ref.href !== window.location.href) {
                        window.history.back();
                        return;
                    }
                } catch (_) {
                    // fallback to home
                }
            }
            window.location.href = "index.php";
        });
    }

    // Theme Mode (dark | light) & Accent (ember | ice)
    function syncThemeButtons() {
        const mode = document.documentElement.getAttribute("data-theme") || "dark";
        const accent = document.documentElement.getAttribute("data-accent") || "ember";
        document.querySelectorAll("[data-set-mode]").forEach(function (btn) {
            const active = btn.getAttribute("data-set-mode") === mode;
            btn.classList.toggle("active", active);
            btn.setAttribute("aria-pressed", active ? "true" : "false");
        });
        document.querySelectorAll("[data-set-accent]").forEach(function (btn) {
            const active = btn.getAttribute("data-set-accent") === accent;
            btn.classList.toggle("active", active);
            btn.setAttribute("aria-pressed", active ? "true" : "false");
        });
    }

    function setThemeMode(mode) {
        const clean = mode === "light" ? "light" : "dark";
        document.documentElement.setAttribute("data-theme", clean);
        try {
            localStorage.setItem("srg_theme_mode", clean);
        } catch (_) {}
        syncThemeButtons();
    }

    function setThemeAccent(accent) {
        const clean = accent === "ice" ? "ice" : "ember";
        document.documentElement.setAttribute("data-accent", clean);
        try {
            localStorage.setItem("srg_theme_accent", clean);
        } catch (_) {}
        syncThemeButtons();
    }

    document.querySelectorAll("[data-set-mode]").forEach(function (btn) {
        btn.addEventListener("click", function (e) {
            e.stopPropagation();
            setThemeMode(btn.getAttribute("data-set-mode"));
        });
    });

    document.querySelectorAll("[data-set-accent]").forEach(function (btn) {
        btn.addEventListener("click", function (e) {
            e.stopPropagation();
            setThemeAccent(btn.getAttribute("data-set-accent"));
        });
    });

    syncThemeButtons();

    function escapeHtml(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    // Proper Toast Notification System
    const toastRegion = document.getElementById("toast-region");
    const TOAST_ICONS = {
        success: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>',
        error: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg>',
        warning: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>',
        info: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
    };

    function showToast(message, type = "info", duration = 4200) {
        if (!toastRegion || !message) return null;
        const cleanType = TOAST_ICONS[type] ? type : "info";

        const toast = document.createElement("div");
        toast.className = `toast-item toast-${cleanType}`;
        toast.setAttribute("role", cleanType === "error" ? "alert" : "status");
        toast.innerHTML = `
            <span class="toast-icon">${TOAST_ICONS[cleanType]}</span>
            <span class="toast-msg">${escapeHtml(message)}</span>
            <button type="button" class="toast-close" aria-label="Dismiss notification">&times;</button>
            <span class="toast-bar" aria-hidden="true"></span>
        `;

        const bar = toast.querySelector(".toast-bar");
        const closeBtn = toast.querySelector(".toast-close");

        let timer = null;
        let dismissed = false;

        function dismiss() {
            if (dismissed) return;
            dismissed = true;
            if (timer) clearTimeout(timer);
            toast.classList.add("is-leaving");
            setTimeout(() => toast.remove(), 220);
        }

        closeBtn.addEventListener("click", dismiss);

        if (duration > 0) {
            if (bar) {
                bar.style.animationDuration = `${duration}ms`;
            }
            timer = setTimeout(dismiss, duration);
            toast.addEventListener("mouseenter", () => {
                if (timer) clearTimeout(timer);
                if (bar) bar.style.animationPlayState = "paused";
            });
            toast.addEventListener("mouseleave", () => {
                if (dismissed) return;
                if (bar) bar.style.animationPlayState = "running";
                timer = setTimeout(dismiss, 1800);
            });
        }

        // Keep max 4 visible toasts
        while (toastRegion.children.length >= 4) {
            toastRegion.firstElementChild.remove();
        }
        toastRegion.appendChild(toast);
        return dismiss;
    }

    if (toastRegion && toastRegion.dataset.initialFlash) {
        try {
            const flash = JSON.parse(toastRegion.dataset.initialFlash);
            if (flash && flash.message) {
                showToast(flash.message, flash.type || "info", 5200);
            }
        } catch (_) {}
    }

    // No-Matches Popover Modal
    const noResultsModal = document.getElementById("no-results-modal");
    const noResultsTitle = document.getElementById("no-results-title");
    const noResultsMessage = document.getElementById("no-results-message");
    const noResultsClose = document.getElementById("no-results-close");
    const noResultsDismiss = document.getElementById("no-results-dismiss");
    const noResultsReset = document.getElementById("no-results-reset");
    let currentResetHandler = null;

    function hideNoResultsModal() {
        if (!noResultsModal) return;
        noResultsModal.hidden = true;
        currentResetHandler = null;
    }

    function showNoResultsModal(options = {}) {
        if (!noResultsModal) return;
        if (noResultsTitle) {
            noResultsTitle.textContent = options.title || "No matches found";
        }
        if (noResultsMessage) {
            noResultsMessage.textContent = options.message || "No recipes matched your current search or parameters.";
        }
        currentResetHandler = typeof options.onReset === "function" ? options.onReset : null;
        if (noResultsReset) {
            noResultsReset.hidden = !currentResetHandler;
        }
        noResultsModal.hidden = false;
        if (noResultsClose) noResultsClose.focus();
    }

    if (noResultsClose) noResultsClose.addEventListener("click", hideNoResultsModal);
    if (noResultsDismiss) noResultsDismiss.addEventListener("click", hideNoResultsModal);
    if (noResultsReset) {
        noResultsReset.addEventListener("click", function () {
            const fn = currentResetHandler;
            hideNoResultsModal();
            if (fn) fn();
        });
    }
    if (noResultsModal) {
        noResultsModal.addEventListener("click", function (e) {
            if (e.target === noResultsModal) hideNoResultsModal();
        });
        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && !noResultsModal.hidden) hideNoResultsModal();
        });
    }

    window.SRG = window.SRG || {};
    window.SRG.setThemeMode = setThemeMode;
    window.SRG.setThemeAccent = setThemeAccent;
    window.SRG.escapeHtml = escapeHtml;
    window.SRG.toast = showToast;
    window.SRG.showNoResultsModal = showNoResultsModal;
    window.SRG.hideNoResultsModal = hideNoResultsModal;

    window.SRG.getCsrfToken = function () {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute("content") || "" : "";
    };

    window.SRG.fetchJson = async function (url, options = {}) {
        const opts = Object.assign({ headers: {} }, options);
        const method = (opts.method || "GET").toUpperCase();
        if (method !== "GET" && method !== "HEAD") {
            opts.headers["X-CSRF-Token"] = window.SRG.getCsrfToken();
            if (!opts.headers["Content-Type"] && typeof opts.body === "string") {
                opts.headers["Content-Type"] = "application/json";
            }
        }
        const res = await fetch(url, opts);
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const err = new Error(data.message || `Request failed (${res.status})`);
            err.status = res.status;
            err.data = data;
            throw err;
        }
        return data;
    };
})();
