<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Database & Application Configuration
 * ---------------------------------------------------------------
 * All database credentials live in THIS file only.
 * Never hard-code credentials anywhere else in the project.
 * ---------------------------------------------------------------
 */

// ---------------------------------------------------------------
// Application configuration
// ---------------------------------------------------------------

// URL where the project is installed inside htdocs (no trailing slash)
define('BASE_URL', '/techstore');

// Absolute path to the project root folder
define('ROOT_PATH', dirname(__DIR__));

// Where uploaded product images are stored (relative to project root)
define('UPLOAD_DIR', ROOT_PATH . '/assets/images/products/');

// Upload rules (used by the admin product form)
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB

// ---------------------------------------------------------------
// MySQL connection settings (XAMPP defaults)
// ---------------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'techstore_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // empty by default in XAMPP

// ---------------------------------------------------------------
// Create one shared PDO connection.
// Pages include includes/functions.php which loads this file,
// so the connection is available everywhere as $pdo.
// ---------------------------------------------------------------
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // show errors as exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // fetch rows as associative arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
    ]);
} catch (PDOException $e) {
    // Friendly database connection error (no raw credentials shown)
    http_response_code(500);
    exit(
        '<h1>Database connection error</h1>' .
        '<p>We could not connect to the database. Please make sure MySQL is running ' .
        'and that you imported <code>database/techstore.sql</code>.</p>'
    );
}
