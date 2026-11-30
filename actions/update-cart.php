<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/cart-data.php';

cart_guard('pages/cart.php');

$quantities = $_POST['qty'] ?? [];
if (is_array($quantities)) {
    $inCart = cart_items();
    foreach ($quantities as $id => $q) {
        $id = (int) $id;
        $q  = filter_var($q, FILTER_VALIDATE_INT);
        if ($q === false || !isset($inCart[$id])) {
            continue;   // ignore unknown products and bad values
        }
        cart_set_quantity($id, min($q, CART_MAX_QTY));   // 0 or less removes the item
    }
}
flash_set('success', 'Your cart was updated.');
redirect(url('pages/cart.php'));