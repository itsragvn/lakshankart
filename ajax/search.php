<?php
/**
 * AJAX Live Search Autocomplete
 * Lakshan Kart
 */

declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode(['success' => false, 'results' => []]);
    exit;
}

try {
    $pdo = getDBConnection();
    $sql = "SELECT p.id, p.name, p.slug, p.sku, p.sale_price, c.name as category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.status = 1 AND (
                p.name LIKE ? OR 
                p.sku LIKE ? OR 
                p.tags LIKE ? OR 
                c.name LIKE ?
            )
            ORDER BY p.is_bestseller DESC, p.id DESC
            LIMIT 6";

    $like = '%' . $q . '%';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$like, $like, $like, $like]);
    $rows = $stmt->fetchAll();

    $results = [];
    foreach ($rows as $row) {
        $results[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'category' => $row['category_name'],
            'sku' => $row['sku'],
            'price_formatted' => formatPrice($row['sale_price']),
            'image' => getProductPrimaryImage((int)$row['id'], $row['name']),
            'url' => BASE_URL . 'product.php?slug=' . urlencode($row['slug'])
        ];
    }

    echo json_encode(['success' => true, 'results' => $results]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
