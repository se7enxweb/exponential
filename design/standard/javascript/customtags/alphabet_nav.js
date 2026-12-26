/*
 * Library custom tag alphabet_nav (content.ini [alphabet_nav]): A row of letters that jump to the entries of a glossary or index starting with that letter.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="alphabet_nav"]:not([data-exp-ready])'), function (nav, n) {
            nav.setAttribute('data-exp-ready', '');
            var scope = nav.parentElement || document.body;
            var entries = scope.querySelectorAll('.exp-tag-definition-item__term, h2, h3');
            var first = {};
            Array.prototype.forEach.call(entries, function (el) {
                var c = (el.textContent.trim().charAt(0) || '').toUpperCase();
                if (c && !first[c]) { first[c] = el; }
            });
            var list = nav.querySelector('.exp-tag-alphabet-nav__list');
            Array.from(nav.getAttribute('data-exp-letters') || '').forEach(function (c) {
                var li = document.createElement('li'), target = first[c.toUpperCase()];
                if (target) {
                    if (!target.id) { target.id = 'exp-letter-' + n + '-' + c.charCodeAt(0); }
                    var a = document.createElement('a');
                    a.href = '#' + target.id;
                    a.textContent = c;
                    li.appendChild(a);
                } else {
                    var span = document.createElement('span');
                    span.textContent = c;
                    span.setAttribute('aria-disabled', 'true');
                    li.appendChild(span);
                }
                list.appendChild(li);
            });
            nav.hidden = false;
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
