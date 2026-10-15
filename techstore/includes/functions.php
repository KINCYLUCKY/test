<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Common helper functions
 * ---------------------------------------------------------------
 * Every page starts by including this file. It gives you:
 *   - a secure session
 *   - the database connection ($pdo)
 *   - escaping / formatting helpers
 *   - CSRF protection
 *   - shopping cart helpers
 *   - flash messages
 * ---------------------------------------------------------------
 */

// ---------------------------------------------------------------
// 1. Secure session start (only once)
// ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    // Make the session cookie safer (works on http://localhost too)
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------------------------------------------------------------
// 2. Load configuration + database connection
// ---------------------------------------------------------------
require_once __DIR__ . '/../config/database.php';

// ---------------------------------------------------------------
// 2b. Friendly error page instead of raw PHP errors
// ---------------------------------------------------------------
set_exception_handler(function ($exception) {
    // Log the real error for the developer, never show it to visitors
    error_log('TechStore error: ' . $exception->getMessage());

    if (!headers_sent()) {
        http_response_code(500);
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>Something went wrong | TechStore</title>'
        . '<style>body{font-family:Arial,Helvetica,sans-serif;background:#f6f8fb;color:#0f172a;'
        . 'display:grid;place-items:center;min-height:100vh;margin:0}'
        . '.\boxed{background:#fff;border:1px solid #e6eaf1;border-radius:14px;padding:40px;max-width:520px;text-align:center}'
        . 'h1{font-size:1.4rem}p{color:#475569;line-height:1.6}a{color:#2563eb;font-weight:600}</style></head><body>'
        . '<div class="box"><h1>Oops, something went wrong</h1>'
        . '<p>We could not complete that request. Please go back and try again.</p>'
        . '<p>If the problem continues, make sure MySQL is running and that you imported '
        . '<code>database/techstore.sql</code>.</p>'
        . '<p><a href="' . BASE_URL . '/index.php">Back to home</a></p></div></body></html>';
    exit;
});

// ---------------------------------------------------------------
// 3. Output escaping
// ---------------------------------------------------------------
/**
 * Escape text before printing it into HTML (prevents XSS).
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------
// 4. Formatting helpers
// ---------------------------------------------------------------
/**
 * Format a price in Kenyan Shillings: 85000 => "KSh 85,000"
 */
function format_price($amount): string
{
    return 'KSh ' . number_format((float) $amount, 0);
}

/**
 * Build the full URL for a page: url('products.php') => "/techstore/products.php"
 */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Build the URL of a product image and fall back to a placeholder.
 */
function product_image_url(?string $filename): string
{
    if ($filename !== null && $filename !== '' && is_file(UPLOAD_DIR . $filename)) {
        return url('assets/images/products/' . $filename);
    }
    return url('assets/images/products/placeholder.svg');
}

/**
 * Trimmed and safely cast a request value.
 */
function clean($value): string
{
    return trim((string) $value);
}

// ---------------------------------------------------------------
// 5. CSRF protection (Cross Site Request Forgery)
// ---------------------------------------------------------------
/**
 * Return the token for the current session (creating it if needed).
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Print a hidden input with the CSRF token (use inside every form).
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Stop the script if the submitted CSRF token is missing or wrong.
 */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('<h1>Session error</h1><p>Invalid or expired request. Please go back and try again.</p>');
    }
}

// ---------------------------------------------------------------
// 6. Flash messages (shown once on the next page load)
// ---------------------------------------------------------------
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Read and clear all pending flash messages.
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// ---------------------------------------------------------------
// 7. Small database helpers
// ---------------------------------------------------------------
/**
 * Fetch all categories ordered by name.
 */
function get_categories(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
}

/**
 * Fetch a single category row (or null).
 */
function find_category(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// ---------------------------------------------------------------
// 8. Shopping cart helpers (stored in the PHP session)
//    The cart works for guests - no login required.
// ---------------------------------------------------------------
function cart_items(PDO $pdo): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (empty($cart)) {
        return [];
    }

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.id IN ($placeholders)"
    );
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    $items = [];
    foreach ($products as $product) {
        $qty = (int) $cart[$product['id']];
        if ($qty < 1) {
            continue;
        }
        $items[] = [
            'product'  => $product,
            'qty'      => $qty,
            'subtotal' => $qty * (float) $product['price'],
        ];
    }
    return $items;
}

/**
 * Number of units in the cart (used for the navbar badge).
 */
function cart_count(): int
{
    $total = 0;
    foreach (($_SESSION['cart'] ?? []) as $qty) {
        $total += (int) $qty;
    }
    return $total;
}

/**
 * Sum of all cart line subtotals.
 */
function cart_subtotal(array $items): float
{
    $total = 0.0;
    foreach ($items as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}

/**
 * Add a product to the cart (returns [ok, message]).
 */
function add_to_cart(int $product_id, int $qty): array
{
    global $pdo;

    if ($qty < 1) {
        return [false, 'Please choose a valid quantity.'];
    }

    $stmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ?');
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        return [false, 'Product not found.'];
    }
    if ((int) $product['stock'] <= 0) {
        return [false, 'Sorry, "' . $product['name'] . '" is out of stock.'];
    }

    $inCart  = (int) ($_SESSION['cart'][$product_id] ?? 0);
    $newQty  = $inCart + $qty;

    if ($newQty > (int) $product['stock']) {
        return [false, 'Only ' . (int) $product['stock'] . ' unit(s) of "' . $product['name'] . '" are in stock.'];
    }

    $_SESSION['cart'][$product_id] = $newQty;
    return [true, '"' . $product['name'] . '" added to your cart.'];
}

/**
 * Set an exact quantity for a cart line (0 removes it).
 */
function update_cart_quantity(int $product_id, int $qty): array
{
    global $pdo;

    if ($qty <= 0) {
        unset($_SESSION['cart'][$product_id]);
        return [true, 'Item removed from your cart.'];
    }

    $stmt = $pdo->prepare('SELECT name, stock FROM products WHERE id = ?');
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        unset($_SESSION['cart'][$product_id]);
        return [false, 'Product not found.'];
    }
    if ($qty > (int) $product['stock']) {
        return [false, 'Only ' . (int) $product['stock'] . ' unit(s) of "' . $product['name'] . '" are in stock.'];
    }

    $_SESSION['cart'][$product_id] = $qty;
    return [true, 'Cart updated.'];
}

/**
 * Remove one line from the cart.
 */
function remove_from_cart(int $product_id): void
{
    unset($_SESSION['cart'][$product_id]);
}
