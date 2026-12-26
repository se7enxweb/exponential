/*
 * Time links of the media custom tags (video_chapters, video_transcript, media_timestamp, video_clip): links with data-exp-seek jump the target player (data-exp-seek-target, else the first player of the page); a WebVTT transcript becomes a list of lines that follows the player; a clip stops at its end.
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

    function target(el) {
        var id = el.getAttribute("data-exp-seek-target");
        return (id && document.getElementById(id)) || document.querySelector("[data-exp-media-target], video, audio");
    }

    function seconds(text) {
        var parts = text.trim().split(":").map(Number);
        return parts.reduce(function (sum, n) { return sum * 60 + n; }, 0);
    }

    // The text of a cue without its markup (<v Name>, <i>) and with its entities decoded; the parsed document is
    // inert: it runs no script and loads nothing
    function plain(markup) {
        return (new DOMParser().parseFromString(markup, "text/html").body.textContent || "").trim();
    }

    function transcript(box) {
        var player = target(box);
        if (!player || !window.fetch) {
            return;
        }
        window.fetch(box.getAttribute("data-exp-transcript"), { credentials: "same-origin" }).then(function (r) {
            return r.ok ? r.text() : "";
        }).then(function (text) {
            var cues = [];
            text.replace(/\r/g, "").split("\n\n").forEach(function (block) {
                var m = block.match(/(\d[\d:.]*)\s+-->\s+(\d[\d:.]*)[^\n]*\n([\s\S]+)/);
                if (m) {
                    cues.push({ start: seconds(m[1]), end: seconds(m[2]), text: plain(m[3]) });
                }
            });
            if (!cues.length) {
                return;
            }
            var list = document.createElement("div");
            cues.forEach(function (cue) {
                var b = document.createElement("button");
                b.type = "button";
                b.className = "exp-tag-video-transcript__cue";
                b.textContent = cue.text;
                b.addEventListener("click", function () {
                    player.currentTime = cue.start;
                    player.play().catch(function () {});
                });
                cue.button = b;
                list.appendChild(b);
            });
            box.appendChild(list);
            player.addEventListener("timeupdate", function () {
                cues.forEach(function (cue) {
                    var on = player.currentTime >= cue.start && player.currentTime < cue.end;
                    if (on) { cue.button.setAttribute("aria-current", "true"); } else { cue.button.removeAttribute("aria-current"); }
                });
            });
        });
    }

    function activate(doc) {
        each(doc, "[data-exp-seek]", function (link) {
            link.addEventListener("click", function (e) {
                var player = target(link);
                if (!player) {
                    return;
                }
                e.preventDefault();
                player.currentTime = parseFloat(link.getAttribute("data-exp-seek")) || 0;
                player.play().catch(function () {});
                player.focus();
            });
        });
        each(doc, "[data-exp-transcript]", transcript);
        each(doc, "[data-exp-clip-end]", function (video) {
            var end = parseFloat(video.getAttribute("data-exp-clip-end"));
            if (end > 0) {
                video.addEventListener("timeupdate", function () {
                    if (video.currentTime >= end) { video.pause(); }
                });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
