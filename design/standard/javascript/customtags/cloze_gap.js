/*
 * Library custom tag cloze_gap (content.ini [cloze_gap]): A word of a gap text that the learner reveals by clicking, to test themselves.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="cloze_gap"]:not([data-exp-ready])'), function (gap) {
            gap.setAttribute('data-exp-ready', '');
            var word = gap.textContent;
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'exp-tag-cloze-gap__button';
            button.setAttribute('aria-label', gap.getAttribute('data-exp-reveal') || 'Show');
            button.textContent = word.replace(/\S/g, '\u2002');
            button.addEventListener('click', function () { gap.textContent = word; gap.classList.add('exp-tag-cloze-gap--shown'); });
            gap.textContent = '';
            gap.appendChild(button);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
