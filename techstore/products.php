<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Products catalogue page
 * ---------------------------------------------------------------
 * Features:
 *   - search:        products.php?search=laptop
 *   - category:      products.php?category=3
 *   - both combined: products.php?category=3&search=router
 *   - pagination:    products.php?page=2
 * ---------------------------------------------------------------
 */

// Load helpers first so we can validate input BEFORE any HTML output
require __DIR__ . '/includes/functions.php';

// ---------------------------------------------------------------
// 1. Read + sanitise the request values
// ---------------------------------------------------------------
$search = clean($_GET['search'] ?? '');
$cat_id = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$page   = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$per_page = 12;

// Make sure the requested category really exists (before output!)
if ($cat_id > 0 && !find_category($pdo, $cat_id)) {
    set_flash('warning', 'That category does not exist.');
    header('Location: ' . url('products.php'));
    exit;
}

$page_title = 'Our Products';
require __DIR__ . '/includes/header.php';

// ---------------------------------------------------------------
// 2. Load categories for the filter chips
// ---------------------------------------------------------------
$categories = get_categories($pdo);
$active_category = $cat_id > 0 ? find_category($pdo, $cat_id) : null;

// ---------------------------------------------------------------
// 3. Build the query with prepared statements (SQL injection safe)
// ---------------------------------------------------------------
$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    $like    = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($cat_id > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $cat_id;
}

$sql_where = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---------------------------------------------------------------
// 4. Count results (for pagination)
// ---------------------------------------------------------------
try {
    $count_sql = "SELECT COUNT(*) FROM products p
                  LEFT JOIN categories c ON c.id = p.category_id
                  $sql_where";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_products = (int) $stmt->fetchColumn();
} catch (PDOException $e) {
    $total_products = 0;
}

$total_pages = max(1, (int) ceil($total_products / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

// ---------------------------------------------------------------
// 5. Fetch the products for this page
// ---------------------------------------------------------------
try {
    $sql = "SELECT p.*, c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            $sql_where
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT $per_page OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
}

// Helper to keep the current filters when changing page
$qs = function (array $extra = []) use ($search, $cat_id, $page) {
    $args = array_filter([
        'search'   => $search,
        'category' => $cat_id ?: '',
        'page'     => $page,
    ], fn ($v) => $v !== '' && $v !== null);
    $args = array_merge($args, $extra);
    return http_build_query($args);
};
?>

<!-- ============ PAGE HEADER ============ -->
<section class="page-head">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= url('index.php') ?>">Home</a> <span>/</span>
            <span>Products</span>
            <?php if ($active_category): ?>
                <span>/</span> <span><?= e($active_category['name']) ?></span>
            <?php endif; ?>
        </div>
        <h1>Our Products</h1>
        <p>
            Browse the full TechStore catalogue.
            <?php if ($active_category): ?>
                Currently showing <strong><?= e($active_category['name']) ?></strong>.
            <?php else: ?>
                Search, filter by category and order in a few clicks.
            <?php endif; ?>
        </p>
    </div>
</section>

<section class="section">
    <div class="container">

        <!-- ============ SEARCH + FILTERS ============ -->
        <div class="filter-bar">
            <form class="search-box" action="<?= url('products.php') ?>" method="get">
                <?php if ($cat_id): ?>
                    <input type="hidden" name="category" value="<?= $cat_id ?>">
                <?php endif; ?>
                <input type="search" name="search" value="<?= e($search) ?>"
                       placeholder="Search by name, category or description...">
                <button type="submit" class="btn btn-primary">Search</button>
            </form>

            <div class="filter-chips">
                <a class="chip<?= (!$cat_id && !$search) ? ' active' : '' ?>"
                   href="<?= url('products.php') ?>">All</a>

                <?php foreach ($categories as $category): ?>
                    <a class="chip<?= $cat_id === (int) $category['id'] ? ' active' : '' ?>"
                       href="<?= url('products.php?category=' . (int) $category['id']) ?>">
                        <?= e($category['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <p class="results-meta">
            <?= $total_products ?> product<?= $total_products === 1 ? '' : 's' ?>
            <?php if ($search !== ''): ?> found for &ldquo;<?= e($search) ?>&rdquo;<?php endif; ?>
            <?php if ($active_category): ?> in <?= e($active_category['name']) ?><?php endif; ?>
        </p>

        <!-- ============ PRODUCT GRID ============ -->
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <div class="icon">🔍</div>
                <h3>No products found</h3>
                <p>Try a different search term or browse all categories.</p>
                <a href="<?= url('products.php') ?>" class="btn btn-primary" style="margin-top:14px;">Show All Products</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>

            <!-- ============ PAGINATION ============ -->
            <?php if ($total_pages > 1): ?>
                <nav style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:40px;">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-outline btn-sm" href="<?= url('products.php?' . $qs(['page' => $page - 1])) ?>">← Prev</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-outline' ?>"
                           href="<?= url('products.php?' . $qs(['page' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a class="btn btn-outline btn-sm" href="<?= url('products.php?' . $qs(['page' => $page + 1])) ?>">Next →</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
