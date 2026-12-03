<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';

$pageTitle   = 'Dashboard';
$adminActive = 'dashboard';
require_once INCLUDES_PATH . '/admin/header.php';

$stats   = [];
$recent  = [];
$sales   = [];
$pending = 0;
$dbError = false;

try {
    $count = static fn (string $sql): int => (int) (db_select_one($sql)['c'] ?? 0);

    $revenue = (float) (db_select_one("SELECT COALESCE(SUM(total_amount), 0) AS s FROM orders WHERE status = 'completed'")['s'] ?? 0);
    $pending = $count("SELECT COUNT(*) AS c FROM orders WHERE status = 'pending'");

    $stats = [
        ['label' => 'Total Products',    'value' => (string) $count('SELECT COUNT(*) AS c FROM products'),  'icon' => 'package',   'tone' => 'blue'],
        ['label' => 'Total Orders',      'value' => (string) $count('SELECT COUNT(*) AS c FROM orders'),    'icon' => 'clipboard', 'tone' => 'green'],
        ['label' => 'Total Customers',   'value' => (string) $count('SELECT COUNT(*) AS c FROM customers'), 'icon' => 'users',     'tone' => 'purple'],
        ['label' => 'Completed Revenue', 'value' => format_price($revenue),                                 'icon' => 'rupee',     'tone' => 'gold'],
    ];

    $recent = db_select_all(
        'SELECT o.id, o.order_number, o.customer_name, o.total_amount, o.status, o.created_at,
                (SELECT i.product_name FROM order_items i WHERE i.order_id = o.id ORDER BY i.id LIMIT 1) AS first_item,
                (SELECT COUNT(*) FROM order_items i WHERE i.order_id = o.id) AS item_lines
         FROM orders o ORDER BY o.created_at DESC, o.id DESC LIMIT 5'
    );

    // Last 7 days of sales (cancelled orders excluded)
    $days = [];
    for ($i = 6; $i >= 0; $i--) {
        $days[date('Y-m-d', strtotime("-$i day"))] = 0.0;
    }
    $rows = db_select_all(
        "SELECT DATE(created_at) AS d, SUM(total_amount) AS s FROM orders
         WHERE status <> 'cancelled' AND created_at >= :from GROUP BY DATE(created_at)",
        ['from' => array_key_first($days) . ' 00:00:00']
    );
    foreach ($rows as $r) {
        if (isset($days[(string) $r['d']])) {
            $days[(string) $r['d']] = (float) $r['s'];
        }
    }
    foreach ($days as $d => $v) {
        $sales[date('D', strtotime((string) $d))] = $v;
    }
} catch (Throwable $e) {
    error_log('[DASHBOARD] ' . $e->getMessage());
    $dbError = true;
}

// Chart geometry (SVG coordinates)
$w = 320; $h = 150; $padX = 24; $padTop = 14; $padBottom = 26;
$max    = max(1.0, $sales !== [] ? max($sales) : 1.0);
$points = [];
$i      = 0;
foreach ($sales as $label => $value) {
    $x = $padX + $i * (($w - 2 * $padX) / max(1, count($sales) - 1));
    $y = $padTop + ($h - $padTop - $padBottom) * (1 - $value / $max);
    $points[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $label, 'value' => $value];
    $i++;
}
$polyline = implode(' ', array_map(static fn (array $p): string => $p['x'] . ',' . $p['y'], $points));
?>
<div class="admin-page-head">
    <div>
        <h2 class="admin-welcome">Welcome, <?= e(admin_display_name()) ?></h2>
        <p class="admin-page-desc">Here's what's happening with your store today.<?= $pending > 0 ? ' You have <a href="' . e(url('admin/orders.php?status=pending')) . '">' . (int) $pending . ' pending order' . ($pending === 1 ? '' : 's') . '</a>.' : '' ?></p>
    </div>
</div>

<?php if ($dbError): ?>
<div class="empty-state">
    <h2 class="empty-state-title">Dashboard unavailable</h2>
    <p class="empty-state-text">The database could not be read. Check that it is running and the schema is imported.</p>
</div>
<?php else: ?>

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
<?php if ($recent === []): ?>
        <p class="empty-state-text">No orders yet. They appear here when customers place orders.</p>
<?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr><th scope="col">#</th><th scope="col">Customer</th><th scope="col">Product</th><th scope="col" class="num">Amount</th><th scope="col">Status</th><th scope="col">Date</th></tr>
                </thead>
                <tbody>
<?php foreach ($recent as $o):
    $more = (int) $o['item_lines'] - 1;
?>
                    <tr>
                        <td><a href="<?= e(url('admin/order-details.php?id=' . (int) $o['id'])) ?>"><?= e($o['order_number']) ?></a></td>
                        <td><?= e($o['customer_name']) ?></td>
                        <td><?= e((string) $o['first_item']) ?><?= $more > 0 ? ' +' . $more . ' more' : '' ?></td>
                        <td class="num"><?= e(format_price($o['total_amount'])) ?></td>
                        <td><?= admin_status_badge((string) $o['status']) ?></td>
                        <td><?= e(admin_date((string) $o['created_at'])) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php endif; ?>
    </section>

    <div class="admin-stack">
        <section class="admin-card" aria-labelledby="sales-heading">
            <div class="admin-card-head"><h2 class="admin-card-title" id="sales-heading">Sales, Last 7 Days</h2></div>
            <svg class="sales-chart" viewBox="0 0 <?= (int) $w ?> <?= (int) $h ?>" role="img" aria-label="Sales for the last 7 days">
                <line class="chart-axis" x1="<?= (int) $padX ?>" y1="<?= (int) ($h - $padBottom) ?>" x2="<?= (int) ($w - $padX) ?>" y2="<?= (int) ($h - $padBottom) ?>"/>
                <polyline class="chart-line" points="<?= e($polyline) ?>"/>
<?php foreach ($points as $p): ?>
                <circle class="chart-dot" cx="<?= $p['x'] ?>" cy="<?= $p['y'] ?>" r="3.5"><title><?= e($p['label'] . ': ' . format_price($p['value'])) ?></title></circle>
                <text class="chart-label" x="<?= $p['x'] ?>" y="<?= (int) ($h - 8) ?>" text-anchor="middle"><?= e($p['label']) ?></text>
<?php endforeach; ?>
            </svg>
            <p class="form-hint">Cancelled orders are not counted.</p>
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
<?php endif; ?>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>