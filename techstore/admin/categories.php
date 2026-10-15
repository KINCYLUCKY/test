<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Admin: manage categories
 * ---------------------------------------------------------------
 * Add, edit and delete product categories on one page.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();

$errors = [];
$editing = null;

// ---------------------------------------------------------------
// 1. Handle POST actions (before any output)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = clean($_POST['action'] ?? '');
    $id     = (int) ($_POST['id'] ?? 0);
    $name   = clean($_POST['name'] ?? '');
    $desc   = clean($_POST['description'] ?? '');

    if ($action === 'add' || $action === 'update') {
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Please enter a category name (at least 2 characters).';
        }

        // The name must be unique
        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? AND id <> ?');
            $stmt->execute([$name, $action === 'update' ? $id : 0]);
            if ($stmt->fetch()) {
                $errors['name'] = 'A category with that name already exists.';
            }
        }

        if (empty($errors)) {
            if ($action === 'add') {
                $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)')
                    ->execute([$name, $desc]);
                set_flash('success', 'Category "' . $name . '" created.');
            } else {
                $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?')
                    ->execute([$name, $desc, $id]);
                set_flash('success', 'Category "' . $name . '" updated.');
            }
            header('Location: ' . url('admin/categories.php'));
            exit;
        }

        // Something went wrong - rebuild the form values
        $editing = ['id' => $action === 'update' ? $id : 0, 'name' => $name, 'description' => $desc];
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('SELECT name FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            set_flash('warning', 'That category no longer exists.');
        } else {
            // Products keep existing - their category simply becomes NULL
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            set_flash('success', 'Category "' . $row['name'] . '" deleted. Its products are now uncategorised.');
        }
        header('Location: ' . url('admin/categories.php'));
        exit;
    }
}

// ---------------------------------------------------------------
// 2. Data for the page
// ---------------------------------------------------------------
$edit_id = (int) ($_GET['edit'] ?? 0);

if (!$editing && $edit_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$edit_id]);
    $editing = $stmt->fetch() ?: null;
}

$categories = $pdo->query(
    'SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name, c.description, c.created_at
     ORDER BY c.name ASC'
)->fetchAll();

$admin_title = 'Categories';
$admin_page  = 'categories';
require __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Categories</h1>
        <p>Organise the catalogue into shop departments.</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $message): ?>
            <div><?= e($message) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="admin-grid">

    <!-- ============ ADD / EDIT FORM ============ -->
    <div class="table-wrap">
        <div class="panel-head">
            <h2><?= $editing ? 'Edit Category' : 'All Categories' ?></h2>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Products</th>
                    <th>Created</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($categories)): ?>
                <tr><td colspan="5" class="muted">No categories yet — add one on the right.</td></tr>
            <?php else: foreach ($categories as $c): ?>
                <tr>
                    <td><strong><?= e($c['name']) ?></strong></td>
                    <td class="muted"><?= e($c['description'] ?? '—') ?></td>
                    <td class="num"><?= (int) $c['product_count'] ?></td>
                    <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-outline btn-sm"
                               href="<?= url('admin/categories.php?edit=' . (int) $c['id']) ?>">Edit</a>
                            <form action="<?= url('admin/categories.php') ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm"
                                        data-confirm-click="Delete the category <?= e($c['name']) ?>?">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ============ FORM PANEL ============ -->
    <div class="form-panel">
        <h2><?= $editing ? 'Edit Category' : 'Add New Category' ?></h2>

        <form action="<?= url('admin/categories.php') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
            <?php if ($editing): ?>
                <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
            <?php endif; ?>

            <div class="form-group" style="margin-bottom:16px;">
                <label for="cat-name">Category Name <span class="req">*</span></label>
                <input class="form-control" type="text" id="cat-name" name="name"
                       value="<?= e($editing['name'] ?? '') ?>" placeholder="e.g. Laptops" required>
                <?php if (!empty($errors['name'])): ?>
                    <small class="field-error"><?= e($errors['name']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group" style="margin-bottom:20px;">
                <label for="cat-desc">Description</label>
                <textarea class="form-control" id="cat-desc" name="description" rows="4"
                          placeholder="Short description of this department"><?= e($editing['description'] ?? '') ?></textarea>
            </div>

            <div class="panel-actions" style="margin-top:0;">
                <button type="submit" class="btn btn-primary btn-block">
                    <?= $editing ? 'Save Changes' : 'Add Category' ?>
                </button>
                <?php if ($editing): ?>
                    <a href="<?= url('admin/categories.php') ?>" class="btn btn-ghost btn-block">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>
