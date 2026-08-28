<?php
/**
 * Global Header Component
 * Lakshan Kart
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$pdo = getDBConnection();
$settings = getSettings();
$cartData = getCartDetails();
$currentUser = getCurrentUser();

// Fetch active categories for navigation (excluding ladies-wear, baby-wear, plain-mens-polo-t-shirts per user request)
$excludedSlugs = ['ladies-wear', 'baby-wear', 'plain-mens-polo-t-shirts'];
$inClause = "'" . implode("','", $excludedSlugs) . "'";
$navCategories = $pdo->query("SELECT id, name, slug FROM categories WHERE status = 1 AND slug NOT IN ($inClause) ORDER BY display_order ASC")->fetchAll();

// Announcements
$announcements = ["FREE SHIPPING ON ALL ORDERS ABOVE ₹999", "100% PURE & HANDPICKED QUALITY GUARANTEED", "CASH ON DELIVERY (COD) AVAILABLE ACROSS INDIA", "SPECIAL FESTIVE OFFER: USE CODE 'LAKSHAN10' FOR 10% OFF"];
$annStmt = $pdo->query("SELECT content_json FROM homepage_sections WHERE section_key = 'announcement_bar' AND is_active = 1 LIMIT 1");
$annRow = $annStmt->fetch();
if ($annRow && !empty($annRow['content_json'])) {
    $parsed = json_decode($annRow['content_json'], true);
    if (!empty($parsed)) $announcements = $parsed;
}

$pageTitle = isset($customTitle) ? $customTitle . ' | ' . APP_NAME : APP_NAME . ' — ' . APP_TAGLINE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDescription ?? 'Shop authentic 100% Combed Cotton Polo T-Shirts, Ladies & Kids Wear, Traditional Cold-Pressed Oils, and Fresh Celebration Cakes at Lakshan Kart.') ?>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom Luxury Style System -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>css/style.css?v=2.2">
</head>
<body>

<!-- 1. Luxury Announcement & Quick Contact Topbar -->
<div class="luxury-topbar">
    <div class="container-fluid px-lg-4">
        <div class="row align-items-center">
            <!-- Support & WhatsApp -->
            <div class="col-lg-3 d-none d-lg-flex align-items-center gap-3">
                <a href="tel:<?= preg_replace('/[^0-9+]/', '', $settings['phone'] ?? '+919876543210') ?>" class="topbar-contact-item">
                    <i class="bi bi-telephone-fill"></i> <?= htmlspecialchars($settings['phone'] ?? '+91 98765 43210') ?>
                </a>
                <span class="opacity-25">|</span>
                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $settings['whatsapp'] ?? '919876543210') ?>" target="_blank" class="topbar-contact-item text-success">
                    <i class="bi bi-whatsapp"></i> WhatsApp Order
                </a>
            </div>

            <!-- Animated Marquee Banner -->
            <div class="col-lg-6 col-12 text-center">
                <div class="announcement-marquee-wrapper">
                    <div class="announcement-marquee">
                        <?php for ($rep = 0; $rep < 2; $rep++): ?>
                            <?php foreach ($announcements as $ann): ?>
                                <span class="announcement-badge-item">
                                    <i class="bi bi-stars"></i> <?= htmlspecialchars($ann) ?>
                                </span>
                            <?php endforeach; ?>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="col-lg-3 d-none d-lg-flex justify-content-end align-items-center gap-3">
                <a href="<?= BASE_URL ?>track-order.php" class="topbar-contact-item">
                    <i class="bi bi-geo-alt-fill"></i> Track Order
                </a>
                <span class="opacity-25">|</span>
                <span class="topbar-contact-item"><i class="bi bi-currency-rupee"></i> INR (₹)</span>
            </div>
        </div>
    </div>
</div>

<!-- Sticky Header Wrapper for Always-Visible Navigation on Scroll -->
<div class="sticky-header-container sticky-top bg-white shadow-sm" style="z-index: 1020;">
    <!-- 2. Main Header (Logo, Pill Search, User Action Icons) -->
    <header class="site-header py-2 py-lg-3">
        <div class="container-fluid px-lg-4">
            <div class="row align-items-center">
                <!-- Mobile Menu Toggle & Brand Logo -->
                <div class="col-6 col-lg-3 d-flex align-items-center gap-2">
                    <button class="btn btn-outline-dark d-lg-none border-0 fs-4 p-0 me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-label="Toggle navigation">
                        <i class="bi bi-list"></i>
                    </button>
                    <a href="<?= BASE_URL ?>" class="brand-insignia text-decoration-none">
                        <div>LAKSHAN <span class="gold-span">KART</span></div>
                        <span class="brand-subtext">Pure Lifestyle & Essentials</span>
                    </a>
                </div>

                <!-- Pill Search Bar with Category Dropdown -->
                <div class="col-lg-6 d-none d-lg-block">
                    <div class="header-search-wrap mx-auto">
                        <form action="<?= BASE_URL ?>shop.php" method="GET" id="mainSearchForm">
                            <input type="text" name="search" id="headerSearchInput" class="luxury-search-input" placeholder="Search for polo t-shirts, kids wear, cold-pressed oils, cakes..." autocomplete="off">
                            <button type="submit" class="luxury-search-btn" aria-label="Search">
                                <i class="bi bi-search"></i>
                            </button>
                        </form>
                        <div id="searchAutocompleteDropdown" class="search-results-dropdown d-none"></div>
                    </div>
                </div>

                <!-- User Icons (Account, Wishlist, Cart Drawer) -->
                <div class="col-6 col-lg-3 d-flex justify-content-end align-items-center gap-0">
                    <!-- Account -->
                    <div class="dropdown">
                        <a href="#" class="header-action-item" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="action-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </div>
                            <div class="action-label-wrap d-none d-md-flex">
                                <span class="action-small-text"><?= $currentUser ? 'Namaste,' : 'Welcome' ?></span>
                                <span class="action-bold-text"><?= $currentUser ? htmlspecialchars(explode(' ', $currentUser['name'])[0]) : 'Sign In' ?></span>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="min-width: 200px;">
                            <?php if ($currentUser): ?>
                                <li><h6 class="dropdown-header text-truncate">Signed in as <strong><?= htmlspecialchars($currentUser['name']) ?></strong></h6></li>
                                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>account.php"><i class="bi bi-speedometer2 me-2 text-danger"></i> My Dashboard</a></li>
                                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>orders.php"><i class="bi bi-bag-check me-2 text-danger"></i> My Orders</a></li>
                                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>wishlist.php"><i class="bi bi-heart me-2 text-danger"></i> Wishlist</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item py-2 text-danger" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item py-2 fw-bold text-danger" href="<?= BASE_URL ?>login.php"><i class="bi bi-box-arrow-in-right me-2"></i> Sign In</a></li>
                                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>register.php"><i class="bi bi-person-plus me-2"></i> Create Account</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>track-order.php"><i class="bi bi-truck me-2"></i> Track Your Order</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- Wishlist -->
                    <a href="<?= BASE_URL ?>wishlist.php" class="header-action-item">
                        <div class="action-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                            <span class="badge-counter wishlist-badge-count"><?= getWishlistCount() ?></span>
                        </div>
                        <div class="action-label-wrap d-none d-xl-flex">
                            <span class="action-small-text">Saved</span>
                            <span class="action-bold-text">Wishlist</span>
                        </div>
                    </a>

                    <!-- Cart Drawer Opener -->
                    <a href="javascript:void(0);" class="header-action-item btn-open-cart" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas">
                        <div class="action-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                            <span class="badge-counter cart-badge-count"><?= $cartData['item_count'] ?></span>
                        </div>
                        <div class="action-label-wrap d-none d-md-flex">
                            <span class="action-small-text">Your Bag</span>
                            <span class="action-bold-text cart-subtotal-display"><?= formatPrice($cartData['subtotal']) ?></span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Mobile Search Bar -->
            <div class="d-lg-none mt-2">
                <div class="header-search-wrap">
                    <form action="<?= BASE_URL ?>shop.php" method="GET">
                        <input type="text" name="search" class="luxury-search-input" placeholder="Search products..." autocomplete="off">
                        <button type="submit" class="luxury-search-btn"><i class="bi bi-search"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <!-- 3. Mega Navigation Bar (ARRS Silks Style) -->
    <nav class="luxury-navbar d-none d-lg-block">
        <div class="container-fluid px-lg-4">
            <ul class="luxury-nav-list">
                <li><a href="<?= BASE_URL ?>" class="luxury-nav-link <?= empty($_GET['category']) && basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">HOME</a></li>
                
                <?php foreach ($navCategories as $nc): ?>
                    <li>
                        <a href="<?= BASE_URL ?>shop.php?category=<?= urlencode($nc['slug']) ?>" class="luxury-nav-link <?= (isset($_GET['category']) && $_GET['category'] === $nc['slug']) ? 'active' : '' ?>">
                            <?= htmlspecialchars(strtoupper($nc['name'])) ?>
                        </a>
                    </li>
                <?php endforeach; ?>

                <li><a href="<?= BASE_URL ?>shop.php?filter=new" class="luxury-nav-link nav-link-special-gold"><i class="bi bi-stars me-1"></i> NEW ARRIVALS</a></li>
            </ul>
        </div>
    </nav>
</div>

<!-- 4. Mobile Offcanvas Navigation Drawer -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileNavDrawer" aria-labelledby="mobileNavDrawerLabel">
    <div class="offcanvas-header bg-dark text-white border-bottom border-warning">
        <h5 class="offcanvas-title font-cinzel text-warning" id="mobileNavDrawerLabel">LAKSHAN KART</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="p-3 bg-light border-bottom">
            <?php if ($currentUser): ?>
                <div class="fw-bold text-dark">Namaste, <?= htmlspecialchars($currentUser['name']) ?></div>
                <div class="small text-muted"><?= htmlspecialchars($currentUser['email']) ?></div>
            <?php else: ?>
                <div class="d-flex gap-2">
                    <a href="<?= BASE_URL ?>login.php" class="btn btn-lakshan-primary btn-sm flex-grow-1">Login</a>
                    <a href="<?= BASE_URL ?>register.php" class="btn btn-outline-dark btn-sm flex-grow-1">Register</a>
                </div>
            <?php endif; ?>
        </div>

        <ul class="list-group list-group-flush small">
            <li class="list-group-item"><a href="<?= BASE_URL ?>" class="fw-bold text-dark d-block">Home</a></li>
            <li class="list-group-item"><a href="<?= BASE_URL ?>shop.php" class="fw-bold text-dark d-block">All Products & Catalog</a></li>
            
            <li class="list-group-item bg-light text-uppercase fw-bold text-secondary" style="font-size: 0.72rem; letter-spacing: 1px;">Categories</li>
            <?php foreach ($navCategories as $nc): ?>
                <li class="list-group-item">
                    <a href="<?= BASE_URL ?>shop.php?category=<?= urlencode($nc['slug']) ?>" class="text-dark d-block">
                        <?= htmlspecialchars($nc['name']) ?>
                    </a>
                </li>
            <?php endforeach; ?>

            <li class="list-group-item bg-light text-uppercase fw-bold text-secondary" style="font-size: 0.72rem; letter-spacing: 1px;">Account & Help</li>
            <li class="list-group-item"><a href="<?= BASE_URL ?>account.php" class="text-dark d-block"><i class="bi bi-person me-2"></i> My Account</a></li>
            <li class="list-group-item"><a href="<?= BASE_URL ?>orders.php" class="text-dark d-block"><i class="bi bi-box-seam me-2"></i> Track Orders</a></li>
            <li class="list-group-item"><a href="<?= BASE_URL ?>wishlist.php" class="text-dark d-block"><i class="bi bi-heart me-2"></i> My Wishlist</a></li>
            <li class="list-group-item"><a href="<?= BASE_URL ?>contact.php" class="text-dark d-block"><i class="bi bi-headset me-2"></i> Help & Contact</a></li>
        </ul>
    </div>
</div>
