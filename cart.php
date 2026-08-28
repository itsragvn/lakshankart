<?php
/**
 * Lakshan Kart - Dedicated Shopping Cart Page
 */

declare(strict_types=1);

$pageTitle = "Shopping Cart";
require_once __DIR__ . '/includes/header.php';

$cart = getCartDetails();
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page">Shopping Bag</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4 py-md-5">
    <h1 class="h3 fw-bold text-dark mb-4"><i class="bi bi-bag me-2 text-danger"></i> Your Shopping Bag (<?= $cart['item_count'] ?> items)</h1>

    <?php if (empty($cart['items'])): ?>
        <div class="card border-0 shadow-sm rounded-3 p-5 text-center bg-white my-4">
            <i class="bi bi-cart-x text-muted display-1"></i>
            <h4 class="fw-bold mt-3">Your shopping bag is empty</h4>
            <p class="text-muted">Explore our authentic polo t-shirts, festive wear, traditional oils, and freshly baked cakes.</p>
            <div class="mt-3">
                <a href="<?= BASE_URL ?>shop.php" class="btn btn-lakshan-primary px-4 py-2">Continue Shopping &rarr;</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Left: Cart Items List -->
            <div class="col-lg-8">
                <!-- Free Shipping Progress -->
                <div class="alert alert-warning d-flex align-items-center mb-4 shadow-sm border-0 bg-warning bg-opacity-10 text-dark">
                    <i class="bi bi-truck text-warning fs-3 me-3"></i>
                    <div>
                        <?php if ($cart['amount_to_free_shipping'] <= 0): ?>
                            <span class="fw-bold text-success">Congratulations! You've unlocked FREE Delivery across India!</span>
                        <?php else: ?>
                            <span>Shop for <strong><?= formatPrice($cart['amount_to_free_shipping']) ?></strong> more to get <strong>FREE Delivery</strong>!</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3 overflow-hidden bg-white mb-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase text-secondary">
                                <tr>
                                    <th style="width: 45%;">Product</th>
                                    <th style="width: 18%;">Price</th>
                                    <th style="width: 20%;">Quantity</th>
                                    <th style="width: 17%;" class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart['items'] as $item): ?>
                                    <tr id="cart-row-<?= $item['cart_item_id'] ?>">
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="rounded" style="width: 65px; height: 65px; object-fit: cover;">
                                                <div>
                                                    <a href="<?= BASE_URL ?>product.php?slug=<?= urlencode($item['product_slug']) ?>" class="fw-bold text-dark text-decoration-none small d-block">
                                                        <?= htmlspecialchars($item['product_name']) ?>
                                                    </a>
                                                    <?php if ($item['variant_value']): ?>
                                                        <span class="badge bg-light text-muted border small"><?= htmlspecialchars($item['variant_name'] . ': ' . $item['variant_value']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($item['custom_data']): ?>
                                                        <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-info-circle"></i> <?= htmlspecialchars($item['custom_data']) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark small"><?= formatPrice($item['unit_price']) ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="quantity-control" style="transform: scale(0.9);">
                                                    <button type="button" class="qty-btn qty-minus" onclick="updateCartQty(<?= $item['cart_item_id'] ?>, -1)">-</button>
                                                    <input type="number" id="cart-qty-<?= $item['cart_item_id'] ?>" class="qty-input" value="<?= $item['quantity'] ?>" min="1" readonly>
                                                    <button type="button" class="qty-btn qty-plus" onclick="updateCartQty(<?= $item['cart_item_id'] ?>, 1)">+</button>
                                                </div>
                                                <button type="button" class="btn btn-link text-danger p-0 ms-1" onclick="removeCartItem(<?= $item['cart_item_id'] ?>)" title="Remove item">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            <span class="fw-bold text-danger"><?= formatPrice($item['item_total']) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="<?= BASE_URL ?>shop.php" class="btn btn-outline-dark btn-sm"><i class="bi bi-arrow-left me-1"></i> Continue Shopping</a>
                </div>
            </div>

            <!-- Right: Summary & Coupons -->
            <div class="col-lg-4">
                <!-- Coupon Box -->
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white mb-4">
                    <h6 class="fw-bold text-dark mb-2"><i class="bi bi-tag text-danger me-1"></i> Apply Discount Coupon</h6>
                    <form id="couponApplyForm" class="d-flex gap-2">
                        <input type="text" id="couponCodeInput" class="form-control text-uppercase" placeholder="e.g. LAKSHAN10" value="<?= htmlspecialchars($cart['coupon_code'] ?? '') ?>">
                        <button type="button" id="btnApplyCoupon" class="btn btn-dark text-nowrap">Apply</button>
                    </form>
                    <?php if (!empty($cart['coupon_code'])): ?>
                        <div class="d-flex justify-content-between align-items-center mt-2 p-2 bg-success-subtle text-success rounded small">
                            <span><i class="bi bi-check-circle-fill me-1"></i> Coupon <strong><?= htmlspecialchars($cart['coupon_code']) ?></strong> active</span>
                            <button type="button" id="btnRemoveCoupon" class="btn btn-link text-danger p-0 text-decoration-none small fw-bold">Remove</button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Order Calculation -->
                <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                    <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Order Summary</h5>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Subtotal:</span>
                        <span class="fw-bold text-dark" id="summarySubtotal"><?= formatPrice($cart['subtotal']) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small text-success" id="summaryDiscountRow" style="<?= $cart['discount'] > 0 ? '' : 'display:none;' ?>">
                        <span>Coupon Discount:</span>
                        <span class="fw-bold" id="summaryDiscount">- <?= formatPrice($cart['discount']) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Delivery Charges:</span>
                        <span class="fw-bold" id="summaryShipping"><?= $cart['shipping'] > 0 ? formatPrice($cart['shipping']) : '<span class="text-success">FREE</span>' ?></span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-4 fs-5 fw-bold">
                        <span>Grand Total:</span>
                        <span class="text-danger" id="summaryGrandTotal"><?= formatPrice($cart['grand_total']) ?></span>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="<?= BASE_URL ?>checkout.php" class="btn btn-lakshan-primary py-3 fw-bold fs-6">
                            Proceed to Checkout &rarr;
                        </a>
                    </div>

                    <div class="text-center text-muted small mt-3">
                        <i class="bi bi-shield-lock me-1"></i> Safe & Secure 256-bit SSL Checkout
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateCartQty(cartItemId, delta) {
    const input = document.getElementById('cart-qty-' + cartItemId);
    if (!input) return;
    let qty = parseInt(input.value, 10) + delta;
    if (qty < 1) return;

    const fd = new FormData();
    fd.append('action', 'update');
    fd.append('cart_item_id', cartItemId);
    fd.append('quantity', qty);

    fetch('<?= BASE_URL ?>ajax/cart.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                window.showLakshanToast(data.message || 'Error updating item', 'danger');
            }
        });
}

