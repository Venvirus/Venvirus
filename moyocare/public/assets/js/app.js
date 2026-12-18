(function () {
    'use strict';

    // Mobile navigation
    var toggle = document.querySelector('[data-toggle-sidebar]');
    var sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            var open = sidebar.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Show / hide password
    document.querySelectorAll('[data-show-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-show-password'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
        });
    });

    // Confirm risky actions
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) { e.preventDefault(); }
        });
    });

    // Copy temporary password
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var el = document.getElementById(btn.getAttribute('data-copy'));
            if (!el || !navigator.clipboard) { return; }
            navigator.clipboard.writeText(el.textContent.trim()).then(function () {
                btn.textContent = 'Copied';
                setTimeout(function () { btn.textContent = 'Copy'; }, 1500);
            });
        });
    });

    // Staff profile fields only appear when a staff role is ticked
    var staffForm = document.querySelector('[data-staff-form]');
    if (staffForm) {
        var panel = staffForm.querySelector('[data-staff-fields]');
        var boxes = staffForm.querySelectorAll('[data-staff-role]');
        var sync = function () {
            var needed = Array.prototype.some.call(boxes, function (b) {
                return b.checked && b.getAttribute('data-staff-role') === '1';
            });
            panel.hidden = !needed;
        };
        boxes.forEach(function (b) { b.addEventListener('change', sync); });
        sync();
    }
})();
