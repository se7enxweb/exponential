/*
 * Small audio controls of the media custom tags: links with data-exp-audio play their file (sound_clip, pronunciation, soundboard; one sound at a time); data-exp-audio-stream gets one play/stop button (radio_player); data-exp-audio-toggle a sound on/off switch that starts off (ambient_sound_toggle).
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

    var playing = null;

    function activate(doc) {
        each(doc, "[data-exp-audio]", function (link) {
            link.setAttribute("role", "button");
            link.addEventListener("click", function (e) {
                e.preventDefault();
                if (playing) { playing.pause(); }
                playing = new Audio(link.href);
                playing.play().catch(function () {});
            });
        });
        each(doc, "[data-exp-audio-stream]", function (audio) {
            var b = button(label(audio, "play", "Play"), "exp-tag-radio-player__toggle");
            b.setAttribute("aria-pressed", "false");
            audio.removeAttribute("controls");
            audio.hidden = true;
            b.addEventListener("click", function () {
                if (audio.paused) {
                    audio.play().catch(function () {});
                    b.setAttribute("aria-pressed", "true");
                    b.textContent = label(audio, "stop", "Stop");
                } else {
                    audio.pause();
                    audio.removeAttribute("src");
                    audio.load();
                    audio.src = audio.getAttribute("data-exp-src") || "";
                    b.setAttribute("aria-pressed", "false");
                    b.textContent = label(audio, "play", "Play");
                }
            });
            audio.setAttribute("data-exp-src", audio.currentSrc || audio.src);
            audio.parentNode.insertBefore(b, audio);
        });
        each(doc, "[data-exp-audio-toggle]", function (audio) {
            var b = button(label(audio, "on", "Sound on") + ": " + audio.getAttribute("data-exp-audio-toggle"), "exp-tag-ambient-sound-toggle__switch");
            b.setAttribute("aria-pressed", "false");
            audio.removeAttribute("controls");
            audio.hidden = true;
            b.addEventListener("click", function () {
                var on = audio.paused;
                if (on) { audio.play().catch(function () {}); } else { audio.pause(); }
                b.setAttribute("aria-pressed", on ? "true" : "false");
                b.textContent = label(audio, on ? "off" : "on", on ? "Sound off" : "Sound on") + ": " + audio.getAttribute("data-exp-audio-toggle");
            });
            audio.parentNode.insertBefore(b, audio);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
