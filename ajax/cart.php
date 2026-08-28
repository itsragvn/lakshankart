<?php
/**
 * AJAX Cart Handler
 * Lakshan Kart
 */

declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$cartId = getOrCreateCartId();

try {
    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $variantId = !empty($_POST['variant_id']) ? (int)$_POST['variant_id'] : null;
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        $customData = !empty($_POST['custom_data']) ? sanitize($_POST['custom_data']) : null;

        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product selected.']);
            exit;
        }

        // Verify product exists and check stock
        $stmt = $pdo->prepare("SELECT id, name, stock_quantity, status FROM products WHERE id = ? AND status = 1 LIMIT 1");
        $stmt->execute([$productId]);
        $prod = $stmt->fetch();

        if (!$prod) {
            echo json_encode(['success' => false, 'message' => 'Product is currently unavailable.']);
            exit;
        }

        $availableStock = (int)$prod['stock_quantity'];
        if ($variantId) {
            $stmt = $pdo->prepare("SELECT stock_quantity FROM product_variants WHERE id = ? AND product_id = ? LIMIT 1");
            $stmt->execute([$variantId, $productId]);
            $vStock = $stmt->fetchColumn();
            if ($vStock !== false) {
                $availableStock = (int)$vStock;
            }
        }

        if ($availableStock <= 0) {
            echo json_encode(['success' => false, 'message' => 'Sorry, this item is out of stock!']);
            exit;
        }

        // Check if item already in cart
        if ($variantId) {
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_id = ? LIMIT 1");
            $stmt->execute([$cartId, $productId, $variantId]);
        } else {
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_id IS NULL LIMIT 1");
            $stmt->execute([$cartId, $productId]);
        }
        $existing = $stmt->fetch();

        if ($existing) {
            $newQty = min($availableStock, (int)$existing['quantity'] + $quantity);
            $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ?, custom_data = COALESCE(?, custom_data) WHERE id = ?");
            $stmt->execute([$newQty, $customData, $existing['id']]);
        } else {
            $insertQty = min($availableStock, $quantity);
            $stmt = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, variant_id, quantity, custom_data) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$cartId, $productId, $variantId, $insertQty, $customData]);
        }

        $cartDetails = getCartDetails();
        echo json_encode([
            'success' => true,
            'message' => 'Added to your bag successfully!',
            'cart_count' => $cartDetails['item_count'],
            'subtotal' => formatPrice($cartDetails['subtotal']),
            'grand_total' => formatPrice($cartDetails['grand_total'])
        ]);
        exit;
    }

    if ($action === 'update') {
        $cartItemId = (int)($_POST['cart_item_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);

        if ($cartItemId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid cart item.']);
            exit;
        }

        if ($quantity <= 0) {
            $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND cart_id = ?");
            $stmt->execute([$cartItemId, $cartId]);
        } else {
            $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND cart_id = ?");
            $stmt->execute([$quantity, $cartItemId, $cartId]);
        }

        $cartDetails = getCartDetails();
        echo json_encode([
            'success' => true,
            'message' => 'Cart updated.',
            'cart_count' => $cartDetails['item_count'],
            'subtotal' => formatPrice($cartDetails['subtotal']),
            'shipping' => $cartDetails['shipping'] > 0 ? formatPrice($cartDetails['shipping']) : 'FREE',
            'discount' => formatPrice($cartDetails['discount']),
            'grand_total' => formatPrice($cartDetails['grand_total'])
        ]);
        exit;
    }

    if ($action === 'remove') {
        $cartItemId = (int)($_POST['cart_item_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND cart_id = ?");
        $stmt->execute([$cartItemId, $cartId]);

        $cartDetails = getCartDetails();
        echo json_encode([
            'success' => true,
            'message' => 'Item removed from cart.',
            'cart_count' => $cartDetails['item_count'],
            'subtotal' => formatPrice($cartDetails['subtotal']),
            'grand_total' => formatPrice($cartDetails['grand_total'])
        ]);
        exit;
    }

    if ($action === 'get_drawer') {
        $cartDetails = getCartDetails();
        ob_start();
        if (empty($cartDetails['items'])) {
            ?>
            <div class="text-center py-5 my-auto">
                <i class="bi bi-cart-x text-muted display-3"></i>
                <h6 class="mt-3 fw-bold">Your cart is empty</h6>
                <p class="text-muted small">Explore our collections and add items to your cart.</p>
                <a href="<?= BASE_URL ?>shop.php" class="btn btn-sm btn-lakshan-primary mt-2">Start Shopping</a>
            </div>
            <?php
        } else {
            ?>
            <div class="p-2 mb-3 bg-light rounded border text-center small">
                <?php if ($cartDetails['amount_to_free_shipping'] <= 0): ?>
                    <span class="text-success fw-bold"><i class="bi bi-truck me-1"></i> You've unlocked FREE Delivery!</span>
                <?php else: ?>
                    <span>Add <strong><?= formatPrice($cartDetails['amount_to_free_shipping']) ?></strong> more for <strong>FREE Shipping</strong>!</span>
                <?php endif; ?>
            </div>

            <div class="flex-grow-1 overflow-auto pe-1">
                <?php foreach ($cartDetails['items'] as $item): ?>
                    <div class="cart-item-row">
                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="cart-item-img">
                        <div class="flex-grow-1">
                            <div class="fw-semibold small text-dark line-clamp-1"><?= htmlspecialchars($item['product_name']) ?></div>
                            <?php if ($item['variant_value']): ?>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($item['variant_name'] . ': ' . $item['variant_value']) ?></div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="fw-bold text-danger small"><?= formatPrice($item['unit_price']) ?> &times; <?= $item['quantity'] ?></span>
                                <span class="fw-bold text-dark small"><?= formatPrice($item['item_total']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="border-top pt-3 mt-auto">
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Subtotal:</span>
                    <span class="fw-bold"><?= formatPrice($cartDetails['subtotal']) ?></span>
                </div>
                <?php if ($cartDetails['discount'] > 0): ?>
                    <div class="d-flex justify-content-between mb-1 small text-success">
                        <span>Discount:</span>
                        <span class="fw-bold">- <?= formatPrice($cartDetails['discount']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Estimated Shipping:</span>
                    <span class="fw-bold"><?= $cartDetails['shipping'] > 0 ? formatPrice($cartDetails['shipping']) : '<span class="text-success">FREE</span>' ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 fs-6 fw-bold border-top pt-2">
                    <span>Total:</span>
                    <span class="text-danger"><?= formatPrice($cartDetails['grand_total']) ?></span>
                </div>
                <div class="d-grid gap-2">
                    <a href="<?= BASE_URL ?>checkout.php" class="btn btn-lakshan-primary">Proceed to Checkout</a>
                    <a href="<?= BASE_URL ?>cart.php" class="btn btn-outline-secondary btn-sm">View Full Cart & Apply Coupons</a>
                </div>
            </div>
            <?php
        }
        $html = ob_get_clean();

        echo json_encode([
            'success' => true,
            'html' => $html,
            'cart_count' => $cartDetails['item_count']
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
