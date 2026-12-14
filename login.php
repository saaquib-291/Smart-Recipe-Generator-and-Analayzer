<?php
/**
 * Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = Database::getConnection();
$currentUser = currentUser($pdo);
$nextUrl = sanitizeNextUrl($_GET['next'] ?? $_POST['next'] ?? 'index.php', 'index.php');

if ($currentUser !== null) {
    header('Location: ' . $nextUrl);
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf(false);

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, diet_preference, role FROM users WHERE LOWER(email) = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string) $user['password_hash'])) {
            loginUser($user);
            setFlash('success', 'Welcome back, ' . $user['name'] . '.');
            header('Location: ' . $nextUrl);
            exit;
        }
        $errors[] = 'Invalid email or password.';
    }
}

renderPageHead('Login', $currentUser, false);
?>
<main class="container auth-shell">
    <section class="mpt-composer auth-card" aria-labelledby="login-heading">
        <span class="mpt-sheen" aria-hidden="true"></span>
        <span class="kicker-tag" data-picon="spark" style="margin-bottom:0.85rem;">Account</span>
        <h1 id="login-heading" class="pixel-heading pixel-heading-left" data-pixel-lines="Sign in" data-pixel-size="sm">
            <span class="sr-only">Sign in</span>
        </h1>
        <p class="subtitle">Access your saved pantry ingredients, cooking history, and favourites.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" class="stack-form" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($nextUrl) ?>">

            <div class="field">
                <label for="login-email">Email</label>
                <input
                    type="email"
                    id="login-email"
                    name="email"
                    value="<?= e($email) ?>"
                    autocomplete="email"
                    required
                    autofocus
                >
            </div>

            <div class="field">
                <label for="login-password">Password</label>
                <input
                    type="password"
                    id="login-password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-full">Login</button>
        </form>

        <div class="auth-footer">
            <span>New here?</span>
            <a href="register.php<?= $nextUrl !== 'index.php' ? '?next=' . urlencode($nextUrl) : '' ?>">Create an account</a>
        </div>
    </section>
</main>
<?php
renderPageFoot();
