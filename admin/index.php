<?php
/**
 * Lakshan Kart - Administrator Dashboard
 */

declare(strict_types=1);

$adminTitle = "Analytics Dashboard";
require_once __DIR__ . '/includes/admin_header.php';

$pdo = getDBConnection();

// KPI Calculations
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$weekStart = date('Y-m-d', strtotime('monday this week'));
$monthStart = date('Y-m-01');
$yearStart = date('Y-01-01');

// Sales
function getSalesSum(PDO $pdo, string $startDate, ?string $endDate = null): float {
    if ($endDate) {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(grand_total), 0) FROM orders WHERE DATE(created_at) >= ? AND DATE(created_at) <= ? AND order_status != 'cancelled'");
        $stmt->execute([$startDate, $endDate]);
    } else {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(grand_total), 0) FROM orders WHERE DATE(created_at) = ? AND order_status != 'cancelled'");
        $stmt->execute([$startDate]);
    }
    return (float)$stmt->fetchColumn();
}

$todaySales = getSalesSum($pdo, $today);
$yesterdaySales = getSalesSum($pdo, $yesterday);
$weekSales = getSalesSum($pdo, $weekStart, $today);
$monthSales = getSalesSum($pdo, $monthStart, $today);
$totalSales = (float)$pdo->query("SELECT COALESCE(SUM(grand_total), 0) FROM orders WHERE order_status != 'cancelled'")->fetchColumn();

// Order Counts
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending', 'confirmed')")->fetchColumn();
$processingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'processing'")->fetchColumn();
$shippedOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('shipped', 'out_for_delivery')")->fetchColumn();
$deliveredOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'delivered'")->fetchColumn();
$cancelledOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'cancelled'")->fetchColumn();

// Product & Inventory Counts
$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$activeProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status = 1")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= low_stock_threshold AND stock_quantity > 0 AND status = 1")->fetchColumn();
$outOfStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity = 0 AND status = 1")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Fetch Recent 7 Days Sales Trend for Chart.js
$salesLabels = [];
$salesData = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $salesLabels[] = date('d M', strtotime($d));
    $salesData[] = getSalesSum($pdo, $d);
}

// Fetch Recent Orders (Top 8)
$stmt = $pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT 8");
$recentOrders = $stmt->fetchAll();

// Fetch Low Stock Products
$stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.stock_quantity <= p.low_stock_threshold ORDER BY p.stock_quantity ASC LIMIT 5");
$lowStockProducts = $stmt->fetchAll();
?>

<!-- 1. KPI Cards Row (Sales Summary) -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon primary"><i class="bi bi-currency-rupee"></i></div>
            <div class="stat-details">
                <div class="stat-label">Today's Sales</div>
                <div class="stat-value fs-5"><?= formatPrice($todaySales) ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon info"><i class="bi bi-calendar-event"></i></div>
            <div class="stat-details">
                <div class="stat-label">Yesterday</div>
                <div class="stat-value fs-5"><?= formatPrice($yesterdaySales) ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon gold"><i class="bi bi-graph-up"></i></div>
            <div class="stat-details">
                <div class="stat-label">This Week</div>
                <div class="stat-value fs-5"><?= formatPrice($weekSales) ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon success"><i class="bi bi-wallet2"></i></div>
            <div class="stat-details">
                <div class="stat-label">This Month</div>
                <div class="stat-value fs-5"><?= formatPrice($monthSales) ?></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-8 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #851226 0%, #0d1b2a 100%); color: #fff;">
            <div class="stat-icon text-warning bg-black bg-opacity-25"><i class="bi bi-award-fill"></i></div>
            <div class="stat-details">
                <div class="stat-label text-white-50">Total Store Revenue</div>
                <div class="stat-value text-white fs-4"><?= formatPrice($totalSales) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- 2. Orders & Inventory Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon info"><i class="bi bi-bag-check-fill"></i></div>
            <div class="stat-details">
                <div class="stat-label">Total Orders</div>
                <div class="stat-value"><?= $totalOrders ?></div>
                <span class="small text-muted"><?= $pendingOrders ?> pending</span>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon gold"><i class="bi bi-boxes"></i></div>
            <div class="stat-details">
                <div class="stat-label">Catalog Products</div>
                <div class="stat-value"><?= $totalProducts ?></div>
                <span class="small text-success"><?= $activeProducts ?> active</span>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon danger"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="stat-details">
                <div class="stat-label">Stock Alerts</div>
                <div class="stat-value text-danger"><?= $lowStockCount + $outOfStockCount ?></div>
                <span class="small text-danger"><?= $outOfStockCount ?> out of stock</span>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon primary"><i class="bi bi-people-fill"></i></div>
            <div class="stat-details">
                <div class="stat-label">Registered Shoppers</div>
                <div class="stat-value"><?= $totalCustomers ?></div>
                <span class="small text-muted">Customer base</span>
            </div>
        </div>
    </div>
