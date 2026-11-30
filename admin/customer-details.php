<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/catalog-admin.php';   // admin_post_guard()

$customerId = (int) get_int('id', 0);
$self       = url('admin/customer-details.php?id=' . $customerId);
$listUrl    = url('admin/customers.php');

/** SQL that reduces a stored phone to its digits, so "+91 98765-43210" matches "9876543210". */
const PHONE_DIGITS_SQL = "REPLACE(REPLACE(REPLACE(REPLACE(%s, ' ', ''), '-', ''), '+', ''), '(', '')";

$customer = null;
$dbError  = false;
try {
    $customer = $customerId > 0
        ? db_select_one('SELECT id, name, phone, email, address, city, pin_code, created_at FROM customers WHERE id = :id', ['id' => $customerId])
        : null;
} catch (Throwable $e) {
    error_log('[CUSTOMER] ' . $e->getMessage());
    $dbError = true;
}

// Last 10 digits of the customer's phone, used to find their enquiries.
$phoneKey = $customer !== null ? substr(preg_replace('/\D+/', '', (string) $customer['phone']) ?? '', -10) : '';
$msgMatch = 'RIGHT(' . sprintf(PHONE_DIGITS_SQL, 'phone') . ', 10) = :k';

/* ---------- POST: mark enquiries as read ---------- */
if (is_post()) {
    admin_post_guard($self);
    if ($customer === null || strlen($phoneKey) < 10) {
        flash_set('error', 'Customer not found.');
        redirect($listUrl);
    }
    try {
        if (post_text('action', 12) === 'read_all') {
            db_run("UPDATE contact_messages SET is_read = 1 WHERE is_read = 0 AND $msgMatch", ['k' => $phoneKey]);
            flash_set('success', 'All enquiries marked as read.');
        } elseif (post_text('action', 12) === 'read') {
            db_run("UPDATE contact_messages SET is_read = 1 WHERE id = :id AND $msgMatch", ['id' => (int) post_int('message_id', 0), 'k' => $phoneKey]);
            flash_set('success', 'Enquiry marked as read.');
        }
    } catch (Throwable $e) {
        error_log('[CUSTOMER-READ] ' . $e->getMessage());
        flash_set('error', 'Could not update the enquiry. Please try again.');
    }
    redirect($self);
}

if ($customer === null) {
    http_response_code($dbError ? 500 : 404);
}

$pageTitle   = $customer !== null ? (string) $customer['name'] : 'Customer Not Found';
$adminActive = 'customers';
$extraCss    = ['css/admin-crud.css'];
require_once INCLUDES_PATH . '/admin/header.php';

if ($customer === null): ?>
<div class="empty-state">
    <h2 class="empty-state-title"><?= $dbError ? 'Could not load customer' : 'Customer not found' ?></h2>
    <p class="empty-state-text"><?= $dbError ? 'Please check the database and try again.' : 'This customer does not exist or the link is incorrect.' ?></p>
    <a class="btn btn-primary" href="<?= e($listUrl) ?>">Back to Customers</a>
</div>
<?php
    require_once INCLUDES_PATH . '/admin/footer.php';
    return;
endif;

$orders   = [];
$messages = [];
$stats    = ['orders' => 0, 'spent' => 0.0, 'last' => null];
try {
    $orders = db_select_all(
        'SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at,
                (SELECT COALESCE(SUM(i.quantity), 0) FROM order_items i WHERE i.order_id = o.id) AS item_count
         FROM orders o WHERE o.customer_id = :id ORDER BY o.created_at DESC, o.id DESC LIMIT 200',
        ['id' => $customerId]
    );
    $s = db_select_one(
        "SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_amount END), 0) AS spent, MAX(created_at) AS last_order
         FROM orders WHERE customer_id = :id",
        ['id' => $customerId]
    );
    $stats = ['orders' => (int) ($s['n'] ?? 0), 'spent' => (float) ($s['spent'] ?? 0), 'last' => $s['last_order'] ?? null];

    if (strlen($phoneKey) >= 10) {
        $messages = db_select_all(
            "SELECT id, message, is_read, created_at FROM contact_messages WHERE $msgMatch ORDER BY created_at DESC, id DESC LIMIT 50",
            ['k' => $phoneKey]
        );
    }
} catch (Throwable $e) {
    error_log('[CUSTOMER-DETAILS] ' . $e->getMessage());
    flash_set('error', 'Some customer information could not be loaded.');
}
$unread = count(array_filter($messages, static fn (array $m): bool => empty($m['is_read'])));
?>
<div class="admin-page-head">
    <a class="link-arrow" href="<?= e($listUrl) ?>"><?= icon('arrow-left') ?> Back to Customers</a>
