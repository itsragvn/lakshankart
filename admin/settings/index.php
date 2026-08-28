<?php
/**
 * Admin Website Settings Configuration
 */

declare(strict_types=1);

$adminTitle = "Store Settings";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Save Settings Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $fields = [
        'site_name', 'site_tagline', 'phone', 'whatsapp', 'email', 'address',
        'shipping_charge', 'free_shipping_threshold', 'cod_enabled', 'online_payment_enabled',
        'tax_rate', 'order_prefix', 'facebook_url', 'instagram_url', 'youtube_url',
        'whatsapp_order_enabled', 'footer_about', 'shipping_policy', 'return_policy',
        'privacy_policy', 'terms_conditions'
    ];

    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

    foreach ($fields as $key) {
        $val = $_POST[$key] ?? '';
        if (is_string($val)) {
            $stmt->execute([$key, trim($val)]);
        }
    }

    // Logo Upload
    if (!empty($_FILES['site_logo']['name'])) {
        $upLogo = uploadImage($_FILES['site_logo'], 'settings');
        if ($upLogo['success']) {
            $stmt->execute(['site_logo', $upLogo['filename']]);
        }
    }

    setFlash('success', 'Store configuration & website settings saved successfully!');
    header('Location: ' . ADMIN_URL . 'settings/');
    exit;
}

$settings = getSettings();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Store Settings & Configuration</h4>
        <p class="text-muted small mb-0">Customize branding, contact phone/WhatsApp, shipping rates, and legal policies.</p>
    </div>
</div>

<form method="POST" enctype="multipart/form-data">
    <div class="row g-4">
        <!-- 1. General Branding & Logo -->
        <div class="col-lg-6">
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-shop me-2 text-danger"></i> Brand Identity</h6></div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Store / Brand Name</label>
                        <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($settings['site_name'] ?? 'Lakshan Kart') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Brand Tagline</label>
                        <input type="text" name="site_tagline" class="form-control" value="<?= htmlspecialchars($settings['site_tagline'] ?? 'Premium Lifestyle, Apparel & Pure Essentials') ?>">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Order ID Prefix</label>
                            <input type="text" name="order_prefix" class="form-control" value="<?= htmlspecialchars($settings['order_prefix'] ?? 'LK') ?>" maxlength="6">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Store Currency</label>
                            <input type="text" class="form-control bg-light" value="₹ INR (Indian Rupee)" readonly disabled>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Upload Custom Store Logo</label>
                        <input type="file" name="site_logo" class="form-control form-control-sm" accept="image/*">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Footer Brand Excerpt</label>
                        <textarea name="footer_about" rows="3" class="form-control small"><?= htmlspecialchars($settings['footer_about'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Contact & Social Channels -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-telephone me-2 text-primary"></i> Contact & WhatsApp Numbers</h6></div>
                <div class="admin-card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Display Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($settings['phone'] ?? '+91 98765 43210') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">WhatsApp Number (with Country Code)</label>
                            <input type="text" name="whatsapp" class="form-control" value="<?= htmlspecialchars($settings['whatsapp'] ?? '919876543210') ?>" placeholder="e.g. 919876543210">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Support Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($settings['email'] ?? 'support@lakshankart.com') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Physical Store / Office Address</label>
                        <textarea name="address" rows="2" class="form-control"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="whatsapp_order_enabled" value="1" id="chkWa" <?= ($settings['whatsapp_order_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="chkWa">Enable "Order on WhatsApp" Button on Products</label>
                    </div>

                    <hr>
                    <h6 class="fw-bold mb-2 small text-uppercase text-secondary">Social Media Links</h6>
                    <div class="mb-2">
                        <input type="url" name="facebook_url" class="form-control form-control-sm" placeholder="Facebook Page URL" value="<?= htmlspecialchars($settings['facebook_url'] ?? '') ?>">
                    </div>
                    <div class="mb-2">
                        <input type="url" name="instagram_url" class="form-control form-control-sm" placeholder="Instagram Profile URL" value="<?= htmlspecialchars($settings['instagram_url'] ?? '') ?>">
                    </div>
                    <div>
                        <input type="url" name="youtube_url" class="form-control form-control-sm" placeholder="YouTube Channel URL" value="<?= htmlspecialchars($settings['youtube_url'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Shipping, Payment & Policies -->
        <div class="col-lg-6">
            <!-- Shipping & Payments -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-truck me-2 text-success"></i> Shipping & Payment Rules</h6></div>
                <div class="admin-card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Base Shipping Charge (₹)</label>
                            <input type="number" step="0.01" name="shipping_charge" class="form-control" value="<?= htmlspecialchars($settings['shipping_charge'] ?? '50.00') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Free Shipping Threshold (₹)</label>
                            <input type="number" step="0.01" name="free_shipping_threshold" class="form-control" value="<?= htmlspecialchars($settings['free_shipping_threshold'] ?? '999.00') ?>">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Tax / GST Rate (%)</label>
                            <input type="number" step="0.01" name="tax_rate" class="form-control" value="<?= htmlspecialchars($settings['tax_rate'] ?? '0.00') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">COD Payment Mode</label>
                            <select name="cod_enabled" class="form-select">
                                <option value="1" <?= ($settings['cod_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= ($settings['cod_enabled'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="online_payment_enabled" value="1" id="chkOnline" <?= ($settings['online_payment_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="chkOnline">Enable Online Payment Gateway Gateway Option</label>
                    </div>
                </div>
            </div>

            <!-- Policies Text -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title"><i class="bi bi-file-text me-2 text-secondary"></i> Customer Policies</h6></div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Shipping Policy</label>
                        <textarea name="shipping_policy" rows="3" class="form-control small"><?= htmlspecialchars($settings['shipping_policy'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Return & Exchange Policy</label>
                        <textarea name="return_policy" rows="3" class="form-control small"><?= htmlspecialchars($settings['return_policy'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Privacy Policy</label>
                        <textarea name="privacy_policy" rows="3" class="form-control small"><?= htmlspecialchars($settings['privacy_policy'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Terms & Conditions</label>
                        <textarea name="terms_conditions" rows="3" class="form-control small"><?= htmlspecialchars($settings['terms_conditions'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 mb-5">
            <div class="d-grid">
                <button type="submit" name="save_settings" class="btn btn-lakshan-primary py-3 fw-bold fs-6">
                    <i class="bi bi-save me-1"></i> Save Website Settings
                </button>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
