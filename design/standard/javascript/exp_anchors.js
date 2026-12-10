/*
 * Direct links to headings, sections and cards (site.ini [PageAnchorSettings]; doc/eng-us/features/6.0/page-anchors.md).
 *
 * Loaded in the page head, before the page is drawn:
 * 1. marks <html> with exp-anchors-js, so the stylesheet closes the "On this page" list on phones from the first
 *    paint (no jump), and the toggle button opens and closes it;
 * 2. when the site's stylesheet sets no --exp-anchor-offset, measures a fixed or sticky header at the top of the
 *    window and sets it, so a followed anchor stops below the header instead of under it;
 * 3. opens a closed <details> that holds the target of a link.
 */
(function () {
    'use strict';
    var root = document.documentElement;
    root.classList.add('exp-anchors-js');
    var measure = window.getComputedStyle(root).getPropertyValue('--exp-anchor-offset').trim() === '';

    function headerBottom() {
        var bottom = 0;
        var nodes = document.querySelectorAll('header, nav, .navbar, [class*="header"]');
        for (var i = 0; i < nodes.length; i++) {
            var style = window.getComputedStyle(nodes[i]);
            if (style.position !== 'fixed' && style.position !== 'sticky') {
                continue;
            }
            var rect = nodes[i].getBoundingClientRect();
            if (rect.top <= 40 && rect.height > 0 && rect.height < window.innerHeight / 2 && rect.width > window.innerWidth / 2) {
                bottom = Math.max(bottom, rect.bottom);
            }
        }
        return bottom;
    }

    function setOffset() {
        if (measure) {
            var bottom = headerBottom();
            root.style.setProperty('--exp-anchor-offset', Math.round(bottom > 0 ? bottom + 16 : 16) + 'px');
        }
    }

    function reveal() {
        var id = window.location.hash ? decodeURIComponent(window.location.hash.slice(1)) : '';
        var el = id ? document.getElementById(id) : null;
        if (!el) {
            return;
        }
        var opened = false;
        for (var d = el.closest('details'); d; d = d.parentElement ? d.parentElement.closest('details') : null) {
            if (!d.open) {
                d.open = true;
                opened = true;
            }
        }
        if (opened) {
            el.scrollIntoView({ block: 'start' });
        }
    }

    function init() {
        setOffset();
        var tocs = document.querySelectorAll('.exp-toc');
        for (var i = 0; i < tocs.length; i++) {
            (function (toc) {
                var button = toc.querySelector('.exp-toc-toggle');
                if (!button) {
                    return;
                }
                var narrow = window.matchMedia('(max-width: 47.99em)');
                var sync = function () {
                    button.setAttribute('aria-expanded', !narrow.matches || toc.classList.contains('is-open') ? 'true' : 'false');
                };
                button.addEventListener('click', function () {
                    toc.classList.toggle('is-open');
                    sync();
                });
                toc.addEventListener('click', function (event) {
                    if (narrow.matches && event.target.closest('a')) {
                        toc.classList.remove('is-open');
                        sync();
                    }
                });
                if (narrow.addEventListener) {
                    narrow.addEventListener('change', sync);
                }
                sync();
            }(tocs[i]));
        }
        reveal();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    window.addEventListener('load', setOffset);
    window.addEventListener('resize', setOffset, { passive: true });
    window.addEventListener('hashchange', reveal);
}());
