<?php
/**
 * Floating Navigation Controls
 * - No top header or navbar.
 * - Top-left floating Back / Home control on every page except Home.
 * - Top-right floating Profile icon with accessible dropdown + live Theme/Accent controls.
 */

declare(strict_types=1);

$isHomePage = $isHomePage ?? false;
$navUser = $currentUser ?? null;
$csrfValue = csrfToken();
?>
<?php if (!$isHomePage): ?>
<div class="floating-nav-left" aria-label="Page navigation">
    <button type="button" class="floating-btn" id="floating-back-btn" title="Go back" aria-label="Go back">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 12H5"></path>
            <path d="M12 19l-7-7 7-7"></path>
        </svg>
        <span class="floating-btn-label">Back</span>
    </button>
    <a href="index.php" class="floating-btn" title="Home" aria-label="Home">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 10.5L12 3l9 7.5"></path>
            <path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"></path>
        </svg>
        <span class="floating-btn-label">Home</span>
    </a>
</div>
<?php endif; ?>

<div class="floating-nav-right" id="floating-profile-menu">
    <button
        type="button"
        class="floating-profile-btn"
        id="profile-menu-toggle"
        aria-haspopup="true"
        aria-expanded="false"
        aria-controls="profile-dropdown"
        aria-label="<?= $navUser ? e($navUser['name']) . ' account and theme menu' : 'Account and theme menu' ?>"
    >
        <?php if ($navUser): ?>
            <span class="avatar-initials" aria-hidden="true"><?= e(strtoupper(substr($navUser['name'], 0, 1))) ?></span>
        <?php else: ?>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="8" r="4"></circle>
                <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"></path>
            </svg>
        <?php endif; ?>
    </button>

    <div class="profile-dropdown" id="profile-dropdown" role="menu" hidden>
        <?php if ($navUser): ?>
            <div class="dropdown-header">
                <div class="dropdown-name"><?= e($navUser['name']) ?></div>
                <div class="dropdown-meta">
                    <?= e($navUser['email']) ?>
                    <?php if ($navUser['role'] === 'admin'): ?>
                        <span class="role-tag">Admin</span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="profile.php" class="dropdown-item" role="menuitem">Profile</a>
            <a href="cuisines.php" class="dropdown-item" role="menuitem">World Cuisines</a>
            <a href="history.php" class="dropdown-item" role="menuitem">History</a>
            <a href="favourites.php" class="dropdown-item" role="menuitem">Favourites</a>
            <?php if ($navUser['role'] === 'admin'): ?>
                <a href="admin.php" class="dropdown-item" role="menuitem">Admin</a>
            <?php endif; ?>
        <?php else: ?>
            <div class="dropdown-header">
                <div class="dropdown-name">Guest</div>
                <div class="dropdown-meta">Sign in to save ingredients, history, and favourites.</div>
            </div>
            <a href="cuisines.php" class="dropdown-item" role="menuitem">World Cuisines</a>
            <a href="login.php" class="dropdown-item" role="menuitem">Login</a>
            <a href="register.php" class="dropdown-item" role="menuitem">Register</a>
        <?php endif; ?>

        <div class="dropdown-divider"></div>
        <div class="theme-panel" aria-label="Theme settings">
            <div class="theme-row">
                <span class="theme-label">Mode</span>
                <div class="theme-switch" role="group" aria-label="Color mode">
                    <button type="button" class="theme-opt" data-set-mode="dark" aria-pressed="true">Dark</button>
                    <button type="button" class="theme-opt" data-set-mode="light" aria-pressed="false">Light</button>
                </div>
            </div>
            <div class="theme-row">
                <span class="theme-label">Accent</span>
                <div class="theme-switch" role="group" aria-label="Accent palette">
                    <button type="button" class="theme-opt" data-set-accent="ember" aria-pressed="true">Ember</button>
                    <button type="button" class="theme-opt" data-set-accent="ice" aria-pressed="false">Ice</button>
                </div>
            </div>
        </div>

        <?php if ($navUser): ?>
            <div class="dropdown-divider"></div>
            <form action="logout.php" method="post" class="dropdown-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrfValue) ?>">
                <button type="submit" class="dropdown-item dropdown-danger" role="menuitem">Logout</button>
            </form>
        <?php endif; ?>
    </div>
</div>
