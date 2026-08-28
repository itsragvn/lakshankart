<?php
/**
 * Admin Category Management - List
 */

declare(strict_types=1);

$adminTitle = "Category Management";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Status Toggle
if (isset($_GET['toggle_status'])) {
    $catId = (int)$_GET['toggle_status'];
    $pdo->query("UPDATE categories SET status = 1 - status WHERE id = $catId");
    setFlash('info', 'Category status changed.');
    header('Location: ' . ADMIN_URL . 'categories/');
    exit;
}

$stmt = $pdo->query("SELECT c.*, COUNT(p.id) as product_count 
                     FROM categories c 
                     LEFT JOIN products p ON c.id = p.category_id 
                     GROUP BY c.id 
                     ORDER BY c.display_order ASC, c.id ASC");
$categories = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Product Categories</h4>
        <p class="text-muted small mb-0">Organize store hierarchy (Men's Polo, Kids Wear, Pure Oils, Fresh Cakes, etc.)</p>
    </div>
    <a href="<?= ADMIN_URL ?>categories/add.php" class="btn btn-lakshan-primary btn-sm px-3">
        <i class="bi bi-plus-circle me-1"></i> Add Category
    </a>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th style="width: 50px;">Order</th>
                    <th style="width: 60px;">Image</th>
                    <th>Category Name & Slug</th>
                    <th>Description</th>
                    <th>Products</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No categories created yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): 
                        $catImg = getCategoryImage($cat['image'], $cat['name']);
                    ?>
                        <tr>
                            <td class="fw-bold text-muted"><?= $cat['display_order'] ?></td>
                            <td>
                                <img src="<?= htmlspecialchars($catImg) ?>" alt="Category" class="rounded" style="width: 44px; height: 44px; object-fit: cover;">
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($cat['name']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;">Slug: <code><?= htmlspecialchars($cat['slug']) ?></code></div>
                            </td>
                            <td>
                                <div class="small text-secondary text-truncate" style="max-width: 250px;"><?= htmlspecialchars($cat['description'] ?? 'No description') ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= $cat['product_count'] ?> items</span>
                            </td>
                            <td>
                                <a href="<?= ADMIN_URL ?>categories/?toggle_status=<?= $cat['id'] ?>" class="badge text-decoration-none <?= $cat['status'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                    <?= $cat['status'] ? 'Active' : 'Inactive' ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>shop.php?category=<?= htmlspecialchars($cat['slug']) ?>" target="_blank" class="btn btn-outline-secondary" title="View Store Category"><i class="bi bi-box-arrow-up-right"></i></a>
                                    <a href="<?= ADMIN_URL ?>categories/edit.php?id=<?= $cat['id'] ?>" class="btn btn-outline-dark" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <a href="<?= ADMIN_URL ?>categories/delete.php?id=<?= $cat['id'] ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Delete this category? Associated products may be affected.');"><i class="bi bi-trash"></i></a>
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
