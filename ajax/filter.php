<?php
/**
 * AJAX Shop Filter & Product Grid Render
 * Lakshan Kart
 */

declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();

$categories = $_GET['category'] ?? [];
if (!is_array($categories) && !empty($categories)) {
    $categories = [$categories];
}

$search = trim($_GET['search'] ?? '');
$maxPrice = !empty($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$minPrice = !empty($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$inStockOnly = !empty($_GET['in_stock']) && $_GET['in_stock'] === '1';
$sort = $_GET['sort'] ?? 'newest';
$filter = $_GET['filter'] ?? ''; // e.g. 'new', 'featured', 'bestseller'
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = DEFAULT_PAGE_LIMIT;
$offset = ($page - 1) * $limit;

$where = ["p.status = 1"];
$params = [];

if (!empty($categories)) {
    $placeholders = [];
    foreach ($categories as $cat) {
        $placeholders[] = '?';
        // Can be slug or ID
        if (is_numeric($cat)) {
            $params[] = (int)$cat;
        } else {
            $params[] = $cat;
        }
    }
    $inClause = implode(',', $placeholders);
    $where[] = "(c.id IN ($inClause) OR c.slug IN ($inClause))";
    // Duplicate params for slug or id
    foreach ($categories as $cat) {
        $params[] = is_numeric($cat) ? (int)$cat : $cat;
    }
}

if (!empty($search)) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.tags LIKE ? OR c.name LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($maxPrice > 0) {
    $where[] = "p.sale_price <= ?";
    $params[] = $maxPrice;
}

if ($minPrice > 0) {
    $where[] = "p.sale_price >= ?";
    $params[] = $minPrice;
}

if ($inStockOnly) {
    $where[] = "p.stock_quantity > 0";
}

if ($filter === 'new') {
    $where[] = "p.is_new_arrival = 1";
} elseif ($filter === 'bestseller') {
    $where[] = "p.is_bestseller = 1";
} elseif ($filter === 'featured') {
    $where[] = "p.is_featured = 1";
}

$orderBy = match ($sort) {
    'price_low' => 'p.sale_price ASC',
    'price_high' => 'p.sale_price DESC',
    'popular' => 'p.is_bestseller DESC, p.id DESC',
    'name_asc' => 'p.name ASC',
    default => 'p.id DESC'
};

$whereSql = implode(' AND ', $where);

// Count Total
$countSql = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id WHERE $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalProducts / $limit);

// Fetch Products
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE $whereSql 
        ORDER BY $orderBy 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

ob_start();
if (empty($products)):
?>
    <div class="col-12 text-center py-5">
        <i class="bi bi-search text-muted display-4"></i>
        <h5 class="mt-3 fw-bold">No Products Found</h5>
        <p class="text-muted small">Try modifying your filter selections or search terms.</p>
        <button type="button" id="btnResetFilters" class="btn btn-sm btn-outline-danger mt-2">Clear All Filters</button>
    </div>
<?php else: ?>
    <?php foreach ($products as $prod): ?>
        <?php renderProductCard($prod, 'col-6 col-md-6 col-lg-4 mb-4'); ?>
    <?php endforeach; ?>
<?php endif; ?>

    <!-- Pagination Controls -->
    <?php if ($totalPages > 1): ?>
        <div class="col-12 mt-4">
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link shop-page-link text-dark" href="#" data-page="<?= $page - 1 ?>">&laquo; Prev</a>
                        </li>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link shop-page-link <?= $p === $page ? 'bg-danger border-danger text-white' : 'text-dark' ?>" href="#" data-page="<?= $p ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link shop-page-link text-dark" href="#" data-page="<?= $page + 1 ?>">Next &raquo;</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
<?php

$html = ob_get_clean();

echo json_encode([
    'success' => true,
    'html' => $html,
    'total_results' => $totalProducts,
    'current_page' => $page,
    'total_pages' => $totalPages
]);
