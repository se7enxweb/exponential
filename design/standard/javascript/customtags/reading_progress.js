/*
 * Library custom tag reading_progress (content.ini [reading_progress]): A thin bar at the top of the window that shows how far the reader has scrolled through the text.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        var box = document.querySelector('[data-exp-tag="reading_progress"]:not([data-exp-ready])');
        if (!box) { return; }
        box.setAttribute('data-exp-ready', '');
        var bar = box.querySelector('.exp-tag-reading-progress__bar'), text = box.parentElement || document.body, ticking = false;
        box.hidden = false;
        function update() {
            ticking = false;
            var rect = text.getBoundingClientRect(), total = rect.height - window.innerHeight;
            var done = total > 0 ? Math.min(1, Math.max(0, -rect.top / total)) : 1;
            bar.style.setProperty('--exp-tag-progress', String(done));
        }
        window.addEventListener('scroll', function () { if (!ticking) { ticking = true; window.requestAnimationFrame(update); } }, { passive: true });
        update();
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
