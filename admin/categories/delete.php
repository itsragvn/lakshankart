<?php
/**
 * Admin Category Deletion Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdminLogin();

$pdo = getDBConnection();
$catId = (int)($_GET['id'] ?? 0);

if ($catId > 0) {
    $stmt = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
    $stmt->execute([$catId]);
    $img = $stmt->fetchColumn();

    if ($img) {
        $filePath = UPLOADS_PATH . '/categories/' . $img;
        if (file_exists($filePath)) @unlink($filePath);
    }

    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$catId]);
    setFlash('danger', 'Category deleted successfully.');
}

header('Location: ' . ADMIN_URL . 'categories/');
exit;
