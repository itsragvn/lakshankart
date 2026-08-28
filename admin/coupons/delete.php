<?php
/**
 * Admin Coupon Deletion
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdminLogin();

$pdo = getDBConnection();
$cpnId = (int)($_GET['id'] ?? 0);

if ($cpnId > 0) {
    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$cpnId]);
    setFlash('danger', 'Coupon deleted.');
}

header('Location: ' . ADMIN_URL . 'coupons/');
exit;
