<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';

const PW_MAX_FAILS    = 5;
const PW_LOCK_SECONDS = 900;

$self = url('admin/change-password.php');

if (is_post()) {
    // Must be a logged-in admin (the UI-preview bypass has no real account to update).
    if (!is_admin_logged_in()) {
        if (admin_preview_enabled()) {
            flash_set('info', 'Preview mode has no real admin account. Log in normally to change the password.');
            redirect($self);
        }
        require_admin();   // redirects to login
    }

    $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $new     = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    $errors  = [];

    $lockedUntil = (int) ($_SESSION['_pw_lock_until'] ?? 0);

    if (!csrf_verify(csrf_request_token())) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    } elseif ($lockedUntil > time()) {
        $errors[] = 'Too many incorrect attempts. Please try again in a few minutes.';
    } else {
        if ($current === '' || strlen($current) > 72) {
            $errors[] = 'Please enter your current password.';
        }
        $errors = array_merge($errors, password_errors($new));
        if (!hash_equals($new, $confirm)) {
            $errors[] = 'The new password and confirmation do not match.';
        }
        if ($errors === [] && hash_equals($current, $new)) {
            $errors[] = 'The new password must be different from the current one.';
        }

        if ($errors === []) {
            try {
                $adminId = (int) admin_id();
                $row     = db_select_one('SELECT password_hash FROM admins WHERE id = :id LIMIT 1', ['id' => $adminId]);

                if ($row === null || !check_password($current, (string) $row['password_hash'])) {
                    $_SESSION['_pw_fails'] = (int) ($_SESSION['_pw_fails'] ?? 0) + 1;
                    if ($_SESSION['_pw_fails'] >= PW_MAX_FAILS) {
                        $_SESSION['_pw_lock_until'] = time() + PW_LOCK_SECONDS;
                        unset($_SESSION['_pw_fails']);
                    }
                    app_log('Failed password change for admin #' . $adminId . ' from ' . client_ip());
                    usleep(300000);
                    $errors[] = 'Your current password is incorrect.';
                } else {
                    db_run(
                        'UPDATE admins SET password_hash = :h WHERE id = :id',
                        ['h' => make_password_hash($new), 'id' => $adminId]
                    );
                    unset($_SESSION['_pw_fails'], $_SESSION['_pw_lock_until']);
                    session_regenerate_id(true);   // new session ID after a credential change
                    csrf_rotate();
                    app_log('Password changed for admin #' . $adminId . ' from ' . client_ip());
                    flash_set('success', 'Your password has been changed.');
                    redirect($self);
                }
            } catch (Throwable $e) {
                error_log('[PASSWORD] ' . $e->getMessage());
                $errors[] = 'Could not change the password right now. Please try again later.';
            }
        }
    }

    foreach ($errors as $message) {
        flash_set('error', $message);
    }
    redirect($self);   // post/redirect/get: refresh never resubmits the form
}

$pageTitle   = 'Change Password';
$adminActive = 'change-password';
require_once INCLUDES_PATH . '/admin/header.php';
?>
<div class="admin-page-head">
    <p class="admin-page-desc">Choose a strong password that you do not use anywhere else.</p>
</div>

<section class="admin-card admin-narrow">
    <form class="admin-form" action="<?= e($self) ?>" method="post">
        <?= csrf_field() ?>

        <div class="form-group">
            <label class="form-label" for="cp-current">Current Password</label>
            <div class="password-field">
                <input class="form-control" type="password" id="cp-current" name="current_password" required maxlength="72" autocomplete="current-password">
                <button type="button" class="pw-toggle" data-toggle-password="#cp-current" aria-pressed="false">Show</button>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="cp-new">New Password</label>
            <div class="password-field">
                <input class="form-control" type="password" id="cp-new" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="cp-rules">
                <button type="button" class="pw-toggle" data-toggle-password="#cp-new" aria-pressed="false">Show</button>
            </div>
            <p class="form-hint" id="cp-rules">At least 8 characters, with at least one letter and one number.</p>
        </div>
        <div class="form-group">
            <label class="form-label" for="cp-confirm">Confirm New Password</label>
            <div class="password-field">
                <input class="form-control" type="password" id="cp-confirm" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password">
                <button type="button" class="pw-toggle" data-toggle-password="#cp-confirm" aria-pressed="false">Show</button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg">Update Password</button>
    </form>
</section>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>