<?php
/**
 * Global Footer Component
 * Lakshan Kart
 */

declare(strict_types=1);

$settings = getSettings();
$freeShippingThreshold = (float)($settings['free_shipping_threshold'] ?? 999);
?>

<!-- Luxury Indian Footer -->
<footer class="site-footer">
    <div class="container-fluid px-lg-4">
        <div class="row g-4 mb-4">
            <!-- 1. Brand & Contact Information -->
            <div class="col-lg-4 col-md-6">
                <div class="brand-insignia text-white mb-2">
                    <div>LAKSHAN <span class="gold-span">KART</span></div>
                    <span class="brand-subtext text-warning">Pure Lifestyle & Essentials</span>
                </div>
                <p class="small text-white-50 mt-3 mb-3" style="max-width: 340px;">
                    <?= htmlspecialchars($settings['footer_about'] ?? 'Your trusted destination for authentic 100% Combed Cotton Polo T-Shirts, traditional Cold-Pressed Marachekku Oils, and freshly baked celebration cakes direct from Tamil Nadu.') ?>
                </p>
                <div class="small text-white-50">
                    <div class="mb-1"><i class="bi bi-geo-alt-fill text-warning me-2"></i> <?= htmlspecialchars($settings['address'] ?? 'No. 128, Anna Salai, Chennai, Tamil Nadu 600002') ?></div>
                    <div class="mb-1"><i class="bi bi-telephone-fill text-warning me-2"></i> <?= htmlspecialchars($settings['phone'] ?? '+91 98765 43210') ?></div>
                    <div><i class="bi bi-envelope-fill text-warning me-2"></i> <?= htmlspecialchars($settings['email'] ?? 'support@lakshankart.com') ?></div>
                </div>
            </div>

            <!-- 2. Shop Categories -->
            <div class="col-lg-3 col-md-6">
                <h5 class="footer-heading">Shop Collections</h5>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>shop.php?category=plain-mens-polo-t-shirts"><i class="bi bi-chevron-right small text-warning me-1"></i> Plain Men's Polo T-Shirts</a></li>
                    <li><a href="<?= BASE_URL ?>shop.php?category=kids-wear"><i class="bi bi-chevron-right small text-warning me-1"></i> Kids Wear Collection</a></li>
                    <li><a href="<?= BASE_URL ?>shop.php?category=girls-wear"><i class="bi bi-chevron-right small text-warning me-1"></i> Girls Ethnic & Casual</a></li>
                    <li><a href="<?= BASE_URL ?>shop.php?category=ladies-wear"><i class="bi bi-chevron-right small text-warning me-1"></i> Ladies Cotton & Silk Wear</a></li>
                    <li><a href="<?= BASE_URL ?>shop.php?category=coconut-oil"><i class="bi bi-chevron-right small text-warning me-1"></i> Cold-Pressed Coconut Oil</a></li>
                    <li><a href="<?= BASE_URL ?>shop.php?category=cakes"><i class="bi bi-chevron-right small text-warning me-1"></i> Fresh Celebration Cakes</a></li>
                </ul>
            </div>

            <!-- 3. Customer Care & Policies -->
            <div class="col-lg-2 col-md-6">
                <h5 class="footer-heading">Customer Care</h5>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>track-order.php"><i class="bi bi-chevron-right small text-warning me-1"></i> Track Your Order</a></li>
                    <li><a href="<?= BASE_URL ?>account.php"><i class="bi bi-chevron-right small text-warning me-1"></i> My Account</a></li>
                    <li><a href="<?= BASE_URL ?>page.php?slug=shipping-policy"><i class="bi bi-chevron-right small text-warning me-1"></i> Shipping Policy</a></li>
                    <li><a href="<?= BASE_URL ?>page.php?slug=return-policy"><i class="bi bi-chevron-right small text-warning me-1"></i> Return & Exchange</a></li>
                    <li><a href="<?= BASE_URL ?>page.php?slug=privacy-policy"><i class="bi bi-chevron-right small text-warning me-1"></i> Privacy Policy</a></li>
                    <li><a href="<?= BASE_URL ?>page.php?slug=terms"><i class="bi bi-chevron-right small text-warning me-1"></i> Terms & Conditions</a></li>
                </ul>
            </div>

            <!-- 4. Fast Assistance & Security -->
            <div class="col-lg-3 col-md-6">
                <h5 class="footer-heading">Need Quick Help?</h5>
                <p class="small text-white-50 mb-3">Chat with our personal shopping assistants on WhatsApp for instant sizing, fabric details, or order status.</p>
                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $settings['whatsapp'] ?? '919876543210') ?>" target="_blank" class="btn btn-success btn-sm w-100 py-2 fw-bold mb-3 shadow-sm">
                    <i class="bi bi-whatsapp me-2"></i> Chat with Us on WhatsApp
                </a>
                <div class="p-2 rounded bg-dark border border-secondary small text-white-50 text-center">
                    <i class="bi bi-shield-lock-fill text-warning me-1"></i> 256-Bit SSL Encrypted & Secure Checkout
                </div>
            </div>
        </div>

        <!-- Payment Badges & Bottom Copyright -->
        <div class="footer-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                &copy; <?= date('Y') ?> <strong><?= htmlspecialchars(APP_NAME) ?></strong>. All Rights Reserved. Crafted with care for pure living.
            </div>
            <div class="d-flex align-items-center gap-2 text-white-50 small flex-wrap">
                <span class="text-warning fw-bold">Accepted Modes:</span>
                <span class="badge bg-dark border">UPI (GPay / PhonePe / Paytm)</span>
                <span class="badge bg-dark border">RuPay / Visa / Mastercard</span>
                <span class="badge bg-dark border">Net Banking</span>
                <span class="badge bg-dark border">Cash on Delivery (COD)</span>
            </div>
        </div>
    </div>
