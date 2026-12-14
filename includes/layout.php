<?php
/**
 * Shared HTML Head, Theme Pre-loader, Home-only Mosaic Backdrop & Footer, Floating Chrome, Toast & Modal Regions
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';

function renderPageHead(string $title, ?array $currentUser = null, bool $isHomePage = false): void
{
    $GLOBALS['srg_is_home_page'] = $isHomePage;
    $token = csrfToken();
    $flash = consumeFlash();
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-accent="ember">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($token) ?>">
    <title><?= e($title) ?> - <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <script>
        (function () {
            try {
                var mode = localStorage.getItem("srg_theme_mode") || "dark";
                var accent = localStorage.getItem("srg_theme_accent") || "ember";
                if (mode !== "dark" && mode !== "light") mode = "dark";
                if (accent !== "ember" && accent !== "ice") accent = "ember";
                document.documentElement.setAttribute("data-theme", mode);
                document.documentElement.setAttribute("data-accent", accent);
            } catch (_) {}
        })();
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= $isHomePage ? 'page-home' : 'page-inner' ?>">
    <?php if ($isHomePage): ?>
    <div class="mosaic-backdrop" aria-hidden="true">
        <div class="mosaic-sky"></div>
        <div class="mosaic-tiles"></div>
        <div class="mosaic-grain"></div>
    </div>
    <?php endif; ?>
    <?php
    require __DIR__ . '/floating_nav.php';
    ?>
    <div
        id="toast-region"
        class="toast-region"
        role="region"
        aria-label="Notifications"
        aria-live="polite"
        <?php if ($flash !== null): ?>
        data-initial-flash="<?= e(json_encode([
            'type' => in_array($flash['type'] ?? '', ['info', 'success', 'error', 'warning'], true) ? $flash['type'] : 'info',
            'message' => (string) ($flash['message'] ?? ''),
        ], JSON_UNESCAPED_UNICODE)) ?>"
        <?php endif; ?>
    ></div>

    <!-- Reusable No-Matches Popover Modal -->
    <div class="mpt-modal-backdrop" id="no-results-modal" role="dialog" aria-modal="true" aria-labelledby="no-results-title" hidden>
        <div class="mpt-composer mpt-modal-card">
            <span class="mpt-sheen" aria-hidden="true"></span>
            <button type="button" class="mpt-modal-close" id="no-results-close" aria-label="Close no matches window">&times;</button>
            <div style="display:flex; flex-direction:column; gap:0.75rem; padding-right:2rem;">
                <span class="kicker-tag" data-picon="bolt">Search Notice</span>
                <h2 id="no-results-title">No matches found</h2>
                <p class="subtitle" id="no-results-message" style="margin-top:0;">
                    No recipes matched your current search or parameters.
                </p>
                <div style="display:flex; gap:0.65rem; flex-wrap:wrap; margin-top:0.5rem;">
                    <button type="button" class="btn btn-primary btn-sm" id="no-results-reset" hidden>Reset parameters</button>
                    <a href="cuisines.php" class="btn btn-secondary btn-sm">Browse all cuisines</a>
                    <button type="button" class="btn btn-secondary btn-sm" id="no-results-dismiss">Close</button>
                </div>
            </div>
        </div>
    </div>
    <?php
}

function renderPageFoot(array $scripts = []): void
{
    $isHome = !empty($GLOBALS['srg_is_home_page']);
    if ($isHome):
        ?>
    <footer class="mpt-foot">
        <div class="mpt-foot-mark-wrap">
            <div class="mpt-foot-mark" data-pixel-lines="SmartRecipe" data-pixel-reveal="foot" aria-hidden="true"></div>
        </div>
        <div class="container">
            <div class="mpt-foot-row">
                <span class="mpt-foot-brand">
                    <svg class="mpt-mark-sm" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                        <rect width="34" height="34" rx="9" fill="#f4f4f5" />
                        <path d="M8 8h18v5H13v3h11v10H8v-5h11v-2H8V8Z" fill="#0b0b0d" />
                        <rect x="26" y="23" width="3" height="3" rx=".6" fill="#e07a45" />
                    </svg>
                    <span>Made from your kitchen.</span>
                </span>
                <span class="mpt-foot-links">
                    <a href="index.php">Home</a>
                    <a href="cuisines.php">World Cuisines</a>
                    <button type="button" id="footer-back-to-top">Back to top</button>
                </span>
            </div>
        </div>
    </footer>
        <?php
    endif;
    ?>
    <script src="assets/js/nav.js"></script>
    <script src="assets/js/mosaic-ui.js"></script>
    <?php foreach ($scripts as $src): ?>
    <script src="<?= e($src) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
    <?php
}
