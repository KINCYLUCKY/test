<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin: customer contact messages
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();

// ---------------------------------------------------------------
// Delete a message (POST only)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = clean($_POST['action'] ?? '');
    $id     = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = ?');
        $stmt->execute([$id]);
        set_flash($stmt->rowCount() > 0 ? 'success' : 'warning',
                  $stmt->rowCount() > 0 ? 'Message deleted.' : 'Message not found.');
    }

    header('Location: ' . url('admin/messages.php'));
    exit;
}

// ---------------------------------------------------------------
// Data
// ---------------------------------------------------------------
$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();

$view_id     = (int) ($_GET['id'] ?? 0);
$view_message = null;

if ($view_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM contact_messages WHERE id = ?');
    $stmt->execute([$view_id]);
    $view_message = $stmt->fetch() ?: null;
}

$admin_title = 'Messages';
$admin_page  = 'messages';
require __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Contact Messages</h1>
        <p><?= count($messages) ?> message<?= count($messages) === 1 ? '' : 's' ?> from the website contact form.</p>
    </div>
</div>

<?php if (empty($messages)): ?>
    <div class="empty-state">
        <div class="icon">✉️</div>
        <h3>No messages yet</h3>
        <p>Messages sent through the contact form will appear here.</p>
        <a href="<?= url('contact.php') ?>" class="btn btn-outline" target="_blank">Open Contact Page</a>
    </div>

<?php else: ?>

    <?php if ($view_message): ?>
        <!-- ============ READ ONE MESSAGE ============ -->
        <div class="message-card unread">
            <div class="message-head">
                <div>
                    <h3><?= e($view_message['subject']) ?></h3>
                    <div class="message-meta">
                        From <strong><?= e($view_message['name']) ?></strong>
                        &lt;<?= e($view_message['email']) ?>&gt;
                        <?php if (!empty($view_message['phone'])): ?>
                            · <?= e($view_message['phone']) ?>
                        <?php endif; ?>
                        · <?= date('d M Y, H:i', strtotime($view_message['created_at'])) ?>
                    </div>
                </div>
                <div class="row-actions">
                    <a href="<?= url('mailto:' . $view_message['email']) ?>" class="btn btn-primary btn-sm">Reply by Email</a>
                    <a href="<?= url('admin/messages.php') ?>" class="btn btn-ghost btn-sm">Close</a>
                </div>
            </div>
            <p class="message-body"><?= e($view_message['message']) ?></p>

            <form action="<?= url('admin/messages.php') ?>" method="post" style="margin-top:16px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $view_message['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"
                        data-confirm-click="Delete this message?">Delete Message</button>
            </form>
        </div>

        <h2 class="section-title" style="font-size:1.1rem;margin-top:34px;">All Messages</h2>
    <?php endif; ?>

    <!-- ============ MESSAGE LIST ============ -->
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>From</th>
                    <th>Subject</th>
                    <th>Received</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($messages as $m): ?>
                <tr>
                    <td>
                        <strong><?= e($m['name']) ?></strong><br>
                        <small class="muted"><?= e($m['email']) ?></small>
                    </td>
                    <td><?= e($m['subject']) ?></td>
                    <td><?= date('d M Y, H:i', strtotime($m['created_at'])) ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-outline btn-sm" href="<?= url('admin/messages.php?id=' . (int) $m['id']) ?>">Read</a>
                            <a class="btn btn-outline btn-sm" href="<?= url('mailto:' . $m['email']) ?>">Reply</a>
                            <form action="<?= url('admin/messages.php') ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm"
                                        data-confirm-click="Delete this message?">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
