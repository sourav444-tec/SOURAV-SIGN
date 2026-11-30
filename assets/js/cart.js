/* Real "Add to Cart": turns the existing data-demo-action="add-to-cart" buttons into a POST
   to actions/add-to-cart.php. Also saves quantity changes on the cart page. Vanilla JS. */
(function () {
    'use strict';

    var cartLink = document.querySelector('.navbar-cart');
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (!cartLink || !meta) { return; }   // without these, main.js keeps its old behaviour

    function actionUrl(name) {
        return cartLink.getAttribute('href').replace(/pages\/cart\.php.*$/, 'actions/' + name + '.php');
    }
    function field(form, name, value) {
        var i = document.createElement('input');
        i.type = 'hidden'; i.name = name; i.value = value;
        form.appendChild(i);
    }

    // Capture phase: runs before main.js and stops its "preview only" message.
    document.addEventListener('click', function (e) {
        var btn = e.target instanceof Element ? e.target.closest('[data-demo-action="add-to-cart"]') : null;
        if (!btn || btn.disabled) { return; }
        e.preventDefault();
        e.stopPropagation();

        var qty = 1;
        var src = btn.getAttribute('data-qty-source');
        var input = src ? document.querySelector(src) : null;
        if (input) { qty = Math.max(1, Math.min(parseInt(input.value, 10) || 1, parseInt(input.max, 10) || 99)); }

        var form = document.createElement('form');
        form.method = 'post';
        form.action = actionUrl('add-to-cart');
        field(form, 'csrf_token', meta.getAttribute('content') || '');
        field(form, 'product_id', btn.getAttribute('data-product-id') || '');
        field(form, 'quantity', String(qty));
        field(form, 'back', window.location.pathname + window.location.search);
        document.body.appendChild(form);
        btn.disabled = true;
        form.submit();
    }, true);

    // Cart page: save quantity changes shortly after the last change.
    var cartForm = document.querySelector('[data-cart-form]');
    if (cartForm) {
        var timer = null;
        var save = function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (cartForm.requestSubmit) { cartForm.requestSubmit(); } else { cartForm.submit(); }
            }, 900);
        };
        cartForm.addEventListener('click', function (e) {
            if (e.target instanceof Element && e.target.closest('[data-qty-minus], [data-qty-plus]')) { save(); }
        });
        cartForm.addEventListener('change', function (e) {
            if (e.target instanceof Element && e.target.matches('[data-qty-input]')) { save(); }
        });
    }
})();