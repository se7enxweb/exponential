/*
 * Library custom tag printable_section (content.ini [printable_section]): A passage with a button that prints only this passage, such as a form, a recipe card or directions.
 * Vanilla JavaScript, no library, loaded on demand as a module once per page. It only enhances: the tag reads
 * well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';
    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="printable_section"]:not([data-exp-ready])'), function (box) {
            box.setAttribute('data-exp-ready', '');
            var button = box.querySelector('.exp-tag-printable-section__button');
            button.hidden = false;
            button.addEventListener('click', function () {
                document.documentElement.classList.add('exp-tag-printing-section');
                box.classList.add('exp-tag-printable-section--printing');
                window.print();
            });
            window.addEventListener('afterprint', function () {
                document.documentElement.classList.remove('exp-tag-printing-section');
                box.classList.remove('exp-tag-printable-section--printing');
            });
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
