<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin logout
 * ---------------------------------------------------------------
 * Destroys the admin session completely.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';

// Clear every session variable
$_SESSION = [];

// Delete the session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
}

session_destroy();

// Start a fresh session so the "logged out" message can be shown
session_start();
session_regenerate_id(true);

header('Location: ' . url('admin/login.php') . '?logout=1');
exit;
