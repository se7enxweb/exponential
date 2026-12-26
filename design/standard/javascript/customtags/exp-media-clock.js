/*
 * World clock of the media custom tags (world_clock): shows the local time of the time zone in data-exp-clock with the browser (Intl.DateTimeFormat, the language of the page), updated every minute.
 * Vanilla JavaScript, loaded on demand as a module; the tag reads well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function label(el, key, fallback) {
        var holder = el.closest('[data-exp-l-' + key + ']');
        return holder ? holder.getAttribute('data-exp-l-' + key) : fallback;
    }

    function button(text, cls) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'exp-tag-media-button ' + cls;
        b.textContent = text;
        return b;
    }

    function each(doc, selector, fn) {
        Array.prototype.forEach.call(doc.querySelectorAll(selector + ':not([data-exp-ready])'), function (el) {
            el.setAttribute('data-exp-ready', '');
            fn(el);
        });
    }

    function activate(doc) {
        each(doc, "[data-exp-clock]", function (root) {
            var out = root.querySelector("time");
            var zone = root.getAttribute("data-exp-clock");
            var format;
            try {
                format = new Intl.DateTimeFormat(document.documentElement.lang || undefined, { timeZone: zone, hour: "2-digit", minute: "2-digit" });
            } catch (e) {
                return;
            }
            function tick() {
                out.textContent = format.format(new Date());
                out.setAttribute("datetime", new Date().toISOString());
            }
            tick();
            window.setInterval(tick, 30000);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
