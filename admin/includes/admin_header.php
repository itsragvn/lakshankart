<?php
/**
 * Admin Top Header & Meta
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdminLogin();

$admin = getCurrentAdmin();
$siteName = getSetting('site_name', APP_NAME);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($adminTitle) ? htmlspecialchars($adminTitle) . ' | ' : '' ?>Admin - <?= htmlspecialchars($siteName) ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
    
    <!-- Admin Stylesheet -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>css/admin.css?v=<?= time() ?>">
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <?php require_once __DIR__ . '/admin_sidebar.php'; ?>
        
        <div class="admin-main">
            <!-- Admin Topbar -->
            <header class="admin-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggleBtn" type="button" aria-label="Toggle Sidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <h5 class="fw-bold m-0 text-dark d-none d-sm-block"><?= $adminTitle ?? 'Dashboard' ?></h5>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <a href="<?= BASE_URL ?>" target="_blank" class="btn btn-outline-danger btn-sm rounded-pill px-3" title="View Customer Storefront">
                        <i class="bi bi-box-arrow-up-right me-1"></i> View Live Store
                    </a>

                    <!-- Admin Profile Dropdown -->
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center fw-bold me-2" style="width: 34px; height: 34px;">
                                <?= strtoupper(substr($admin['name'] ?? 'A', 0, 1)) ?>
                            </div>
                            <span class="small fw-bold d-none d-md-inline"><?= htmlspecialchars($admin['name'] ?? 'Administrator') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2 mt-2">
                            <li class="px-3 py-1">
                                <div class="fw-bold small"><?= htmlspecialchars($admin['name'] ?? 'Admin') ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($admin['email'] ?? '') ?></div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item small" href="<?= ADMIN_URL ?>profile.php"><i class="bi bi-person-gear me-2"></i>Admin Profile</a></li>
                            <li><a class="dropdown-item small" href="<?= ADMIN_URL ?>settings/"><i class="bi bi-gear me-2"></i>Store Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item small text-danger" href="<?= ADMIN_URL ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- Admin Content Container -->
            <main class="admin-content">
                <?= displayFlash() ?>
