<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin: delete a product
 * ---------------------------------------------------------------
 * Only accepts POST requests and requires a valid CSRF token.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('admin/products.php'));
    exit;
}

verify_csrf();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid product.');
    header('Location: ' . url('admin/products.php'));
    exit;
}

// Fetch it first so we can delete the image file too
$stmt = $pdo->prepare('SELECT id, name, image FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('warning', 'That product no longer exists.');
    header('Location: ' . url('admin/products.php'));
    exit;
}

try {
    // Foreign keys are ON DELETE SET NULL, so past orders stay intact
    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);

    // Remove the uploaded image from disk
    if (!empty($product['image']) && is_file(UPLOAD_DIR . $product['image'])) {
        @unlink(UPLOAD_DIR . $product['image']);
    }

    set_flash('success', 'Product "' . $product['name'] . '" deleted.');
} catch (PDOException $e) {
    error_log('Delete product error: ' . $e->getMessage());
    set_flash('error', 'The product could not be deleted.');
}

header('Location: ' . url('admin/products.php'));
exit;
