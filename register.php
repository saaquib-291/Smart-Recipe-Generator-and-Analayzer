<?php
/**
 * Registration Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = Database::getConnection();
$currentUser = currentUser($pdo);
$nextUrl = sanitizeNextUrl($_GET['next'] ?? $_POST['next'] ?? 'profile.php', 'profile.php');

if ($currentUser !== null) {
    header('Location: index.php');
    exit;
}

$errors = [];
$name = '';
$email = '';
$dietPref = 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf(false);

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $dietPref = (string) ($_POST['diet_preference'] ?? 'all');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $errors[] = 'Name must be between 2 and 80 characters.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!in_array($dietPref, ALLOWED_DIET_PREFERENCES, true)) {
        $dietPref = 'all';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, diet_preference, role) VALUES (?, ?, ?, ?, 'user')"
            );
            $stmt->execute([$name, $email, $hash, $dietPref]);
            $userId = (int) $pdo->lastInsertId();

            loginUser(['id' => $userId]);
            setFlash('success', 'Account created. Add your pantry ingredients below to get tailored suggestions.');
            header('Location: ' . $nextUrl);
            exit;
        }
    }
}

renderPageHead('Register', $currentUser, false);
?>
<main class="container auth-shell">
    <section class="mpt-composer auth-card" aria-labelledby="register-heading">
        <span class="mpt-sheen" aria-hidden="true"></span>
        <span class="kicker-tag" data-picon="spark" style="margin-bottom:0.85rem;">New Account</span>
        <h1 id="register-heading" class="pixel-heading pixel-heading-left" data-pixel-lines="Register" data-pixel-size="sm">
            <span class="sr-only">Create account</span>
        </h1>
        <p class="subtitle">Save your pantry ingredients, set a default diet filter, and track favourites.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php" class="stack-form" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($nextUrl) ?>">

            <div class="field">
                <label for="reg-name">Name</label>
                <input type="text" id="reg-name" name="name" value="<?= e($name) ?>" autocomplete="name" required autofocus>
            </div>

            <div class="field">
                <label for="reg-email">Email</label>
                <input type="email" id="reg-email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
            </div>

            <div class="field">
                <label for="reg-diet">Default Diet Preference</label>
                <select id="reg-diet" name="diet_preference">
                    <option value="all" <?= $dietPref === 'all' ? 'selected' : '' ?>>All diets</option>
                    <option value="veg" <?= $dietPref === 'veg' ? 'selected' : '' ?>>Veg</option>
                    <option value="non-veg" <?= $dietPref === 'non-veg' ? 'selected' : '' ?>>Non-Veg</option>
                    <option value="egg" <?= $dietPref === 'egg' ? 'selected' : '' ?>>Egg</option>
                    <option value="vegan" <?= $dietPref === 'vegan' ? 'selected' : '' ?>>Vegan</option>
                </select>
            </div>

            <div class="field">
                <label for="reg-password">Password (min 6 characters)</label>
                <input type="password" id="reg-password" name="password" autocomplete="new-password" required>
            </div>

            <div class="field">
                <label for="reg-confirm">Confirm Password</label>
                <input type="password" id="reg-confirm" name="confirm_password" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Create account</button>
        </form>

        <div class="auth-footer">
            <span>Already have an account?</span>
            <a href="login.php">Sign in</a>
        </div>
    </section>
</main>
<?php
renderPageFoot();
