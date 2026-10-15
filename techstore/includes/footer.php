<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Site footer
 * ---------------------------------------------------------------
 * Closes the <main> tag, prints the footer and loads JavaScript.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/functions.php';

$year = date('Y');
?>

</main><!-- /.site-main -->

<footer class="site-footer">
    <div class="container footer-grid">

        <!-- Brand + blurb -->
        <div class="footer-col">
            <a href="<?= url('index.php') ?>" class="brand brand-footer">
                <span class="brand-mark">T</span>
                <span class="brand-name">Tech<strong>Store</strong></span>
            </a>
            <p>Quality technology products at honest prices. Laptops, phones, accessories and more, delivered across Kenya.</p>
            <div class="social-links">
                <a href="#" aria-label="Facebook">Fb</a>
                <a href="#" aria-label="Twitter">X</a>
                <a href="#" aria-label="Instagram">Ig</a>
                <a href="#" aria-label="LinkedIn">In</a>
            </div>
        </div>

        <!-- Quick links -->
        <div class="footer-col">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li><a href="<?= url('products.php') ?>">Products</a></li>
                <li><a href="<?= url('index.php') ?>#categories">Categories</a></li>
                <li><a href="<?= url('about.php') ?>">About Us</a></li>
                <li><a href="<?= url('contact.php') ?>">Contact</a></li>
            </ul>
        </div>

        <!-- Categories (read from the database) -->
        <div class="footer-col">
            <h4>Shop By Category</h4>
            <ul>
                <?php
                try {
                    $footer_categories = array_slice(get_categories($pdo), 0, 5);
                } catch (PDOException $e) {
                    $footer_categories = [];
                }
                if (empty($footer_categories)): ?>
                    <li><a href="<?= url('products.php') ?>">All Products</a></li>
                <?php else: foreach ($footer_categories as $footer_cat): ?>
                    <li>
                        <a href="<?= url('products.php?category=' . (int) $footer_cat['id']) ?>">
                            <?= e($footer_cat['name']) ?>
                        </a>
                    </li>
                <?php endforeach; endif; ?>
            </ul>
        </div>

        <!-- Contact -->
        <div class="footer-col">
            <h4>Contact</h4>
            <ul class="footer-contact">
                <li>Kenyatta Avenue, Nairobi, Kenya</li>
                <li>+254 700 123 456</li>
                <li>support@techstore.co.ke</li>
                <li>Mon - Sat: 8:00 AM - 6:00 PM</li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <p>&copy; <?= $year ?> TechStore. All rights reserved. | Fictional demo website</p>
        </div>
    </div>
</footer>

<script src="<?= url('assets/js/script.js') ?>"></script>
</body>
</html>
