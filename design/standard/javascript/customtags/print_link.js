/*
 * Library custom tag print_link (content.ini [print_link]): A button that opens the print dialog of the browser for the page.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="print_link"] .exp-tag-print-link__button[hidden]'), function (button) {
            button.hidden = false;
            button.addEventListener('click', function () { window.print(); });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
