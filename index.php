<?php
/**
 * Homepage - Lakshan Kart
 * Luxury Indian E-Commerce Shopping Experience
 */

declare(strict_types=1);

$customTitle = "Lakshan Kart | Premium Lifestyle, Apparel & Pure Essentials";
$metaDescription = "Shop Plain Men's Polo T-Shirts, Kids Wear, Ladies Wear, Traditional Cold-Pressed Coconut Oil, and Artisanal Fresh Cakes at Lakshan Kart.";

require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();

// Fetch Hero Banners
$heroBanners = $pdo->query("SELECT * FROM banners WHERE banner_type = 'hero' AND status = 1 ORDER BY display_order ASC, id DESC LIMIT 5")->fetchAll();
if (empty($heroBanners)) {
    $heroBanners = [
        [
            'title' => "Pure Elegance in Every Thread & Drop",
            'subtitle' => "Discover Premium 220 GSM Men's Polo T-Shirts, Authentic Cold-Pressed Oils & Artisanal Fresh Cakes.",
            'button_text' => "Explore Collections",
            'button_url' => "shop.php",
            'desktop_image' => ""
        ]
    ];
}

// Fetch All Categories for Explore Grid
$categories = $pdo->query("SELECT c.*, COUNT(p.id) as total_products 
                           FROM categories c 
                           LEFT JOIN products p ON c.id = p.category_id AND p.status = 1 
                           WHERE c.status = 1 
                           GROUP BY c.id 
                           ORDER BY c.display_order ASC, c.id ASC")->fetchAll();

// Fetch 10 Products for Curated For You Tabs (5 Columns x 2 Rows)
function getCuratedProducts(PDO $pdo, string $customWhere = '', string $orderBy = 'id DESC', int $limit = 10): array {
    $where = "status = 1" . ($customWhere ? " AND ($customWhere)" : "");
    $stmt = $pdo->query("SELECT * FROM products WHERE $where ORDER BY $orderBy LIMIT $limit");
    $items = $stmt->fetchAll();
    if (count($items) < $limit) {
        $existingIds = array_column($items, 'id');
        $notIn = !empty($existingIds) ? " AND id NOT IN (" . implode(',', array_map('intval', $existingIds)) . ")" : "";
        $needed = $limit - count($items);
        $fillers = $pdo->query("SELECT * FROM products WHERE status = 1 $notIn ORDER BY id ASC LIMIT $needed")->fetchAll();
        $items = array_merge($items, $fillers);
    }
    return $items;
}

$newArrivals = getCuratedProducts($pdo, '', 'id DESC', 10);
$bestSellers = getCuratedProducts($pdo, 'is_bestseller = 1', 'id ASC', 10);
$featuredProds = getCuratedProducts($pdo, 'is_featured = 1', 'id DESC', 10);
$trendingProds = getCuratedProducts($pdo, 'is_trending = 1 OR regular_price > sale_price', 'sale_price ASC', 10);
?>

<!-- 1. Hero Carousel Slider -->
<section class="hero-slider-section">
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="6000">
        <div class="carousel-indicators">
            <?php foreach ($heroBanners as $idx => $b): ?>
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $idx ?>" class="<?= $idx === 0 ? 'active' : '' ?>" aria-current="<?= $idx === 0 ? 'true' : 'false' ?>"></button>
            <?php endforeach; ?>
        </div>

        <div class="carousel-inner">
            <?php foreach ($heroBanners as $idx => $b): 
                $bgImg = !empty($b['desktop_image']) && file_exists(UPLOADS_PATH . '/banners/' . $b['desktop_image'])
                    ? UPLOADS_URL . 'banners/' . $b['desktop_image']
                    : generatePlaceholderSvg($b['title'], 1920, 650);
            ?>
                <div class="carousel-item hero-slide-item <?= $idx === 0 ? 'active' : '' ?>" style="background-image: url('<?= $bgImg ?>');">
                    <div class="hero-slide-overlay"></div>
                    <div class="container-fluid px-lg-5">
                        <div class="row align-items-center">
                            <div class="col-lg-8 col-xl-7">
                                <div class="hero-slide-content">
                                    <span class="hero-pill-badge">
                                        <i class="bi bi-patch-check-fill text-warning"></i> Certified Indian Pure Living
                                    </span>
                                    <h1 class="hero-main-heading"><?= htmlspecialchars($b['title']) ?></h1>
                                    <p class="hero-subheading"><?= htmlspecialchars($b['subtitle']) ?></p>
                                    <div class="d-flex flex-wrap gap-3">
                                        <a href="<?= BASE_URL . htmlspecialchars($b['button_url'] ?? 'shop.php') ?>" class="btn btn-lakshan-primary px-4 py-3 fw-bold">
                                            <?= htmlspecialchars($b['button_text'] ?? 'Shop Now') ?> <i class="bi bi-arrow-right ms-2"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>shop.php?category=plain-mens-polo-t-shirts" class="btn btn-outline-light px-4 py-3 fw-bold">
                                            Men's Polo Collection
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
</section>

<!-- 2. Trust Pillars / Benefits Strip -->
<section class="trust-pillars-section">
    <div class="container-fluid px-lg-4">
        <div class="row g-3 g-lg-4 justify-content-between">
            <div class="col-6 col-md-4 col-lg">
                <div class="trust-pillar-card">
                    <div class="trust-icon-box"><i class="bi bi-truck"></i></div>
                    <div>
                        <div class="trust-title">Free Shipping</div>
                        <div class="trust-desc">On all orders above ₹999</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg">
                <div class="trust-pillar-card">
                    <div class="trust-icon-box"><i class="bi bi-cash-coin"></i></div>
                    <div>
                        <div class="trust-title">Cash on Delivery</div>
                        <div class="trust-desc">Pay at your doorstep</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg">
                <div class="trust-pillar-card">
                    <div class="trust-icon-box"><i class="bi bi-award-fill"></i></div>
                    <div>
                        <div class="trust-title">100% Pure Quality</div>
                        <div class="trust-desc">Combed cotton & pure oils</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg">
                <div class="trust-pillar-card">
                    <div class="trust-icon-box"><i class="bi bi-arrow-repeat"></i></div>
                    <div>
                        <div class="trust-title">7-Day Easy Return</div>
                        <div class="trust-desc">Hassle-free exchange policy</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4 col-lg">
                <div class="trust-pillar-card">
                    <div class="trust-icon-box"><i class="bi bi-whatsapp"></i></div>
                    <div>
                        <div class="trust-title">WhatsApp Support</div>
                        <div class="trust-desc">Instant order & sizing help</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. Curated Collections Card Showcase (Explore By Category) -->
<section class="explore-category-section py-5">
    <div class="container-fluid px-lg-4">
        <div class="luxury-section-header">
            <span class="section-pretitle">Handpicked Collections</span>
            <h2 class="section-main-title">Explore by Category</h2>
            <div class="section-divider"><i class="bi bi-gem"></i></div>
        </div>

        <div class="explore-cat-grid">
            <?php foreach ($categories as $cat): 
                $catImg = getCategoryImage($cat['image'], $cat['name'], $cat['slug']);
            ?>
                <a href="<?= BASE_URL ?>shop.php?category=<?= urlencode($cat['slug']) ?>" class="explore-cat-card">
                    <div class="explore-cat-img-wrap">
                        <img src="<?= htmlspecialchars($catImg) ?>" alt="<?= htmlspecialchars($cat['name']) ?>" loading="lazy">
                        <div class="explore-cat-overlay"></div>
                    </div>
                    <div class="explore-cat-info">
                        <h3 class="explore-cat-name"><?= htmlspecialchars($cat['name']) ?></h3>
                        <span class="explore-cat-cta">Shop Now <i class="bi bi-arrow-right-short"></i></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. Multi-Tile Promotional Grid (2-Col & 3-Col Luxury Tiles) -->
<section class="py-5" style="background: #fbf8f3;">
    <div class="container-fluid px-lg-4">
        <div class="row g-4">
            <!-- Big Banner Left -->
            <div class="col-lg-6">
                <a href="<?= BASE_URL ?>shop.php?category=plain-mens-polo-t-shirts" class="promo-banner-tile" style="min-height: 380px; background-image: url('<?= generatePlaceholderSvg("Men's Classic Polo Edit", 900, 600) ?>');">
                    <div class="promo-tile-overlay"></div>
                    <div class="promo-tile-content">
                        <span class="promo-tile-tag">THE REFINED GENTLEMAN</span>
                        <h3 class="promo-tile-title">Classic 220 GSM Combed Cotton Polo</h3>
                        <p class="small text-white-50 mb-3">Pre-shrunk, breathable, bio-washed fabric crafted for everyday luxury.</p>
                        <span class="btn btn-sm btn-lakshan-gold">Explore Polo Colors &rarr;</span>
                    </div>
                </a>
            </div>

            <!-- 2 Stacked Banners Right -->
            <div class="col-lg-6">
                <div class="row g-4">
                    <div class="col-12">
                        <a href="<?= BASE_URL ?>shop.php?category=coconut-oil" class="promo-banner-tile" style="min-height: 178px; background-image: url('<?= generatePlaceholderSvg("Traditional Cold-Pressed Oils", 900, 300) ?>');">
                            <div class="promo-tile-overlay"></div>
                            <div class="promo-tile-content">
                                <span class="promo-tile-tag">100% PURE MARACHEKKU</span>
                                <h3 class="promo-tile-title fs-4 mb-1">Cold-Pressed Coconut & Gingelly Oils</h3>
                                <span class="btn btn-sm btn-outline-light mt-1">Shop Pure Oils &rarr;</span>
                            </div>
                        </a>
                    </div>

                    <div class="col-12">
                        <a href="<?= BASE_URL ?>shop.php?category=cakes" class="promo-banner-tile" style="min-height: 178px; background-image: url('<?= generatePlaceholderSvg("Artisanal Celebration Cakes", 900, 300) ?>');">
                            <div class="promo-tile-overlay"></div>
                            <div class="promo-tile-content">
                                <span class="promo-tile-tag">FRESHLY BAKED TO ORDER</span>
                                <h3 class="promo-tile-title fs-4 mb-1">Celebration Cakes with Custom Messages</h3>
                                <span class="btn btn-sm btn-outline-light mt-1">Order Fresh Cakes &rarr;</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. Interactive Tabbed Product Showcase -->
