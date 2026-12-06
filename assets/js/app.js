/* FreightPro - shared front-end behaviour */
(function () {
    'use strict';

    // Mobile sidebar toggle
    var menuBtn = document.getElementById('fpMenuBtn');
    var sidebar = document.getElementById('fpSidebar');
    if (menuBtn && sidebar) {
        menuBtn.addEventListener('click', function () { sidebar.classList.toggle('open'); });
    }

    // Bootstrap tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

    // Analysis form: client-side validation + same port rules as the server
    var form = document.getElementById('analysisForm');
    if (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            } else {
                var btn = form.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Analysing...';
                }
            }
            form.classList.add('was-validated');
        });
    }

    // Auto-submit filter selects on the history page
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });
})();
