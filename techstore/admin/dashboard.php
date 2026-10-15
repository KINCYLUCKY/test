<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin dashboard (statistics)
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();

// ---------------------------------------------------------------
// Statistics
// ---------------------------------------------------------------
$stats = [
    'products'  => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders'    => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending'   => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn(),
    'completed' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Completed'")->fetchColumn(),
    'customers' => (int) $pdo->query('SELECT COUNT(DISTINCT customer_email) FROM orders')->fetchColumn(),
    'revenue'   => (float) $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status <> 'Cancelled'")->fetchColumn(),
    'messages'  => (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn(),
    'low_stock' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 3')->fetchColumn(),
];

// ---------------------------------------------------------------
// Recent activity
// ---------------------------------------------------------------
$recent_orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll();

$low_stock_products = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.stock <= 3
     ORDER BY p.stock ASC
     LIMIT 6'
)->fetchAll();

$latest_messages = $pdo->query(
    'SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 4'
)->fetchAll();

$admin_title = 'Dashboard';
$admin_page  = 'dashboard';
require __DIR__ . '/includes/admin-header.php';
?>

<!-- ============ STATS ============ -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-ico">▣</div>
        <div class="stat-value"><?= $stats['products'] ?></div>
        <div class="stat-label">Total Products</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-ico">☰</div>
        <div class="stat-value"><?= $stats['orders'] ?></div>
        <div class="stat-label">Total Orders</div>
    </div>
    <div class="stat-card amber">
        <div class="stat-ico">◷</div>
        <div class="stat-value"><?= $stats['pending'] ?></div>
        <div class="stat-label">Pending Orders</div>
    </div>
    <div class="stat-card green">
        <div class="stat-ico">✓</div>
        <div class="stat-value"><?= $stats['completed'] ?></div>
        <div class="stat-label">Completed Orders</div>
    </div>
    <div class="stat-card red">
        <div class="stat-ico">☺</div>
        <div class="stat-value"><?= $stats['customers'] ?></div>
        <div class="stat-label">Total Customers</div>
    </div>
</div>

<!-- Extra summary row -->
<div class="stat-grid" style="grid-template-columns:repeat(3,1fr);">
    <div class="stat-card green">
        <div class="stat-ico">₭</div>
        <div class="stat-value"><?= format_price($stats['revenue']) ?></div>
        <div class="stat-label">Revenue (excluding cancelled)</div>
    </div>
    <div class="stat-card">
        <div class="stat-ico">✉</div>
        <div class="stat-value"><?= $stats['messages'] ?></div>
        <div class="stat-label">Customer Messages</div>
    </div>
    <div class="stat-card amber">
        <div class="stat-ico">⚠</div>
        <div class="stat-value"><?= $stats['low_stock'] ?></div>
        <div class="stat-label">Low / Out of Stock Items</div>
    </div>
</div>

<!-- ============ RECENT ORDERS + LOW STOCK ============ -->
<div class="admin-grid">

    <div class="table-wrap">
        <div class="panel-head">
            <h2>Recent Orders</h2>
            <a href="<?= url('admin/orders.php') ?>" class="btn btn-outline btn-sm">View all</a>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($recent_orders)): ?>
                <tr><td colspan="6" class="muted">No orders yet.</td></tr>
            <?php else: foreach ($recent_orders as $order): ?>
                <tr>
                    <td class="num"><?= e($order['order_number']) ?></td>
                    <td>
                        <strong><?= e($order['customer_name']) ?></strong><br>
                        <small class="muted"><?= e($order['customer_email']) ?></small>
                    </td>
                    <td class="num"><?= format_price($order['total_amount']) ?></td>
                    <td><span class="pill pill-<?= strtolower($order['status']) ?>"><?= e($order['status']) ?></span></td>
                    <td><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                    <td class="row-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('admin/order-details.php?id=' . (int) $order['id']) ?>">View</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div>
        <div class="table-wrap">
            <div class="panel-head"><h2>Low Stock</h2></div>
            <table class="data-table" style="min-width:0;">
                <tbody>
                <?php if (empty($low_stock_products)): ?>
                    <tr><td class="muted">All products are well stocked. 🎉</td></tr>
                <?php else: foreach ($low_stock_products as $p): ?>
                    <tr>
                        <td>
                            <div class="cell-product">
                                <img class="thumb-sm" src="<?= e(product_image_url($p['image'])) ?>" alt="">
                                <span>
                                    <strong><?= e($p['name']) ?></strong>
                                    <small><?= e($p['category_name'] ?? 'No category') ?></small>
                                </span>
                            </div>
                        </td>
                        <td class="num">
                            <?php if ((int) $p['stock'] <= 0): ?>
                                <span class="pill pill-out">Out</span>
                            <?php else: ?>
                                <span class="pill pill-low"><?= (int) $p['stock'] ?> left</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-wrap">
            <div class="panel-head">
                <h2>Latest Messages</h2>
                <a href="<?= url('admin/messages.php') ?>" class="btn btn-outline btn-sm">View all</a>
            </div>
            <table class="data-table" style="min-width:0;">
                <tbody>
                <?php if (empty($latest_messages)): ?>
                    <tr><td class="muted">No messages yet.</td></tr>
                <?php else: foreach ($latest_messages as $m): ?>
                    <tr>
                        <td>
                            <strong><?= e($m['name']) ?></strong> — <?= e($m['subject']) ?><br>
                            <small class="muted"><?= date('d M Y', strtotime($m['created_at'])) ?></small>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
