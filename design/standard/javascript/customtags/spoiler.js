/*
 * Library custom tag spoiler (content.ini [spoiler]): Hides a plot twist or answer until the reader chooses to reveal it.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="spoiler"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var text = document.createElement('span');
            text.className = 'exp-tag-spoiler__text';
            while (box.firstChild) { text.appendChild(box.firstChild); }
            text.hidden = true;
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'exp-tag-spoiler__button';
            button.textContent = box.getAttribute('data-exp-reveal') || 'Show';
            button.addEventListener('click', function () { text.hidden = false; button.remove(); text.setAttribute('tabindex', '-1'); text.focus(); });
            box.appendChild(button);
            box.appendChild(text);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
