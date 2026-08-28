<?php
/**
 * Lakshan Kart - Policy & Informational Pages
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$type = $_GET['type'] ?? 'shipping';

$pages = [
    'shipping' => [
        'title' => 'Shipping & Delivery Policy',
        'content' => getSetting('shipping_policy', 'We deliver all over India with express couriers. Standard delivery time is 2-4 business days. Free shipping is applicable on orders above ₹999.')
    ],
    'return' => [
        'title' => 'Return & Exchange Policy',
        'content' => getSetting('return_policy', 'Enjoy a 7-day hassle-free exchange on clothing. Perishable items such as freshly baked cakes and opened oil bottles are non-refundable.')
    ],
    'privacy' => [
        'title' => 'Privacy Policy',
        'content' => getSetting('privacy_policy', 'Your privacy is paramount. We safeguard your contact and transaction data using modern industry-standard encryption.')
    ],
    'terms' => [
        'title' => 'Terms & Conditions',
        'content' => getSetting('terms_conditions', 'By using Lakshan Kart, you agree to our policies and fair usage standards.')
    ],
    'faq' => [
        'title' => 'Frequently Asked Questions (FAQ)',
        'content' => '<div class="accordion" id="faqAccordion">
            <div class="accordion-item mb-2 border rounded">
                <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#f1">How can I track my order?</button></h2>
                <div id="f1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion"><div class="accordion-body small text-muted">You can easily track your order on our <a href="track-order.php">Track Order</a> page using your Order ID and registered mobile number.</div></div>
            </div>
            <div class="accordion-item mb-2 border rounded">
                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f2">Is Cash on Delivery available?</button></h2>
                <div id="f2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion"><div class="accordion-body small text-muted">Yes, Cash on Delivery (COD) is available across almost all major pin codes in India.</div></div>
            </div>
            <div class="accordion-item mb-2 border rounded">
                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f3">Are your cold-pressed oils 100% pure?</button></h2>
                <div id="f3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion"><div class="accordion-body small text-muted">Yes! Our cold-pressed virgin coconut and sesame oils are extracted using traditional Marachekku wood presses without any artificial heat or chemicals.</div></div>
            </div>
        </div>'
    ]
];

$pageData = $pages[$type] ?? $pages['shipping'];
$pageTitle = $pageData['title'];
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page"><?= htmlspecialchars($pageData['title']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <h2 class="fw-bold text-dark mb-4 border-bottom pb-3"><?= htmlspecialchars($pageData['title']) ?></h2>
                <div class="content-body text-secondary lh-lg">
                    <?php if ($type === 'faq'): ?>
                        <?= $pageData['content'] ?>
                    <?php else: ?>
                        <?= nl2br(htmlspecialchars($pageData['content'])) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
