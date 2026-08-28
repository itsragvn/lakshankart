<?php
/**
 * AJAX Wishlist Handler
 * Lakshan Kart
 */

declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$productId = (int)($_POST['product_id'] ?? 0);

$userId = $_SESSION['user_id'] ?? null;
$sessionId = $_SESSION['cart_session_id'] ?? '';

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

try {
    if ($action === 'toggle') {
        // Check if exists
        if ($userId) {
            $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1");
            $stmt->execute([$userId, $productId]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE session_id = ? AND product_id = ? AND user_id IS NULL LIMIT 1");
            $stmt->execute([$sessionId, $productId]);
        }
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            $stmt = $pdo->prepare("DELETE FROM wishlist WHERE id = ?");
            $stmt->execute([$existingId]);
            $isInWishlist = false;
            $msg = 'Item removed from your wishlist.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, session_id, product_id) VALUES (?, ?, ?)");
            $stmt->execute([$userId, $sessionId, $productId]);
            $isInWishlist = true;
            $msg = 'Saved to your wishlist!';
        }

        $count = getWishlistCount();
        echo json_encode([
            'success' => true,
            'message' => $msg,
            'is_in_wishlist' => $isInWishlist,
            'wishlist_count' => $count
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid wishlist action.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error updating wishlist: ' . $e->getMessage()]);
}
