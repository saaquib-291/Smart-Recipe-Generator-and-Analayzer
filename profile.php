<?php
/**
 * Profile Page: Name, Default Diet Preference, and Saved Pantry Ingredients
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = Database::getConnection();
$currentUser = requireAuth($pdo, false, 'Please sign in to manage your profile and saved ingredients.');

if (($_GET['reason'] ?? '') === 'no_ingredients' && empty($_SESSION['flash'])) {
    setFlash('info', 'Add at least one ingredient to your profile first so we can suggest recipes from your pantry.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    requireCsrf(false);
    $name = trim((string) ($_POST['name'] ?? ''));
    $dietPref = strtolower(trim((string) ($_POST['diet_preference'] ?? 'all')));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        setFlash('error', 'Name must be between 2 and 80 characters.');
    } elseif (!in_array($dietPref, ALLOWED_DIET_PREFERENCES, true)) {
        setFlash('error', 'Invalid diet preference selected.');
    } else {
        $upd = $pdo->prepare('UPDATE users SET name = ?, diet_preference = ? WHERE id = ?');
        $upd->execute([$name, $dietPref, $currentUser['id']]);
        setFlash('success', 'Profile preferences updated.');
    }
    header('Location: profile.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT i.id, i.name, i.category, i.is_staple
     FROM user_ingredients ui
     INNER JOIN ingredients i ON i.id = ui.ingredient_id
     WHERE ui.user_id = ?
     ORDER BY i.category ASC, i.name ASC'
);
$stmt->execute([$currentUser['id']]);
$savedIngredients = $stmt->fetchAll();

renderPageHead('Profile', $currentUser, false);
?>
<main class="container page-main">
    <section class="mpt-sec-head" style="padding-top:1rem;">
        <h1 class="pixel-heading" data-pixel-lines="Your Profile">
            <span class="sr-only">Your Profile</span>
        </h1>
        <p class="mpt-lede">Manage your display name, default diet filter, and saved kitchen ingredients.</p>
        <a href="index.php?mode=ingredients" class="btn btn-primary" id="go-suggest-btn" data-picon="bolt">
            <span>Suggest recipes from my pantry</span>
        </a>
    </section>

    <div class="profile-stack">
        <section class="profile-plain-section" aria-labelledby="account-heading">
            <div class="profile-section-head">
                <div class="profile-head-row">
                    <div>
                        <h2 id="account-heading">Account &amp; Diet Preference</h2>
                        <p class="muted-text" style="margin-top:0.25rem;">Changes save automatically as you edit. Your diet preference applies as the default filter on Home.</p>
                    </div>
                    <span id="profile-status" class="profile-autosave-status muted-text" aria-live="polite"></span>
                </div>
            </div>

            <form method="post" action="profile.php" id="profile-form" class="profile-kv-list">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="profile-kv-row">
                    <label for="profile-name">Name</label>
                    <input type="text" id="profile-name" name="name" value="<?= e($currentUser['name']) ?>" minlength="2" maxlength="80" required>
                </div>

                <div class="profile-kv-row">
                    <label for="profile-email">Email</label>
                    <input type="email" id="profile-email" value="<?= e($currentUser['email']) ?>" disabled>
                </div>

                <div class="profile-kv-row">
                    <label for="profile-diet">Default Diet Preference</label>
                    <select id="profile-diet" name="diet_preference">
                        <option value="all" <?= $currentUser['diet_preference'] === 'all' ? 'selected' : '' ?>>All diets</option>
                        <option value="veg" <?= $currentUser['diet_preference'] === 'veg' ? 'selected' : '' ?>>Veg</option>
                        <option value="non-veg" <?= $currentUser['diet_preference'] === 'non-veg' ? 'selected' : '' ?>>Non-Veg</option>
                        <option value="egg" <?= $currentUser['diet_preference'] === 'egg' ? 'selected' : '' ?>>Egg</option>
                        <option value="vegan" <?= $currentUser['diet_preference'] === 'vegan' ? 'selected' : '' ?>>Vegan</option>
                    </select>
                </div>

                <noscript>
                    <div class="profile-kv-row">
                        <span></span>
                        <button type="submit" class="btn btn-primary btn-sm">Save preferences</button>
                    </div>
                </noscript>
            </form>
        </section>

        <hr class="profile-divider" aria-hidden="true">

        <section class="profile-plain-section" aria-labelledby="pantry-heading">
            <div class="profile-section-head">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem;">
                    <h2 id="pantry-heading">Saved Ingredients</h2>
                    <span class="meta-tag" id="saved-count-tag"><?= count($savedIngredients) ?> saved</span>
                </div>
                <p class="muted-text" style="margin-top:0.25rem;">
                    Select from autocomplete suggestions so spelling variants (e.g. tomatoes, capsicum, curd) map to one canonical ingredient without duplicates.
                </p>
            </div>

            <form id="add-ingredient-form" class="stack-form" autocomplete="off">
                <div class="field autocomplete-wrap">
                    <label for="ingredient-search">Add ingredient</label>
                    <div style="display:flex; gap:0.5rem;">
                        <input
                            type="text"
                            id="ingredient-search"
                            placeholder="Type an ingredient (e.g. Tomato, Paneer, Capsic...)"
                            role="combobox"
                            aria-expanded="false"
                            aria-autocomplete="list"
                            aria-controls="ingredient-suggestions"
                        >
                        <button type="submit" class="btn btn-primary">Add</button>
                    </div>
                    <div id="ingredient-suggestions" class="suggestions-menu" role="listbox" hidden></div>
                </div>
            </form>

            <div id="pantry-feedback" class="muted-text" style="margin-top:0.75rem;" aria-live="polite"></div>

            <div id="saved-ingredients-groups" data-initial-count="<?= count($savedIngredients) ?>">
                <?php if (empty($savedIngredients)): ?>
                    <div class="profile-empty-plain">
                        <div class="pixel-art-stage" data-pixel-art="pantry-crate" aria-hidden="true"></div>
                        <p class="profile-empty-note muted-text">
                            No ingredients saved yet. Search above to add ingredients from your kitchen.
                        </p>
                    </div>
                <?php else: ?>
                    <?php
                    $grouped = [];
                    foreach ($savedIngredients as $item) {
                        $grouped[(string) $item['category']][] = $item;
                    }
                    foreach ($grouped as $category => $items):
                        ?>
                        <div class="category-group">
                            <div class="category-title"><?= e($category) ?></div>
                            <div class="chip-group">
                                <?php foreach ($items as $it): ?>
                                    <span class="saved-chip" data-ingredient-id="<?= (int) $it['id'] ?>">
                                        <span><?= e($it['name']) ?></span>
                                        <button type="button" class="remove-ing-btn" data-id="<?= (int) $it['id'] ?>" aria-label="Remove <?= e($it['name']) ?>">&times;</button>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<?php
renderPageFoot(['assets/js/profile.js']);