</div>

<!-- 3. Visual Charts Row (Chart.js) -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-graph-up me-2 text-danger"></i> 7-Day Revenue Trend (₹ INR)</h6>
                <a href="<?= ADMIN_URL ?>reports/sales.php" class="btn btn-sm btn-outline-secondary">Detailed Reports</a>
            </div>
            <div class="admin-card-body">
                <canvas id="salesTrendChart" style="max-height: 280px;"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-pie-chart me-2 text-danger"></i> Orders by Status</h6>
            </div>
            <div class="admin-card-body d-flex align-items-center justify-content-center">
                <canvas id="orderStatusChart" style="max-height: 250px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- 4. Tables Row (Recent Orders & Low Stock Highlights) -->
<div class="row g-4">
    <!-- Recent Orders -->
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-clock-history me-2 text-danger"></i> Recent Orders</h6>
                <a href="<?= ADMIN_URL ?>orders/" class="btn btn-sm btn-outline-danger">View All Orders</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No orders placed yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $ord): ?>
                                <tr>
                                    <td class="fw-bold text-danger">#<?= htmlspecialchars($ord['order_number']) ?></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($ord['customer_name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($ord['customer_phone']) ?></div>
                                    </td>
                                    <td class="fw-bold"><?= formatPrice($ord['grand_total']) ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border small"><?= htmlspecialchars($ord['payment_method']) ?> (<?= strtoupper($ord['payment_status']) ?>)</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-status badge-<?= htmlspecialchars($ord['order_status']) ?>"><?= htmlspecialchars($ord['order_status']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= ADMIN_URL ?>orders/view.php?id=<?= $ord['id'] ?>" class="btn btn-sm btn-outline-dark py-1 px-2" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock Alerts -->
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-exclamation-triangle text-danger me-2"></i> Low Stock Alerts</h6>
                <a href="<?= ADMIN_URL ?>inventory/" class="btn btn-sm btn-outline-danger">Inventory</a>
            </div>
            <div class="admin-card-body p-0">
                <ul class="list-group list-group-flush small">
                    <?php if (empty($lowStockProducts)): ?>
                        <li class="list-group-item text-center text-success py-4">
                            <i class="bi bi-check-circle fs-3 d-block mb-1"></i>
                            All products are well stocked!
                        </li>
                    <?php else: ?>
                        <?php foreach ($lowStockProducts as $lsp): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($lsp['name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($lsp['category_name']) ?> &bull; SKU: <?= htmlspecialchars($lsp['sku']) ?></div>
                                </div>
                                <span class="badge <?= (int)$lsp['stock_quantity'] === 0 ? 'bg-danger' : 'bg-warning text-dark' ?> rounded-pill px-2 py-1">
                                    <?= (int)$lsp['stock_quantity'] === 0 ? 'OUT OF STOCK' : $lsp['stock_quantity'] . ' left' ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Sales Trend Chart
    const ctxSales = document.getElementById('salesTrendChart');
    if (ctxSales) {
        new Chart(ctxSales, {
            type: 'line',
            data: {
                labels: <?= json_encode($salesLabels) ?>,
                datasets: [{
                    label: 'Daily Revenue (₹)',
                    data: <?= json_encode($salesData) ?>,
                    borderColor: '#851226',
                    backgroundColor: 'rgba(133, 18, 38, 0.08)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#851226',
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // 2. Orders Status Chart
    const ctxStatus = document.getElementById('orderStatusChart');
    if (ctxStatus) {
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'],
                datasets: [{
                    data: [<?= $pendingOrders ?>, <?= $processingOrders ?>, <?= $shippedOrders ?>, <?= $deliveredOrders ?>, <?= $cancelledOrders ?>],
                    backgroundColor: ['#f59e0b', '#3b82f6', '#8b5cf6', '#10b981', '#ef4444'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    }
                },
                cutout: '70%'
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
