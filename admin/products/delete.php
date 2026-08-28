<?php
/**
 * Admin Product Deletion Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdminLogin();

$pdo = getDBConnection();
$productId = (int)($_GET['id'] ?? 0);

if ($productId > 0) {
    // Delete product images from disk
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
    $stmt->execute([$productId]);
    $images = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($images as $img) {
        $filePath = UPLOADS_PATH . '/products/' . $img;
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }

    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$productId]);
    setFlash('danger', 'Product deleted permanently.');
}

header('Location: ' . ADMIN_URL . 'products/');
exit;
