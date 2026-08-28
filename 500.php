<?php
/**
 * 500 Server Error Page
 */

declare(strict_types=1);

http_response_code(500);
$pageTitle = "Internal Server Error";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5 text-center my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h1 class="display-1 fw-bold text-danger">500</h1>
            <h3 class="fw-bold text-dark mb-3">Internal Server Error</h3>
            <p class="text-secondary mb-4">We are currently experiencing a technical difficulty. Our engineering team has been notified and is looking into the issue.</p>
            <a href="<?= BASE_URL ?>" class="btn btn-lakshan-primary px-4"><i class="bi bi-house me-1"></i> Back to Homepage</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
