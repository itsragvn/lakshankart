<?php
/**
 * Admin Banner Management - List
 */

declare(strict_types=1);

$adminTitle = "Banners";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Status Toggle
if (isset($_GET['toggle_status'])) {
    $bId = (int)$_GET['toggle_status'];
    $pdo->query("UPDATE banners SET status = 1 - status WHERE id = $bId");
    setFlash('info', 'Banner status updated.');
    header('Location: ' . ADMIN_URL . 'banners/');
    exit;
}

$banners = $pdo->query("SELECT * FROM banners ORDER BY banner_type ASC, display_order ASC, id DESC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Banner Management</h4>
        <p class="text-muted small mb-0">Control hero promotional carousel sliders and special promotional banner strips.</p>
    </div>
    <a href="<?= ADMIN_URL ?>banners/add.php" class="btn btn-lakshan-primary btn-sm px-3">
        <i class="bi bi-plus-circle me-1"></i> Add New Banner
    </a>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th style="width: 50px;">Order</th>
                    <th style="width: 100px;">Preview</th>
                    <th>Heading & Subtitle</th>
                    <th>Type</th>
                    <th>Button CTA</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($banners)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No banners found.</td></tr>
                <?php else: ?>
                    <?php foreach ($banners as $b): 
                        $bImg = !empty($b['desktop_image']) && file_exists(UPLOADS_PATH . '/banners/' . $b['desktop_image'])
                            ? UPLOADS_URL . 'banners/' . htmlspecialchars($b['desktop_image'])
                            : generatePlaceholderSvg($b['title'], 200, 100);
                    ?>
                        <tr>
                            <td class="fw-bold text-muted"><?= $b['display_order'] ?></td>
                            <td>
                                <img src="<?= $bImg ?>" alt="Banner" class="rounded border" style="width: 90px; height: 50px; object-fit: cover;">
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($b['title']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($b['subtitle'] ?? 'No subtitle') ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $b['banner_type'] === 'hero' ? 'bg-danger' : 'bg-warning text-dark' ?> text-uppercase small">
                                    <?= htmlspecialchars($b['banner_type']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="small fw-semibold"><?= htmlspecialchars($b['button_text'] ?? 'Shop Now') ?></span>
                                <div class="text-muted" style="font-size: 0.72rem;">&rarr; <code><?= htmlspecialchars($b['button_url'] ?? '') ?></code></div>
                            </td>
                            <td>
                                <a href="<?= ADMIN_URL ?>banners/?toggle_status=<?= $b['id'] ?>" class="badge text-decoration-none <?= $b['status'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                    <?= $b['status'] ? 'Active' : 'Inactive' ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= ADMIN_URL ?>banners/edit.php?id=<?= $b['id'] ?>" class="btn btn-outline-dark" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <a href="<?= ADMIN_URL ?>banners/delete.php?id=<?= $b['id'] ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Delete this banner?');"><i class="bi bi-trash"></i></a>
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
