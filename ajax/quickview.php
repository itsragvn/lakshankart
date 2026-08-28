<?php
/**
 * Quick View Modal AJAX Handler
 * Lakshan Kart
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$productId = (int)($_GET['id'] ?? 0);
if ($productId <= 0) {
    echo '<div class="alert alert-warning">Invalid product ID.</div>';
    exit;
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug 
                       FROM products p 
                       JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ? AND p.status = 1 LIMIT 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    echo '<div class="alert alert-danger">Product not found.</div>';
    exit;
}

// Fetch Variants
$stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
$stmt->execute([$productId]);
$variants = $stmt->fetchAll();

$discount = getDiscountPercentage((float)$product['regular_price'], (float)$product['sale_price']);
$imgUrl = getProductPrimaryImage($productId, $product['name']);
?>

<div class="row g-4">
    <div class="col-md-6">
        <div class="rounded border overflow-hidden bg-light text-center">
            <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="img-fluid" style="max-height: 380px; object-fit: contain;">
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-uppercase text-muted small fw-bold mb-1"><?= htmlspecialchars($product['category_name']) ?></div>
        <h4 class="fw-bold text-dark mb-2"><?= htmlspecialchars($product['name']) ?></h4>
        
        <div class="d-flex align-items-center gap-2 mb-3">
            <div class="text-warning small">
                <i class="bi bi-star-fill"></i>
                <i class="bi bi-star-fill"></i>
                <i class="bi bi-star-fill"></i>
                <i class="bi bi-star-fill"></i>
                <i class="bi bi-star-half"></i>
            </div>
            <span class="text-muted small">SKU: <strong><?= htmlspecialchars($product['sku']) ?></strong></span>
        </div>

        <div class="d-flex align-items-baseline gap-2 mb-3">
            <span class="fs-4 fw-bold text-danger"><?= formatPrice($product['sale_price']) ?></span>
            <?php if ((float)$product['regular_price'] > (float)$product['sale_price']): ?>
                <span class="text-muted text-decoration-line-through"><?= formatPrice($product['regular_price']) ?></span>
                <span class="badge bg-danger ms-1">-<?= $discount ?>% OFF</span>
            <?php endif; ?>
        </div>

        <p class="small text-secondary mb-3"><?= htmlspecialchars($product['short_description'] ?? '') ?></p>

        <?php if (!empty($variants)): ?>
            <div class="mb-3">
                <label class="form-label small fw-bold">Select Option / Variant:</label>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($variants as $idx => $v): ?>
                        <div class="form-check form-check-inline p-0 m-0">
                            <input type="radio" class="btn-check quick-variant-radio" name="quick_variant_id" id="qv_opt_<?= $v['id'] ?>" value="<?= $v['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                            <label class="btn btn-outline-dark btn-sm" for="qv_opt_<?= $v['id'] ?>">
                                <?= htmlspecialchars($v['variant_value']) ?>
                                <?php if (!empty($v['sale_price'])): ?>
                                    (<?= formatPrice($v['sale_price']) ?>)
                                <?php endif; ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="quantity-control">
                <button type="button" class="qty-btn qty-minus">-</button>
                <input type="number" id="quickViewQty" class="qty-input" value="1" min="1" max="<?= (int)$product['stock_quantity'] ?>">
                <button type="button" class="qty-btn qty-plus">+</button>
            </div>
            <button type="button" class="btn btn-lakshan-primary flex-grow-1 btn-add-to-cart-ajax" 
                    data-product-id="<?= $product['id'] ?>" 
                    onclick="this.dataset.quantity = document.getElementById('quickViewQty').value; const v = document.querySelector('input[name=\'quick_variant_id\']:checked'); if(v) this.dataset.variantId = v.value;">
                <i class="bi bi-bag-plus me-1"></i> Add to Cart
            </button>
        </div>

        <div class="border-top pt-3 text-center">
            <a href="<?= BASE_URL ?>product.php?slug=<?= urlencode($product['slug']) ?>" class="btn btn-link text-decoration-none small fw-bold text-danger">
                View Full Product Details &rarr;
            </a>
        </div>
    </div>
</div>
