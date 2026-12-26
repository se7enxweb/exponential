/*
 * Library custom tag code_block (content.ini [code_block]): Program code shown in a fixed-width font, with its language, a file name and a copy button.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function lines(box) {
        var code = box.querySelector('code');
        var marks = (box.getAttribute('data-exp-highlight') || '').split(',');
        var on = {};
        marks.forEach(function (m) {
            var r = m.split('-'), a = parseInt(r[0], 10), b = parseInt(r[1] || r[0], 10);
            for (var i = a; i <= b && i - a < 10000; i++) { on[i] = true; }
        });
        if (!box.classList.contains('exp-tag-code-block--line-numbers') && !box.getAttribute('data-exp-highlight')) { return; }
        var text = code.textContent.replace(/\n$/, '');
        code.textContent = '';
        text.split('\n').forEach(function (line, i) {
            var span = document.createElement('span');
            span.className = 'exp-tag-code-block__line' + (on[i + 1] ? ' exp-tag-code-block__line--marked' : '');
            span.textContent = line + '\n';
            code.appendChild(span);
        });
    }
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="code_block"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            lines(box);
            if (!navigator.clipboard) { return; }
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'exp-tag-code-block__copy';
            button.textContent = box.getAttribute('data-exp-copy') || 'Copy';
            button.addEventListener('click', function () {
                navigator.clipboard.writeText(box.querySelector('code').textContent).then(function () {
                    button.textContent = box.getAttribute('data-exp-copied') || 'Copied';
                    window.setTimeout(function () { button.textContent = box.getAttribute('data-exp-copy') || 'Copy'; }, 2000);
                });
            });
            box.appendChild(button);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
