<?php
/**
 * Admin Customer Reviews Moderation
 */

declare(strict_types=1);

$adminTitle = "Reviews Moderation";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Status Change Handler
if (isset($_GET['set_status']) && isset($_GET['id'])) {
    $rId = (int)$_GET['id'];
    $st = $_GET['set_status'] === 'approved' ? 'approved' : 'rejected';
    $pdo->prepare("UPDATE reviews SET status = ? WHERE id = ?")->execute([$st, $rId]);
    setFlash('info', "Review marked as {$st}.");
    header('Location: ' . ADMIN_URL . 'reviews/');
    exit;
}

// Delete Review
if (isset($_GET['delete_id'])) {
    $rId = (int)$_GET['delete_id'];
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$rId]);
    setFlash('danger', 'Review deleted.');
    header('Location: ' . ADMIN_URL . 'reviews/');
    exit;
}

$sql = "SELECT r.*, p.name as product_name, p.slug as product_slug 
        FROM reviews r 
        JOIN products p ON r.product_id = p.id 
        ORDER BY r.id DESC";
$reviews = $pdo->query($sql)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Customer Reviews</h4>
        <p class="text-muted small mb-0">Moderate user reviews, ratings, and verified purchaser badges.</p>
    </div>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Customer Name</th>
                    <th>Rating</th>
                    <th>Feedback Comment</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reviews)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No reviews submitted yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>product.php?slug=<?= urlencode($rev['product_slug']) ?>" target="_blank" class="fw-bold text-dark text-decoration-none">
                                    <?= htmlspecialchars($rev['product_name']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($rev['customer_name']) ?></div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;">Verified</span>
                            </td>
                            <td class="text-warning small text-nowrap">
                                <?php for ($i = 0; $i < (int)$rev['rating']; $i++): ?>
                                    <i class="bi bi-star-fill"></i>
                                <?php endfor; ?>
                            </td>
                            <td>
                                <div class="small text-secondary" style="max-width: 320px;"><?= nl2br(htmlspecialchars($rev['review_text'])) ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $rev['status'] === 'approved' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= ucfirst($rev['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <?php if ($rev['status'] !== 'approved'): ?>
                                        <a href="<?= ADMIN_URL ?>reviews/?id=<?= $rev['id'] ?>&set_status=approved" class="btn btn-outline-success" title="Approve"><i class="bi bi-check-lg"></i></a>
                                    <?php endif; ?>
                                    <?php if ($rev['status'] !== 'rejected'): ?>
                                        <a href="<?= ADMIN_URL ?>reviews/?id=<?= $rev['id'] ?>&set_status=rejected" class="btn btn-outline-warning" title="Reject"><i class="bi bi-slash-circle"></i></a>
                                    <?php endif; ?>
                                    <a href="<?= ADMIN_URL ?>reviews/?delete_id=<?= $rev['id'] ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Delete this review permanently?');"><i class="bi bi-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
