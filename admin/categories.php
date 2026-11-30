<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/catalog-admin.php';

$self   = url('admin/categories.php');
$editId = (int) get_int('edit', 0);

if (is_post()) {
    $backTo = $self . ($editId > 0 ? '?edit=' . $editId : '');
    admin_post_guard($backTo);
    $action = post_text('action', 10);

    /* ---------- Delete ---------- */
    if ($action === 'delete') {
        $id  = (int) post_int('id', 0);
        $cat = $id > 0 ? admin_get_category($id) : null;
        try {
            if ($cat === null) {
                flash_set('error', 'Category not found.');
            } else {
                $count = (int) (db_select_one('SELECT COUNT(*) AS c FROM products WHERE category_id = :id', ['id' => $id])['c'] ?? 0);
                if ($count > 0) {
                    flash_set('error', '“' . $cat['name'] . '” still has ' . $count . ' product' . ($count === 1 ? '' : 's') . '. Move or delete them first.');
                } else {
                    db_run('DELETE FROM categories WHERE id = :id', ['id' => $id]);
                    admin_delete_image_file((string) $cat['image']);
                    flash_set('success', '“' . $cat['name'] . '” was deleted.');
                }
            }
        } catch (Throwable $e) {
            error_log('[CATEGORY-DELETE] ' . $e->getMessage());
            flash_set('error', 'Could not delete the category. It may still be in use.');
        }
        redirect($self);
    }

    /* ---------- Add / edit ---------- */
    if ($action === 'save') {
        $id        = (int) post_int('id', 0);
        $name      = post_text('name', 80);
        $subtitle  = post_text('subtitle', 120);
        $sort      = max(0, min(9999, (int) post_int('sort_order', 0)));
        $active    = isset($_POST['is_active']);
        $removeImg = isset($_POST['remove_image']);
        $backTo    = $self . ($id > 0 ? '?edit=' . $id : '');
        $current   = $id > 0 ? admin_get_category($id) : null;

        $errors = [];
        if ($id > 0 && $current === null) {
            $errors[] = 'Category not found.';
        }
        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors[] = 'Please enter the category name.';
        } elseif (db_select_one('SELECT id FROM categories WHERE name = :n AND id <> :id', ['n' => $name, 'id' => $id]) !== null) {
            $errors[] = 'A category with this name already exists.';
        }

        if ($errors !== []) {
            $_SESSION['_old_category'] = ['name' => $name, 'subtitle' => $subtitle, 'sort_order' => (string) $sort, 'is_active' => $active ? '1' : ''];
            foreach ($errors as $msg) {
                flash_set('error', $msg);
            }
            redirect($backTo);
        }

        $stored = '';
        try {
            $currentImage = $current !== null ? (string) $current['image'] : '';
            $files        = admin_uploaded_files('image');
            $image        = $currentImage;
            $oldToDelete  = '';

            if ($files !== []) {
                $image = $stored = admin_store_image($files[0]);
                $oldToDelete = $currentImage;
            } elseif ($removeImg) {
                $image       = '';
                $oldToDelete = $currentImage;
            }

            if ($id > 0) {
                db_run('UPDATE categories SET name = :n, subtitle = :s, image = :i, sort_order = :o, is_active = :a WHERE id = :id',
                    ['n' => $name, 's' => $subtitle, 'i' => $image, 'o' => $sort, 'a' => $active ? 1 : 0, 'id' => $id]);
            } else {
                db_run('INSERT INTO categories (slug, name, subtitle, image, sort_order, is_active) VALUES (:slug, :n, :s, :i, :o, :a)',
                    ['slug' => admin_unique_category_slug($name), 'n' => $name, 's' => $subtitle, 'i' => $image, 'o' => $sort, 'a' => $active ? 1 : 0]);
            }
            if ($oldToDelete !== '') {
                admin_delete_image_file($oldToDelete);
            }
            flash_set('success', $id > 0 ? 'Category saved.' : '“' . $name . '” was added.');
            redirect($self);
        } catch (AdminUserError $e) {
            flash_set('error', $e->getMessage());
        } catch (Throwable $e) {
            if ($stored !== '') {
                admin_delete_image_file($stored);
            }
            error_log('[CATEGORY-SAVE] ' . $e->getMessage());
            flash_set('error', 'Could not save the category. Please try again.');
        }
        $_SESSION['_old_category'] = ['name' => $name, 'subtitle' => $subtitle, 'sort_order' => (string) $sort, 'is_active' => $active ? '1' : ''];
        redirect($backTo);
    }

    redirect($backTo);
}

/* ---------- Page (GET) ---------- */
$categories = admin_get_categories();
$editing    = $editId > 0 ? admin_get_category($editId) : null;

$f = [
    'name'       => (string) ($editing['name'] ?? ''),
    'subtitle'   => (string) ($editing['subtitle'] ?? ''),
    'sort_order' => (string) ($editing['sort_order'] ?? '0'),
    'is_active'  => ($editing === null || !empty($editing['is_active'])) ? '1' : '',
];
if (isset($_SESSION['_old_category']) && is_array($_SESSION['_old_category'])) {
    foreach ($f as $k => $_) {
        if (isset($_SESSION['_old_category'][$k]) && is_scalar($_SESSION['_old_category'][$k])) {
            $f[$k] = (string) $_SESSION['_old_category'][$k];
        }
    }
}
unset($_SESSION['_old_category']);

