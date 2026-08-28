<?php
/**
 * Admin Order Management - List & Workflow
 */

declare(strict_types=1);

$adminTitle = "Order Management";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

$statusFilter = $_GET['status'] ?? '';
$paymentFilter = $_GET['payment'] ?? '';
$search = trim($_GET['search'] ?? '');
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$where = ["1=1"];
$params = [];

if (!empty($statusFilter)) {
    $where[] = "order_status = ?";
    $params[] = $statusFilter;
}

if (!empty($paymentFilter)) {
    $where[] = "payment_status = ?";
    $params[] = $paymentFilter;
}

if (!empty($search)) {
    $where[] = "(order_number LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ? OR customer_email LIKE ?)";
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if (!empty($dateFrom)) {
    $where[] = "DATE(created_at) >= ?";
    $params[] = $dateFrom;
}
if (!empty($dateTo)) {
    $where[] = "DATE(created_at) <= ?";
    $params[] = $dateTo;
}

$whereSql = implode(' AND ', $where);

// Count
$countSql = "SELECT COUNT(*) FROM orders WHERE $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalOrders = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalOrders / $limit);

// Fetch Orders
$sql = "SELECT * FROM orders WHERE $whereSql ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Customer Orders</h4>
        <p class="text-muted small mb-0">Track customer orders, manage shipping timelines, and generate invoices.</p>
    </div>
</div>

<!-- Filter Bar -->
<div class="admin-card mb-4">
    <div class="admin-card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Order #, Name, Phone..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Order Statuses</option>
                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                    <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="packed" <?= $statusFilter === 'packed' ? 'selected' : '' ?>>Packed</option>
                    <option value="shipped" <?= $statusFilter === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                    <option value="out_for_delivery" <?= $statusFilter === 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                    <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                    <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="payment" class="form-select form-select-sm">
                    <option value="">All Payments</option>
                    <option value="pending" <?= $paymentFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="paid" <?= $paymentFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
                    <option value="refunded" <?= $paymentFilter === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="from" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFrom) ?>" title="From Date">
            </div>
            <div class="col-md-2">
                <input type="date" name="to" class="form-control form-control-sm" value="<?= htmlspecialchars($dateTo) ?>" title="To Date">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="bi bi-search"></i></button>
                <a href="<?= ADMIN_URL ?>orders/" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Orders Table -->
<div class="admin-card">
    <div class="admin-card-header d-flex justify-content-between align-items-center">
        <h6 class="admin-card-title m-0">Orders List (<?= $totalOrders ?>)</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Customer Name & Contact</th>
                    <th>Total Amount</th>
                    <th>Payment</th>
                    <th>Order Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No orders found matching the filter criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td class="fw-bold text-danger">
                                <a href="<?= ADMIN_URL ?>orders/view.php?id=<?= $ord['id'] ?>" class="text-danger text-decoration-none">
                                    #<?= htmlspecialchars($ord['order_number']) ?>
                                </a>
                            </td>
                            <td>
                                <div><?= date('d M Y', strtotime($ord['created_at'])) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= date('h:i A', strtotime($ord['created_at'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($ord['customer_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    <i class="bi bi-telephone"></i> <?= htmlspecialchars($ord['customer_phone']) ?>
                                </div>
                            </td>
                            <td class="fw-bold text-dark"><?= formatPrice($ord['grand_total']) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border small"><?= htmlspecialchars($ord['payment_method']) ?></span>
                                <span class="badge <?= $ord['payment_status'] === 'paid' ? 'bg-success' : 'bg-warning text-dark' ?> small"><?= strtoupper($ord['payment_status']) ?></span>
                            </td>
                            <td>
                                <span class="badge badge-status badge-<?= htmlspecialchars($ord['order_status']) ?>"><?= htmlspecialchars($ord['order_status']) ?></span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= ADMIN_URL ?>orders/view.php?id=<?= $ord['id'] ?>" class="btn btn-outline-dark" title="View & Process"><i class="bi bi-eye"></i></a>
                                    <a href="<?= ADMIN_URL ?>orders/invoice.php?id=<?= $ord['id'] ?>" target="_blank" class="btn btn-outline-secondary" title="Print Invoice"><i class="bi bi-printer"></i></a>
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
                        <a class="page-link <?= $i === $page ? 'bg-danger border-danger text-white' : 'text-dark' ?>" href="?page=<?= $i ?>&status=<?= urlencode($statusFilter) ?>&payment=<?= urlencode($paymentFilter) ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
