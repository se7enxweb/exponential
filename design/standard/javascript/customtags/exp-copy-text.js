/*
 * Copy buttons of library custom tags (coupon, promo_code and other tags with a code). Vanilla JavaScript, linked on
 * demand as a module. The code is always visible and selectable; this script only shows the button
 * [data-exp-copy="<id of the code element>"] and copies the code, announcing the result in the tag's status region.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function announce(button, text) {
        var status = button.parentNode.querySelector('[data-exp-copy-status]');
        if (status) {
            status.textContent = '';
            window.setTimeout(function () {
                status.textContent = text;
            }, 50);
        }
    }

    function copy(button) {
        var target = document.getElementById(button.getAttribute('data-exp-copy') || '');
        if (!target) {
            return;
        }
        var text = (target.textContent || '').trim();
        var done = function () {
            announce(button, button.getAttribute('data-exp-copied') || text);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done, function () {});
            return;
        }
        var range = document.createRange();
        range.selectNodeContents(target);
        var selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
        try {
            if (document.execCommand('copy')) {
                done();
            }
        } catch (e) {
            // the code stays selected for the reader to copy
        }
    }

    function activate(root) {
        Array.prototype.forEach.call(root.querySelectorAll('[data-exp-copy]:not([data-exp-copy-ready])'), function (button) {
            button.setAttribute('data-exp-copy-ready', '');
            button.hidden = false;
            button.addEventListener('click', function () {
                copy(button);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            activate(document);
        });
    } else {
        activate(document);
    }
}());
