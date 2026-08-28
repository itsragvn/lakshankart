<?php
/**
 * Admin - Edit Product & Gallery Management
 */

declare(strict_types=1);

$adminTitle = "Edit Product";
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$productId = (int)($_GET['id'] ?? 0);

if ($productId <= 0) {
    header('Location: ' . ADMIN_URL . 'products/');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('danger', 'Product not found.');
    header('Location: ' . ADMIN_URL . 'products/');
    exit;
}

$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name ASC")->fetchAll();

// Delete Gallery Image Action
if (isset($_GET['delete_img'])) {
    $imgId = (int)$_GET['delete_img'];
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE id = ? AND product_id = ?");
    $stmt->execute([$imgId, $productId]);
    $imgPath = $stmt->fetchColumn();

    if ($imgPath) {
        $file = UPLOADS_PATH . '/products/' . $imgPath;
        if (file_exists($file)) @unlink($file);
        $pdo->prepare("DELETE FROM product_images WHERE id = ?")->execute([$imgId]);
        setFlash('info', 'Image removed.');
    }
    header('Location: ' . ADMIN_URL . 'products/edit.php?id=' . $productId);
    exit;
}

// Set Primary Image Action
if (isset($_GET['set_primary_img'])) {
    $imgId = (int)$_GET['set_primary_img'];
    $pdo->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = ?")->execute([$productId]);
    $pdo->prepare("UPDATE product_images SET is_primary = 1 WHERE id = ? AND product_id = ?")->execute([$imgId, $productId]);
    setFlash('success', 'Primary product image updated.');
    header('Location: ' . ADMIN_URL . 'products/edit.php?id=' . $productId);
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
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

    if (empty($name)) $errors[] = 'Product title is required.';
    if ($categoryId <= 0) $errors[] = 'Please select a category.';
    if (empty($sku)) $errors[] = 'SKU is required.';
    if ($salePrice <= 0) $errors[] = 'Sale price is required.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $sql = "UPDATE products SET
                        category_id = ?, name = ?, sku = ?, brand = ?, short_description = ?, description = ?,
                        regular_price = ?, sale_price = ?, cost_price = ?, stock_quantity = ?, low_stock_threshold = ?,
                        product_type = ?, weight_volume = ?, tags = ?, is_featured = ?, is_bestseller = ?, is_new_arrival = ?,
                        is_trending = ?, status = ?
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $categoryId, $name, $sku, $brand, $shortDesc, $desc,
                $regularPrice, $salePrice, $costPrice, $stockQuantity, $lowStockThreshold,
                $productType, $weightVolume, $tags, $isFeatured, $isBestseller, $isNewArrival,
                $isTrending, $status, $productId
            ]);

            // 1. Primary Image Upload
            if (!empty($_FILES['primary_image']['name'])) {
                $upResult = uploadImage($_FILES['primary_image'], 'products');
                if ($upResult['success']) {
                    $pdo->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = ?")->execute([$productId]);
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

            // 3. Variant Matrix Update
            if (isset($_POST['variant_value'])) {
                // Delete existing variants and re-insert
                $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$productId]);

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

            $pdo->commit();
            setFlash('success', "Product '{$name}' updated successfully!");
            header('Location: ' . ADMIN_URL . 'products/');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to update product: ' . $e->getMessage();
        }
    }
}

// Fetch Gallery Images
$stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC");
$stmt->execute([$productId]);
$images = $stmt->fetchAll();

