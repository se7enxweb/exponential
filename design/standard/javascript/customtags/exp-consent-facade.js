/*
 * The consent facade of third-party library custom tags (design:content/datatype/view/ezxmltags/customtag/consent.tpl).
 * Vanilla JavaScript, no library. Linked on demand as a module by the tags that need it, so it runs once per page
 * however many tags link it. Nothing is loaded from the provider until the reader presses the button; the link of
 * the placeholder keeps working without this script.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function load(box) {
        var src = box.getAttribute('data-exp-consent-frame') || '';
        if (src.indexOf('https://') !== 0) {
            return;
        }
        var frame = document.createElement('iframe');
        frame.src = src;
        frame.title = box.getAttribute('data-exp-consent-title') || box.getAttribute('data-exp-consent-provider') || '';
        frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        frame.setAttribute('allowfullscreen', '');
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        frame.className = 'exp-tag-consent__frame';
        while (box.firstChild) {
            box.removeChild(box.firstChild);
        }
        box.appendChild(frame);
        box.classList.add('exp-tag-consent__placeholder--loaded');
        frame.focus();
    }

    function activate(root) {
        var boxes = root.querySelectorAll('[data-exp-consent-frame]:not([data-exp-consent-ready])');
        Array.prototype.forEach.call(boxes, function (box) {
            box.setAttribute('data-exp-consent-ready', '');
            var button = box.querySelector('.exp-tag-consent__load');
            if (!button) {
                return;
            }
            button.hidden = false;
            button.addEventListener('click', function () {
                load(box);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            activate(document);
        });
    } else {
        activate(document);
    }
}());
