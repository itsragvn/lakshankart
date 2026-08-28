<?php
/**
 * Admin Stock Report & Movement Audit Trail
 */

declare(strict_types=1);

$adminTitle = "Stock & Inventory Report";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

$stockFilter = $_GET['status'] ?? '';
$categoryFilter = (int)($_GET['category'] ?? 0);

$where = ["1=1"];
$params = [];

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

// Fetch Products Stock
$sql = "SELECT p.*, c.name as category_name,
               COALESCE((SELECT SUM(quantity) FROM order_items oi WHERE oi.product_id = p.id), 0) as total_sold
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE $whereSql
        ORDER BY p.stock_quantity ASC, p.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stockRecords = $stmt->fetchAll();

// Fetch Recent 15 Stock Movement Audit Logs
$auditLogs = $pdo->query("SELECT sm.*, p.name as product_name, p.sku as product_sku 
                          FROM stock_movements sm 
                          JOIN products p ON sm.product_id = p.id 
                          ORDER BY sm.id DESC LIMIT 15")->fetchAll();

$allCats = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Stock Level & Movement Report</h4>
        <p class="text-muted small mb-0">Audit inventory adjustments, units sold, and low-stock warning levels.</p>
    </div>
</div>

<!-- Filter Bar -->
<div class="admin-card mb-4">
    <div class="admin-card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <select name="category" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <?php foreach ($allCats as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $categoryFilter === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Stock Levels</option>
                    <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Low Stock Alert (<= Threshold)</option>
                    <option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>Out of Stock (0)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="bi bi-filter"></i> Filter</button>
                <a href="<?= ADMIN_URL ?>reports/stock.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Stock Grid Table -->
<div class="admin-card mb-4">
    <div class="admin-card-header"><h6 class="admin-card-title">Warehouse Stock Inventory Table</h6></div>
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Product Name & SKU</th>
                    <th>Category</th>
                    <th>Available Stock</th>
                    <th>Total Units Sold</th>
                    <th>Threshold</th>
                    <th>Condition</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stockRecords)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No stock records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($stockRecords as $sr): 
                        $isOut = (int)$sr['stock_quantity'] === 0;
                        $isLow = (int)$sr['stock_quantity'] <= (int)$sr['low_stock_threshold'];
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($sr['name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;">SKU: <?= htmlspecialchars($sr['sku']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($sr['category_name']) ?></span></td>
                            <td class="fw-bold fs-6 <?= $isOut ? 'text-danger' : ($isLow ? 'text-warning' : 'text-dark') ?>">
                                <?= $sr['stock_quantity'] ?> units
                            </td>
                            <td><span class="badge bg-secondary"><?= $sr['total_sold'] ?> units sold</span></td>
                            <td><?= $sr['low_stock_threshold'] ?> units</td>
                            <td>
                                <?php if ($isOut): ?>
                                    <span class="badge bg-danger">OUT OF STOCK</span>
                                <?php elseif ($isLow): ?>
                                    <span class="badge bg-warning text-dark">LOW STOCK ALERT</span>
                                <?php else: ?>
                                    <span class="badge bg-success">HEALTHY</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Stock Movement History (Audit Trail) -->
<div class="admin-card">
    <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-clock-history me-2"></i> Recent Stock Movement Audit Trail</h6></div>
    <div class="table-responsive">
        <table class="table table-custom small">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Product</th>
                    <th>Movement Type</th>
                    <th>Quantity Change</th>
                    <th>Reference / Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($auditLogs)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No movement history logged yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($auditLogs as $log): 
                        $qty = (int)$log['quantity'];
                        $isPos = $qty > 0;
                    ?>
                        <tr>
                            <td><?= date('d M Y, h:i A', strtotime($log['created_at'])) ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($log['product_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;">SKU: <?= htmlspecialchars($log['product_sku']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border text-uppercase"><?= htmlspecialchars($log['movement_type']) ?></span>
                            </td>
                            <td class="fw-bold <?= $isPos ? 'text-success' : 'text-danger' ?>">
                                <?= $isPos ? '+' . $qty : $qty ?>
                            </td>
                            <td>
                                <span class="text-secondary"><?= htmlspecialchars($log['reference_id'] ?? '') ?></span> &bull; 
                                <span class="fst-italic text-muted"><?= htmlspecialchars($log['notes'] ?? '') ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
