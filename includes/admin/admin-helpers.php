<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Login bypass for UI work. OFF by default.
 * Only active when ALL are true: not production, request from localhost,
 * and config/config.local.php contains define('ADMIN_UI_PREVIEW', true);
 */
function admin_preview_enabled(): bool
{
    if (APP_ENV === 'production') {
        return false;
    }
    if (!in_array(client_ip(), ['127.0.0.1', '::1'], true)) {
        return false;
    }
    return defined('ADMIN_UI_PREVIEW') && ADMIN_UI_PREVIEW === true;
}

function admin_display_name(): string
{
    $name = admin_username();
    return $name !== '' ? $name : 'Admin';
}

/**
 * Handles a POST on a not-yet-active form: checks CSRF, shows a "preview only"
 * message, redirects back. Saves nothing. Call BEFORE includes/admin/header.php.
 * Anonymous visitors are skipped here and sent to the login page by the header guard.
 */
function admin_preview_post(string $message = 'Preview only: nothing was saved or changed.'): void
{
    if (!is_post()) {
        return;
    }
    if (!admin_preview_enabled() && !is_admin_logged_in()) {
        return;
    }
    if (csrf_verify(csrf_request_token())) {
        flash_set('info', $message);
    } else {
        flash_set('error', 'Your session expired. Please refresh the page and try again.');
    }
    redirect(safe_redirect_target((string) ($_SERVER['REQUEST_URI'] ?? ''), 'admin/dashboard.php'));
}

/** Status pill (returns trusted, escaped markup). */
function admin_status_badge(string $status): string
{
    $labels = [
        'pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed',
        'cancelled' => 'Cancelled', 'active' => 'Active', 'inactive' => 'Inactive',
    ];
    $key = isset($labels[$status]) ? $status : 'pending';
    return '<span class="status status-' . e($key) . '">' . e($labels[$key]) . '</span>';
}

/** "2026-11-25" -> "25 Nov 2026" */
function admin_date(string $date): string
{
    $time = strtotime($date);
    return $time === false ? $date : date('d M Y', $time);
}

/** Extra admin icons; falls back to icon() from ui-helpers.php for the shared ones. */
function admin_icon(string $name, string $class = ''): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'package'   => '<line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'folder'    => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'image'     => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
        'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'upload'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    ];

    if (!isset($paths[$name])) {
        return icon($name, $class);
    }

    return '<svg class="' . e(trim('icon icon-' . $name . ' ' . $class)) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" '
         . 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" '
         . 'aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}