// Fetch Existing Variants
$stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
$stmt->execute([$productId]);
$existingVariants = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Product: <?= htmlspecialchars($product['name']) ?></h4>
        <p class="text-muted small mb-0">Update pricing, inventory, gallery, or variant definitions.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>product.php?slug=<?= urlencode($product['slug']) ?>" target="_blank" class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i> Live View</a>
        <a href="<?= ADMIN_URL ?>products/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Catalog</a>
    </div>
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
                <div class="admin-card-header"><h6 class="admin-card-title">General Details</h6></div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Product Title <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($product['name']) ?>">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (int)$product['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Product Type <span class="text-danger">*</span></label>
                            <select name="product_type" class="form-select">
                                <option value="clothing" <?= $product['product_type'] === 'clothing' ? 'selected' : '' ?>>Clothing / Apparel (Sizes & Colors)</option>
                                <option value="oil" <?= $product['product_type'] === 'oil' ? 'selected' : '' ?>>Oil / Liquid (Volume ml/L)</option>
                                <option value="cake" <?= $product['product_type'] === 'cake' ? 'selected' : '' ?>>Cake / Bakery (Weight & Message Customizer)</option>
                                <option value="standard" <?= $product['product_type'] === 'standard' ? 'selected' : '' ?>>Standard Item</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">SKU Code <span class="text-danger">*</span></label>
                            <input type="text" name="sku" class="form-control" required value="<?= htmlspecialchars($product['sku']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Brand Name</label>
                            <input type="text" name="brand" class="form-control" value="<?= htmlspecialchars($product['brand'] ?? 'Lakshan Kart') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Short Excerpt</label>
                        <textarea name="short_description" rows="2" class="form-control"><?= htmlspecialchars($product['short_description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Description</label>
                        <textarea name="description" rows="6" class="form-control"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Pricing & Inventory -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Pricing & Stock</h6></div>
                <div class="admin-card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Regular Price ₹</label>
                            <input type="number" step="0.01" name="regular_price" class="form-control" value="<?= $product['regular_price'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Sale Price ₹ <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="sale_price" class="form-control" required value="<?= $product['sale_price'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Cost Price ₹</label>
                            <input type="number" step="0.01" name="cost_price" class="form-control" value="<?= $product['cost_price'] ?>">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Current Stock Quantity</label>
                            <input type="number" name="stock_quantity" class="form-control" value="<?= $product['stock_quantity'] ?>" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Low Stock Alert Threshold</label>
                            <input type="number" name="low_stock_threshold" class="form-control" value="<?= $product['low_stock_threshold'] ?>" min="1">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Variants Matrix -->
            <div class="admin-card mb-4">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h6 class="admin-card-title">Product Variants</h6>
                    <button type="button" id="btnAddVariantRow" class="btn btn-outline-danger btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Variant Row</button>
                </div>
                <div class="admin-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Type</th>
                                    <th>Name</th>
                                    <th>Value</th>
                                    <th>SKU</th>
                                    <th>Sale Price ₹</th>
                                    <th>Stock</th>
                                    <th class="text-center" style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="variantTableBody">
                                <?php if (!empty($existingVariants)): ?>
                                    <?php foreach ($existingVariants as $ev): ?>
                                        <tr>
                                            <td>
                                                <select name="variant_type[]" class="form-select form-select-sm">
                                                    <option value="size" <?= $ev['variant_type'] === 'size' ? 'selected' : '' ?>>Size</option>
                                                    <option value="color" <?= $ev['variant_type'] === 'color' ? 'selected' : '' ?>>Color</option>
                                                    <option value="volume" <?= $ev['variant_type'] === 'volume' ? 'selected' : '' ?>>Volume</option>
                                                    <option value="weight" <?= $ev['variant_type'] === 'weight' ? 'selected' : '' ?>>Weight / Flavor</option>
                                                </select>
                                            </td>
                                            <td><input type="text" name="variant_name[]" class="form-control form-select-sm" value="<?= htmlspecialchars($ev['variant_name']) ?>"></td>
                                            <td><input type="text" name="variant_value[]" class="form-control form-select-sm" value="<?= htmlspecialchars($ev['variant_value']) ?>"></td>
                                            <td><input type="text" name="variant_sku[]" class="form-control form-select-sm" value="<?= htmlspecialchars($ev['sku'] ?? '') ?>"></td>
                                            <td><input type="number" step="0.01" name="variant_price[]" class="form-control form-select-sm" value="<?= $ev['sale_price'] ?>"></td>
                                            <td><input type="number" name="variant_stock[]" class="form-control form-select-sm" value="<?= $ev['stock_quantity'] ?>"></td>
                                            <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm btn-remove-variant"><i class="bi bi-trash"></i></button></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Gallery & Visibility -->
        <div class="col-lg-4">
            <!-- Existing Images List & Upload -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Manage Product Images</h6></div>
                <div class="admin-card-body">
                    <?php if (!empty($images)): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Current Images:</label>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($images as $img): 
                                    $iUrl = UPLOADS_URL . 'products/' . htmlspecialchars($img['image_path']);
                                    if (!file_exists(UPLOADS_PATH . '/products/' . $img['image_path'])) continue;
                                ?>
                                    <div class="position-relative border rounded p-1" style="width: 80px; height: 80px;">
                                        <img src="<?= $iUrl ?>" alt="Img" style="width: 100%; height: 100%; object-fit: cover;" class="rounded">
                                        <?php if ($img['is_primary']): ?>
                                            <span class="badge bg-danger position-absolute top-0 start-0 m-1" style="font-size: 0.55rem;">PRIMARY</span>
                                        <?php else: ?>
                                            <a href="<?= ADMIN_URL ?>products/edit.php?id=<?= $productId ?>&set_primary_img=<?= $img['id'] ?>" class="btn btn-xs btn-light position-absolute top-0 start-0 m-1 p-0 px-1 border" style="font-size: 0.6rem;" title="Make Primary">★</a>
                                        <?php endif; ?>
                                        <a href="<?= ADMIN_URL ?>products/edit.php?id=<?= $productId ?>&delete_img=<?= $img['id'] ?>" class="btn-remove-img" onclick="return confirm('Delete this image?');" title="Delete"><i class="bi bi-x"></i></a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Upload New Primary Image</label>
                        <input type="file" name="primary_image" class="form-control form-control-sm" accept="image/*">
                    </div>

                    <div>
                        <label class="form-label small fw-bold">Add More Gallery Images</label>
                        <input type="file" name="gallery_images[]" id="galleryImageInput" class="form-control form-control-sm" multiple accept="image/*">
                        <div class="image-preview-grid" id="galleryPreviewGrid"></div>
                    </div>
                </div>
            </div>

            <!-- Visibility Controls -->
            <div class="admin-card mb-4">
                <div class="admin-card-header"><h6 class="admin-card-title">Status & Features</h6></div>
                <div class="admin-card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="status" id="chkActive" <?= $product['status'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="chkActive">Published / Active</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="chkFeatured" <?= $product['is_featured'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="chkFeatured">Featured Product</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_bestseller" id="chkBestseller" <?= $product['is_bestseller'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="chkBestseller">Best Seller Badge</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_new_arrival" id="chkNew" <?= $product['is_new_arrival'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="chkNew">New Arrival Badge</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_trending" id="chkTrend" <?= $product['is_trending'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="chkTrend">Trending Product</label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Search Tags</label>
                        <input type="text" name="tags" class="form-control form-control-sm" value="<?= htmlspecialchars($product['tags'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Weight / Volume label</label>
                        <input type="text" name="weight_volume" class="form-control form-control-sm" value="<?= htmlspecialchars($product['weight_volume'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" name="update_product" class="btn btn-lakshan-primary py-2 fw-bold">
                    <i class="bi bi-check2-circle me-1"></i> Update Product
                </button>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
