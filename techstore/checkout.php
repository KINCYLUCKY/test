<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Checkout page
 * ---------------------------------------------------------------
 * GET  -> show the checkout form + order summary
 * POST -> validate, save the order + order items, clear the cart,
 *         then redirect to order-success.php
 * ---------------------------------------------------------------
 */
require __DIR__ . '/includes/functions.php';

$errors = [];
$old    = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'address' => '',
    'city'    => '',
    'notes'   => '',
];

// ---------------------------------------------------------------
// 1. Handle the checkout submission
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Read + trim every field
    foreach ($old as $field => $value) {
        $old[$field] = clean($_POST[$field] ?? '');
    }

    // ---- a) Server side validation ----
    if (mb_strlen($old['name']) < 3) {
        $errors['name'] = 'Please enter your full name (at least 3 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }
    if (mb_strlen($old['address']) < 5) {
        $errors['address'] = 'Please enter your delivery address.';
    }
    if (mb_strlen($old['city']) < 2) {
        $errors['city'] = 'Please enter your city or town.';
    }

    // ---- b) The cart must contain something ----
    $items = cart_items($pdo);
    if (empty($items)) {
        set_flash('error', 'Your shopping cart is empty. Please add a product first.');
        header('Location: ' . url('cart.php'));
        exit;
    }

    // ---- c) Stock check ----
    $subtotal = 0.0;
    foreach ($items as $item) {
        $available = (int) $item['product']['stock'];
        if ($item['qty'] > $available) {
            $errors['cart'] = $available > 0
                ? 'Only ' . $available . ' unit(s) of "' . $item['product']['name'] . '" are in stock.'
                : '"' . $item['product']['name'] . '" is out of stock.';
        }
        $subtotal += $item['subtotal'];
    }

    // ---- d) Save the order if everything is fine ----
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Insert the order (the real order number is added right after
            //    we know the id, so a temporary unique value is used first)
            $stmt = $pdo->prepare(
                "INSERT INTO orders
                    (order_number, customer_name, customer_email, customer_phone,
                     delivery_address, city, notes, total_amount, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())"
            );
            $stmt->execute([
                'TMP-' . bin2hex(random_bytes(8)),   // replaced below
                $old['name'],
                $old['email'],
                $old['phone'],
                $old['address'],
                $old['city'],
                $old['notes'],
                $subtotal,
            ]);
            $order_id = (int) $pdo->lastInsertId();

            // 2. Unique order number, e.g. ORD-2026-0001
            $order_number = 'ORD-' . date('Y') . '-' . str_pad((string) $order_id, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE orders SET order_number = ? WHERE id = ?')
                ->execute([$order_number, $order_id]);

            // 3. Insert one row per product (price always read from the database)
            $item_stmt = $pdo->prepare(
                "INSERT INTO order_items (order_id, product_id, quantity, price, subtotal)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stock_stmt = $pdo->prepare(
                "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?"
            );

            foreach ($items as $item) {
                $p       = $item['product'];
                $price   = (float) $p['price'];
                $qty     = $item['qty'];
                $line    = $price * $qty;

                $item_stmt->execute([$order_id, (int) $p['id'], $qty, $price, $line]);

                // Reduce the stock; fail loudly if somebody took the last unit
                $stock_stmt->execute([$qty, (int) $p['id'], $qty]);
                if ($stock_stmt->rowCount() === 0) {
                    throw new RuntimeException('Stock changed while checking out.');
                }
            }

            $pdo->commit();

            // 4. Clear the cart and remember what to show on the success page
            unset($_SESSION['cart']);
            $_SESSION['last_order'] = [
                'number' => $order_number,
                'name'   => $old['name'],
                'email'  => $old['email'],
                'total'  => $subtotal,
                'items'  => count($items),
            ];

            set_flash('success', 'Your order has been placed successfully!');
            header('Location: ' . url('order-success.php'));
            exit;

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Checkout error: ' . $e->getMessage());
            $errors['cart'] = 'We could not complete your order. Please try again.';
        }
    }
}

// ---------------------------------------------------------------
// 2. Show the checkout form
// ---------------------------------------------------------------
$items    = cart_items($pdo);
$subtotal = cart_subtotal($items);

