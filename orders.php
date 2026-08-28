<?php
/**
 * Lakshan Kart - Customer Order History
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

// Fetch all orders with item details
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$pageTitle = "My Orders";
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>account.php" class="text-decoration-none text-muted">Account</a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page">My Orders</li>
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
                    <a href="<?= BASE_URL ?>account.php" class="list-group-item list-group-item-action"><i class="bi bi-person me-2"></i> Profile & Addresses</a>
                    <a href="<?= BASE_URL ?>orders.php" class="list-group-item list-group-item-action active bg-danger border-danger"><i class="bi bi-box-seam me-2"></i> Order History</a>
                    <a href="<?= BASE_URL ?>wishlist.php" class="list-group-item list-group-item-action"><i class="bi bi-heart me-2"></i> Wishlist</a>
                    <a href="<?= BASE_URL ?>track-order.php" class="list-group-item list-group-item-action"><i class="bi bi-geo-alt me-2"></i> Track Order</a>
                    <a href="<?= BASE_URL ?>logout.php" class="list-group-item list-group-item-action text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
                </div>
            </div>
        </div>

        <!-- Orders List -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                <h5 class="fw-bold text-dark mb-4 border-bottom pb-2">Your Orders (<?= count($orders) ?>)</h5>

                <?php if (empty($orders)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-box-seam text-muted display-3"></i>
                        <h5 class="fw-bold mt-3">No orders yet</h5>
                        <p class="text-muted small">You haven't placed any orders with Lakshan Kart yet.</p>
                        <a href="<?= BASE_URL ?>shop.php" class="btn btn-lakshan-primary btn-sm px-4">Start Shopping &rarr;</a>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-4">
                        <?php foreach ($orders as $order): 
                            $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                            $stmt->execute([$order['id']]);
                            $orderItems = $stmt->fetchAll();
                        ?>
                            <div class="card border rounded-3 overflow-hidden">
                                <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
                                    <div>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold">#<?= htmlspecialchars($order['order_number']) ?></span>
                                        <span class="text-muted small ms-2">Date: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge badge-status badge-<?= htmlspecialchars($order['order_status']) ?>"><?= htmlspecialchars($order['order_status']) ?></span>
                                        <span class="fw-bold text-dark"><?= formatPrice($order['grand_total']) ?></span>
                                    </div>
                                </div>
                                <div class="card-body p-3">
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle mb-0 small">
                                            <tbody>
                                                <?php foreach ($orderItems as $it): 
                                                    $itemImg = getProductPrimaryImage((int)$it['product_id'], $it['product_name']);
                                                ?>
                                                    <tr>
                                                        <td style="width: 50px;">
                                                            <img src="<?= htmlspecialchars($itemImg) ?>" alt="<?= htmlspecialchars($it['product_name']) ?>" class="rounded" style="width: 45px; height: 45px; object-fit: cover;">
                                                        </td>
                                                        <td>
                                                            <div class="fw-bold text-dark"><?= htmlspecialchars($it['product_name']) ?></div>
                                                            <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($it['variant_info'] ?? 'Standard') ?> &bull; Qty: <?= $it['quantity'] ?></div>
                                                        </td>
                                                        <td class="text-end fw-bold">
                                                            <?= formatPrice($it['total_price']) ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center p-3 small">
                                    <div class="text-muted">
                                        Payment: <strong><?= htmlspecialchars($order['payment_method']) ?></strong> (<?= strtoupper($order['payment_status']) ?>)
                                    </div>
                                    <div>
                                        <a href="<?= BASE_URL ?>track-order.php?order=<?= urlencode($order['order_number']) ?>&contact=<?= urlencode($order['customer_phone']) ?>" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-geo-alt me-1"></i> Track Order
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
