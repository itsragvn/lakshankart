<?php
/**
 * Admin Product Management - Catalog List
 */

declare(strict_types=1);

$adminTitle = "Product Catalog";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Bulk Actions Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $action = $_POST['bulk_action'];
    $selectedIds = $_POST['selected_ids'] ?? [];

    if (!empty($selectedIds) && is_array($selectedIds)) {
        $cleanIds = array_map('intval', $selectedIds);
        $inClause = implode(',', $cleanIds);

        if ($action === 'activate') {
            $pdo->query("UPDATE products SET status = 1 WHERE id IN ($inClause)");
            setFlash('success', 'Selected products activated.');
        } elseif ($action === 'deactivate') {
            $pdo->query("UPDATE products SET status = 0 WHERE id IN ($inClause)");
            setFlash('info', 'Selected products deactivated.');
        } elseif ($action === 'delete') {
            $pdo->query("DELETE FROM products WHERE id IN ($inClause)");
            setFlash('danger', 'Selected products deleted permanently.');
        }
    }
    header('Location: ' . ADMIN_URL . 'products/');
    exit;
}

// Single Status Toggle
if (isset($_GET['toggle_status'])) {
    $prodId = (int)$_GET['toggle_status'];
    $pdo->query("UPDATE products SET status = 1 - status WHERE id = $prodId");
    setFlash('info', 'Product status updated.');
    header('Location: ' . ADMIN_URL . 'products/');
    exit;
}

// Filtering & Search
$search = trim($_GET['search'] ?? '');
$categoryFilter = (int)($_GET['category'] ?? 0);
$stockFilter = $_GET['stock'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.tags LIKE ?)";
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like]);
}

if ($categoryFilter > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryFilter;
}

if ($stockFilter === 'low') {
    $where[] = "p.stock_quantity <= p.low_stock_threshold AND p.stock_quantity > 0";
} elseif ($stockFilter === 'out') {
    $where[] = "p.stock_quantity = 0";
}

$whereSql = implode(' AND ', $where);

// Total Count
$countSql = "SELECT COUNT(*) FROM products p WHERE $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalProducts / $limit);

// Fetch Products
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE $whereSql 
        ORDER BY p.id DESC 
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Fetch All Categories for Filter
$allCats = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Product Management</h4>
        <p class="text-muted small mb-0">Manage apparel, cold-pressed oils, gourmet cakes, pricing, and stock.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= ADMIN_URL ?>products/add.php" class="btn btn-lakshan-primary btn-sm px-3">
            <i class="bi bi-plus-circle me-1"></i> Add New Product
        </a>
    </div>
</div>

<!-- Filters Bar -->
<div class="admin-card mb-4">
    <div class="admin-card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by name, SKU or tag..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <?php foreach ($allCats as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $categoryFilter === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="stock" class="form-select form-select-sm">
                    <option value="">All Stock Levels</option>
                    <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Low Stock</option>
                    <option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>Out of Stock</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="bi bi-filter"></i> Filter</button>
                <a href="<?= ADMIN_URL ?>products/" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<form method="POST">
    <div class="admin-card">
        <div class="admin-card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <select name="bulk_action" id="bulkActionSelect" class="form-select form-select-sm" style="width: 140px;" disabled>
                    <option value="">Bulk Actions</option>
                    <option value="activate">Activate</option>
                    <option value="deactivate">Deactivate</option>
                    <option value="delete">Delete</option>
                </select>
                <button type="submit" id="bulkActionSubmit" class="btn btn-outline-dark btn-sm" disabled onclick="return confirm('Apply bulk action to selected items?');">Apply</button>
            </div>
            <span class="text-muted small">Total: <strong><?= $totalProducts ?></strong> products</span>
        </div>

        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th style="width: 40px;"><input type="checkbox" id="selectAllRows" class="form-check-input"></th>
                        <th style="width: 60px;">Image</th>
                        <th>Product Details</th>
                        <th>Category</th>
                        <th>Sale Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No products found matching the criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): 
                            $img = getProductPrimaryImage((int)$p['id'], $p['name']);
                            $isLow = (int)$p['stock_quantity'] <= (int)$p['low_stock_threshold'];
                            $isOut = (int)$p['stock_quantity'] === 0;
                        ?>
                            <tr>
                                <td><input type="checkbox" name="selected_ids[]" value="<?= $p['id'] ?>" class="form-check-input row-checkbox"></td>
                                <td>
                                    <img src="<?= htmlspecialchars($img) ?>" alt="Product" class="rounded" style="width: 48px; height: 48px; object-fit: cover;">
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($p['name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        SKU: <strong><?= htmlspecialchars($p['sku']) ?></strong> 
                                        &bull; Type: <span class="text-uppercase"><?= htmlspecialchars($p['product_type']) ?></span>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($p['category_name']) ?></span></td>
                                <td>
                                    <div class="fw-bold text-danger"><?= formatPrice($p['sale_price']) ?></div>
                                    <?php if ((float)$p['regular_price'] > (float)$p['sale_price']): ?>
                                        <div class="text-muted text-decoration-line-through" style="font-size: 0.72rem;"><?= formatPrice($p['regular_price']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $isOut ? 'bg-danger' : ($isLow ? 'bg-warning text-dark' : 'bg-success') ?>">
                                        <?= $p['stock_quantity'] ?> units
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= ADMIN_URL ?>products/?toggle_status=<?= $p['id'] ?>" class="badge text-decoration-none <?= $p['status'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                        <?= $p['status'] ? 'Active' : 'Inactive' ?>
                                    </a>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= BASE_URL ?>product.php?slug=<?= urlencode($p['slug']) ?>" target="_blank" class="btn btn-outline-secondary" title="View live product"><i class="bi bi-box-arrow-up-right"></i></a>
                                        <a href="<?= ADMIN_URL ?>products/edit.php?id=<?= $p['id'] ?>" class="btn btn-outline-dark" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <a href="<?= ADMIN_URL ?>products/delete.php?id=<?= $p['id'] ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to permanently delete this product?');"><i class="bi bi-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="admin-card-footer p-3 border-top d-flex justify-content-center">
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link <?= $i === $page ? 'bg-danger border-danger text-white' : 'text-dark' ?>" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= $categoryFilter ?>&stock=<?= $stockFilter ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
