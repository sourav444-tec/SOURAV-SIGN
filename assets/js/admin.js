/* Sourav's Stamp – admin.js (vanilla JS). Preview interactions only; nothing is saved. */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    /* ---- Sidebar (mobile) ---- */
    var sidebar = document.getElementById('admin-sidebar');
    var toggle = $('[data-admin-menu-toggle]');
    var overlay = $('[data-admin-overlay]');

    function setSidebar(open) {
        if (!sidebar || !toggle) { return; }
        sidebar.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (overlay) { overlay.hidden = !open; }
    }

    /* ---- Preview message ---- */
    var toast = null;
    var toastTimer = null;
    function showToast(text) {
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'flash flash-warning admin-toast';
            toast.setAttribute('role', 'status');
            toast.hidden = true;
            document.body.appendChild(toast);
        }
        toast.textContent = text;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.hidden = true; }, 5000);
    }

    /* ---- Image upload preview (browser-side convenience; the server must validate later) ---- */
    var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    var maxBytes = 2 * 1024 * 1024;
    var previewUrls = [];

    function previewFiles(input) {
        var target = $(input.getAttribute('data-image-preview'));
        if (!target) { return; }
        previewUrls.forEach(function (u) { URL.revokeObjectURL(u); });
        previewUrls = [];
        target.textContent = '';

        var files = Array.prototype.slice.call(input.files || []);
        var problem = '';
        files.forEach(function (file) {
            if (allowedTypes.indexOf(file.type) === -1) { problem = 'Only JPG, PNG or WebP images are allowed.'; }
            else if (file.size > maxBytes) { problem = 'Each image must be 2 MB or smaller.'; }
        });

        if (problem) {
            input.value = '';
            var p = document.createElement('p');
            p.className = 'field-error';
            p.textContent = problem;
            target.appendChild(p);
            return;
        }

        files.slice(0, 8).forEach(function (file) {
            var url = URL.createObjectURL(file);
            previewUrls.push(url);
            var box = document.createElement('span');
            box.className = 'preview-item';
            var img = document.createElement('img');
            img.src = url;
            img.alt = 'Selected image: ' + file.name;
            box.appendChild(img);
            target.appendChild(box);
        });
    }

    /* ---- Events (delegated) ---- */
    document.addEventListener('click', function (e) {
        var t = e.target;
        if (!(t instanceof Element)) { return; }

        if (toggle && t.closest('[data-admin-menu-toggle]')) {
            setSidebar(!(sidebar && sidebar.classList.contains('is-open')));
            return;
        }
        if (t.closest('[data-admin-overlay]')) { setSidebar(false); return; }

        var preview = t.closest('[data-admin-preview]');
        if (preview) {
            showToast(preview.getAttribute('data-admin-preview') || 'Preview only: this action is not active yet.');
            return;
        }

        var pw = t.closest('[data-toggle-password]');
        if (pw) {
            var field = $(pw.getAttribute('data-toggle-password'));
            if (field) {
                var show = field.type === 'password';
                field.type = show ? 'text' : 'password';
                pw.textContent = show ? 'Hide' : 'Show';
                pw.setAttribute('aria-pressed', show ? 'true' : 'false');
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) {
            setSidebar(false);
            if (toggle) { toggle.focus(); }
        }
    });

    document.addEventListener('input', function (e) {
        var box = e.target;
        if (!(box instanceof Element) || !box.matches('[data-table-search]')) { return; }
        var table = $(box.getAttribute('data-table-search'));
        if (!table) { return; }
        var term = box.value.trim().toLowerCase();
        $$('tbody tr', table).forEach(function (row) {
            row.hidden = term !== '' && row.textContent.toLowerCase().indexOf(term) === -1;
        });
    });

    document.addEventListener('change', function (e) {
        var input = e.target;
        if (input instanceof Element && input.matches('input[type="file"][data-image-preview]')) {
            previewFiles(input);
        }
    });
})();