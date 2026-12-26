/*
 * Library custom tag filterable_list (content.ini [filterable_list]): A long list with a search field that shows only the items that match what the reader types.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="filterable_list"]:not([data-exp-ready])'), function (box, n) {
            var items = box.querySelectorAll('li');
            if (!items.length) { return; }
            box.setAttribute('data-exp-ready', '');
            var label = document.createElement('label'), input = document.createElement('input'), status = document.createElement('p');
            input.type = 'search';
            input.id = 'exp-filter-' + n;
            input.className = 'exp-tag-filterable-list__input';
            label.htmlFor = input.id;
            label.textContent = box.getAttribute('data-exp-label') || '';
            status.className = 'exp-tag-filterable-list__status';
            status.setAttribute('role', 'status');
            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase(), shown = 0;
                Array.prototype.forEach.call(items, function (li) { var on = !q || li.textContent.toLowerCase().indexOf(q) >= 0; li.hidden = !on; if (on) { shown++; } });
                status.textContent = shown ? '' : (box.getAttribute('data-exp-none') || '');
            });
            box.insertBefore(status, box.firstChild);
            box.insertBefore(input, box.firstChild);
            box.insertBefore(label, box.firstChild);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
