<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Site header
 * ---------------------------------------------------------------
 * Opens the HTML document and prints the navigation bar.
 * Set $page_title BEFORE including this file, e.g.:
 *   $page_title = 'Our Products';
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/functions.php';

$page_title = $page_title ?? 'TechStore';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TechStore - Quality technology products at affordable prices in Kenya.">
    <title><?= e($page_title) ?> | TechStore</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>

<?php require __DIR__ . '/navbar.php'; ?>

<main class="site-main">
