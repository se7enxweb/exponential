/*
 * Library custom tag accordion (content.ini [accordion]): A group of collapsible items, optionally with only one open at a time.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="accordion"][data-exp-exclusive]'), function (box) {
            var name = box.getAttribute('data-exp-exclusive');
            Array.prototype.forEach.call(box.querySelectorAll(':scope > [data-exp-tag="accordion_item"]'), function (item) {
                item.setAttribute('name', name);
                item.addEventListener('toggle', function () {
                    if (!item.open) { return; }
                    Array.prototype.forEach.call(box.querySelectorAll(':scope > details[open]'), function (other) {
                        if (other !== item) { other.open = false; }
                    });
                });
            });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
