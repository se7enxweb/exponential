/*
 * Library custom tag read_more (content.ini [read_more]): Shows the first lines of a long passage and the rest after the reader asks for it.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="read_more"]:not([data-exp-ready])'), function (box) {
            var body = box.querySelector('.exp-tag-read-more__body'), button = box.querySelector('.exp-tag-read-more__toggle');
            if (!body || !button) { return; }
            box.setAttribute('data-exp-ready', '');
            box.classList.add('exp-tag-read-more--clamped');
            if (body.scrollHeight <= body.clientHeight + 2) { box.classList.remove('exp-tag-read-more--clamped'); return; }
            button.hidden = false;
            button.addEventListener('click', function () {
                var open = box.classList.toggle('exp-tag-read-more--clamped') === false;
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) { button.hidden = true; body.setAttribute('tabindex', '-1'); body.focus(); }
            });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
