/* =====================================================================
   Sourav's Stamp – main.js (vanilla JavaScript, no libraries)
   Frontend interactions only. Nothing here saves a cart, places an order
   or talks to a server. PHP stays the authority for all real validation.
   ===================================================================== */
(function () {
    'use strict';

    // Turns on the CSS rules that depend on JavaScript (tabs, hamburger, gallery arrows).
    document.documentElement.classList.add('js');

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    /* ------------------------------------------------------------------
       1. Mobile navigation
       ------------------------------------------------------------------ */
    var navToggle = $('.navbar-toggle');
    var navMenu = document.getElementById('navbar-menu');

    function setMenu(open) {
        if (!navToggle || !navMenu) { return; }
        navMenu.classList.toggle('is-open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    function menuIsOpen() { return !!navMenu && navMenu.classList.contains('is-open'); }

    if (window.matchMedia) {
        var desktopQuery = window.matchMedia('(min-width: 961px)');
        var onBreakpoint = function (e) { if (e.matches) { setMenu(false); } };
        if (desktopQuery.addEventListener) { desktopQuery.addEventListener('change', onBreakpoint); }
    }

    /* ------------------------------------------------------------------
       2. Preview-only message (used by the demo cart buttons)
       ------------------------------------------------------------------ */
    var toast = null;
    var toastTimer = null;

    function showPreviewMessage(text) {
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'flash flash-warning';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            toast.hidden = true;
            // Minimal positioning so the message is visible wherever the page is scrolled.
            toast.style.cssText = 'position:fixed;left:50%;bottom:1.25rem;transform:translateX(-50%);' +
                'z-index:200;width:calc(100% - 2rem);max-width:480px;margin:0;' +
                'background:var(--color-surface);box-shadow:0 10px 30px rgba(0,0,0,.6);';
            document.body.appendChild(toast);
        }
        toast.textContent = text;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.hidden = true; }, 6000);
    }

    /* ------------------------------------------------------------------
       3. Galleries
       ------------------------------------------------------------------ */

    // 3a. Homepage store gallery: [data-gallery] with slides, thumbs, dots, arrows
    function showSlide(gallery, index) {
        var slides = $$('[data-gallery-slide]', gallery);
        if (!slides.length) { return; }
        var i = ((index % slides.length) + slides.length) % slides.length;

        slides.forEach(function (s, n) { s.classList.toggle('is-active', n === i); });
        $$('[data-gallery-dot]', gallery).forEach(function (d) {
            var on = Number(d.getAttribute('data-gallery-dot')) === i;
            d.classList.toggle('is-active', on);
            d.setAttribute('aria-current', on ? 'true' : 'false');
        });
        $$('[data-gallery-thumb]', gallery).forEach(function (t) {
            t.classList.toggle('is-active', Number(t.getAttribute('data-gallery-thumb')) === i);
        });
    }
    function currentSlide(gallery) {
        var slides = $$('[data-gallery-slide]', gallery);
        for (var n = 0; n < slides.length; n++) {
            if (slides[n].classList.contains('is-active')) { return n; }
        }
        return 0;
    }

    // 3b. Product page gallery: thumbnails carry data-image-src / data-image-alt
    function setMainImage(gallery, thumb) {
        var src = thumb.getAttribute('data-image-src');
        var main = $('[data-gallery-main]', gallery);
        if (!src || !main) { return; }                     // ignore empty sources

        var img = $('img', main);
        if (!img) {                                        // main area showed a placeholder box
            main.textContent = '';
            img = document.createElement('img');
            img.className = 'product-gallery-main-img';
            img.decoding = 'async';
            main.appendChild(img);
        }
        img.src = src;
        img.alt = thumb.getAttribute('data-image-alt') || '';

        $$('[data-gallery-thumb]', gallery).forEach(function (t) {
            var on = (t === thumb);
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }
    function stepProductGallery(gallery, direction) {
        var thumbs = $$('[data-gallery-thumb]', gallery).filter(function (t) {
            return !!t.getAttribute('data-image-src');
        });
        if (thumbs.length < 2) { return; }
        var current = 0;
        thumbs.forEach(function (t, n) { if (t.classList.contains('is-active')) { current = n; } });
        setMainImage(gallery, thumbs[(current + direction + thumbs.length) % thumbs.length]);
    }

    /* ------------------------------------------------------------------
       4. Tabs
       ------------------------------------------------------------------ */
    function activateTab(button, setFocus) {
        var box = button.closest('[data-tabs]');
        if (!box) { return; }
        $$('[data-tab-target]', box).forEach(function (b) {
            var on = (b === button);
            var panel = document.getElementById(b.getAttribute('data-tab-target'));
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
            b.setAttribute('tabindex', on ? '0' : '-1');
            if (panel) { panel.classList.toggle('is-active', on); }
        });
        if (setFocus) { button.focus(); }
    }

    /* ------------------------------------------------------------------
       5. Quantity controls and cart totals (display only)
       ------------------------------------------------------------------ */
    function qtyLimits(input) {
        var max = parseInt(input.getAttribute('max'), 10);
        return { min: 1, max: isNaN(max) ? Infinity : max };
    }
    function readQty(input) {
        var lim = qtyLimits(input);
        var n = Math.floor(Number(input.value));
        if (!isFinite(n) || n < lim.min) { n = lim.min; }
        return Math.min(n, lim.max);
    }

    // Same style as PHP format_price(): whole rupees without decimals.
    var moneyWhole = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', minimumFractionDigits: 0, maximumFractionDigits: 0 });
    var moneyFull = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', minimumFractionDigits: 2, maximumFractionDigits: 2 });
    function formatMoney(value) {
        value = Math.round(value * 100) / 100;
        return (Math.floor(value) === value ? moneyWhole : moneyFull).format(value);
    }

    function updateCart() {
        var items = $$('[data-cart-item]');
        if (!items.length) { return; }
        var subtotal = 0;
        var count = 0;

        items.forEach(function (item) {
            var input = $('[data-qty-input]', item);
            var price = parseFloat(item.getAttribute('data-unit-price'));
            if (!input || isNaN(price)) { return; }
            var qty = readQty(input);
            var line = price * qty;
            subtotal += line;
            count += qty;
            $$('[data-line-total]', item).forEach(function (el) { el.textContent = formatMoney(line); });
        });

        $$('[data-cart-subtotal]').forEach(function (el) { el.textContent = formatMoney(subtotal); });
        $$('[data-cart-total]').forEach(function (el) { el.textContent = formatMoney(subtotal); });
        $$('[data-cart-item-count]').forEach(function (el) { el.textContent = String(count); });
    }

    function stepQuantity(button, delta) {
        var box = button.closest('[data-quantity]');
        var input = box && $('[data-qty-input]', box);
        if (!input) { return; }
        var lim = qtyLimits(input);
        input.value = Math.min(Math.max(readQty(input) + delta, lim.min), lim.max);
        updateCart();
    }

    /* ------------------------------------------------------------------
       6. Form validation (browser-side convenience only)
       ------------------------------------------------------------------ */
    var rules = {
        phone: function (v) { return /^(?:\+?91[\s-]?)?[6-9]\d{9}$/.test(v); },
        email: function (v) { return v.length <= 254 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); },
        pin: function (v) { return /^[1-9]\d{5}$/.test(v.replace(/\s+/g, '')); }
    };
    var messages = {
        phone: 'Enter a valid 10-digit Indian mobile number.',
        email: 'Enter a valid email address, or leave this blank.',
        pin: 'Enter a valid 6-digit PIN code.'
    };

    // Returns an error message, or '' when the field is fine.
    function fieldError(field) {
        var value = field.value.trim();
        var type = field.getAttribute('data-validate');

        if (value === '') {
            if (!field.required) { return ''; }
            return (type && messages[type]) ? messages[type] : 'This field is required.';
        }
        if (type && rules[type] && !rules[type](value)) { return messages[type]; }
        if (field.minLength > 0 && value.length < field.minLength) {
            return 'Please enter at least ' + field.minLength + ' characters.';
        }
        return '';
    }

    function setFieldError(field, message) {
        var id = 'error-' + (field.name || field.id);
        var group = field.closest('.form-group');
        var note = document.getElementById(id);
        var described = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (t) { return t && t !== id; });

        if (message) {
            if (!note) {
                note = document.createElement('p');
                note.className = 'field-error';
                note.id = id;
                field.insertAdjacentElement('afterend', note);
            }
            note.textContent = message;
            described.push(id);
            field.setAttribute('aria-invalid', 'true');
            if (group) { group.classList.add('has-error'); }
        } else {
            if (note) { note.remove(); }
            field.removeAttribute('aria-invalid');
            if (group) { group.classList.remove('has-error'); }
        }

        if (described.length) { field.setAttribute('aria-describedby', described.join(' ')); }
        else { field.removeAttribute('aria-describedby'); }
    }

    function updateCharCounter(field) {
        var group = field.closest('.form-group');
        var out = group && $('[data-char-counter-output]', group);
        if (out) { out.textContent = field.value.length + ' / ' + field.getAttribute('data-char-counter'); }
    }

    /* ------------------------------------------------------------------
       Event listeners (delegated: one listener per event type)
       ------------------------------------------------------------------ */
    document.addEventListener('click', function (e) {
        var t = e.target;
        if (!(t instanceof Element)) { return; }

        // --- Mobile navigation ---
        if (navToggle && t.closest('.navbar-toggle') === navToggle) {
            setMenu(!menuIsOpen());
            return;
        }
        if (menuIsOpen()) {
            if (t.closest('#navbar-menu a') || !t.closest('.navbar')) { setMenu(false); }
        }

        // --- Demo cart buttons (preview only) ---
        var demo = t.closest('[data-demo-action]');
        if (demo) {
            var action = demo.getAttribute('data-demo-action');
            if (action === 'add-to-cart') {
                var name = demo.getAttribute('data-product-name') || 'This product';
                var src = demo.getAttribute('data-qty-source');
                var qtyInput = src ? $(src) : null;
                var qtyText = qtyInput ? ' (quantity ' + readQty(qtyInput) + ')' : '';
                showPreviewMessage('Preview only: "' + name + '"' + qtyText + ' was NOT added. The cart is not active yet.');
            } else if (action === 'remove-from-cart') {
                showPreviewMessage('Preview only: nothing was removed. Removing items will work once the cart is active.');
            }
            return;
        }

        // --- Quantity buttons ---
        var minus = t.closest('[data-qty-minus]');
        if (minus) { stepQuantity(minus, -1); return; }
        var plus = t.closest('[data-qty-plus]');
        if (plus) { stepQuantity(plus, 1); return; }

        // --- Tabs ---
        var tab = t.closest('[data-tab-target]');
        if (tab) { activateTab(tab, false); return; }

        // --- Galleries ---
        var productGallery = t.closest('[data-product-gallery]');
        if (productGallery) {
            var pThumb = t.closest('[data-gallery-thumb]');
            if (pThumb) { setMainImage(productGallery, pThumb); return; }
            if (t.closest('[data-gallery-prev]')) { stepProductGallery(productGallery, -1); return; }
            if (t.closest('[data-gallery-next]')) { stepProductGallery(productGallery, 1); return; }
            var pDot = t.closest('[data-gallery-dot]');
            if (pDot) {
                var target = $$('[data-gallery-thumb]', productGallery)[Number(pDot.getAttribute('data-gallery-dot'))];
                if (target) { setMainImage(productGallery, target); }
                return;
            }
        }
        var gallery = t.closest('[data-gallery]');
        if (gallery) {
            var gThumb = t.closest('[data-gallery-thumb]');
            var gDot = t.closest('[data-gallery-dot]');
            if (gThumb) { showSlide(gallery, Number(gThumb.getAttribute('data-gallery-thumb'))); }
            else if (gDot) { showSlide(gallery, Number(gDot.getAttribute('data-gallery-dot'))); }
            else if (t.closest('[data-gallery-prev]')) { showSlide(gallery, currentSlide(gallery) - 1); }
            else if (t.closest('[data-gallery-next]')) { showSlide(gallery, currentSlide(gallery) + 1); }
        }
    });

    document.addEventListener('keydown', function (e) {
        // Escape closes the mobile menu
        if (e.key === 'Escape' && menuIsOpen()) {
            setMenu(false);
            if (navToggle) { navToggle.focus(); }
            return;
        }

        // Arrow keys move between tabs
        var tab = e.target instanceof Element && e.target.closest('[data-tab-target]');
        if (!tab) { return; }
        var tabs = $$('[data-tab-target]', tab.closest('[data-tabs]'));
        var i = tabs.indexOf(tab);
        var next = null;
        if (e.key === 'ArrowRight') { next = tabs[(i + 1) % tabs.length]; }
        else if (e.key === 'ArrowLeft') { next = tabs[(i - 1 + tabs.length) % tabs.length]; }
        else if (e.key === 'Home') { next = tabs[0]; }
        else if (e.key === 'End') { next = tabs[tabs.length - 1]; }
        if (next) { e.preventDefault(); activateTab(next, true); }
    });

    document.addEventListener('input', function (e) {
        var f = e.target;
        if (!(f instanceof Element)) { return; }

        if (f.matches('[data-qty-input]')) { updateCart(); }        // live totals while typing
        if (f.matches('[data-char-counter]')) { updateCharCounter(f); }

        // Clear a shown error as soon as the field becomes valid
        if (f.matches('.form-control') && f.closest('[data-validate-form]') &&
            f.closest('.form-group.has-error') && fieldError(f) === '') {
            setFieldError(f, '');
        }
    });

    document.addEventListener('change', function (e) {
        var f = e.target;
        if (!(f instanceof Element)) { return; }

        // Quantity: tidy the typed value (min 1, markup max)
        if (f.matches('[data-qty-input]')) {
            f.value = readQty(f);
            updateCart();
        }

        // Catalog sorting: submit when the value changes
        var sortForm = f.closest('form[data-auto-submit]');
        if (sortForm && f.matches('select')) {
            if (sortForm.requestSubmit) { sortForm.requestSubmit(); } else { sortForm.submit(); }
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof Element) || !form.matches('[data-validate-form]')) { return; }

        var firstInvalid = null;
        $$('.form-control', form).forEach(function (field) {
            var message = fieldError(field);
            setFieldError(field, message);
            if (message && !firstInvalid) { firstInvalid = field; }
        });

        if (firstInvalid) {
            e.preventDefault();                     // stop only when something is wrong
            firstInvalid.focus();
        }
        // If everything looks fine the form goes to PHP, which validates again and decides.
    });

    /* ------------------------------------------------------------------
       Start-up
       ------------------------------------------------------------------ */
    $$('[data-char-counter]').forEach(updateCharCounter);
    updateCart();   // makes the cart totals match the quantity inputs on load
})();