<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Order confirmation page
 * ---------------------------------------------------------------
 * Reads the order that was just placed from the session.
 * ---------------------------------------------------------------
 */
require __DIR__ . '/includes/functions.php';

$order = $_SESSION['last_order'] ?? null;

// Nothing to show (refreshed later, or visited directly)
if (!$order) {
    $page_title = 'Order Confirmation';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container">
            <div class="empty-state">
                <div class="icon">📦</div>
                <h3>No recent order found</h3>
                <p>Once you place an order, your confirmation will appear here.</p>
                <a class="btn btn-primary" style="margin-top:14px;" href="' . url('products.php') . '">Start Shopping</a>
            </div>
          </div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = 'Order Confirmed';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="success-wrap">

            <div class="success-icon">✓</div>
            <h1 style="font-size:clamp(1.6rem,4vw,2.2rem);">Thank you, <?= e($order['name']) ?>!</h1>
            <p style="color:var(--ink-soft);max-width:520px;margin-inline:auto;">
                Your order has been received and is being processed.
                A confirmation summary has been recorded for <strong><?= e($order['email']) ?></strong>.
            </p>

            <div class="order-number"><?= e($order['number']) ?></div>

            <div class="panel" style="text-align:left;">
                <div class="summary-line">
                    <span>Order number</span>
                    <strong><?= e($order['number']) ?></strong>
                </div>
                <div class="summary-line">
                    <span>Items ordered</span>
                    <strong><?= (int) $order['items'] ?></strong>
                </div>
                <div class="summary-line">
                    <span>Status</span>
                    <strong style="color:var(--warning);">Pending</strong>
                </div>
                <div class="summary-line">
                    <span>Estimated delivery</span>
                    <strong>1 – 3 working days</strong>
                </div>
                <div class="summary-total">
                    <span>Total Paid</span>
                    <span class="amount"><?= format_price($order['total']) ?></span>
                </div>
            </div>

            <div class="alert alert-info" style="margin-top:22px;text-align:left;">
                <strong>What happens next?</strong><br>
                Our team will call you to confirm the delivery details, then dispatch your order.
                Keep your order number safe — you may need it when you contact us.
            </div>

            <div class="success-actions">
                <a href="<?= url('products.php') ?>" class="btn btn-primary">Continue Shopping</a>
                <a href="<?= url('index.php') ?>" class="btn btn-outline">Back to Home</a>
                <a href="<?= url('contact.php') ?>" class="btn btn-ghost">Contact Support</a>
            </div>

        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