<section class="py-5 bg-white">
    <div class="container-fluid px-lg-4">
        <div class="luxury-section-header">
            <span class="section-pretitle">Signature Range</span>
            <h2 class="section-main-title">Curated For You</h2>
            <div class="section-divider"><i class="bi bi-star"></i></div>
        </div>

        <!-- Tabs Nav -->
        <ul class="nav nav-pills justify-content-center mb-4 gap-2" id="prodTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active px-4 py-2 fw-bold text-uppercase border" id="tab-bestsellers-btn" data-bs-toggle="pill" data-bs-target="#tab-bestsellers" type="button" role="tab">
                    <i class="bi bi-fire text-warning me-1"></i> Best Sellers
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link px-4 py-2 fw-bold text-uppercase border" id="tab-new-btn" data-bs-toggle="pill" data-bs-target="#tab-new" type="button" role="tab">
                    <i class="bi bi-stars text-danger me-1"></i> New Arrivals
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link px-4 py-2 fw-bold text-uppercase border" id="tab-featured-btn" data-bs-toggle="pill" data-bs-target="#tab-featured" type="button" role="tab">
                    <i class="bi bi-gem text-primary me-1"></i> Featured Picks
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link px-4 py-2 fw-bold text-uppercase border" id="tab-deals-btn" data-bs-toggle="pill" data-bs-target="#tab-deals" type="button" role="tab">
                    <i class="bi bi-tag-fill text-success me-1"></i> Hot Deals
                </button>
            </li>
        </ul>

        <!-- Tab Panes (5 Columns x 2 Rows = 10 Products) -->
        <div class="tab-content" id="prodTabsContent">
            <!-- Best Sellers -->
            <div class="tab-pane fade show active" id="tab-bestsellers" role="tabpanel">
                <div class="row row-cols-5-grid g-3 g-md-3">
                    <?php foreach ($bestSellers as $p) { renderLuxuryProductCard($p, 'col', false, false); } ?>
                </div>
            </div>

            <!-- New Arrivals -->
            <div class="tab-pane fade" id="tab-new" role="tabpanel">
                <div class="row row-cols-5-grid g-3 g-md-3">
                    <?php foreach ($newArrivals as $p) { renderLuxuryProductCard($p, 'col', false, false); } ?>
                </div>
            </div>

            <!-- Featured -->
            <div class="tab-pane fade" id="tab-featured" role="tabpanel">
                <div class="row row-cols-5-grid g-3 g-md-3">
                    <?php foreach ($featuredProds as $p) { renderLuxuryProductCard($p, 'col', false, false); } ?>
                </div>
            </div>

            <!-- Deals -->
            <div class="tab-pane fade" id="tab-deals" role="tabpanel">
                <div class="row row-cols-5-grid g-3 g-md-3">
                    <?php foreach ($trendingProds as $p) { renderLuxuryProductCard($p, 'col', false, false); } ?>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <a href="<?= BASE_URL ?>shop.php" class="btn btn-lakshan-outline px-5 py-3 fw-bold">
                View Full Catalog (All Items) <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>

