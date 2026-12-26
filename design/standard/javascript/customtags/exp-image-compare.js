/*
 * Image comparison of the media custom tags (image_compare): stacks the two images and adds a slider that reveals the after image; arrow keys move it.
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
        each(doc, "[data-exp-compare]", function (root) {
            var stage = root.querySelector(".exp-tag-image-compare__stage");
            if (!stage) {
                return;
            }
            var range = document.createElement("input");
            range.type = "range";
            range.min = "0";
            range.max = "100";
            range.value = root.getAttribute("data-exp-compare") || "50";
            range.className = "exp-tag-image-compare__range";
            range.setAttribute("aria-label", label(root, "position", "Position"));
            function update() {
                stage.style.setProperty("--exp-compare", range.value + "%");
            }
            range.addEventListener("input", update);
            root.classList.add("exp-tag-image-compare--ready");
            stage.parentNode.insertBefore(range, stage.nextSibling);
            update();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
