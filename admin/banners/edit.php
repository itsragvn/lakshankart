<?php
/**
 * Admin - Edit Banner
 */

declare(strict_types=1);

$adminTitle = "Edit Banner";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$bId = (int)($_GET['id'] ?? 0);

if ($bId <= 0) {
    header('Location: ' . ADMIN_URL . 'banners/');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM banners WHERE id = ?");
$stmt->execute([$bId]);
$banner = $stmt->fetch();

if (!$banner) {
    setFlash('danger', 'Banner not found.');
    header('Location: ' . ADMIN_URL . 'banners/');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_banner'])) {
    $title = sanitize($_POST['title'] ?? '');
    $subtitle = sanitize($_POST['subtitle'] ?? '');
    $btnText = sanitize($_POST['button_text'] ?? 'Shop Now');
    $btnUrl = sanitize($_POST['button_url'] ?? 'shop.php');
    $bannerType = in_array($_POST['banner_type'] ?? '', ['hero', 'promotional', 'strip']) ? $_POST['banner_type'] : 'hero';
    $displayOrder = (int)($_POST['display_order'] ?? 0);
    $status = isset($_POST['status']) ? 1 : 0;

    if (empty($title)) $errors[] = 'Banner Title is required.';

    if (empty($errors)) {
        $desktopImg = $banner['desktop_image'];
        $mobileImg = $banner['mobile_image'];

        if (!empty($_FILES['desktop_image']['name'])) {
            $up1 = uploadImage($_FILES['desktop_image'], 'banners');
            if ($up1['success']) {
                $desktopImg = $up1['filename'];
            }
        }

        if (!empty($_FILES['mobile_image']['name'])) {
            $up2 = uploadImage($_FILES['mobile_image'], 'banners');
            if ($up2['success']) {
                $mobileImg = $up2['filename'];
            }
        }

        $stmt = $pdo->prepare("UPDATE banners SET title = ?, subtitle = ?, button_text = ?, button_url = ?, desktop_image = ?, mobile_image = ?, banner_type = ?, display_order = ?, status = ? WHERE id = ?");
        $stmt->execute([$title, $subtitle, $btnText, $btnUrl, $desktopImg, $mobileImg, $bannerType, $displayOrder, $status, $bId]);

        setFlash('success', "Banner '{$title}' updated successfully!");
        header('Location: ' . ADMIN_URL . 'banners/');
        exit;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Banner: <?= htmlspecialchars($banner['title']) ?></h4>
        <p class="text-muted small mb-0">Modify banner text, button link or replace images.</p>
    </div>
    <a href="<?= ADMIN_URL ?>banners/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Banners</a>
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
                <div class="admin-card-header"><h6 class="admin-card-title">Banner Information</h6></div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Banner Heading <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($banner['title']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Subtitle / Tagline</label>
                        <input type="text" name="subtitle" class="form-control" value="<?= htmlspecialchars($banner['subtitle'] ?? '') ?>">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Button CTA Label</label>
                            <input type="text" name="button_text" class="form-control" value="<?= htmlspecialchars($banner['button_text'] ?? 'Shop Now') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Button Destination URL</label>
                            <input type="text" name="button_url" class="form-control" value="<?= htmlspecialchars($banner['button_url'] ?? 'shop.php') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Banner Type</label>
                            <select name="banner_type" class="form-select">
                                <option value="hero" <?= $banner['banner_type'] === 'hero' ? 'selected' : '' ?>>Hero Top Carousel</option>
                                <option value="promotional" <?= $banner['banner_type'] === 'promotional' ? 'selected' : '' ?>>Promotional Deal Banner</option>
                                <option value="strip" <?= $banner['banner_type'] === 'strip' ? 'selected' : '' ?>>Small Strip Banner</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Display Order</label>
                            <input type="number" name="display_order" class="form-control" value="<?= $banner['display_order'] ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Replace Desktop Banner</label>
                            <input type="file" name="desktop_image" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Replace Mobile Banner</label>
                            <input type="file" name="mobile_image" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <?php if (!empty($banner['desktop_image'])): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Current Image Preview:</label>
                            <div>
                                <img src="<?= UPLOADS_URL . 'banners/' . htmlspecialchars($banner['desktop_image']) ?>" alt="Desktop Banner" class="rounded border" style="height: 120px; max-width: 100%; object-fit: cover;">
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="status" id="chkActive" <?= $banner['status'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="chkActive">Banner Active / Visible</label>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="update_banner" class="btn btn-lakshan-primary py-2 fw-bold">Save Changes</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
