<?php
/**
 * Admin Coupon Management - List
 */

declare(strict_types=1);

$adminTitle = "Coupon Management";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Status Toggle
if (isset($_GET['toggle_status'])) {
    $cpnId = (int)$_GET['toggle_status'];
    $pdo->query("UPDATE coupons SET status = 1 - status WHERE id = $cpnId");
    setFlash('info', 'Coupon status updated.');
    header('Location: ' . ADMIN_URL . 'coupons/');
    exit;
}

$stmt = $pdo->query("SELECT c.*, COUNT(u.id) as total_used 
                     FROM coupons c 
                     LEFT JOIN coupon_usage u ON c.id = u.coupon_id 
                     GROUP BY c.id 
                     ORDER BY c.id DESC");
$coupons = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Promotional Coupons</h4>
        <p class="text-muted small mb-0">Create discount promo codes (Percentage / Fixed Value) with spend limits.</p>
    </div>
    <a href="<?= ADMIN_URL ?>coupons/add.php" class="btn btn-lakshan-primary btn-sm px-3">
        <i class="bi bi-plus-circle me-1"></i> Add Coupon
    </a>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Coupon Code</th>
                    <th>Discount</th>
                    <th>Min. Cart Value</th>
                    <th>Max Discount</th>
                    <th>Validity Period</th>
                    <th>Usage</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($coupons)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">No coupons created yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($coupons as $cpn): ?>
                        <tr>
                            <td class="fw-bold text-danger">
                                <span class="badge bg-dark fs-6 px-3 py-2 letter-spacing-1"><?= htmlspecialchars($cpn['code']) ?></span>
                            </td>
                            <td class="fw-bold text-dark">
                                <?= $cpn['discount_type'] === 'percentage' ? $cpn['discount_value'] . '%' : formatPrice($cpn['discount_value']) ?>
                            </td>
                            <td><?= formatPrice($cpn['min_order_amount']) ?></td>
                            <td><?= !empty($cpn['max_discount']) ? formatPrice($cpn['max_discount']) : 'No Limit' ?></td>
                            <td class="small text-secondary">
                                <?= date('d M Y', strtotime($cpn['start_date'])) ?> to <?= date('d M Y', strtotime($cpn['end_date'])) ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= $cpn['total_used'] ?> used</span>
                            </td>
                            <td>
                                <a href="<?= ADMIN_URL ?>coupons/?toggle_status=<?= $cpn['id'] ?>" class="badge text-decoration-none <?= $cpn['status'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                    <?= $cpn['status'] ? 'Active' : 'Inactive' ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= ADMIN_URL ?>coupons/edit.php?id=<?= $cpn['id'] ?>" class="btn btn-outline-dark" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <a href="<?= ADMIN_URL ?>coupons/delete.php?id=<?= $cpn['id'] ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Delete this coupon code?');"><i class="bi bi-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
