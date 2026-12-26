/*
 * Library custom tag reading_time (content.ini [reading_time]): An estimate of how long the text takes to read, counted in the browser.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="reading_time"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var scope = box.closest('article, main') || box.parentElement || document.body;
            var words = (scope.textContent || '').trim().split(/\s+/).length;
            var minutes = Math.max(1, Math.round(words / (parseInt(box.getAttribute('data-exp-wpm'), 10) || 200)));
            box.textContent = (box.getAttribute('data-exp-format') || '%minutes min').replace('%minutes', String(minutes));
            box.hidden = false;
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
