<?php
/**
 * History Page: Recently viewed recipes, newest first, remove one or clear all
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/recipe_helpers.php';

$pdo = Database::getConnection();
$currentUser = requireAuth($pdo, false, 'Please sign in to view your recipe history.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf(false);
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'clear_all') {
        $pdo->prepare('DELETE FROM recipe_history WHERE user_id = ?')->execute([$currentUser['id']]);
        setFlash('success', 'Viewing history cleared.');
    } elseif ($action === 'remove_one') {
        $rid = (int) ($_POST['recipe_id'] ?? 0);
        if ($rid > 0) {
            $pdo->prepare('DELETE FROM recipe_history WHERE user_id = ? AND recipe_id = ?')->execute([$currentUser['id'], $rid]);
            setFlash('info', 'Removed recipe from history.');
        }
    }
    header('Location: history.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT r.*, h.viewed_at
     FROM recipe_history h
     INNER JOIN recipes r ON r.id = h.recipe_id
     WHERE h.user_id = ?
     ORDER BY h.viewed_at DESC, h.id DESC'
);
$stmt->execute([$currentUser['id']]);
$rows = $stmt->fetchAll();

$ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
$ingMap = fetchRecipeIngredientsMap($pdo, $ids);
$recipes = [];
foreach ($rows as $row) {
    $rid = (int) $row['id'];
    $item = hydrateRecipeRow($row, $ingMap[$rid] ?? []);
    $item['viewed_at'] = (string) $row['viewed_at'];
    $recipes[] = $item;
}

renderPageHead('History', $currentUser, false);
?>
<main class="container page-main" id="collections-app" data-collection="history">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
        <div>
            <span class="kicker-tag" style="margin-bottom:0.6rem;">Activity</span>
            <h1 class="pixel-heading pixel-heading-left" data-pixel-lines="History" data-pixel-size="sm">
                <span class="sr-only">Recently Viewed</span>
            </h1>
            <p class="subtitle">Recipes you opened, sorted newest first.</p>
        </div>
        <?php if (!empty($recipes)): ?>
            <form method="post" action="history.php" id="clear-history-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="clear_all">
                <button type="submit" class="btn btn-danger" id="clear-history-btn">Clear all</button>
            </form>
        <?php endif; ?>
    </div>

    <div id="collection-grid" class="<?= empty($recipes) ? '' : 'recipe-grid' ?>" aria-live="polite">
        <?php if (empty($recipes)): ?>
            <div class="state-box">
                <p>No viewing history yet. Open any dish from Home to see it appear here.</p>
                <p style="margin-top:1rem;"><a href="index.php" class="btn btn-primary">Explore dishes</a></p>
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
                        <p class="muted-text">Viewed <?= e($recipe['viewed_at']) ?></p>
                        <div style="margin-top:auto; padding-top:0.5rem;">
                            <form method="post" action="history.php" class="remove-item-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="remove_one">
                                <input type="hidden" name="recipe_id" value="<?= $recipe['id'] ?>">
                                <button type="submit" class="btn btn-secondary btn-sm remove-collection-btn" data-id="<?= $recipe['id'] ?>">
                                    Remove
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
