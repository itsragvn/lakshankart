<?php
/**
 * 404 Error Page
 */

declare(strict_types=1);

http_response_code(404);
$pageTitle = "Page Not Found";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5 text-center my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h1 class="display-1 fw-bold text-danger">404</h1>
            <h3 class="fw-bold text-dark mb-3">Oops! Page Not Found</h3>
            <p class="text-secondary mb-4">The page or product you are looking for might have been removed, had its name changed, or is temporarily unavailable.</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="<?= BASE_URL ?>" class="btn btn-lakshan-primary px-4"><i class="bi bi-house me-1"></i> Back to Homepage</a>
                <a href="<?= BASE_URL ?>shop.php" class="btn btn-outline-dark px-4"><i class="bi bi-grid me-1"></i> Browse Products</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
