<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/catalog-admin.php';

const GALLERY_MAX = 60;

$self   = url('admin/gallery.php');
$editId = (int) get_int('edit', 0);

/** Friendly message for the "description column missing" case. */
$dbFail = static function (Throwable $e): void {
    error_log('[GALLERY] ' . $e->getMessage());
    flash_set('error', str_contains($e->getMessage(), 'description')
        ? 'The gallery table needs the migration (add the description column). See the instructions.'
        : 'Something went wrong. Please try again.');
};

if (is_post()) {
    $back = $self . ($editId > 0 ? '?edit=' . $editId : '');
    admin_post_guard($back);
    $action = post_text('action', 8);
    $title  = post_text('title', 100);
    $desc   = post_text('description', 255);

    try {
        if ($action === 'add') {
            $files = admin_uploaded_files('photos');
            $count = (int) (db_select_one('SELECT COUNT(*) AS c FROM gallery')['c'] ?? 0);
            if ($files === []) {
                flash_set('error', 'Please choose at least one photo.');
            } elseif ($count + count($files) > GALLERY_MAX) {
                flash_set('error', 'The gallery can hold up to ' . GALLERY_MAX . ' photos.');
            } else {
                $stored = [];
                try {
                    foreach ($files as $file) {
                        $stored[] = admin_store_image($file, 'gallery');
                    }
                    db()->beginTransaction();
                    $order = (int) (db_select_one('SELECT COALESCE(MAX(sort_order), 0) AS m FROM gallery')['m'] ?? 0);
                    foreach ($stored as $path) {
                        db_run('INSERT INTO gallery (title, description, image, sort_order) VALUES (:t, :d, :i, :o)', ['t' => $title, 'd' => $desc, 'i' => $path, 'o' => ++$order]);
                    }
                    db()->commit();
                    flash_set('success', count($stored) === 1 ? 'Photo added.' : count($stored) . ' photos added.');
                } catch (Throwable $e) {
                    admin_rollback();
                    array_map('admin_delete_image_file', $stored);
                    throw $e;
                }
            }
        } elseif ($action === 'save') {
            $id  = (int) post_int('id', 0);
            $row = $id > 0 ? db_select_one('SELECT id, image FROM gallery WHERE id = :id', ['id' => $id]) : null;
            if ($row === null) {
                flash_set('error', 'Photo not found.');
            } else {
                $new   = admin_uploaded_files('image');
                $path  = $new !== [] ? admin_store_image($new[0], 'gallery') : (string) $row['image'];
                try {
                    db_run('UPDATE gallery SET title = :t, description = :d, image = :i, is_active = :a WHERE id = :id',
                        ['t' => $title, 'd' => $desc, 'i' => $path, 'a' => isset($_POST['is_active']) ? 1 : 0, 'id' => $id]);
                } catch (Throwable $e) {
                    if ($path !== (string) $row['image']) {
                        admin_delete_image_file($path);
                    }
                    throw $e;
                }
                if ($path !== (string) $row['image']) {
                    admin_delete_image_file((string) $row['image']);
                }
                flash_set('success', 'Photo saved.');
                redirect($self);
            }
        } elseif ($action === 'move') {
            $id  = (int) post_int('id', 0);
            $dir = post_text('dir', 5) === 'up' ? -1 : 1;
            $ids = array_map('intval', array_column(db_select_all('SELECT id FROM gallery ORDER BY sort_order, id'), 'id'));
            $pos = array_search($id, $ids, true);
            if ($pos !== false && isset($ids[$pos + $dir])) {
                [$ids[$pos], $ids[$pos + $dir]] = [$ids[$pos + $dir], $ids[$pos]];
                db()->beginTransaction();
                foreach ($ids as $i => $gid) {
                    db_run('UPDATE gallery SET sort_order = :o WHERE id = :id', ['o' => $i + 1, 'id' => $gid]);
                }
                db()->commit();
            }
        } elseif ($action === 'delete') {
            $id  = (int) post_int('id', 0);
            $row = $id > 0 ? db_select_one('SELECT image FROM gallery WHERE id = :id', ['id' => $id]) : null;
            if ($row === null) {
                flash_set('error', 'Photo not found.');
            } else {
                db_run('DELETE FROM gallery WHERE id = :id', ['id' => $id]);
                admin_delete_image_file((string) $row['image']);
                flash_set('success', 'Photo deleted.');
            }
        }
    } catch (AdminUserError $e) {
        admin_rollback();
        flash_set('error', $e->getMessage());
    } catch (Throwable $e) {
        admin_rollback();
        $dbFail($e);
    }
    redirect($back);
}

/* ---------- Page (GET) ---------- */
$photos  = [];
$dbError = false;
try {
    $photos = db_select_all('SELECT id, title, description, image, sort_order, is_active FROM gallery ORDER BY sort_order, id');
} catch (Throwable $e) {
    error_log('[GALLERY] ' . $e->getMessage());
    $dbError = true;
}
$editing = null;
foreach ($photos as $p) {
    if ((int) $p['id'] === $editId) {
        $editing = $p;
    }
}
$last = count($photos) - 1;

$pageTitle   = 'Gallery';
$adminActive = 'gallery';
$extraCss    = ['css/admin-crud.css', 'css/admin-gallery.css'];
$extraJs     = ['js/admin-crud.js'];
require_once INCLUDES_PATH . '/admin/header.php';
?>
<div class="admin-page-head">
    <p class="admin-page-desc">Store and work photos shown on your website. The first photos appear on the homepage and Store Location page.</p>
