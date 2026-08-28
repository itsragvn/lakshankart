<?php
/**
 * Lakshan Kart - Customer Wishlist Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
$userId = $_SESSION['user_id'] ?? null;
$sessionId = $_SESSION['cart_session_id'] ?? '';

// Delete wishlist item
if (isset($_GET['remove'])) {
    $delId = (int)$_GET['remove'];
    if ($userId) {
        $pdo->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?")->execute([$delId, $userId]);
    } else {
        $pdo->prepare("DELETE FROM wishlist WHERE id = ? AND session_id = ?")->execute([$delId, $sessionId]);
    }
    setFlash('info', 'Item removed from your wishlist.');
    header('Location: ' . BASE_URL . 'wishlist.php');
    exit;
}

// Fetch Wishlist Items
if ($userId) {
    $sql = "SELECT w.id as wishlist_id, p.*, c.name as category_name, c.slug as category_slug 
            FROM wishlist w 
            JOIN products p ON w.product_id = p.id 
            JOIN categories c ON p.category_id = c.id 
            WHERE w.user_id = ? 
            ORDER BY w.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
} else {
    $sql = "SELECT w.id as wishlist_id, p.*, c.name as category_name, c.slug as category_slug 
            FROM wishlist w 
            JOIN products p ON w.product_id = p.id 
            JOIN categories c ON p.category_id = c.id 
            WHERE w.session_id = ? AND w.user_id IS NULL 
            ORDER BY w.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$sessionId]);
}

$wishlistItems = $stmt->fetchAll();

$pageTitle = "My Wishlist";
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="bg-light py-3 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active text-danger" aria-current="page">My Wishlist</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4 py-md-5">
    <h1 class="h3 fw-bold text-dark mb-4"><i class="bi bi-heart me-2 text-danger"></i> My Saved Items (<?= count($wishlistItems) ?>)</h1>

    <?php if (empty($wishlistItems)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white my-3">
            <i class="bi bi-heartbreak text-muted display-2"></i>
            <h4 class="fw-bold mt-3">Your wishlist is currently empty</h4>
            <p class="text-muted small">Save items you love by tapping the heart icon on any product.</p>
            <div class="mt-2">
                <a href="<?= BASE_URL ?>shop.php" class="btn btn-lakshan-primary px-4">Explore Products &rarr;</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3 g-md-4">
            <?php foreach ($wishlistItems as $prod): ?>
                <?php renderProductCard($prod, 'col-6 col-md-4 col-lg-3 mb-4'); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
