/*
 * Library custom tag fullscreen_section (content.ini [fullscreen_section]): A passage with a button that shows it full screen, for wide code, tables or diagrams.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="fullscreen_section"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var button = box.querySelector('.exp-tag-fullscreen-section__button');
            if (!box.requestFullscreen) { return; }
            button.hidden = false;
            button.setAttribute('aria-pressed', 'false');
            button.addEventListener('click', function () {
                if (document.fullscreenElement === box) { document.exitFullscreen(); } else { box.requestFullscreen(); }
            });
            document.addEventListener('fullscreenchange', function () { button.setAttribute('aria-pressed', document.fullscreenElement === box ? 'true' : 'false'); });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
