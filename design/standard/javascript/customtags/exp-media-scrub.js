/*
 * Frame scrubber of the media custom tags (image_spin, image_timelapse): shows one frame at a time with a slider; dragging the image turns it (spin). Without this script all frames are in a scrolling row.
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
        each(doc, "[data-exp-scrub]", function (root) {
            var frames = Array.prototype.slice.call(root.querySelectorAll("[data-exp-frame]"));
            if (frames.length < 2) {
                return;
            }
            var range = document.createElement("input");
            range.type = "range";
            range.min = "0";
            range.max = String(frames.length - 1);
            range.value = "0";
            range.className = "exp-tag-scrub__range";
            range.setAttribute("aria-label", root.getAttribute("data-exp-scrub-label") || "");
            function show(i) {
                frames.forEach(function (f, n) {
                    if (n === i) { f.setAttribute("data-exp-current", ""); } else { f.removeAttribute("data-exp-current"); }
                });
                var name = frames[i].getAttribute("data-exp-frame");
                range.setAttribute("aria-valuetext", name || (i + 1) + " / " + frames.length);
            }
            range.addEventListener("input", function () { show(parseInt(range.value, 10)); });
            if (root.getAttribute("data-exp-scrub") === "spin") {
                var startX = null;
                var startValue = 0;
                root.addEventListener("pointerdown", function (e) { startX = e.clientX; startValue = parseInt(range.value, 10); });
                root.addEventListener("pointerup", function () { startX = null; });
                root.addEventListener("pointermove", function (e) {
                    if (startX === null) { return; }
                    var step = Math.round((e.clientX - startX) / 10);
                    var v = ((startValue + step) % frames.length + frames.length) % frames.length;
                    range.value = String(v);
                    show(v);
                });
            }
            root.classList.add("exp-tag-scrub--ready");
            root.querySelector(".exp-tag-scrub__frames").after(range);
            show(0);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
