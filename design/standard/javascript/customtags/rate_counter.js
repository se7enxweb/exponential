/*
 * rate_counter (content.ini [rate_counter]): the running estimate from a start value and a rate per second.
 * Vanilla JavaScript, loaded as a module only by the tags that need it (content.ini JavaScript[]). The tag reads well
 * without it; motion is left out when the reader prefers reduced motion.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function start() {
        var format = new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: 0 });
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="rate_counter"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var since = parseFloat(box.getAttribute('data-exp-start')) * 1000;
            var base = parseFloat(box.getAttribute('data-exp-base')) || 0;
            var rate = parseFloat(box.getAttribute('data-exp-rate')) || 0;
            var number = box.querySelector('.exp-tag-rate-counter__number');
            if (!number || isNaN(since)) {
                return;
            }
            function show() {
                number.textContent = format.format(base + Math.max(0, (Date.now() - since) / 1000) * rate);
            }
            show();
            if (!reduce) {
                window.setInterval(show, 1000);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
