<?php
/**
 * Lakshan Kart - Shop & Product Catalog Page
 */

declare(strict_types=1);

$pageTitle = "Shop Our Collections";
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();

// Fetch All Categories with Product Count
$categoriesWithCount = [];
try {
    $stmt = $pdo->query("SELECT c.*, COUNT(p.id) as product_count 
                         FROM categories c 
                         LEFT JOIN products p ON c.id = p.category_id AND p.status = 1
                         WHERE c.status = 1 
                         GROUP BY c.id 
                         ORDER BY c.display_order ASC, c.name ASC");
    $categoriesWithCount = $stmt->fetchAll();
} catch (Exception $e) {}

// Get Active Filters from GET
$activeCategory = $_GET['category'] ?? '';
$activeSearch = $_GET['search'] ?? '';
$activeFilter = $_GET['filter'] ?? '';
$activeSort = $_GET['sort'] ?? 'newest';

// Initial Server-Side Render query to avoid empty state on direct page load
$where = ["p.status = 1"];
$params = [];

if (!empty($activeCategory)) {
    $where[] = "(c.slug = ? OR c.id = ?)";
    $params[] = $activeCategory;
    $params[] = is_numeric($activeCategory) ? (int)$activeCategory : 0;
}

if (!empty($activeSearch)) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.tags LIKE ? OR c.name LIKE ?)";
    $like = '%' . $activeSearch . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($activeFilter === 'new') {
    $where[] = "p.is_new_arrival = 1";
} elseif ($activeFilter === 'bestseller') {
    $where[] = "p.is_bestseller = 1";
}

$whereSql = implode(' AND ', $where);

$countSql = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id WHERE $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();

$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE $whereSql 
        ORDER BY p.id DESC 
        LIMIT 12";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$initialProducts = $stmt->fetchAll();
?>

<!-- Breadcrumb -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>shop.php" class="text-decoration-none text-muted">Shop</a></li>
                <?php if (!empty($activeCategory)): ?>
                    <li class="breadcrumb-item active text-danger" aria-current="page"><?= htmlspecialchars(ucwords(str_replace('-', ' ', $activeCategory))) ?></li>
                <?php else: ?>
                    <li class="breadcrumb-item active text-danger" aria-current="page">All Products</li>
                <?php endif; ?>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4 py-md-5">
    <div class="row g-4">
        <!-- Sidebar Filters -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white sticky-top" style="top: 100px; z-index: 10;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h5 class="fw-bold m-0 fs-6"><i class="bi bi-funnel me-1 text-danger"></i> Filters</h5>
                    <button type="button" id="btnResetFilters" class="btn btn-link text-decoration-none text-danger p-0 small">Reset All</button>
                </div>

                <form id="shopFilterForm">
                    <?php if (!empty($activeSearch)): ?>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($activeSearch) ?>">
                    <?php endif; ?>

                    <!-- Categories Filter -->
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase text-secondary">Categories</label>
                        <div class="overflow-auto" style="max-height: 220px;">
                            <?php foreach ($categoriesWithCount as $cat): 
                                $isChecked = ($activeCategory === $cat['slug'] || $activeCategory == $cat['id']);
                            ?>
                                <div class="form-check small mb-2">
                                    <input class="form-check-input" type="checkbox" name="category[]" value="<?= htmlspecialchars($cat['slug']) ?>" id="cat_<?= $cat['id'] ?>" <?= $isChecked ? 'checked' : '' ?>>
                                    <label class="form-check-label d-flex justify-content-between text-dark" for="cat_<?= $cat['id'] ?>">
                                        <span><?= htmlspecialchars($cat['name']) ?></span>
                                        <span class="text-muted">(<?= $cat['product_count'] ?>)</span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Price Range Slider -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small text-uppercase text-secondary m-0">Max Price</label>
                            <span id="priceRangeDisplay" class="fw-bold text-danger small">₹ 3,000</span>
                        </div>
                        <input type="range" class="form-range" id="priceRangeSlider" min="100" max="3000" step="50" value="3000">
                        <div class="d-flex justify-content-between text-muted small" style="font-size: 0.72rem;">
                            <span>₹100</span>
                            <span>₹3,000+</span>
                        </div>
                    </div>

                    <!-- Stock Availability Filter -->
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase text-secondary">Availability</label>
                        <div class="form-check small">
                            <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="filterInStock">
                            <label class="form-check-label text-dark" for="filterInStock">
                                In Stock Only
                            </label>
                        </div>
                    </div>

                    <!-- Special Collection Tags -->
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase text-secondary">Collections</label>
                        <div class="form-check small mb-1">
                            <input class="form-check-input" type="radio" name="filter" value="" id="filterAll" <?= empty($activeFilter) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="filterAll">All Items</label>
                        </div>
                        <div class="form-check small mb-1">
                            <input class="form-check-input" type="radio" name="filter" value="new" id="filterNew" <?= $activeFilter === 'new' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="filterNew">New Arrivals</label>
                        </div>
                        <div class="form-check small">
                            <input class="form-check-input" type="radio" name="filter" value="bestseller" id="filterBest" <?= $activeFilter === 'bestseller' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="filterBest">Best Sellers</label>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Main Product Catalog Area -->
        <div class="col-lg-9">
            <!-- Catalog Header (Count + Sorting) -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 bg-white p-3 rounded-3 shadow-sm border mb-4">
                <div>
                    <h5 class="fw-bold mb-0 fs-6" id="shopResultCount"><?= $totalProducts ?> Products Found</h5>
                    <?php if (!empty($activeSearch)): ?>
                        <div class="text-muted small">Search results for "<strong><?= htmlspecialchars($activeSearch) ?></strong>"</div>
                    <?php endif; ?>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label for="shopSortSelect" class="small fw-semibold text-muted text-nowrap">Sort By:</label>
                    <select id="shopSortSelect" class="form-select form-select-sm" style="width: 170px;">
                        <option value="newest" <?= $activeSort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="popular" <?= $activeSort === 'popular' ? 'selected' : '' ?>>Best Selling</option>
                        <option value="price_low" <?= $activeSort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_high" <?= $activeSort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="name_asc" <?= $activeSort === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                    </select>
                </div>
            </div>

            <!-- Product Cards Grid Container -->
            <div class="row g-3 g-md-4" id="shopProductGrid">
                <?php if (empty($initialProducts)): ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-search text-muted display-4"></i>
                        <h5 class="mt-3 fw-bold">No Products Found</h5>
                        <p class="text-muted small">Try modifying your filter selections or search terms.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($initialProducts as $prod): ?>
                        <?php renderProductCard($prod, 'col-6 col-md-6 col-lg-4 mb-4'); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
