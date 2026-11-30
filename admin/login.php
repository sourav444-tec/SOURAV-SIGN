<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

if (is_admin_logged_in()) {
    redirect(url('admin/dashboard.php'));
}

$username = '';

if (is_post()) {
    $username = post_text('username', 50);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_verify(csrf_request_token())) {
        flash_set('error', 'Your session expired. Please try again.');
    } elseif (admin_login_is_locked()) {
        flash_set('error', 'Too many failed attempts. Please try again in 15 minutes.');
    } elseif ($username === '' || $password === '' || strlen($password) > 72) {
        flash_set('error', 'Please enter your username and password.');
    } else {
        $ok = false;
        try {
            $ok = admin_attempt_login($username, $password);   // password_verify + session regeneration
        } catch (Throwable $e) {
            error_log('[LOGIN] ' . $e->getMessage());
            flash_set('error', 'Login is temporarily unavailable. Please try again later.');
        }

        if ($ok) {
            flash_set('success', 'Welcome back, ' . admin_username() . '.');
            redirect(url('admin/dashboard.php'));
        }

        if (empty($_SESSION['_flash'])) {   // no error set by the exception branch
            usleep(300000);                  // small delay slows down guessing
            flash_set('error', admin_login_is_locked()
                ? 'Too many failed attempts. Please try again in 15 minutes.'
                : 'Incorrect username or password.');
        }
    }
}

$adminPublicPage = true;
$pageTitle       = 'Admin Login';
require_once INCLUDES_PATH . '/admin/header.php';

$logo = is_file(ROOT_PATH . '/assets/images/logo.png');
?>
        <div class="admin-login-card">
            <div class="admin-login-brand">
<?php if ($logo): ?>
                <img src="<?= e(asset('images/logo.png')) ?>" alt="" width="64" height="64">
<?php endif; ?>
                <span class="brand-name">Sourav</span>
                <span class="brand-sub">Sign Stamp Store</span>
            </div>

            <h1 class="admin-login-title">Admin Login</h1>

            <form action="<?= e(url('admin/login.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label" for="login-username">Username</label>
                    <input class="form-control" type="text" id="login-username" name="username" value="<?= e($username) ?>" required maxlength="50" autocomplete="username" autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label" for="login-password">Password</label>
                    <div class="password-field">
                        <input class="form-control" type="password" id="login-password" name="password" required maxlength="72" autocomplete="current-password">
                        <button type="button" class="pw-toggle" data-toggle-password="#login-password" aria-pressed="false">Show</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg btn-block">Login</button>
            </form>

            <p class="admin-login-back"><a href="<?= e(url('')) ?>"><?= icon('arrow-left') ?> Back to Website</a></p>
        </div>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>