$pageTitle   = 'Manage Categories';
$adminActive = 'categories';
$extraCss    = ['css/admin-crud.css'];
$extraJs     = ['js/admin-crud.js'];
require_once INCLUDES_PATH . '/admin/header.php';
?>
<div class="admin-page-head">
    <p class="admin-page-desc">Group your products so customers can find them easily.</p>
</div>

<div class="admin-grid">
    <section class="admin-card" aria-labelledby="cat-list-heading">
        <h2 class="admin-card-title" id="cat-list-heading">All Categories</h2>
<?php if ($categories === []): ?>
        <p class="empty-state-text">No categories yet. Add your first one.</p>
<?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr><th scope="col">Image</th><th scope="col">Name</th><th scope="col">Description</th><th scope="col" class="num">Products</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
                </thead>
                <tbody>
<?php foreach ($categories as $cat):
    $count = (int) $cat['product_count'];
?>
                    <tr>
                        <td><span class="admin-thumb"><?= image_or_placeholder((string) $cat['image'], (string) $cat['name'], 'admin-thumb-img', '') ?></span></td>
                        <td><?= e($cat['name']) ?></td>
                        <td><?= e($cat['subtitle']) ?></td>
                        <td class="num"><?= $count ?></td>
                        <td><?= !empty($cat['is_active']) ? '<span class="status status-active">Shown</span>' : '<span class="status status-inactive">Hidden</span>' ?></td>
                        <td>
                            <div class="row-actions">
                                <a class="icon-btn" href="<?= e($self . '?edit=' . (int) $cat['id']) ?>" title="Edit" aria-label="Edit <?= e($cat['name']) ?>"><?= admin_icon('edit') ?></a>
                                <form class="inline-form" action="<?= e($self) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                    <button type="submit" class="icon-btn icon-btn-danger" aria-label="Delete <?= e($cat['name']) ?>"
<?php if ($count > 0): ?>
                                            disabled title="Has products: cannot delete"
<?php else: ?>
                                            title="Delete" data-confirm="Delete the category “<?= e($cat['name']) ?>”?"
<?php endif; ?>
                                    ><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php endif; ?>
    </section>

    <section class="admin-card" aria-labelledby="cat-form-heading">
        <h2 class="admin-card-title" id="cat-form-heading"><?= $editing !== null ? 'Edit Category' : 'Add Category' ?></h2>
        <form class="admin-form" action="<?= e($self . ($editing !== null ? '?edit=' . (int) $editing['id'] : '')) ?>" method="post" enctype="multipart/form-data" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editing !== null ? (int) $editing['id'] : 0 ?>">

            <div class="form-group">
                <label class="form-label" for="cat-name">Category Name <span class="required" aria-hidden="true">*</span></label>
                <input class="form-control" type="text" id="cat-name" name="name" value="<?= e($f['name']) ?>" required maxlength="80">
            </div>
            <div class="form-group">
                <label class="form-label" for="cat-sub">Short Description</label>
                <input class="form-control" type="text" id="cat-sub" name="subtitle" value="<?= e($f['subtitle']) ?>" maxlength="120">
                <p class="form-hint">Example: Self Inking / Rubber / Dater</p>
            </div>
            <div class="form-group">
                <label class="form-label" for="cat-sort">Display order</label>
                <input class="form-control" type="number" id="cat-sort" name="sort_order" value="<?= e($f['sort_order']) ?>" min="0" max="9999" step="1" inputmode="numeric">
                <p class="form-hint">Smaller numbers are shown first.</p>
            </div>
            <label class="check-field">
                <input type="checkbox" name="is_active" value="1"<?= $f['is_active'] === '1' ? ' checked' : '' ?>>
                Show on the website (hiding also hides its products)
            </label>

<?php if ($editing !== null && (string) $editing['image'] !== ''): ?>
            <div class="image-manager">
                <div class="image-tile">
                    <span class="image-tile-media"><?= image_or_placeholder((string) $editing['image'], (string) $editing['name'], 'admin-thumb-img', 'Current') ?></span>
                </div>
                <label class="check-field"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
            </div>
<?php endif; ?>

            <label class="upload-zone">
                <?= admin_icon('upload', 'icon-lg') ?>
                <span class="upload-zone-title"><?= ($editing !== null && (string) $editing['image'] !== '') ? 'Replace image' : 'Category image' ?></span>
                <span class="upload-zone-hint">JPG, PNG or WebP, up to 2 MB</span>
                <input class="visually-hidden" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-preview="#cat-preview">
            </label>
            <div class="upload-preview" id="cat-preview" aria-live="polite"></div>

            <button type="submit" class="btn btn-primary btn-block"><?= $editing !== null ? 'Save Category' : 'Add Category' ?></button>
<?php if ($editing !== null): ?>
            <a class="btn btn-outline btn-block" href="<?= e($self) ?>">Cancel</a>
<?php endif; ?>
        </form>
    </section>
</div>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>