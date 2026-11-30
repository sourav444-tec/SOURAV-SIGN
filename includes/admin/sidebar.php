<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(403);
    exit('Forbidden');
}

if (!isset($adminActive)) {
    $adminActive = current_page();
}

$adminMenu = [
    'dashboard'       => ['label' => 'Dashboard',        'href' => url('admin/dashboard.php'),       'icon' => 'dashboard'],
    'products'        => ['label' => 'Products',         'href' => url('admin/products.php'),        'icon' => 'package'],
    'categories'      => ['label' => 'Categories',       'href' => url('admin/categories.php'),      'icon' => 'folder', 'sub' => true],
    'orders'          => ['label' => 'Orders',           'href' => url('admin/orders.php'),          'icon' => 'clipboard'],
    'customers'       => ['label' => 'Customers',        'href' => url('admin/customers.php'),       'icon' => 'users'],
    'gallery'         => ['label' => 'Gallery',          'href' => url('admin/gallery.php'),         'icon' => 'image'],
    'settings'        => ['label' => 'Website Settings', 'href' => url('admin/settings.php'),        'icon' => 'settings'],
    'change-password' => ['label' => 'Change Password',  'href' => url('admin/change-password.php'), 'icon' => 'lock'],
];
$sidebarLogo = is_file(ROOT_PATH . '/assets/images/logo.png');
?>
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
            <a class="admin-brand" href="<?= e(url('admin/dashboard.php')) ?>">
<?php if ($sidebarLogo): ?>
                <img class="admin-brand-logo" src="<?= e(asset('images/logo.png')) ?>" alt="" width="40" height="40">
<?php endif; ?>
                <span>
                    <span class="brand-name">Sourav</span>
                    <span class="brand-sub">Sign Stamp Store</span>
                </span>
            </a>

            <nav>
                <ul class="admin-menu">
<?php foreach ($adminMenu as $key => $item): ?>
                    <li<?= !empty($item['sub']) ? ' class="admin-menu-sub"' : '' ?>>
                        <a href="<?= e($item['href']) ?>" class="admin-menu-link<?= $adminActive === $key ? ' active' : '' ?>"<?= $adminActive === $key ? ' aria-current="page"' : '' ?>>
                            <?= admin_icon($item['icon']) ?> <?= e($item['label']) ?>
                        </a>
                    </li>
<?php endforeach; ?>
                    <li>
<?php if (admin_preview_enabled()): ?>
                        <!-- Preview: there is no session to end yet, so this only goes to the login screen. -->
                        <a href="<?= e(url('admin/login.php')) ?>" class="admin-menu-link"><?= admin_icon('logout') ?> Logout</a>
<?php else: ?>
                        <form action="<?= e(url('actions/admin/logout.php')) ?>" method="post" class="admin-logout-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="admin-menu-link admin-logout-btn"><?= admin_icon('logout') ?> Logout</button>
                        </form>
<?php endif; ?>
                    </li>
                </ul>
            </nav>
        </aside>