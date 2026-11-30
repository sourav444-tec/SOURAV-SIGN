<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';

if (!is_post()) {
    redirect(url('admin/login.php'));
}
if (!csrf_verify(csrf_request_token())) {
    abort_with(403, 'Invalid or expired request. Please go back, refresh the page and try again.');
}

if (is_admin_logged_in()) {
    admin_logout();
}
flash_set('success', 'You have been logged out.');
redirect(url('admin/login.php'));