<?php
/**
 * Lakshan Kart - Printable Professional Tax Invoice
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdminLogin();

$pdo = getDBConnection();
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    die("Invalid Order ID");
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die("Order not found");
}

$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

$siteName = getSetting('site_name', APP_NAME);
$address = getSetting('address', 'No. 128, Anna Salai, Chennai, Tamil Nadu 600002');
$phone = getSetting('phone', '+91 98765 43210');
$email = getSetting('email', 'support@lakshankart.com');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice - <?= htmlspecialchars($order['order_number']) ?> | <?= htmlspecialchars($siteName) ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            font-size: 13px;
        }
        .invoice-box {
            max-width: 850px;
            margin: 30px auto;
            padding: 40px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .brand-title {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            color: #851226;
            font-size: 26px;
        }
        .brand-title span {
            color: #c59b27;
        }
        .invoice-badge {
            background: #851226;
            color: #fff;
            padding: 4px 12px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        @media print {
            body { background: #fff; }
            .invoice-box { border: none; box-shadow: none; padding: 0; margin: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="container text-center my-3 no-print">
    <button onclick="window.print()" class="btn btn-danger btn-sm px-4 fw-bold shadow-sm">
        <i class="bi bi-printer"></i> Print / Download PDF Invoice
    </button>
    <a href="<?= ADMIN_URL ?>orders/view.php?id=<?= $orderId ?>" class="btn btn-outline-secondary btn-sm ms-2">
        Back to Order
    </a>
</div>

<div class="invoice-box">
    <!-- Invoice Header -->
    <div class="row align-items-center mb-4 pb-3 border-bottom">
        <div class="col-6">
            <div class="brand-title">LAKSHAN <span>KART</span></div>
            <div class="text-muted small"><?= htmlspecialchars($address) ?></div>
            <div class="text-muted small">Phone: <?= htmlspecialchars($phone) ?> &bull; Email: <?= htmlspecialchars($email) ?></div>
            <div class="text-muted small">GSTIN / Tax ID: <strong>33AAAAA0000A1Z5</strong></div>
        </div>
        <div class="col-6 text-end">
            <span class="invoice-badge">Original Tax Invoice</span>
            <div class="fw-bold fs-5 mt-2 text-dark">#<?= htmlspecialchars($order['order_number']) ?></div>
            <div class="text-muted small">Date: <?= date('d M Y', strtotime($order['created_at'])) ?></div>
            <div class="text-muted small">Payment: <strong><?= htmlspecialchars($order['payment_method']) ?></strong> (<?= strtoupper($order['payment_status']) ?>)</div>
        </div>
    </div>

    <!-- Billed & Shipped To -->
    <div class="row mb-4">
        <div class="col-6">
            <h6 class="fw-bold text-uppercase small text-secondary">Customer & Billing Details:</h6>
            <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($order['customer_name']) ?></div>
            <div class="text-muted small">Phone: <?= htmlspecialchars($order['customer_phone']) ?></div>
            <div class="text-muted small">Email: <?= htmlspecialchars($order['customer_email']) ?></div>
        </div>
        <div class="col-6 text-end">
            <h6 class="fw-bold text-uppercase small text-secondary">Delivery Destination:</h6>
            <div class="text-dark small">
                <?= htmlspecialchars($order['shipping_address']) ?><br>
                <?= !empty($order['address_line2']) ? htmlspecialchars($order['address_line2']) . '<br>' : '' ?>
                <?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['state']) ?> - <strong><?= htmlspecialchars($order['pincode']) ?></strong>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <table class="table table-bordered mb-4">
        <thead class="table-light small text-uppercase">
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 50%;">Product Description</th>
                <th style="width: 15%;">SKU</th>
                <th style="width: 15%;" class="text-end">Unit Price</th>
                <th style="width: 5%;" class="text-center">Qty</th>
                <th style="width: 10%;" class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $idx => $it): ?>
                <tr>
                    <td class="text-center"><?= $idx + 1 ?></td>
                    <td>
                        <div class="fw-bold text-dark"><?= htmlspecialchars($it['product_name']) ?></div>
                        <div class="text-muted" style="font-size: 11px;"><?= htmlspecialchars($it['variant_info'] ?? 'Standard') ?></div>
                        <?php if ($it['custom_data']): ?>
                            <div class="text-danger small fst-italic"><?= htmlspecialchars($it['custom_data']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><code><?= htmlspecialchars($it['sku'] ?? 'N/A') ?></code></td>
                    <td class="text-end"><?= formatPrice($it['price']) ?></td>
                    <td class="text-center"><?= $it['quantity'] ?></td>
                    <td class="text-end fw-bold"><?= formatPrice($it['total_price']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals Breakdown -->
    <div class="row justify-content-end mb-4">
        <div class="col-5">
            <table class="table table-sm table-borderless small mb-0">
                <tr>
                    <td class="text-muted">Item Subtotal:</td>
                    <td class="text-end fw-bold"><?= formatPrice($order['subtotal']) ?></td>
                </tr>
                <?php if ((float)$order['discount_amount'] > 0): ?>
                    <tr class="text-success">
                        <td>Discount (<?= htmlspecialchars($order['coupon_code'] ?? '') ?>):</td>
                        <td class="text-end fw-bold">- <?= formatPrice($order['discount_amount']) ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="text-muted">Delivery Charges:</td>
                    <td class="text-end fw-bold"><?= (float)$order['shipping_fee'] > 0 ? formatPrice($order['shipping_fee']) : 'FREE' ?></td>
                </tr>
                <?php if ((float)$order['tax_amount'] > 0): ?>
                    <tr>
                        <td class="text-muted">Taxes & GST:</td>
                        <td class="text-end"><?= formatPrice($order['tax_amount']) ?></td>
                    </tr>
                <?php endif; ?>
                <tr class="border-top">
                    <td class="fs-6 fw-bold text-dark">Invoice Total:</td>
                    <td class="text-end fs-6 fw-bold text-danger"><?= formatPrice($order['grand_total']) ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Footer Remarks & Terms -->
    <div class="border-top pt-3 small text-muted text-center" style="font-size: 11px;">
        <div class="fw-bold mb-1">Thank you for shopping with Lakshan Kart!</div>
        <p class="mb-0">This is a computer-generated tax invoice. For returns or support queries, email <strong><?= htmlspecialchars($email) ?></strong> or WhatsApp <strong>+<?= htmlspecialchars($phone) ?></strong>.</p>
    </div>
</div>

</body>
</html>
