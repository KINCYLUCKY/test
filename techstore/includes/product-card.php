<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Product card (reusable partial)
 * ---------------------------------------------------------------
 * Expected variables:
 *   $product - a row from the products query
 *             (must contain: id, name, price, image, stock,
 *              description, category_name)
 *
 * Usage:
 *   include __DIR__ . '/includes/product-card.php';
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/functions.php';

$stock      = (int) $product['stock'];
$outOfStock = $stock <= 0;
$lowStock   = $stock > 0 && $stock <= 3;
?>

<div class="product-card">
    <!-- Image -->
    <a class="product-thumb" href="<?= url('product.php?id=' . (int) $product['id']) ?>">
        <img src="<?= e(product_image_url($product['image'])) ?>"
             alt="<?= e($product['name']) ?>" loading="lazy">
        <?php if ($outOfStock): ?>
            <span class="badge-stock out">Out of stock</span>
        <?php elseif ($lowStock): ?>
            <span class="badge-stock low">Only <?= $stock ?> left</span>
        <?php else: ?>
            <span class="badge-stock">In stock</span>
        <?php endif; ?>
    </a>

    <!-- Body -->
    <div class="product-body">
        <div class="product-category"><?= e($product['category_name'] ?? 'Uncategorised') ?></div>
        <h3 class="product-name">
            <a href="<?= url('product.php?id=' . (int) $product['id']) ?>"><?= e($product['name']) ?></a>
        </h3>
        <p class="product-desc"><?= e($product['description'] ?? '') ?></p>
        <div class="product-price"><?= format_price($product['price']) ?></div>
    </div>

    <!-- Actions -->
    <div class="product-actions">
        <a class="btn btn-outline" href="<?= url('product.php?id=' . (int) $product['id']) ?>">View Details</a>

        <form action="<?= url('cart.php') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="qty" value="1">
            <button type="submit" class="btn btn-primary btn-block" <?= $outOfStock ? 'disabled' : '' ?>>
                <?= $outOfStock ? 'Out of Stock' : 'Add to Cart' ?>
            </button>
        </form>
    </div>
</div>
