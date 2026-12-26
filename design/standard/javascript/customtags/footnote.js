/*
 * Library custom tag footnote (content.ini [footnote]): A note to a passage, gathered as a numbered list at the end of the text.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        var notes = Array.prototype.slice.call(document.querySelectorAll('[data-exp-tag="footnote"]:not([data-exp-ready])'));
        if (!notes.length) { return; }
        var groups = [];
        notes.forEach(function (note) {
            var scope = note.closest('[data-exp-footnote-scope]') || note.parentElement.closest('article, main, section, body');
            var group = groups.filter(function (g) { return g.scope === scope; })[0];
            if (!group) { group = { scope: scope, notes: [] }; groups.push(group); }
            group.notes.push(note);
        });
        groups.forEach(function (group) {
            var target = group.scope.querySelector('[data-exp-tag="footnote_list"]');
            var list = document.createElement('ol');
            list.className = 'exp-tag-footnote__list';
            group.notes.forEach(function (note, i) {
                note.setAttribute('data-exp-ready', '');
                var text = note.querySelector('.exp-tag-footnote__text'), n = String(i + 1), noteId = note.id + '-note';
                var li = document.createElement('li');
                li.id = noteId;
                li.setAttribute('role', 'doc-footnote');
                while (text.firstChild) { li.appendChild(text.firstChild); }
                var back = document.createElement('a');
                back.href = '#' + note.id;
                back.className = 'exp-tag-footnote__back';
                back.setAttribute('aria-label', (target && target.getAttribute('data-exp-back')) || 'Back');
                back.textContent = '\u21a9';
                li.appendChild(document.createTextNode(' '));
                li.appendChild(back);
                list.appendChild(li);
                note.textContent = '';
                var sup = document.createElement('sup'), ref = document.createElement('a');
                ref.href = '#' + noteId;
                ref.setAttribute('role', 'doc-noteref');
                ref.textContent = n;
                sup.appendChild(ref);
                note.appendChild(sup);
            });
            if (target) {
                target.hidden = false;
                target.querySelector('.exp-tag-footnote-list__body').appendChild(list);
            } else {
                var aside = document.createElement('aside');
                aside.className = 'exp-tag exp-tag-footnote-list';
                aside.setAttribute('role', 'doc-endnotes');
                aside.appendChild(list);
                group.scope.appendChild(aside);
            }
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
