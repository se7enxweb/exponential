/*
 * Share links of library custom tags (social_share, email_this_page). Vanilla JavaScript, linked on demand as a module. No tracker and
 * no script of a network: every link is a plain address the reader follows. When the tag names no address, this
 * script fills the links with the current page and shows them; where the browser offers its own share dialog
 * (navigator.share), a button opens it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    var patterns = {
        email: 'mailto:?subject={T}&body={U}',
        bluesky: 'https://bsky.app/intent/compose?text={TU}',
        linkedin: 'https://www.linkedin.com/sharing/share-offsite/?url={U}',
        whatsapp: 'https://wa.me/?text={TU}',
        telegram: 'https://t.me/share/url?url={U}&text={T}',
        facebook: 'https://www.facebook.com/sharer/sharer.php?u={U}',
        x: 'https://x.com/intent/post?url={U}&text={T}',
        reddit: 'https://www.reddit.com/submit?url={U}&title={T}',
        threads: 'https://www.threads.net/intent/post?text={TU}',
        xing: 'https://www.xing.com/spi/shares/new?url={U}'
    };

    function activate(root) {
        Array.prototype.forEach.call(root.querySelectorAll('a[data-exp-share-mail]:not([data-exp-share-ready])'), function (link) {
            link.setAttribute('data-exp-share-ready', '');
            var box = link.closest('[data-exp-tag]');
            var url = (box && box.getAttribute('data-exp-share-url')) || window.location.href.split('#')[0];
            var text = (box && box.getAttribute('data-exp-share-text')) || document.title;
            link.href = 'mailto:?subject=' + encodeURIComponent(text) + '&body=' + encodeURIComponent(url);
            link.hidden = false;
        });
        Array.prototype.forEach.call(root.querySelectorAll('[data-exp-tag="social_share"]:not([data-exp-share-ready])'), function (box) {
            box.setAttribute('data-exp-share-ready', '');
            var url = box.getAttribute('data-exp-share-url') || window.location.href.split('#')[0];
            var text = box.getAttribute('data-exp-share-text') || document.title;
            Array.prototype.forEach.call(box.querySelectorAll('li[data-exp-share]'), function (item) {
                var network = item.getAttribute('data-exp-share');
                if (network === 'native') {
                    if (navigator.share) {
                        item.hidden = false;
                        item.querySelector('button').addEventListener('click', function () {
                            navigator.share({ title: text, url: url }).catch(function () {});
                        });
                    }
                    return;
                }
                var pattern = patterns[network];
                var link = item.querySelector('a');
                if (!pattern || !link) {
                    return;
                }
                link.href = pattern.replace('{TU}', encodeURIComponent(text + ' ' + url))
                    .replace('{U}', encodeURIComponent(url)).replace('{T}', encodeURIComponent(text));
                item.hidden = false;
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            activate(document);
        });
    } else {
        activate(document);
    }
}());
