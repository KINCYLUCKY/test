<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Product details page
 * ---------------------------------------------------------------
 * URL: product.php?id=5
 * ---------------------------------------------------------------
 */

// Load helpers first so invalid IDs are rejected before output
require __DIR__ . '/includes/functions.php';

// ---------------------------------------------------------------
// 1. Validate the product ID coming from the URL
// ---------------------------------------------------------------
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    $page_title = 'Invalid Product';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container">
            <div class="empty-state">
                <div class="icon">⚠️</div>
                <h3>Invalid product ID</h3>
                <p>The link you followed does not contain a valid product.</p>
                <a class="btn btn-primary" style="margin-top:14px;" href="' . url('products.php') . '">Browse Products</a>
            </div>
          </div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// ---------------------------------------------------------------
// 2. Fetch the product
// ---------------------------------------------------------------
$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name, c.id AS category_id
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.id = ?"
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    $page_title = 'Product Not Found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container">
            <div class="empty-state">
                <div class="icon">🔎</div>
                <h3>Product not found</h3>
                <p>The product you are looking for may have been removed or the link is incorrect.</p>
                <a class="btn btn-primary" style="margin-top:14px;" href="' . url('products.php') . '">Browse Products</a>
            </div>
          </div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = $product['name'];
require __DIR__ . '/includes/header.php';

// ---------------------------------------------------------------
// 3. Related products (same category, excluding this one)
// ---------------------------------------------------------------
$related = [];
if (!empty($product['category_id'])) {
    $stmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.category_id = ? AND p.id <> ?
         ORDER BY p.id ASC
         LIMIT 4"
    );
    $stmt->execute([$product['category_id'], $id]);
    $related = $stmt->fetchAll();
}

$stock      = (int) $product['stock'];
$outOfStock = $stock <= 0;
$lowStock   = $stock > 0 && $stock <= 5;
$max_qty    = max(1, $stock);
?>

<section class="section">
    <div class="container">

        <div class="breadcrumb">
            <a href="<?= url('index.php') ?>">Home</a> <span>/</span>
            <a href="<?= url('products.php') ?>">Products</a> <span>/</span>
            <?php if (!empty($product['category_name'])): ?>
                <a href="<?= url('products.php?category=' . (int) $product['category_id']) ?>"><?= e($product['category_name']) ?></a>
                <span>/</span>
            <?php endif; ?>
            <span><?= e($product['name']) ?></span>
        </div>

        <!-- ============ MAIN PRODUCT ============ -->
        <div class="product-detail">
            <div class="detail-image">
                <img src="<?= e(product_image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
            </div>

            <div class="detail-info">
                <div class="product-category"><?= e($product['category_name'] ?? 'Uncategorised') ?></div>
                <h1><?= e($product['name']) ?></h1>

                <div class="detail-price"><?= format_price($product['price']) ?></div>

                <div class="detail-meta">
                    <div class="meta-box">
                        <span>Category</span>
                        <strong><?= e($product['category_name'] ?? '—') ?></strong>
                    </div>
                    <div class="meta-box">
                        <span>Availability</span>
                        <strong><?= $outOfStock ? 'Out of stock' : $stock . ' in stock' ?></strong>
                    </div>
                    <div class="meta-box">
                        <span>Product code</span>
                        <strong>TS-<?= str_pad((string) $product['id'], 4, '0', STR_PAD_LEFT) ?></strong>
                    </div>
                    <div class="meta-box">
                        <span>Delivery</span>
                        <strong>1 – 3 days countrywide</strong>
                    </div>
                </div>

                <p class="detail-desc"><?= e($product['description'] ?? '') ?></p>

                <!-- Quantity + add to cart -->
                <form action="<?= url('cart.php') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

                    <div class="qty-row">
                        <label class="small" for="detailQty" style="font-weight:600;">Quantity</label>
                        <div class="qty-control">
                            <button type="button" data-qty-step="-1" aria-label="Decrease quantity">−</button>
                            <input type="number" id="detailQty" name="qty" value="1"
                                   min="1" max="<?= $max_qty ?>" aria-label="Quantity">
                            <button type="button" data-qty-step="1" aria-label="Increase quantity">+</button>
                        </div>

                        <?php if ($outOfStock): ?>
                            <span class="stock-pill out">Out of stock</span>
                        <?php elseif ($lowStock): ?>
                            <span class="stock-pill low">Only <?= $stock ?> left</span>
                        <?php else: ?>
                            <span class="stock-pill">● In stock</span>
                        <?php endif; ?>
                    </div>

                    <div class="detail-actions">
                        <button type="submit" class="btn btn-primary btn-lg" <?= $outOfStock ? 'disabled' : '' ?>>
                            <?= $outOfStock ? 'Out of Stock' : 'Add to Cart' ?>
                        </button>
                        <a href="<?= url('cart.php') ?>" class="btn btn-outline btn-lg">View Cart</a>
                        <a href="<?= url('products.php') ?>" class="btn btn-ghost btn-lg">Continue Shopping</a>
                    </div>
                </form>

                <ul class="trust-list">
                    <li>100% genuine products with warranty support</li>
                    <li>Pay on delivery available within Nairobi</li>
                    <li>Free technical support after your purchase</li>
                </ul>
            </div>
        </div>

        <!-- ============ RELATED PRODUCTS ============ -->
        <?php if (!empty($related)): ?>
            <div class="section-head" style="margin-top:64px;">
                <div>
                    <h2 class="section-title">Related Products</h2>
                    <p class="section-sub">More items from <?= e($product['category_name'] ?? 'this category') ?>.</p>
                </div>
            </div>

            <div class="product-grid">
                <?php
                // The reusable card partial expects a variable called $product,
                // so we keep the main product safe and restore it afterwards.
                $main_product = $product;
                foreach ($related as $product): ?>
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach;
                $product = $main_product; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
