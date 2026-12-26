/*
 * Playlists of the media custom tags (audio_playlist, video_playlist, audio_described_video): choosing an item plays it in the shared player; at the end the next one starts. Items with data-exp-playlist-keep-time continue at the same moment (versions of one video).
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
        each(doc, "[data-exp-playlist]", function (root) {
            var player = root.querySelector("[data-exp-playlist-player]");
            var items = Array.prototype.slice.call(root.querySelectorAll("[data-exp-playlist-item]"));
            if (!player || !items.length) {
                return;
            }
            var current = 0;
            function play(i, keep) {
                var time = keep ? player.currentTime : 0;
                var wasPlaying = !player.paused;
                current = i;
                items.forEach(function (item, n) {
                    if (n === i) { item.setAttribute("aria-current", "true"); } else { item.removeAttribute("aria-current"); }
                });
                player.src = items[i].href;
                if (keep) {
                    player.addEventListener("loadedmetadata", function once() {
                        player.removeEventListener("loadedmetadata", once);
                        player.currentTime = time;
                        if (wasPlaying) { player.play().catch(function () {}); }
                    });
                    player.load();
                } else {
                    player.play().catch(function () {});
                }
            }
            items.forEach(function (item, i) {
                item.addEventListener("click", function (e) {
                    e.preventDefault();
                    play(i, item.hasAttribute("data-exp-playlist-keep-time"));
                });
            });
            player.addEventListener("ended", function () {
                if (!items[current].hasAttribute("data-exp-playlist-keep-time") && current + 1 < items.length) {
                    play(current + 1, false);
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
