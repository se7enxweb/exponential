/*
 * Direct links to headings, sections and cards (site.ini [PageAnchorSettings]; doc/eng-us/features/6.0/page-anchors.md).
 *
 * Loaded in the page head, before the page is drawn:
 * 1. marks <html> with exp-anchors-js, so the stylesheet closes the "On this page" list on phones from the first
 *    paint (no jump); the toggle opens and closes it (delegated, so a list swapped in later works too);
 * 2. measures what covers the top of the window (the elements of site.ini OffsetSelectors that are fixed or sticky,
 *    else any fixed or sticky bar across the top) on load, on resize, whenever one changes size (ResizeObserver: a
 *    menu that folds on phones) and right before every jump, into --exp-anchor-measured (OffsetFallback when none
 *    is on screen); without JavaScript the design's --exp-anchor-offset applies;
 * 3. follows a link to an anchor of the same page itself: measures the header as it is at that moment, scrolls the
 *    target's top to just below it (smoothly unless reduced motion is asked for), gives a section near the end of a
 *    short page the room it needs to reach the top, flashes the target and puts the address in the history;
 * 4. puts the target back in place when images or embeds above it change the layout after the jump (after load, and
 *    when an image loads), until the visitor scrolls, clicks or types;
 * 5. opens a closed <details> that holds the target.
 */
