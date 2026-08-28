<?php
/**
 * Admin Order Details & Status Workflow Updater
 */

declare(strict_types=1);

$adminTitle = "Order Details";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    header('Location: ' . ADMIN_URL . 'orders/');
    exit;
}

// Handle Status / Tracking Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $newOrderStatus = $_POST['order_status'] ?? 'pending';
    $newPaymentStatus = $_POST['payment_status'] ?? 'pending';
    $trackingNum = sanitize($_POST['tracking_number'] ?? '');
    $deliveryPartner = sanitize($_POST['delivery_partner'] ?? '');

    // If order was changed to cancelled, restore stock if previous wasn't cancelled
    $currentStatus = $pdo->query("SELECT order_status, order_number FROM orders WHERE id = $orderId")->fetch();
    if ($currentStatus && $currentStatus['order_status'] !== 'cancelled' && $newOrderStatus === 'cancelled') {
        $items = $pdo->query("SELECT * FROM order_items WHERE order_id = $orderId")->fetchAll();
        foreach ($items as $it) {
            recordStockMovement((int)$it['product_id'], null, 'returned', (int)$it['quantity'], $currentStatus['order_number'], 'Order cancellation restore');
        }
    }

    $stmt = $pdo->prepare("UPDATE orders SET order_status = ?, payment_status = ?, tracking_number = ?, delivery_partner = ? WHERE id = ?");
    $stmt->execute([$newOrderStatus, $newPaymentStatus, $trackingNum, $deliveryPartner, $orderId]);

    setFlash('success', 'Order status and delivery partner details updated successfully.');
    header('Location: ' . ADMIN_URL . 'orders/view.php?id=' . $orderId);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('danger', 'Order not found.');
    header('Location: ' . ADMIN_URL . 'orders/');
    exit;
}

// Fetch Order Items
$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Order #<?= htmlspecialchars($order['order_number']) ?></h4>
        <p class="text-muted small mb-0">Placed on <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= ADMIN_URL ?>orders/invoice.php?id=<?= $orderId ?>" target="_blank" class="btn btn-dark btn-sm">
            <i class="bi bi-printer me-1"></i> Print Tax Invoice
        </a>
        <a href="<?= ADMIN_URL ?>orders/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Orders</a>
    </div>
</div>

