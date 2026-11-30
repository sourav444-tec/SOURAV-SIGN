<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/order-admin.php';

const ORDERS_PER_PAGE = 20;

$self     = url('admin/orders.php');
$statuses = admin_order_status_labels();
$filter   = get_text('status', 12);
if (!isset($statuses[$filter])) {
    $filter = '';
}
$search = get_text('q', 100);
$page   = max(1, (int) get_int('page', 1));

$where  = ['1 = 1'];
$params = [];
if ($filter !== '') {
    $where[]          = 'o.status = :st';
    $params['st']     = $filter;
}
if ($search !== '') {
    $like    = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(o.order_number LIKE :s1 OR o.customer_name LIKE :s2 OR o.phone LIKE :s3)';
    $params += ['s1' => $like, 's2' => $like, 's3' => $like];
}
$whereSql = implode(' AND ', $where);

$orders  = [];
$counts  = [];
$total   = 0;
$pages   = 1;
$dbError = false;
try {
    foreach (db_select_all('SELECT status, COUNT(*) AS n FROM orders GROUP BY status') as $r) {
        $counts[(string) $r['status']] = (int) $r['n'];
    }
    $total = (int) (db_select_one("SELECT COUNT(*) AS c FROM orders o WHERE $whereSql", $params)['c'] ?? 0);
    $pages = max(1, (int) ceil($total / ORDERS_PER_PAGE));
    $page  = min($page, $pages);

    $orders = db_select_all(
        "SELECT o.id, o.order_number, o.customer_name, o.total_amount, o.status, o.created_at,
                (SELECT i.product_name FROM order_items i WHERE i.order_id = o.id ORDER BY i.id LIMIT 1) AS first_item,
                (SELECT COUNT(*) FROM order_items i WHERE i.order_id = o.id) AS item_lines
         FROM orders o WHERE $whereSql
         ORDER BY o.created_at DESC, o.id DESC
         LIMIT " . ORDERS_PER_PAGE . ' OFFSET ' . (($page - 1) * ORDERS_PER_PAGE),
        $params
    );
} catch (Throwable $e) {
    error_log('[ORDERS] ' . $e->getMessage());
    $dbError = true;
}

$link = static function (string $status, int $p = 1) use ($self, $search): string {
    $q = array_filter(['status' => $status, 'q' => $search, 'page' => $p > 1 ? $p : ''], static fn ($v): bool => $v !== '');
    return $self . ($q ? '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986) : '');
};

$pageTitle   = 'Manage Orders';
$adminActive = 'orders';
$extraCss    = ['css/admin-crud.css'];
require_once INCLUDES_PATH . '/admin/header.php';
?>
<div class="admin-page-head">
    <p class="admin-page-desc">See and follow up on customer orders.</p>
</div>

<section class="admin-card">
    <nav class="filter-tabs" aria-label="Filter orders by status">
        <a class="filter-tab<?= $filter === '' ? ' is-active' : '' ?>" href="<?= e($link('')) ?>"<?= $filter === '' ? ' aria-current="page"' : '' ?>>All (<?= (int) array_sum($counts) ?>)</a>
<?php foreach ($statuses as $key => $label): ?>
        <a class="filter-tab<?= $filter === $key ? ' is-active' : '' ?>" href="<?= e($link($key)) ?>"<?= $filter === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> (<?= (int) ($counts[$key] ?? 0) ?>)</a>
<?php endforeach; ?>
    </nav>

    <div class="admin-toolbar">
        <form class="admin-filter" action="<?= e($self) ?>" method="get">
<?php if ($filter !== ''): ?>
            <input type="hidden" name="status" value="<?= e($filter) ?>">
<?php endif; ?>
            <label class="visually-hidden" for="order-search">Search orders</label>
            <input class="form-control admin-search" type="search" id="order-search" name="q" value="<?= e($search) ?>" placeholder="Order number, customer or phone..." maxlength="100">
            <button type="submit" class="btn btn-outline">Search</button>
<?php if ($search !== ''): ?>
            <a class="link-arrow" href="<?= e($link($filter)) ?>">Clear</a>
<?php endif; ?>
        </form>
    </div>

<?php if ($dbError): ?>
    <p class="empty-state-text">Orders could not be loaded. Check that the database is imported and running.</p>
<?php elseif ($orders === []): ?>
    <p class="empty-state-text"><?= ($filter !== '' || $search !== '') ? 'No orders match your filters.' : 'No orders yet. They appear here when customers place orders.' ?></p>
<?php else: ?>
    <div class="table-wrap">
        <table class="admin-table" id="orders-table">
            <thead>
                <tr><th scope="col">#</th><th scope="col">Customer</th><th scope="col">Product</th><th scope="col" class="num">Amount</th><th scope="col">Status</th><th scope="col">Date</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
<?php foreach ($orders as $o):
    $more = (int) $o['item_lines'] - 1;
    $view = url('admin/order-details.php?id=' . (int) $o['id']);
?>
                <tr>
                    <td><a href="<?= e($view) ?>"><?= e($o['order_number']) ?></a></td>
                    <td><?= e($o['customer_name']) ?></td>
                    <td><?= e((string) $o['first_item']) ?><?= $more > 0 ? ' +' . $more . ' more' : '' ?></td>
                    <td class="num"><?= e(format_price($o['total_amount'])) ?></td>
                    <td><?= admin_status_badge((string) $o['status']) ?></td>
                    <td><?= e(admin_date((string) $o['created_at'])) ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="icon-btn" href="<?= e($view) ?>" title="View" aria-label="View order <?= e($o['order_number']) ?>"><?= admin_icon('eye') ?></a>
                        </div>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php if ($pages > 1): ?>
    <nav class="filter-tabs" aria-label="Pages" style="margin:1rem 0 0">
<?php if ($page > 1): ?>
        <a class="filter-tab" href="<?= e($link($filter, $page - 1)) ?>" rel="prev">&laquo; Previous</a>
<?php endif; ?>
        <span class="filter-tab is-active" aria-current="page">Page <?= (int) $page ?> of <?= (int) $pages ?></span>
<?php if ($page < $pages): ?>
        <a class="filter-tab" href="<?= e($link($filter, $page + 1)) ?>" rel="next">Next &raquo;</a>
<?php endif; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>
</section>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>