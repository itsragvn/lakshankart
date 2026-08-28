<?php
/**
 * AJAX Coupon Validation & Application Handler
 * Lakshan Kart
 */

declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$action = $_POST['action'] ?? '';
$code = strtoupper(trim($_POST['code'] ?? ''));

if ($action === 'remove') {
    unset($_SESSION['applied_coupon']);
    $cartDetails = getCartDetails();
    echo json_encode([
        'success' => true,
        'message' => 'Coupon removed.',
        'discount' => formatPrice(0),
        'grand_total' => formatPrice($cartDetails['grand_total'])
    ]);
    exit;
}

if ($action === 'apply') {
    if (empty($code)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid coupon code.']);
        exit;
    }

    $pdo = getDBConnection();
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 1 AND start_date <= ? AND end_date >= ? LIMIT 1");
    $stmt->execute([$code, $today, $today]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code.']);
        exit;
    }

    $cartDetails = getCartDetails();
    $subtotal = $cartDetails['subtotal'];

    if ($subtotal < (float)$coupon['min_order_amount']) {
        echo json_encode([
            'success' => false,
            'message' => 'This coupon requires a minimum cart value of ' . formatPrice($coupon['min_order_amount']) . '.'
        ]);
        exit;
    }

    // Calculate discount
    $discount = 0.00;
    if ($coupon['discount_type'] === 'percentage') {
        $discount = $subtotal * ((float)$coupon['discount_value'] / 100);
        if (!empty($coupon['max_discount']) && (float)$coupon['max_discount'] > 0) {
            $discount = min($discount, (float)$coupon['max_discount']);
        }
    } else {
        $discount = (float)$coupon['discount_value'];
    }

    $discount = min($discount, $subtotal);

    $_SESSION['applied_coupon'] = [
        'id' => (int)$coupon['id'],
        'code' => $coupon['code'],
        'discount_type' => $coupon['discount_type'],
        'discount_value' => (float)$coupon['discount_value'],
        'discount' => $discount
    ];

    $updatedCart = getCartDetails();

    echo json_encode([
        'success' => true,
        'message' => "Coupon {$coupon['code']} applied successfully! You saved " . formatPrice($discount),
        'discount_amount' => $discount,
        'discount_formatted' => formatPrice($discount),
        'grand_total' => formatPrice($updatedCart['grand_total'])
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request.']);
