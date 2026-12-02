<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/catalog-admin.php';   // admin_post_guard()
require_once INCLUDES_PATH . '/store-info.php';

$self = url('admin/settings.php');

if (is_post()) {
    admin_post_guard($self);

    $httpsUrl = static fn (string $u, int $max): bool => strlen($u) <= $max && str_starts_with($u, 'https://') && filter_var($u, FILTER_VALIDATE_URL) !== false;
    $errors   = [];

    $name   = post_text('store_name', 100);
    $lines  = array_values(array_filter(array_map(
        static fn (string $l): string => mb_substr(trim($l), 0, 100, 'UTF-8'),
        explode("\n", post_text('address', 600, true))
    ), 'strlen'));
    $phone  = post_text('phone_display', 30);
    $tel    = preg_replace('/[\s\-()]+/', '', post_text('phone_tel', 25)) ?? '';
    $wa     = preg_replace('/\D+/', '', post_text('whatsapp_number', 20)) ?? '';
    $email  = post_text('email', 254);
    $maps   = post_text('maps_url', 500);
    $embed  = post_text('maps_embed_url', 1500);
    $avail  = post_text('availability', 60);

    if (preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $embed, $m) === 1) {   // owner pasted the whole <iframe> code
        $embed = $m[1];
    }
    $embed = html_entity_decode($embed, ENT_QUOTES, 'UTF-8');
    if (strlen($wa) === 10) {
        $wa = '91' . $wa;   // Indian number without country code
    }

    if (mb_strlen($name, 'UTF-8') < 2) {
        $errors[] = 'Please enter the shop name.';
    }
    if ($lines === [] || count($lines) > 5) {
        $errors[] = 'Enter the address on 1 to 5 lines.';
    }
    if (preg_match('/^[0-9+\-() ]{6,30}$/', $phone) !== 1) {
        $errors[] = 'Enter a valid phone number to display.';
    }
    if ($tel !== '' && preg_match('/^\+\d{10,15}$/', $tel) !== 1) {
        $errors[] = 'The tap-to-call number must look like +919876543210.';
    }
    if ($wa !== '' && preg_match('/^\d{11,15}$/', $wa) !== 1) {
        $errors[] = 'The WhatsApp number must be digits with the country code, for example 919876543210.';
    }
    if ($email !== '' && !is_valid_email($email)) {
        $errors[] = 'Enter a valid email address, or leave it blank.';
    }
    if ($maps !== '' && !$httpsUrl($maps, 500)) {
        $errors[] = 'The Google Maps link must start with https://';
    }
    if ($embed !== '' && (!$httpsUrl($embed, 1200) || !str_starts_with($embed, 'https://www.google.com/maps/embed'))) {
        $errors[] = 'The map embed address must be the src link (or iframe code) from Google Maps > Share > Embed a map.';
    }

    $data = [
        'store_name' => $name, 'address' => implode("\n", $lines), 'phone_display' => $phone, 'phone_tel' => $tel,
        'whatsapp_number' => $wa, 'email' => $email, 'maps_url' => $maps, 'maps_embed_url' => $embed, 'availability' => $avail,
    ];
    for ($i = 1; $i <= 3; $i++) {
        $label = post_text("hours_label_$i", 40);
        $time  = post_text("hours_time_$i", 40);
        if (($label === '') !== ($time === '')) {
            $errors[] = "Working hours row $i needs both the days and the time (or leave both empty).";
        }
        $data["hours_label_$i"] = $label;
        $data["hours_time_$i"]  = $time;
    }
    foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label) {
        $data[$key] = post_text($key, 300);
        if ($data[$key] !== '' && !$httpsUrl($data[$key], 300)) {
            $errors[] = "The $label link must start with https://";
        }
    }

    if ($errors === []) {
        try {
            settings_save($data);
            app_log('Admin #' . admin_id() . ' updated website settings');
            flash_set('success', 'Website settings saved.');
            redirect($self);
        } catch (Throwable $e) {
            error_log('[SETTINGS-SAVE] ' . $e->getMessage());
            $errors[] = 'Could not save the settings. Please try again.';
        }
    }

    $data['address']             = implode("\n", $lines);
    $_SESSION['_old_settings']   = $data;
    foreach ($errors as $msg) {
        flash_set('error', $msg);
    }
    redirect($self);
}

/* ---------- Page (GET) ---------- */
$s     = store_info();   // saved values, or placeholder fallback
$hours = array_pad(array_values($s['hours']), 3, ['label' => '', 'time' => '']);
$f = [
    'store_name' => STORE_NAME, 'address' => implode("\n", $s['address_lines']), 'phone_display' => (string) $s['phone_display'],
    'phone_tel' => (string) $s['phone_tel'], 'whatsapp_number' => (string) $s['whatsapp_number'], 'email' => (string) $s['email'],
    'maps_url' => (string) $s['maps_url'], 'maps_embed_url' => (string) $s['maps_embed_url'], 'availability' => (string) $s['availability'],
    'facebook' => (string) $s['social']['facebook'], 'instagram' => (string) $s['social']['instagram'], 'youtube' => (string) $s['social']['youtube'],
];
for ($i = 1; $i <= 3; $i++) {
    $f["hours_label_$i"] = (string) $hours[$i - 1]['label'];
    $f["hours_time_$i"]  = (string) $hours[$i - 1]['time'];
}
if (isset($_SESSION['_old_settings']) && is_array($_SESSION['_old_settings'])) {
    foreach ($f as $k => $_) {
        if (isset($_SESSION['_old_settings'][$k]) && is_scalar($_SESSION['_old_settings'][$k])) {
            $f[$k] = (string) $_SESSION['_old_settings'][$k];
        }
    }
}
unset($_SESSION['_old_settings']);

