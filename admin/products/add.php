<?php
/**
 * Admin - Add New Product with Image Gallery & Variant Builder
 */

declare(strict_types=1);

$adminTitle = "Add New Product";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $name = sanitize($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $sku = sanitize($_POST['sku'] ?? '');
    $brand = sanitize($_POST['brand'] ?? 'Lakshan Kart');
    $regularPrice = (float)($_POST['regular_price'] ?? 0);
    $salePrice = (float)($_POST['sale_price'] ?? 0);
    $costPrice = (float)($_POST['cost_price'] ?? 0);
    $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);
    $lowStockThreshold = (int)($_POST['low_stock_threshold'] ?? 5);
    $productType = in_array($_POST['product_type'] ?? '', ['clothing', 'oil', 'cake', 'standard']) ? $_POST['product_type'] : 'clothing';
    $weightVolume = sanitize($_POST['weight_volume'] ?? '');
    $tags = sanitize($_POST['tags'] ?? '');
    $shortDesc = sanitize($_POST['short_description'] ?? '');
    $desc = $_POST['description'] ?? '';
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $isBestseller = isset($_POST['is_bestseller']) ? 1 : 0;
    $isNewArrival = isset($_POST['is_new_arrival']) ? 1 : 0;
    $isTrending = isset($_POST['is_trending']) ? 1 : 0;
    $status = isset($_POST['status']) ? 1 : 0;

    if (empty($name)) $errors[] = 'Product Name is required.';
    if ($categoryId <= 0) $errors[] = 'Please select a Category.';
    if (empty($sku)) $errors[] = 'SKU code is required.';
    if ($salePrice <= 0) $errors[] = 'A valid sale price is required.';

    if (empty($errors)) {
        $slug = generateSlug($name);
        // Check uniqueness of slug
        $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ? OR sku = ? LIMIT 1");
        $stmt->execute([$slug, $sku]);
        if ($stmt->fetch()) {
            $slug .= '-' . time();
        }

        try {
            $pdo->beginTransaction();

            $sql = "INSERT INTO products (
                        category_id, name, slug, sku, brand, short_description, description,
                        regular_price, sale_price, cost_price, stock_quantity, low_stock_threshold,
                        product_type, weight_volume, tags, is_featured, is_bestseller, is_new_arrival,
                        is_trending, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $categoryId, $name, $slug, $sku, $brand, $shortDesc, $desc,
                $regularPrice, $salePrice, $costPrice, $stockQuantity, $lowStockThreshold,
                $productType, $weightVolume, $tags, $isFeatured, $isBestseller, $isNewArrival,
                $isTrending, $status
            ]);

            $productId = (int)$pdo->lastInsertId();

            // 1. Primary Image Upload
            if (!empty($_FILES['primary_image']['name'])) {
                $upResult = uploadImage($_FILES['primary_image'], 'products');
                if ($upResult['success']) {
                    $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (?, ?, 1, 0)")
                        ->execute([$productId, $upResult['filename']]);
                }
            }

            // 2. Gallery Images Upload
            if (!empty($_FILES['gallery_images']['name'][0])) {
                $count = count($_FILES['gallery_images']['name']);
                for ($i = 0; $i < $count; $i++) {
                    if ($_FILES['gallery_images']['error'][$i] === UPLOAD_ERR_OK) {
                        $singleFile = [
                            'name' => $_FILES['gallery_images']['name'][$i],
                            'type' => $_FILES['gallery_images']['type'][$i],
                            'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                            'error' => $_FILES['gallery_images']['error'][$i],
                            'size' => $_FILES['gallery_images']['size'][$i]
                        ];
                        $gResult = uploadImage($singleFile, 'products');
                        if ($gResult['success']) {
                            $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (?, ?, 0, ?)")
                                ->execute([$productId, $gResult['filename'], $i + 1]);
                        }
                    }
                }
            }

            // 3. Dynamic Variants Matrix
            if (!empty($_POST['variant_value'])) {
                $vTypes = $_POST['variant_type'] ?? [];
                $vNames = $_POST['variant_name'] ?? [];
                $vValues = $_POST['variant_value'] ?? [];
                $vSkus = $_POST['variant_sku'] ?? [];
                $vPrices = $_POST['variant_price'] ?? [];
                $vStocks = $_POST['variant_stock'] ?? [];

                $varStmt = $pdo->prepare("INSERT INTO product_variants (product_id, variant_type, variant_name, variant_value, sku, sale_price, stock_quantity) VALUES (?, ?, ?, ?, ?, ?, ?)");

                for ($j = 0; $j < count($vValues); $j++) {
                    if (!empty($vValues[$j])) {
                        $vType = $vTypes[$j] ?? 'size';
                        $vName = $vNames[$j] ?? 'Size';
                        $vVal = $vValues[$j];
                        $vSku = !empty($vSkus[$j]) ? $vSkus[$j] : ($sku . '-' . strtoupper(substr(generateSlug($vVal), 0, 5)));
                        $vPrice = !empty($vPrices[$j]) ? (float)$vPrices[$j] : $salePrice;
                        $vStock = isset($vStocks[$j]) ? (int)$vStocks[$j] : 10;

                        $varStmt->execute([$productId, $vType, $vName, $vVal, $vSku, $vPrice, $vStock]);
                    }
                }
            }

            // Log Initial Stock
            recordStockMovement($productId, null, 'added', $stockQuantity, 'INIT', 'Initial product creation');

            $pdo->commit();
            setFlash('success', "Product '{$name}' created successfully!");
            header('Location: ' . ADMIN_URL . 'products/');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to create product: ' . $e->getMessage();
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Add New Product</h4>
        <p class="text-muted small mb-0">Create new item with image gallery and customizable variant options.</p>
    </div>
    <a href="<?= ADMIN_URL ?>products/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Catalog</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger shadow-sm">
        <ul class="mb-0 small">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div class="row g-4">
        <!-- Main Form Fields -->
        <div class="col-lg-8">
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">General Information</h6></div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Product Title <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Royal Navy Classic Pique Polo T-Shirt" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (int)($_POST['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Product Type <span class="text-danger">*</span></label>
                            <select name="product_type" class="form-select">
                                <option value="clothing">Clothing / Apparel (Sizes & Colors)</option>
                                <option value="oil">Oil / Liquid (Volume ml/L)</option>
                                <option value="cake">Cake / Bakery (Weight & Message Customizer)</option>
                                <option value="standard">Standard Item</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">SKU (Stock Keeping Unit) <span class="text-danger">*</span></label>
                            <input type="text" name="sku" class="form-control" placeholder="e.g. LK-POLO-NAV-01" required value="<?= htmlspecialchars($_POST['sku'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Brand Name</label>
                            <input type="text" name="brand" class="form-control" value="Lakshan Kart">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Short Summary</label>
                        <textarea name="short_description" rows="2" class="form-control" placeholder="Brief 1-2 sentence excerpt..."><?= htmlspecialchars($_POST['short_description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Product Description</label>
                        <textarea name="description" rows="6" class="form-control" placeholder="Detailed bullet points, fabric care, ingredients, benefits..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Pricing & Inventory -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Pricing & Warehouse Inventory</h6></div>
                <div class="admin-card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Regular Price (M.R.P) ₹</label>
                            <input type="number" step="0.01" name="regular_price" class="form-control" placeholder="899.00" value="<?= htmlspecialchars((string)($_POST['regular_price'] ?? '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Sale Price ₹ <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="sale_price" class="form-control" placeholder="599.00" required value="<?= htmlspecialchars((string)($_POST['sale_price'] ?? '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Cost Price ₹</label>
                            <input type="number" step="0.01" name="cost_price" class="form-control" placeholder="320.00" value="<?= htmlspecialchars((string)($_POST['cost_price'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Base Stock Quantity</label>
                            <input type="number" name="stock_quantity" class="form-control" value="50" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Low Stock Alert Threshold</label>
                            <input type="number" name="low_stock_threshold" class="form-control" value="5" min="1">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product Variants Builder -->
            <div class="admin-card mb-4">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h6 class="admin-card-title">Product Variants (Sizes, Volumes, Flavors)</h6>
                    <button type="button" id="btnAddVariantRow" class="btn btn-outline-danger btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Variant Row</button>
                </div>
                <div class="admin-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 20%;">Type</th>
                                    <th style="width: 20%;">Name</th>
                                    <th style="width: 20%;">Value</th>
                                    <th style="width: 15%;">SKU</th>
                                    <th style="width: 15%;">Price ₹</th>
                                    <th style="width: 10%;">Stock</th>
                                    <th class="text-center" style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="variantTableBody">
                                <tr>
                                    <td>
                                        <select name="variant_type[]" class="form-select form-select-sm">
                                            <option value="size">Size</option>
                                            <option value="color">Color</option>
                                            <option value="volume">Volume</option>
                                            <option value="weight">Weight / Flavor</option>
                                        </select>
                                    </td>
                                    <td><input type="text" name="variant_name[]" class="form-control form-select-sm" value="Size"></td>
                                    <td><input type="text" name="variant_value[]" class="form-control form-select-sm" placeholder="e.g. M"></td>
                                    <td><input type="text" name="variant_sku[]" class="form-control form-select-sm" placeholder="Auto"></td>
                                    <td><input type="number" step="0.01" name="variant_price[]" class="form-control form-select-sm"></td>
                                    <td><input type="number" name="variant_stock[]" class="form-control form-select-sm" value="15"></td>
                                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm btn-remove-variant"><i class="bi bi-trash"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Options & Images -->
        <div class="col-lg-4">
            <!-- Media Uploads -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Primary Product Image</h6></div>
                <div class="admin-card-body">
                    <input type="file" name="primary_image" class="form-control form-control-sm custom-file-preview" data-preview-target="mainImgPreview" accept="image/*">
                    <div class="mt-3 text-center border rounded p-2 bg-light">
                        <img id="mainImgPreview" src="" alt="Preview" style="max-height: 160px; display: none; object-fit: contain;">
                    </div>
                </div>
            </div>

            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Gallery Images</h6></div>
                <div class="admin-card-body">
                    <input type="file" name="gallery_images[]" id="galleryImageInput" class="form-control form-control-sm" multiple accept="image/*">
                    <div class="image-preview-grid" id="galleryPreviewGrid"></div>
                </div>
            </div>

            <!-- Tags & Badges -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Visibility & Badges</h6></div>
                <div class="admin-card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="status" id="chkActive" checked>
                        <label class="form-check-label fw-bold" for="chkActive">Published / Active</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="chkFeatured">
                        <label class="form-check-label" for="chkFeatured">Featured Product</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_bestseller" id="chkBestseller">
                        <label class="form-check-label" for="chkBestseller">Best Seller Badge</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_new_arrival" id="chkNew" checked>
                        <label class="form-check-label" for="chkNew">New Arrival Badge</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_trending" id="chkTrend">
                        <label class="form-check-label" for="chkTrend">Trending Product</label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Search Tags</label>
                        <input type="text" name="tags" class="form-control form-control-sm" placeholder="polo, cotton, navy, men...">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Weight / Volume label</label>
                        <input type="text" name="weight_volume" class="form-control form-control-sm" placeholder="e.g. 280g, 1L, 1Kg">
                    </div>
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" name="save_product" class="btn btn-lakshan-primary py-2 fw-bold">
                    <i class="bi bi-cloud-arrow-up me-1"></i> Publish Product
                </button>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
