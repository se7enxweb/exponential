/*
 * Library custom tag code_group (content.ini [code_group]): The same example in several languages or variants, shown one at a time by tabs.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    var KEY = 'exp-tag-code-group';
    function name(block, i) {
        var caption = block.querySelector('.exp-tag-code-block__filename');
        var code = block.querySelector('code');
        var lang = code ? (code.className.match(/language-([a-z]+)/) || [0, ''])[1] : '';
        return caption ? caption.textContent : (lang && lang !== 'plain' ? lang : String(i + 1));
    }
    function init() {
        var groups = Array.prototype.slice.call(document.querySelectorAll('[data-exp-tag="code_group"]:not([data-exp-ready])'));
        groups.forEach(function (box) {
            var blocks = Array.prototype.filter.call(box.children, function (el) { return el.getAttribute('data-exp-tag') === 'code_block'; });
            if (blocks.length < 2) { return; }
            box.setAttribute('data-exp-ready', '');
            var list = document.createElement('div');
            list.setAttribute('role', 'tablist');
            list.className = 'exp-tag-code-group__list';
            if (box.getAttribute('aria-label')) { list.setAttribute('aria-label', box.getAttribute('aria-label')); }
            var tabs = blocks.map(function (block, i) {
                block.id = block.id || box.id + '-' + i;
                var tab = document.createElement('button');
                tab.type = 'button';
                tab.setAttribute('role', 'tab');
                tab.className = 'exp-tag-code-group__tab';
                tab.textContent = name(block, i);
                tab.setAttribute('aria-controls', block.id);
                block.setAttribute('role', 'tabpanel');
                list.appendChild(tab);
                return tab;
            });
            function select(i, focus, remember) {
                tabs.forEach(function (tab, j) { tab.setAttribute('aria-selected', i === j ? 'true' : 'false'); tab.tabIndex = i === j ? 0 : -1; blocks[j].hidden = i !== j; });
                if (focus) { tabs[i].focus(); }
                if (remember) { try { window.localStorage.setItem(KEY, tabs[i].textContent); } catch (e) { /* private mode */ } }
            }
            list.addEventListener('click', function (e) { var i = tabs.indexOf(e.target.closest('[role="tab"]')); if (i >= 0) { select(i, false, true); } });
            list.addEventListener('keydown', function (e) {
                var i = tabs.indexOf(document.activeElement), n = tabs.length;
                var keys = { ArrowRight: (i + 1) % n, ArrowLeft: (i - 1 + n) % n, Home: 0, End: n - 1 };
                if (i >= 0 && e.key in keys) { e.preventDefault(); select(keys[e.key], true, true); }
            });
            box.insertBefore(list, box.firstChild);
            var saved = null;
            try { saved = window.localStorage.getItem(KEY); } catch (e) { saved = null; }
            var start = tabs.map(function (t) { return t.textContent; }).indexOf(saved);
            select(start >= 0 ? start : 0, false, false);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
