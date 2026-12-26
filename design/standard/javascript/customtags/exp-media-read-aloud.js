/*
 * Read aloud of the media custom tags (read_aloud): a button that reads the text of the tag with the browser voice (speechSynthesis), at the rate in data-exp-read-aloud and in the language of the tag; nothing is added where the browser has no voice.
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
        if (!window.speechSynthesis || typeof SpeechSynthesisUtterance === "undefined") {
            return;
        }
        each(doc, "[data-exp-read-aloud]", function (root) {
            var text = root.querySelector(".exp-tag-read-aloud__text");
            var controls = document.createElement("div");
            controls.className = "exp-tag-media-controls exp-tag-read-aloud__controls";
            var b = button(label(root, "read", "Read aloud"), "exp-tag-read-aloud__toggle");
            b.setAttribute("aria-pressed", "false");
            b.addEventListener("click", function () {
                if (b.getAttribute("aria-pressed") === "true") {
                    window.speechSynthesis.cancel();
                    return;
                }
                window.speechSynthesis.cancel();
                var u = new SpeechSynthesisUtterance(text.textContent);
                u.rate = parseFloat(root.getAttribute("data-exp-read-aloud")) || 1;
                u.lang = root.closest("[lang]") ? root.closest("[lang]").getAttribute("lang") : "";
                u.onend = u.onerror = function () {
                    b.setAttribute("aria-pressed", "false");
                    b.textContent = label(root, "read", "Read aloud");
                };
                b.setAttribute("aria-pressed", "true");
                b.textContent = label(root, "stop", "Stop");
                window.speechSynthesis.speak(u);
            });
            controls.appendChild(b);
            root.insertBefore(controls, text);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
