/*
 * Library custom tag content_switch (content.ini [content_switch]): Lets the reader switch between versions of the same content, such as metric and imperial or beginner and expert.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="content_switch"]:not([data-exp-ready])'), function (box, n) {
            var options = Array.prototype.filter.call(box.children, function (el) { return el.getAttribute('data-exp-tag') === 'content_option'; });
            if (options.length < 2) { return; }
            box.setAttribute('data-exp-ready', '');
            var fieldset = document.createElement('fieldset'), legend = document.createElement('legend');
            fieldset.className = 'exp-tag-content-switch__choice';
            legend.textContent = box.getAttribute('data-exp-label') || '';
            fieldset.appendChild(legend);
            options.forEach(function (option, i) {
                var title = option.querySelector('.exp-tag-content-option__title');
                var label = document.createElement('label'), input = document.createElement('input');
                input.type = 'radio';
                input.name = 'exp-content-switch-' + n;
                input.checked = i === 0;
                input.addEventListener('change', function () { options.forEach(function (o, j) { o.hidden = j !== i; }); });
                label.appendChild(input);
                label.appendChild(document.createTextNode(' ' + (title ? title.textContent : String(i + 1))));
                fieldset.appendChild(label);
                if (title) { title.classList.add('exp-tag-sr'); }
                option.hidden = i !== 0;
            });
            box.insertBefore(fieldset, box.firstChild);
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
