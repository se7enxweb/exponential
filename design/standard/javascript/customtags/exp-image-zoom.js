/*
 * Magnifier of the media custom tags (image_zoom): shows the full image enlarged where the pointer is, and a zoom button for keyboard and touch.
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
        each(doc, "[data-exp-zoom]", function (root) {
            var link = root.querySelector("[data-exp-zoom-full]");
            if (!link) {
                return;
            }
            var lens = document.createElement("span");
            lens.className = "exp-tag-image-zoom__lens";
            lens.hidden = true;
            lens.style.backgroundImage = "url(\"" + link.getAttribute("data-exp-zoom-full").replace(/"/g, "%22") + "\")";
            link.style.setProperty("--exp-zoom", root.getAttribute("data-exp-zoom") || "2");
            link.appendChild(lens);
            function move(x, y) {
                link.style.setProperty("--exp-zoom-x", Math.round(x * 100) + "%");
                link.style.setProperty("--exp-zoom-y", Math.round(y * 100) + "%");
            }
            link.addEventListener("pointermove", function (e) {
                var box = link.getBoundingClientRect();
                lens.hidden = false;
                move((e.clientX - box.left) / box.width, (e.clientY - box.top) / box.height);
            });
            link.addEventListener("pointerleave", function () { lens.hidden = true; });
            var toggle = button(label(root, "zoomin", "Zoom in"), "exp-tag-image-zoom__toggle");
            toggle.setAttribute("aria-pressed", "false");
            toggle.addEventListener("click", function () {
                var on = toggle.getAttribute("aria-pressed") !== "true";
                toggle.setAttribute("aria-pressed", on ? "true" : "false");
                toggle.textContent = label(root, on ? "zoomout" : "zoomin", on ? "Zoom out" : "Zoom in");
                lens.hidden = !on;
                move(0.5, 0.5);
            });
            root.appendChild(toggle);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
