<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/cart-data.php';

$back = cart_guard('pages/catalog.php');

$id  = (int) post_int('product_id', 0);
$qty = max(1, min((int) post_int('quantity', 1), CART_MAX_QTY));

$product = $id > 0
    ? db_select_one('SELECT p.name, p.in_stock FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = :id AND c.is_active = 1', ['id' => $id])
    : null;

if ($product === null) {
    flash_set('error', 'That product could not be found.');
} elseif (!(bool) $product['in_stock']) {
    flash_set('error', '“' . $product['name'] . '” is out of stock.');
} elseif (!cart_add($id, $qty)) {
    flash_set('error', 'Your cart is full. Please remove an item first.');
} else {
    flash_set('success', '“' . $product['name'] . '” was added to your cart.');
}
redirect($back);