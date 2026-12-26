/*
 * Motion control of the media custom tags (gif_player, video_loop, video_background, logo_wall): a play/pause button for anything that moves (WCAG 2.2.2); loops start only without prefers-reduced-motion.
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

    function toggle(root, onPlay, onPause, startPlaying) {
        var b = button("", "exp-tag-motion__toggle");
        function set(playing) {
            b.setAttribute("aria-pressed", playing ? "false" : "true");
            b.textContent = label(root, playing ? "pause" : "play", playing ? "Pause" : "Play");
        }
        b.addEventListener("click", function () {
            var playing = b.getAttribute("aria-pressed") === "true";
            if (playing) { onPlay(); } else { onPause(); }
            set(playing);
        });
        set(startPlaying);
        root.appendChild(b);
        return b;
    }

    function activate(doc) {
        each(doc, "[data-exp-motion-src]", function (root) {
            var still = root.querySelector("img");
            var link = root.querySelector(".exp-tag-gif-player__link");
            var src = root.getAttribute("data-exp-motion-src");
            var stillSrc = still ? still.src : "";
            if (link) { link.hidden = true; }
            toggle(root, function () {
                if (still) { still.src = src; } else if (link) { link.hidden = false; }
            }, function () {
                if (still && stillSrc) { still.src = stillSrc; }
            }, false);
        });
        each(doc, "[data-exp-motion]", function (root) {
            var video = root.querySelector("video[data-exp-motion-autoplay]");
            if (!video) {
                return;
            }
            var play = !reduced;
            if (play) {
                video.removeAttribute("controls");
                video.play().catch(function () {});
            }
            toggle(root, function () { video.play().catch(function () {}); }, function () { video.pause(); }, play);
        });
        each(doc, "[data-exp-motion-pause]", function (root) {
            if (reduced) {
                return;
            }
            toggle(root, function () { root.classList.remove("exp-tag-logo-wall--paused"); }, function () { root.classList.add("exp-tag-logo-wall--paused"); }, true);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
