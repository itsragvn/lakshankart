<?php
/**
 * Lakshan Kart - Live Order Tracking Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
$orderNumber = trim($_GET['order'] ?? $_POST['order_number'] ?? '');
$contact = trim($_GET['contact'] ?? $_POST['contact'] ?? '');
$order = null;
$error = null;

if (!empty($orderNumber) && !empty($contact)) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? AND (customer_phone = ? OR customer_email = ?) LIMIT 1");
    $stmt->execute([$orderNumber, $contact, $contact]);
    $order = $stmt->fetch();

    if (!$order) {
        $error = "No matching order found for #{$orderNumber} with the provided contact information. Please verify and try again.";
    }
}

$pageTitle = "Track Your Order";
require_once __DIR__ . '/includes/header.php';

$steps = [
    'confirmed' => ['label' => 'Order Placed', 'icon' => 'bi-bag-check'],
    'processing' => ['label' => 'Processing', 'icon' => 'bi-gear'],
    'packed' => ['label' => 'Packed', 'icon' => 'bi-box-seam'],
    'shipped' => ['label' => 'Shipped', 'icon' => 'bi-truck'],
    'out_for_delivery' => ['label' => 'Out for Delivery', 'icon' => 'bi-bicycle'],
    'delivered' => ['label' => 'Delivered', 'icon' => 'bi-house-check']
];

$statusOrder = ['pending' => 1, 'confirmed' => 1, 'processing' => 2, 'packed' => 3, 'shipped' => 4, 'out_for_delivery' => 5, 'delivered' => 6, 'cancelled' => -1, 'returned' => -2];
$currentStepIdx = $order ? ($statusOrder[$order['order_status']] ?? 1) : 0;
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page">Track Order</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white mb-4">
                <div class="text-center mb-4">
                    <i class="bi bi-geo-alt text-danger display-4"></i>
                    <h2 class="fw-bold text-dark mt-2">Track Your Order Status</h2>
                    <p class="text-muted small">Enter your Lakshan Kart Order ID and your registered Mobile or Email address.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger shadow-sm small">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= BASE_URL ?>track-order.php">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Order Number <span class="text-danger">*</span></label>
                            <input type="text" name="order_number" class="form-control" placeholder="e.g. LK202608280001" required value="<?= htmlspecialchars($orderNumber) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Mobile Number or Email <span class="text-danger">*</span></label>
                            <input type="text" name="contact" class="form-control" placeholder="10-digit mobile or email" required value="<?= htmlspecialchars($contact) ?>">
                        </div>
                        <div class="col-12 text-center mt-3">
                            <button type="submit" class="btn btn-lakshan-primary px-5 py-2 fw-bold">
                                <i class="bi bi-search me-1"></i> Track Order
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Order Result Timeline Card -->
            <?php if ($order): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4">
                        <div>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 mb-1">Order #<?= htmlspecialchars($order['order_number']) ?></span>
                            <div class="text-muted small">Placed on: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-dark fs-5"><?= formatPrice($order['grand_total']) ?></div>
                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($order['payment_method']) ?> &bull; <?= strtoupper($order['payment_status']) ?></span>
                        </div>
                    </div>

                    <?php if ($order['order_status'] === 'cancelled'): ?>
                        <div class="alert alert-danger d-flex align-items-center">
                            <i class="bi bi-x-circle-fill fs-3 me-3"></i>
                            <div>
                                <h6 class="fw-bold mb-0">This Order Has Been Cancelled</h6>
                                <p class="small mb-0">For cancellation queries or refunds, please reach out to customer care via WhatsApp or Phone.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Visual Timeline -->
                        <div class="order-timeline">
                            <?php 
                            $stepCount = 1;
                            foreach ($steps as $stKey => $stData): 
                                $isCompleted = $stepCount < $currentStepIdx;
                                $isActive = $stepCount === $currentStepIdx;
                            ?>
                                <div class="timeline-step <?= $isCompleted ? 'completed' : ($isActive ? 'active' : '') ?>">
                                    <div class="timeline-icon"><i class="bi <?= $stData['icon'] ?>"></i></div>
                                    <div class="timeline-label"><?= $stData['label'] ?></div>
                                </div>
                            <?php 
                                $stepCount++;
                            endforeach; 
                            ?>
                        </div>
                    <?php endif; ?>

                    <!-- Courier Tracking Info -->
                    <?php if (!empty($order['tracking_number'])): ?>
                        <div class="p-3 bg-light rounded-3 border mt-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted small">Courier Partner:</span>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($order['delivery_partner'] ?? 'Express Logistics') ?></div>
                                </div>
                                <div class="text-end">
                                    <span class="text-muted small">AWB Tracking No:</span>
                                    <div class="fw-bold text-danger"><?= htmlspecialchars($order['tracking_number']) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="text-center mt-4">
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', getSetting('whatsapp', '919876543210')) ?>?text=<?= urlencode("Hello, I need help with my Order #" . $order['order_number']) ?>" target="_blank" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-whatsapp me-1"></i> Need Help with this Order?
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