</div>

<?php if ($dbError): ?>
<div class="empty-state">
    <h2 class="empty-state-title">Gallery unavailable</h2>
    <p class="empty-state-text">Run the gallery migration SQL (adds the <code>description</code> column) and check the database.</p>
</div>
<?php else: ?>

<section class="admin-card" aria-labelledby="gallery-form-heading">
<?php if ($editing !== null): ?>
    <h2 class="admin-card-title" id="gallery-form-heading">Edit Photo</h2>
    <form class="admin-form" action="<?= e($self . '?edit=' . (int) $editing['id']) ?>" method="post" enctype="multipart/form-data" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <div class="image-tile"><span class="image-tile-media"><?= image_or_placeholder((string) $editing['image'], (string) $editing['title'], 'admin-thumb-img', 'Current') ?></span></div>
        <div class="form-group">
            <label class="form-label" for="g-title">Title</label>
            <input class="form-control" type="text" id="g-title" name="title" value="<?= e($editing['title']) ?>" maxlength="100">
        </div>
        <div class="form-group">
            <label class="form-label" for="g-desc">Description</label>
            <input class="form-control" type="text" id="g-desc" name="description" value="<?= e($editing['description']) ?>" maxlength="255">
        </div>
        <label class="check-field"><input type="checkbox" name="is_active" value="1"<?= !empty($editing['is_active']) ? ' checked' : '' ?>> Show on the website</label>
        <label class="upload-zone">
            <?= admin_icon('upload', 'icon-lg') ?>
            <span class="upload-zone-title">Replace photo (optional)</span>
            <span class="upload-zone-hint">JPG, PNG or WebP, up to 2 MB</span>
            <input class="visually-hidden" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-preview="#g-preview">
        </label>
        <div class="upload-preview" id="g-preview" aria-live="polite"></div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Photo</button>
            <a class="btn btn-outline" href="<?= e($self) ?>">Cancel</a>
        </div>
    </form>
<?php else: ?>
    <h2 class="admin-card-title" id="gallery-form-heading">Upload Photos</h2>
    <form class="admin-form" action="<?= e($self) ?>" method="post" enctype="multipart/form-data" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <label class="upload-zone">
            <?= admin_icon('upload', 'icon-lg') ?>
            <span class="upload-zone-title">Choose photos to upload</span>
            <span class="upload-zone-hint">JPG, PNG or WebP, up to 2 MB each</span>
            <input class="visually-hidden" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required data-image-preview="#gallery-preview">
        </label>
        <div class="upload-preview" id="gallery-preview" aria-live="polite"></div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="g-title">Title (optional)</label>
                <input class="form-control" type="text" id="g-title" name="title" maxlength="100">
            </div>
            <div class="form-group">
                <label class="form-label" for="g-desc">Description (optional)</label>
                <input class="form-control" type="text" id="g-desc" name="description" maxlength="255">
            </div>
        </div>
        <p class="form-hint">The title and description are applied to every photo in this upload. You can edit each photo afterwards.</p>
        <button type="submit" class="btn btn-primary">Upload Photos</button>
    </form>
<?php endif; ?>
</section>

<section class="admin-card" aria-labelledby="gallery-list-heading">
    <h2 class="admin-card-title" id="gallery-list-heading">Your Photos (<?= (int) count($photos) ?>)</h2>
<?php if ($photos === []): ?>
    <p class="empty-state-text">No photos yet. Upload your first photo above.</p>
<?php else: ?>
    <ul class="admin-gallery-grid">
<?php foreach ($photos as $i => $p):
    $t = (string) $p['title'];
?>
        <li class="gallery-card<?= empty($p['is_active']) ? ' is-hidden' : '' ?>">
            <span class="gallery-card-media"><?= image_or_placeholder((string) $p['image'], $t !== '' ? $t : 'Gallery photo', 'admin-gallery-img', $t !== '' ? $t : 'Photo') ?></span>
            <span class="gallery-card-caption">
                <strong><?= $t !== '' ? e($t) : '<em>No title</em>' ?></strong>
<?php if ($p['description'] !== ''): ?>
                <small><?= e($p['description']) ?></small>
<?php endif; ?>
<?php if (empty($p['is_active'])): ?>
                <span class="status status-inactive">Hidden</span>
<?php endif; ?>
            </span>
            <span class="gallery-card-actions">
                <form class="inline-form" action="<?= e($self) ?>" method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="icon-btn" name="dir" value="up" title="Move earlier" aria-label="Move earlier"<?= $i === 0 ? ' disabled' : '' ?>>&larr;</button>
                    <button type="submit" class="icon-btn" name="dir" value="down" title="Move later" aria-label="Move later"<?= $i === $last ? ' disabled' : '' ?>>&rarr;</button>
                </form>
                <a class="icon-btn" href="<?= e($self . '?edit=' . (int) $p['id']) ?>" title="Edit" aria-label="Edit photo"><?= admin_icon('edit') ?></a>
                <form class="inline-form" action="<?= e($self) ?>" method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete photo" data-confirm="Delete this photo? This cannot be undone."><?= icon('trash') ?></button>
                </form>
            </span>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>
<?php endif; ?>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>