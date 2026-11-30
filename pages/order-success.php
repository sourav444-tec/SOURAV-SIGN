<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

// Only the order placed in THIS browser session can be shown.
$orderId = (int) ($_SESSION['last_order_id'] ?? 0);
$order   = null;
$items   = [];
if ($orderId > 0) {
    $order = db_select_one(
        'SELECT id, order_number, customer_name, phone, address, city, pin_code, total_amount FROM orders WHERE id = :id',
        ['id' => $orderId]
    );
    if ($order !== null) {
        $items = db_select_all('SELECT product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = :id ORDER BY id', ['id' => $orderId]);
    }
}
if ($order === null) {
    flash_set('info', 'There is no recent order to show.');
    redirect(url('pages/catalog.php'));
}

$pageTitle       = 'Order Confirmation';
$metaDescription = 'Your order with ' . STORE_NAME . '.';
$navActive       = 'cart';
$bodyClass       = 'page-order-success';

require_once INCLUDES_PATH . '/header.php';

// WhatsApp message built from the SAVED order (not from the browser).
$lines = ['Hello, I placed order ' . $order['order_number'] . ' on ' . STORE_NAME . '.', ''];
foreach ($items as $it) {
    $lines[] = '- ' . $it['product_name'] . ' x ' . (int) $it['quantity'] . ' = ' . format_price($it['line_total']);
}
$lines[] = '';
$lines[] = 'Total: ' . format_price($order['total_amount']);
$lines[] = 'Name: ' . $order['customer_name'];
$lines[] = 'Phone: ' . $order['phone'];
$lines[] = 'Address: ' . $order['address'] . ', ' . $order['city'] . ' - ' . $order['pin_code'];
$lines[] = '';
$lines[] = 'Please confirm my order and share the payment details.';

$hasWhatsApp = store_whatsapp_number() !== '';
$waUrl       = store_whatsapp_url(implode("\n", $lines));
?>

<section class="section section-success">
    <div class="container container-narrow">
        <div class="success-card">
            <span class="success-icon"><?= icon('check', 'icon-xl') ?></span>
            <p class="eyebrow">Order Confirmation</p>
            <h1 class="success-title">Thank You for Your Order</h1>
            <p class="success-text">
                Your order was saved. Please send it to us on WhatsApp so we can confirm the details and payment.
                <?= e(STORE_NAME) ?> will contact you.
            </p>

            <dl class="success-details">
                <div class="summary-row"><dt>Order number</dt><dd><?= e($order['order_number']) ?></dd></div>
                <div class="summary-row"><dt>Name</dt><dd><?= e($order['customer_name']) ?></dd></div>
                <div class="summary-row"><dt>Phone</dt><dd><?= e($order['phone']) ?></dd></div>
                <div class="summary-row"><dt>Deliver to</dt><dd><?= e($order['address'] . ', ' . $order['city'] . ' - ' . $order['pin_code']) ?></dd></div>
            </dl>

            <ul class="summary-items success-details">
<?php foreach ($items as $it): ?>
                <li class="summary-item">
                    <span class="summary-item-name"><?= e($it['product_name']) ?> &times; <?= (int) $it['quantity'] ?></span>
                    <span class="summary-item-price"><?= e(format_price($it['line_total'])) ?></span>
                </li>
<?php endforeach; ?>
                <li class="summary-item"><strong>Total</strong><strong><?= e(format_price($order['total_amount'])) ?></strong></li>
            </ul>

            <section class="success-steps" aria-labelledby="success-steps-heading">
                <h2 class="success-steps-title" id="success-steps-heading">What happens next</h2>
                <ol class="steps-list">
                    <li>Send your order to us on WhatsApp using the button below.</li>
                    <li>We confirm the products, price and delivery with you.</li>
                    <li>Payment is arranged with you on WhatsApp. There is no online payment.</li>
                </ol>
            </section>

            <div class="success-actions">
<?php if ($hasWhatsApp): ?>
                <a class="btn btn-whatsapp" href="<?= e($waUrl) ?>"<?= external_link_attrs($waUrl) ?>><?= icon('whatsapp') ?> Send Order on WhatsApp</a>
<?php else: ?>
                <a class="btn btn-primary" href="<?= e(url('pages/contact.php')) ?>">Contact Us About Order <?= e($order['order_number']) ?></a>
<?php endif; ?>
                <a class="btn btn-outline" href="<?= e(url('pages/catalog.php')) ?>">Continue Shopping</a>
                <a class="btn btn-outline" href="<?= e(url('')) ?>">Back to Home</a>
            </div>
<?php if (!$hasWhatsApp): ?>
            <p class="form-note">The shop's WhatsApp number is not set up yet. Please quote your order number when you contact us.</p>
<?php endif; ?>
        </div>
    </div>
</section>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>