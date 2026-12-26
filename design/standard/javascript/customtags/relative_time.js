/*
 * relative_time (content.ini [relative_time]): "3 days ago" or "in 2 hours" in the language of the page; the exact time stays in the title and datetime.
 * Vanilla JavaScript, loaded as a module only by the tags that need it (content.ini JavaScript[]). The tag reads well
 * without it; motion is left out when the reader prefers reduced motion.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    var units = [['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60], ['second', 1]];

    function start() {
        if (!window.Intl || !Intl.RelativeTimeFormat) {
            return;
        }
        var format = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, { numeric: 'auto' });
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="relative_time"]:not([data-exp-ready])'), function (time) {
            time.setAttribute('data-exp-ready', '');
            var when = Date.parse(time.getAttribute('datetime'));
            if (isNaN(when)) {
                return;
            }
            var seconds = Math.round((when - Date.now()) / 1000);
            for (var i = 0; i < units.length; i++) {
                if (Math.abs(seconds) >= units[i][1] || units[i][0] === 'second') {
                    time.textContent = format.format(Math.round(seconds / units[i][1]), units[i][0]);
                    break;
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
