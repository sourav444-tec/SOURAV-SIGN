<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/cart-data.php';

$cart = cart_detail();
if ($cart['removed'] > 0) {
    flash_set('info', 'Some products are no longer available and were removed from your cart.');
}
if ($cart['lines'] === []) {
    flash_set('info', 'Your cart is empty.');
    redirect(url('pages/cart.php'));
}
if ($cart['unavailable'] > 0) {
    flash_set('error', 'Please remove out-of-stock items from your cart before ordering.');
    redirect(url('pages/cart.php'));
}

// One-time token checked by actions/place-order.php (blocks duplicate orders).
if (empty($_SESSION['_checkout_token']) || !is_string($_SESSION['_checkout_token'])) {
    $_SESSION['_checkout_token'] = bin2hex(random_bytes(16));
}
$errors = (isset($_SESSION['_checkout_errors']) && is_array($_SESSION['_checkout_errors'])) ? $_SESSION['_checkout_errors'] : [];
unset($_SESSION['_checkout_errors']);

function checkout_error_attrs(string $key, array $errors): string
{
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="error-' . $key . '"' : '';
}
function checkout_error_html(string $key, array $errors): string
{
    return isset($errors[$key]) ? '<p class="field-error" id="error-' . $key . '">' . e((string) $errors[$key]) . '</p>' : '';
}

if ($errors !== []) {
    flash_set('error', 'Please correct the highlighted fields and try again.');
}

$pageTitle       = 'Checkout';
$metaDescription = 'Enter your delivery details to place an order with ' . STORE_NAME . '.';
$navActive       = 'cart';
$bodyClass       = 'page-checkout';

require_once INCLUDES_PATH . '/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1 class="page-title">Checkout</h1>
        <p class="page-subtitle">Enter your details so we can contact you about your order.</p>
    </div>
</section>

<section class="section section-checkout">
    <div class="container">
        <div class="checkout-layout">

            <section class="checkout-card" aria-labelledby="checkout-details-heading">
                <h2 class="checkout-card-title" id="checkout-details-heading">Your Details</h2>

                <form class="checkout-form" id="checkout-form" action="<?= e(url('actions/place-order.php')) ?>" method="post" novalidate data-validate-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="checkout_token" value="<?= e($_SESSION['_checkout_token']) ?>">

                    <div class="form-group<?= isset($errors['name']) ? ' has-error' : '' ?>">
                        <label class="form-label" for="co-name">Full Name <span class="required" aria-hidden="true">*</span></label>
                        <input class="form-control" type="text" id="co-name" name="name" value="<?= old('name') ?>"
                               required minlength="2" maxlength="100" autocomplete="name"<?= checkout_error_attrs('name', $errors) ?>>
                        <?= checkout_error_html('name', $errors) ?>
                    </div>

                    <div class="form-group<?= isset($errors['phone']) ? ' has-error' : '' ?>">
                        <label class="form-label" for="co-phone">Phone Number <span class="required" aria-hidden="true">*</span></label>
                        <input class="form-control" type="tel" id="co-phone" name="phone" value="<?= old('phone') ?>"
                               required maxlength="20" inputmode="tel" autocomplete="tel" data-validate="phone"<?= checkout_error_attrs('phone', $errors) ?>>
                        <?= checkout_error_html('phone', $errors) ?>
                    </div>

                    <div class="form-group<?= isset($errors['email']) ? ' has-error' : '' ?>">
                        <label class="form-label" for="co-email">Email <span class="form-optional">(optional)</span></label>
                        <input class="form-control" type="email" id="co-email" name="email" value="<?= old('email') ?>"
                               maxlength="254" autocomplete="email" data-validate="email"<?= checkout_error_attrs('email', $errors) ?>>
                        <?= checkout_error_html('email', $errors) ?>
                    </div>

                    <div class="form-group<?= isset($errors['address']) ? ' has-error' : '' ?>">
                        <label class="form-label" for="co-address">Address <span class="required" aria-hidden="true">*</span></label>
                        <textarea class="form-control" id="co-address" name="address" rows="3"
                                  required minlength="10" maxlength="300" autocomplete="street-address"<?= checkout_error_attrs('address', $errors) ?>><?= old('address') ?></textarea>
                        <?= checkout_error_html('address', $errors) ?>
                    </div>

                    <div class="form-row">
                        <div class="form-group<?= isset($errors['city']) ? ' has-error' : '' ?>">
                            <label class="form-label" for="co-city">City <span class="required" aria-hidden="true">*</span></label>
                            <input class="form-control" type="text" id="co-city" name="city" value="<?= old('city') ?>"
                                   required minlength="2" maxlength="60" autocomplete="address-level2"<?= checkout_error_attrs('city', $errors) ?>>
                            <?= checkout_error_html('city', $errors) ?>
                        </div>

                        <div class="form-group<?= isset($errors['pin']) ? ' has-error' : '' ?>">
                            <label class="form-label" for="co-pin">PIN Code <span class="required" aria-hidden="true">*</span></label>
                            <input class="form-control" type="text" id="co-pin" name="pin" value="<?= old('pin') ?>"
                                   required maxlength="6" inputmode="numeric" autocomplete="postal-code" data-validate="pin"<?= checkout_error_attrs('pin', $errors) ?>>
                            <?= checkout_error_html('pin', $errors) ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg btn-block">Place Order</button>
                    <p class="form-note">No online payment. After placing your order you can send it to us on WhatsApp to confirm price, delivery and payment.</p>
                </form>
            </section>

            <aside class="cart-summary checkout-summary" aria-labelledby="checkout-summary-heading">
                <h2 class="cart-summary-title" id="checkout-summary-heading">Order Summary</h2>

                <ul class="summary-items">
<?php foreach ($cart['lines'] as $line): ?>
                    <li class="summary-item">
                        <span class="summary-item-name"><?= e($line['product']['name']) ?> &times; <?= (int) $line['quantity'] ?></span>
                        <span class="summary-item-price"><?= e(format_price($line['line_total'])) ?></span>
                    </li>
<?php endforeach; ?>
                </ul>

                <dl class="summary-list">
                    <div class="summary-row"><dt>Subtotal</dt><dd><?= e(format_price($cart['subtotal'])) ?></dd></div>
                    <div class="summary-row"><dt>Delivery / extra charges</dt><dd>To be confirmed</dd></div>
                    <div class="summary-row summary-total"><dt>Total</dt><dd><?= e(format_price($cart['subtotal'])) ?></dd></div>
                </dl>

                <a class="link-arrow" href="<?= e(url('pages/cart.php')) ?>"><?= icon('arrow-left') ?> Back to Cart</a>
            </aside>
        </div>
    </div>
</section>
<?php clear_old_input(); ?>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>