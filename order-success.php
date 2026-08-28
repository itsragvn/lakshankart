<?php
/**
 * Lakshan Kart - Order Success Confirmation Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
$orderNumber = trim($_GET['order'] ?? '');

if (empty($orderNumber)) {
    header('Location: ' . BASE_URL);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: ' . BASE_URL);
    exit;
}

// Fetch Order Items
$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$order['id']]);
$items = $stmt->fetchAll();

$pageTitle = "Order Confirmed - " . $order['order_number'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white text-center p-4 p-md-5">
                <div class="mb-3">
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <i class="bi bi-check-circle-fill display-4"></i>
                    </div>
                </div>

                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6 mx-auto mb-2">Order Successfully Placed</span>
                <h2 class="fw-bold text-dark mb-2">Thank you, <?= htmlspecialchars($order['customer_name']) ?>!</h2>
                <p class="text-secondary mb-4">Your order reference is <strong class="text-danger fs-5"><?= htmlspecialchars($order['order_number']) ?></strong>. We've sent an order confirmation summary to <strong><?= htmlspecialchars($order['customer_email']) ?></strong>.</p>

                <!-- Order Timeline Preview -->
                <div class="p-3 bg-light rounded-3 border mb-4 text-start">
                    <h6 class="fw-bold mb-3 text-secondary text-uppercase small">Delivery Progress</h6>
                    <div class="order-timeline">
                        <div class="timeline-step completed">
                            <div class="timeline-icon"><i class="bi bi-bag-check"></i></div>
                            <div class="timeline-label">Placed</div>
                        </div>
                        <div class="timeline-step active">
                            <div class="timeline-icon"><i class="bi bi-patch-check"></i></div>
                            <div class="timeline-label">Confirmed</div>
                        </div>
                        <div class="timeline-step">
                            <div class="timeline-icon"><i class="bi bi-box-seam"></i></div>
                            <div class="timeline-label">Packed</div>
                        </div>
                        <div class="timeline-step">
                            <div class="timeline-icon"><i class="bi bi-truck"></i></div>
                            <div class="timeline-label">Shipped</div>
                        </div>
                        <div class="timeline-step">
                            <div class="timeline-icon"><i class="bi bi-house-door"></i></div>
                            <div class="timeline-label">Delivered</div>
                        </div>
                    </div>
                </div>

                <!-- Items & Summary -->
                <div class="text-start border rounded-3 p-3 mb-4">
                    <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">Order Items</h6>
                    <?php foreach ($items as $it): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div class="fw-semibold text-dark small"><?= htmlspecialchars($it['product_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($it['variant_info'] ?? '') ?> &bull; Qty: <?= $it['quantity'] ?></div>
                                <?php if ($it['custom_data']): ?>
                                    <div class="text-secondary small fst-italic"><?= htmlspecialchars($it['custom_data']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="fw-bold text-dark small"><?= formatPrice($it['total_price']) ?></div>
                        </div>
                    <?php endforeach; ?>

                    <div class="pt-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Subtotal:</span>
                            <span><?= formatPrice($order['subtotal']) ?></span>
                        </div>
                        <?php if ((float)$order['discount_amount'] > 0): ?>
                            <div class="d-flex justify-content-between small mb-1 text-success">
                                <span>Discount:</span>
                                <span>- <?= formatPrice($order['discount_amount']) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Delivery:</span>
                            <span><?= (float)$order['shipping_fee'] > 0 ? formatPrice($order['shipping_fee']) : 'FREE' ?></span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold fs-6 border-top pt-2 mt-2">
                            <span>Total (<?= htmlspecialchars($order['payment_method']) ?>):</span>
                            <span class="text-danger"><?= formatPrice($order['grand_total']) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Shipping Address Block -->
                <div class="text-start p-3 bg-light rounded-3 border mb-4 small">
                    <div class="fw-bold text-dark mb-1">Delivery Destination:</div>
                    <div class="text-secondary">
                        <?= htmlspecialchars($order['customer_name']) ?><br>
                        <?= htmlspecialchars($order['shipping_address']) ?><br>
                        <?= !empty($order['address_line2']) ? htmlspecialchars($order['address_line2']) . '<br>' : '' ?>
                        <?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['state']) ?> - <?= htmlspecialchars($order['pincode']) ?><br>
                        Phone: <?= htmlspecialchars($order['customer_phone']) ?>
                    </div>
                </div>

                <!-- Actions -->
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= BASE_URL ?>track-order.php?order=<?= urlencode($order['order_number']) ?>&contact=<?= urlencode($order['customer_phone']) ?>" class="btn btn-outline-danger">
                        <i class="bi bi-geo-alt me-1"></i> Track Live Status
                    </a>
                    <a href="<?= BASE_URL ?>shop.php" class="btn btn-lakshan-primary">
                        <i class="bi bi-bag me-1"></i> Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