<!-- 6. Special Festive Deal & Countdown Offer Section -->
<section class="festive-deal-section">
    <div class="container-fluid px-lg-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7 text-center text-lg-start">
                <span class="badge bg-warning text-dark px-3 py-2 fw-bold text-uppercase letter-spacing-1 mb-3">
                    <i class="bi bi-gift-fill me-1"></i> Limited Period Festive Offer
                </span>
                <h2 class="display-5 fw-bold text-white font-serif mb-3">Save Extra 10% On Your Entire Order</h2>
                <p class="lead text-white-50 mb-4">Apply promo coupon at checkout on qualifying purchases over ₹499. Includes free delivery anywhere in India.</p>
                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                    <a href="<?= BASE_URL ?>shop.php" class="btn btn-lakshan-gold btn-lg px-4 py-3 fw-bold">
                        Shop Offer Now <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                    <a href="<?= BASE_URL ?>cart.php" class="btn btn-outline-light btn-lg px-4 py-3 fw-bold">
                        Apply in Cart
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="festive-coupon-box">
                    <div class="text-warning small fw-bold text-uppercase letter-spacing-2">Use Promo Voucher Code</div>
                    <div class="festive-code-pill">LAKSHAN10</div>
                    <div class="text-white small mt-2">Get 10% Flat Discount &bull; Valid on all apparel, pure oils & cakes</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 7. The Lakshan Heritage & Quality Story Section -->
