<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once INCLUDES_PATH . '/admin/admin-helpers.php';
require_once INCLUDES_PATH . '/admin/catalog-admin.php';   // admin_post_guard()
require_once INCLUDES_PATH . '/admin/order-admin.php';

$listUrl = url('admin/orders.php');
if (!is_post()) {
    redirect($listUrl);
}

$id   = (int) post_int('id', 0);
$back = $id > 0 ? url('admin/order-details.php?id=' . $id) : $listUrl;

admin_post_guard($back);   // must be logged in + valid CSRF token

$status   = post_text('status', 12);
$statuses = admin_order_status_labels();

if ($id < 1 || !isset($statuses[$status])) {
    flash_set('error', 'Invalid order or status.');
    redirect($back);
}

try {
    $order = db_select_one('SELECT order_number, status FROM orders WHERE id = :id', ['id' => $id]);
    if ($order === null) {
        flash_set('error', 'Order not found.');
        redirect($listUrl);
    }
    if ($order['status'] === $status) {
        flash_set('info', 'The status was already ' . $statuses[$status] . '.');
    } else {
        db_run('UPDATE orders SET status = :s WHERE id = :id', ['s' => $status, 'id' => $id]);
        app_log('Admin #' . admin_id() . ' set order ' . $order['order_number'] . ' from ' . $order['status'] . ' to ' . $status);
        flash_set('success', 'Order ' . $order['order_number'] . ' is now ' . $statuses[$status] . '.');
    }
} catch (Throwable $e) {
    error_log('[ORDER-STATUS] ' . $e->getMessage());
    flash_set('error', 'Could not update the order. Please try again.');
}
redirect($back);