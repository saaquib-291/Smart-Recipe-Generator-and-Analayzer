<?php
/**
 * Floating Navigation Controls
 * - No top header or navbar.
 * - Top-left floating Back / Home control on every page except Home.
 * - Top-right floating sculpted Profile trigger with icon-paired dropdown + live Theme/Accent controls.
 */

declare(strict_types=1);

$isHomePage = $isHomePage ?? false;
$navUser = $currentUser ?? null;
$csrfValue = csrfToken();
$firstName = $navUser ? explode(' ', trim($navUser['name']))[0] : '';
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
        class="floating-profile-btn <?= $navUser ? 'is-auth' : 'is-guest' ?>"
        id="profile-menu-toggle"
        aria-haspopup="true"
        aria-expanded="false"
        aria-controls="profile-dropdown"
        aria-label="<?= $navUser ? e($navUser['name']) . ' account and theme menu' : 'Account and theme menu' ?>"
    >
        <?php if ($navUser): ?>
            <span class="avatar-badge" aria-hidden="true"><?= e(strtoupper(substr($navUser['name'], 0, 1))) ?></span>
            <span class="profile-trigger-name"><?= e($firstName) ?></span>
        <?php else: ?>
            <span class="avatar-badge is-guest" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"></path>
                </svg>
            </span>
            <span class="profile-trigger-name">Menu</span>
        <?php endif; ?>
        <svg class="profile-trigger-chev" width="11" height="7" viewBox="0 0 10 6" aria-hidden="true">
            <path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </button>

    <div class="profile-dropdown" id="profile-dropdown" role="menu" hidden>
        <?php if ($navUser): ?>
            <div class="dropdown-header dropdown-identity">
                <span class="avatar-badge avatar-lg" aria-hidden="true"><?= e(strtoupper(substr($navUser['name'], 0, 1))) ?></span>
                <div class="dropdown-identity-text">
                    <div class="dropdown-name">
                        <?= e($navUser['name']) ?>
                        <?php if ($navUser['role'] === 'admin'): ?>
                            <span class="role-tag">Admin</span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-meta"><?= e($navUser['email']) ?></div>
                </div>
            </div>
            <div class="dropdown-group">
                <a href="profile.php" class="dropdown-item" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                    <span>Profile &amp; Pantry</span>
                </a>
                <a href="cuisines.php" class="dropdown-item" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
                    <span>World Cuisines</span>
                </a>
                <a href="history.php" class="dropdown-item" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <span>History</span>
                </a>
                <a href="favourites.php" class="dropdown-item" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/></svg>
                    <span>Favourites</span>
                </a>
                <?php if ($navUser['role'] === 'admin'): ?>
                    <a href="admin.php" class="dropdown-item" role="menuitem">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/></svg>
                        <span>Admin Studio</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="dropdown-header dropdown-identity">
                <span class="avatar-badge avatar-lg is-guest" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                </span>
                <div class="dropdown-identity-text">
                    <div class="dropdown-name">Guest Mode</div>
                    <div class="dropdown-meta">Sign in for pantry, history &amp; favourites</div>
                </div>
            </div>
            <div class="dropdown-group">
                <a href="cuisines.php" class="dropdown-item" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
                    <span>World Cuisines</span>
                </a>
                <a href="login.php" class="dropdown-item" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
                    <span>Login</span>
                </a>
                <a href="register.php" class="dropdown-item" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="M20 8v6M23 11h-6"/></svg>
                    <span>Register</span>
                </a>
            </div>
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
                <button type="submit" class="dropdown-item dropdown-danger" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                    <span>Logout</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