<section class="heritage-story-section">
    <div class="container-fluid px-lg-4">
        <div class="luxury-section-header">
            <span class="section-pretitle">The Lakshan Kart Promise</span>
            <h2 class="section-main-title">Crafted with Purity & Care</h2>
            <div class="section-divider"><i class="bi bi-shield-check"></i></div>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="heritage-card">
                    <div class="heritage-icon"><i class="bi bi-feather"></i></div>
                    <h5 class="fw-bold text-dark mb-2">100% Combed Cotton</h5>
                    <p class="small text-muted mb-0">Breathable 220 GSM bio-washed fabric engineered for long-lasting shape, vibrant color, and daily comfort.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="heritage-card">
                    <div class="heritage-icon"><i class="bi bi-droplet-half"></i></div>
                    <h5 class="fw-bold text-dark mb-2">Wood-Pressed Purity</h5>
                    <p class="small text-muted mb-0">Extracted in traditional Marachekku wooden mills without chemicals or high heat to retain natural nutrients.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="heritage-card">
                    <div class="heritage-icon"><i class="bi bi-cake2"></i></div>
                    <h5 class="fw-bold text-dark mb-2">Baked Fresh Daily</h5>
                    <p class="small text-muted mb-0">Our master bakers prepare celebration cakes only after your order is confirmed for unmatched flavor & softness.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="heritage-card">
                    <div class="heritage-icon"><i class="bi bi-box2-heart"></i></div>
                    <h5 class="fw-bold text-dark mb-2">Direct Honest Pricing</h5>
                    <p class="small text-muted mb-0">Eliminating unnecessary middlemen to deliver authentic luxury directly to thousands of happy Indian homes.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 8. Customer Testimonials & Verified Reviews -->
