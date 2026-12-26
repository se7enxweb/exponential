/*
 * Library custom tag walkthrough (content.ini [walkthrough]): Steps shown one at a time with previous and next buttons, for guided tasks.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="walkthrough"]:not([data-exp-ready])'), function (box) {
            var list = box.querySelector('.exp-tag-walkthrough__list');
            var steps = list ? Array.prototype.filter.call(list.children, function (el) { return el.getAttribute('data-exp-tag') === 'step'; }) : [];
            if (steps.length < 2) { return; }
            box.setAttribute('data-exp-ready', '');
            var nav = document.createElement('div'), prev = document.createElement('button'), next = document.createElement('button'), status = document.createElement('p'), i = 0;
            nav.className = 'exp-tag-walkthrough__nav';
            prev.type = next.type = 'button';
            prev.className = next.className = 'exp-tag-walkthrough__button';
            prev.textContent = box.getAttribute('data-exp-prev');
            next.textContent = box.getAttribute('data-exp-next');
            status.className = 'exp-tag-walkthrough__status';
            status.setAttribute('aria-live', 'polite');
            function show(focus) {
                steps.forEach(function (s, j) { s.hidden = j !== i; });
                prev.disabled = i === 0;
                next.disabled = i === steps.length - 1;
                status.textContent = (box.getAttribute('data-exp-of') || '').replace('%current', String(i + 1)).replace('%total', String(steps.length));
                if (focus) { steps[i].setAttribute('tabindex', '-1'); steps[i].focus(); }
            }
            prev.addEventListener('click', function () { if (i > 0) { i--; show(true); } });
            next.addEventListener('click', function () { if (i < steps.length - 1) { i++; show(true); } });
            nav.appendChild(prev);
            nav.appendChild(status);
            nav.appendChild(next);
            box.appendChild(nav);
            show(false);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
