<?php
/**
 * Health & System Status Endpoint
 * GET /api/health.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

try {
    $pdo = Database::getConnection();
    $recipeCount = (int) $pdo->query('SELECT COUNT(*) FROM recipes')->fetchColumn();
    $ingredientCount = (int) $pdo->query('SELECT COUNT(*) FROM ingredients')->fetchColumn();

    jsonResponse([
        'status' => 'ok',
        'app' => APP_NAME,
        'version' => APP_VERSION,
        'php_version' => PHP_VERSION,
        'db_driver' => Database::getActiveDriver(),
        'counts' => [
            'recipes' => $recipeCount,
            'ingredients' => $ingredientCount,
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], 500);
}