<section class="py-5 bg-white border-bottom">
    <div class="container-fluid px-lg-4">
        <div class="luxury-section-header">
            <span class="section-pretitle">Real Experiences</span>
            <h2 class="section-main-title">What Our Customers Say</h2>
            <div class="section-divider"><i class="bi bi-chat-heart"></i></div>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="p-4 rounded-3 bg-light border h-100 shadow-sm">
                    <div class="text-warning mb-2">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    </div>
                    <p class="small text-secondary fst-italic mb-3">"The Polo t-shirt quality is unbelievable for this price! Thick 220 GSM fabric that didn't shrink after 3 washes. Will definitely order in more colors."</p>
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center fw-bold" style="width:36px;height:36px;">S</div>
                        <div>
                            <div class="fw-bold text-dark small">Suresh Kumar</div>
                            <div class="text-muted" style="font-size:0.72rem;">Verified Buyer, Chennai</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-4 rounded-3 bg-light border h-100 shadow-sm">
                    <div class="text-warning mb-2">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    </div>
                    <p class="small text-secondary fst-italic mb-3">"Authentic cold-pressed coconut oil with that unmistakable fresh aroma. Truly traditional wood-pressed quality that you can't find in regular supermarkets."</p>
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center fw-bold" style="width:36px;height:36px;">M</div>
                        <div>
                            <div class="fw-bold text-dark small">Meenakshi Sundaram</div>
                            <div class="text-muted" style="font-size:0.72rem;">Verified Buyer, Coimbatore</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-4 rounded-3 bg-light border h-100 shadow-sm">
                    <div class="text-warning mb-2">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    </div>
                    <p class="small text-secondary fst-italic mb-3">"Ordered a birthday chocolate truffle cake with a personalized message. Delivered perfectly on time, super moist and loved by everyone in the family!"</p>
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width:36px;height:36px;">P</div>
                        <div>
                            <div class="fw-bold text-dark small">Priya Raman</div>
                            <div class="text-muted" style="font-size:0.72rem;">Verified Buyer, Madurai</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 9. VIP Newsletter Strip -->
<section class="newsletter-luxury-section">
    <div class="container-fluid px-lg-4 text-center">
        <div class="newsletter-box-wrapper">
            <span class="badge bg-warning text-dark px-3 py-1 fw-bold text-uppercase mb-2">VIP Club</span>
            <h3 class="fw-bold text-white font-serif mb-2">Subscribe for Exclusive Privileges</h3>
            <p class="small text-white-50 mb-4">Be the first to receive new collection drops, festive discount codes, and a ₹100 welcome voucher.</p>
            
            <form onsubmit="event.preventDefault(); alert('Thank you for subscribing to Lakshan Kart VIP Club!');" class="d-flex gap-2 justify-content-center">
                <input type="email" required class="form-control form-control-lg bg-white text-dark rounded-pill px-4" placeholder="Enter your email address..." style="max-width: 380px;">
                <button type="submit" class="btn btn-lakshan-gold px-4 rounded-pill fw-bold text-nowrap">Join Club</button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
