<?php
/**
 * Ingredients Catalog Endpoint
 * GET /api/ingredients.php?q=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

try {
    $pdo = Database::getConnection();
    $query = trim((string) ($_GET['q'] ?? ''));

    if ($query !== '') {
        $stmt = $pdo->prepare(
            'SELECT id, name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json
             FROM ingredients
             WHERE LOWER(name) LIKE ? OR LOWER(category) LIKE ?
             ORDER BY name ASC'
        );
        $like = '%' . strtolower($query) . '%';
        $stmt->execute([$like, $like]);
    } else {
        $stmt = $pdo->query(
            'SELECT id, name, category, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, allergen, dietary_flag, substitutes_json
             FROM ingredients
             ORDER BY category ASC, name ASC'
        );
    }

    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['calories_per_100g'] = (float) $row['calories_per_100g'];
        $row['protein_per_100g'] = (float) $row['protein_per_100g'];
        $row['carbs_per_100g'] = (float) $row['carbs_per_100g'];
        $row['fat_per_100g'] = (float) $row['fat_per_100g'];
        $row['substitutes'] = json_decode((string) ($row['substitutes_json'] ?? '[]'), true) ?: [];
        unset($row['substitutes_json']);
    }

    jsonResponse([
        'status' => 'ok',
        'count' => count($rows),
        'ingredients' => $rows,
    ]);
} catch (Throwable $e) {
    jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}

