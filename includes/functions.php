<?php
/**
 * Core Application Helper Functions
 * Lakshan Kart
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/csrf.php';

/**
 * Fetch all system settings as key-value map
 */
function getSettings(): array {
    static $settings = null;
    if ($settings === null) {
        $pdo = getDBConnection();
        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $settings = [];
        }
    }
    return $settings;
}

/**
 * Get single setting value
 */
function getSetting(string $key, string $default = ''): string {
    $settings = getSettings();
    return $settings[$key] ?? $default;
}

/**
 * Format currency price with guaranteed INR (₹) symbol
 */
function formatPrice(float|int|string|null $amount): string {
    $val = (float)($amount ?? 0);
    $symbol = getSetting('currency_symbol', '₹');
    if (empty($symbol) || $symbol === 'INR' || $symbol === '?' || str_contains($symbol, 'Ô') || str_contains($symbol, 'Â') || mb_strlen($symbol) > 3) {
        $symbol = '₹';
    }
    return $symbol . ' ' . number_format($val, 2, '.', ',');
}

/**
 * Calculate discount percentage
 */
function getDiscountPercentage(float|int $regularPrice, float|int $salePrice): int {
    if ($regularPrice <= 0 || $salePrice <= 0 || $salePrice >= $regularPrice) {
        return 0;
    }
    return (int)round((($regularPrice - $salePrice) / $regularPrice) * 100);
}

/**
 * Sanitize strings
 */
function sanitize(mixed $data): string {
    if (is_array($data)) {
        return '';
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate URL-friendly slug
 */
function generateSlug(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'item-' . time() : $text;
}

/**
 * Flash message handling
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_messages'][] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function displayFlash(): string {
    if (empty($_SESSION['flash_messages'])) {
        return '';
    }
    $html = '<div class="flash-messages-container mb-3">';
    foreach ($_SESSION['flash_messages'] as $msg) {
        $type = htmlspecialchars($msg['type']);
        $text = htmlspecialchars($msg['message']);
        $icon = match($type) {
            'success' => 'bi-check-circle-fill',
            'danger' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default => 'bi-info-circle-fill'
        };
        $html .= "<div class='alert alert-{$type} alert-dismissible fade show d-flex align-items-center shadow-sm' role='alert'>
                    <i class='bi {$icon} me-2 fs-5'></i>
                    <div>{$text}</div>
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
    }
    $html .= '</div>';
    unset($_SESSION['flash_messages']);
    return $html;
}

/**
 * Secure file upload handler
 */
function uploadImage(array $file, string $targetFolder = 'products'): array {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'No file uploaded or upload error code: ' . ($file['error'] ?? 'unknown')];
    }

    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File size exceeds maximum allowed limit (5MB).'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['success' => false, 'error' => 'Invalid file extension. Allowed: JPG, PNG, WEBP, GIF.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedMimes, true)) {
        return ['success' => false, 'error' => 'Invalid file MIME type.'];
    }

    $destDir = UPLOADS_PATH . DIRECTORY_SEPARATOR . $targetFolder;
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    $newFilename = uniqid('lk_' . $targetFolder . '_', true) . '.' . $ext;
    $targetPath = $destDir . DIRECTORY_SEPARATOR . $newFilename;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return [
            'success' => true,
            'filename' => $newFilename,
            'url' => UPLOADS_URL . $targetFolder . '/' . $newFilename
        ];
    }

    return ['success' => false, 'error' => 'Failed to move uploaded file to target directory.'];
}

/**
 * Get product primary image path or SVG placeholder
 */
function getProductPrimaryImage(int $productId, ?string $fallbackName = 'Lakshan Kart'): string {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC LIMIT 1");
    $stmt->execute([$productId]);
    $img = $stmt->fetchColumn();

    if ($img && file_exists(UPLOADS_PATH . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . $img)) {
        return UPLOADS_URL . 'products/' . htmlspecialchars($img);
    }
    
    // Return high quality inline SVG placeholder if image file not on disk
    return generatePlaceholderSvg($fallbackName ?: 'Lakshan Product', 400, 480);
}

