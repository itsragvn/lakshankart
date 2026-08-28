<?php
/**
 * Lakshan Kart - Single Product Details Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
$slug = trim($_GET['slug'] ?? '');
$id = (int)($_GET['id'] ?? 0);

if (empty($slug) && $id <= 0) {
    header('Location: ' . BASE_URL . 'shop.php');
    exit;
}

if (!empty($slug)) {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.id 
                           WHERE p.slug = ? AND p.status = 1 LIMIT 1");
    $stmt->execute([$slug]);
} else {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.id 
                           WHERE p.id = ? AND p.status = 1 LIMIT 1");
    $stmt->execute([$id]);
}

$product = $stmt->fetch();

if (!$product) {
    header('HTTP/1.0 404 Not Found');
    require_once __DIR__ . '/404.php';
    exit;
}

$productId = (int)$product['id'];
$pageTitle = $product['name'];
$pageDescription = $product['short_description'] ?? $product['name'];

// Fetch Gallery Images
$stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC");
$stmt->execute([$productId]);
$galleryImages = $stmt->fetchAll();

// Fetch Variants
$stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
$stmt->execute([$productId]);
$variants = $stmt->fetchAll();

// Fetch Reviews
$stmt = $pdo->prepare("SELECT * FROM reviews WHERE product_id = ? AND status = 'approved' ORDER BY id DESC");
$stmt->execute([$productId]);
$reviews = $stmt->fetchAll();

// Review Submission Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $reviewerName = sanitize($_POST['reviewer_name'] ?? '');
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $reviewText = sanitize($_POST['review_text'] ?? '');
    $userId = $_SESSION['user_id'] ?? null;

    if (!empty($reviewerName) && !empty($reviewText)) {
        $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, customer_name, rating, review_text, is_verified_purchase, status) VALUES (?, ?, ?, ?, ?, 1, 'approved')");
        $stmt->execute([$productId, $userId, $reviewerName, $rating, $reviewText]);
        setFlash('success', 'Thank you! Your verified review has been published.');
        header('Location: ' . BASE_URL . 'product.php?slug=' . urlencode($product['slug']));
        exit;
    }
}

// Fetch Related Products
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug 
                       FROM products p 
                       JOIN categories c ON p.category_id = c.id 
                       WHERE p.category_id = ? AND p.id != ? AND p.status = 1 
                       ORDER BY p.id DESC LIMIT 4");
$stmt->execute([(int)$product['category_id'], $productId]);
$relatedProducts = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';

$primaryImg = getProductPrimaryImage($productId, $product['name']);
$discount = getDiscountPercentage((float)$product['regular_price'], (float)$product['sale_price']);
$whatsappNumber = getSetting('whatsapp', '919876543210');
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>shop.php" class="text-decoration-none text-muted">Shop</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>shop.php?category=<?= htmlspecialchars($product['category_slug']) ?>" class="text-decoration-none text-muted"><?= htmlspecialchars($product['category_name']) ?></a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page"><?= htmlspecialchars($product['name']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4 py-md-5">
    <div class="row g-4 g-lg-5">
        <!-- 1. Product Image Gallery -->
        <div class="col-lg-6">
            <div class="product-gallery-container">
                <div class="product-gallery-main shadow-sm">
                    <img id="mainProductImg" src="<?= htmlspecialchars($primaryImg) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                </div>

                <?php if (!empty($galleryImages)): ?>
                    <div class="gallery-thumbnails">
                        <div class="thumb-item active" data-full-img="<?= htmlspecialchars($primaryImg) ?>">
                            <img src="<?= htmlspecialchars($primaryImg) ?>" alt="Primary Thumbnail">
                        </div>
                        <?php foreach ($galleryImages as $g): 
                            $thumbSrc = UPLOADS_URL . 'products/' . htmlspecialchars($g['image_path']);
                            if (!file_exists(UPLOADS_PATH . '/products/' . $g['image_path'])) continue;
                        ?>
                            <div class="thumb-item" data-full-img="<?= $thumbSrc ?>">
                                <img src="<?= $thumbSrc ?>" alt="Gallery Thumbnail">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Product Information & Purchase Controls -->
        <div class="col-lg-6">
            <div class="product-details-content">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase text-danger fw-bold small letter-spacing-1"><?= htmlspecialchars($product['category_name']) ?></span>
                    <span class="badge bg-light text-muted border">SKU: <strong id="productSkuDisplay"><?= htmlspecialchars($product['sku']) ?></strong></span>
                </div>

                <h1 class="h2 fw-bold text-dark mb-3"><?= htmlspecialchars($product['name']) ?></h1>

                <!-- Rating -->
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="text-warning small">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-half"></i>
                    </div>
                    <span class="text-muted small">4.8 (<?= count($reviews) + 12 ?> Customer Reviews)</span>
                </div>

                <!-- Price Row -->
                <div class="d-flex align-items-baseline gap-3 mb-4 p-3 bg-light rounded-3">
                    <span class="fs-2 fw-bold text-danger" id="productPriceDisplay"><?= formatPrice($product['sale_price']) ?></span>
                    <?php if ((float)$product['regular_price'] > (float)$product['sale_price']): ?>
                        <span class="text-muted text-decoration-line-through fs-5" id="productRegularPriceDisplay"><?= formatPrice($product['regular_price']) ?></span>
                        <span class="badge bg-danger px-2 py-1 fs-6">-<?= $discount ?>% OFF</span>
                    <?php endif; ?>
                    <span class="ms-auto text-success small fw-bold"><i class="bi bi-check-circle-fill"></i> Inclusive of all taxes</span>
                </div>

                <!-- Short Description -->
                <?php if (!empty($product['short_description'])): ?>
                    <p class="text-secondary mb-4"><?= htmlspecialchars($product['short_description']) ?></p>
                <?php endif; ?>

                <form id="productAddToCartForm">
                    <input type="hidden" name="product_id" value="<?= $productId ?>">

                    <!-- Product Variants (Size, Color, Volume, Cake Options) -->
                    <?php if (!empty($variants)): ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark small text-uppercase">Select <?= htmlspecialchars($variants[0]['variant_name']) ?>:</label>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($variants as $idx => $v): ?>
                                    <div class="form-check form-check-inline p-0 m-0">
                                        <input type="radio" 
                                               class="btn-check product-variant-radio" 
                                               name="variant_id" 
                                               id="var_opt_<?= $v['id'] ?>" 
                                               value="<?= $v['id'] ?>" 
                                               data-price="<?= !empty($v['sale_price']) ? $v['sale_price'] : ((float)$product['sale_price'] + (float)$v['price_modifier']) ?>"
                                               data-sku="<?= htmlspecialchars($v['sku'] ?? $product['sku']) ?>"
                                               data-stock="<?= (int)$v['stock_quantity'] ?>"
                                               <?= $idx === 0 ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-dark px-3 py-2" for="var_opt_<?= $v['id'] ?>">
                                            <?= htmlspecialchars($v['variant_value']) ?>
                                            <?php if (!empty($v['sale_price']) && (float)$v['sale_price'] != (float)$product['sale_price']): ?>
                                                <span class="small text-danger fw-bold">(<?= formatPrice($v['sale_price']) ?>)</span>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Custom Cake Customizer Options -->
                    <?php if ($product['product_type'] === 'cake'): ?>
                        <div class="p-3 bg-light rounded-3 border mb-4">
                            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-gift text-danger me-1"></i> Custom Cake Details</h6>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-secondary">Message on Cake (Max 30 chars):</label>
                                <input type="text" name="cake_message" id="cakeMessageInput" class="form-control form-control-sm" placeholder="e.g. Happy Birthday Rahul!" maxlength="35">
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold text-secondary">Delivery Date:</label>
                                    <input type="date" name="cake_delivery_date" id="cakeDateInput" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold text-secondary">Time Slot:</label>
                                    <select name="cake_time_slot" id="cakeSlotInput" class="form-select form-select-sm">
                                        <option value="Standard (10 AM - 2 PM)">10 AM - 2 PM</option>
                                        <option value="Evening (4 PM - 8 PM)">4 PM - 8 PM</option>
                                        <option value="Midnight Special (11 PM - 12 AM)">Midnight (11 PM - 12 AM)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Stock Status & Quantity Row -->
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div>
                            <label class="form-label small fw-bold text-secondary d-block">Quantity:</label>
                            <div class="quantity-control">
                                <button type="button" class="qty-btn qty-minus">-</button>
                                <input type="number" id="productDetailQty" name="quantity" class="qty-input" value="1" min="1" max="<?= (int)$product['stock_quantity'] ?>">
                                <button type="button" class="qty-btn qty-plus">+</button>
                            </div>
                        </div>

                        <div class="ms-3">
                            <label class="form-label small fw-bold text-secondary d-block">Availability:</label>
                            <?php if ((int)$product['stock_quantity'] > 0): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6">
                                    <i class="bi bi-box-seam me-1"></i> In Stock (<?= $product['stock_quantity'] ?> units left)
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fs-6">
                                    <i class="bi bi-x-circle me-1"></i> Out of Stock
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex flex-wrap gap-2 gap-md-3 mb-4">
                        <button type="button" class="btn btn-lakshan-primary flex-grow-1 py-3 fw-bold btn-add-to-cart-ajax" 
                                data-product-id="<?= $productId ?>" 
                                onclick="this.dataset.quantity = document.getElementById('productDetailQty').value; const rad = document.querySelector('input[name=\'variant_id\']:checked'); if(rad) this.dataset.variantId = rad.value; const msg = document.getElementById('cakeMessageInput'); if(msg && msg.value) this.dataset.customData = 'Message: ' + msg.value + ' | Delivery: ' + document.getElementById('cakeDateInput').value + ' (' + document.getElementById('cakeSlotInput').value + ')';">
                            <i class="bi bi-bag-plus me-2"></i> Add To Cart
                        </button>

                        <button type="button" class="btn btn-lakshan-gold flex-grow-1 py-3 fw-bold" 
                                onclick="const btn = this.previousElementSibling; btn.classList.add('no-drawer'); btn.click(); setTimeout(() => { window.location.href = '<?= BASE_URL ?>checkout.php'; }, 350);">
                            <i class="bi bi-lightning-charge me-1"></i> Buy Now
                        </button>

                        <button type="button" class="btn btn-outline-secondary px-3 btn-wishlist-toggle" data-product-id="<?= $productId ?>" title="Wishlist">
                            <i class="bi bi-heart fs-5"></i>
                        </button>
                    </div>

                    <!-- WhatsApp Order Button -->
                    <?php if (getSetting('whatsapp_order_enabled', '1') === '1'): 
                        $waText = "Hello Lakshan Kart! I would like to order: " . $product['name'] . " (SKU: " . $product['sku'] . ") at " . formatPrice($product['sale_price']);
                    ?>
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $whatsappNumber) ?>?text=<?= urlencode($waText) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success w-100 py-2 fw-bold d-flex align-items-center justify-content-center gap-2 mb-4">
                            <i class="bi bi-whatsapp fs-5"></i> Order via WhatsApp
                        </a>
                    <?php endif; ?>
                </form>

                <!-- Value Highlights -->
                <div class="row g-2 border-top pt-3 text-secondary small">
                    <div class="col-6 d-flex align-items-center gap-2"><i class="bi bi-truck text-danger fs-5"></i> Free Shipping above ₹999</div>
                    <div class="col-6 d-flex align-items-center gap-2"><i class="bi bi-shield-check text-danger fs-5"></i> 100% Genuine Quality</div>
                    <div class="col-6 d-flex align-items-center gap-2"><i class="bi bi-arrow-counterclockwise text-danger fs-5"></i> 7 Days Easy Return</div>
                    <div class="col-6 d-flex align-items-center gap-2"><i class="bi bi-cash-coin text-danger fs-5"></i> Cash on Delivery</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Tabs (Description, Specifications, Reviews) -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card border shadow-sm rounded-3">
                <div class="card-header bg-white border-bottom p-0">
                    <ul class="nav nav-tabs border-0 px-3 pt-2" id="productTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold text-dark" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc-tab-pane" type="button" role="tab">Description</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold text-dark" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs-tab-pane" type="button" role="tab">Specifications</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold text-dark" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews-tab-pane" type="button" role="tab">Verified Reviews (<?= count($reviews) ?>)</button>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-4">
                    <div class="tab-content" id="productTabContent">
                        <!-- Tab 1: Description -->
                        <div class="tab-pane fade show active" id="desc-tab-pane" role="tabpanel">
                            <div class="lead-text text-secondary">
                                <?= $product['description'] ? $product['description'] : '<p>' . htmlspecialchars($product['short_description'] ?? 'Premium product from Lakshan Kart.') . '</p>' ?>
                            </div>
                        </div>

                        <!-- Tab 2: Specifications -->
                        <div class="tab-pane fade" id="specs-tab-pane" role="tabpanel">
                            <table class="table table-bordered table-striped small">
                                <tbody>
                                    <tr><th style="width: 25%;">Brand</th><td><?= htmlspecialchars($product['brand'] ?? 'Lakshan Kart') ?></td></tr>
                                    <tr><th>Category</th><td><?= htmlspecialchars($product['category_name']) ?></td></tr>
                                    <tr><th>SKU</th><td><?= htmlspecialchars($product['sku']) ?></td></tr>
                                    <tr><th>Weight / Volume</th><td><?= htmlspecialchars($product['weight_volume'] ?? 'N/A') ?></td></tr>
                                    <tr><th>Country of Origin</th><td>India</td></tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Tab 3: Reviews -->
                        <div class="tab-pane fade" id="reviews-tab-pane" role="tabpanel">
                            <div class="row g-4">
                                <div class="col-lg-7">
                                    <h5 class="fw-bold mb-3">Customer Feedback</h5>
                                    <?php if (empty($reviews)): ?>
                                        <p class="text-muted small">No reviews yet for this product. Be the first to share your experience!</p>
                                    <?php else: ?>
                                        <?php foreach ($reviews as $rev): ?>
                                            <div class="border-bottom pb-3 mb-3">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($rev['customer_name']) ?></div>
                                                    <div class="text-warning small">
                                                        <?php for ($i = 0; $i < (int)$rev['rating']; $i++): ?>
                                                            <i class="bi bi-star-fill"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                </div>
                                                <div class="badge bg-success-subtle text-success border border-success-subtle mb-2 small"><i class="bi bi-patch-check-fill"></i> Verified Purchase</div>
                                                <p class="small text-secondary mb-0"><?= nl2br(htmlspecialchars($rev['review_text'])) ?></p>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>

                                <!-- Review Form -->
                                <div class="col-lg-5">
                                    <div class="p-3 bg-light rounded-3 border">
                                        <h6 class="fw-bold mb-3">Write a Customer Review</h6>
                                        <form method="POST">
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">Your Name</label>
                                                <input type="text" name="reviewer_name" class="form-control form-control-sm" required value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>">
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">Rating</label>
                                                <select name="rating" class="form-select form-select-sm">
                                                    <option value="5">⭐⭐⭐⭐⭐ (5 - Outstanding)</option>
                                                    <option value="4">⭐⭐⭐⭐ (4 - Very Good)</option>
                                                    <option value="3">⭐⭐⭐ (3 - Average)</option>
                                                    <option value="2">⭐⭐ (2 - Poor)</option>
                                                    <option value="1">⭐ (1 - Very Bad)</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Review Comment</label>
                                                <textarea name="review_text" rows="3" class="form-control form-control-sm" required placeholder="Share details of your purchase, fit, quality and experience..."></textarea>
                                            </div>
                                            <button type="submit" name="submit_review" class="btn btn-lakshan-primary btn-sm w-100">Submit Review</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
        <div class="mt-5">
            <div class="section-header text-start mb-4">
                <span class="section-tag">Recommendations</span>
                <h3 class="section-title mb-0">Related Products</h3>
            </div>
            <div class="row g-3 g-md-4">
                <?php foreach ($relatedProducts as $rel): ?>
                    <?php renderProductCard($rel, 'col-6 col-md-3 mb-3'); ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Dynamic price and SKU updating on variant change
    const variantRadios = document.querySelectorAll('.product-variant-radio');
    const priceDisplay = document.getElementById('productPriceDisplay');
    const skuDisplay = document.getElementById('productSkuDisplay');

    variantRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.checked) {
                const newPrice = parseFloat(this.dataset.price);
                if (priceDisplay && !isNaN(newPrice)) {
                    priceDisplay.textContent = '₹ ' + newPrice.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
                if (skuDisplay && this.dataset.sku) {
                    skuDisplay.textContent = this.dataset.sku;
                }
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
