<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/cart-data.php';

cart_guard('pages/cart.php');

if (cart_remove((int) post_int('product_id', 0))) {
    flash_set('success', 'The item was removed from your cart.');
}
redirect(url('pages/cart.php'));