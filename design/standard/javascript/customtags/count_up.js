/*
 * count_up (content.ini [count_up]): counts the figure up from zero when it comes into view.
 * Vanilla JavaScript, loaded as a module only by the tags that need it (content.ini JavaScript[]). The tag reads well
 * without it; motion is left out when the reader prefers reduced motion.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function run(box) {
        var number = box.querySelector('[data-exp-value]');
        if (!number) {
            return;
        }
        var target = parseFloat(number.getAttribute('data-exp-value'));
        var duration = Math.max(0, parseFloat(box.getAttribute('data-exp-duration') || '2')) * 1000;
        if (isNaN(target) || reduce || duration === 0) {
            return;
        }
        var decimals = (String(number.getAttribute('data-exp-value')).split('.')[1] || '').length;
        var format = new Intl.NumberFormat(document.documentElement.lang || undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        var start = null;
        number.setAttribute('aria-hidden', 'true');
        function step(now) {
            if (start === null) {
                start = now;
            }
            var share = Math.min(1, (now - start) / duration);
            number.textContent = format.format(target * (1 - Math.pow(1 - share, 3)));
            if (share < 1) {
                window.requestAnimationFrame(step);
            } else {
                number.removeAttribute('aria-hidden');
            }
        }
        window.requestAnimationFrame(step);
    }

    function start() {
        var boxes = document.querySelectorAll('[data-exp-tag="count_up"]:not([data-exp-ready])');
        Array.prototype.forEach.call(boxes, function (box) {
            box.setAttribute('data-exp-ready', '');
            if (!('IntersectionObserver' in window)) {
                return;
            }
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        observer.disconnect();
                        run(box);
                    }
                });
            });
            observer.observe(box);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
