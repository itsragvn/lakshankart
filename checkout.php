<?php
/**
 * Lakshan Kart - Checkout & Order Processing
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = getDBConnection();
$cart = getCartDetails();

if (empty($cart['items'])) {
    setFlash('warning', 'Your shopping bag is empty. Please add items before checking out.');
    header('Location: ' . BASE_URL . 'shop.php');
    exit;
}

$currentUser = getCurrentUser();
$savedAddresses = [];
if ($currentUser) {
    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
    $stmt->execute([$currentUser['id']]);
    $savedAddresses = $stmt->fetchAll();
}

$errors = [];

// Handle Order Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    }

    $customerName = sanitize($_POST['customer_name'] ?? '');
    $customerEmail = sanitize($_POST['customer_email'] ?? '');
    $customerPhone = sanitize($_POST['customer_phone'] ?? '');
    $addressLine1 = sanitize($_POST['address_line1'] ?? '');
    $addressLine2 = sanitize($_POST['address_line2'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $pincode = sanitize($_POST['pincode'] ?? '');
    $orderNotes = sanitize($_POST['order_notes'] ?? '');
    $paymentMethod = in_array($_POST['payment_method'] ?? '', ['COD', 'ONLINE']) ? $_POST['payment_method'] : 'COD';
    $saveAddress = isset($_POST['save_address']) && $currentUser;

    if (empty($customerName)) $errors[] = 'Customer full name is required.';
    if (empty($customerEmail) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (empty($customerPhone) || strlen($customerPhone) < 10) $errors[] = 'A valid 10-digit mobile number is required.';
    if (empty($addressLine1)) $errors[] = 'Delivery address is required.';
    if (empty($city)) $errors[] = 'City is required.';
    if (empty($state)) $errors[] = 'State is required.';
    if (empty($pincode) || strlen($pincode) < 6) $errors[] = 'A valid 6-digit Pincode is required.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $orderNumber = generateOrderNumber();
            $userId = $currentUser['id'] ?? null;
            $paymentStatus = ($paymentMethod === 'ONLINE') ? 'paid' : 'pending';
            $orderStatus = 'confirmed';

            // Insert into orders table
            $sql = "INSERT INTO orders (
                        order_number, user_id, customer_name, customer_email, customer_phone,
                        shipping_address, address_line2, city, state, pincode,
                        subtotal, discount_amount, coupon_code, shipping_fee, tax_amount, grand_total,
                        payment_method, payment_status, order_status, order_notes
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $orderNumber,
                $userId,
                $customerName,
                $customerEmail,
                $customerPhone,
                $addressLine1,
                $addressLine2,
                $city,
                $state,
                $pincode,
                $cart['subtotal'],
                $cart['discount'],
                $cart['coupon_code'],
                $cart['shipping'],
                $cart['tax'],
                $cart['grand_total'],
                $paymentMethod,
                $paymentStatus,
                $orderStatus,
                $orderNotes
            ]);

            $orderId = (int)$pdo->lastInsertId();

            // Insert order items & reduce stock
            $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, sku, variant_info, price, quantity, total_price, custom_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

            foreach ($cart['items'] as $item) {
                $variantInfo = $item['variant_value'] ? ($item['variant_name'] . ': ' . $item['variant_value']) : 'Standard';
                
                $itemStmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['product_name'],
                    $item['sku'],
                    $variantInfo,
                    $item['unit_price'],
                    $item['quantity'],
                    $item['item_total'],
                    $item['custom_data']
                ]);

                // Reduce stock & log audit
                recordStockMovement(
                    $item['product_id'],
                    $item['variant_id'],
                    'sold',
                    -$item['quantity'],
                    $orderNumber,
                    'Customer order: ' . $orderNumber
                );
            }

            // Record coupon usage if applied
            if (!empty($cart['coupon_code']) && !empty($_SESSION['applied_coupon']['id'])) {
                $cpnStmt = $pdo->prepare("INSERT INTO coupon_usage (coupon_id, user_id, order_id) VALUES (?, ?, ?)");
                $cpnStmt->execute([(int)$_SESSION['applied_coupon']['id'], $userId, $orderId]);
            }

            // Save new address if requested
            if ($saveAddress && $userId) {
                $addrStmt = $pdo->prepare("INSERT INTO addresses (user_id, name, phone, address_line1, address_line2, city, state, pincode, type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Home')");
                $addrStmt->execute([$userId, $customerName, $customerPhone, $addressLine1, $addressLine2, $city, $state, $pincode]);
            }

            // Clear Cart
            $pdo->prepare("DELETE FROM cart_items WHERE cart_id = ?")->execute([$cart['cart_id']]);
            unset($_SESSION['applied_coupon']);

            $pdo->commit();

            // Redirect to Success
            header('Location: ' . BASE_URL . 'order-success.php?order=' . urlencode($orderNumber));
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to process order: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Checkout";
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>cart.php" class="text-decoration-none text-muted">Cart</a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page">Checkout</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4 py-md-5">
    <h1 class="h3 fw-bold text-dark mb-4"><i class="bi bi-shield-check me-2 text-danger"></i> Secure Checkout</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger shadow-sm">
            <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-octagon me-2"></i> Please correct the following errors:</h6>
            <ul class="mb-0 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" id="checkoutForm">
        <?= getCsrfInput() ?>
        <div class="row g-4">
            <!-- Left: Delivery Information -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-3 p-4 bg-white mb-4">
                    <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">1. Delivery Address</h5>

                    <?php if (!empty($savedAddresses)): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Use a Saved Address:</label>
                            <select id="savedAddressSelector" class="form-select form-select-sm mb-3">
                                <option value="">-- Enter New Address --</option>
                                <?php foreach ($savedAddresses as $addr): ?>
                                    <option value="<?= htmlspecialchars(json_encode($addr)) ?>">
                                        <?= htmlspecialchars($addr['name']) ?> - <?= htmlspecialchars($addr['address_line1']) ?>, <?= htmlspecialchars($addr['city']) ?> (<?= htmlspecialchars($addr['pincode']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" id="custName" class="form-control" required value="<?= htmlspecialchars($_POST['customer_name'] ?? $currentUser['name'] ?? '') ?>" placeholder="First & Last Name">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Mobile Phone <span class="text-danger">*</span></label>
                            <input type="tel" name="customer_phone" id="custPhone" class="form-control" required value="<?= htmlspecialchars($_POST['customer_phone'] ?? $currentUser['phone'] ?? '') ?>" placeholder="10-digit mobile number">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="customer_email" id="custEmail" class="form-control" required value="<?= htmlspecialchars($_POST['customer_email'] ?? $currentUser['email'] ?? '') ?>" placeholder="Order updates will be sent here">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Street Address / Door No <span class="text-danger">*</span></label>
                            <input type="text" name="address_line1" id="custAddress1" class="form-control" required value="<?= htmlspecialchars($_POST['address_line1'] ?? '') ?>" placeholder="House/Flat No, Apartment, Street name">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Apartment / Landmark (Optional)</label>
                            <input type="text" name="address_line2" id="custAddress2" class="form-control" value="<?= htmlspecialchars($_POST['address_line2'] ?? '') ?>" placeholder="Near landmark or area details">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">City <span class="text-danger">*</span></label>
                            <input type="text" name="city" id="custCity" class="form-control" required value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" placeholder="e.g. Chennai">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">State <span class="text-danger">*</span></label>
                            <input type="text" name="state" id="custState" class="form-control" required value="<?= htmlspecialchars($_POST['state'] ?? 'Tamil Nadu') ?>" placeholder="State">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Pincode <span class="text-danger">*</span></label>
                            <input type="text" name="pincode" id="custPincode" class="form-control" required value="<?= htmlspecialchars($_POST['pincode'] ?? '') ?>" placeholder="6-digit PIN">
                        </div>

                        <?php if ($currentUser): ?>
                            <div class="col-12">
                                <div class="form-check small">
                                    <input class="form-check-input" type="checkbox" name="save_address" value="1" id="chkSaveAddress" checked>
                                    <label class="form-check-label text-secondary" for="chkSaveAddress">
                                        Save this address to my account for faster checkouts
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Order Instructions / Notes (Optional)</label>
                            <textarea name="order_notes" rows="2" class="form-control" placeholder="Special delivery notes, gate codes, or gift remarks..."><?= htmlspecialchars($_POST['order_notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Payment Selection -->
                <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                    <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">2. Payment Method</h5>
                    
                    <div class="form-check p-3 border rounded-3 mb-3 bg-light">
                        <input class="form-check-input ms-0 me-3" type="radio" name="payment_method" id="payCOD" value="COD" checked>
                        <label class="form-check-label fw-bold text-dark d-flex align-items-center gap-2" for="payCOD">
                            <i class="bi bi-cash-coin text-success fs-4"></i>
                            <div>
                                <div>Cash on Delivery (COD)</div>
                                <div class="text-muted fw-normal small">Pay cash or UPI directly to our delivery executive when your parcel arrives.</div>
                            </div>
                        </label>
                    </div>

                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input ms-0 me-3" type="radio" name="payment_method" id="payOnline" value="ONLINE">
                        <label class="form-check-label fw-bold text-dark d-flex align-items-center gap-2" for="payOnline">
                            <i class="bi bi-credit-card text-primary fs-4"></i>
                            <div>
                                <div>Online Payment (UPI, Credit/Debit Card, NetBanking)</div>
                                <div class="text-muted fw-normal small">Instant instant verification via secure 256-bit payment gateway.</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Right: Order Review & Submit -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-3 p-4 bg-white sticky-top" style="top: 100px;">
                    <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Order Summary (<?= $cart['item_count'] ?> items)</h5>

                    <div class="overflow-auto pe-1 mb-3" style="max-height: 240px;">
                        <?php foreach ($cart['items'] as $item): ?>
                            <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                                <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold small text-dark line-clamp-1"><?= htmlspecialchars($item['product_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Qty: <?= $item['quantity'] ?> <?= $item['variant_value'] ? ' &bull; ' . htmlspecialchars($item['variant_value']) : '' ?></div>
                                </div>
                                <div class="fw-bold small text-dark"><?= formatPrice($item['item_total']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Subtotal:</span>
                        <span class="fw-bold text-dark"><?= formatPrice($cart['subtotal']) ?></span>
                    </div>

                    <?php if ($cart['discount'] > 0): ?>
                        <div class="d-flex justify-content-between mb-2 small text-success">
                            <span>Coupon Discount (<?= htmlspecialchars($cart['coupon_code']) ?>):</span>
                            <span class="fw-bold">- <?= formatPrice($cart['discount']) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Delivery Charges:</span>
                        <span class="fw-bold"><?= $cart['shipping'] > 0 ? formatPrice($cart['shipping']) : '<span class="text-success">FREE</span>' ?></span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-4 fs-5 fw-bold">
                        <span>Total Payable:</span>
                        <span class="text-danger"><?= formatPrice($cart['grand_total']) ?></span>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" name="place_order" class="btn btn-lakshan-primary py-3 fw-bold fs-6">
                            <i class="bi bi-lock-fill me-1"></i> Place Order Now
                        </button>
                    </div>

                    <div class="mt-3 text-center small text-muted">
                        By placing your order, you agree to Lakshan Kart's <a href="<?= BASE_URL ?>page.php?type=terms" class="text-decoration-underline" target="_blank">Terms of Service</a> & <a href="<?= BASE_URL ?>page.php?type=privacy" class="text-decoration-underline" target="_blank">Privacy Policy</a>.
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selector = document.getElementById('savedAddressSelector');
    if (selector) {
        selector.addEventListener('change', function() {
            if (!this.value) return;
            try {
                const addr = JSON.parse(this.value);
                document.getElementById('custName').value = addr.name || '';
                document.getElementById('custPhone').value = addr.phone || '';
                document.getElementById('custAddress1').value = addr.address_line1 || '';
                document.getElementById('custAddress2').value = addr.address_line2 || '';
                document.getElementById('custCity').value = addr.city || '';
                document.getElementById('custState').value = addr.state || '';
                document.getElementById('custPincode').value = addr.pincode || '';
            } catch (e) {}
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
