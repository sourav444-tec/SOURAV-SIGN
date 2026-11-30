<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/sample-admin-data.php';




//added later
// echo '<pre>';

// echo "Loaded sample file:\n";

// foreach (get_included_files() as $file) {
//     if (basename($file) === 'sample-admin-data.php') {
//         echo $file . "\n";
//         echo "Function text found: ";

//         $content = file_get_contents($file);

//         var_dump(
//             strpos($content, 'function admin_sample_stats') !== false
//         );
//     }
// }

// echo "\nFunction exists: ";
// var_dump(function_exists('admin_sample_stats'));

// echo '</pre>';
// exit;





//to here 




$pageTitle   = 'Dashboard';
$adminActive = 'dashboard';
require_once INCLUDES_PATH . '/admin/header.php';



$stats  = admin_sample_stats();
$recent = array_slice(admin_sample_orders(), 0, 5);

// Chart geometry (SVG coordinates)
$sales = admin_sample_sales();
$max   = max($sales);
$n     = count($sales);
$w = 320; $h = 150; $padX = 24; $padTop = 14; $padBottom = 26;
$points = [];
$i = 0;
foreach ($sales as $label => $value) {
    $x = $padX + $i * (($w - 2 * $padX) / ($n - 1));
    $y = $padTop + ($h - $padTop - $padBottom) * (1 - $value / $max);
    $points[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $label, 'value' => $value];
    $i++;
}
$polyline = implode(' ', array_map(static fn (array $p): string => $p['x'] . ',' . $p['y'], $points));
?>
<div class="admin-page-head">
    <div>
        <h2 class="admin-welcome">Welcome, <?= e(admin_display_name()) ?></h2>
        <p class="admin-page-desc">Here's what's happening with your store today. <span class="badge badge-placeholder">Sample data</span></p>
    </div>
</div>

<ul class="stat-grid">
<?php foreach ($stats as $stat): ?>
    <li class="stat-card stat-<?= e($stat['tone']) ?>">
        <span class="stat-icon"><?= admin_icon($stat['icon'], 'icon-lg') ?></span>
        <span>
            <span class="stat-label"><?= e($stat['label']) ?></span>
            <strong class="stat-value"><?= e($stat['value']) ?></strong>
        </span>
    </li>
<?php endforeach; ?>
</ul>

<div class="admin-grid">
    <section class="admin-card" aria-labelledby="recent-orders-heading">
        <div class="admin-card-head">
            <h2 class="admin-card-title" id="recent-orders-heading">Recent Orders</h2>
            <a class="link-arrow" href="<?= e(url('admin/orders.php')) ?>">View all <?= icon('arrow-right') ?></a>
        </div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr><th scope="col">#</th><th scope="col">Customer</th><th scope="col">Product</th><th scope="col" class="num">Amount</th><th scope="col">Status</th><th scope="col">Date</th></tr>
                </thead>
                <tbody>
<?php foreach ($recent as $order): ?>
                    <tr>
                        <td><a href="<?= e(url('admin/order-details.php?id=' . (int) $order['id'])) ?>"><?= e($order['number']) ?></a></td>
                        <td><?= e($order['customer']) ?></td>
                        <td><?= e(admin_order_summary($order)) ?></td>
                        <td class="num"><?= e(format_price(admin_order_total($order))) ?></td>
                        <td><?= admin_status_badge($order['status']) ?></td>
                        <td><?= e(admin_date($order['date'])) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="admin-stack">
        <section class="admin-card" aria-labelledby="sales-heading">
            <div class="admin-card-head"><h2 class="admin-card-title" id="sales-heading">Sales Overview</h2></div>
            <svg class="sales-chart" viewBox="0 0 <?= (int) $w ?> <?= (int) $h ?>" role="img" aria-label="Sample weekly sales chart">
                <line class="chart-axis" x1="<?= (int) $padX ?>" y1="<?= (int) ($h - $padBottom) ?>" x2="<?= (int) ($w - $padX) ?>" y2="<?= (int) ($h - $padBottom) ?>"/>
                <polyline class="chart-line" points="<?= e($polyline) ?>"/>
<?php foreach ($points as $p): ?>
                <circle class="chart-dot" cx="<?= $p['x'] ?>" cy="<?= $p['y'] ?>" r="3.5"><title><?= e($p['label'] . ': ' . format_price($p['value'])) ?></title></circle>
                <text class="chart-label" x="<?= $p['x'] ?>" y="<?= (int) ($h - 8) ?>" text-anchor="middle"><?= e($p['label']) ?></text>
<?php endforeach; ?>
            </svg>
            <p class="form-hint">Sample weekly figures for layout only.</p>
        </section>

        <section class="admin-card" aria-labelledby="quick-heading">
            <h2 class="admin-card-title" id="quick-heading">Quick Actions</h2>
            <div class="quick-actions">
                <a class="btn btn-primary" href="<?= e(url('admin/product-form.php')) ?>"><?= icon('plus') ?> Add Product</a>
                <a class="btn btn-outline" href="<?= e(url('admin/orders.php?status=pending')) ?>">Pending Orders</a>
                <a class="btn btn-outline" href="<?= e(url('admin/gallery.php')) ?>">Upload Photos</a>
                <a class="btn btn-outline" href="<?= e(url('admin/settings.php')) ?>">Edit Settings</a>
            </div>
        </section>
    </div>
</div>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>