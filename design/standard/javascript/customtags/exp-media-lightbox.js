/*
 * Lightbox of the media custom tags (image_gallery, lightbox_image, video_popup, video_grid): a link marked
 * data-exp-lightbox-item inside a [data-exp-lightbox] tag opens its image or video in a native <dialog>, with
 * previous/next for galleries, Escape and a close button. Without this script the link opens the file itself.
 * Vanilla JavaScript, loaded on demand as a module.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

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

    function open(root, items, index, opener) {
        var dialog = document.createElement('dialog');
        dialog.className = 'exp-tag-lightbox-dialog';
        var stage = document.createElement('div');
        var controls = document.createElement('div');
        controls.className = 'exp-tag-media-controls';
        var close = button(label(root, 'close', 'Close'), 'exp-tag-lightbox-dialog__close');
        var prev = button(label(root, 'prev', 'Previous'), 'exp-tag-lightbox-dialog__prev');
        var next = button(label(root, 'next', 'Next'), 'exp-tag-lightbox-dialog__next');

        function show(i) {
            index = (i + items.length) % items.length;
            var link = items[index];
            while (stage.firstChild) {
                stage.removeChild(stage.firstChild);
            }
            if (link.hasAttribute('data-exp-lightbox-video')) {
                var video = document.createElement('video');
                video.controls = true;
                video.autoplay = true;
                var source = document.createElement('source');
                source.src = link.href;
                source.type = link.getAttribute('data-exp-lightbox-video');
                video.appendChild(source);
                var captions = link.getAttribute('data-exp-lightbox-captions');
                if (captions) {
                    var track = document.createElement('track');
                    track.kind = 'captions';
                    track.src = captions;
                    track['default'] = true;
                    video.appendChild(track);
                }
                stage.appendChild(video);
            } else {
                var img = document.createElement('img');
                img.src = link.href;
                var thumb = link.querySelector('img');
                img.alt = thumb ? thumb.alt : '';
                stage.appendChild(img);
            }
            dialog.setAttribute('aria-label', (link.querySelector('img') || {}).alt || link.textContent.trim());
        }

        controls.appendChild(close);
        if (items.length > 1) {
            controls.insertBefore(prev, close);
            controls.insertBefore(next, close);
            prev.addEventListener('click', function () { show(index - 1); });
            next.addEventListener('click', function () { show(index + 1); });
            dialog.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowLeft') { show(index - 1); }
                if (e.key === 'ArrowRight') { show(index + 1); }
            });
        }
        close.addEventListener('click', function () { dialog.close(); });
        dialog.addEventListener('click', function (e) {
            if (e.target === dialog) { dialog.close(); }
        });
        dialog.addEventListener('close', function () {
            dialog.remove();
            if (opener) { opener.focus(); }
        });
        dialog.appendChild(stage);
        dialog.appendChild(controls);
        document.body.appendChild(dialog);
        show(index);
        dialog.showModal();
        close.focus();
    }

    function activate(doc) {
        Array.prototype.forEach.call(doc.querySelectorAll('[data-exp-lightbox]:not([data-exp-ready])'), function (root) {
            root.setAttribute('data-exp-ready', '');
            var items = Array.prototype.slice.call(root.querySelectorAll('[data-exp-lightbox-item]'));
            if (typeof HTMLDialogElement === 'undefined') {
                return;
            }
            items.forEach(function (link, i) {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    open(root, items, i, link);
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { activate(document); });
    } else {
        activate(document);
    }
}());
