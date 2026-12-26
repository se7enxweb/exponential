/*
 * data_copy (content.ini [cite_this], [checksum]): a button that copies the text of the tag to the clipboard.
 * Vanilla JavaScript, loaded as a module only by the tags that need it (content.ini JavaScript[]). The tag reads well
 * without it; motion is left out when the reader prefers reduced motion.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function start() {
        if (!navigator.clipboard) {
            return;
        }
        Array.prototype.forEach.call(document.querySelectorAll('.exp-tag-data__copy[hidden]'), function (button) {
            var box = button.closest('.exp-tag');
            var source = box && box.querySelector('[data-exp-copy-source]');
            if (!source) {
                return;
            }
            var label = button.textContent;
            button.hidden = false;
            button.addEventListener('click', function () {
                navigator.clipboard.writeText(source.textContent.trim()).then(function () {
                    button.textContent = button.getAttribute('data-exp-copied') || label;
                    window.setTimeout(function () {
                        button.textContent = label;
                    }, 2000);
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
