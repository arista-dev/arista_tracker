/* Arista Tracker - small UI helpers for the prototype (no backend calls). */
(function () {
    'use strict';

    // Sidebar toggle: fold on desktop, off-canvas drawer on mobile
    var DESKTOP = 992;
    var root = document.documentElement;

    function setFolded(folded) {
        if (folded) root.setAttribute('data-bs-sidebar', 'folded-hover');
        else root.removeAttribute('data-bs-sidebar');
        try { localStorage.setItem('tabler-sidebar', folded ? 'folded-hover' : 'default'); } catch (e) {}
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (window.innerWidth >= DESKTOP) {
                setFolded(!(root.getAttribute('data-bs-sidebar') || '').startsWith('folded'));
            } else {
                document.body.classList.toggle('sidebar-open');
            }
        });
    });

    document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
        el.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.body.classList.remove('sidebar-open');
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= DESKTOP) {
            document.body.classList.remove('sidebar-open');
            var saved = null;
            try { saved = localStorage.getItem('tabler-sidebar'); } catch (e) {}
            if (saved === 'folded-hover') root.setAttribute('data-bs-sidebar', 'folded-hover');
        } else if ((root.getAttribute('data-bs-sidebar') || '').startsWith('folded')) {
            // folded mode only makes sense on desktop; keep the saved preference
            root.removeAttribute('data-bs-sidebar');
        }
    });

    // Submit buttons: disable and show a spinner while the form is sending.
    // Runs on document (after inline onsubmit handlers), so a cancelled
    // confirm() or a browser validation error never locks the form.
    // Opt out with <form data-no-loading>.
    var LOADING_ATTR = 'data-loading';

    function setLoading(btn) {
        if (btn.hasAttribute(LOADING_ATTR)) return;
        btn.setAttribute(LOADING_ATTR, '');
        btn.dataset.originalHtml = btn.innerHTML;
        btn.style.minWidth = btn.offsetWidth + 'px';
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' +
            (btn.textContent.trim() ? 'Memproses…' : '');
        btn.disabled = true;
    }

    function resetLoading(root) {
        (root || document).querySelectorAll('[' + LOADING_ATTR + ']').forEach(function (btn) {
            btn.removeAttribute(LOADING_ATTR);
            if (btn.dataset.originalHtml !== undefined) btn.innerHTML = btn.dataset.originalHtml;
            btn.style.minWidth = '';
            btn.disabled = false;
        });
        (root || document).querySelectorAll('input[data-submitter-copy]').forEach(function (i) { i.remove(); });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || form.hasAttribute('data-no-loading')) return;

        // A disabled button is not sent, so keep its name/value (e.g. action=advance)
        var submitter = e.submitter;
        if (submitter && submitter.name) {
            var copy = document.createElement('input');
            copy.type = 'hidden';
            copy.name = submitter.name;
            copy.value = submitter.value;
            copy.setAttribute('data-submitter-copy', '');
            form.appendChild(copy);
        }

        // Lock every button of this form (also submit buttons outside it with form="id")
        var buttons = Array.prototype.slice.call(form.querySelectorAll('button, input[type=submit]'));
        if (form.id) {
            buttons = buttons.concat(Array.prototype.slice.call(document.querySelectorAll('[form="' + form.id + '"]')));
        }
        buttons.forEach(function (btn) {
            var isSubmit = btn.type === 'submit';
            if (btn === submitter || (!submitter && isSubmit && btn === buttons.filter(function (b) { return b.type === 'submit'; })[0])) {
                setLoading(btn);
            } else {
                btn.disabled = true;
                btn.setAttribute(LOADING_ATTR, '');
            }
        });
    });

    // Back button (page restored from cache): unlock the buttons again
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) resetLoading();
    });

    // Linked dropdowns: Brand -> Tipe Unit -> Warna, from the JSON in [data-unit-tree]
    document.querySelectorAll('[data-unit-picker]').forEach(function (box) {
        var treeEl = box.querySelector('[data-unit-tree]');
        var brand = box.querySelector('[data-unit-brand]');
        var type = box.querySelector('[data-unit-type]');
        var color = box.querySelector('[data-unit-color]');
        if (!treeEl || !brand || !type || !color) return;
        var tree = [];
        try { tree = JSON.parse(treeEl.textContent) || []; } catch (e) { tree = []; }

        function fill(select, items, placeholder, wanted) {
            select.innerHTML = '';
            var first = document.createElement('option');
            first.value = '';
            first.textContent = placeholder;
            select.appendChild(first);
            (items || []).forEach(function (it) {
                var o = document.createElement('option');
                o.value = it.id;
                o.textContent = it.name;
                select.appendChild(o);
            });
            // data-locked (edit modal, value already saved) keeps the select disabled
            select.disabled = select.dataset.locked === '1' || !items || items.length === 0;
            if (wanted && select.querySelector('option[value="' + wanted + '"]')) select.value = wanted;
        }
        function find(list, id) {
            return (list || []).filter(function (x) { return String(x.id) === String(id); })[0];
        }
        function onBrand(wantedType, wantedColor) {
            var b = find(tree, brand.value);
            fill(type, b && b.unit_types, b ? '-- Pilih Tipe Unit --' : '-- Pilih brand dulu --', wantedType);
            onType(wantedColor);
        }
        function onType(wantedColor) {
            var b = find(tree, brand.value);
            var t = b && find(b.unit_types, type.value);
            fill(color, t && t.colors, t ? '-- Pilih Warna --' : '-- Pilih tipe dulu --', wantedColor);
        }

        brand.addEventListener('change', function () { onBrand(); });
        type.addEventListener('change', function () { onType(); });

        // After a validation error, restore what was picked
        if (brand.dataset.old) brand.value = brand.dataset.old;
        onBrand(type.dataset.old, color.dataset.old);
    });

    // Linked dropdowns: Company -> Branch, from the JSON in [data-branch-tree]
    document.querySelectorAll('[data-branch-picker]').forEach(function (box) {
        var treeEl = box.querySelector('[data-branch-tree]');
        var company = box.querySelector('[data-branch-company]');
        var branch = box.querySelector('[data-branch-select]');
        if (!treeEl || !company || !branch) return;
        var tree = [];
        try { tree = JSON.parse(treeEl.textContent) || []; } catch (e) { tree = []; }

        function fillBranches(wanted) {
            var c = tree.filter(function (x) { return String(x.id) === String(company.value); })[0];
            var items = c ? c.branches : [];
            branch.innerHTML = '';
            var first = document.createElement('option');
            first.value = '';
            first.textContent = c ? '-- Pilih Branch --' : '-- Pilih company dulu --';
            branch.appendChild(first);
            items.forEach(function (it) {
                var o = document.createElement('option');
                o.value = it.id;
                o.textContent = it.name;
                branch.appendChild(o);
            });
            // data-locked (edit modal, value already saved) keeps the select disabled
            branch.disabled = branch.dataset.locked === '1' || items.length === 0;
            if (wanted && branch.querySelector('option[value="' + wanted + '"]')) branch.value = wanted;
        }

        company.addEventListener('change', function () { fillBranches(); });
        if (company.dataset.old) company.value = company.dataset.old;
        fillBranches(branch.dataset.old);
    });

    // Show / hide password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var input = document.querySelector(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            var icon = btn.querySelector('i');
            if (icon) icon.className = input.type === 'password' ? 'ti ti-eye' : 'ti ti-eye-off';
        });
    });

    // Client-side table filter: <input data-table-search="#tableId">
    document.querySelectorAll('[data-table-search]').forEach(function (input) {
        var table = document.querySelector(input.getAttribute('data-table-search'));
        if (!table) return;
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var shown = 0;
            table.querySelectorAll('tbody tr[data-row]').forEach(function (tr) {
                var match = !q || tr.textContent.toLowerCase().indexOf(q) !== -1;
                tr.classList.toggle('d-none', !match);
                if (match) shown++;
            });
            var empty = table.querySelector('tbody tr[data-empty]');
            if (empty) empty.classList.toggle('d-none', shown !== 0);
            var counter = document.querySelector(input.getAttribute('data-table-count') || '');
            if (counter) counter.textContent = shown;
        });
    });

    // Demo toast
    window.aristaToast = function (message, type) {
        var wrap = document.getElementById('toast-wrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'toast-wrap';
            wrap.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            wrap.style.zIndex = 1090;
            document.body.appendChild(wrap);
        }
        var el = document.createElement('div');
        el.className = 'toast align-items-center text-bg-' + (type || 'dark') + ' border-0 show';
        el.setAttribute('role', 'status');
        el.innerHTML = '<div class="d-flex"><div class="toast-body"></div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" aria-label="Close"></button></div>';
        el.querySelector('.toast-body').textContent = message;
        el.querySelector('.btn-close').addEventListener('click', function () { el.remove(); });
        wrap.appendChild(el);
        setTimeout(function () { el.remove(); }, 3500);
    };

    // Anything marked data-demo-action just shows a toast instead of calling the backend
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-demo-action]');
        if (!el) return;
        e.preventDefault();
        window.aristaToast(el.getAttribute('data-demo-action'));
        var modalEl = el.closest('.modal');
        var bs = window.bootstrap || window.tabler;
        if (modalEl && bs && bs.Modal) {
            var modal = bs.Modal.getInstance(modalEl);
            if (modal) modal.hide();
        }
    });

    // Company switcher: POST /switch-company, then the server rebuilds the session
    document.querySelectorAll('[data-switch-company]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            if (a.classList.contains('active')) return;
            var token = document.querySelector('meta[name="csrf-token"]');
            var form = document.createElement('form');
            form.method = 'POST';
            var holder = a.closest('[data-switch-url]');
            form.action = holder ? holder.getAttribute('data-switch-url') : '/switch-company';
            form.innerHTML = '<input type="hidden" name="_token"><input type="hidden" name="company_id">';
            form.elements._token.value = token ? token.content : '';
            form.elements.company_id.value = a.getAttribute('data-switch-company');
            document.body.appendChild(form);
            form.submit();
        });
    });

    // Re-open a modal whose form came back with validation errors
    document.querySelectorAll('.modal[data-open-on-load="1"]').forEach(function (el) {
        var bs = window.bootstrap || window.tabler;
        if (bs && bs.Modal) bs.Modal.getOrCreateInstance(el).show();
    });
})();
