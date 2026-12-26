/*
 * Scrollytelling of the media custom tags (scrollytelling): keeps the image of the step in view next to the text while the steps scroll (IntersectionObserver). Without this script, on small screens and in print each step shows its own image.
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
        each(doc, "[data-exp-scrolly]", function (root) {
            var steps = Array.prototype.slice.call(root.querySelectorAll("[data-exp-scrolly-step]"));
            if (!steps.length || !window.IntersectionObserver) {
                return;
            }
            var sticky = document.createElement("div");
            sticky.className = "exp-tag-scrollytelling__sticky";
            sticky.setAttribute("aria-hidden", "true");
            var img = document.createElement("img");
            img.alt = "";
            sticky.appendChild(img);
            root.insertBefore(sticky, root.querySelector(".exp-tag-scrollytelling__steps"));
            root.classList.add("exp-tag-scrollytelling--ready");
            function show(step) {
                steps.forEach(function (s) { if (s === step) { s.setAttribute("data-exp-current", ""); } else { s.removeAttribute("data-exp-current"); } });
                var source = step.querySelector(".exp-tag-scrollytelling-step__image");
                if (source) { img.src = source.currentSrc || source.src; }
            }
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) { if (entry.isIntersecting) { show(entry.target); } });
            }, { rootMargin: "-40% 0px -40% 0px" });
            steps.forEach(function (s) { observer.observe(s); });
            show(steps[0]);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
