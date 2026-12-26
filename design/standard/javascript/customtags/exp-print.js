/*
 * Print buttons of library custom tags (print_this_page). Vanilla JavaScript, linked on demand as a module: shows the
 * button [data-exp-print] and opens the browser's print dialog. Without JavaScript the button stays hidden; the
 * browser's own print command works as always.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function activate(root) {
        Array.prototype.forEach.call(root.querySelectorAll('[data-exp-print]:not([data-exp-print-ready])'), function (button) {
            button.setAttribute('data-exp-print-ready', '');
            if (typeof window.print !== 'function') {
                return;
            }
            button.hidden = false;
            button.addEventListener('click', function () {
                window.print();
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
