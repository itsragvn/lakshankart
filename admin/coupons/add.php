<?php
/**
 * Admin - Add New Coupon
 */

declare(strict_types=1);

$adminTitle = "Add Coupon";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_coupon'])) {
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
        $stmt = $pdo->prepare("SELECT id FROM coupons WHERE code = ? LIMIT 1");
        $stmt->execute([$code]);
        if ($stmt->fetch()) {
            $errors[] = 'A coupon with this code already exists.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$code, $type, $value, $minAmount, $maxDiscount, $startDate, $endDate, $status]);

            setFlash('success', "Coupon '{$code}' created successfully!");
            header('Location: ' . ADMIN_URL . 'coupons/');
            exit;
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Create Promotional Coupon</h4>
        <p class="text-muted small mb-0">Configure discount rules and validity dates.</p>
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
                            <input type="text" name="code" class="form-control text-uppercase" required placeholder="e.g. FESTIVE20" value="<?= htmlspecialchars($_POST['code'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Discount Type <span class="text-danger">*</span></label>
                            <select name="discount_type" class="form-select">
                                <option value="percentage">Percentage Discount (%)</option>
                                <option value="fixed">Fixed Amount Discount (₹)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Discount Value <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="discount_value" class="form-control" required placeholder="e.g. 10 or 150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Min Cart Amount (₹)</label>
                            <input type="number" step="0.01" name="min_order_amount" class="form-control" value="499.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Max Cap (₹) (Optional)</label>
                            <input type="number" step="0.01" name="max_discount" class="form-control" placeholder="Optional max cap">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Start Date</label>
                            <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">End Date</label>
                            <input type="date" name="end_date" class="form-control" value="<?= date('Y-12-31') ?>">
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="status" id="chkActive" checked>
                        <label class="form-check-label fw-bold" for="chkActive">Coupon Active</label>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="save_coupon" class="btn btn-lakshan-primary py-2 fw-bold">Save Coupon</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
