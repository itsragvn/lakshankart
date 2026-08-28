<?php
/**
 * Admin Sales Reports with Date Presets, Chart.js & CSV Export
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdminLogin();

$pdo = getDBConnection();

$range = $_GET['range'] ?? 'this_month';
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';

$today = date('Y-m-d');

switch ($range) {
    case 'today':
        $startDate = $today;
        $endDate = $today;
        $rangeLabel = "Today (" . date('d M Y') . ")";
        break;
    case 'yesterday':
        $y = date('Y-m-d', strtotime('-1 day'));
        $startDate = $y;
        $endDate = $y;
        $rangeLabel = "Yesterday (" . date('d M Y', strtotime($y)) . ")";
        break;
    case '7days':
        $startDate = date('Y-m-d', strtotime('-6 days'));
        $endDate = $today;
        $rangeLabel = "Last 7 Days";
        break;
    case 'this_month':
        $startDate = date('Y-m-01');
        $endDate = $today;
        $rangeLabel = "This Month (" . date('F Y') . ")";
        break;
    case 'last_month':
        $startDate = date('Y-m-01', strtotime('first day of last month'));
        $endDate = date('Y-m-t', strtotime('last day of last month'));
        $rangeLabel = "Last Month (" . date('F Y', strtotime('first day of last month')) . ")";
        break;
    case 'this_year':
        $startDate = date('Y-01-01');
        $endDate = $today;
        $rangeLabel = "This Year (" . date('Y') . ")";
        break;
    case 'custom':
        $startDate = !empty($dateFrom) ? $dateFrom : date('Y-m-01');
        $endDate = !empty($dateTo) ? $dateTo : $today;
        $rangeLabel = "Custom Range (" . date('d M Y', strtotime($startDate)) . " to " . date('d M Y', strtotime($endDate)) . ")";
        break;
    default:
        $startDate = date('Y-m-01');
        $endDate = $today;
        $rangeLabel = "This Month";
}

// Check CSV Export Request
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Lakshan_Kart_Sales_Report_' . $startDate . '_to_' . $endDate . '.csv');
    
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order Number', 'Date', 'Customer Name', 'Email', 'Phone', 'Payment Method', 'Payment Status', 'Order Status', 'Subtotal', 'Discount', 'Shipping', 'Tax', 'Grand Total']);
    
    $stmt = $pdo->prepare("SELECT order_number, created_at, customer_name, customer_email, customer_phone, payment_method, payment_status, order_status, subtotal, discount_amount, shipping_fee, tax_amount, grand_total 
                           FROM orders 
                           WHERE DATE(created_at) >= ? AND DATE(created_at) <= ? 
                           ORDER BY id DESC");
    $stmt->execute([$startDate, $endDate]);
    
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// Aggregate Financial Metrics
$stmt = $pdo->prepare("SELECT 
                        COUNT(id) as total_orders,
                        COALESCE(SUM(grand_total), 0) as total_revenue,
                        COALESCE(SUM(subtotal), 0) as product_sales,
                        COALESCE(SUM(discount_amount), 0) as total_discount,
                        COALESCE(SUM(shipping_fee), 0) as total_shipping,
                        COALESCE(SUM(tax_amount), 0) as total_tax
                      FROM orders 
                      WHERE DATE(created_at) >= ? AND DATE(created_at) <= ? AND order_status != 'cancelled'");
$stmt->execute([$startDate, $endDate]);
$metrics = $stmt->fetch();

$totalOrders = (int)$metrics['total_orders'];
$totalRevenue = (float)$metrics['total_revenue'];
$productSales = (float)$metrics['product_sales'];
$totalDiscount = (float)$metrics['total_discount'];
$totalShipping = (float)$metrics['total_shipping'];
$totalTax = (float)$metrics['total_tax'];
$aov = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0.00;

// Fetch Chart Daily Data
$stmt = $pdo->prepare("SELECT DATE(created_at) as order_date, 
                              COUNT(id) as order_count, 
                              COALESCE(SUM(grand_total), 0) as daily_revenue 
                       FROM orders 
                       WHERE DATE(created_at) >= ? AND DATE(created_at) <= ? AND order_status != 'cancelled' 
                       GROUP BY DATE(created_at) 
                       ORDER BY order_date ASC");
$stmt->execute([$startDate, $endDate]);
$dailyRecords = $stmt->fetchAll();

$chartLabels = [];
$chartRevenues = [];
$chartOrderCounts = [];

foreach ($dailyRecords as $dr) {
    $chartLabels[] = date('d M', strtotime($dr['order_date']));
    $chartRevenues[] = (float)$dr['daily_revenue'];
    $chartOrderCounts[] = (int)$dr['order_count'];
}

// Fetch Top Selling Products in Period
$stmt = $pdo->prepare("SELECT oi.product_name, oi.sku, 
                              SUM(oi.quantity) as units_sold, 
                              SUM(oi.total_price) as revenue_generated 
                       FROM order_items oi 
                       JOIN orders o ON oi.order_id = o.id 
                       WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ? AND o.order_status != 'cancelled' 
                       GROUP BY oi.product_id, oi.product_name, oi.sku 
                       ORDER BY units_sold DESC 
                       LIMIT 8");
$stmt->execute([$startDate, $endDate]);
$topProducts = $stmt->fetchAll();

// Fetch Orders for Table
$stmt = $pdo->prepare("SELECT * FROM orders WHERE DATE(created_at) >= ? AND DATE(created_at) <= ? ORDER BY id DESC");
$stmt->execute([$startDate, $endDate]);
$ordersInPeriod = $stmt->fetchAll();

$adminTitle = "Sales Reports";
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Sales & Revenue Analytics</h4>
        <p class="text-muted small mb-0">Period: <strong class="text-danger"><?= htmlspecialchars($rangeLabel) ?></strong></p>
    </div>
    <div class="d-flex gap-2">
        <a href="?range=<?= urlencode($range) ?>&from=<?= urlencode($startDate) ?>&to=<?= urlencode($endDate) ?>&export=csv" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export to CSV / Excel
        </a>
    </div>
</div>

<!-- Date Preset Selector -->
<div class="admin-card mb-4">
    <div class="admin-card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <select name="range" class="form-select form-select-sm" onchange="if(this.value!=='custom') this.form.submit(); else document.getElementById('customDatesWrap').style.display='flex';">
                    <option value="today" <?= $range === 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="yesterday" <?= $range === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                    <option value="7days" <?= $range === '7days' ? 'selected' : '' ?>>Last 7 Days</option>
                    <option value="this_month" <?= $range === 'this_month' ? 'selected' : '' ?>>This Month</option>
                    <option value="last_month" <?= $range === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                    <option value="this_year" <?= $range === 'this_year' ? 'selected' : '' ?>>This Year</option>
                    <option value="custom" <?= $range === 'custom' ? 'selected' : '' ?>>Custom Range...</option>
                </select>
            </div>
            
            <div class="col-md-6" id="customDatesWrap" style="<?= $range === 'custom' ? '' : 'display:none;' ?>">
                <div class="input-group input-group-sm">
                    <span class="input-group-text">From</span>
                    <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($startDate) ?>">
                    <span class="input-group-text">To</span>
                    <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($endDate) ?>">
                    <button type="submit" class="btn btn-dark">Apply</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Financial Summary KPI Grid -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon primary"><i class="bi bi-cart-check-fill"></i></div>
            <div class="stat-details">
                <div class="stat-label">Total Orders</div>
                <div class="stat-value"><?= $totalOrders ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon success"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-details">
                <div class="stat-label">Gross Revenue</div>
                <div class="stat-value text-success fs-5"><?= formatPrice($totalRevenue) ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon gold"><i class="bi bi-bag"></i></div>
            <div class="stat-details">
                <div class="stat-label">Product Sales</div>
                <div class="stat-value fs-6"><?= formatPrice($productSales) ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon danger"><i class="bi bi-tag-fill"></i></div>
            <div class="stat-details">
                <div class="stat-label">Discounts Given</div>
                <div class="stat-value text-danger fs-6">- <?= formatPrice($totalDiscount) ?></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-8 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon info"><i class="bi bi-calculator-fill"></i></div>
            <div class="stat-details">
                <div class="stat-label">Average Order Value (AOV)</div>
                <div class="stat-value text-primary fs-5"><?= formatPrice($aov) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Chart & Top Products Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-graph-up me-2 text-danger"></i> Revenue & Order Trend in Period</h6>
            </div>
            <div class="admin-card-body">
                <canvas id="periodRevenueChart" style="max-height: 280px;"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-trophy me-2 text-warning"></i> Top Selling Items</h6>
            </div>
            <div class="admin-card-body p-0">
                <ul class="list-group list-group-flush small">
                    <?php if (empty($topProducts)): ?>
                        <li class="list-group-item text-muted py-4 text-center">No products sold in this period.</li>
                    <?php else: ?>
                        <?php foreach ($topProducts as $tp): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($tp['product_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;">SKU: <?= htmlspecialchars($tp['sku'] ?? 'N/A') ?></div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-danger rounded-pill"><?= $tp['units_sold'] ?> sold</span>
                                    <div class="fw-bold text-dark mt-1"><?= formatPrice($tp['revenue_generated']) ?></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Period Orders Breakdown -->
<div class="admin-card">
    <div class="admin-card-header">
        <h6 class="admin-card-title"><i class="bi bi-list-check me-2"></i> Orders in Period (<?= count($ordersInPeriod) ?>)</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Payment</th>
                    <th>Subtotal</th>
                    <th>Discount</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ordersInPeriod)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">No orders recorded in this date range.</td></tr>
                <?php else: ?>
                    <?php foreach ($ordersInPeriod as $o): ?>
                        <tr>
                            <td class="fw-bold text-danger">#<?= htmlspecialchars($o['order_number']) ?></td>
                            <td><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($o['customer_name']) ?></div>
                                <div class="text-muted small"><?= htmlspecialchars($o['customer_phone']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border small"><?= htmlspecialchars($o['payment_method']) ?></span></td>
                            <td><?= formatPrice($o['subtotal']) ?></td>
                            <td class="text-success"><?= (float)$o['discount_amount'] > 0 ? '-' . formatPrice($o['discount_amount']) : '-' ?></td>
                            <td class="fw-bold text-dark"><?= formatPrice($o['grand_total']) ?></td>
                            <td>
                                <span class="badge badge-status badge-<?= htmlspecialchars($o['order_status']) ?>"><?= htmlspecialchars($o['order_status']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('periodRevenueChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [{
                    label: 'Revenue (₹)',
                    data: <?= json_encode($chartRevenues) ?>,
                    backgroundColor: '#851226',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
