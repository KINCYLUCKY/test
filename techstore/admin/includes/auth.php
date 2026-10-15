<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin authentication helper
 * ---------------------------------------------------------------
 * Every admin page starts with:
 *   require_once __DIR__ . '/includes/auth.php';
 *   require_admin();
 * ---------------------------------------------------------------
 */

// This loads the session, helpers and the database connection
require_once __DIR__ . '/../../includes/functions.php';

/**
 * Send the visitor to the login page when they are not signed in.
 */
function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . url('admin/login.php'));
        exit;
    }
}

/**
 * Return the signed in admin row (id + name).
 */
function current_admin(): array
{
    return [
        'id'       => $_SESSION['admin_id'] ?? 0,
        'username' => $_SESSION['admin_username'] ?? 'Administrator',
        'email'    => $_SESSION['admin_email'] ?? '',
    ];
}

/**
 * Make sure an uploaded file is a safe image.
 * Returns [ok, error message, file extension].
 */
function validate_upload(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return [false, 'Invalid upload.', ''];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return [true, '', ''];               // no file chosen (optional field)
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, 'The upload failed. Please try again.', ''];
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return [false, 'Image is too large. Maximum size is 2 MB.', ''];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return [false, 'Invalid upload file.', ''];
    }

    // Check the REAL file type, not just the file name
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($file['tmp_name']);

    if (!isset($allowed[$mime])) {
        return [false, 'Invalid image type. Allowed: JPG, PNG, GIF, WEBP.', ''];
    }

    return [true, '', $allowed[$mime]];
}

/**
 * Save an uploaded image and return its file name (or null).
 */
function store_upload(array $file): ?string
{
    [$ok, $error, $ext] = validate_upload($file);

    if (!$ok || $ext === '') {
        return null;
    }

    $filename = 'product-' . bin2hex(random_bytes(8)) . '.' . $ext;

    if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
        return $filename;
    }
    return null;
}
