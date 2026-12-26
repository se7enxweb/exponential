/*
 * Library custom tag table_of_contents (content.ini [table_of_contents]): A list of the headings of the text, built in the browser, with links to each.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    var levels = { two: 'h2', three: 'h2, h3', four: 'h2, h3, h4' };
    function slug(text, used) {
        var base = text.toLowerCase().replace(/[^a-z0-9\u00c0-\u024f]+/g, '-').replace(/^-+|-+$/g, '') || 'section', id = base, n = 2;
        while (used[id] || document.getElementById(id)) { id = base + '-' + n++; }
        used[id] = true;
        return id;
    }
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="table_of_contents"]:not([data-exp-ready])'), function (nav) {
            nav.setAttribute('data-exp-ready', '');
            var depth = (nav.className.match(/--depth-(two|three|four)/) || [0, 'three'])[1];
            var scope = nav.parentElement, headings = [];
            function find(el) { return Array.prototype.filter.call(el.querySelectorAll(levels[depth]), function (h) { return !nav.contains(h); }); }
            while (scope) {
                headings = find(scope);
                if (headings.length || scope === document.body) { break; }
                scope = scope.parentElement;
            }
            if (!headings.length) { return; }
            var used = {}, list = document.createElement('ol');
            list.className = 'exp-tag-table-of-contents__list';
            headings.forEach(function (h) {
                if (!h.id) { h.id = slug(h.textContent, used); }
                var li = document.createElement('li'), a = document.createElement('a');
                li.className = 'exp-tag-table-of-contents__item exp-tag-table-of-contents__item--' + h.tagName.toLowerCase();
                a.href = '#' + h.id;
                a.textContent = h.textContent;
                li.appendChild(a);
                list.appendChild(li);
            });
            var body = nav.querySelector('.exp-tag-table-of-contents__body');
            body.textContent = '';
            body.appendChild(list);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
