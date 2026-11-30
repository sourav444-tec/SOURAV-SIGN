<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/order-admin.php';

$orderId = (int) get_int('id', 0);
$listUrl = url('admin/orders.php');
$order   = null;
$items   = [];
$dbError = false;

try {
    if ($orderId > 0) {
        $order = db_select_one(
            'SELECT id, order_number, customer_id, customer_name, phone, email, address, city, pin_code, total_amount, status, notes, created_at, updated_at
             FROM orders WHERE id = :id',
            ['id' => $orderId]
        );
        if ($order !== null) {
            $items = db_select_all('SELECT product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = :id ORDER BY id', ['id' => $orderId]);
        }
    }
} catch (Throwable $e) {
    error_log('[ORDER-DETAILS] ' . $e->getMessage());
    $dbError = true;
}
if ($order === null) {
    http_response_code($dbError ? 500 : 404);
}

$pageTitle   = $order !== null ? 'Order ' . $order['order_number'] : 'Order Not Found';
$adminActive = 'orders';
$extraCss    = ['css/admin-crud.css'];
require_once INCLUDES_PATH . '/admin/header.php';

if ($order === null): ?>
<div class="empty-state">
    <h2 class="empty-state-title"><?= $dbError ? 'Could not load order' : 'Order not found' ?></h2>
    <p class="empty-state-text"><?= $dbError ? 'Please check the database and try again.' : 'This order does not exist or the link is incorrect.' ?></p>
    <a class="btn btn-primary" href="<?= e($listUrl) ?>">Back to Orders</a>
</div>
<?php
    require_once INCLUDES_PATH . '/admin/footer.php';
    return;
endif;

$statuses = admin_order_status_labels();
$label    = $statuses[$order['status']] ?? (string) $order['status'];
$waUrl    = admin_customer_whatsapp_url(
    (string) $order['phone'],
    'Hello ' . $order['customer_name'] . ', this is ' . STORE_NAME . ' about your order ' . $order['order_number']
    . ' (total ' . format_price($order['total_amount']) . '). Current status: ' . $label . '.'
);
?>
<div class="admin-page-head">
    <a class="link-arrow" href="<?= e($listUrl) ?>"><?= icon('arrow-left') ?> Back to Orders</a>
    <?= admin_status_badge((string) $order['status']) ?>
</div>

<div class="admin-grid">
    <section class="admin-card" aria-labelledby="order-items-heading">
        <h2 class="admin-card-title" id="order-items-heading">Items &middot; <?= e(admin_datetime((string) $order['created_at'])) ?></h2>
<?php if ($items === []): ?>
        <p class="empty-state-text">No items are saved for this order.</p>
<?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th scope="col">Product</th><th scope="col" class="num">Price</th><th scope="col" class="num">Qty</th><th scope="col" class="num">Subtotal</th></tr></thead>
                <tbody>
<?php foreach ($items as $it): ?>
                    <tr>
                        <td><?= e($it['product_name']) ?></td>
                        <td class="num"><?= e(format_price($it['unit_price'])) ?></td>
                        <td class="num"><?= (int) $it['quantity'] ?></td>
                        <td class="num"><?= e(format_price($it['line_total'])) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
                <tfoot><tr><th scope="row" colspan="3" class="num">Total</th><td class="num"><strong><?= e(format_price($order['total_amount'])) ?></strong></td></tr></tfoot>
            </table>
        </div>
<?php endif; ?>
<?php if ($order['notes']): ?>
        <p class="form-hint">Notes: <?= e($order['notes']) ?></p>
<?php endif; ?>
    </section>

    <div class="admin-stack">
        <section class="admin-card" aria-labelledby="order-customer-heading">
            <h2 class="admin-card-title" id="order-customer-heading">Customer</h2>
            <dl class="detail-list">
                <div><dt>Order</dt><dd><?= e($order['order_number']) ?></dd></div>
                <div><dt>Name</dt><dd><?= $order['customer_id'] ? '<a href="' . e(url('admin/customer-details.php?id=' . (int) $order['customer_id'])) . '">' . e($order['customer_name']) . '</a>' : e($order['customer_name']) ?></dd></div>
                <div><dt>Phone</dt><dd><?= e($order['phone']) ?></dd></div>
                <div><dt>Email</dt><dd><?= $order['email'] ? '<a href="mailto:' . e($order['email']) . '">' . e($order['email']) . '</a>' : '&ndash;' ?></dd></div>
                <div><dt>Address</dt><dd><?= e($order['address']) ?></dd></div>
                <div><dt>City</dt><dd><?= e($order['city']) ?> - <?= e($order['pin_code']) ?></dd></div>
            </dl>
<?php if ($waUrl !== ''): ?>
            <a class="btn btn-whatsapp btn-block" href="<?= e($waUrl) ?>"<?= external_link_attrs($waUrl) ?> style="margin-top:1rem"><?= icon('whatsapp') ?> Message Customer on WhatsApp</a>
            <p class="form-hint">Opens WhatsApp with a ready message. Nothing is sent until you press send.</p>
<?php else: ?>
            <p class="form-hint">The saved phone number is not usable for WhatsApp.</p>
<?php endif; ?>
        </section>

        <section class="admin-card" aria-labelledby="order-status-heading">
            <h2 class="admin-card-title" id="order-status-heading">Update Status</h2>
            <form class="admin-form" action="<?= e(url('actions/admin/order-process.php')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                <div class="form-group">
                    <label class="form-label" for="order-status">Order status</label>
                    <select class="form-control form-select" id="order-status" name="status">
<?php foreach ($statuses as $key => $text): ?>
                        <option value="<?= e($key) ?>"<?= $order['status'] === $key ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Update Status</button>
                <p class="form-hint">Last updated: <?= e(admin_datetime((string) $order['updated_at'])) ?></p>
            </form>
        </section>
    </div>
</div>
<?php require_once INCLUDES_PATH . '/admin/footer.php'; ?>