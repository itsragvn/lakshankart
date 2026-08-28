<?php
/**
 * Admin Sidebar Navigation
 */

declare(strict_types=1);

$currentUri = $_SERVER['REQUEST_URI'] ?? '';

// Fetch pending counts
$pdo = getDBConnection();
$pendingOrdersCount = 0;
$lowStockCount = 0;
try {
    $pendingOrdersCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending', 'confirmed')")->fetchColumn();
    $lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= low_stock_threshold AND status = 1")->fetchColumn();
} catch (Exception $e) {}
?>

<aside class="admin-sidebar">
    <div class="sidebar-brand">
        <i class="bi bi-shield-lock-fill text-warning fs-4"></i>
        <div>
            <h4>LAKSHAN <span>KART</span></h4>
            <div class="small text-muted" style="font-size: 0.65rem;">CONTROL PANEL</div>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-heading">Core</li>
        <li>
            <a href="<?= ADMIN_URL ?>" class="sidebar-link <?= str_ends_with($currentUri, 'admin/') || str_ends_with($currentUri, 'admin/index.php') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="sidebar-heading">Catalog & Inventory</li>
        <li>
            <a href="<?= ADMIN_URL ?>products/" class="sidebar-link <?= str_contains($currentUri, 'products') ? 'active' : '' ?>">
                <i class="bi bi-box-seam"></i>
                <span>Products</span>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>categories/" class="sidebar-link <?= str_contains($currentUri, 'categories') ? 'active' : '' ?>">
                <i class="bi bi-tags"></i>
                <span>Categories</span>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>inventory/" class="sidebar-link <?= str_contains($currentUri, 'inventory') ? 'active' : '' ?>">
                <i class="bi bi-boxes"></i>
                <span>Inventory & Stock</span>
                <?php if ($lowStockCount > 0): ?>
                    <span class="sidebar-badge bg-danger"><?= $lowStockCount ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="sidebar-heading">Sales & Customers</li>
        <li>
            <a href="<?= ADMIN_URL ?>orders/" class="sidebar-link <?= str_contains($currentUri, 'orders') ? 'active' : '' ?>">
                <i class="bi bi-cart-check"></i>
                <span>Orders</span>
                <?php if ($pendingOrdersCount > 0): ?>
                    <span class="sidebar-badge bg-warning text-dark fw-bold"><?= $pendingOrdersCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>customers/" class="sidebar-link <?= str_contains($currentUri, 'customers') ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Customers</span>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>coupons/" class="sidebar-link <?= str_contains($currentUri, 'coupons') ? 'active' : '' ?>">
                <i class="bi bi-ticket-perforated"></i>
                <span>Coupons</span>
            </a>
        </li>

        <li class="sidebar-heading">Reports & Analytics</li>
        <li>
            <a href="<?= ADMIN_URL ?>reports/sales.php" class="sidebar-link <?= str_contains($currentUri, 'reports/sales') ? 'active' : '' ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Sales Report</span>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>reports/stock.php" class="sidebar-link <?= str_contains($currentUri, 'reports/stock') ? 'active' : '' ?>">
                <i class="bi bi-clipboard-data"></i>
                <span>Stock Report</span>
            </a>
        </li>

        <li class="sidebar-heading">Content & Appearance</li>
        <li>
            <a href="<?= ADMIN_URL ?>homepage/" class="sidebar-link <?= str_contains($currentUri, 'homepage') ? 'active' : '' ?>">
                <i class="bi bi-window-stack"></i>
                <span>Homepage CMS</span>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>banners/" class="sidebar-link <?= str_contains($currentUri, 'banners') ? 'active' : '' ?>">
                <i class="bi bi-image"></i>
                <span>Banners</span>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>reviews/" class="sidebar-link <?= str_contains($currentUri, 'reviews') ? 'active' : '' ?>">
                <i class="bi bi-star"></i>
                <span>Reviews</span>
            </a>
        </li>

        <li class="sidebar-heading">Configuration</li>
        <li>
            <a href="<?= ADMIN_URL ?>settings/" class="sidebar-link <?= str_contains($currentUri, 'settings') ? 'active' : '' ?>">
                <i class="bi bi-gear"></i>
                <span>Store Settings</span>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>profile.php" class="sidebar-link <?= str_contains($currentUri, 'profile') ? 'active' : '' ?>">
                <i class="bi bi-person-lock"></i>
                <span>Admin Profile</span>
            </a>
        </li>
        <li>
            <a href="<?= ADMIN_URL ?>logout.php" class="sidebar-link text-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</aside>
