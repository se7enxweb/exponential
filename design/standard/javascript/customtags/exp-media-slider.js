/*
 * Slider of the media custom tags (image_carousel, stories_viewer, slideshow_deck, flipbook, reels_strip): adds
 * previous/next buttons, a position read out politely, position dots (when the tag has exp-tag-slider--dots),
 * arrow keys, and autoplay with a pause button when data-exp-autoplay gives seconds (never with
 * prefers-reduced-motion, paused on hover and focus). Without this script the row of slides scrolls.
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

    function setup(root) {
        var track = root.querySelector('.exp-tag-slider__track');
        var slides = Array.prototype.slice.call(root.querySelectorAll('[data-exp-slide]'));
        if (!track || slides.length < 2) {
            return;
        }
        var current = 0;
        var timer = null;
        var controls = document.createElement('div');
        controls.className = 'exp-tag-media-controls';
        var prev = button(label(root, 'prev', 'Previous'), 'exp-tag-slider__prev');
        var next = button(label(root, 'next', 'Next'), 'exp-tag-slider__next');
        var status = document.createElement('p');
        status.className = 'exp-tag-slider__status';
        status.setAttribute('aria-live', 'polite');
        controls.appendChild(prev);
        controls.appendChild(next);
        var dots = [];
        if (root.classList.contains('exp-tag-slider--dots')) {
            var dotBox = document.createElement('div');
            dotBox.className = 'exp-tag-slider__dots';
            slides.forEach(function (slide, i) {
                var dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'exp-tag-slider__dot';
                dot.setAttribute('aria-label', label(root, 'position', 'Position') + ' ' + (i + 1));
                dot.addEventListener('click', function () { go(i); });
                dotBox.appendChild(dot);
                dots.push(dot);
            });
            controls.appendChild(dotBox);
        }
        controls.appendChild(status);

        function go(i) {
            current = (i + slides.length) % slides.length;
            track.scrollTo({ left: slides[current].offsetLeft - track.offsetLeft, behavior: reduced ? 'auto' : 'smooth' });
            status.textContent = slides[current].getAttribute('aria-label') || (current + 1) + ' / ' + slides.length;
            dots.forEach(function (dot, n) {
                if (n === current) { dot.setAttribute('aria-current', 'true'); } else { dot.removeAttribute('aria-current'); }
            });
        }

        prev.addEventListener('click', function () { go(current - 1); });
        next.addEventListener('click', function () { go(current + 1); });
        root.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { go(current - 1); }
            if (e.key === 'ArrowRight') { go(current + 1); }
        });
        track.addEventListener('scroll', function () {
            var nearest = 0;
            slides.forEach(function (slide, n) {
                if (Math.abs(slide.offsetLeft - track.offsetLeft - track.scrollLeft) < Math.abs(slides[nearest].offsetLeft - track.offsetLeft - track.scrollLeft)) {
                    nearest = n;
                }
            });
            current = nearest;
        }, { passive: true });

        var seconds = parseInt(root.getAttribute('data-exp-autoplay') || '0', 10);
        if (seconds > 0 && !reduced) {
            var pause = button(label(root, 'pause', 'Pause'), 'exp-tag-slider__pause');
            pause.setAttribute('aria-pressed', 'false');
            controls.insertBefore(pause, status);
            var start = function () {
                stop();
                timer = window.setInterval(function () { go(current + 1); }, seconds * 1000);
            };
            var stop = function () {
                if (timer) { window.clearInterval(timer); timer = null; }
            };
            pause.addEventListener('click', function () {
                var paused = pause.getAttribute('aria-pressed') === 'true';
                pause.setAttribute('aria-pressed', paused ? 'false' : 'true');
                pause.textContent = label(root, paused ? 'pause' : 'play', paused ? 'Pause' : 'Play');
                if (paused) { start(); } else { stop(); }
            });
            root.addEventListener('mouseenter', stop);
            root.addEventListener('focusin', stop);
            root.addEventListener('mouseleave', function () {
                if (pause.getAttribute('aria-pressed') !== 'true') { start(); }
            });
            start();
        }
        track.parentNode.insertBefore(controls, track.nextSibling);
        status.textContent = slides[0].getAttribute('aria-label') || '1 / ' + slides.length;
    }

    function activate(doc) {
        Array.prototype.forEach.call(doc.querySelectorAll('[data-exp-slider]:not([data-exp-ready])'), function (root) {
            root.setAttribute('data-exp-ready', '');
            setup(root);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
