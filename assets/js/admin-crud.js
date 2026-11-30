/* Confirm before delete/remove, and block double submits (uploads). Vanilla JS. */
(function () {
    'use strict';

    document.addEventListener('click', function (e) {
        var t = e.target instanceof Element ? e.target.closest('[data-confirm]') : null;
        if (t && !window.confirm(t.getAttribute('data-confirm'))) {
            e.preventDefault();
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof Element) || !form.matches('form[data-once]')) { return; }
        if (form.getAttribute('data-busy') === '1') { e.preventDefault(); return; }
        form.setAttribute('data-busy', '1');
        Array.prototype.forEach.call(form.querySelectorAll('button[type="submit"]'), function (b) {
            setTimeout(function () { b.disabled = true; }, 0);
        });
    });

    // Back/forward cache: make the form usable again
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) { return; }
        Array.prototype.forEach.call(document.querySelectorAll('form[data-once]'), function (f) {
            f.removeAttribute('data-busy');
            Array.prototype.forEach.call(f.querySelectorAll('button[type="submit"]'), function (b) { b.disabled = false; });
        });
    });
})();