/**
 * Generate luxury SVG product placeholder with brand watermark and rich icons
 */
function generatePlaceholderSvg(string $title, int $width = 400, int $height = 450): string {
    $cleanTitle = htmlspecialchars(mb_substr($title, 0, 28));
    $lower = strtolower($title);
    
    // Choose theme based on category/title
    if (str_contains($lower, 'oil') || str_contains($lower, 'coconut') || str_contains($lower, 'sesame')) {
        $c1 = '#0f392b'; $c2 = '#1b5e43'; $accent = '#eab308'; $icon = '&#x1FAD8;';
    } elseif (str_contains($lower, 'cake') || str_contains($lower, 'truffle') || str_contains($lower, 'baker')) {
        $c1 = '#3b1812'; $c2 = '#63251a'; $accent = '#f59e0b'; $icon = '&#x1F382;';
    } elseif (str_contains($lower, 'kids') || str_contains($lower, 'baby') || str_contains($lower, 'dungaree') || str_contains($lower, 'romper')) {
        $c1 = '#1e3a5f'; $c2 = '#0284c7'; $accent = '#fbbf24'; $icon = '&#x1F9F8;';
    } elseif (str_contains($lower, 'kurti') || str_contains($lower, 'ladies') || str_contains($lower, 'anarkali') || str_contains($lower, 'saree')) {
        $c1 = '#4c0519'; $c2 = '#831843'; $accent = '#facc15'; $icon = '&#x2728;';
    } else {
        $c1 = '#0d1b2a'; $c2 = '#1b2a4a'; $accent = '#d4af37'; $icon = '&#x1F455;';
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">
        <defs>
            <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="'.$c1.'"/>
                <stop offset="100%" stop-color="'.$c2.'"/>
            </linearGradient>
            <radialGradient id="glow" cx="50%" cy="40%" r="50%">
                <stop offset="0%" stop-color="'.$accent.'" stop-opacity="0.25"/>
                <stop offset="100%" stop-color="'.$accent.'" stop-opacity="0"/>
            </radialGradient>
        </defs>
        <rect width="100%" height="100%" fill="url(#bgGrad)"/>
        <circle cx="'.($width/2).'" cy="'.($height/2 - 25).'" r="'.($width * 0.28).'" fill="url(#glow)"/>
        <circle cx="'.($width/2).'" cy="'.($height/2 - 25).'" r="52" fill="rgba(255,255,255,0.06)" stroke="'.$accent.'" stroke-width="2" stroke-dasharray="4 2"/>
        <polygon points="'.($width/2).','.($height/2 - 50).' '.($width/2 + 20).','.($height/2 - 25).' '.($width/2).','.($height/2).' '.($width/2 - 20).','.($height/2 - 25).'" fill="'.$accent.'" opacity="0.9"/>
        <text x="50%" y="'.($height/2 + 48).'" fill="'.$accent.'" font-family="Cinzel, Georgia, serif" font-size="13" font-weight="700" text-anchor="middle" letter-spacing="3">LAKSHAN KART</text>
        <text x="50%" y="'.($height/2 + 75).'" fill="#ffffff" font-family="Plus Jakarta Sans, Segoe UI, sans-serif" font-size="12" font-weight="600" text-anchor="middle" opacity="0.95">'.$cleanTitle.'</text>
    </svg>';
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

/**
 * Universal Luxury Product Card Renderer
 */
if (!function_exists('renderProductCard')) {
    function renderProductCard(array $product, string $colClass = 'col-6 col-md-4 col-lg-4 mb-4', bool $showBadges = true, bool $showCategoryTag = true): void {
        $imgUrl = getProductPrimaryImage((int)$product['id'], $product['name']);
        $discountPercent = 0;
        if ((float)$product['regular_price'] > (float)$product['sale_price']) {
            $discountPercent = (int)round((((float)$product['regular_price'] - (float)$product['sale_price']) / (float)$product['regular_price']) * 100);
        }
        $inWishlist = isProductInWishlist((int)$product['id']);
        $prodUrl = BASE_URL . 'product.php?slug=' . urlencode($product['slug']);
        $categoryName = $product['category_name'] ?? $product['product_type'] ?? 'Lifestyle Essentials';
        $inStock = (int)($product['stock_quantity'] ?? 10) > 0;
        ?>
        <div class="<?= $colClass ?>">
            <div class="product-luxury-card h-100">
                <!-- Media & Badges -->
                <div class="prod-media-wrapper">
                    <a href="<?= $prodUrl ?>">
                        <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy">
                    </a>

                    <?php if ($showBadges): ?>
                        <?php if ($discountPercent > 0): ?>
                            <span class="badge-discount-pill"><?= $discountPercent ?>% OFF</span>
                        <?php endif; ?>

                        <?php if (!empty($product['is_bestseller'])): ?>
                            <span class="badge-feature-pill">BESTSELLER</span>
                        <?php elseif (!empty($product['is_new_arrival'])): ?>
                            <span class="badge-feature-pill" style="background:#0f766e;">NEW</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Top-Right Floating Actions -->
                    <div class="prod-floating-actions">
                        <button type="button" class="btn-float-action btn-toggle-wishlist btn-wishlist-toggle <?= $inWishlist ? 'active' : '' ?>" data-product-id="<?= $product['id'] ?>" title="Save to Wishlist" aria-label="Wishlist">
                            <i class="bi bi-heart<?= $inWishlist ? '-fill' : '' ?>"></i>
                        </button>
                        <button type="button" class="btn-float-action btn-quickview btn-quick-view" data-product-id="<?= $product['id'] ?>" title="Quick View" aria-label="Quick View">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Details Body -->
                <div class="prod-details-body">
                    <?php if ($showCategoryTag): ?>
                        <div class="prod-category-tag"><?= strtoupper(htmlspecialchars($categoryName)) ?></div>
                    <?php endif; ?>

                    <a href="<?= $prodUrl ?>" class="prod-title-link" title="<?= htmlspecialchars($product['name']) ?>">
                        <?= htmlspecialchars($product['name']) ?>
                    </a>

                    <div class="prod-rating-stars">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-half"></i>
                        <span class="count-label">(4.8)</span>
                    </div>

                    <div class="prod-pricing-row">
                        <span class="price-sale"><?= formatPrice($product['sale_price']) ?></span>
                        <?php if ((float)$product['regular_price'] > (float)$product['sale_price']): ?>
                            <span class="price-regular"><?= formatPrice($product['regular_price']) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($inStock): ?>
                        <button type="button" class="btn-cart-luxury btn-add-cart btn-add-to-cart-ajax" data-product-id="<?= $product['id'] ?>" data-quantity="1">
                            <i class="bi bi-bag-plus me-1"></i> Add to Bag
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn-cart-luxury btn-secondary text-muted" disabled>
                            Out of Stock
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}

if (!function_exists('renderLuxuryProductCard')) {
    function renderLuxuryProductCard(array $product, string $colClass = 'col', bool $showBadges = true, bool $showCategoryTag = true): void {
        renderProductCard($product, $colClass, $showBadges, $showCategoryTag);
    }
}

/**
 * Rich Category Vector Art Generator
 */
function generateCategorySvg(string $catName, string $slug = '', int $width = 450, int $height = 320): string {
    $cleanName = htmlspecialchars($catName);
    $slug = strtolower($slug ?: str_replace(' ', '-', $catName));

    if (str_contains($slug, 'polo') || str_contains($slug, 'men')) {
        $c1 = '#091524'; $c2 = '#1b2a47'; $accent = '#e5c158'; $tag = '220 GSM COMBED COTTON';
        $iconSvg = '<path d="M190,120 L225,95 L260,120 L248,155 L202,155 Z" fill="none" stroke="'.$accent.'" stroke-width="2.5"/><path d="M225,95 L225,185 M205,130 L170,145 L150,210 L185,210 L195,170 M245,130 L280,145 L300,210 L265,210 L255,170 M195,170 L195,245 L255,245 L255,170" fill="none" stroke="'.$accent.'" stroke-width="2.5" stroke-linecap="round"/>';
    } elseif (str_contains($slug, 'kids') || str_contains($slug, 'baby')) {
        $c1 = '#0e2a47'; $c2 = '#0284c7'; $accent = '#fbbf24'; $tag = 'COMFORT & PURE COTTON';
        $iconSvg = '<circle cx="225" cy="150" r="30" fill="none" stroke="'.$accent.'" stroke-width="2.5"/><circle cx="205" cy="125" r="10" fill="'.$accent.'" opacity="0.8"/><circle cx="245" cy="125" r="10" fill="'.$accent.'" opacity="0.8"/><path d="M210,195 Q225,175 240,195 L250,240 L200,240 Z" fill="none" stroke="'.$accent.'" stroke-width="2.5"/>';
    } elseif (str_contains($slug, 'girl') || str_contains($slug, 'ladies')) {
        $c1 = '#3b0717'; $c2 = '#831843'; $accent = '#facc15'; $tag = 'FESTIVE & DAILY WEAR';
        $iconSvg = '<path d="M225,110 Q210,140 190,165 Q225,180 260,165 Q240,140 225,110 Z" fill="none" stroke="'.$accent.'" stroke-width="2.5"/><path d="M190,165 L160,245 Q225,260 290,245 L260,165" fill="none" stroke="'.$accent.'" stroke-width="2.5"/>';
    } elseif (str_contains($slug, 'oil') || str_contains($slug, 'coconut')) {
        $c1 = '#062d21'; $c2 = '#115e41'; $accent = '#f59e0b'; $tag = '100% MARACHEKKU PURE';
        $iconSvg = '<path d="M225,100 C225,100 185,160 185,195 C185,220 203,240 225,240 C247,240 265,220 265,195 C265,160 225,100 225,100 Z" fill="none" stroke="'.$accent.'" stroke-width="3"/><circle cx="225" cy="205" r="12" fill="'.$accent.'" opacity="0.4"/>';
    } elseif (str_contains($slug, 'cake')) {
        $c1 = '#28100b'; $c2 = '#541c12'; $accent = '#f59e0b'; $tag = 'FRESHLY BAKED TO ORDER';
        $iconSvg = '<rect x="180" y="195" width="90" height="45" rx="5" fill="none" stroke="'.$accent.'" stroke-width="2.5"/><rect x="195" y="160" width="60" height="35" rx="4" fill="none" stroke="'.$accent.'" stroke-width="2.5"/><rect x="210" y="130" width="30" height="30" rx="3" fill="none" stroke="'.$accent.'" stroke-width="2.5"/><line x1="225" y1="130" x2="225" y2="115" stroke="'.$accent.'" stroke-width="2.5"/><circle cx="225" cy="110" r="4" fill="'.$accent.'"/>';
    } else {
        $c1 = '#131b26'; $c2 = '#233245'; $accent = '#d4af37'; $tag = 'PREMIUM COLLECTION';
        $iconSvg = '<polygon points="225,115 260,150 225,185 190,150" fill="none" stroke="'.$accent.'" stroke-width="2.5"/><circle cx="225" cy="150" r="10" fill="'.$accent.'" opacity="0.6"/>';
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">
        <defs>
            <linearGradient id="catBgGrad_'.$slug.'" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="'.$c1.'"/>
                <stop offset="100%" stop-color="'.$c2.'"/>
            </linearGradient>
            <radialGradient id="catGlow_'.$slug.'" cx="50%" cy="45%" r="55%">
                <stop offset="0%" stop-color="'.$accent.'" stop-opacity="0.32"/>
                <stop offset="100%" stop-color="'.$accent.'" stop-opacity="0"/>
            </radialGradient>
        </defs>
        <rect width="100%" height="100%" fill="url(#catBgGrad_'.$slug.')"/>
        <circle cx="225" cy="155" r="100" fill="url(#catGlow_'.$slug.')"/>
        <circle cx="225" cy="155" r="68" fill="rgba(255,255,255,0.03)" stroke="'.$accent.'" stroke-width="1.5" stroke-dasharray="6 3"/>
        '.$iconSvg.'
        <rect x="'.($width/2 - 90).'" y="22" width="180" height="24" rx="12" fill="rgba(0,0,0,0.4)" stroke="'.$accent.'" stroke-width="1"/>
        <text x="50%" y="38" fill="'.$accent.'" font-family="Cinzel, Georgia, serif" font-size="9" font-weight="700" text-anchor="middle" letter-spacing="1.5">'.$tag.'</text>
        <text x="50%" y="285" fill="#ffffff" font-family="Playfair Display, Georgia, serif" font-size="16" font-weight="700" text-anchor="middle" letter-spacing="0.5">'.$cleanName.'</text>
    </svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

/**
 * Get category image URL
 */
function getCategoryImage(?string $imgName, string $catName = 'Category', string $slug = ''): string {
    if ($imgName && file_exists(UPLOADS_PATH . DIRECTORY_SEPARATOR . 'categories' . DIRECTORY_SEPARATOR . $imgName)) {
        return UPLOADS_URL . 'categories/' . htmlspecialchars($imgName);
    }
    return generateCategorySvg($catName, $slug, 450, 320);
}

/**
 * Generate unique order number
 */
function generateOrderNumber(): string {
    $prefix = getSetting('order_prefix', 'LK');
    $datePart = date('Ymd');
    $random = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    return $prefix . $datePart . $random;
}

/**
 * Get Cart Session Record or Create
 */
function getOrCreateCartId(): int {
    $pdo = getDBConnection();
    $userId = $_SESSION['user_id'] ?? null;
    $sessionId = $_SESSION['cart_session_id'] ?? '';

    if (empty($sessionId)) {
        $sessionId = bin2hex(random_bytes(16));
        $_SESSION['cart_session_id'] = $sessionId;
    }

    if ($userId) {
        $stmt = $pdo->prepare("SELECT id FROM cart WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $cartId = $stmt->fetchColumn();
        if ($cartId) {
            return (int)$cartId;
        }
    }

    // Try by session ID
    $stmt = $pdo->prepare("SELECT id FROM cart WHERE session_id = ? LIMIT 1");
    $stmt->execute([$sessionId]);
    $cartId = $stmt->fetchColumn();

    if ($cartId) {
        if ($userId) {
            // associate with user
            $pdo->prepare("UPDATE cart SET user_id = ? WHERE id = ?")->execute([$userId, $cartId]);
        }
        return (int)$cartId;
    }

    // Create new cart
    $stmt = $pdo->prepare("INSERT INTO cart (user_id, session_id) VALUES (?, ?)");
    $stmt->execute([$userId, $sessionId]);
    return (int)$pdo->lastInsertId();
}

/**
 * Get full cart items, totals, subtotal and discounts
 */
function getCartDetails(): array {
    $pdo = getDBConnection();
    $cartId = getOrCreateCartId();

    $sql = "SELECT ci.id as cart_item_id, ci.quantity, ci.custom_data,
                   p.id as product_id, p.name as product_name, p.slug as product_slug,
                   p.regular_price, p.sale_price, p.stock_quantity as product_stock,
                   p.sku as product_sku, p.product_type,
                   pv.id as variant_id, pv.variant_name, pv.variant_value, pv.sku as variant_sku,
                   pv.sale_price as variant_sale_price, pv.price_modifier, pv.stock_quantity as variant_stock
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            LEFT JOIN product_variants pv ON ci.variant_id = pv.id
            WHERE ci.cart_id = ?
            ORDER BY ci.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cartId]);
    $rawItems = $stmt->fetchAll();

    $items = [];
    $subtotal = 0.00;
    $totalItemCount = 0;

    foreach ($rawItems as $row) {
        $unitPrice = (float)$row['sale_price'];
        if (!empty($row['variant_id']) && !empty($row['variant_sale_price'])) {
            $unitPrice = (float)$row['variant_sale_price'];
        } elseif (!empty($row['variant_id']) && !empty($row['price_modifier'])) {
            $unitPrice = (float)$row['sale_price'] + (float)$row['price_modifier'];
        }

        $qty = (int)$row['quantity'];
        $itemTotal = $unitPrice * $qty;
        $subtotal += $itemTotal;
        $totalItemCount += $qty;

        $availableStock = !empty($row['variant_id']) ? (int)$row['variant_stock'] : (int)$row['product_stock'];

        $items[] = [
            'cart_item_id' => (int)$row['cart_item_id'],
            'product_id' => (int)$row['product_id'],
            'product_name' => $row['product_name'],
            'product_slug' => $row['product_slug'],
            'product_type' => $row['product_type'],
            'variant_id' => $row['variant_id'] ? (int)$row['variant_id'] : null,
            'variant_name' => $row['variant_name'],
            'variant_value' => $row['variant_value'],
            'sku' => $row['variant_sku'] ?: $row['product_sku'],
            'unit_price' => $unitPrice,
            'quantity' => $qty,
            'item_total' => $itemTotal,
            'custom_data' => $row['custom_data'],
            'available_stock' => $availableStock,
            'image' => getProductPrimaryImage((int)$row['product_id'], $row['product_name'])
        ];
    }

    // Shipping & Coupon calculations
    $freeShippingThreshold = (float)getSetting('free_shipping_threshold', '999.00');
    $shippingBase = (float)getSetting('shipping_charge', '50.00');
    $shipping = ($subtotal >= $freeShippingThreshold || $subtotal == 0) ? 0.00 : $shippingBase;

    $discount = 0.00;
    $couponCode = $_SESSION['applied_coupon']['code'] ?? null;
    if ($couponCode && !empty($_SESSION['applied_coupon']['discount'])) {
        $discount = (float)$_SESSION['applied_coupon']['discount'];
        if ($discount > $subtotal) {
            $discount = $subtotal;
        }
    }

    $taxRate = (float)getSetting('tax_rate', '0.00');
    $tax = ($subtotal - $discount) * ($taxRate / 100);
    if ($tax < 0) $tax = 0.00;

    $grandTotal = ($subtotal - $discount) + $shipping + $tax;
    if ($grandTotal < 0) $grandTotal = 0.00;

    return [
        'cart_id' => $cartId,
        'items' => $items,
        'item_count' => $totalItemCount,
        'subtotal' => $subtotal,
        'shipping' => $shipping,
        'free_shipping_threshold' => $freeShippingThreshold,
        'amount_to_free_shipping' => max(0, $freeShippingThreshold - $subtotal),
        'discount' => $discount,
        'coupon_code' => $couponCode,
        'tax' => $tax,
        'grand_total' => $grandTotal
    ];
}

/**
 * Record stock movement audit entry
 */
function recordStockMovement(int $productId, ?int $variantId, string $type, int $qty, string $ref = '', string $notes = ''): void {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO stock_movements (product_id, variant_id, movement_type, quantity, reference_id, notes) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$productId, $variantId, $type, $qty, $ref, $notes]);

    // Update current product or variant stock
    if ($variantId) {
        $pdo->prepare("UPDATE product_variants SET stock_quantity = GREATEST(0, stock_quantity + ?) WHERE id = ?")
            ->execute([$qty, $variantId]);
    } else {
        $pdo->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity + ?) WHERE id = ?")
            ->execute([$qty, $productId]);
    }
}

/**
 * Get Wishlist Item Count
 */
function getWishlistCount(): int {
    $pdo = getDBConnection();
    $userId = $_SESSION['user_id'] ?? null;
    $sessionId = $_SESSION['cart_session_id'] ?? '';

    if ($userId) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
        $stmt->execute([$userId]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE session_id = ? AND user_id IS NULL");
        $stmt->execute([$sessionId]);
    }
    return (int)$stmt->fetchColumn();
}

/**
 * Check if a product is already in the current user/session wishlist
 */
function isProductInWishlist(int $productId): bool {
    $pdo = getDBConnection();
    $userId = $_SESSION['user_id'] ?? null;
    $sessionId = $_SESSION['cart_session_id'] ?? '';

    if ($userId) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE session_id = ? AND user_id IS NULL AND product_id = ?");
        $stmt->execute([$sessionId, $productId]);
    }
    return (int)$stmt->fetchColumn() > 0;
}
