<?php
/**
 * Admin - Edit Coupon
 */

declare(strict_types=1);

$adminTitle = "Edit Coupon";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$cpnId = (int)($_GET['id'] ?? 0);

if ($cpnId <= 0) {
    header('Location: ' . ADMIN_URL . 'coupons/');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
$stmt->execute([$cpnId]);
$coupon = $stmt->fetch();

if (!$coupon) {
    setFlash('danger', 'Coupon not found.');
    header('Location: ' . ADMIN_URL . 'coupons/');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_coupon'])) {
    $code = strtoupper(trim(sanitize($_POST['code'] ?? '')));
    $type = in_array($_POST['discount_type'] ?? '', ['percentage', 'fixed']) ? $_POST['discount_type'] : 'percentage';
    $value = (float)($_POST['discount_value'] ?? 0);
    $minAmount = (float)($_POST['min_order_amount'] ?? 0);
    $maxDiscount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
    $startDate = $_POST['start_date'] ?? date('Y-m-d');
    $endDate = $_POST['end_date'] ?? date('Y-12-31');
    $status = isset($_POST['status']) ? 1 : 0;

    if (empty($code)) $errors[] = 'Coupon code is required.';
    if ($value <= 0) $errors[] = 'Discount value must be greater than zero.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE coupons SET code = ?, discount_type = ?, discount_value = ?, min_order_amount = ?, max_discount = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?");
        $stmt->execute([$code, $type, $value, $minAmount, $maxDiscount, $startDate, $endDate, $status, $cpnId]);

        setFlash('success', "Coupon '{$code}' updated successfully!");
        header('Location: ' . ADMIN_URL . 'coupons/');
        exit;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Coupon: <?= htmlspecialchars($coupon['code']) ?></h4>
        <p class="text-muted small mb-0">Modify discount parameters, spend constraints or expiration dates.</p>
    </div>
    <a href="<?= ADMIN_URL ?>coupons/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Coupons</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger shadow-sm small">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Coupon Details</h6></div>
                <div class="admin-card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Coupon Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase" required value="<?= htmlspecialchars($coupon['code']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Discount Type <span class="text-danger">*</span></label>
                            <select name="discount_type" class="form-select">
                                <option value="percentage" <?= $coupon['discount_type'] === 'percentage' ? 'selected' : '' ?>>Percentage Discount (%)</option>
                                <option value="fixed" <?= $coupon['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed Amount Discount (₹)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Discount Value <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="discount_value" class="form-control" required value="<?= $coupon['discount_value'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Min Cart Amount (₹)</label>
                            <input type="number" step="0.01" name="min_order_amount" class="form-control" value="<?= $coupon['min_order_amount'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Max Cap (₹)</label>
                            <input type="number" step="0.01" name="max_discount" class="form-control" value="<?= htmlspecialchars((string)($coupon['max_discount'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Start Date</label>
                            <input type="date" name="start_date" class="form-control" value="<?= $coupon['start_date'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">End Date</label>
                            <input type="date" name="end_date" class="form-control" value="<?= $coupon['end_date'] ?>">
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="status" id="chkActive" <?= $coupon['status'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="chkActive">Coupon Active</label>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="update_coupon" class="btn btn-lakshan-primary py-2 fw-bold">Save Changes</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
