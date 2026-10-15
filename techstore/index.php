<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Home page
 * ---------------------------------------------------------------
 * Shows: hero, popular products, categories, "Why choose us"
 * ---------------------------------------------------------------
 */
$page_title = 'Home';
require __DIR__ . '/includes/header.php';

// ---------------------------------------------------------------
// Popular products (latest 8 in the catalogue)
// ---------------------------------------------------------------
try {
    $stmt = $pdo->query(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         ORDER BY p.id ASC
         LIMIT 8"
    );
    $popular_products = $stmt->fetchAll();
} catch (PDOException $e) {
    $popular_products = [];
}

// ---------------------------------------------------------------
// Categories with a product counter
// ---------------------------------------------------------------
try {
    $stmt = $pdo->query(
        "SELECT c.*, COUNT(p.id) AS product_count
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.id
         GROUP BY c.id, c.name, c.description, c.created_at
         ORDER BY c.name ASC"
    );
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Small icon per category
$category_icons = [
    'Laptops'     => '💻',
    'Smartphones' => '📱',
    'Tablets'     => '▭',
    'Accessories' => '⌨',
    'Networking'  => '📡',
    'Printers'    => '🖨',
    'Storage'     => '💾',
    'Monitors'    => '🖥',
];
?>

<!-- ============ HERO ============ -->
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-content">
            <span class="hero-badge">● Trusted technology shop in Kenya</span>
            <h1>Quality Technology. <span>Simple Shopping.</span></h1>
            <p>
                Laptops, smartphones, tablets, accessories and networking gear —
                carefully selected, fairly priced and delivered to your doorstep.
            </p>
            <div class="hero-actions">
                <a href="<?= url('products.php') ?>" class="btn btn-primary btn-lg">Shop Products</a>
                <a href="<?= url('about.php') ?>" class="btn btn-outline btn-lg">Learn More</a>
            </div>
            <div class="hero-stats">
                <div><strong><?= count($popular_products) ?>+</strong><span>Products available</span></div>
                <div><strong><?= count($categories) ?>+</strong><span>Categories</span></div>
                <div><strong>24/7</strong><span>Online ordering</span></div>
            </div>
        </div>

        <!-- Decorative, purely CSS dashboard illustration -->
        <div class="hero-visual" aria-hidden="true">
            <div class="hero-screen">
                <div class="dots"><i></i><i></i><i></i></div>
                <div class="bar accent"></div>
                <div class="bar"></div>
                <div class="bar short"></div>
                <div class="bar"></div>
                <div class="bar short"></div>
            </div>
            <div class="hero-card hc-1"><strong>KSh 1,500</strong>Wireless Mouse</div>
            <div class="hero-card hc-2"><strong>Free delivery</strong>Orders over KSh 10,000</div>
        </div>
    </div>
</section>

<!-- ============ POPULAR PRODUCTS ============ -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Popular Products</h2>
                <p class="section-sub">Hand-picked best sellers our customers love.</p>
            </div>
            <a href="<?= url('products.php') ?>" class="btn btn-outline">View All Products</a>
        </div>

        <?php if (empty($popular_products)): ?>
            <div class="empty-state">
                <div class="icon">📦</div>
                <h3>No products yet</h3>
                <p>Products will appear here once they are added in the admin dashboard.</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($popular_products as $product): ?>
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============ CATEGORIES ============ -->
<section class="section section-alt" id="categories">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">Shop By Category</h2>
                <p class="section-sub">Find exactly what you are looking for, faster.</p>
            </div>
        </div>

        <?php if (empty($categories)): ?>
            <div class="empty-state">
                <div class="icon">🗂</div>
                <h3>No categories yet</h3>
                <p>Add categories from the admin dashboard.</p>
            </div>
        <?php else: ?>
            <div class="category-grid">
                <?php foreach ($categories as $category): ?>
                    <a class="category-card" href="<?= url('products.php?category=' . (int) $category['id']) ?>">
                        <div class="category-emoji"><?= $category_icons[$category['name']] ?? '⬢' ?></div>
                        <h3><?= e($category['name']) ?></h3>
                        <span><?= (int) $category['product_count'] ?> product<?= (int) $category['product_count'] === 1 ? '' : 's' ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============ WHY CHOOSE US ============ -->
<section class="section">
    <div class="container">
        <div class="text-center">
            <h2 class="section-title">Why Choose Us?</h2>
            <p class="section-sub" style="margin-inline:auto;">Four simple reasons thousands of customers shop with TechStore.</p>
        </div>

        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon">✔</div>
                <h3>Quality Products</h3>
                <p>Every item is tested and sourced from trusted suppliers, so you only get reliable technology.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">₭</div>
                <h3>Affordable Prices</h3>
                <p>Honest, competitive pricing in Kenyan Shillings with regular deals and bundle discounts.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">☏</div>
                <h3>Reliable Support</h3>
                <p>Real people ready to help before, during and after your purchase — by phone, email or chat.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🚚</div>
                <h3>Fast Delivery</h3>
                <p>Same-day dispatch within Nairobi and 1–3 days countrywide, carefully packed and tracked.</p>
            </div>
        </div>
    </div>
</section>

<!-- ============ CTA ============ -->
<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2>Ready to upgrade your technology?</h2>
                <p>Browse the full catalogue and order in a few clicks.</p>
            </div>
            <a href="<?= url('products.php') ?>" class="btn btn-lg">Shop Now</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
