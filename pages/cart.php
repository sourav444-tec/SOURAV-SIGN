<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/cart-data.php';

$cart = cart_detail();
if ($cart['removed'] > 0) {
    flash_set('info', 'Some products are no longer available and were removed from your cart.');
}
$canCheckout = $cart['lines'] !== [] && $cart['unavailable'] === 0;

$pageTitle       = 'Shopping Cart';
$metaDescription = 'Review the items in your shopping cart at ' . STORE_NAME . '.';
$navActive       = 'cart';
$bodyClass       = 'page-cart';

require_once INCLUDES_PATH . '/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1 class="page-title">Shopping Cart</h1>
        <p class="page-subtitle">Review your selected products before checkout.</p>
    </div>
</section>

<section class="section section-cart">
    <div class="container">

<?php if ($cart['lines'] === []): ?>

        <div class="empty-state">
            <?= icon('shopping-cart', 'icon-xl') ?>
            <h2 class="empty-state-title">Your cart is empty</h2>
            <p class="empty-state-text">Browse our catalog and add products to your cart.</p>
            <a class="btn btn-primary" href="<?= e(url('pages/catalog.php')) ?>">Continue Shopping</a>
        </div>

<?php else: ?>

        <div class="cart-layout">

            <section class="cart-items" aria-labelledby="cart-items-heading">
                <h2 class="visually-hidden" id="cart-items-heading">Items in your cart</h2>

                <form class="cart-form" action="<?= e(url('actions/update-cart.php')) ?>" method="post" data-cart-form>
                    <?= csrf_field() ?>

                    <div class="cart-list-head" aria-hidden="true">
                        <span>Product</span><span>Price</span><span>Quantity</span><span>Subtotal</span><span></span>
                    </div>

                    <ul class="cart-list">
<?php foreach ($cart['lines'] as $line):
    $product = $line['product'];
    $pid     = (int) $product['id'];
    $name    = (string) $product['name'];
    $href    = url('pages/product-details.php?id=' . $pid);
?>
                        <li class="cart-item"<?= $line['available'] ? ' data-cart-item data-unit-price="' . e((string) $line['unit_price']) . '"' : '' ?> data-product-id="<?= $pid ?>">
                            <a class="cart-item-image" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
                                <?= image_or_placeholder($product['image'], $name, 'cart-item-img', $name) ?>
                            </a>

                            <div class="cart-item-info">
                                <h3 class="cart-item-title"><a href="<?= e($href) ?>"><?= e($name) ?></a></h3>
                                <p class="cart-item-category"><?= e($product['category_name']) ?></p>
<?php if (!$line['available']): ?>
                                <p class="field-error">Out of stock. Remove it to continue.</p>
<?php endif; ?>
                            </div>

                            <p class="cart-item-price" data-label="Price"><?= e(format_price($line['unit_price'])) ?></p>

                            <div class="cart-item-qty" data-label="Quantity">
<?php if ($line['available']): ?>
                                <label class="visually-hidden" for="cart-qty-<?= $pid ?>">Quantity for <?= e($name) ?></label>
                                <div class="quantity-selector" data-quantity>
                                    <button type="button" class="qty-btn" data-qty-minus aria-label="Decrease quantity of <?= e($name) ?>"><?= icon('minus') ?></button>
                                    <input class="qty-input" type="number" id="cart-qty-<?= $pid ?>" name="qty[<?= $pid ?>]" value="<?= (int) $line['quantity'] ?>"
                                           min="1" max="<?= (int) CART_MAX_QTY ?>" step="1" inputmode="numeric" data-qty-input>
                                    <button type="button" class="qty-btn" data-qty-plus aria-label="Increase quantity of <?= e($name) ?>"><?= icon('plus') ?></button>
                                </div>
<?php else: ?>
                                <span><?= (int) $line['quantity'] ?></span>
<?php endif; ?>
                            </div>

                            <p class="cart-item-subtotal" data-label="Subtotal">
                                <span data-line-total><?= e(format_price($line['line_total'])) ?></span>
                            </p>

                            <button type="submit" class="cart-item-remove" formaction="<?= e(url('actions/remove-from-cart.php')) ?>"
                                    name="product_id" value="<?= $pid ?>" aria-label="Remove <?= e($name) ?> from cart">
                                <?= icon('trash') ?>
                            </button>
                        </li>
<?php endforeach; ?>
                    </ul>

                    <div class="section-head" style="margin:1.25rem 0 0">
                        <a class="link-arrow cart-continue" href="<?= e(url('pages/catalog.php')) ?>" style="margin:0"><?= icon('arrow-left') ?> Continue Shopping</a>
                        <button type="submit" class="btn btn-outline btn-sm">Update Cart</button>
                    </div>
                </form>
            </section>

            <aside class="cart-summary" aria-labelledby="cart-summary-heading">
                <h2 class="cart-summary-title" id="cart-summary-heading">Order Summary</h2>

                <dl class="summary-list">
                    <div class="summary-row"><dt>Items</dt><dd data-cart-item-count><?= (int) $cart['item_count'] ?></dd></div>
                    <div class="summary-row"><dt>Subtotal</dt><dd data-cart-subtotal><?= e(format_price($cart['subtotal'])) ?></dd></div>
                    <div class="summary-row"><dt>Delivery / extra charges</dt><dd>To be confirmed</dd></div>
                    <div class="summary-row summary-total"><dt>Total</dt><dd data-cart-total><?= e(format_price($cart['subtotal'])) ?></dd></div>
                </dl>

<?php if ($canCheckout): ?>
                <a class="btn btn-primary btn-lg btn-block" href="<?= e(url('pages/checkout.php')) ?>">Proceed to Checkout <?= icon('chevron-right') ?></a>
<?php else: ?>
                <span class="btn btn-primary btn-lg btn-block is-disabled" aria-disabled="true">Remove out-of-stock items</span>
<?php endif; ?>
            </aside>
        </div>

<?php endif; ?>

    </div>
</section>

<?php require_once INCLUDES_PATH . '/footer.php'; ?>