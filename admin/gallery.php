<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/sample-admin-data.php';

admin_preview_post('Preview only: the photos were NOT uploaded.');

$pageTitle   = 'Gallery';
$adminActive = 'gallery';
require_once INCLUDES_PATH . '/admin/header.php';

$photos = admin_sample_gallery();
?>
<div class="admin-page-head">
    <p class="admin-page-desc">Store and work photos shown on your website. <span class="badge badge-placeholder">Sample data</span></p>
</div>

<section class="admin-card" aria-labelledby="gallery-upload-heading">
    <h2 class="admin-card-title" id="gallery-upload-heading">Upload Photos</h2>
    <form class="admin-form" action="<?= e(url('admin/gallery.php')) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label class="upload-zone">
            <?= admin_icon('upload', 'icon-lg') ?>
            <span class="upload-zone-title">Choose photos to upload</span>
            <span class="upload-zone-hint">JPG, PNG or WebP, up to 2 MB each</span>
            <input class="visually-hidden" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-image-preview="#gallery-preview">
        </label>
        <div class="upload-preview" id="gallery-preview" aria-live="polite"></div>
        <div class="form-group">
            <label class="form-label" for="gallery-title">Caption (optional)</label>
            <input class="form-control" type="text" id="gallery-title" name="title" maxlength="100">
        </div>
        <button type="submit" class="btn btn-primary">Upload Photos</button>
        <p class="form-note">Preview only: uploading is not active yet.</p>
    </form>
</section>

<section class="admin-card" aria-labelledby="gallery-list-heading">
    <h2 class="admin-card-title" id="gallery-list-heading">Your Photos (<?= (int) count($photos) ?>)</h2>
    <ul class="admin-gallery-grid">
<?php foreach ($photos as $photo): ?>
        <li class="gallery-card">
            <span class="gallery-card-media"><?= image_or_placeholder($photo['file'], (string) $photo['title'], 'admin-gallery-img', (string) $photo['title']) ?></span>
            <span class="gallery-card-body">
                <span class="gallery-card-title"><?= e($photo['title']) ?></span>
                <button type="button" class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete photo <?= e($photo['title']) ?>"
                        data-admin-preview="Preview only: nothing was deleted."><?= icon('trash') ?></button>
            </span>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>