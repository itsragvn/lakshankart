<?php
/**
 * Admin Homepage CMS Editor
 */

declare(strict_types=1);

$adminTitle = "Homepage CMS";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Handle CMS Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_homepage_cms'])) {
    // 1. Update Announcements
    $announcementsRaw = trim($_POST['announcements'] ?? '');
    if (!empty($announcementsRaw)) {
        $lines = array_filter(array_map('trim', explode("\n", $announcementsRaw)));
        $json = json_encode(array_values($lines));
        $pdo->prepare("UPDATE homepage_sections SET content_json = ? WHERE section_key = 'announcement_bar'")->execute([$json]);
    }

    // 2. Update Feature Strip (5 items)
    $featTitles = $_POST['feat_title'] ?? [];
    $featDescs = $_POST['feat_desc'] ?? [];
    $featIcons = $_POST['feat_icon'] ?? [];
    $featuresArr = [];
    for ($i = 0; $i < count($featTitles); $i++) {
        if (!empty($featTitles[$i])) {
            $featuresArr[] = [
                'icon' => $featIcons[$i] ?? 'bi-truck',
                'title' => $featTitles[$i],
                'desc' => $featDescs[$i] ?? ''
            ];
        }
    }
    if (!empty($featuresArr)) {
        $pdo->prepare("UPDATE homepage_sections SET content_json = ? WHERE section_key = 'feature_strip'")->execute([json_encode($featuresArr)]);
    }

    // 3. Update Section Statuses & Titles
    $sectionIds = $_POST['section_id'] ?? [];
    $sectionTitles = $_POST['section_title'] ?? [];
    $sectionSubtitles = $_POST['section_subtitle'] ?? [];
    $sectionOrders = $_POST['section_order'] ?? [];
    $sectionActives = $_POST['section_active'] ?? [];

    for ($k = 0; $k < count($sectionIds); $k++) {
        $sId = (int)$sectionIds[$k];
        $sTitle = sanitize($sectionTitles[$k] ?? '');
        $sSub = sanitize($sectionSubtitles[$k] ?? '');
        $sOrder = (int)($sectionOrders[$k] ?? 0);
        $sActive = isset($sectionActives[$sId]) ? 1 : 0;

        $pdo->prepare("UPDATE homepage_sections SET title = ?, subtitle = ?, display_order = ?, is_active = ? WHERE id = ?")
            ->execute([$sTitle, $sSub, $sOrder, $sActive, $sId]);
    }

    setFlash('success', 'Homepage content & sections updated successfully!');
    header('Location: ' . ADMIN_URL . 'homepage/');
    exit;
}

// Fetch Homepage Sections
$sections = $pdo->query("SELECT * FROM homepage_sections ORDER BY display_order ASC")->fetchAll();

// Announcements
$announcementsList = [];
$featList = [];
foreach ($sections as $sec) {
    if ($sec['section_key'] === 'announcement_bar' && !empty($sec['content_json'])) {
        $announcementsList = json_decode($sec['content_json'], true) ?: [];
    }
    if ($sec['section_key'] === 'feature_strip' && !empty($sec['content_json'])) {
        $featList = json_decode($sec['content_json'], true) ?: [];
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Homepage Content & CMS</h4>
        <p class="text-muted small mb-0">Control the front page announcement messages, section orders, and benefit highlights without code changes.</p>
    </div>
    <a href="<?= BASE_URL ?>" target="_blank" class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i> Preview Homepage</a>
</div>

<form method="POST">
    <!-- 1. Announcement Bar Messages -->
    <div class="admin-card mb-4">
        <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-megaphone me-2 text-danger"></i> Top Announcement Marquee Messages</h6></div>
        <div class="admin-card-body">
            <label class="form-label small fw-bold">Enter Announcement Messages (One per line):</label>
            <textarea name="announcements" rows="4" class="form-control font-monospace small" placeholder="FREE SHIPPING ABOVE ₹999&#10;CASH ON DELIVERY AVAILABLE&#10;FAST DELIVERY ACROSS INDIA"><?= htmlspecialchars(implode("\n", $announcementsList)) ?></textarea>
            <div class="form-text small">These rotating messages appear in the top banner across all pages.</div>
        </div>
    </div>

    <!-- 2. Feature / Benefit Strip Items -->
    <div class="admin-card mb-4">
        <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-award me-2 text-warning"></i> Feature / Value Strip (Why Shop With Us)</h6></div>
        <div class="admin-card-body">
            <div class="row g-3">
                <?php for ($i = 0; $i < 5; $i++): 
                    $f = $featList[$i] ?? ['icon' => 'bi-shield-check', 'title' => '', 'desc' => ''];
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="p-3 border rounded-3 bg-light">
                            <label class="form-label small fw-bold text-dark">Feature #<?= $i + 1 ?></label>
                            <div class="mb-2">
                                <label class="form-label small text-secondary">Bootstrap Icon Class</label>
                                <input type="text" name="feat_icon[]" class="form-control form-control-sm" value="<?= htmlspecialchars($f['icon']) ?>" placeholder="e.g. bi-truck">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small text-secondary">Title</label>
                                <input type="text" name="feat_title[]" class="form-control form-control-sm" value="<?= htmlspecialchars($f['title']) ?>" placeholder="e.g. Free Shipping">
                            </div>
                            <div>
                                <label class="form-label small text-secondary">Short Description</label>
                                <input type="text" name="feat_desc[]" class="form-control form-control-sm" value="<?= htmlspecialchars($f['desc']) ?>" placeholder="e.g. On all orders over ₹999">
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- 3. Section Manager (Order & Visibility) -->
    <div class="admin-card mb-4">
        <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-layers me-2 text-danger"></i> Homepage Sections Visibility & Ordering</h6></div>
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th style="width: 80px;">Active</th>
                        <th style="width: 80px;">Order</th>
                        <th>Section Key</th>
                        <th>Display Title</th>
                        <th>Subtitle / Tagline</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sections as $s): ?>
                        <tr>
                            <td class="text-center">
                                <input type="hidden" name="section_id[]" value="<?= $s['id'] ?>">
                                <input class="form-check-input" type="checkbox" name="section_active[<?= $s['id'] ?>]" value="1" <?= $s['is_active'] ? 'checked' : '' ?>>
                            </td>
                            <td>
                                <input type="number" name="section_order[]" class="form-control form-control-sm" value="<?= $s['display_order'] ?>" style="width: 65px;">
                            </td>
                            <td><code><?= htmlspecialchars($s['section_key']) ?></code></td>
                            <td>
                                <input type="text" name="section_title[]" class="form-control form-control-sm" value="<?= htmlspecialchars($s['title']) ?>">
                            </td>
                            <td>
                                <input type="text" name="section_subtitle[]" class="form-control form-control-sm" value="<?= htmlspecialchars($s['subtitle'] ?? '') ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-grid mb-5">
        <button type="submit" name="save_homepage_cms" class="btn btn-lakshan-primary py-3 fw-bold fs-6">
            <i class="bi bi-cloud-arrow-up me-1"></i> Save Homepage Settings
        </button>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
