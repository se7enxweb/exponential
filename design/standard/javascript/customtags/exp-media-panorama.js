/*
 * Panorama and deep zoom of the media custom tags (panorama_360, deep_zoom_image): dragging pans the scrolling frame; buttons look left/right or zoom in/out (data-exp-pan="zoom"); arrow keys scroll it natively.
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
        each(doc, "[data-exp-pan]", function (root) {
            var view = root.querySelector("[tabindex]");
            if (!view) {
                return;
            }
            var dragging = null;
            view.addEventListener("pointerdown", function (e) {
                dragging = { x: e.clientX, y: e.clientY, left: view.scrollLeft, top: view.scrollTop };
                view.setPointerCapture(e.pointerId);
            });
            view.addEventListener("pointermove", function (e) {
                if (dragging) {
                    view.scrollLeft = dragging.left - (e.clientX - dragging.x);
                    view.scrollTop = dragging.top - (e.clientY - dragging.y);
                }
            });
            view.addEventListener("pointerup", function () { dragging = null; });
            var controls = document.createElement("div");
            controls.className = "exp-tag-media-controls";
            var zoom = root.getAttribute("data-exp-pan") === "zoom";
            var level = 1;
            var a = button(label(root, zoom ? "zoomout" : "left", zoom ? "Zoom out" : "Look left"), "exp-tag-pan__a");
            var b = button(label(root, zoom ? "zoomin" : "right", zoom ? "Zoom in" : "Look right"), "exp-tag-pan__b");
            function step(dir) {
                if (zoom) {
                    level = Math.max(1, Math.min(6, level + dir * 0.5));
                    view.style.setProperty("--exp-zoom", String(level));
                } else {
                    view.scrollBy({ left: dir * view.clientWidth / 2, behavior: reduced ? "auto" : "smooth" });
                }
            }
            a.addEventListener("click", function () { step(-1); });
            b.addEventListener("click", function () { step(1); });
            controls.appendChild(a);
            controls.appendChild(b);
            view.parentNode.insertBefore(controls, view.nextSibling);
            if (!zoom) {
                view.scrollLeft = (view.scrollWidth - view.clientWidth) / 2;
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
