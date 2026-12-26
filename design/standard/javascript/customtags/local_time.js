/*
 * local_time (content.ini [local_time]): a UTC date and time shown in the time zone of the reader.
 * Vanilla JavaScript, loaded as a module only by the tags that need it (content.ini JavaScript[]). The tag reads well
 * without it; motion is left out when the reader prefers reduced motion.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function start() {
        var format = new Intl.DateTimeFormat(document.documentElement.lang || undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', timeZoneName: 'short' });
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="local_time"]:not([data-exp-ready])'), function (time) {
            time.setAttribute('data-exp-ready', '');
            var when = Date.parse(time.getAttribute('datetime'));
            if (!isNaN(when)) {
                time.title = time.textContent;
                time.textContent = format.format(new Date(when));
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
