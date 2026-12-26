/*
 * Library custom tag responsive_collapsible (content.ini [responsive_collapsible]): A section that is open on large screens and collapsed behind its summary on small ones.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    var widths = { small: '(max-width: 40rem)', medium: '(max-width: 64rem)' };
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="responsive_collapsible"]'), function (box) {
            var size = box.className.indexOf('--breakpoint-medium') >= 0 ? 'medium' : 'small';
            var query = window.matchMedia(widths[size]);
            function apply() { box.open = !query.matches; }
            apply();
            if (query.addEventListener) { query.addEventListener('change', apply); }
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
