<?php
/**
 * Lakshan Kart - Customer Account Portal
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin('login.php');

$pdo = getDBConnection();
$currentUser = getCurrentUser();
$userId = (int)$currentUser['id'];

// Profile Update Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if (!empty($name) && !empty($phone)) {
        if (!empty($newPassword)) {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, password_hash = ? WHERE id = ?");
            $stmt->execute([$name, $phone, $hash, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $stmt->execute([$name, $phone, $userId]);
        }
        $_SESSION['user_name'] = $name;
        setFlash('success', 'Profile updated successfully!');
        header('Location: ' . BASE_URL . 'account.php');
        exit;
    }
}

// Add Address Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_address'])) {
    $addrName = sanitize($_POST['addr_name'] ?? '');
    $addrPhone = sanitize($_POST['addr_phone'] ?? '');
    $addrLine1 = sanitize($_POST['address_line1'] ?? '');
    $addrLine2 = sanitize($_POST['address_line2'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $pincode = sanitize($_POST['pincode'] ?? '');
    $type = sanitize($_POST['type'] ?? 'Home');

    if (!empty($addrName) && !empty($addrLine1) && !empty($city) && !empty($pincode)) {
        $stmt = $pdo->prepare("INSERT INTO addresses (user_id, name, phone, address_line1, address_line2, city, state, pincode, type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $addrName, $addrPhone, $addrLine1, $addrLine2, $city, $state, $pincode, $type]);
        setFlash('success', 'New address added to your address book!');
        header('Location: ' . BASE_URL . 'account.php');
        exit;
    }
}

// Delete Address
if (isset($_GET['delete_addr'])) {
    $delId = (int)$_GET['delete_addr'];
    $pdo->prepare("DELETE FROM addresses WHERE id = ? AND user_id = ?")->execute([$delId, $userId]);
    setFlash('info', 'Address removed.');
    header('Location: ' . BASE_URL . 'account.php');
    exit;
}

// Fetch Saved Addresses
$stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

// Fetch Recent Orders (Top 3)
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 3");
$stmt->execute([$userId]);
$recentOrders = $stmt->fetchAll();

$pageTitle = "My Account";
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page">My Account</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4 py-md-5">
    <div class="row g-4">
        <!-- Sidebar Navigation -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white mb-4">
                <div class="text-center py-3 border-bottom mb-3">
                    <div class="rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center fw-bold fs-3 mb-2" style="width: 65px; height: 65px;">
                        <?= strtoupper(substr($currentUser['name'], 0, 1)) ?>
                    </div>
                    <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($currentUser['name']) ?></h6>
                    <span class="text-muted small"><?= htmlspecialchars($currentUser['email']) ?></span>
                </div>
                <div class="list-group list-group-flush small">
                    <a href="<?= BASE_URL ?>account.php" class="list-group-item list-group-item-action active bg-danger border-danger"><i class="bi bi-person me-2"></i> Profile & Addresses</a>
                    <a href="<?= BASE_URL ?>orders.php" class="list-group-item list-group-item-action"><i class="bi bi-box-seam me-2"></i> Order History</a>
                    <a href="<?= BASE_URL ?>wishlist.php" class="list-group-item list-group-item-action"><i class="bi bi-heart me-2"></i> Wishlist</a>
                    <a href="<?= BASE_URL ?>track-order.php" class="list-group-item list-group-item-action"><i class="bi bi-geo-alt me-2"></i> Track Order</a>
                    <a href="<?= BASE_URL ?>logout.php" class="list-group-item list-group-item-action text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <!-- Profile Details Card -->
            <div class="card border-0 shadow-sm rounded-3 p-4 bg-white mb-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Profile Information</h5>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Full Name</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($currentUser['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Email Address</label>
                            <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($currentUser['email']) ?>" readonly disabled>
                            <div class="form-text small" style="font-size: 0.72rem;">Email address cannot be changed.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Mobile Phone</label>
                            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">New Password (Leave blank to keep current)</label>
                            <input type="password" name="new_password" class="form-control" placeholder="••••••••">
                        </div>
                        <div class="col-12 mt-3">
                            <button type="submit" name="update_profile" class="btn btn-lakshan-primary btn-sm px-4 py-2 fw-bold">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Saved Addresses -->
            <div class="card border-0 shadow-sm rounded-3 p-4 bg-white mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h5 class="fw-bold text-dark mb-0">Delivery Address Book</h5>
                    <button class="btn btn-outline-danger btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#newAddressCollapse">
                        <i class="bi bi-plus-circle me-1"></i> Add New Address
                    </button>
                </div>

                <!-- Add Address Collapse -->
                <div class="collapse mb-4" id="newAddressCollapse">
                    <div class="p-3 bg-light rounded-3 border">
                        <h6 class="fw-bold mb-3">Add New Delivery Destination</h6>
                        <form method="POST">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Receiver Name</label>
                                    <input type="text" name="addr_name" class="form-control form-control-sm" required value="<?= htmlspecialchars($currentUser['name']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Phone Number</label>
                                    <input type="tel" name="addr_phone" class="form-control form-control-sm" required value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Address Line 1</label>
                                    <input type="text" name="address_line1" class="form-control form-control-sm" required placeholder="House/Flat No, Street">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold">Address Line 2 (Optional)</label>
                                    <input type="text" name="address_line2" class="form-control form-control-sm" placeholder="Landmark or Area">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">City</label>
                                    <input type="text" name="city" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">State</label>
                                    <input type="text" name="state" class="form-control form-control-sm" required value="Tamil Nadu">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Pincode</label>
                                    <input type="text" name="pincode" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-12 mt-2">
                                    <button type="submit" name="add_address" class="btn btn-lakshan-primary btn-sm">Save Address</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (empty($addresses)): ?>
                    <p class="text-muted small mb-0">No saved addresses found. Add one for quick checkouts.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($addresses as $addr): ?>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 position-relative h-100 bg-light">
                                    <span class="badge bg-secondary mb-2"><?= htmlspecialchars($addr['type']) ?></span>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($addr['name']) ?></div>
                                    <div class="small text-secondary mb-2">
                                        <?= htmlspecialchars($addr['address_line1']) ?><br>
                                        <?= !empty($addr['address_line2']) ? htmlspecialchars($addr['address_line2']) . '<br>' : '' ?>
                                        <?= htmlspecialchars($addr['city']) ?>, <?= htmlspecialchars($addr['state']) ?> - <?= htmlspecialchars($addr['pincode']) ?><br>
                                        Phone: <?= htmlspecialchars($addr['phone']) ?>
                                    </div>
                                    <a href="<?= BASE_URL ?>account.php?delete_addr=<?= $addr['id'] ?>" class="btn btn-sm text-danger p-0 small" onclick="return confirm('Delete this address?');">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Orders Preview -->
            <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h5 class="fw-bold text-dark mb-0">Recent Orders</h5>
                    <a href="<?= BASE_URL ?>orders.php" class="btn btn-link text-danger p-0 small fw-bold">View All Orders &rarr;</a>
                </div>

                <?php if (empty($recentOrders)): ?>
                    <p class="text-muted small mb-0">You haven't placed any orders yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $ro): ?>
                                    <tr>
                                        <td class="fw-bold text-danger"><?= htmlspecialchars($ro['order_number']) ?></td>
                                        <td><?= date('d M Y', strtotime($ro['created_at'])) ?></td>
                                        <td class="fw-bold"><?= formatPrice($ro['grand_total']) ?></td>
                                        <td>
                                            <span class="badge badge-status badge-<?= htmlspecialchars($ro['order_status']) ?>"><?= htmlspecialchars($ro['order_status']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>track-order.php?order=<?= urlencode($ro['order_number']) ?>&contact=<?= urlencode($ro['customer_phone']) ?>" class="btn btn-sm btn-outline-danger py-0 px-2">Track</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
