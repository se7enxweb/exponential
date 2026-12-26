/*
 * Library custom tag tabs (content.ini [tabs]): Panels of content of which the reader sees one at a time, chosen by tabs.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function enhance(box) {
        var panels = Array.prototype.filter.call(box.children, function (el) { return el.getAttribute('data-exp-tag') === 'tab_panel'; });
        if (panels.length < 2) { return; }
        box.setAttribute('data-exp-ready', '');
        var list = document.createElement('div');
        list.setAttribute('role', 'tablist');
        if (box.getAttribute('aria-label')) { list.setAttribute('aria-label', box.getAttribute('aria-label')); }
        list.className = 'exp-tag-tabs__list';
        var tabs = panels.map(function (panel, i) {
            var heading = panel.querySelector('.exp-tag-tab-panel__title');
            var tab = document.createElement('button');
            tab.type = 'button';
            tab.className = 'exp-tag-tabs__tab';
            tab.setAttribute('role', 'tab');
            tab.id = panel.id + '-tab';
            tab.textContent = heading ? heading.textContent : String(i + 1);
            tab.setAttribute('aria-controls', panel.id);
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            panel.setAttribute('tabindex', '0');
            if (heading) { heading.classList.add('exp-tag-sr'); }
            list.appendChild(tab);
            return tab;
        });
        function select(index, focus) {
            tabs.forEach(function (tab, i) {
                var on = i === index;
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
                tab.tabIndex = on ? 0 : -1;
                panels[i].hidden = !on;
            });
            if (focus) { tabs[index].focus(); }
        }
        list.addEventListener('click', function (e) {
            var i = tabs.indexOf(e.target.closest('[role="tab"]'));
            if (i >= 0) { select(i, false); }
        });
        list.addEventListener('keydown', function (e) {
            var i = tabs.indexOf(document.activeElement), n = tabs.length;
            if (i < 0) { return; }
            var keys = { ArrowRight: (i + 1) % n, ArrowLeft: (i - 1 + n) % n, Home: 0, End: n - 1 };
            if (e.key in keys) { e.preventDefault(); select(keys[e.key], true); }
        });
        box.insertBefore(list, box.firstChild);
        select(0, false);
    }
    function init() { Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="tabs"]:not([data-exp-ready])'), enhance); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
