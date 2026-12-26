/*
 * Library custom tag stretch_text (content.ini [stretch_text]): A short phrase that expands into a longer explanation in place when the reader asks for it.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="stretch_text"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var summary = box.querySelector('.exp-tag-stretch-text__summary'), detail = box.querySelector('.exp-tag-stretch-text__detail');
            if (!summary || !detail) { return; }
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'exp-tag-stretch-text__button';
            button.setAttribute('aria-expanded', 'false');
            detail.id = box.id || ('exp-stretch-' + Math.random().toString(36).slice(2));
            button.setAttribute('aria-controls', detail.id);
            button.textContent = summary.textContent;
            summary.replaceWith(button);
            detail.hidden = true;
            button.addEventListener('click', function () {
                var open = detail.hidden;
                detail.hidden = !open;
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