</div>

<ul class="stat-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <li class="stat-card stat-green"><span class="stat-icon"><?= admin_icon('clipboard', 'icon-lg') ?></span><span><span class="stat-label">Orders</span><strong class="stat-value"><?= (int) $stats['orders'] ?></strong></span></li>
    <li class="stat-card stat-gold"><span class="stat-icon"><?= admin_icon('rupee', 'icon-lg') ?></span><span><span class="stat-label">Total spent</span><strong class="stat-value"><?= e(format_price($stats['spent'])) ?></strong></span></li>
    <li class="stat-card stat-blue"><span class="stat-icon"><?= admin_icon('clock', 'icon-lg') ?></span><span><span class="stat-label">Last order</span><strong class="stat-value"><?= $stats['last'] !== null ? e(admin_date((string) $stats['last'])) : '&ndash;' ?></strong></span></li>
</ul>

<div class="admin-grid">
    <div class="admin-stack">
        <section class="admin-card" aria-labelledby="cd-orders-heading">
            <h2 class="admin-card-title" id="cd-orders-heading">Orders</h2>
<?php if ($orders === []): ?>
            <p class="empty-state-text">This customer has not placed any orders yet.</p>
<?php else: ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col" class="num">Items</th><th scope="col" class="num">Amount</th><th scope="col">Status</th></tr></thead>
                    <tbody>
<?php foreach ($orders as $o): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/order-details.php?id=' . (int) $o['id'])) ?>"><?= e($o['order_number']) ?></a></td>                            <td><?= e(admin_date((string) $o['created_at'])) ?></td>
                            <td class="num"><?= (int) $o['item_count'] ?></td>
                            <td class="num"><?= e(format_price($o['total_amount'])) ?></td>
                            <td><?= admin_status_badge((string) $o['status']) ?></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php endif; ?>
        </section>

        <section class="admin-card" aria-labelledby="cd-msg-heading">
            <div class="admin-card-head">
                <h2 class="admin-card-title" id="cd-msg-heading">Enquiries<?= $unread > 0 ? ' (' . (int) $unread . ' unread)' : '' ?></h2>
<?php if ($unread > 0): ?>
                <form class="inline-form" action="<?= e($self) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="read_all">
                    <button type="submit" class="btn btn-outline btn-sm">Mark all as read</button>
                </form>
<?php endif; ?>
            </div>
<?php if ($messages === []): ?>
            <p class="empty-state-text">No contact-form enquiries found for this phone number.</p>
<?php else: ?>
            <ul class="detail-list">
<?php foreach ($messages as $m): ?>
                <li style="display:block;padding-bottom:.9rem;border-bottom:1px solid var(--gold-a14)">
                    <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;font-size:.8rem;color:var(--color-text-muted)">
                        <span><?= e(admin_date((string) $m['created_at'])) ?> <?= empty($m['is_read']) ? '<span class="status status-pending">New</span>' : '' ?></span>
<?php if (empty($m['is_read'])): ?>
                        <form class="inline-form" action="<?= e($self) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="read">
                            <input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="btn-text">Mark as read</button>
                        </form>
<?php endif; ?>
                    </div>
                    <p style="margin:.4rem 0 0;overflow-wrap:anywhere"><?= nl2br(e($m['message'])) ?></p>
                </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
        </section>
    </div>

    <section class="admin-card" aria-labelledby="cd-info-heading">
        <h2 class="admin-card-title" id="cd-info-heading">Customer Details</h2>
        <dl class="detail-list">
            <div><dt>Name</dt><dd><?= e($customer['name']) ?></dd></div>
            <div><dt>Phone</dt><dd><?= e($customer['phone']) ?></dd></div>
            <div><dt>Email</dt><dd><?= $customer['email'] ? '<a href="mailto:' . e($customer['email']) . '">' . e($customer['email']) . '</a>' : '&ndash;' ?></dd></div>
            <div><dt>Address</dt><dd><?= $customer['address'] ? e($customer['address']) : '&ndash;' ?></dd></div>
            <div><dt>City</dt><dd><?= $customer['city'] ? e($customer['city']) : '&ndash;' ?></dd></div>
            <div><dt>PIN code</dt><dd><?= $customer['pin_code'] ? e($customer['pin_code']) : '&ndash;' ?></dd></div>
            <div><dt>Customer since</dt><dd><?= e(admin_date((string) $customer['created_at'])) ?></dd></div>
        </dl>
    </section>
</div>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>