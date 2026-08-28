<?php
/**
 * Lakshan Kart - Contact Us Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $msg = sanitize($_POST['message'] ?? '');

    if (!empty($name) && !empty($email) && !empty($msg)) {
        setFlash('success', 'Thank you for reaching out to Lakshan Kart! Our customer experience team will respond to you within 24 hours.');
        $sent = true;
    }
}

$pageTitle = "Contact Us";
require_once __DIR__ . '/includes/header.php';

$phone = getSetting('phone', '+91 98765 43210');
$whatsapp = getSetting('whatsapp', '919876543210');
$email = getSetting('email', 'support@lakshankart.com');
$address = getSetting('address', 'No. 128, Anna Salai, Chennai, Tamil Nadu 600002');
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page">Contact Us</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4 py-md-5">
    <div class="row g-4 g-lg-5">
        <!-- Contact Information -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white h-100">
                <span class="text-uppercase text-danger fw-bold small letter-spacing-1 mb-2">Get in Touch</span>
                <h2 class="fw-bold text-dark mb-4">We'd Love to Hear From You</h2>
                <p class="text-secondary small mb-4">Whether you have questions regarding bulk orders, polo sizing, cake delivery slots, or tracking your parcel, our dedicated team is here to assist.</p>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div class="d-flex gap-3">
                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-geo-alt fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold small text-dark">Our Headquarters</div>
                            <div class="text-muted small"><?= htmlspecialchars($address) ?></div>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-telephone fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold small text-dark">Phone & Support</div>
                            <div class="text-muted small"><?= htmlspecialchars($phone) ?> (Mon-Sat, 9:30 AM - 8:30 PM)</div>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-whatsapp fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold small text-dark">WhatsApp Instant Chat</div>
                            <div class="text-muted small">+<?= htmlspecialchars($whatsapp) ?></div>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-envelope fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold small text-dark">Email Inquiries</div>
                            <div class="text-muted small"><?= htmlspecialchars($email) ?></div>
                        </div>
                    </div>
                </div>

                <div class="mt-auto">
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $whatsapp) ?>?text=<?= urlencode('Hello Lakshan Kart support!') ?>" target="_blank" class="btn btn-success w-100 py-2 fw-bold d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-whatsapp"></i> Chat with Us on WhatsApp
                    </a>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <h4 class="fw-bold text-dark mb-4">Send Us a Direct Message</h4>

                <form method="POST">
                    <?= getCsrfInput() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Your Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="Full Name" value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required placeholder="name@example.com" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Mobile Phone (Optional)</label>
                            <input type="tel" name="phone" class="form-control" placeholder="10-digit mobile" value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Subject <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control" required placeholder="Order inquiry, Bulk inquiry, Feedback...">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Message Details <span class="text-danger">*</span></label>
                            <textarea name="message" rows="5" class="form-control" required placeholder="How can our customer support team assist you today?"></textarea>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" name="send_message" class="btn btn-lakshan-primary px-5 py-2 fw-bold">
                                <i class="bi bi-send me-1"></i> Send Message
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
