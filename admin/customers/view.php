<?php
/**
 * Admin - View Customer Profile & Orders
 */

declare(strict_types=1);

$adminTitle = "Customer Profile";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$userId = (int)($_GET['id'] ?? 0);

if ($userId <= 0) {
    header('Location: ' . ADMIN_URL . 'customers/');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('danger', 'Customer not found.');
    header('Location: ' . ADMIN_URL . 'customers/');
    exit;
}

// Fetch Addresses
$stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ?");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

// Fetch Customer Orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><?= htmlspecialchars($user['name']) ?></h4>
        <p class="text-muted small mb-0">Customer ID: #<?= $user['id'] ?> &bull; Joined: <?= date('d M Y', strtotime($user['created_at'])) ?></p>
    </div>
    <a href="<?= ADMIN_URL ?>customers/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Customers</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <!-- Customer Card -->
        <div class="admin-card mb-4">
            <div class="admin-card-header"><h6 class="admin-card-title">Customer Information</h6></div>
            <div class="admin-card-body small">
                <div class="mb-2"><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></div>
                <div class="mb-2"><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></div>
                <div class="mb-2"><strong>Phone:</strong> <?= htmlspecialchars($user['phone'] ?? 'N/A') ?></div>
                <div class="mb-3">
                    <strong>Status:</strong>
                    <span class="badge <?= $user['status'] ? 'bg-success' : 'bg-secondary' ?>"><?= $user['status'] ? 'Active' : 'Disabled' ?></span>
                </div>
            </div>
        </div>

        <!-- Saved Addresses -->
        <div class="admin-card">
            <div class="admin-card-header"><h6 class="admin-card-title">Saved Delivery Addresses (<?= count($addresses) ?>)</h6></div>
            <div class="admin-card-body p-0">
                <ul class="list-group list-group-flush small">
                    <?php if (empty($addresses)): ?>
                        <li class="list-group-item text-muted py-3">No saved addresses on file.</li>
                    <?php else: ?>
                        <?php foreach ($addresses as $a): ?>
                            <li class="list-group-item py-2">
                                <span class="badge bg-light text-dark border mb-1"><?= htmlspecialchars($a['type']) ?></span>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($a['name']) ?></div>
                                <div class="text-secondary">
                                    <?= htmlspecialchars($a['address_line1']) ?>, <?= htmlspecialchars($a['city']) ?> (<?= htmlspecialchars($a['pincode']) ?>)<br>
                                    Phone: <?= htmlspecialchars($a['phone']) ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <!-- Orders Placed -->
        <div class="admin-card">
            <div class="admin-card-header"><h6 class="admin-card-title">Order History (<?= count($orders) ?>)</h6></div>
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No orders found for this customer.</td></tr>
                        <?php else: ?>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td class="fw-bold text-danger">#<?= htmlspecialchars($o['order_number']) ?></td>
                                    <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                                    <td class="fw-bold"><?= formatPrice($o['grand_total']) ?></td>
                                    <td><span class="badge bg-light text-dark border small"><?= htmlspecialchars($o['payment_method']) ?></span></td>
                                    <td><span class="badge badge-status badge-<?= htmlspecialchars($o['order_status']) ?>"><?= htmlspecialchars($o['order_status']) ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= ADMIN_URL ?>orders/view.php?id=<?= $o['id'] ?>" class="btn btn-outline-dark btn-sm"><i class="bi bi-eye"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