if (empty($items) && empty($errors)) {
    set_flash('warning', 'Your shopping cart is empty. Please add a product first.');
    header('Location: ' . url('cart.php'));
    exit;
}

$page_title = 'Checkout';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= url('index.php') ?>">Home</a> <span>/</span>
            <a href="<?= url('cart.php') ?>">Cart</a> <span>/</span> <span>Checkout</span>
        </div>
        <h1>Checkout</h1>
        <p>Fill in your details and we will get your order on the way.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="checkout-layout">

            <!-- ============ CHECKOUT FORM ============ -->
            <div class="panel">
                <h2>Delivery Details</h2>

                <?php if (!empty($errors['cart'])): ?>
                    <div class="alert alert-error"><?= e($errors['cart']) ?></div>
                <?php endif; ?>

                <form action="<?= url('checkout.php') ?>" method="post" data-validate novalidate>
                    <?= csrf_field() ?>

                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="name">Full Name <span class="req">*</span></label>
                            <input class="form-control" type="text" id="name" name="name"
                                   value="<?= e($old['name']) ?>" placeholder="Jane Wanjiku"
                                   required minlength="3">
                            <?php if (!empty($errors['name'])): ?>
                                <small class="field-error"><?= e($errors['name']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address <span class="req">*</span></label>
                            <input class="form-control" type="email" id="email" name="email"
                                   value="<?= e($old['email']) ?>" placeholder="jane@example.com" required>
                            <?php if (!empty($errors['email'])): ?>
                                <small class="field-error"><?= e($errors['email']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number <span class="req">*</span></label>
                            <input class="form-control" type="tel" id="phone" name="phone"
                                   value="<?= e($old['phone']) ?>" placeholder="+254 712 345 678" required>
                            <?php if (!empty($errors['phone'])): ?>
                                <small class="field-error"><?= e($errors['phone']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group full">
                            <label for="address">Delivery Address <span class="req">*</span></label>
                            <input class="form-control" type="text" id="address" name="address"
                                   value="<?= e($old['address']) ?>" placeholder="Building, street, estate" required>
                            <?php if (!empty($errors['address'])): ?>
                                <small class="field-error"><?= e($errors['address']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="city">City / Town <span class="req">*</span></label>
                            <input class="form-control" type="text" id="city" name="city"
                                   value="<?= e($old['city']) ?>" placeholder="Nairobi" required>
                            <?php if (!empty($errors['city'])): ?>
                                <small class="field-error"><?= e($errors['city']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="notes">Additional Notes</label>
                            <input class="form-control" type="text" id="notes" name="notes"
                                   value="<?= e($old['notes']) ?>" placeholder="Landmark, preferred time...">
                        </div>
                    </div>

                    <div style="margin-top:24px;display:flex;gap:12px;flex-wrap:wrap;">
                        <button type="submit" class="btn btn-primary btn-lg">Place Order</button>
                        <a href="<?= url('cart.php') ?>" class="btn btn-ghost btn-lg">Back to Cart</a>
                    </div>

                    <p class="small muted" style="margin-top:16px;">
                        By placing an order you agree to our terms of service. We never share your details.
                    </p>
                </form>
            </div>

            <!-- ============ ORDER SUMMARY ============ -->
            <aside class="panel">
                <h2>Order Summary</h2>

                <div class="order-items-mini">
                    <?php foreach ($items as $item): ?>
                        <?php $p = $item['product']; ?>
                        <div class="order-mini-item">
                            <img src="<?= e(product_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>">
                            <div class="info">
                                <strong><?= e($p['name']) ?></strong>
                                <span><?= $item['qty'] ?> × <?= format_price($p['price']) ?></span>
                            </div>
                            <div class="price"><?= format_price($item['subtotal']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-line">
                    <span>Subtotal</span>
                    <span><?= format_price($subtotal) ?></span>
                </div>
                <div class="summary-line">
                    <span>Delivery</span>
                    <span>Free</span>
                </div>
                <div class="summary-total">
                    <span>Total</span>
                    <span class="amount"><?= format_price($subtotal) ?></span>
                </div>

                <p class="small muted" style="margin-top:16px;">
                    You will receive an order number (<strong>ORD-<?= date('Y') ?>-0001</strong>) after submitting.
                </p>
            </aside>

        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