function removeCartItem(cartItemId) {
    if (!confirm('Are you sure you want to remove this product from your bag?')) return;
    const fd = new FormData();
    fd.append('action', 'remove');
    fd.append('cart_item_id', cartItemId);

    fetch('<?= BASE_URL ?>ajax/cart.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            }
        });
}

// Coupon Handlers
document.addEventListener('DOMContentLoaded', function() {
    const applyBtn = document.getElementById('btnApplyCoupon');
    const removeBtn = document.getElementById('btnRemoveCoupon');
    const couponInput = document.getElementById('couponCodeInput');

    if (applyBtn) {
        applyBtn.addEventListener('click', function() {
            const code = couponInput.value.trim();
            if (!code) {
                window.showLakshanToast('Please enter a coupon code', 'warning');
                return;
            }
            const fd = new FormData();
            fd.append('action', 'apply');
            fd.append('code', code);

            fetch('<?= BASE_URL ?>ajax/coupon.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.showLakshanToast(data.message, 'success');
                        setTimeout(() => window.location.reload(), 600);
                    } else {
                        window.showLakshanToast(data.message, 'danger');
                    }
                });
        });
    }

    if (removeBtn) {
        removeBtn.addEventListener('click', function() {
            const fd = new FormData();
            fd.append('action', 'remove');
            fetch('<?= BASE_URL ?>ajax/coupon.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    window.location.reload();
                });
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
