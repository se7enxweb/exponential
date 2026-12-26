/*
 * Paired players of the media custom tags: data-exp-sync="play" plays, pauses and seeks the players together (video_compare, sign_language_video); data-exp-sync="switch" plays one at a time and switches at the same moment (audio_compare).
 * Vanilla JavaScript, loaded on demand as a module; the tag reads well without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function label(el, key, fallback) {
        var holder = el.closest('[data-exp-l-' + key + ']');
        return holder ? holder.getAttribute('data-exp-l-' + key) : fallback;
    }

    function button(text, cls) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'exp-tag-media-button ' + cls;
        b.textContent = text;
        return b;
    }

    function each(doc, selector, fn) {
        Array.prototype.forEach.call(doc.querySelectorAll(selector + ':not([data-exp-ready])'), function (el) {
            el.setAttribute('data-exp-ready', '');
            fn(el);
        });
    }

    function activate(doc) {
        each(doc, "[data-exp-sync]", function (root) {
            var players = Array.prototype.slice.call(root.querySelectorAll("[data-exp-sync-item]"));
            if (players.length < 2) {
                return;
            }
            var busy = false;
            function others(p, fn) {
                if (busy) { return; }
                busy = true;
                players.forEach(function (o) { if (o !== p) { fn(o); } });
                busy = false;
            }
            if (root.getAttribute("data-exp-sync") === "switch") {
                players.forEach(function (p) {
                    p.addEventListener("play", function () {
                        others(p, function (o) {
                            if (!o.paused) { p.currentTime = o.currentTime; o.pause(); }
                        });
                    });
                });
                return;
            }
            players.forEach(function (p) {
                p.addEventListener("play", function () { others(p, function (o) { o.currentTime = p.currentTime; o.play().catch(function () {}); }); });
                p.addEventListener("pause", function () { others(p, function (o) { o.pause(); }); });
                p.addEventListener("seeked", function () { others(p, function (o) { if (Math.abs(o.currentTime - p.currentTime) > 0.3) { o.currentTime = p.currentTime; } }); });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
