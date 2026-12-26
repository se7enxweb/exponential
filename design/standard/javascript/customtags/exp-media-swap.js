/*
 * Image swap of the media custom tags (image_hover_swap): adds a button that shows the second image for touch and keyboard (hover and focus work with CSS alone).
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
        each(doc, "[data-exp-swap]", function (root) {
            if (!root.querySelector(".exp-tag-image-hover-swap__image--second")) {
                return;
            }
            var b = button(label(root, "swap", "Show the other image"), "exp-tag-image-hover-swap__toggle");
            b.setAttribute("aria-pressed", "false");
            b.addEventListener("click", function () {
                var on = b.getAttribute("aria-pressed") !== "true";
                b.setAttribute("aria-pressed", on ? "true" : "false");
                root.classList.toggle("exp-tag-image-hover-swap--swapped", on);
            });
            root.appendChild(b);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
