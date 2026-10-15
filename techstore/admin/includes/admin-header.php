<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin layout header (sidebar + top bar)
 * ---------------------------------------------------------------
 * Expected variables:
 *   $admin_title - browser tab title
 *   $admin_page  - active sidebar key:
 *                  dashboard | products | categories | orders | messages
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/auth.php';

$admin       = current_admin();
$admin_title = $admin_title ?? 'Admin';
$admin_page  = $admin_page ?? 'dashboard';

// Small badge numbers for the sidebar
$order_pending  = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();
$msg_unread     = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();

$sidebar_items = [
    'dashboard'  => ['label' => 'Dashboard',  'icon' => '▦', 'href' => url('admin/dashboard.php'),  'badge' => 0],
    'products'   => ['label' => 'Products',   'icon' => '▣', 'href' => url('admin/products.php'),   'badge' => 0],
    'categories' => ['label' => 'Categories', 'icon' => '🗂', 'href' => url('admin/categories.php'), 'badge' => 0],
    'orders'     => ['label' => 'Orders',     'icon' => '☰', 'href' => url('admin/orders.php'),     'badge' => $order_pending],
    'messages'   => ['label' => 'Messages',   'icon' => '✉', 'href' => url('admin/messages.php'),   'badge' => $msg_unread],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($admin_title) ?> | TechStore Admin</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="admin-body">

<div class="admin-shell" id="adminShell">

    <!-- ============ SIDEBAR ============ -->
    <aside class="admin-sidebar" id="adminSidebar">
        <a href="<?= url('index.php') ?>" class="admin-brand">
            <span class="brand-mark">T</span>
            <span class="brand-name">Tech<strong>Store</strong></span>
        </a>

        <nav class="admin-nav">
            <?php foreach ($sidebar_items as $key => $item): ?>
                <a href="<?= $item['href'] ?>"
                   class="admin-nav-link<?= $admin_page === $key ? ' active' : '' ?>">
                    <span class="ico"><?= $item['icon'] ?></span>
                    <?= e($item['label']) ?>
                    <?php if ($item['badge'] > 0): ?>
                        <span class="nav-badge"><?= $item['badge'] > 99 ? '99+' : $item['badge'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>

            <div class="admin-nav-sep"></div>

            <a href="<?= url('index.php') ?>" class="admin-nav-link" target="_blank">
                <span class="ico">↗</span> View Website
            </a>
            <a href="<?= url('admin/logout.php') ?>" class="admin-nav-link danger"
               data-confirm-click="Sign out of the admin dashboard?">
                <span class="ico">⏻</span> Logout
            </a>
        </nav>

        <div class="admin-sidebar-foot">
            Signed in as<br><strong><?= e($admin['username']) ?></strong>
        </div>
    </aside>

    <!-- ============ MAIN AREA ============ -->
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="admin-burger" id="adminBurger" aria-label="Toggle sidebar">☰</button>
            <div class="admin-topbar-title"><?= e($admin_title) ?></div>
            <div class="admin-topbar-right">
                <a href="<?= url('index.php') ?>" class="btn btn-outline btn-sm" target="_blank">View Store</a>
                <span class="admin-avatar"><?= e(strtoupper(substr($admin['username'], 0, 1))) ?></span>
            </div>
        </header>

        <div class="admin-content">
