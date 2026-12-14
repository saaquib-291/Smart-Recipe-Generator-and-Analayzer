/**
 * Floating navigation dropdown, back button, flash banner dismissal, and CSRF helper.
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
            if (!dropdown.hidden && !dropdown.contains(e.target) && e.target !== toggle) {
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

    document.querySelectorAll("[data-dismiss-flash]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            const wrap = btn.closest(".flash-wrap");
            if (wrap) wrap.remove();
        });
    });

    window.SRG = window.SRG || {};
    window.SRG.getCsrfToken = function () {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute("content") || "" : "";
    };

    window.SRG.escapeHtml = function (value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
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
