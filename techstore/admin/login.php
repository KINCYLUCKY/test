<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin login
 * ---------------------------------------------------------------
 * Passwords are stored hashed in the database and checked with
 * password_verify(). Plain text passwords are never stored.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';

// Already signed in? Go straight to the dashboard.
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . url('admin/dashboard.php'));
    exit;
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $login          = clean($_POST['login'] ?? '');      // username OR email
    $password       = (string) ($_POST['password'] ?? '');
    $valid_credentials = false;

    if ($login === '' || $password === '') {
        $error = 'Please enter your username/email and password.';
    } else {
        // Look the admin up with a prepared statement
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE email = ? OR username = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $valid_credentials = true;

            // Secure session handling
            session_regenerate_id(true);
            $_SESSION['admin_id']       = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_email']    = $admin['email'];

            header('Location: ' . url('admin/dashboard.php'));
            exit;
        }

        if (!$valid_credentials) {
            $error = 'Invalid login credentials. Please try again.';
            // Log the attempt for the developer (never show it to the user)
            error_log('Failed admin login attempt for: ' . $login);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login | TechStore</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body>

<div class="login-wrap">
    <div class="login-card">

        <a href="<?= url('index.php') ?>" class="admin-brand" style="justify-content:center;">
            <span class="brand-mark">T</span>
            <span class="brand-name">Tech<strong>Store</strong></span>
        </a>

        <h1>Admin Login</h1>
        <p class="sub">Sign in to manage products, orders and messages.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['logout'])): ?>
            <div class="alert alert-success">You have been logged out successfully.</div>
        <?php endif; ?>

        <form action="<?= url('admin/login.php') ?>" method="post" data-validate novalidate>
            <?= csrf_field() ?>

            <div class="form-group" style="margin-bottom:16px;">
                <label for="login">Username or Email</label>
                <input class="form-control" type="text" id="login" name="login"
                       value="<?= e($login) ?>" placeholder="admin" required autofocus>
            </div>

            <div class="form-group" style="margin-bottom:22px;">
                <label for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password"
                       placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
        </form>

        <div class="login-hint">
            <strong>Development credentials</strong><br>
            Username: <code>admin</code> · Password: <code>Admin@123</code><br>
            Change this password before deploying.
        </div>

        <p class="small muted" style="text-align:center;margin-top:18px;">
            <a href="<?= url('index.php') ?>">← Back to the website</a>
        </p>

    </div>
</div>

<script src="<?= url('assets/js/script.js') ?>"></script>
</body>
</html>
