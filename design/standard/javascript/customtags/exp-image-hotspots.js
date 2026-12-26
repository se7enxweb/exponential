/*
 * Hotspots of the media custom tags (image_hotspots): each point is a <details>; this script keeps only one open and closes it with Escape.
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
        each(doc, "[data-exp-tag=\"image_hotspots\"]", function (root) {
            var points = Array.prototype.slice.call(root.querySelectorAll(".exp-tag-image-hotspot__details"));
            points.forEach(function (details) {
                details.addEventListener("toggle", function () {
                    if (details.open) {
                        points.forEach(function (other) {
                            if (other !== details) { other.open = false; }
                        });
                    }
                });
                details.addEventListener("keydown", function (e) {
                    if (e.key === "Escape" && details.open) {
                        details.open = false;
                        details.querySelector("summary").focus();
                    }
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
