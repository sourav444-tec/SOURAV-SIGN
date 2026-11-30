<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';

const CUSTOMERS_PER_PAGE = 20;

$self = url('admin/customers.php');

$search = get_text('q', 100);
$city   = get_text('city', 60);
$has    = get_text('orders', 4);
$sort   = get_text('sort', 8);
$page   = max(1, (int) get_int('page', 1));
if (!in_array($has, ['with', 'none'], true)) {
    $has = '';
}
$sorts = ['recent' => 'Newest first', 'name' => 'Name A to Z', 'spent' => 'Highest spending', 'orders' => 'Most orders'];
if (!isset($sorts[$sort])) {
    $sort = 'recent';
}

$where  = ['1 = 1'];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(c.name LIKE :s1 OR c.phone LIKE :s2 OR c.email LIKE :s3 OR c.city LIKE :s4)';
    $params += ['s1' => $like, 's2' => $like, 's3' => $like, 's4' => $like];
}
if ($city !== '') {
    $where[]        = 'c.city = :city';
    $params['city'] = $city;
}
if ($has === 'with') {
    $where[] = 'EXISTS (SELECT 1 FROM orders x WHERE x.customer_id = c.id)';
} elseif ($has === 'none') {
    $where[] = 'NOT EXISTS (SELECT 1 FROM orders x WHERE x.customer_id = c.id)';
}
$whereSql = implode(' AND ', $where);

$customers = [];
$total     = 0;
$cities    = [];
$dbError   = false;

try {
    $total = (int) (db_select_one("SELECT COUNT(*) AS c FROM customers c WHERE $whereSql", $params)['c'] ?? 0);
    $pages = max(1, (int) ceil($total / CUSTOMERS_PER_PAGE));
    $page  = min($page, $pages);

    $orderBy = match ($sort) {
        'name'   => 'c.name ASC',
        'spent'  => 'spent DESC, c.id DESC',
        'orders' => 'order_count DESC, c.id DESC',
        default  => 'c.created_at DESC, c.id DESC',
    };

    $customers = db_select_all(
        "SELECT c.id, c.name, c.phone, c.email, c.city, c.created_at,
                COUNT(o.id) AS order_count,
                COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total_amount END), 0) AS spent,
                MAX(o.created_at) AS last_order
         FROM customers c
         LEFT JOIN orders o ON o.customer_id = c.id
         WHERE $whereSql
         GROUP BY c.id, c.name, c.phone, c.email, c.city, c.created_at
         ORDER BY $orderBy
         LIMIT " . CUSTOMERS_PER_PAGE . ' OFFSET ' . (($page - 1) * CUSTOMERS_PER_PAGE),
        $params
    );
    $cities = array_column(db_select_all("SELECT DISTINCT city FROM customers WHERE city IS NOT NULL AND city <> '' ORDER BY city LIMIT 200"), 'city');
} catch (Throwable $e) {
    error_log('[CUSTOMERS] ' . $e->getMessage());
    $dbError = true;
    $pages   = 1;
}

$filtered = $search !== '' || $city !== '' || $has !== '';
$pageUrl  = static function (int $p) use ($self, $search, $city, $has, $sort): string {
    $q = array_filter(['q' => $search, 'city' => $city, 'orders' => $has, 'sort' => $sort !== 'recent' ? $sort : '', 'page' => $p > 1 ? $p : ''], static fn ($v): bool => $v !== '');
    return $self . ($q ? '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986) : '');
};

$pageTitle   = 'Customers';
$adminActive = 'customers';
$extraCss    = ['css/admin-crud.css'];
require_once INCLUDES_PATH . '/admin/header.php';
?>
<div class="admin-page-head">
    <p class="admin-page-desc">People who have placed orders or contacted you. <?= (int) $total ?> customer<?= $total === 1 ? '' : 's' ?><?= $filtered ? ' match your filters' : '' ?>.</p>
</div>

<section class="admin-card">
    <div class="admin-toolbar">
        <form class="admin-filter" action="<?= e($self) ?>" method="get">
            <label class="visually-hidden" for="customer-search">Search customers</label>
            <input class="form-control admin-search" type="search" id="customer-search" name="q" value="<?= e($search) ?>" placeholder="Name, phone, email or city..." maxlength="100">

            <label class="visually-hidden" for="filter-city">City</label>
            <select class="form-control form-select" id="filter-city" name="city">
                <option value="">All cities</option>
<?php foreach ($cities as $c): ?>
                <option value="<?= e($c) ?>"<?= $city === $c ? ' selected' : '' ?>><?= e($c) ?></option>
<?php endforeach; ?>
            </select>

            <label class="visually-hidden" for="filter-orders">Orders</label>
            <select class="form-control form-select" id="filter-orders" name="orders">
                <option value="">Any orders</option>
                <option value="with"<?= $has === 'with' ? ' selected' : '' ?>>With orders</option>
                <option value="none"<?= $has === 'none' ? ' selected' : '' ?>>No orders yet</option>
            </select>

            <label class="visually-hidden" for="filter-sort">Sort</label>
            <select class="form-control form-select" id="filter-sort" name="sort">
<?php foreach ($sorts as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-outline">Filter</button>
<?php if ($filtered || $sort !== 'recent'): ?>
            <a class="link-arrow" href="<?= e($self) ?>">Clear</a>
<?php endif; ?>
        </form>
    </div>

<?php if ($dbError): ?>
    <p class="empty-state-text">Customers could not be loaded. Check that the database is imported and running.</p>
<?php elseif ($customers === []): ?>
    <p class="empty-state-text"><?= $filtered ? 'No customers match your filters.' : 'No customers yet. They appear here after the first order.' ?></p>
<?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th scope="col">Name</th><th scope="col">Phone</th><th scope="col">Email</th><th scope="col">City</th><th scope="col" class="num">Orders</th><th scope="col" class="num">Total Spent</th><th scope="col">Last Order</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
<?php foreach ($customers as $c): ?>
                <tr>
                    <td><a href="<?= e(url('admin/customer-details.php?id=' . (int) $c['id'])) ?>"><?= e($c['name']) ?></a></td>
                    <td><?= e($c['phone']) ?></td>
                    <td><?= $c['email'] !== null && $c['email'] !== '' ? e($c['email']) : '&ndash;' ?></td>
                    <td><?= e((string) $c['city']) ?></td>
                    <td class="num"><?= (int) $c['order_count'] ?></td>
                    <td class="num"><?= e(format_price($c['spent'])) ?></td>
                    <td><?= $c['last_order'] !== null ? e(admin_date((string) $c['last_order'])) : '&ndash;' ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="icon-btn" href="<?= e(url('admin/customer-details.php?id=' . (int) $c['id'])) ?>" title="View" aria-label="View <?= e($c['name']) ?>"><?= admin_icon('eye') ?></a>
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
        <a class="filter-tab" href="<?= e($pageUrl($page - 1)) ?>" rel="prev">&laquo; Previous</a>
<?php endif; ?>
        <span class="filter-tab is-active" aria-current="page">Page <?= (int) $page ?> of <?= (int) $pages ?></span>
<?php if ($page < $pages): ?>
        <a class="filter-tab" href="<?= e($pageUrl($page + 1)) ?>" rel="next">Next &raquo;</a>
<?php endif; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>
</section>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>