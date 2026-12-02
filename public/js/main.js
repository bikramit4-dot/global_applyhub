/* Apply Hub — public site behaviour (no dependencies) */
(function () {
    'use strict';

    var header = document.getElementById('site-header');
    var toggle = document.getElementById('nav-toggle');
    var nav = document.getElementById('primary-nav');

    /* Sticky header shadow */
    if (header) {
        var onScroll = function () {
            header.classList.toggle('is-stuck', window.scrollY > 8);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    /* Mobile menu */
    if (toggle && nav) {
        var setOpen = function (open) {
            nav.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            document.body.style.overflow = open ? 'hidden' : '';

            var openIcon = toggle.querySelector('.nav-toggle-open');
            var closeIcon = toggle.querySelector('.nav-toggle-close');
            if (openIcon && closeIcon) {
                openIcon.style.display = open ? 'none' : '';
                closeIcon.style.display = open ? '' : 'none';
            }
        };

        toggle.addEventListener('click', function () {
            setOpen(!nav.classList.contains('is-open'));
        });

        nav.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && nav.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 900 && nav.classList.contains('is-open')) {
                setOpen(false);
            }
        });
    }

    /* Mobile submenu accordion */
    document.querySelectorAll('.nav-item.has-children > .nav-link').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (window.innerWidth > 900) {
                return;
            }
            event.preventDefault();
            var parent = link.parentElement;
            var isOpen = parent.classList.toggle('is-open');
            link.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    });

    /* Cookie notice (remembered locally, no tracking) */
    var notice = document.getElementById('cookie-notice');
    var accept = document.getElementById('cookie-accept');
    if (notice && accept) {
        var key = 'applyhub_cookie_ack';
        var acknowledged = false;
        try {
            acknowledged = window.localStorage.getItem(key) === '1';
        } catch (e) {
            acknowledged = false;
        }

        if (!acknowledged) {
            notice.hidden = false;
        }

        accept.addEventListener('click', function () {
            notice.hidden = true;
            try {
                window.localStorage.setItem(key, '1');
            } catch (e) {
                /* storage may be blocked; the notice simply reappears next visit */
            }
        });
    }
})();

/* Apply Hub — gallery lightbox (no dependencies) */
(function () {
    'use strict';

    var lightbox = document.getElementById('lightbox');
    if (!lightbox) { return; }

    var links = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'));
    if (!links.length) { return; }

    var image = document.getElementById('lightbox-image');
    var caption = document.getElementById('lightbox-caption');
    var current = 0;

    var show = function (index) {
        current = (index + links.length) % links.length;
        var link = links[current];
        image.src = link.getAttribute('href');
        image.alt = link.getAttribute('data-caption') || '';
        caption.textContent = link.getAttribute('data-caption') || '';
        lightbox.hidden = false;
        document.body.style.overflow = 'hidden';
    };

    var close = function () {
        lightbox.hidden = true;
        image.src = '';
        document.body.style.overflow = '';
        links[current].focus();
    };

    links.forEach(function (link, index) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            show(index);
        });
    });

    lightbox.querySelector('.lightbox-close').addEventListener('click', close);
    lightbox.querySelector('.lightbox-prev').addEventListener('click', function () { show(current - 1); });
    lightbox.querySelector('.lightbox-next').addEventListener('click', function () { show(current + 1); });

    lightbox.addEventListener('click', function (event) {
        if (event.target === lightbox) { close(); }
    });

    document.addEventListener('keydown', function (event) {
        if (lightbox.hidden) { return; }
        if (event.key === 'Escape') { close(); }
        if (event.key === 'ArrowLeft') { show(current - 1); }
        if (event.key === 'ArrowRight') { show(current + 1); }
    });
})();

/* Apply Hub — multi-step application form (progressive enhancement) */
(function () {
    'use strict';

    var form = document.getElementById('application-form');
    if (!form) { return; }

    // When the server returned validation errors, show every step so the
    // highlighted fields can be corrected without hunting.
    if (document.querySelector('.alert-error')) { return; }

    var steps = Array.prototype.slice.call(form.querySelectorAll('.form-step'));
    var dots = Array.prototype.slice.call(document.querySelectorAll('.step-dot'));
    if (steps.length < 2) { return; }

    form.classList.add('js-steps');
    var index = 0;

    var render = function () {
        steps.forEach(function (step, i) {
            step.classList.toggle('is-active', i === index);
        });
        dots.forEach(function (dot, i) {
            dot.classList.toggle('is-active', i === index);
            dot.classList.toggle('is-done', i < index);
        });
        var heading = steps[index].querySelector('legend');
        if (heading) { heading.focus(); }
    };

    var valid = function (step) {
        var fields = step.querySelectorAll('input, select, textarea');
        for (var i = 0; i < fields.length; i++) {
            if (!fields[i].checkValidity()) {
                fields[i].reportValidity();
                return false;
            }
        }
        return true;
    };

    form.addEventListener('click', function (event) {
        var next = event.target.closest('[data-next]');
        var prev = event.target.closest('[data-prev]');
        if (next) {
            if (!valid(steps[index])) { return; }
            index = Math.min(index + 1, steps.length - 1);
            render();
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        if (prev) {
            index = Math.max(index - 1, 0);
            render();
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    render();
})();
