/*
 * Close buttons of library custom tags (announcement_bar, sticky_notice). Vanilla JavaScript, linked on demand as a
 * module. Shows the button [data-exp-dismiss] of a tag; closing hides the tag and remembers it for the rest of the
 * browser session (sessionStorage, no cookie, nothing sent anywhere), keyed by the tag and its text, so a changed
 * notice shows again.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function key(box) {
        var text = box.getAttribute('data-exp-tag') + ':' + (box.textContent || '').replace(/\s+/g, ' ').trim();
        var hash = 0;
        for (var i = 0; i < text.length; i++) {
            hash = ((hash << 5) - hash + text.charCodeAt(i)) | 0;
        }
        return 'exp-dismiss:' + hash;
    }

    function stored(name) {
        try {
            return window.sessionStorage.getItem(name) === '1';
        } catch (e) {
            return false;
        }
    }

    function activate(root) {
        Array.prototype.forEach.call(root.querySelectorAll('[data-exp-dismiss]:not([data-exp-dismiss-ready])'), function (button) {
            button.setAttribute('data-exp-dismiss-ready', '');
            var box = button.closest('[data-exp-tag]');
            if (!box) {
                return;
            }
            var name = key(box);
            if (stored(name)) {
                box.hidden = true;
                return;
            }
            button.hidden = false;
            button.addEventListener('click', function () {
                box.hidden = true;
                try {
                    window.sessionStorage.setItem(name, '1');
                } catch (e) {
                    // private mode: closed for this page only
                }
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
