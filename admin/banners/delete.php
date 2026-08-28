<?php
/**
 * Admin Banner Deletion
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdminLogin();

$pdo = getDBConnection();
$bId = (int)($_GET['id'] ?? 0);

if ($bId > 0) {
    $stmt = $pdo->prepare("SELECT desktop_image, mobile_image FROM banners WHERE id = ?");
    $stmt->execute([$bId]);
    $row = $stmt->fetch();

    if ($row) {
        if (!empty($row['desktop_image'])) {
            $f1 = UPLOADS_PATH . '/banners/' . $row['desktop_image'];
            if (file_exists($f1)) @unlink($f1);
        }
        if (!empty($row['mobile_image'])) {
            $f2 = UPLOADS_PATH . '/banners/' . $row['mobile_image'];
            if (file_exists($f2)) @unlink($f2);
        }
    }

    $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([$bId]);
    setFlash('danger', 'Banner deleted successfully.');
}

header('Location: ' . ADMIN_URL . 'banners/');
exit;
