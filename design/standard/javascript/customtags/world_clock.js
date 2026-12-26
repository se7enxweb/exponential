/*
 * world_clock (content.ini [world_clock]): the current time of each place, updated once a minute.
 * Vanilla JavaScript, loaded as a module only by the tags that need it (content.ini JavaScript[]). The tag reads well
 * without it; motion is left out when the reader prefers reduced motion.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function start() {
        var boxes = document.querySelectorAll('[data-exp-tag="world_clock"]:not([data-exp-ready])');
        Array.prototype.forEach.call(boxes, function (box) {
            box.setAttribute('data-exp-ready', '');
            var cells = box.querySelectorAll('[data-exp-zone]');
            function show() {
                Array.prototype.forEach.call(cells, function (cell) {
                    try {
                        cell.textContent = new Intl.DateTimeFormat(document.documentElement.lang || undefined,
                            { hour: '2-digit', minute: '2-digit', weekday: 'short', timeZone: cell.getAttribute('data-exp-zone') }).format(new Date());
                    } catch (e) {
                        cell.textContent = cell.getAttribute('data-exp-zone');
                    }
                });
            }
            show();
            window.setInterval(show, 60000);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
