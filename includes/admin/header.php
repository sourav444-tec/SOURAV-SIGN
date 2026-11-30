<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once INCLUDES_PATH . '/ui-helpers.php';
require_once INCLUDES_PATH . '/store-info.php';
require_once __DIR__ . '/admin-helpers.php';

$adminPublicPage = isset($adminPublicPage) ? (bool) $adminPublicPage : false;
$adminPreview    = admin_preview_enabled();

// Authentication gate: runs before any HTML is sent.
if (!$adminPublicPage) {
    if ($adminPreview) {
        // UI preview (local development only): no login, but never cache admin pages.
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
    } else {
        require_admin();
    }
}

$pageTitle = isset($pageTitle) ? (string) $pageTitle : 'Admin';
$extraCss  = (isset($extraCss) && is_array($extraCss)) ? $extraCss : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0a0a0a">
    <title><?= e($pageTitle . ' | Admin | ' . STORE_NAME) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&amp;family=Playfair+Display:wght@500;600;700&amp;family=Poppins:wght@400;500;600&amp;display=swap">

    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<?php foreach ($extraCss as $cssFile): ?>
    <link rel="stylesheet" href="<?= e(asset((string) $cssFile)) ?>">
<?php endforeach; ?>
</head>
<body class="admin-body<?= $adminPublicPage ? ' admin-auth-page' : '' ?>">
    <a class="skip-link" href="#main-content">Skip to main content</a>
<?php if ($adminPublicPage): ?>
    <main class="admin-auth" id="main-content">
<?php render_flash(); ?>
<?php else: ?>
    <div class="admin-overlay" data-admin-overlay hidden></div>
    <div class="admin-layout">
<?php require __DIR__ . '/sidebar.php'; ?>

        <div class="admin-main">
            <header class="admin-topbar">
                <button type="button" class="admin-menu-toggle" data-admin-menu-toggle aria-expanded="false" aria-controls="admin-sidebar" aria-label="Open admin menu">
                    <span class="navbar-toggle-bar"></span>
                    <span class="navbar-toggle-bar"></span>
                    <span class="navbar-toggle-bar"></span>
                </button>
                <h1 class="admin-page-title"><?= e($pageTitle) ?></h1>
                <div class="admin-user">
                    <a class="admin-view-site" href="<?= e(url('')) ?>" target="_blank" rel="noopener">View Website</a>
                    <span class="admin-user-name"><?= admin_icon('user') ?> <?= e(admin_display_name()) ?></span>
                </div>
            </header>

<?php if ($adminPreview): ?>
            <p class="admin-preview-bar" role="note">
                <strong>Preview mode:</strong> this screen shows sample data only. Nothing you do here is saved, deleted or sent.
            </p>
<?php endif; ?>

            <main class="admin-content" id="main-content">
<?php render_flash(); ?>
<?php endif; ?>