$pageTitle   = 'Website Settings';
$adminActive = 'settings';
$extraJs     = ['js/admin-crud.js'];
require_once INCLUDES_PATH . '/admin/header.php';
?>
<div class="admin-page-head">
    <p class="admin-page-desc">Contact details shown on your website.<?= !empty($s['is_placeholder']) ? ' <span class="badge badge-placeholder">Sample values: save to replace them</span>' : '' ?></p>
</div>

<form class="admin-form admin-stack admin-narrow" action="<?= e($self) ?>" method="post" data-once>
    <?= csrf_field() ?>

    <section class="admin-card">
        <h2 class="admin-card-title">Shop Information</h2>
        <div class="form-group">
            <label class="form-label" for="st-name">Shop Name <span class="required" aria-hidden="true">*</span></label>
            <input class="form-control" type="text" id="st-name" name="store_name" value="<?= e($f['store_name']) ?>" required maxlength="100">
        </div>
        <div class="form-group">
            <label class="form-label" for="st-address">Address <span class="required" aria-hidden="true">*</span></label>
            <textarea class="form-control" id="st-address" name="address" rows="4" required maxlength="600"><?= e($f['address']) ?></textarea>
            <p class="form-hint">One line per row (up to 5 lines).</p>
        </div>
    </section>

    <section class="admin-card">
        <h2 class="admin-card-title">Contact</h2>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="st-phone">Phone Number (shown) <span class="required" aria-hidden="true">*</span></label>
                <input class="form-control" type="tel" id="st-phone" name="phone_display" value="<?= e($f['phone_display']) ?>" required maxlength="30" inputmode="tel">
            </div>
            <div class="form-group">
                <label class="form-label" for="st-tel">Tap-to-call Number</label>
                <input class="form-control" type="tel" id="st-tel" name="phone_tel" value="<?= e($f['phone_tel']) ?>" maxlength="25" inputmode="tel" placeholder="+919876543210">
                <p class="form-hint">With +91. Leave empty to show the phone as plain text.</p>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="st-whatsapp">WhatsApp Number</label>
                <input class="form-control" type="tel" id="st-whatsapp" name="whatsapp_number" value="<?= e($f['whatsapp_number']) ?>" maxlength="20" inputmode="numeric" placeholder="919876543210">
                <p class="form-hint">Digits only, with country code. Empty = WhatsApp buttons stay off.</p>
            </div>
            <div class="form-group">
                <label class="form-label" for="st-email">Email</label>
                <input class="form-control" type="email" id="st-email" name="email" value="<?= e($f['email']) ?>" maxlength="254">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="st-avail">Availability text</label>
            <input class="form-control" type="text" id="st-avail" name="availability" value="<?= e($f['availability']) ?>" maxlength="60" placeholder="Available 9:00 AM - 8:00 PM">
        </div>
    </section>

    <section class="admin-card">
        <h2 class="admin-card-title">Opening Hours</h2>
<?php for ($i = 1; $i <= 3; $i++): ?>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="st-hl-<?= $i ?>">Days <?= $i ?></label>
                <input class="form-control" type="text" id="st-hl-<?= $i ?>" name="hours_label_<?= $i ?>" value="<?= e($f["hours_label_$i"]) ?>" maxlength="40" placeholder="Mon - Sat">
            </div>
            <div class="form-group">
                <label class="form-label" for="st-ht-<?= $i ?>">Time <?= $i ?></label>
                <input class="form-control" type="text" id="st-ht-<?= $i ?>" name="hours_time_<?= $i ?>" value="<?= e($f["hours_time_$i"]) ?>" maxlength="40" placeholder="9:00 AM - 8:00 PM">
            </div>
        </div>
<?php endfor; ?>
    </section>

    <section class="admin-card">
        <h2 class="admin-card-title">Map and Social Links</h2>
        <div class="form-group">
            <label class="form-label" for="st-maps">Google Maps Link</label>
            <input class="form-control" type="url" id="st-maps" name="maps_url" value="<?= e($f['maps_url']) ?>" maxlength="500" placeholder="https://...">
        </div>
        <div class="form-group">
            <label class="form-label" for="st-embed">Google Maps Embed</label>
            <textarea class="form-control" id="st-embed" name="maps_embed_url" rows="2" maxlength="1500" placeholder="https://www.google.com/maps/embed?..."><?= e($f['maps_embed_url']) ?></textarea>
            <p class="form-hint">Google Maps &gt; Share &gt; Embed a map. You can paste the whole iframe code.</p>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="st-facebook">Facebook</label>
                <input class="form-control" type="url" id="st-facebook" name="facebook" value="<?= e($f['facebook']) ?>" maxlength="300" placeholder="https://...">
            </div>
            <div class="form-group">
                <label class="form-label" for="st-instagram">Instagram</label>
                <input class="form-control" type="url" id="st-instagram" name="instagram" value="<?= e($f['instagram']) ?>" maxlength="300" placeholder="https://...">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="st-youtube">YouTube</label>
            <input class="form-control" type="url" id="st-youtube" name="youtube" value="<?= e($f['youtube']) ?>" maxlength="300" placeholder="https://...">
        </div>
    </section>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-lg">Save Settings</button>
    </div>
</form>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>