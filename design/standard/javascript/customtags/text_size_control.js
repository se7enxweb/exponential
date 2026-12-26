/*
 * Library custom tag text_size_control (content.ini [text_size_control]): Buttons that let the reader make the text larger or smaller.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    var KEY = 'exp-tag-text-size', sizes = [0.875, 1, 1.125, 1.25, 1.5];
    function apply(scope, i) { scope.classList.remove.apply(scope.classList, sizes.map(function (s, j) { return 'exp-tag-text-size-' + j; })); scope.classList.add('exp-tag-text-size-' + i); }
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="text_size_control"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var scope = box.closest('article, main') || document.documentElement, i = 1;
            try { i = Math.min(sizes.length - 1, Math.max(0, parseInt(window.localStorage.getItem(KEY) || '1', 10))); } catch (e) { i = 1; }
            apply(scope, i);
            box.hidden = false;
            box.addEventListener('click', function (e) {
                var b = e.target.closest('button');
                if (!b) { return; }
                var step = parseInt(b.getAttribute('data-exp-step'), 10);
                i = step === 0 ? 1 : Math.min(sizes.length - 1, Math.max(0, i + step));
                apply(scope, i);
                try { window.localStorage.setItem(KEY, String(i)); } catch (err) { /* private mode */ }
            });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
