/*
 * Library custom tag read_aloud (content.ini [read_aloud]): A button that reads a passage aloud with the speech synthesis of the browser.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        if (!('speechSynthesis' in window)) { return; }
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="read_aloud"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var body = box.querySelector('.exp-tag-read-aloud__body'), button = document.createElement('button');
            button.type = 'button';
            button.className = 'exp-tag-read-aloud__button';
            button.textContent = box.getAttribute('data-exp-play');
            button.setAttribute('aria-pressed', 'false');
            button.addEventListener('click', function () {
                if (window.speechSynthesis.speaking) { window.speechSynthesis.cancel(); return; }
                var u = new window.SpeechSynthesisUtterance(body.textContent);
                u.lang = box.closest('[lang]') ? box.closest('[lang]').getAttribute('lang') : '';
                u.onend = u.onerror = function () { button.textContent = box.getAttribute('data-exp-play'); button.setAttribute('aria-pressed', 'false'); };
                button.textContent = box.getAttribute('data-exp-stop');
                button.setAttribute('aria-pressed', 'true');
                window.speechSynthesis.speak(u);
            });
            box.insertBefore(button, body);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
