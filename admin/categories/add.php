<?php
/**
 * Admin - Add New Category
 */

declare(strict_types=1);

$adminTitle = "Add Category";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $displayOrder = (int)($_POST['display_order'] ?? 0);
    $status = isset($_POST['status']) ? 1 : 0;
    $metaTitle = sanitize($_POST['meta_title'] ?? '');
    $metaDesc = sanitize($_POST['meta_desc'] ?? '');

    if (empty($name)) {
        $errors[] = 'Category Name is required.';
    } else {
        $slug = generateSlug($name);
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $slug .= '-' . time();
        }

        $imageFilename = null;
        if (!empty($_FILES['image']['name'])) {
            $up = uploadImage($_FILES['image'], 'categories');
            if ($up['success']) {
                $imageFilename = $up['filename'];
            }
        }

        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, image, display_order, status, meta_title, meta_desc) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $slug, $description, $imageFilename, $displayOrder, $status, $metaTitle, $metaDesc]);

        setFlash('success', "Category '{$name}' created successfully!");
        header('Location: ' . ADMIN_URL . 'categories/');
        exit;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Add Product Category</h4>
        <p class="text-muted small mb-0">Create new shopping category with custom banner and SEO metadata.</p>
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
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Plain Men's Polo T-Shirts" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Description / Subtitle</label>
                        <textarea name="description" rows="3" class="form-control" placeholder="Brief summary of category highlights..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Display Order</label>
                            <input type="number" name="display_order" class="form-control" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Upload Category Banner Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="status" id="chkActive" checked>
                        <label class="form-check-label fw-bold" for="chkActive">Category Active / Visible on Store</label>
                    </div>

                    <hr>
                    <h6 class="fw-bold mb-3 small text-uppercase text-secondary">SEO Search Engine Settings</h6>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">SEO Title Tag</label>
                        <input type="text" name="meta_title" class="form-control form-control-sm" placeholder="e.g. Buy Pure Polo T-Shirts Online | Lakshan Kart">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">SEO Meta Description</label>
                        <textarea name="meta_desc" rows="2" class="form-control form-control-sm" placeholder="Meta description for search engine listings..."></textarea>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="save_category" class="btn btn-lakshan-primary py-2 fw-bold">Save Category</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
