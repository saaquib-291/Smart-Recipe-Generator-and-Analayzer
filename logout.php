<?php
/**
 * Logout Endpoint (POST + CSRF)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

requireCsrf(false);
logoutUser();
setFlash('info', 'You have been signed out.');
header('Location: index.php');
exit;
