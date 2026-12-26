/*
 * Library custom tag diff_block (content.ini [diff_block]): Changes to a file as a diff, with added and removed lines marked.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="diff_block"] code:not([data-exp-ready])'), function (code) {
            code.setAttribute('data-exp-ready', '');
            var text = code.textContent.replace(/\n$/, '');
            code.textContent = '';
            text.split('\n').forEach(function (line) {
                var span = document.createElement(line.charAt(0) === '+' ? 'ins' : (line.charAt(0) === '-' ? 'del' : 'span'));
                span.className = 'exp-tag-diff-block__line';
                span.textContent = line + '\n';
                code.appendChild(span);
            });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