(function () {
    'use strict';
    var root = document.documentElement;
    root.classList.add('exp-anchors-js');
    // site.ini [PageAnchorSettings] OffsetSelectors, OffsetFallback, OffsetGap of the siteaccess (data-* of this tag)
    var config = document.currentScript ? document.currentScript.dataset : {};
    var declared = config.offsetSelectors ? config.offsetSelectors : '';
    var fallback = config.offsetFallback || '';
    var GAP = config.offsetGap !== undefined && config.offsetGap !== '' ? parseInt(config.offsetGap, 10) || 0 : 8;
    var userMoved = false;
    var observed = [];
    var lastJump = 0;
    // A bar that changes size during a jump (a header that shrinks once the page scrolls) moves the target with it
    // (the jump's own scrolling is not restarted for it: the target is put back once nothing moves any more)
    var resizeObserver = window.ResizeObserver ? new ResizeObserver(function () {
        measure();
        later();
    }) : null;
    // a bar that turns fixed, sticky or hidden by a class (its size may stay the same)
    var classObserver = window.MutationObserver ? new MutationObserver(function () {
        measure();
        later();
    }) : null;
    var scrollTimer = 0;
    function later() {
        if (Date.now() - lastJump > 2500) {
            return;
        }
        window.clearTimeout(scrollTimer);
        scrollTimer = window.setTimeout(function () { settle(false); }, 120);
    }
    var reduced = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

    // The bars that cover the top of the window: the declared selectors, else any fixed or sticky bar across the top
    function covering() {
        var found = [];
        var nodes;
        try {
            nodes = document.querySelectorAll(declared || 'header, nav, .navbar, [class*="header"], [role="banner"]');
        } catch (e) {
            nodes = [];
        }
        for (var i = 0; i < nodes.length; i++) {
            var style = window.getComputedStyle(nodes[i]);
            if ((style.position !== 'fixed' && style.position !== 'sticky') || style.display === 'none' || style.visibility === 'hidden') {
                continue;
            }
            var rect = nodes[i].getBoundingClientRect();
            if (rect.height <= 0 || rect.height >= window.innerHeight / 2 || (!declared && rect.width <= window.innerWidth / 2)) {
                continue;
            }
            // where its bottom edge is once it covers the top: a fixed bar where it is, a sticky one at its top offset
            var bottom;
            if (style.position === 'fixed') {
                if (rect.top > 40 || rect.bottom <= 0) {
                    continue;
                }
                bottom = rect.bottom;
            } else {
                var top = parseFloat(style.top);
                if (isNaN(top) || top > 40) {
                    continue;
                }
                bottom = top + rect.height;
            }
            found.push({ el: nodes[i], bottom: bottom });
        }
        return found;
    }

    // the declared bars are watched from the start, also while they do not cover the window yet
    function watchDeclared() {
        if (!resizeObserver || !declared) {
            return;
        }
        var nodes;
        try {
            nodes = document.querySelectorAll(declared);
        } catch (e) {
            nodes = [];
        }
        for (var i = 0; i < nodes.length; i++) {
            if (observed.indexOf(nodes[i]) === -1) {
                observed.push(nodes[i]);
                resizeObserver.observe(nodes[i]);
                if (classObserver) {
                    classObserver.observe(nodes[i], { attributes: true, attributeFilter: ['class', 'style', 'hidden'] });
                }
            }
        }
    }

    function measure() {
        var list = covering();
        var bottom = 0;
        for (var i = 0; i < list.length; i++) {
            bottom = Math.max(bottom, list[i].bottom);
            if (resizeObserver && observed.indexOf(list[i].el) === -1) {
                observed.push(list[i].el);
                resizeObserver.observe(list[i].el);
            }
        }
        if (bottom > 0) {
            root.style.setProperty('--exp-anchor-measured', Math.round(bottom + GAP) + 'px');
        } else {
            // nothing covers the top of the window now: OffsetFallback, else just the gap (the design's
            // --exp-anchor-offset is for pages without JavaScript, where nothing can be measured)
            root.style.setProperty('--exp-anchor-measured', fallback || GAP + 'px');
        }
    }

    function offset() {
        measure();
        return parseFloat(window.getComputedStyle(root).scrollPaddingTop) || 0;
    }

    function byHash(hash) {
        var id = hash && hash.charAt(0) === '#' ? hash.slice(1) : '';
        if (!id) {
            return null;
        }
        try {
            id = decodeURIComponent(id);
        } catch (e) {
            // keep it as it is
        }
        return document.getElementById(id);
    }

    function reveal(el) {
        for (var d = el.closest('details'); d; d = d.parentElement ? d.parentElement.closest('details') : null) {
            d.open = true;
        }
    }

    // A section near the end of a short page gets the room it needs to reach the top
    function room(top) {
        var spacer = document.querySelector('.exp-anchor-spacer');
        if (spacer) {
            spacer.style.height = '0px';
        }
        var missing = top - (document.documentElement.scrollHeight - window.innerHeight);
        if (missing > 1) {
            if (!spacer) {
                spacer = document.createElement('div');
                spacer.className = 'exp-anchor-spacer';
                spacer.setAttribute('aria-hidden', 'true');
                document.body.appendChild(spacer);
            }
            spacer.style.height = Math.ceil(missing) + 'px';
        }
    }

    function place(el, smooth) {
        var top = Math.max(0, Math.round(el.getBoundingClientRect().top + window.pageYOffset - offset()));
        room(top);
        window.scrollTo({ top: top, behavior: smooth && !reduced.matches ? 'smooth' : 'auto' });
    }

    function flash(el) {
        el.classList.remove('exp-anchor-target');
        void el.offsetWidth;
        el.classList.add('exp-anchor-target');
        window.setTimeout(function () { el.classList.remove('exp-anchor-target'); }, 4000);
    }

    // After a jump: put the target back when the layout above it moved, until the visitor takes over
    function settle(smooth) {
        var el = byHash(window.location.hash);
        if (!el || userMoved) {
            return;
        }
        var want = offset();
        var now = el.getBoundingClientRect().top;
        if (Math.abs(now - want) > 2) {
            place(el, smooth === true);
        }
    }

    function go(el, hash, smooth, push) {
        userMoved = false;
        lastJump = Date.now();
        reveal(el);
        if (push && window.location.hash !== hash) {
            history.pushState(null, '', hash);
        }
        place(el, smooth);
        flash(el);
        window.setTimeout(function () { settle(false); }, smooth && !reduced.matches ? 900 : 150);
        window.setTimeout(function () { settle(false); }, 1600);
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        var toggle = event.target.closest ? event.target.closest('.exp-toc-toggle') : null;
        if (toggle) {
            var toc = toggle.closest('.exp-toc');
            toc.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', toc.classList.contains('is-open') || !narrow() ? 'true' : 'false');
            return;
        }
        var link = event.target.closest ? event.target.closest('a[href^="#"]') : null;
        if (!link || link.getAttribute('href') === '#' || link.hasAttribute('data-no-anchor-scroll')) {
            return;
        }
        var el = byHash(link.getAttribute('href'));
        if (!el) {
            return;
        }
        event.preventDefault();
        var openToc = link.closest('.exp-toc.is-open');
        if (openToc && narrow()) {
            openToc.classList.remove('is-open');
            var button = openToc.querySelector('.exp-toc-toggle');
            if (button) {
                button.setAttribute('aria-expanded', 'false');
            }
        }
        go(el, link.getAttribute('href'), true, true);
    });

    function narrow() {
        return window.matchMedia && window.matchMedia('(max-width: 47.99em)').matches;
    }

    function syncToggles() {
        var buttons = document.querySelectorAll('.exp-toc-toggle');
        for (var i = 0; i < buttons.length; i++) {
            var toc = buttons[i].closest('.exp-toc');
            buttons[i].setAttribute('aria-expanded', !narrow() || (toc && toc.classList.contains('is-open')) ? 'true' : 'false');
        }
    }

    // A header that turns fixed or sticky (or changes size) once the page scrolls: when the jump's scrolling has
    // stopped, measure again and put the target back below it
    window.addEventListener('scroll', later, { passive: true });

    ['wheel', 'touchmove', 'keydown', 'mousedown'].forEach(function (type) {
        window.addEventListener(type, function () { userMoved = true; }, { passive: true });
    });

    // Images and embeds that load late move what is below them
    document.addEventListener('load', function (event) {
        var t = event.target;
        if (t && (t.tagName === 'IMG' || t.tagName === 'IFRAME' || t.tagName === 'VIDEO') && window.location.hash) {
            settle(false);
        }
    }, true);

    window.addEventListener('hashchange', function () {
        var el = byHash(window.location.hash);
        if (el) {
            go(el, window.location.hash, false, false);
        }
    });
    window.addEventListener('popstate', function () {
        var el = byHash(window.location.hash);
        if (el) {
            go(el, window.location.hash, false, false);
        }
    });

    function init() {
        watchDeclared();
        measure();
        syncToggles();
        // web fonts that arrive late change the height of the text above the target
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () { settle(false); });
        }
        var el = byHash(window.location.hash);
        if (el) {
            lastJump = Date.now();
            reveal(el);
            place(el, false);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    window.addEventListener('load', function () {
        measure();
        settle(false);
        window.setTimeout(function () { settle(false); }, 600);
        window.setTimeout(function () { settle(false); }, 1500);
    });
    window.addEventListener('resize', function () { measure(); syncToggles(); }, { passive: true });
}());
