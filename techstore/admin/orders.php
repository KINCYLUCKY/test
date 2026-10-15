<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin: orders list
 * ---------------------------------------------------------------
 * Filter: admin/orders.php?status=Pending
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();

$statuses = ['Pending', 'Processing', 'Shipped', 'Completed', 'Cancelled'];
$filter    = clean($_GET['status'] ?? '');

if (in_array($filter, $statuses, true)) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC');
    $stmt->execute([$filter]);
} else {
    $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC');
}

$orders = $stmt->fetchAll();

$admin_title = 'Orders';
$admin_page  = 'orders';
require __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Customer Orders</h1>
        <p><?= count($orders) ?> order<?= count($orders) === 1 ? '' : 's' ?><?= $filter !== '' ? ' with status "' . e($filter) . '"' : '' ?>.</p>
    </div>
</div>

<!-- Status filter -->
<div class="filter-row">
    <a class="chip<?= $filter === '' ? ' active' : '' ?>" href="<?= url('admin/orders.php') ?>">All</a>
    <?php foreach ($statuses as $status): ?>
        <a class="chip<?= $filter === $status ? ' active' : '' ?>"
           href="<?= url('admin/orders.php?status=' . urlencode($status)) ?>"><?= $status ?></a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Order Number</th>
                <th>Customer</th>
                <th>Delivery</th>
                <th>Items</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
                <th style="text-align:right;">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($orders)): ?>
            <tr>
                <td colspan="8">
                    <div class="empty-state" style="border:0;padding:40px 10px;">
                        <div class="icon">🧾</div>
                        <h3>No orders found</h3>
                        <p>Orders placed through the website will appear here.</p>
                    </div>
                </td>
            </tr>
        <?php else: foreach ($orders as $o):

            // Count the items of this order
            $count_stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_id = ?');
            $count_stmt->execute([(int) $o['id']]);
            $item_count = (int) $count_stmt->fetchColumn();
        ?>
            <tr>
                <td class="num"><?= e($o['order_number']) ?></td>
                <td>
                    <strong><?= e($o['customer_name']) ?></strong><br>
                    <small class="muted"><?= e($o['customer_email']) ?></small>
                </td>
                <td><?= e($o['city']) ?></td>
                <td class="num"><?= $item_count ?></td>
                <td class="num"><?= format_price($o['total_amount']) ?></td>
                <td><span class="pill pill-<?= strtolower($o['status']) ?>"><?= e($o['status']) ?></span></td>
                <td><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></td>
                <td>
                    <div class="row-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('admin/order-details.php?id=' . (int) $o['id']) ?>">View Details</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
