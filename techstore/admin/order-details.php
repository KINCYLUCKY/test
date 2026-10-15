<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin: single order + status update
 * ---------------------------------------------------------------
 * URL: admin/order-details.php?id=1
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();

$order_id = (int) ($_GET['id'] ?? ($_POST['order_id'] ?? 0));
$valid_statuses = ['Pending', 'Processing', 'Shipped', 'Completed', 'Cancelled'];

// ---------------------------------------------------------------
// 1. Update the status
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $status = clean($_POST['status'] ?? '');

    if (!in_array($status, $valid_statuses, true)) {
        set_flash('error', 'Invalid order status.');
    } else {
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $order_id]);
        set_flash($stmt->rowCount() > 0 ? 'success' : 'warning',
                  $stmt->rowCount() > 0 ? 'Order status updated to "' . $status . '".'
                                        : 'Order not found.');
    }

    header('Location: ' . url('admin/order-details.php?id=' . $order_id));
    exit;
}

// ---------------------------------------------------------------
// 2. Load the order + its items
// ---------------------------------------------------------------
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found. It may have been removed.');
    header('Location: ' . url('admin/orders.php'));
    exit;
}

$item_stmt = $pdo->prepare(
    'SELECT oi.*, p.name AS product_name, p.image AS product_image
     FROM order_items oi
     LEFT JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC'
);
$item_stmt->execute([$order_id]);
$items = $item_stmt->fetchAll();

$admin_title = 'Order ' . $order['order_number'];
$admin_page  = 'orders';
require __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1><?= e($order['order_number']) ?></h1>
        <p>Placed on <?= date('d F Y, H:i', strtotime($order['created_at'])) ?></p>
    </div>
    <a href="<?= url('admin/orders.php') ?>" class="btn btn-outline">← Back to Orders</a>
</div>

<div class="admin-grid">

    <!-- ============ ORDER ITEMS ============ -->
    <div class="table-wrap">
        <div class="panel-head"><h2>Ordered Products</h2></div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Unit Price</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="4" class="muted">No items recorded for this order.</td></tr>
            <?php else: foreach ($items as $item): ?>
                <tr>
                    <td>
                        <div class="cell-product">
                            <img class="thumb-sm" src="<?= e(product_image_url($item['product_image'])) ?>" alt="">
                            <span>
                                <strong><?= e($item['product_name'] ?? 'Product removed') ?></strong>
                                <?php if ($item['product_id'] === null): ?>
                                    <small class="muted">This product was deleted from the catalogue</small>
                                <?php else: ?>
                                    <small>ID: <?= (int) $item['product_id'] ?></small>
                                <?php endif; ?>
                            </span>
                        </div>
                    </td>
                    <td class="num"><?= format_price($item['price']) ?></td>
                    <td class="num"><?= (int) $item['quantity'] ?></td>
                    <td class="num"><?= format_price($item['subtotal']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right;font-weight:700;">Total</td>
                    <td class="num" style="color:var(--accent);"><?= format_price($order['total_amount']) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- ============ CUSTOMER + STATUS ============ -->
    <div>
        <div class="form-panel">
            <h2>Customer Details</h2>
            <div class="summary-line"><span>Name</span><strong><?= e($order['customer_name']) ?></strong></div>
            <div class="summary-line"><span>Email</span><strong><?= e($order['customer_email']) ?></strong></div>
            <div class="summary-line"><span>Phone</span><strong><?= e($order['customer_phone']) ?></strong></div>
            <div class="summary-line"><span>City</span><strong><?= e($order['city']) ?></strong></div>
            <div class="summary-line"><span>Address</span><strong style="text-align:right;"><?= e($order['delivery_address']) ?></strong></div>
            <div class="summary-line"><span>Notes</span><strong style="text-align:right;"><?= e($order['notes'] !== '' && $order['notes'] !== null ? $order['notes'] : '—') ?></strong></div>
        </div>

        <div class="form-panel">
            <h2>Order Status</h2>

            <p>
                Current status:
                <span class="pill pill-<?= strtolower($order['status']) ?>"><?= e($order['status']) ?></span>
            </p>

            <form action="<?= url('admin/order-details.php') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order_id ?>">

                <div class="form-group" style="margin-bottom:16px;">
                    <label for="status">Update status</label>
                    <select class="form-control" id="status" name="status">
                        <?php foreach ($valid_statuses as $status): ?>
                            <option value="<?= $status ?>" <?= $order['status'] === $status ? 'selected' : '' ?>>
                                <?= $status ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Save Status</button>
            </form>
        </div>
    </div>

</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
