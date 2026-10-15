<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Shopping cart
 * ---------------------------------------------------------------
 * Two parts:
 *   1. POST handler  -> add / update / remove items (then redirect)
 *   2. Page display  -> cart table + totals
 *
 * The cart lives in the PHP session, so no login is required.
 * ---------------------------------------------------------------
 */
require __DIR__ . '/includes/functions.php';

// ---------------------------------------------------------------
// Small helper: go back to the page the visitor came from
// ---------------------------------------------------------------
function safe_back_url(string $fallback): string
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        $parts   = parse_url($referer);
        $host    = $_SERVER['HTTP_HOST'] ?? '';
        $r_host  = ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $is_same = (strcasecmp($r_host, $host) === 0);
        $is_ours = str_starts_with($parts['path'] ?? '', BASE_URL);
        if ($is_same && $is_ours) {
            return $referer;
        }
    }
    return url($fallback);
}

// ---------------------------------------------------------------
// 1. Handle POST actions BEFORE any HTML is printed
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action     = clean($_POST['action'] ?? '');
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $qty        = (int) ($_POST['qty'] ?? 1);

    switch ($action) {
        case 'add':
            [$ok, $message] = add_to_cart($product_id, $qty);
            set_flash($ok ? 'success' : 'error', $message);
            header('Location: ' . safe_back_url('cart.php'));
            exit;

        case 'update':
            [$ok, $message] = update_cart_quantity($product_id, $qty);
            set_flash($ok ? 'success' : 'error', $message);
            header('Location: ' . url('cart.php'));
            exit;

        case 'remove':
            remove_from_cart($product_id);
            set_flash('success', 'Item removed from your cart.');
            header('Location: ' . url('cart.php'));
            exit;

        case 'clear':
            unset($_SESSION['cart']);
            set_flash('success', 'Your cart has been emptied.');
            header('Location: ' . url('cart.php'));
            exit;

        default:
            set_flash('error', 'Unknown cart action.');
            header('Location: ' . url('cart.php'));
            exit;
    }
}

// ---------------------------------------------------------------
// 2. Display the cart
// ---------------------------------------------------------------
$page_title = 'Shopping Cart';
require __DIR__ . '/includes/header.php';

$items    = cart_items($pdo);
$subtotal = cart_subtotal($items);
?>

<section class="page-head">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= url('index.php') ?>">Home</a> <span>/</span> <span>Shopping Cart</span>
        </div>
        <h1>Shopping Cart</h1>
        <p>Review your items, adjust the quantities and continue to checkout.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <?php if (empty($items)): ?>
            <!-- ============ EMPTY CART ============ -->
            <div class="empty-state">
                <div class="icon">🛒</div>
                <h3>Your shopping cart is empty</h3>
                <p>Add some products and they will appear here.</p>
                <a href="<?= url('products.php') ?>" class="btn btn-primary" style="margin-top:14px;">Browse Products</a>
            </div>

        <?php else: ?>
            <div class="cart-layout">

                <!-- ============ CART TABLE ============ -->
                <div class="panel" style="padding:22px 14px;">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php
                                $p   = $item['product'];
                                $pid = (int) $p['id'];
                            ?>
                            <tr>
                                <!-- Product -->
                                <td data-label="Product">
                                    <div class="cart-product">
                                        <a href="<?= url('product.php?id=' . $pid) ?>">
                                            <img src="<?= e(product_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>">
                                        </a>
                                        <span>
                                            <a class="name" href="<?= url('product.php?id=' . $pid) ?>"><?= e($p['name']) ?></a>
                                            <span class="cat"><?= e($p['category_name'] ?? 'Category') ?></span>
                                        </span>
                                    </div>
                                </td>

                                <!-- Unit price -->
                                <td data-label="Unit Price"><?= format_price($p['price']) ?></td>

                                <!-- Quantity -->
                                <td data-label="Quantity">
                                    <form action="<?= url('cart.php') ?>" method="post"
                                          data-autosubmit data-live-update data-price="<?= (float) $p['price'] ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                                        <div class="cart-qty">
                                            <button type="button" data-qty-step="-1" aria-label="Decrease">−</button>
                                            <input type="number" name="qty" value="<?= $item['qty'] ?>"
                                                   min="1" max="<?= max(1, (int) $p['stock']) ?>" aria-label="Quantity">
                                            <button type="button" data-qty-step="1" aria-label="Increase">+</button>
                                        </div>
                                        <button type="submit" class="btn btn-outline btn-sm" style="margin-left:8px;">Update</button>
                                    </form>
                                </td>

                                <!-- Subtotal -->
                                <td data-label="Subtotal">
                                    <strong data-line-total data-value="<?= (float) $item['subtotal'] ?>">
                                        <?= format_price($item['subtotal']) ?>
                                    </strong>
                                </td>

                                <!-- Remove -->
                                <td data-label="">
                                    <form action="<?= url('cart.php') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                                        <button type="submit" class="icon-btn" title="Remove item"
                                                data-confirm-click="Remove <?= e($p['name']) ?> from your cart?">✕</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:18px;padding:0 12px;">
                        <a href="<?= url('products.php') ?>" class="btn btn-ghost">← Continue Shopping</a>
                        <form action="<?= url('cart.php') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-outline btn-sm"
                                    data-confirm-click="Empty the whole cart?">Empty Cart</button>
                        </form>
                    </div>
                </div>

                <!-- ============ ORDER SUMMARY ============ -->
                <aside class="panel">
                    <h2>Order Summary</h2>

                    <?php // Friendly stock warning if an item sold out while in the cart
                    foreach ($items as $item): ?>
                        <?php if ($item['qty'] > (int) $item['product']['stock']): ?>
                            <div class="alert alert-error">
                                Only <?= (int) $item['product']['stock'] ?> unit(s) of
                                <?= e($item['product']['name']) ?> are still available.
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <div class="summary-line">
                        <span>Items (<?= cart_count() ?>)</span>
                        <span><?= format_price($subtotal) ?></span>
                    </div>
                    <div class="summary-line">
                        <span>Delivery</span>
                        <span>Free</span>
                    </div>
                    <div class="summary-total">
                        <span>Total</span>
                        <span class="amount" id="cartSubtotal"><?= format_price($subtotal) ?></span>
                    </div>

                    <div class="panel-actions">
                        <a href="<?= url('checkout.php') ?>" class="btn btn-primary btn-lg btn-block">Proceed to Checkout</a>
                        <a href="<?= url('products.php') ?>" class="btn btn-outline btn-block">Continue Shopping</a>
                    </div>

                    <p class="small muted" style="margin-top:16px;">
                        Secure checkout · Pay on delivery available · Prices include VAT
                    </p>
                </aside>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
