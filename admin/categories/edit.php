<?php
/**
 * Admin - Edit Category
 */

declare(strict_types=1);

$adminTitle = "Edit Category";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$catId = (int)($_GET['id'] ?? 0);

if ($catId <= 0) {
    header('Location: ' . ADMIN_URL . 'categories/');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$catId]);
$category = $stmt->fetch();

if (!$category) {
    setFlash('danger', 'Category not found.');
    header('Location: ' . ADMIN_URL . 'categories/');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $displayOrder = (int)($_POST['display_order'] ?? 0);
    $status = isset($_POST['status']) ? 1 : 0;
    $metaTitle = sanitize($_POST['meta_title'] ?? '');
    $metaDesc = sanitize($_POST['meta_desc'] ?? '');

    if (empty($name)) {
        $errors[] = 'Category Name is required.';
    } else {
        $imageFilename = $category['image'];
        if (!empty($_FILES['image']['name'])) {
            $up = uploadImage($_FILES['image'], 'categories');
            if ($up['success']) {
                $imageFilename = $up['filename'];
            }
        }

        $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ?, image = ?, display_order = ?, status = ?, meta_title = ?, meta_desc = ? WHERE id = ?");
        $stmt->execute([$name, $description, $imageFilename, $displayOrder, $status, $metaTitle, $metaDesc, $catId]);

        setFlash('success', "Category '{$name}' updated successfully!");
        header('Location: ' . ADMIN_URL . 'categories/');
        exit;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Category: <?= htmlspecialchars($category['name']) ?></h4>
        <p class="text-muted small mb-0">Modify category details, image, or SEO preferences.</p>
    </div>
    <a href="<?= ADMIN_URL ?>categories/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Categories</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger shadow-sm small">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Category Details</h6></div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($category['name']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Description / Subtitle</label>
                        <textarea name="description" rows="3" class="form-control"><?= htmlspecialchars($category['description'] ?? '') ?></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Display Order</label>
                            <input type="number" name="display_order" class="form-control" value="<?= $category['display_order'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Replace Banner Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <?php if (!empty($category['image'])): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Current Image Preview:</label>
                            <div>
                                <img src="<?= getCategoryImage($category['image'], $category['name']) ?>" alt="Cat" class="rounded border" style="height: 100px; object-fit: cover;">
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="status" id="chkActive" <?= $category['status'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="chkActive">Category Active / Visible on Store</label>
                    </div>

                    <hr>
                    <h6 class="fw-bold mb-3 small text-uppercase text-secondary">SEO Search Engine Settings</h6>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">SEO Title Tag</label>
                        <input type="text" name="meta_title" class="form-control form-control-sm" value="<?= htmlspecialchars($category['meta_title'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">SEO Meta Description</label>
                        <textarea name="meta_desc" rows="2" class="form-control form-control-sm"><?= htmlspecialchars($category['meta_desc'] ?? '') ?></textarea>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="update_category" class="btn btn-lakshan-primary py-2 fw-bold">Save Changes</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
