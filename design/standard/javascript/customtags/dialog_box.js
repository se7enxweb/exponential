/*
 * Library custom tag dialog_box (content.ini [dialog_box]): Content that opens in a dialog window from a button, such as terms or a longer explanation.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="dialog_box"]:not([data-exp-ready])'), function (box) {
            var open = box.querySelector('.exp-tag-dialog-box__open'), panel = box.querySelector('.exp-tag-dialog-box__panel');
            if (!open || !panel || typeof HTMLDialogElement === 'undefined') { return; }
            box.setAttribute('data-exp-ready', '');
            box.removeAttribute('role');
            var dialog = document.createElement('dialog');
            dialog.className = 'exp-tag-dialog-box__dialog';
            dialog.setAttribute('aria-labelledby', box.getAttribute('aria-labelledby'));
            box.removeAttribute('aria-labelledby');
            var close = document.createElement('button');
            close.type = 'button';
            close.className = 'exp-tag-dialog-box__close';
            close.textContent = '\u00d7';
            close.setAttribute('aria-label', box.getAttribute('data-exp-close') || 'Close');
            close.addEventListener('click', function () { dialog.close(); });
            dialog.appendChild(close);
            dialog.appendChild(panel);
            box.appendChild(dialog);
            open.hidden = false;
            open.addEventListener('click', function () { dialog.showModal(); });
            dialog.addEventListener('close', function () { open.focus(); });
            dialog.addEventListener('click', function (e) { if (e.target === dialog) { dialog.close(); } });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
