<?php
/**
 * Favourites Page: User's saved recipes
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/recipe_helpers.php';

$pdo = Database::getConnection();
$currentUser = requireAuth($pdo, false, 'Please sign in to view your saved favourites.');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_fav') {
    requireCsrf(false);
    $rid = (int) ($_POST['recipe_id'] ?? 0);
    if ($rid > 0) {
        $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?')->execute([$currentUser['id'], $rid]);
        setFlash('info', 'Removed recipe from favourites.');
    }
    header('Location: favourites.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT r.*, f.created_at AS favorited_at
     FROM favorites f
     INNER JOIN recipes r ON r.id = f.recipe_id
     WHERE f.user_id = ?
     ORDER BY f.created_at DESC, f.id DESC'
);
$stmt->execute([$currentUser['id']]);
$rows = $stmt->fetchAll();

$ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
$ingMap = fetchRecipeIngredientsMap($pdo, $ids);
$recipes = [];
foreach ($rows as $row) {
    $rid = (int) $row['id'];
    $recipes[] = hydrateRecipeRow($row, $ingMap[$rid] ?? []);
}

renderPageHead('Favourites', $currentUser, false);
?>
<main class="container page-main" id="collections-app" data-collection="favorites">
    <section class="mpt-sec-head" style="padding-top:1rem;">
        <h1 class="pixel-heading" data-pixel-lines="Favourites">
            <span class="sr-only">Saved Favourites</span>
        </h1>
        <p class="mpt-lede">Your bookmarked recipes ready for quick access.</p>
    </section>

    <div id="collection-grid" class="<?= empty($recipes) ? '' : 'recipe-grid' ?>" aria-live="polite">
        <?php if (empty($recipes)): ?>
            <div class="state-box">
                <div class="pixel-art-stage" data-pixel-art="heart-bowl" aria-hidden="true"></div>
                <p>You have not saved any favourite recipes yet.</p>
                <p style="margin-top:1rem;"><a href="index.php" class="btn btn-primary">Browse recipes</a></p>
            </div>
        <?php else: ?>
            <?php foreach ($recipes as $recipe): ?>
                <article class="recipe-card" data-recipe-id="<?= $recipe['id'] ?>">
                    <a href="recipe.php?id=<?= $recipe['id'] ?>" tabindex="-1">
                        <img class="recipe-card-img" src="<?= e($recipe['image_url']) ?>" alt="<?= e($recipe['title']) ?>" loading="lazy">
                    </a>
                    <div class="recipe-card-body">
                        <div class="meta-row">
                            <span class="meta-tag diet-<?= e($recipe['diet_type']) ?>"><?= e($recipe['diet_type']) ?></span>
                            <span class="meta-tag"><?= e($recipe['region']) ?></span>
                            <span class="meta-tag"><?= $recipe['total_time_min'] ?> min</span>
                        </div>
                        <h2 class="recipe-card-title">
                            <a href="recipe.php?id=<?= $recipe['id'] ?>"><?= e($recipe['title']) ?></a>
                        </h2>
                        <p class="muted-text"><?= e($recipe['description']) ?></p>
                        <div style="margin-top:auto; padding-top:0.5rem;">
                            <form method="post" action="favourites.php" class="remove-item-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="remove_fav">
                                <input type="hidden" name="recipe_id" value="<?= $recipe['id'] ?>">
                                <button type="submit" class="btn btn-secondary btn-sm remove-collection-btn" data-id="<?= $recipe['id'] ?>">
                                    Remove favourite
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
<?php
renderPageFoot(['assets/js/collections.js']);
