<?php
/**
 * Admin Customer Management
 */

declare(strict_types=1);

$adminTitle = "Customers";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Status Toggle
if (isset($_GET['toggle_status'])) {
    $uid = (int)$_GET['toggle_status'];
    $pdo->query("UPDATE users SET status = 1 - status WHERE id = $uid");
    setFlash('info', 'Customer status updated.');
    header('Location: ' . ADMIN_URL . 'customers/');
    exit;
}

$search = trim($_GET['search'] ?? '');
$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$whereSql = implode(' AND ', $where);

$sql = "SELECT u.*, 
               COUNT(o.id) as order_count,
               COALESCE(SUM(o.grand_total), 0) as total_spent,
               MAX(o.created_at) as last_order_date
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id AND o.order_status != 'cancelled'
        WHERE $whereSql
        GROUP BY u.id
        ORDER BY u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Customer Management</h4>
        <p class="text-muted small mb-0">Manage customer accounts, purchase histories, and lifetime spend analytics.</p>
    </div>
</div>

<div class="admin-card mb-4">
    <div class="admin-card-body py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by customer name, email or phone..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="bi bi-search"></i> Search</button>
                <a href="<?= ADMIN_URL ?>customers/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Email & Mobile</th>
                    <th>Total Orders</th>
                    <th>Lifetime Spent</th>
                    <th>Last Order</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No customers registered yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($c['name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;">Joined: <?= date('d M Y', strtotime($c['created_at'])) ?></div>
                            </td>
                            <td>
                                <div><i class="bi bi-envelope text-muted me-1"></i> <?= htmlspecialchars($c['email']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-telephone text-muted me-1"></i> <?= htmlspecialchars($c['phone'] ?? 'N/A') ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= $c['order_count'] ?> orders</span></td>
                            <td class="fw-bold text-danger"><?= formatPrice($c['total_spent']) ?></td>
                            <td class="small text-secondary"><?= $c['last_order_date'] ? date('d M Y', strtotime($c['last_order_date'])) : 'Never' ?></td>
                            <td>
                                <a href="<?= ADMIN_URL ?>customers/?toggle_status=<?= $c['id'] ?>" class="badge text-decoration-none <?= $c['status'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                    <?= $c['status'] ? 'Active' : 'Disabled' ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <a href="<?= ADMIN_URL ?>customers/view.php?id=<?= $c['id'] ?>" class="btn btn-outline-dark btn-sm"><i class="bi bi-eye"></i> View Profile</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
