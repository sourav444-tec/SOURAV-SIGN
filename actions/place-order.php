<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/cart-data.php';

$checkout = url('pages/checkout.php');
$cartUrl  = url('pages/cart.php');

if (!is_post()) {
    redirect($checkout);
}
if (!csrf_verify(csrf_request_token())) {
    flash_set('error', 'Your session expired. Please try again.');
    redirect($checkout);
}

// One-time token: a double click or refresh must not create a second order.
$token = $_POST['checkout_token'] ?? '';
$known = $_SESSION['_checkout_token'] ?? '';
if (!is_string($token) || !is_string($known) || $known === '' || !hash_equals($known, $token)) {
    if (!empty($_SESSION['last_order_id'])) {
        redirect(url('pages/order-success.php'));
    }
    flash_set('error', 'Please review your order and submit it again.');
    redirect($checkout);
}

// ---- Validate customer details ----
$values = [
    'name'    => post_text('name', 100),
    'phone'   => post_text('phone', 20),
    'email'   => post_text('email', 254),
    'address' => post_text('address', 300, true),
    'city'    => post_text('city', 60),
    'pin'     => preg_replace('/\s+/', '', post_text('pin', 10)) ?? '',
];
$errors = [];
if (mb_strlen($values['name'], 'UTF-8') < 2) {
    $errors['name'] = 'Please enter your full name.';
}
if (!is_valid_phone($values['phone'])) {
    $errors['phone'] = 'Enter a valid 10-digit Indian mobile number.';
}
if ($values['email'] !== '' && !is_valid_email($values['email'])) {
    $errors['email'] = 'Enter a valid email address, or leave this blank.';
}
if (mb_strlen($values['address'], 'UTF-8') < 10) {
    $errors['address'] = 'Please enter your full address (at least 10 characters).';
}
if (mb_strlen($values['city'], 'UTF-8') < 2) {
    $errors['city'] = 'Please enter your city.';
}
if (!preg_match('/^[1-9]\d{5}$/', $values['pin'])) {
    $errors['pin'] = 'Enter a valid 6-digit PIN code.';
}
if ($errors !== []) {
    remember_old_input($values);
    $_SESSION['_checkout_errors'] = $errors;
    redirect($checkout);
}

// ---- Cart: real products and prices from MySQL ----
try {
    $cart = cart_detail();
} catch (Throwable $e) {
    error_log('[ORDER] ' . $e->getMessage());
    flash_set('error', 'We could not process your order right now. Please try again.');
    redirect($checkout);
}
if ($cart['removed'] > 0) {
    flash_set('info', 'Some products are no longer available and were removed from your cart.');
}
if ($cart['lines'] === []) {
    flash_set('error', 'Your cart is empty.');
    redirect($cartUrl);
}
if ($cart['unavailable'] > 0) {
    flash_set('error', 'Please remove out-of-stock items from your cart before ordering.');
    redirect($cartUrl);
}

$phone = substr(preg_replace('/\D+/', '', $values['phone']) ?? '', -10);   // stored as 10 digits
$email = $values['email'] !== '' ? $values['email'] : null;

// ---- Save the customer, order and items in ONE transaction ----
try {
    $pdo = db();
    $pdo->beginTransaction();

    // Create the customer, or reuse and refresh the one with this phone number.
    db_run(
        'INSERT INTO customers (name, phone, email, address, city, pin_code) VALUES (:n, :p, :e, :a, :c, :z)
         ON DUPLICATE KEY UPDATE name = VALUES(name), email = COALESCE(VALUES(email), email), address = VALUES(address),
                                 city = VALUES(city), pin_code = VALUES(pin_code), id = LAST_INSERT_ID(id)',
        ['n' => $values['name'], 'p' => $phone, 'e' => $email, 'a' => $values['address'], 'c' => $values['city'], 'z' => $values['pin']]
    );
    $customerId = (int) $pdo->lastInsertId();

    db_run(
        'INSERT INTO orders (order_number, customer_id, customer_name, phone, email, address, city, pin_code, total_amount)
         VALUES (:t, :cid, :n, :p, :e, :a, :c, :z, :total)',
        [
            't' => 'T' . bin2hex(random_bytes(9)), 'cid' => $customerId, 'n' => $values['name'], 'p' => $phone, 'e' => $email,
            'a' => $values['address'], 'c' => $values['city'], 'z' => $values['pin'],
            'total' => number_format($cart['subtotal'], 2, '.', ''),
        ]
    );
    $orderId = (int) $pdo->lastInsertId();
    db_run('UPDATE orders SET order_number = :n WHERE id = :id', ['n' => 'SS' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT), 'id' => $orderId]);

    foreach ($cart['lines'] as $line) {
        db_run(
            'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES (:o, :p, :n, :u, :q, :t)',
            [
                'o' => $orderId, 'p' => $line['product']['id'], 'n' => $line['product']['name'],
                'u' => number_format($line['unit_price'], 2, '.', ''), 'q' => $line['quantity'],
                't' => number_format($line['line_total'], 2, '.', ''),
            ]
        );
    }
    $pdo->commit();
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    error_log('[ORDER] ' . $e->getMessage());
    remember_old_input($values);
    flash_set('error', 'We could not save your order. Nothing was ordered. Please try again.');
    redirect($checkout);
}

cart_clear();
clear_old_input();
unset($_SESSION['_checkout_token'], $_SESSION['_checkout_errors']);
$_SESSION['last_order_id'] = $orderId;
app_log('Order SS' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT) . ' placed, total ' . $cart['subtotal']);
redirect(url('pages/order-success.php'));