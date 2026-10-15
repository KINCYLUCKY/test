<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Navigation bar
 * ---------------------------------------------------------------
 * Includes: logo, main links, search box, cart icon,
 * mobile menu toggle and flash notifications.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/functions.php';

// Work out which link should look "active"
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? '');
$cart_items_count = cart_count();
$nav_search = clean($_GET['search'] ?? '');

// Helper: echo "active" for the current page
$isActive = function (string $page) use ($current_page): string {
    return $current_page === $page ? ' active' : '';
};
?>

<header class="site-header" id="siteHeader">
    <div class="container nav-inner">

        <!-- Logo / brand -->
        <a href="<?= url('index.php') ?>" class="brand">
            <span class="brand-mark">T</span>
            <span class="brand-name">Tech<strong>Store</strong></span>
        </a>

        <!-- Desktop navigation -->
        <nav class="main-nav" id="mainNav">
            <a href="<?= url('index.php') ?>" class="nav-link<?= $isActive('index.php') ?>">Home</a>
            <a href="<?= url('products.php') ?>" class="nav-link<?= $isActive('products.php') ?><?= $isActive('product.php') ?>">Products</a>
            <a href="<?= url('index.php') ?>#categories" class="nav-link">Categories</a>
            <a href="<?= url('about.php') ?>" class="nav-link<?= $isActive('about.php') ?>">About Us</a>
            <a href="<?= url('contact.php') ?>" class="nav-link<?= $isActive('contact.php') ?>">Contact</a>
        </nav>

        <!-- Search + cart -->
        <div class="nav-actions">
            <form class="nav-search" action="<?= url('products.php') ?>" method="get" role="search">
                <input type="search" name="search" value="<?= e($nav_search) ?>" placeholder="Search products..." aria-label="Search products">
                <button type="submit" aria-label="Search">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                </button>
            </form>

            <a href="<?= url('cart.php') ?>" class="cart-btn" aria-label="Shopping cart">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>
                    <path d="M2 3h3l2.6 12.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L21 7H6"/>
                </svg>
                <span class="cart-count"><?= $cart_items_count ?></span>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <!-- Small search box that appears inside the mobile menu -->
    <div class="mobile-search">
        <form action="<?= url('products.php') ?>" method="get" role="search">
            <input type="search" name="search" value="<?= e($nav_search) ?>" placeholder="Search products...">
            <button type="submit">Search</button>
        </form>
    </div>
</header>

<!-- Flash notifications (added by PHP, shown once, hidden by JS) -->
<?php $flashes = get_flashes(); ?>
<?php if (!empty($flashes)): ?>
    <div class="toast-stack" id="toastStack">
        <?php foreach ($flashes as $flash): ?>
            <div class="toast toast-<?= e($flash['type']) ?>">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="toast-close" aria-label="Close">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
