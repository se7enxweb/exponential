/*
 * Countdowns of library custom tags (sale_countdown, sale_banner and other tags with an end date). Vanilla
 * JavaScript, linked on demand as a module. The end date is always printed; this script adds the time left next to
 * it ([data-exp-countdown="YYYY-MM-DD"], the end of that day in the reader's time zone) and updates it once a minute.
 * No animation, so prefers-reduced-motion needs nothing; the text is not a live region, so screen readers are not
 * interrupted every minute.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function endOf(iso) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        return m ? new Date(+m[1], +m[2] - 1, +m[3], 23, 59, 59).getTime() : NaN;
    }

    function update(el) {
        var end = endOf(el.getAttribute('data-exp-countdown'));
        if (isNaN(end)) {
            return false;
        }
        var left = Math.floor((end - Date.now()) / 60000);
        if (left < 0) {
            el.textContent = el.getAttribute('data-exp-ended') || '';
            return false;
        }
        var days = Math.floor(left / 1440);
        var hours = Math.floor((left % 1440) / 60);
        var minutes = left % 60;
        el.textContent = (el.getAttribute('data-exp-left') || '%d %h %m')
            .replace('%d', String(days)).replace('%h', String(hours)).replace('%m', String(minutes));
        return true;
    }

    function activate(root) {
        var els = Array.prototype.slice.call(root.querySelectorAll('[data-exp-countdown]:not([data-exp-countdown-ready])'));
        els.forEach(function (el) {
            el.setAttribute('data-exp-countdown-ready', '');
        });
        var tick = function () {
            els = els.filter(update);
            if (els.length) {
                window.setTimeout(tick, 60000);
            }
        };
        tick();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            activate(document);
        });
    } else {
        activate(document);
    }
}());
