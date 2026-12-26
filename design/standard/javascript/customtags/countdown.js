/*
 * countdown and deadline_notice (content.ini [countdown], [deadline_notice]): the time left to a date, and the status of a deadline as of now (a cached page may be older than the deadline).
 * Vanilla JavaScript, loaded as a module only by the tags that need it (content.ini JavaScript[]). The tag reads well
 * without it; motion is left out when the reader prefers reduced motion.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function countdown(box) {
        var target = Date.parse(box.getAttribute('data-exp-target'));
        var parts = box.querySelector('.exp-tag-countdown__parts');
        if (isNaN(target) || !parts) {
            return;
        }
        function show() {
            var left = Math.max(0, Math.floor((target - Date.now()) / 1000));
            if (left === 0) {
                parts.textContent = box.getAttribute('data-exp-passed') || '';
                return false;
            }
            var values = { d: Math.floor(left / 86400), h: Math.floor(left / 3600) % 24, m: Math.floor(left / 60) % 60, s: left % 60 };
            Object.keys(values).forEach(function (key) {
                var element = parts.querySelector('[data-exp-part="' + key + '"]');
                if (element) {
                    element.textContent = values[key];
                }
            });
            return true;
        }
        parts.hidden = false;
        if (show()) {
            var timer = window.setInterval(function () {
                if (!show()) {
                    window.clearInterval(timer);
                }
            }, reduce ? 60000 : 1000);
        }
    }

    function deadline(box) {
        var end = Date.parse(box.getAttribute('data-exp-deadline'));
        var status = box.querySelector('.exp-tag-deadline-notice__status');
        if (isNaN(end) || !status) {
            return;
        }
        var soon = (parseFloat(box.getAttribute('data-exp-soon')) || 0) * 86400000;
        var left = end - Date.now();
        var kind = left < 0 ? 'closed' : (left < soon ? 'closing' : 'open');
        var badge = document.createElement('span');
        badge.className = 'exp-tag-data__badge exp-tag-data__badge--' + kind;
        badge.textContent = status.getAttribute('data-exp-' + kind) || '';
        status.replaceChildren(badge);
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="countdown"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            countdown(box);
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="deadline_notice"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            deadline(box);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
