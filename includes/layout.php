<?php
/**
 * Shared HTML Head, Theme Pre-loader, Mosaic Backdrop & Floating Chrome Wrapper
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';

function renderPageHead(string $title, ?array $currentUser = null, bool $isHomePage = false): void
{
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
    <div class="mosaic-backdrop" aria-hidden="true">
        <div class="mosaic-sky"></div>
        <div class="mosaic-tiles"></div>
        <div class="mosaic-grain"></div>
    </div>
    <?php
    require __DIR__ . '/floating_nav.php';
    if ($flash !== null):
        $type = in_array($flash['type'] ?? '', ['info', 'success', 'error', 'warning'], true)
            ? $flash['type']
            : 'info';
        ?>
    <div class="container flash-wrap" role="status" aria-live="polite">
        <div class="flash-banner flash-<?= e($type) ?>">
            <span><?= e((string) ($flash['message'] ?? '')) ?></span>
            <button type="button" class="flash-close" aria-label="Dismiss notice" data-dismiss-flash>&times;</button>
        </div>
    </div>
        <?php
    endif;
}

function renderPageFoot(array $scripts = []): void
{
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