<div class="row g-4">
    <!-- Left: Order Items & Financials -->
    <div class="col-lg-8">
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <h6 class="admin-card-title">Order Items (<?= count($items) ?> items)</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Unit Price</th>
                            <th>Qty</th>
                            <th class="text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): 
                            $img = getProductPrimaryImage((int)$it['product_id'], $it['product_name']);
                        ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= htmlspecialchars($img) ?>" alt="Img" class="rounded" style="width: 46px; height: 46px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($it['product_name']) ?></div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                SKU: <?= htmlspecialchars($it['sku'] ?? 'N/A') ?> &bull; <?= htmlspecialchars($it['variant_info'] ?? 'Standard') ?>
                                            </div>
                                            <?php if ($it['custom_data']): ?>
                                                <div class="text-danger small fst-italic"><i class="bi bi-gift"></i> <?= htmlspecialchars($it['custom_data']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= formatPrice($it['price']) ?></td>
                                <td><?= $it['quantity'] ?></td>
                                <td class="text-end fw-bold text-dark"><?= formatPrice($it['total_price']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="p-3 bg-light border-top">
                <div class="row justify-content-end">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Subtotal:</span>
                            <span class="fw-bold"><?= formatPrice($order['subtotal']) ?></span>
                        </div>
                        <?php if ((float)$order['discount_amount'] > 0): ?>
                            <div class="d-flex justify-content-between small mb-1 text-success">
                                <span>Coupon Discount (<?= htmlspecialchars($order['coupon_code'] ?? '') ?>):</span>
                                <span class="fw-bold">- <?= formatPrice($order['discount_amount']) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Shipping Charges:</span>
                            <span><?= (float)$order['shipping_fee'] > 0 ? formatPrice($order['shipping_fee']) : 'FREE' ?></span>
                        </div>
                        <?php if ((float)$order['tax_amount'] > 0): ?>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">GST / Tax:</span>
                                <span><?= formatPrice($order['tax_amount']) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between fs-6 fw-bold border-top pt-2 mt-2">
                            <span>Grand Total:</span>
                            <span class="text-danger"><?= formatPrice($order['grand_total']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($order['order_notes'])): ?>
            <div class="admin-card">
                <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-chat-left-text me-2"></i> Customer Order Notes</h6></div>
                <div class="admin-card-body">
                    <p class="text-secondary small mb-0"><?= nl2br(htmlspecialchars($order['order_notes'])) ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right: Status Update & Shipping Details -->
    <div class="col-lg-4">
        <!-- Order & Payment Status Form -->
        <div class="admin-card mb-4">
            <div class="admin-card-header"><h6 class="admin-card-title">Order Processing Status</h6></div>
            <div class="admin-card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Order Fulfillment Stage</label>
                        <select name="order_status" class="form-select">
                            <option value="pending" <?= $order['order_status'] === 'pending' ? 'selected' : '' ?>>Pending Review</option>
                            <option value="confirmed" <?= $order['order_status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="processing" <?= $order['order_status'] === 'processing' ? 'selected' : '' ?>>Processing / Packing</option>
                            <option value="packed" <?= $order['order_status'] === 'packed' ? 'selected' : '' ?>>Packed & Ready</option>
                            <option value="shipped" <?= $order['order_status'] === 'shipped' ? 'selected' : '' ?>>Dispatched / Shipped</option>
                            <option value="out_for_delivery" <?= $order['order_status'] === 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                            <option value="delivered" <?= $order['order_status'] === 'delivered' ? 'selected' : '' ?>>Delivered to Customer</option>
                            <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            <option value="returned" <?= $order['order_status'] === 'returned' ? 'selected' : '' ?>>Returned</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Payment Status (<?= htmlspecialchars($order['payment_method']) ?>)</label>
                        <select name="payment_status" class="form-select">
                            <option value="pending" <?= $order['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending Payment</option>
                            <option value="paid" <?= $order['payment_status'] === 'paid' ? 'selected' : '' ?>>Payment Confirmed / Paid</option>
                            <option value="failed" <?= $order['payment_status'] === 'failed' ? 'selected' : '' ?>>Payment Failed</option>
                            <option value="refunded" <?= $order['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Courier / Delivery Partner</label>
                        <input type="text" name="delivery_partner" class="form-control form-control-sm" placeholder="e.g. Blue Dart, Delhivery, Local Courier" value="<?= htmlspecialchars($order['delivery_partner'] ?? '') ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold">AWB / Courier Tracking Number</label>
                        <input type="text" name="tracking_number" class="form-control form-control-sm" placeholder="e.g. BLD123984812" value="<?= htmlspecialchars($order['tracking_number'] ?? '') ?>">
                    </div>

                    <div class="d-grid">
                        <button type="submit" name="update_order_status" class="btn btn-lakshan-primary btn-sm py-2 fw-bold">
                            <i class="bi bi-save me-1"></i> Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Customer & Delivery Address Card -->
        <div class="admin-card">
            <div class="admin-card-header"><h6 class="admin-card-title">Customer & Delivery Details</h6></div>
            <div class="admin-card-body small">
                <div class="mb-3">
                    <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($order['customer_name']) ?></div>
                    <div class="text-muted"><i class="bi bi-telephone me-1"></i> <?= htmlspecialchars($order['customer_phone']) ?></div>
                    <div class="text-muted"><i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($order['customer_email']) ?></div>
                </div>
                <hr>
                <div>
                    <label class="fw-bold text-secondary text-uppercase small mb-1">Shipping Address:</label>
                    <div class="text-dark">
                        <?= htmlspecialchars($order['shipping_address']) ?><br>
                        <?= !empty($order['address_line2']) ? htmlspecialchars($order['address_line2']) . '<br>' : '' ?>
                        <?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['state']) ?> - <strong><?= htmlspecialchars($order['pincode']) ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
