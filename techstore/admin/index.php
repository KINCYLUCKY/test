<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin entry point
 * ---------------------------------------------------------------
 * Just sends the visitor to the dashboard (or to the login page).
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . url('admin/dashboard.php'));
} else {
    header('Location: ' . url('admin/login.php'));
}
exit;
