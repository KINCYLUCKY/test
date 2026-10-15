<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin: product list
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();

// Optional search box: admin/products.php?search=laptop
$search = clean($_GET['search'] ?? '');

if ($search !== '') {
    $like   = '%' . $search . '%';
    $stmt   = $pdo->prepare(
        'SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?
         ORDER BY p.created_at DESC, p.id DESC'
    );
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query(
        'SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         ORDER BY p.created_at DESC, p.id DESC'
    );
}

$products = $stmt->fetchAll();

$admin_title = 'Products';
$admin_page  = 'products';
require __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Products</h1>
        <p><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?> in the catalogue.</p>
    </div>
    <a href="<?= url('admin/add-product.php') ?>" class="btn btn-primary">+ Add Product</a>
</div>

<form class="filter-row" action="<?= url('admin/products.php') ?>" method="get">
    <input class="form-control" type="search" name="search" value="<?= e($search) ?>" placeholder="Search products...">
    <button class="btn btn-outline" type="submit">Search</button>
    <?php if ($search !== ''): ?>
        <a href="<?= url('admin/products.php') ?>" class="btn btn-ghost">Clear</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Added</th>
                <th style="text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($products)): ?>
            <tr>
                <td colspan="6">
                    <div class="empty-state" style="border:0;padding:40px 10px;">
                        <div class="icon">📦</div>
                        <h3>No products found</h3>
                        <p>Add your first product to see it on the public website.</p>
                        <a href="<?= url('admin/add-product.php') ?>" class="btn btn-primary">+ Add Product</a>
                    </div>
                </td>
            </tr>
        <?php else: foreach ($products as $p): ?>
            <tr>
                <td>
                    <div class="cell-product">
                        <img class="thumb-sm" src="<?= e(product_image_url($p['image'])) ?>" alt="">
                        <span>
                            <strong><?= e($p['name']) ?></strong>
                            <small>ID: <?= (int) $p['id'] ?></small>
                        </span>
                    </div>
                </td>
                <td><?= e($p['category_name'] ?? '—') ?></td>
                <td class="num"><?= format_price($p['price']) ?></td>
                <td>
                    <?php if ((int) $p['stock'] <= 0): ?>
                        <span class="pill pill-out">Out of stock</span>
                    <?php elseif ((int) $p['stock'] <= 3): ?>
                        <span class="pill pill-low"><?= (int) $p['stock'] ?> left</span>
                    <?php else: ?>
                        <span class="pill pill-ok"><?= (int) $p['stock'] ?> in stock</span>
                    <?php endif; ?>
                </td>
                <td><?= date('d M Y', strtotime($p['created_at'])) ?></td>
                <td>
                    <div class="row-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('product.php?id=' . (int) $p['id']) ?>" target="_blank">View</a>
                        <a class="btn btn-outline btn-sm" href="<?= url('admin/edit-product.php?id=' . (int) $p['id']) ?>">Edit</a>
                        <form action="<?= url('admin/delete-product.php') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"
                                    data-confirm-click="Delete <?= e($p['name']) ?>? This cannot be undone.">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
