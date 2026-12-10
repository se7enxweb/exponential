/*
 * The outline browser (/layout/set/outline/<path>, templates/outline_pagelayout.tpl): turns the nested lists of
 * <details> that the server writes (expPageOutlineTree) into a WAI-ARIA tree.
 *
 * - every list item becomes role="treeitem" with a wedge <button> before its text; items with children get
 *   aria-expanded and start collapsed;
 * - an item with data-exp-outline-src loads its children from that address the first time it opens (a fragment of
 *   the outline layout: /layout/set/outline/<path>/(fragment)/children); the answer is HTML list items;
 * - keys (one tab stop for the whole tree): Up/Down move, Right opens or goes to the first child, Left closes or goes
 *   to the parent, Home/End go to the first/last visible item, Space opens/closes, Enter follows the item's link
 *   (opens/closes an item without a link), * opens the siblings;
 * - Expand all / Collapse all: buttons with data-exp-outline-action="expand|collapse" (shown once this runs);
 * - what is open is remembered per page in sessionStorage.
 *
 * Without JavaScript the <details> elements open and close on their own. No dependencies.
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    var ITEM = 'exp-outline__item', ROW = 'exp-outline__row', GROUP = 'exp-outline__group';

    function storageKey(tree) {
        return 'exp-outline:' + (tree.getAttribute('data-exp-outline-key') || location.pathname);
    }

    function readState(tree) {
        try { return JSON.parse(sessionStorage.getItem(storageKey(tree)) || '[]') || []; } catch (e) { return []; }
    }

    function writeState(tree) {
        var open = [];
        tree.querySelectorAll('li[aria-expanded="true"]').forEach(function (li) { open.push(li.getAttribute('data-exp-outline-id')); });
        try { sessionStorage.setItem(storageKey(tree), JSON.stringify(open)); } catch (e) { /* storage full or off */ }
    }

    function label(tree, name) {
        return tree.getAttribute('data-exp-outline-' + name) || name;
    }

    // One <li> (server markup) into a tree item; returns it
    function enhanceItem(tree, li, id) {
        li.setAttribute('role', 'treeitem');
        li.setAttribute('tabindex', '-1');
        li.setAttribute('data-exp-outline-id', id);
        var details = li.querySelector(':scope > details');
        var row, group = null;
        if (details) {
            var summary = details.querySelector(':scope > summary');
            row = document.createElement('div');
            row.className = ROW;
            while (summary && summary.firstChild) row.appendChild(summary.firstChild);
            group = details.querySelector(':scope > ul');
            var src = details.getAttribute('data-exp-outline-src');
            li.insertBefore(row, details);
            if (group) li.insertBefore(group, details);
            li.removeChild(details);
            if (!group) { group = document.createElement('ul'); group.className = GROUP; li.appendChild(group); }
            if (src) li.setAttribute('data-exp-outline-src', src);
        } else {
            row = li.querySelector(':scope > .' + ROW);
            if (!row) { row = document.createElement('div'); row.className = ROW; while (li.firstChild) row.appendChild(li.firstChild); li.appendChild(row); }
        }
        var wedge = document.createElement('button');
        wedge.type = 'button';
        wedge.className = 'exp-outline__wedge';
        wedge.tabIndex = -1;
        row.insertBefore(wedge, row.firstChild);
        row.querySelectorAll('a').forEach(function (a) { a.tabIndex = -1; });
        if (group) {
            group.setAttribute('role', 'group');
            group.hidden = true;
            li.setAttribute('aria-expanded', 'false');
            wedge.setAttribute('aria-label', label(tree, 'expand'));
            enhanceGroup(tree, group, id);
        } else {
            wedge.disabled = true;
            wedge.setAttribute('aria-hidden', 'true');
            wedge.classList.add('exp-outline__wedge--leaf');
        }
        return li;
    }

    function enhanceGroup(tree, ul, prefix) {
        var n = 0;
        Array.prototype.forEach.call(ul.children, function (li) {
            if (li.tagName === 'LI' && !li.hasAttribute('role')) enhanceItem(tree, li, prefix + '.' + (n++));
        });
    }

    function visibleItems(tree) {
        return Array.prototype.filter.call(tree.querySelectorAll('li[role="treeitem"]'), function (li) {
            for (var p = li.parentElement; p && p !== tree; p = p.parentElement) if (p.hidden) return false;
            return true;
        });
    }

    function focusItem(tree, li) {
        if (!li) return;
        var current = tree.querySelector('li[role="treeitem"][tabindex="0"]');
        if (current) current.setAttribute('tabindex', '-1');
        li.setAttribute('tabindex', '0');
        li.focus();
    }

    function load(tree, li, group) {
        var src = li.getAttribute('data-exp-outline-src');
        if (!src || li.getAttribute('data-exp-outline-loaded')) return Promise.resolve();
        li.setAttribute('aria-busy', 'true');
        return fetch(src, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
            .then(function (res) { if (!res.ok) throw new Error(res.status); return res.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString('<ul>' + html + '</ul>', 'text/html');
                var source = doc.querySelector('ul.' + GROUP) || doc.querySelector('ul');
                group.textContent = '';
                Array.prototype.forEach.call(source ? source.children : [], function (child) {
                    if (child.tagName === 'LI') group.appendChild(document.importNode(child, true));
                });
                li.setAttribute('data-exp-outline-loaded', '1');
                enhanceGroup(tree, group, li.getAttribute('data-exp-outline-id'));
                if (!group.children.length) {
                    var empty = document.createElement('li');
                    empty.className = ITEM + ' exp-outline__item--empty';
                    empty.textContent = label(tree, 'empty');
                    group.appendChild(empty);
                    enhanceItem(tree, empty, li.getAttribute('data-exp-outline-id') + '.e');
                }
            })
            .catch(function () { /* keep the link to the page's own outline that the server wrote */ })
            .then(function () { li.removeAttribute('aria-busy'); });
    }

    function setExpanded(tree, li, open, remember) {
        if (!li.hasAttribute('aria-expanded')) return Promise.resolve();
        var group = li.querySelector(':scope > ul');
        var wedge = li.querySelector(':scope > .' + ROW + ' > .exp-outline__wedge');
        li.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (wedge) wedge.setAttribute('aria-label', label(tree, open ? 'collapse' : 'expand'));
        if (group) group.hidden = !open;
        var done = open && group ? load(tree, li, group) : Promise.resolve();
        if (remember !== false) done.then(function () { writeState(tree); });
        return done;
    }

    function restore(tree, ids) {
        var wanted = {};
        ids.forEach(function (id) { wanted[id] = true; });
        function openIn(root) {
            root.querySelectorAll('li[aria-expanded="false"]').forEach(function (li) {
                if (wanted[li.getAttribute('data-exp-outline-id')]) {
                    delete wanted[li.getAttribute('data-exp-outline-id')];
                    setExpanded(tree, li, true, false).then(function () { openIn(li); });
                }
            });
        }
        openIn(tree);
    }

    function init(tree) {
        tree.setAttribute('role', 'tree');
        enhanceGroup(tree, tree, 'i');
        var first = tree.querySelector('li[role="treeitem"]');
        if (first) first.setAttribute('tabindex', '0');
        restore(tree, readState(tree));

        tree.addEventListener('click', function (e) {
            var wedge = e.target.closest('.exp-outline__wedge');
            var row = e.target.closest('.' + ROW);
            if (!row || !tree.contains(row)) return;
            var li = row.parentElement;
            if (wedge || !e.target.closest('a')) {
                e.preventDefault();
                setExpanded(tree, li, li.getAttribute('aria-expanded') !== 'true');
            }
            focusItem(tree, li);
        });

        tree.addEventListener('keydown', function (e) {
            var li = e.target.closest('li[role="treeitem"]');
            if (!li || e.altKey || e.ctrlKey || e.metaKey) return;
            var items = visibleItems(tree), i = items.indexOf(li), expanded = li.getAttribute('aria-expanded');
            var handled = true;
            switch (e.key) {
                case 'ArrowDown': focusItem(tree, items[i + 1]); break;
                case 'ArrowUp': focusItem(tree, items[i - 1]); break;
                case 'Home': focusItem(tree, items[0]); break;
                case 'End': focusItem(tree, items[items.length - 1]); break;
                case 'ArrowRight':
                    if (expanded === 'false') setExpanded(tree, li, true);
                    else if (expanded === 'true') focusItem(tree, li.querySelector(':scope > ul > li[role="treeitem"]'));
                    break;
                case 'ArrowLeft':
                    if (expanded === 'true') setExpanded(tree, li, false);
                    else focusItem(tree, li.parentElement.closest('li[role="treeitem"]'));
                    break;
                case ' ':
                    if (expanded) setExpanded(tree, li, expanded !== 'true');
                    break;
                case 'Enter':
                    var link = li.querySelector(':scope > .' + ROW + ' a[href]');
                    if (link) link.click(); else if (expanded) setExpanded(tree, li, expanded !== 'true');
                    break;
                case '*':
                    Array.prototype.forEach.call(li.parentElement.children, function (s) { setExpanded(tree, s, true); });
                    break;
                default: handled = false;
            }
            if (handled) e.preventDefault();
        });

        document.querySelectorAll('[data-exp-outline-action]').forEach(function (button) {
            button.hidden = false;
            button.addEventListener('click', function () {
                var open = button.getAttribute('data-exp-outline-action') === 'expand';
                // Expand all opens what is loaded; children that load on demand stay closed (no request storm)
                tree.querySelectorAll('li[aria-expanded]').forEach(function (li) {
                    if (!open || !li.hasAttribute('data-exp-outline-src') || li.getAttribute('data-exp-outline-loaded')) setExpanded(tree, li, open, false);
                });
                writeState(tree);
            });
        });
    }

    function start() {
        document.querySelectorAll('ul.exp-outline').forEach(init);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