</footer>

<!-- Floating WhatsApp Action -->
<a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $settings['whatsapp'] ?? '919876543210') ?>" target="_blank" class="whatsapp-float" aria-label="Order on WhatsApp">
    <i class="bi bi-whatsapp fs-5"></i>
    <span>Order on WhatsApp</span>
</a>

<!-- Offcanvas Cart Drawer -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas" aria-labelledby="cartOffcanvasLabel" style="width: 420px; max-width: 90vw;">
    <div class="offcanvas-header bg-dark text-white border-bottom border-warning">
        <h6 class="offcanvas-title fw-bold" id="cartOffcanvasLabel">
            <i class="bi bi-bag-check-fill text-warning me-2"></i> Shopping Bag (<span class="cart-badge-count"><?= $cartData['item_count'] ?></span>)
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-direction-column flex-column" id="cartDrawerBody">
        <!-- Rendered via AJAX / Main JS -->
        <div class="p-3 bg-light border-bottom text-center small">
            <?php 
                $needed = max(0, $freeShippingThreshold - (float)$cartData['subtotal']);
                $pct = min(100, (int)((float)$cartData['subtotal'] / $freeShippingThreshold * 100));
            ?>
            <?php if ($needed <= 0): ?>
                <div class="text-success fw-bold"><i class="bi bi-check-circle-fill"></i> You unlocked FREE Delivery across India!</div>
            <?php else: ?>
                <div>Add <strong><?= formatPrice($needed) ?></strong> more for <strong>FREE Delivery</strong>!</div>
                <div class="progress mt-2" style="height: 6px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $pct ?>%"></div>
                </div>
            <?php endif; ?>
        </div>

        <div class="flex-grow-1 p-3 overflow-y-auto" id="cartDrawerItemsList">
            <?php if (empty($cartData['items'])): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-bag-x display-4 text-secondary mb-3 d-block"></i>
                    <h6>Your shopping bag is empty</h6>
                    <p class="small">Explore our latest arrivals and luxury essentials.</p>
                    <a href="<?= BASE_URL ?>shop.php" class="btn btn-lakshan-primary btn-sm px-4">Start Shopping</a>
                </div>
            <?php else: ?>
                <?php foreach ($cartData['items'] as $it): 
                    $pImg = $it['image'] ?? getProductPrimaryImage((int)$it['product_id'], $it['product_name']);
                    $variantLabel = !empty($it['variant_value']) ? ($it['variant_name'] . ': ' . $it['variant_value']) : 'Standard';
                ?>
                    <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom position-relative">
                        <img src="<?= htmlspecialchars($pImg) ?>" alt="Prod" class="rounded border" style="width: 60px; height: 60px; object-fit: cover;">
                        <div class="flex-grow-1">
                            <div class="fw-bold text-dark small text-truncate" style="max-width: 200px;"><?= htmlspecialchars($it['product_name']) ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($variantLabel) ?></div>
                            <div class="fw-bold text-danger small mt-1"><?= formatPrice($it['unit_price']) ?> &times; <?= $it['quantity'] ?> = <?= formatPrice($it['item_total']) ?></div>
                        </div>
                        <button type="button" class="btn btn-link text-danger p-0 btn-remove-cart" data-cart-id="<?= $it['cart_item_id'] ?>" title="Remove item">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (!empty($cartData['items'])): ?>
            <div class="p-3 bg-light border-top">
                <div class="d-flex justify-content-between fw-bold mb-2">
                    <span>Subtotal:</span>
                    <span class="text-danger cart-subtotal-display"><?= formatPrice($cartData['subtotal']) ?></span>
                </div>
                <div class="d-grid gap-2">
                    <a href="<?= BASE_URL ?>cart.php" class="btn btn-outline-dark btn-sm py-2 fw-bold">View Bag & Apply Coupon</a>
                    <a href="<?= BASE_URL ?>checkout.php" class="btn btn-lakshan-primary btn-sm py-2 fw-bold">Proceed to Checkout &rarr;</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick View Modal Container -->
<div class="modal fade" id="quickViewModal" tabindex="-1" aria-labelledby="quickViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" id="quickViewModalContent">
            <!-- Loaded via AJAX -->
        </div>
    </div>
</div>

<!-- Global Toast Notification Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    <div id="globalToast" class="toast align-items-center text-white border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fw-bold" id="globalToastBody">Action completed.</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
</script>
<script src="<?= ASSETS_URL ?>js/main.js?v=2.2"></script>
<?php if (basename($_SERVER['PHP_SELF']) === 'shop.php'): ?>
    <script src="<?= ASSETS_URL ?>js/shop.js?v=2.2"></script>
<?php endif; ?>

</body>
</html>
