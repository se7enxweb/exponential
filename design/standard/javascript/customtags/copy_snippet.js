/*
 * Library custom tag copy_snippet (content.ini [copy_snippet]): A short text, such as a command or a code, with a button that copies it.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        if (!navigator.clipboard) { return; }
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="copy_snippet"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var label = box.getAttribute('data-exp-copy') || 'Copy', done = box.getAttribute('data-exp-copied') || 'Copied';
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'exp-tag-copy-snippet__button';
            button.textContent = label;
            button.addEventListener('click', function () {
                navigator.clipboard.writeText(box.querySelector('code').textContent).then(function () {
                    button.textContent = done;
                    window.setTimeout(function () { button.textContent = label; }, 2000);
                });
            });
            box.appendChild(button);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
