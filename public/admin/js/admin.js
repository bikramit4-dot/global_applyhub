/* Apply Hub admin panel — sidebar behaviour */
(function () {
    'use strict';

    var toggle = document.getElementById('sidebar-toggle');
    var sidebar = document.getElementById('sidebar');
    var scrim = document.getElementById('sidebar-scrim');
    var sidebarScrollKey = 'applyhub-admin-sidebar-scroll';

    if (sidebar) {
        var savedSidebarScroll = sessionStorage.getItem(sidebarScrollKey);
        if (savedSidebarScroll !== null) {
            sidebar.scrollTop = Number(savedSidebarScroll) || 0;
        }

        sidebar.addEventListener('click', function (event) {
            var link = event.target.closest('a.sidebar-link');
            if (!link || link.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            var destination = new URL(link.href, window.location.href);
            if (destination.origin === window.location.origin) {
                sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
            }
        });
    }

    var close = function () {
        if (!sidebar) return;
        sidebar.classList.remove('is-open');
        if (scrim) scrim.hidden = true;
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    };

    var open = function () {
        if (!sidebar) return;
        sidebar.classList.add('is-open');
        if (scrim) scrim.hidden = false;
        if (toggle) toggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    };

    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            if (sidebar.classList.contains('is-open')) {
                close();
            } else {
                open();
            }
        });
    }

    if (scrim) {
        scrim.addEventListener('click', close);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') close();
    });

    /* Close the account dropdown when clicking outside it */
    document.addEventListener('click', function (event) {
        document.querySelectorAll('details.user-menu[open]').forEach(function (menu) {
            if (!menu.contains(event.target)) {
                menu.removeAttribute('open');
            }
        });
    });

    /* Confirm destructive actions */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
})();
