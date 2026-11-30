<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';

admin_preview_post('Preview only: the settings were NOT saved.');

$pageTitle   = 'Website Settings';
$adminActive = 'settings';
require_once INCLUDES_PATH . '/admin/header.php';

$s      = store_info();   // placeholder values from includes/store-info.php
$social = is_array($s['social'] ?? null) ? $s['social'] : [];
$hours  = array_pad(array_values($s['hours'] ?? []), 2, ['label' => '', 'time' => '']);
?>
<div class="admin-page-head">
    <p class="admin-page-desc">Contact details and branding shown on your website. <span class="badge badge-placeholder">Sample values</span></p>
</div>

<form class="admin-form admin-stack admin-narrow" action="<?= e(url('admin/settings.php')) ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <section class="admin-card">
        <h2 class="admin-card-title">Store Information</h2>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="st-name">Store Name</label>
                <input class="form-control" type="text" id="st-name" name="store_name" value="<?= e(STORE_NAME) ?>" maxlength="100">
            </div>
            <div class="form-group">
                <label class="form-label" for="st-tagline">Tagline</label>
                <input class="form-control" type="text" id="st-tagline" name="tagline" value="<?= e(STORE_TAGLINE) ?>" maxlength="100">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="st-address">Address</label>
            <textarea class="form-control" id="st-address" name="address" rows="3"><?= e(implode("\n", $s['address_lines'])) ?></textarea>
            <p class="form-hint">One line per row.</p>
        </div>
    </section>

    <section class="admin-card">
        <h2 class="admin-card-title">Contact</h2>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="st-phone">Phone Number</label>
                <input class="form-control" type="tel" id="st-phone" name="phone" value="<?= e($s['phone_display']) ?>" maxlength="20" inputmode="tel">
            </div>
            <div class="form-group">
                <label class="form-label" for="st-whatsapp">WhatsApp Number</label>
                <input class="form-control" type="tel" id="st-whatsapp" name="whatsapp" value="<?= e($s['whatsapp_number']) ?>" maxlength="15" inputmode="numeric">
                <p class="form-hint">Digits only, with country code (for example 91 followed by the number).</p>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="st-email">Email</label>
            <input class="form-control" type="email" id="st-email" name="email" value="<?= e($s['email']) ?>" maxlength="254">
        </div>
    </section>

    <section class="admin-card">
        <h2 class="admin-card-title">Working Hours</h2>
<?php foreach ($hours as $i => $row): ?>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="st-hours-day-<?= (int) $i ?>">Days</label>
                <input class="form-control" type="text" id="st-hours-day-<?= (int) $i ?>" name="hours_label[]" value="<?= e($row['label']) ?>" maxlength="40">
            </div>
            <div class="form-group">
                <label class="form-label" for="st-hours-time-<?= (int) $i ?>">Time</label>
                <input class="form-control" type="text" id="st-hours-time-<?= (int) $i ?>" name="hours_time[]" value="<?= e($row['time']) ?>" maxlength="40">
            </div>
        </div>
<?php endforeach; ?>
    </section>

    <section class="admin-card">
        <h2 class="admin-card-title">Map and Social Links</h2>
        <div class="form-group">
            <label class="form-label" for="st-maps">Google Maps Link</label>
            <input class="form-control" type="url" id="st-maps" name="maps_url" value="<?= e($s['maps_url']) ?>" maxlength="500" placeholder="https://...">
        </div>
        <div class="form-group">
            <label class="form-label" for="st-embed">Google Maps Embed Address</label>
            <input class="form-control" type="url" id="st-embed" name="maps_embed_url" value="<?= e((string) ($s['maps_embed_url'] ?? '')) ?>" maxlength="800" placeholder="https://www.google.com/maps/embed?...">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="st-facebook">Facebook</label>
                <input class="form-control" type="url" id="st-facebook" name="facebook" value="<?= e((string) ($social['facebook'] ?? '')) ?>" maxlength="300" placeholder="https://...">
            </div>
            <div class="form-group">
                <label class="form-label" for="st-instagram">Instagram</label>
                <input class="form-control" type="url" id="st-instagram" name="instagram" value="<?= e((string) ($social['instagram'] ?? '')) ?>" maxlength="300" placeholder="https://...">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="st-youtube">YouTube</label>
            <input class="form-control" type="url" id="st-youtube" name="youtube" value="<?= e((string) ($social['youtube'] ?? '')) ?>" maxlength="300" placeholder="https://...">
        </div>
    </section>

    <section class="admin-card">
        <h2 class="admin-card-title">Branding Images</h2>
        <div class="form-row">
            <div>
                <label class="upload-zone">
                    <?= admin_icon('upload', 'icon-lg') ?>
                    <span class="upload-zone-title">Logo</span>
                    <span class="upload-zone-hint">PNG or WebP, up to 2 MB</span>
                    <input class="visually-hidden" type="file" name="logo" accept="image/png,image/webp,image/jpeg" data-image-preview="#st-logo-preview">
                </label>
                <div class="upload-preview" id="st-logo-preview" aria-live="polite"></div>
            </div>
            <div>
                <label class="upload-zone">
                    <?= admin_icon('upload', 'icon-lg') ?>
                    <span class="upload-zone-title">Homepage banner</span>
                    <span class="upload-zone-hint">JPG, PNG or WebP, up to 2 MB</span>
                    <input class="visually-hidden" type="file" name="hero" accept="image/jpeg,image/png,image/webp" data-image-preview="#st-hero-preview">
                </label>
                <div class="upload-preview" id="st-hero-preview" aria-live="polite"></div>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-lg">Save Settings</button>
    </div>
    <p class="form-note">Preview only: saving is not active yet.</p>
</form>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>