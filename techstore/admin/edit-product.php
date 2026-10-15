<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin: edit a product
 * ---------------------------------------------------------------
 * URL: admin/edit-product.php?id=5
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();

$id       = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));
$categories = get_categories($pdo);

// Load the current product
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Product not found. It may have been deleted.');
    header('Location: ' . url('admin/products.php'));
    exit;
}

$errors = [];
$old    = [
    'name'        => $product['name'],
    'description' => $product['description'],
    'price'       => $product['price'],
    'stock'       => $product['stock'],
    'category_id' => (int) $product['category_id'],
];

// ---------------------------------------------------------------
// Handle the form submission
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($old as $field => $value) {
        $old[$field] = clean($_POST[$field] ?? '');
    }
    $old['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $old['price']       = (float) ($_POST['price'] ?? 0);
    $old['stock']       = (int) ($_POST['stock'] ?? 0);

    // ---- validation ----
    if (mb_strlen($old['name']) < 2) {
        $errors['name'] = 'Please enter a product name.';
    }
    if ($old['price'] <= 0) {
        $errors['price'] = 'Price must be greater than zero.';
    }
    if ($old['stock'] < 0) {
        $errors['stock'] = 'Stock cannot be negative.';
    }
    if ($old['category_id'] > 0 && !find_category($pdo, $old['category_id'])) {
        $errors['category_id'] = 'Please choose a valid category.';
    }

    // ---- optional new image ----
    $image_filename = $product['image'];
    $remove_image   = !empty($_POST['remove_image']);
    $file           = $_FILES['image'] ?? null;

    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        [$ok, $upload_error, $ext] = validate_upload($file);

        if (!$ok) {
            $errors['image'] = $upload_error;
        } else {
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0775, true);
            }
            $new_name = 'product-' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $new_name)) {
                // Remove the old file (but never touch the shared placeholder)
                if (!empty($image_filename) && is_file(UPLOAD_DIR . $image_filename)) {
                    @unlink(UPLOAD_DIR . $image_filename);
                }
                $image_filename = $new_name;
            } else {
                $errors['image'] = 'Could not save the image.';
            }
        }
    } elseif ($remove_image) {
        if (!empty($image_filename) && is_file(UPLOAD_DIR . $image_filename)) {
            @unlink(UPLOAD_DIR . $image_filename);
        }
        $image_filename = null;
    }

    // ---- save ----
    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE products
             SET category_id = ?, name = ?, description = ?, price = ?, image = ?, stock = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $old['category_id'] ?: null,
            $old['name'],
            $old['description'],
            $old['price'],
            $image_filename,
            $old['stock'],
            $id,
        ]);

        set_flash('success', 'Product "' . $old['name'] . '" updated successfully.');
        header('Location: ' . url('admin/products.php'));
        exit;
    }
}

$admin_title = 'Edit Product';
$admin_page  = 'products';
require __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Edit Product</h1>
        <p>Update the details of <strong><?= e($product['name']) ?></strong>.</p>
    </div>
    <a href="<?= url('admin/products.php') ?>" class="btn btn-outline">← Back to Products</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <strong>Please fix the following:</strong>
        <ul style="margin:8px 0 0 18px;padding:0;">
            <?php foreach ($errors as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="<?= url('admin/edit-product.php') ?>" method="post" enctype="multipart/form-data" data-validate novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <div class="admin-grid">
        <!-- Left: product information -->
        <div class="form-panel">
            <h2>Product Information</h2>

            <div class="form-grid">
                <div class="form-group full">
                    <label for="name">Product Name <span class="req">*</span></label>
                    <input class="form-control" type="text" id="name" name="name"
                           value="<?= e($old['name']) ?>" required>
                    <?php if (!empty($errors['name'])): ?>
                        <small class="field-error"><?= e($errors['name']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group full">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="6"><?= e($old['description']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="price">Price (KSh) <span class="req">*</span></label>
                    <input class="form-control" type="number" id="price" name="price" step="0.01" min="1"
                           value="<?= e($old['price']) ?>" required>
                    <?php if (!empty($errors['price'])): ?>
                        <small class="field-error"><?= e($errors['price']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="stock">Stock Quantity <span class="req">*</span></label>
                    <input class="form-control" type="number" id="stock" name="stock" min="0"
                           value="<?= e($old['stock']) ?>" required>
                    <?php if (!empty($errors['stock'])): ?>
                        <small class="field-error"><?= e($errors['stock']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group full">
                    <label for="category_id">Category</label>
                    <select class="form-control" id="category_id" name="category_id">
                        <option value="0">— No category —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"
                                <?= (int) $old['category_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['category_id'])): ?>
                        <small class="field-error"><?= e($errors['category_id']) ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: image -->
        <div>
            <div class="form-panel">
                <h2>Product Image</h2>

                <div class="image-preview-box" style="margin-bottom:14px;">
                    <img id="imagePreview" src="<?= e(product_image_url($product['image'])) ?>" alt="Preview">
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="imageInput">Replace image (JPG, PNG, GIF, WEBP — max 2 MB)</label>
                    <input class="form-control" type="file" id="imageInput" name="image" accept="image/*">
                    <?php if (!empty($errors['image'])): ?>
                        <small class="field-error"><?= e($errors['image']) ?></small>
                    <?php endif; ?>
                </div>

                <?php if (!empty($product['image'])): ?>
                    <label class="small" style="display:flex;gap:8px;align-items:center;color:var(--ink-soft);">
                        <input type="checkbox" name="remove_image" value="1">
                        Remove current image
                    </label>
                <?php endif; ?>
            </div>

            <div class="form-panel">
                <div class="panel-actions" style="margin-top:0;">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Update Product</button>
                    <a href="<?= url('admin/products.php') ?>" class="btn btn-ghost btn-block">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
