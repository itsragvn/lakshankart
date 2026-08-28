<?php
/**
 * Admin Inventory & Stock Management
 */

declare(strict_types=1);

$adminTitle = "Inventory & Stock";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Handle Manual Stock Adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $variantId = !empty($_POST['variant_id']) ? (int)$_POST['variant_id'] : null;
    $adjustmentType = $_POST['adj_type'] ?? 'add'; // 'add' or 'subtract'
    $qty = abs((int)($_POST['quantity'] ?? 0));
    $reason = sanitize($_POST['reason'] ?? 'Manual Stock Adjustment');

    if ($productId > 0 && $qty > 0) {
        $movementQty = ($adjustmentType === 'add') ? $qty : -$qty;
        $movementType = ($adjustmentType === 'add') ? 'added' : 'adjusted';

        recordStockMovement($productId, $variantId, $movementType, $movementQty, 'ADMIN-MANUAL', $reason);
        setFlash('success', "Stock adjusted successfully ({$adjustmentType} {$qty} units).");
    }
    header('Location: ' . ADMIN_URL . 'inventory/');
    exit;
}

// Fetch Inventory Matrix
$categoryFilter = (int)($_GET['category'] ?? 0);
$stockStatus = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$where = ["p.status = 1"];
$params = [];

if ($categoryFilter > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryFilter;
}

if (!empty($search)) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

if ($stockStatus === 'low') {
    $where[] = "p.stock_quantity <= p.low_stock_threshold AND p.stock_quantity > 0";
} elseif ($stockStatus === 'out') {
    $where[] = "p.stock_quantity = 0";
}

$whereSql = implode(' AND ', $where);

$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE $whereSql 
        ORDER BY p.stock_quantity ASC, p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inventoryItems = $stmt->fetchAll();

$allCats = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Inventory Management</h4>
        <p class="text-muted small mb-0">Monitor live warehouse quantities, low-stock thresholds, and record manual stock adjustments.</p>
    </div>
    <a href="<?= ADMIN_URL ?>reports/stock.php" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Stock Movement Audit Log</a>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
    <div class="admin-card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search product name or SKU..." value="<?= htmlspecialchars($search) ?>">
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
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Stock Levels</option>
                    <option value="low" <?= $stockStatus === 'low' ? 'selected' : '' ?>>Low Stock Threshold Exceeded</option>
                    <option value="out" <?= $stockStatus === 'out' ? 'selected' : '' ?>>Out of Stock (0)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="bi bi-filter"></i> Filter</button>
                <a href="<?= ADMIN_URL ?>inventory/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Inventory Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Product & SKU</th>
                    <th>Category</th>
                    <th>Current Warehouse Stock</th>
                    <th>Low Stock Threshold</th>
                    <th>Stock Condition</th>
                    <th class="text-end">Manual Adjust</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($inventoryItems)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No inventory records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($inventoryItems as $item): 
                        $isOut = (int)$item['stock_quantity'] === 0;
                        $isLow = (int)$item['stock_quantity'] <= (int)$item['low_stock_threshold'];
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($item['name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;">SKU: <strong><?= htmlspecialchars($item['sku']) ?></strong> &bull; Type: <?= strtoupper($item['product_type']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($item['category_name']) ?></span></td>
                            <td>
                                <span class="fs-6 fw-bold <?= $isOut ? 'text-danger' : ($isLow ? 'text-warning' : 'text-success') ?>">
                                    <?= $item['stock_quantity'] ?> units
                                </span>
                            </td>
                            <td><?= $item['low_stock_threshold'] ?> units</td>
                            <td>
                                <?php if ($isOut): ?>
                                    <span class="badge bg-danger">OUT OF STOCK</span>
                                <?php elseif ($isLow): ?>
                                    <span class="badge bg-warning text-dark">LOW STOCK ALERT</span>
                                <?php else: ?>
                                    <span class="badge bg-success">IN STOCK</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-dark btn-sm btn-open-adjust-modal" 
                                        data-product-id="<?= $item['id'] ?>"
                                        data-product-name="<?= htmlspecialchars($item['name']) ?>"
                                        data-product-stock="<?= $item['stock_quantity'] ?>">
                                    <i class="bi bi-pencil-square me-1"></i> Adjust Qty
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Stock Adjustment Modal -->
<div class="modal fade" id="stockAdjustModal" tabindex="-1" aria-labelledby="stockAdjustModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom py-2">
                <h6 class="modal-title fw-bold" id="stockAdjustModalLabel"><i class="bi bi-boxes text-danger me-2"></i> Adjust Product Stock</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="product_id" id="modalProdId" value="">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Product</label>
                        <div class="fw-bold text-dark fs-6" id="modalProdName"></div>
                        <div class="small text-secondary">Current Stock: <strong id="modalProdCurrentStock"></strong> units</div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Adjustment Action</label>
                            <select name="adj_type" class="form-select form-select-sm">
                                <option value="add">Add Units (+)</option>
                                <option value="subtract">Deduct Units (-)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Quantity (Units)</label>
                            <input type="number" name="quantity" class="form-control form-control-sm" value="10" min="1" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Reason / Note</label>
                        <select name="reason" class="form-select form-select-sm mb-2">
                            <option value="Supplier Purchase Order Inflow">Supplier Purchase Order Inflow</option>
                            <option value="Physical Warehouse Inventory Recount">Physical Warehouse Inventory Recount</option>
                            <option value="Damaged / Defective Stock Write-off">Damaged / Defective Stock Write-off</option>
                            <option value="Customer Return Inflow">Customer Return Inflow</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="adjust_stock" class="btn btn-lakshan-primary btn-sm px-3">Confirm Stock Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const adjustBtns = document.querySelectorAll('.btn-open-adjust-modal');
    const modalEl = document.getElementById('stockAdjustModal');
    
    if (modalEl) {
        const bsModal = new bootstrap.Modal(modalEl);
        adjustBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('modalProdId').value = this.dataset.productId;
                document.getElementById('modalProdName').textContent = this.dataset.productName;
                document.getElementById('modalProdCurrentStock').textContent = this.dataset.productStock;
                bsModal.show();
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
