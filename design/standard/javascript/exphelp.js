/**
 * The help pages (module exphelp, doc/eng-us/features/6.0/help-system.md): instant search, keyboard shortcuts, the table of
 * contents that follows the reading position, copy buttons on code and collapsible sections. Every page works without
 * this file: the search form posts to exphelp/search, the contents are plain #anchors, code is a plain <pre>.
 * Every address this file builds carries its options as view parameters (/(q)/<words>/(format)/json), never as a
 * GET query string.
 *
 * Hooks (data-* attributes, no inline script or handler, so it runs under the admin's Content Security Policy):
 * - [data-exphelp] the page root; data-exphelp-i18n holds the translated strings as JSON.
 * - form[data-exphelp-search] with data-exphelp-endpoint (the JSON search view), an input [data-exphelp-search-input],
 *   filters [data-exphelp-filter] (select, checkbox or radio named audience, category or type) and a results
 *   container [data-exphelp-results] (the input's aria-controls, or the first one in the form or the page).
 *   With data-exphelp-canonical-base (the search view's address) the form goes to the canonical address of the search,
 *   and on the search page the address follows the search; an empty field with a filter set lists that filter's pages.
 * - [data-exphelp-content] the rendered page; data-exphelp-collapsible="h2" adds a show/hide button to each h2.
 * - nav[data-exphelp-toc] links to #ids of the headings; the one being read gets aria-current="location".
 * - a[data-exphelp-prev], a[data-exphelp-next] the previous and next page.
 * - [data-exphelp-records] a record page (expHelpRecordRenderer): a filter field over its rows and sort buttons in the
 *   headers of its table[data-exphelp-sortable] (cells sort by data-sort-value, else their text).
 * - nav[data-exphelp-nav] the tree of all help pages; its input[data-exphelp-navfilter] (hidden until this file shows
 *   it) narrows the tree to the pages whose title or folder has every typed word; the count goes to
 *   [data-exphelp-navfilter-status]. The folders the filter opened close again when the field is emptied; a
 *   button [data-exphelp-navfilter-clear] (shown while there is a filter) or Esc empties it. The filter text and the
 *   folders the reader opened or closed (by data-nav-path) are kept in localStorage ("exphelp-nav") from page to
 *   page; the folders of the current page (a[aria-current="page"]) are always open.
 * - [data-exphelp-contents-controls] (the contents page, hidden until this file shows it): buttons
 *   [data-exphelp-expand-all] and [data-exphelp-collapse-all] open or close every folder of the tree their
 *   aria-controls names; an address with the #id of a folder opens it.
 * Keys: / focuses the search, ArrowDown/ArrowUp move through the results, Enter opens one, Esc closes the results;
 * j/k go to the next/previous heading, [ and ] to the previous/next page.
 */
(function () {
    'use strict';

    var DEFAULTS = {
        copy: 'Copy', copyLabel: 'Copy code', copied: 'Copied', copyFailed: 'Press Ctrl+C to copy',
        noResults: 'No help page matches your search.', resultsCount: '%count results', resultCount: '1 result',
        searching: 'Searching...', error: 'The search is not available. Press Enter to search.',
        collapse: 'Hide section: %title', expand: 'Show section: %title',
        relaxed: 'No page contains every word; these pages contain some of them.',
        recordsFilter: 'Filter', recordsPlaceholder: 'Version, name, year or revision',
        recordsCount: '%count of %total entries', sortBy: 'Sort by %title',
        navCount: '%count pages match', navNone: 'No page title matches',
        allOpen: 'Every folder is open.', allClosed: 'Every folder is closed.'
    };
    var DEBOUNCE = 150;
    var LIMIT = 20;

    function arr(list) { return Array.prototype.slice.call(list || []); }
    function closestRoot(el) { return (el && el.closest && el.closest('[data-exphelp]')) || document; }

    function strings(root) {
        var out = {}, k, raw = root && root.getAttribute ? root.getAttribute('data-exphelp-i18n') : null, data = null;
        for (k in DEFAULTS) { if (Object.prototype.hasOwnProperty.call(DEFAULTS, k)) { out[k] = DEFAULTS[k]; } }
        if (raw) {
            try { data = JSON.parse(raw); } catch (e) { data = null; }
        }
        if (data && typeof data === 'object') {
            for (k in data) {
                if (Object.prototype.hasOwnProperty.call(data, k) && typeof data[k] === 'string' && data[k] !== '') { out[k] = data[k]; }
            }
        }
        return out;
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined && text !== null) { node.textContent = String(text); }
        return node;
    }

    var uid = 0;
    function ensureId(node, prefix) {
        if (!node.id) { uid += 1; node.id = prefix + '-' + uid; }
        return node.id;
    }

    // "a &lt;b&gt; <mark>c</mark>" -> [["a <b> ", false], ["c", true]], for a server without snippet_parts
    function decode(text) {
        return text.replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&amp;/g, '&');
    }
    function snippetParts(result) {
        if (Array.isArray(result.snippet_parts)) {
            return result.snippet_parts.filter(function (p) { return Array.isArray(p) && typeof p[0] === 'string'; })
                .map(function (p) { return [p[0], !!p[1]]; });
        }
        if (typeof result.snippet !== 'string' || result.snippet === '') { return []; }
        return result.snippet.split(/<\/?mark>/).map(function (part, i) { return [decode(part.replace(/<[^>]*>/g, '')), i % 2 === 1]; })
            .filter(function (p) { return p[0] !== ''; });
    }

    // Only links into this site or https: a result's url comes from the server, but never a javascript: one
    function safeUrl(url) {
        url = String(url || '');
        if (/^\/(?!\/)/.test(url) || /^https:\/\//i.test(url) || /^#/.test(url)) { return url; }
        return '';
    }

    /* ---------------------------------------------------------------- search */

    // /exphelp/search/(q)/<words>/(category)/<id>/(audience)/<id>/(type)/<id>/(extension)/<name>: only the parts that
    // are set, in this order; '/', '(' and ')' in the words become spaces, a space shows as '+'
    function canonicalUrl(base, p) {
        var url = base, q = String(p.q || '').replace(/[\/()]/g, ' ').replace(/\s+/g, ' ').trim();
        if (q !== '') { url += '/(q)/' + encodeURIComponent(q).replace(/%20/g, '+'); }
        ['category', 'audience', 'type', 'extension'].forEach(function (name) {
            var values = p.groups && p.groups[name];
            if (values && values.length) { url += '/(' + name + ')/' + encodeURIComponent(values.join(',')); }
        });
        return url;
    }

    // history.replaceState refuses an address of another origin; the address then stays as it is
    function replaceAddress(url) {
        if (!url || !window.history || typeof window.history.replaceState !== 'function') { return; }
        try { window.history.replaceState(null, '', url); } catch (e) { return; }
    }

    function Search(form) {
        this.form = form;
        this.root = closestRoot(form);
        this.t = strings(this.root);
        this.input = form.querySelector('[data-exphelp-search-input]');
        this.endpoint = String(form.getAttribute('data-exphelp-endpoint') || '').replace(/[?#].*$/, '').replace(/\/+$/, '');
        this.base = String(form.getAttribute('data-exphelp-canonical-base') || '').replace(/\/+$/, '');
        this.seq = 0;
        this.timer = null;
        this.lastKey = null;
        if (!this.input || !this.endpoint) { return; }
        var controls = this.input.getAttribute('aria-controls');
        this.box = (controls && document.getElementById(controls)) || form.querySelector('[data-exphelp-results]')
            || (this.root.querySelector ? this.root.querySelector('[data-exphelp-results]') : null);
        if (!this.box) {
            this.box = el('div', 'a4-help-results');
            this.box.setAttribute('data-exphelp-results', '');
            this.box.hidden = true;
            form.appendChild(this.box);
        }
        this.input.setAttribute('aria-controls', ensureId(this.box, 'exphelp-results'));
        this.input.setAttribute('autocomplete', 'off');
        this.status = this.box.querySelector('[data-exphelp-status]');
        if (!this.status) {
            this.status = el('p', 'a4-help-results__status');
            this.status.setAttribute('data-exphelp-status', '');
            this.status.setAttribute('role', 'status');
            this.box.appendChild(this.status);
        }
        this.bind();
    }

    Search.prototype.bind = function () {
        var self = this;
        this.input.addEventListener('input', function () { self.schedule(); });
        arr(this.form.querySelectorAll('[data-exphelp-filter]')).forEach(function (f) {
            f.addEventListener('change', function () { self.run(); });
        });
        this.form.addEventListener('keydown', function (event) { self.key(event); });
        // sent with JavaScript, the form goes to the canonical address of the search
        // (/exphelp/search/(q)/<words>/(category)/<id>/...), the one the server's pages link to as well
        this.form.addEventListener('submit', function (event) {
            if (!self.base) { return; }
            event.preventDefault();
            window.location.assign(canonicalUrl(self.base, self.params()));
        });
        // the results may sit outside the form: their keys reach the search too
        if (!this.form.contains(this.box)) { this.box.addEventListener('keydown', function (event) { self.key(event); }); }
    };

    Search.prototype.params = function () {
        var q = String(this.input.value || '').trim();
        var groups = {}, order = [];
        arr(this.form.querySelectorAll('[data-exphelp-filter]')).forEach(function (f) {
            var name = f.getAttribute('name');
            var type = (f.getAttribute('type') || '').toLowerCase();
            if (!name || f.disabled) { return; }
            if ((type === 'checkbox' || type === 'radio') && !f.checked) { return; }
            if (!groups[name]) { groups[name] = []; order.push(name); }
            if (f.value !== '' && groups[name].indexOf(f.value) < 0) { groups[name].push(f.value); }
        });
        var filtered = order.some(function (name) { return groups[name].length > 0; });
        // the JSON request: the canonical view parameters plus (limit) and (format)/json, no query string
        var query = canonicalUrl('', { q: q, groups: groups }) + '/(limit)/' + LIMIT + '/(format)/json';
        return { q: q, groups: groups, filtered: filtered, query: query };
    };

    Search.prototype.schedule = function () {
        var self = this;
        if (this.timer) { clearTimeout(this.timer); }
        this.timer = setTimeout(function () { self.timer = null; self.run(); }, DEBOUNCE);
    };

    Search.prototype.run = function () {
        var self = this, p = this.params();
        // an empty field with a filter set lists the pages of that filter (the server's browse mode)
        if (p.q === '' && !p.filtered) {
            this.seq += 1; this.lastKey = null; this.close(true);
            if (this.onSearchPage()) { replaceAddress(this.base); }
            return;
        }
        if (p.query === this.lastKey && !this.box.hidden) { return; }
        this.lastKey = p.query;
        var seq = (this.seq += 1);
        var url = this.endpoint + p.query;
        this.box.setAttribute('aria-busy', 'true');
        if (typeof fetch !== 'function') { this.fail(); return; }
        fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.json();
            })
            .then(function (data) { if (seq === self.seq) { self.render(data); self.sync(data); } })
            .catch(function () { if (seq === self.seq) { self.fail(); } });
    };

    // Only the search page itself keeps its address in step with the search
    Search.prototype.onSearchPage = function () {
        if (!this.base || !window.location) { return false; }
        var path = String(window.location.pathname || '');
        return path === this.base || path.indexOf(this.base + '/') === 0;
    };

    Search.prototype.sync = function (data) {
        if (!data || !this.onSearchPage()) { return; }
        var href = typeof data.canonical_href === 'string' ? safeUrl(data.canonical_href) : '';
        replaceAddress(href || canonicalUrl(this.base, this.params()));
    };

    Search.prototype.fail = function () {
        this.lastKey = null;
        this.clearList();
        this.box.removeAttribute('aria-busy');
        this.status.textContent = this.t.error;
        this.box.hidden = false;
    };

    Search.prototype.clearList = function () {
        arr(this.box.querySelectorAll('[data-exphelp-generated]')).forEach(function (n) {
            if (n.parentNode) { n.parentNode.removeChild(n); }
        });
    };

    Search.prototype.render = function (data) {
        var t = this.t, results = data && Array.isArray(data.results) ? data.results : (data && Array.isArray(data.hits) ? data.hits : []);
        var total = data && typeof data.total === 'number' ? data.total : results.length;
        this.clearList();
        this.box.removeAttribute('aria-busy');
        // a server-rendered list (the search page without JavaScript) gives way to the live one
        arr(this.box.querySelectorAll('[data-exphelp-server]')).forEach(function (n) { n.hidden = true; });
        if (data && data.relaxed && results.length) {
            var note = el('p', 'a4-help-results__relaxed', t.relaxed);
            note.setAttribute('data-exphelp-generated', '');
            this.box.appendChild(note);
        }
        if (results.length) {
            var list = el('ul', 'a4-help-results__list');
            list.setAttribute('data-exphelp-generated', '');
            results.forEach(function (r) {
                var href = safeUrl(r.href || r.url);
                if (!href) { return; }
                var li = el('li', 'a4-help-result');
                li.setAttribute('data-exphelp-result', '');
                var a = el('a', 'a4-help-result__link');
                a.setAttribute('href', href);
                a.appendChild(el('span', 'a4-help-result__title', r.title || r.path || href));
                if (r.section) { a.appendChild(el('span', 'a4-help-result__section', r.section)); }
                var parts = snippetParts(r);
                if (parts.length) {
                    var snip = el('span', 'a4-help-result__snippet');
                    parts.forEach(function (p) { snip.appendChild(el(p[1] ? 'mark' : 'span', '', p[0])); });
                    a.appendChild(snip);
                }
                var tags = [].concat(Array.isArray(r.audience) ? r.audience : (r.audience ? [r.audience] : []), r.category ? [r.category] : []);
                if (tags.length) {
                    var meta = el('span', 'a4-help-result__meta');
                    tags.forEach(function (tag) { meta.appendChild(el('span', 'a4-tag', tag)); });
                    a.appendChild(meta);
                }
                li.appendChild(a);
                list.appendChild(li);
            });
            this.box.appendChild(list);
        }
        this.status.textContent = results.length ? (total === 1 ? t.resultCount : t.resultsCount.replace('%count', String(total))) : t.noResults;
        this.facets(data && data.facets);
        this.box.hidden = false;
        this.input.setAttribute('aria-expanded', 'true');
    };

    Search.prototype.facets = function (facets) {
        if (!facets || typeof facets !== 'object') { return; }
        arr(this.root.querySelectorAll('[data-exphelp-facet]')).forEach(function (node) {
            var key = String(node.getAttribute('data-exphelp-facet')).split(':');
            var group = facets[key[0]], count = node.querySelector('[data-exphelp-count]');
            if (count && group && typeof group === 'object') { count.textContent = String(group[key[1]] || 0); }
        });
    };

    Search.prototype.close = function (clearStatus) {
        this.clearList();
        if (clearStatus) { this.status.textContent = ''; }
        arr(this.box.querySelectorAll('[data-exphelp-server]')).forEach(function (n) { n.hidden = false; });
        var hasServer = this.box.querySelectorAll('[data-exphelp-server]').length > 0;
        if (!hasServer) { this.box.hidden = true; }
        this.input.setAttribute('aria-expanded', 'false');
    };

    Search.prototype.links = function () {
        return arr(this.box.querySelectorAll('[data-exphelp-result] a')).filter(function (a) {
            for (var n = a; n && n.nodeType === 1; n = n.parentNode) { if (n.hidden) { return false; } }
            return true;
        });
    };

    Search.prototype.mark = function (link) {
        this.links().forEach(function (a) { a.classList.remove('is-active'); });
        if (link) { link.classList.add('is-active'); link.focus(); }
    };

    Search.prototype.key = function (event) {
        if (event.ctrlKey || event.metaKey || event.altKey) { return; }
        var links = this.links(), target = event.target, i = links.indexOf(target);
        if (event.key === 'ArrowDown' || event.key === 'Down') {
            if (!links.length || this.box.hidden) { return; }
            event.preventDefault();
            this.mark(links[i < 0 ? 0 : Math.min(i + 1, links.length - 1)]);
        } else if (event.key === 'ArrowUp' || event.key === 'Up') {
            if (i < 0) { return; }
            event.preventDefault();
            if (i === 0) { this.mark(null); this.input.focus(); } else { this.mark(links[i - 1]); }
        } else if (event.key === 'Escape' || event.key === 'Esc') {
            event.preventDefault();
            if (i >= 0) { this.mark(null); this.input.focus(); return; }
            if (!this.box.hidden && this.box.querySelectorAll('[data-exphelp-generated]').length) { this.seq += 1; this.close(true); return; }
            if (this.input.value) { this.input.value = ''; this.seq += 1; this.lastKey = null; this.close(true); return; }
            this.input.blur();
        } else if (event.key === 'Enter' && target === this.input) {
            // the first result opens at once when the list is up; otherwise the form goes to the search page
            if (this.timer || this.box.hidden || !links.length) { return; }
            event.preventDefault();
            window.location.assign(links[0].getAttribute('href'));
        }
    };

    /* ---------------------------------------------------------------- page */

    function headings(content) {
        return arr(content.querySelectorAll('h2, h3')).filter(function (h) { return !!h.id; });
    }

    function contentOf(doc) { return doc.querySelector('[data-exphelp-content]'); }

    function inView(node) {
        for (var n = node; n && n.nodeType === 1; n = n.parentNode) {
            if (n.hidden) { return false; }
        }
        return true;
    }

    // Copy buttons on each <pre> of the page
    function setupCopy(content, t) {
        arr(content.querySelectorAll('pre')).forEach(function (pre) {
            var wrap = pre.parentNode;
            if (!wrap || !wrap.classList || !wrap.classList.contains('a4-help-code')) {
                wrap = el('div', 'a4-help-code');
                pre.parentNode.insertBefore(wrap, pre);
                wrap.appendChild(pre);
            }
            if (wrap.querySelector('[data-exphelp-copy]')) { return; }
            var button = el('button', 'a4-btn a4-help-copy', t.copy);
            button.setAttribute('type', 'button');
            button.setAttribute('data-exphelp-copy', '');
            button.setAttribute('aria-label', t.copyLabel);
            wrap.appendChild(button);
        });
    }

    function announce(root, text) {
        var live = root.querySelector('[data-exphelp-announce]');
        if (!live) {
            live = el('p', 'a4-sr-only');
            live.setAttribute('data-exphelp-announce', '');
            live.setAttribute('role', 'status');
            (root.body || root).appendChild(live);
        }
        live.textContent = '';
        live.textContent = text;
    }

    function copy(button) {
        var root = closestRoot(button), t = strings(root);
        var wrap = button.closest('.a4-help-code');
        var code = wrap && (wrap.querySelector('code') || wrap.querySelector('pre'));
        var text = code ? code.textContent : '';
        function done(ok) {
            button.textContent = ok ? t.copied : t.copyFailed;
            button.classList.toggle('is-copied', ok);
            announce(root, ok ? t.copied : t.copyFailed);
            setTimeout(function () { button.textContent = t.copy; button.classList.remove('is-copied'); }, 2000);
        }
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
        } else {
            done(false);
        }
    }

    // hidden="until-found": a closed section the browser still searches (find in page) and opens for a link to a
    // heading in it, firing beforematch; without it (older browsers) the section is plain hidden
    function untilFound() {
        return !!document.documentElement && 'onbeforematch' in document.documentElement;
    }
    function hide(section) {
        if (untilFound()) { section.setAttribute('hidden', 'until-found'); } else { section.hidden = true; }
    }
    // the element after a heading, past white space and comments
    function nextElement(node) {
        var n = node.nextSibling;
        while (n && n.nodeType !== 1) { n = n.nextSibling; }
        return n;
    }

    // A show/hide button on each h2 of a page marked data-exphelp-collapsible; the section is everything up to the
    // next h1/h2. Sections start open; a link to a heading inside a closed one opens it. A long page comes folded from
    // the server (Viewer::folded(): its later sections already in div.a4-help-section hidden="until-found"): those
    // sections are taken as they are and their buttons start closed.
    function setupCollapse(content, t) {
        var level = String(content.getAttribute('data-exphelp-collapsible') || '').toLowerCase();
        if (level !== 'h2') { return; }
        // the h2s sit in the renderer's div.a4-help-body or straight in the content
        var first = content.querySelector('h2');
        var box = first && first.parentNode && content.contains(first.parentNode) ? first.parentNode : content;
        arr(box.children).forEach(function (h) {
            if (h.tagName !== 'H2' || h.querySelector('[data-exphelp-collapse]')) { return; }
            var section = nextElement(h);
            if (!section || !section.classList || !section.classList.contains('a4-help-section')) {
                section = el('div', 'a4-help-section');
                var next = h.nextSibling;
                while (next && !(next.nodeType === 1 && /^H[12]$/.test(next.tagName))) {
                    var move = next;
                    next = next.nextSibling;
                    section.appendChild(move);
                }
                if (next) { box.insertBefore(section, next); } else { box.appendChild(section); }
            } else if (section.hidden && !untilFound()) {
                // folded by the server, in a browser that would not find its text: plain hidden, opened by a link
                section.hidden = true;
            }
            var open = !section.hidden;
            var title = headingText(h);
            var button = el('button', 'a4-help-collapse');
            button.setAttribute('type', 'button');
            button.setAttribute('data-exphelp-collapse', '');
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            button.setAttribute('aria-controls', ensureId(section, (h.id || 'exphelp') + '-section'));
            button.setAttribute('aria-label', label(open ? t.collapse : t.expand, title));
            button.setAttribute('data-exphelp-title', title);
            h.appendChild(button);
        });
    }


    // Record pages (the release and branch history, [data-exphelp-records]): a filter field over all their rows and
    // sort buttons in the column headers. Without this file the tables are complete and in date order.
    function setupRecords(content, t) {
        arr(content.querySelectorAll('[data-exphelp-records]')).forEach(function (box) {
            if (box.querySelector('[data-exphelp-records-filter]')) { return; }
            var tables = arr(box.querySelectorAll('table[data-exphelp-sortable]'));
            var rows = [];
            tables.forEach(function (table) { rows = rows.concat(bodyRows(table)); });
            if (!rows.length) { return; }
            var tools = el('div', 'a4-help-records-tools');
            var field = el('label', 'a4-help-records-filter');
            var input = el('input', 'a4-field');
            input.setAttribute('type', 'search');
            input.setAttribute('data-exphelp-records-filter', '');
            input.setAttribute('placeholder', t.recordsPlaceholder);
            input.setAttribute('autocomplete', 'off');
            field.appendChild(el('span', 'a4-help-records-filter-label', t.recordsFilter));
            field.appendChild(input);
            var status = el('p', 'a4-help-records-count');
            status.setAttribute('aria-live', 'polite');
            tools.appendChild(field);
            tools.appendChild(status);
            var after = box.querySelector('.a4-help-records-stats');
            if (after && after.parentNode === box) { box.insertBefore(tools, after.nextSibling); } else { box.insertBefore(tools, box.firstChild); }

            var texts = rows.map(function (row) { return row.textContent.replace(/\s+/g, ' ').toLowerCase(); });
            var timer = null;
            function apply() {
                var terms = input.value.toLowerCase().split(/\s+/).filter(function (w) { return w !== ''; });
                var shown = 0;
                rows.forEach(function (row, i) {
                    var match = terms.every(function (w) { return texts[i].indexOf(w) >= 0; });
                    row.hidden = !match;
                    if (match) { shown += 1; }
                });
                tables.forEach(function (table) {
                    var any = bodyRows(table).some(function (r) { return !r.hidden; });
                    var holder = table.closest('details') || table.closest('.a4-help-table-wrap') || table;
                    holder.hidden = !any;
                    if (any && terms.length) { reveal(table); }
                });
                status.textContent = terms.length ? t.recordsCount.replace('%count', String(shown)).replace('%total', String(rows.length)) : '';
            }
            input.addEventListener('input', function () {
                if (timer) { window.clearTimeout(timer); }
                timer = window.setTimeout(apply, DEBOUNCE);
            });
            input.addEventListener('search', apply);

            tables.forEach(function (table) {
                var head = table.querySelector('thead tr');
                if (!head) { return; }
                cellsOf(head).forEach(function (th, index) {
                    if (th.getAttribute('data-sort') === 'none' || th.querySelector('button')) { return; }
                    var title = th.textContent.replace(/\s+/g, ' ').trim();
                    var button = el('button', 'a4-help-sort', title);
                    button.setAttribute('type', 'button');
                    button.setAttribute('aria-label', t.sortBy.replace('%title', title));
                    th.textContent = '';
                    th.appendChild(button);
                    button.addEventListener('click', function () { sortTable(table, th, index); });
                });
            });
        });
    }

    function bodyRows(table) {
        var body = table.querySelector('tbody');
        return body ? arr(body.children).filter(function (n) { return n.tagName === 'TR'; }) : [];
    }

    function cellsOf(row) {
        return arr(row.children).filter(function (n) { return n.tagName === 'TD' || n.tagName === 'TH'; });
    }

    function sortValue(row, index) {
        var cell = cellsOf(row)[index];
        if (!cell) { return ''; }
        var v = cell.getAttribute('data-sort-value');
        return v !== null ? v : cell.textContent.replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function sortTable(table, th, index) {
        var ascending = th.getAttribute('aria-sort') !== 'ascending';
        cellsOf(th.parentNode).forEach(function (cell) { cell.removeAttribute('aria-sort'); });
        th.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
        var body = table.querySelector('tbody');
        if (!body) { return; }
        var rows = bodyRows(table).map(function (row, i) { return { row: row, value: sortValue(row, index), i: i }; });
        rows.sort(function (a, b) {
            // empty values last in both directions, then the original order
            if (a.value === '' || b.value === '') { return a.value === b.value ? a.i - b.i : (a.value === '' ? 1 : -1); }
            var c = a.value.localeCompare(b.value, undefined, { numeric: true });
            return (c === 0 ? a.i - b.i : (ascending ? c : -c));
        });
        rows.forEach(function (r) { body.appendChild(r.row); });
    }
    // A heading's text without its # anchor link
    function headingText(h) {
        return arr(h.childNodes).filter(function (n) {
            return !(n.nodeType === 1 && n.classList.contains('a4-help-anchor'));
        }).map(function (n) { return n.textContent; }).join('').replace(/\s+/g, ' ').trim();
    }

    // "Hide section: %title", or a plain "Collapse" followed by the heading
    function label(text, title) {
        return text.indexOf('%title') >= 0 ? text.replace('%title', title) : (title ? text + ': ' + title : text);
    }

    function toggle(button, open) {
        var t = strings(closestRoot(button));
        var section = document.getElementById(button.getAttribute('aria-controls'));
        if (!section) { return; }
        if (open === undefined) { open = button.getAttribute('aria-expanded') !== 'true'; }
        if (open) { section.hidden = false; } else { hide(section); }
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.setAttribute('aria-label', label(open ? t.collapse : t.expand, button.getAttribute('data-exphelp-title') || ''));
    }

    // Opens whatever hides the element: a closed section, a <details>
    function reveal(node) {
        for (var n = node; n && n.nodeType === 1; n = n.parentNode) {
            if (n.tagName === 'DETAILS' && !n.hasAttribute('open')) { n.setAttribute('open', ''); }
            if (n.hidden && n.classList.contains('a4-help-section')) {
                var b = document.querySelector('[aria-controls="' + n.id + '"]');
                if (b) { toggle(b, true); }
            }
        }
    }

    function revealHash() {
        var id = String(window.location.hash || '').replace(/^#/, '');
        if (!id) { return; }
        try { id = decodeURIComponent(id); } catch (e) { return; }
        var target = document.getElementById(id);
        if (target) { reveal(target); }
    }

    // The table of contents marks the last heading that has passed the top of the window
    function Spy(content, toc) {
        this.content = content;
        this.toc = toc;
        this.links = {};
        var self = this;
        arr(toc.querySelectorAll('a')).forEach(function (a) {
            var href = a.getAttribute('href') || '';
            if (href.charAt(0) === '#' && href.length > 1) { self.links[href.slice(1)] = a; }
        });
        this.current = null;
        this.pending = false;
    }
    Spy.prototype.update = function () {
        var offset = 96, self = this;
        var list = headings(this.content).filter(function (h) { return self.links[h.id] && inView(h); });
        // the last heading above the line; the first one until any has passed it
        var passed = list.filter(function (h) { return h.getBoundingClientRect().top <= offset; });
        var found = passed.length ? passed[passed.length - 1] : (list[0] || null);
        var id = found ? found.id : null;
        if (id === this.current) { return; }
        if (this.current && this.links[this.current]) {
            this.links[this.current].removeAttribute('aria-current');
            this.links[this.current].classList.remove('is-current');
        }
        this.current = id;
        if (id && this.links[id]) {
            this.links[id].setAttribute('aria-current', 'location');
            this.links[id].classList.add('is-current');
        }
    };
    Spy.prototype.schedule = function () {
        var self = this;
        if (this.pending) { return; }
        this.pending = true;
        (window.requestAnimationFrame || function (fn) { return setTimeout(fn, 16); })(function () { self.pending = false; self.update(); });
    };

    function jump(content, step) {
        var list = headings(content).filter(inView), offset = 100, i, pick = null;
        for (i = 0; i < list.length; i++) {
            var top = list[i].getBoundingClientRect().top;
            if (step > 0 && top > offset + 1) { pick = list[i]; break; }
            if (step < 0 && top < offset - 1) { pick = list[i]; }
        }
        if (!pick) { return false; }
        if (pick.scrollIntoView) { pick.scrollIntoView({ block: 'start' }); }
        if (window.history && window.history.replaceState) { window.history.replaceState(null, '', '#' + pick.id); }
        return true;
    }

    function typing(target) {
        if (!target || target.nodeType !== 1) { return false; }
        if (/^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName)) { return true; }
        return target.getAttribute('contenteditable') === 'true' || target.getAttribute('contenteditable') === '';
    }

    /* ---------------------------------------------------------------- start */

    var started = false, searches = [], spy = null;

    /**
     * The help tree (nav[data-exphelp-nav]) and its filter box (input[data-exphelp-navfilter]): as you type, only the
     * pages whose title (or folder name) has every typed word stay, their folders open; empty, the folders are back as
     * the reader left them. The count goes to [data-exphelp-navfilter-status]; [data-exphelp-navfilter-clear] (shown
     * while there is a filter) and Esc in the box empty it.
     * The reader's state is kept from page to page in localStorage (NAV_KEY): the filter text and every folder the
     * reader opened or closed (a click on its summary, Expand all / Collapse all), keyed by its data-nav-path, so a
     * reordered or grown tree keeps it. The folders on the way to the current page (a[aria-current="page"]) are always
     * open. Without storage (blocked, private mode, full) everything works for the page in view.
     */
    var NAV_KEY = 'exphelp-nav';

    // <details> open or closed through its attribute (the same as .open in a browser)
    function isOpen(d) { return d.hasAttribute('open'); }
    function setOpen(d, open) { if (open) { d.setAttribute('open', ''); } else { d.removeAttribute('open'); } }
    function ownChild(node, tag) { return arr(node.children).filter(function (c) { return c.tagName === tag; })[0] || null; }

    function storage() {
        try { return window.localStorage || null; } catch (e) { return null; }
    }
    function readNav() {
        var raw = null, data = null, s = storage();
        try { raw = s ? s.getItem(NAV_KEY) : null; } catch (e) { raw = null; }
        try { data = raw ? JSON.parse(raw) : null; } catch (e) { data = null; }
        if (!data || typeof data !== 'object') { data = {}; }
        return {
            filter: typeof data.filter === 'string' ? data.filter.slice(0, 200) : '',
            open: data.open && typeof data.open === 'object' && !Array.isArray(data.open) ? data.open : {}
        };
    }
    function writeNav(state) {
        var s = storage();
        try { if (s) { s.setItem(NAV_KEY, JSON.stringify(state)); } } catch (e) { /* blocked or full: this page only */ }
    }

    /*
     * The viewer's tree opens only the way to its page; the other folders carry data-nav-lazy, the address of their
     * list (exphelp/navigation/<folder>/(format)/fragment). Opening one (a click, a stored state, the filter) loads it
     * into the folder's list, which holds the overview link and a link to the folder's own listing until then (and
     * for good when the request fails). The filter needs every page: the first time it is used on a tree with
     * folders not loaded, the whole tree (data-exphelp-nav-tree) is loaded in its place.
     */
    var LAZY = 'data-nav-lazy';
    function getText(url, done) {
        if (typeof fetch !== 'function') { done(null); return; }
        fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.text();
            })
            .then(function (text) { done(text); })
            .catch(function () { done(null); });
    }

    // the first list of an HTML answer of the server, parsed inert (DOMParser runs no script), or null
    function parseList(html) {
        if (typeof window.DOMParser !== 'function') { return null; }
        var doc = new window.DOMParser().parseFromString(html, 'text/html');
        return doc && doc.body ? doc.body.querySelector('ul') : null;
    }

    function setupNavFilter(nav, t) {
        var details = arr(nav.querySelectorAll('details'));
        var state = readNav();
        var onLoad = [];
        function loadFolder(d) {
            var url = d.getAttribute(LAZY);
            if (!url || d.hasAttribute('aria-busy')) { return; }
            d.setAttribute('aria-busy', 'true');
            getText(url, function (html) {
                d.removeAttribute('aria-busy');
                var list = ownChild(d, 'UL');
                if (html === null || !list || !d.hasAttribute(LAZY)) { return; }
                d.removeAttribute(LAZY);
                var fresh = parseList('<ul>' + html + '</ul>');
                if (!fresh) { return; }
                while (list.firstChild) { list.removeChild(list.firstChild); }
                while (fresh.firstChild) { list.appendChild(fresh.firstChild); }
                onLoad.forEach(function (fn) { fn(list); });
            });
        }
        function loadOpen(root) {
            arr(root.querySelectorAll('details[' + LAZY + ']')).forEach(function (d) { if (isOpen(d)) { loadFolder(d); } });
        }
        // a folder opened in any way (toggle does not bubble: listened to while it goes down)
        nav.addEventListener('toggle', function (event) {
            var d = event.target;
            if (d && d.tagName === 'DETAILS' && isOpen(d) && d.hasAttribute(LAZY)) { loadFolder(d); }
        }, true);
        // the folders a loaded list brings: as the reader left them
        onLoad.push(function (list) {
            details = arr(nav.querySelectorAll('details'));
            arr(list.querySelectorAll('details')).forEach(function (d) {
                var p = pathOf(d);
                if (p !== '' && Object.prototype.hasOwnProperty.call(state.open, p)) { setOpen(d, state.open[p] === true); }
            });
            loadOpen(list);
        });
        function pathOf(d) { return d.getAttribute('data-nav-path') || ''; }
        function remember(d, open) {
            var p = pathOf(d);
            if (p === '') { return; }
            state.open[p] = !!open;
        }
        // the folders on the way to the current page: open and shown, whatever was stored or filtered
        var current = nav.querySelector('a[aria-current="page"]');
        function keepCurrent() {
            for (var n = current ? current.parentNode : null; n && n !== nav; n = n.parentNode) {
                if (n.tagName === 'DETAILS') { setOpen(n, true); }
                if (n.tagName === 'LI') { n.hidden = false; }
            }
        }
        details.forEach(function (d) {
            var p = pathOf(d);
            if (p !== '' && Object.prototype.hasOwnProperty.call(state.open, p)) { setOpen(d, state.open[p] === true); }
        });
        keepCurrent();
        loadOpen(nav);
        // the folders as the reader left them before the filter opened its matches; back when the field is emptied
        var saved = null;
        var api = {
            setAll: function (open) {
                details.forEach(function (d) { setOpen(d, open); remember(d, open); });
                if (saved) { saved = details.map(function () { return open; }); }
                keepCurrent();
                writeNav(state);
            }
        };
        nav.expHelpNav = api;
        // a folder opened or closed by the reader (a click, or Enter/Space, on its summary; it toggles after this)
        nav.addEventListener('click', function (event) {
            var summary = event.target && event.target.closest ? event.target.closest('summary') : null;
            var d = summary ? summary.parentNode : null;
            if (!d || d.tagName !== 'DETAILS' || !nav.contains(d)) { return; }
            var open = !isOpen(d);
            remember(d, open);
            if (saved) { saved[details.indexOf(d)] = open; }
            writeNav(state);
        });
        var input = nav.querySelector('[data-exphelp-navfilter]');
        if (!input) { return api; }
        var status = nav.querySelector('[data-exphelp-navfilter-status]');
        var clear = nav.querySelector('[data-exphelp-navfilter-clear]');
        var items = [], texts = [];
        function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
        function folderOf(li) { return ownChild(li, 'DETAILS'); }
        function scan() {
            items = arr(nav.querySelectorAll('li'));
            texts = items.map(function (li) {
                var d = folderOf(li);
                var own = d ? ownChild(d, 'SUMMARY') : ownChild(li, 'A');
                return norm(own ? own.textContent : '');
            });
        }
        scan();
        function parentItem(li) { return li.parentNode && li.parentNode.closest ? li.parentNode.closest('li') : null; }
        var timer = null;
        // the whole tree for the filter, once: in place of the tree that opens only the way to the page
        var treeUrl = nav.getAttribute('data-exphelp-nav-tree') || '', treeState = treeUrl ? 'none' : 'done';
        function loadTree() {
            if (treeState !== 'none' || !nav.querySelector('details[' + LAZY + ']')) { treeState = 'done'; return false; }
            treeState = 'loading';
            nav.setAttribute('aria-busy', 'true');
            getText(treeUrl, function (html) {
                nav.removeAttribute('aria-busy');
                var top = nav.querySelector('ul.a4-help-nav-list.is-top');
                treeState = 'done';
                if (html === null || !top) { return; }
                var here = current ? current.getAttribute('href') : null;
                var tree = parseList(html);
                if (!tree || !tree.classList.contains('is-top')) { return; }
                tree = document.importNode(tree, true);
                top.parentNode.replaceChild(tree, top);
                current = null;
                if (here) {
                    arr(tree.querySelectorAll('a[href]')).some(function (a) {
                        if (a.getAttribute('href') !== here) { return false; }
                        a.setAttribute('aria-current', 'page');
                        current = a;
                        return true;
                    });
                }
                details = arr(nav.querySelectorAll('details'));
                details.forEach(function (d) {
                    var p = pathOf(d);
                    if (p !== '' && Object.prototype.hasOwnProperty.call(state.open, p)) { setOpen(d, state.open[p] === true); }
                });
                saved = null;
                keepCurrent();
                scan();
                apply();
            });
            return true;
        }
        onLoad.push(function () { if (treeState !== 'loading') { scan(); } });
        input.hidden = false;
        function apply() {
            var words = norm(input.value).split(/\s+/).filter(function (w) { return w !== ''; });
            if (clear) { clear.hidden = input.value === ''; }
            if (state.filter !== input.value) { state.filter = input.value; writeNav(state); }
            if (words.length && loadTree()) { if (status) { status.textContent = t.searching; } return; }
            if (!words.length) {
                items.forEach(function (li) { li.hidden = false; });
                if (saved) { details.forEach(function (d, i) { setOpen(d, saved[i]); }); }
                saved = null;
                keepCurrent();
                if (status) { status.textContent = ''; }
                return;
            }
            if (!saved) { saved = details.map(isOpen); }
            var shown = 0;
            // a page matches on its own title plus the names of its folders
            items.forEach(function (li, i) {
                if (folderOf(li)) { return; }
                var hay = texts[i], p = parentItem(li);
                while (p) { hay += ' ' + texts[items.indexOf(p)]; p = parentItem(p); }
                var ok = words.every(function (w) { return hay.indexOf(w) !== -1; });
                li.hidden = !ok;
                if (ok) { shown += 1; }
            });
            // folders: shown and open when a page below them is shown (the deepest first)
            items.slice().reverse().forEach(function (li) {
                var d = folderOf(li);
                if (!d) { return; }
                var any = arr(d.querySelectorAll('li')).some(function (x) { return !x.hidden && !!ownChild(x, 'A'); });
                li.hidden = !any;
                setOpen(d, any);
            });
            keepCurrent();
            if (status) { status.textContent = shown ? t.navCount.replace('%count', shown) : t.navNone; }
        }
        function empty() {
            input.value = '';
            apply();
        }
        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(apply, 80);
        });
        input.addEventListener('keydown', function (event) {
            if ((event.key === 'Escape' || event.key === 'Esc') && input.value !== '') {
                event.preventDefault(); event.stopPropagation(); window.clearTimeout(timer); empty();
            }
        });
        if (clear) {
            clear.addEventListener('click', function (event) {
                event.preventDefault(); window.clearTimeout(timer); empty(); input.focus();
            });
        }
        // the filter of the previous page
        if (state.filter !== '') {
            input.value = state.filter;
            apply();
        } else if (clear) {
            clear.hidden = true;
        }
        return api;
    }


    /**
     * Expand all / Collapse all of the contents page ([data-exphelp-contents-controls], hidden until this file shows
     * it): its buttons [data-exphelp-expand-all] and [data-exphelp-collapse-all] open or close every folder of the
     * tree their aria-controls names, and say so in the tree's [data-exphelp-navfilter-status].
     */
    function setupContentsControls(box, t) {
        arr(box.querySelectorAll('[data-exphelp-expand-all], [data-exphelp-collapse-all]')).forEach(function (button) {
            var nav = document.getElementById(button.getAttribute('aria-controls') || '');
            if (!nav || !nav.expHelpNav) { return; }
            var open = button.hasAttribute('data-exphelp-expand-all');
            button.addEventListener('click', function (event) {
                event.preventDefault();
                nav.expHelpNav.setAll(open);
                var status = nav.querySelector('[data-exphelp-navfilter-status]');
                if (status) { status.textContent = ''; status.textContent = open ? t.allOpen : t.allClosed; }
            });
            box.hidden = false;
        });
    }

    /**
     * The stored navigation state, applied before the first paint, so restoring it moves nothing (layout shift). This
     * file is loaded in the page's head: while the page is still being parsed, a MutationObserver opens each stored
     * folder as the parser inserts it (its callback runs before the browser draws the new nodes). It only opens: a
     * folder the reader closed is closed in the server's tree already, unless it holds the current page, which stays
     * open. A stored filter hides the tree's list (html.exp-help-nav-pending, help.css) until init() has applied it.
     */
    var PENDING = 'exp-help-nav-pending';
    function openStored(node, open) {
        var list = node.matches && node.matches('details[data-nav-path]') ? [node] : [];
        if (node.querySelectorAll) { list = list.concat(arr(node.querySelectorAll('details[data-nav-path]'))); }
        list.forEach(function (d) {
            if (open[d.getAttribute('data-nav-path')] === true && !d.hasAttribute('open')) { d.setAttribute('open', ''); }
        });
    }
    function earlyRestore() {
        if (document.readyState !== 'loading') { return null; }
        var st = readNav(), root = document.documentElement;
        var opens = Object.keys(st.open).some(function (k) { return st.open[k] === true; });
        if (st.filter !== '' && root && root.classList) { root.classList.add(PENDING); }
        if (!opens || typeof window.MutationObserver !== 'function') { return null; }
        var observer = new window.MutationObserver(function (records) {
            records.forEach(function (r) { arr(r.addedNodes).forEach(function (n) { if (n.nodeType === 1) { openStored(n, st.open); } }); });
        });
        try { observer.observe(root, { childList: true, subtree: true }); } catch (e) { return null; }
        return observer;
    }
    var earlyObserver = null;
    function endEarly() {
        if (earlyObserver) { earlyObserver.disconnect(); earlyObserver = null; }
        if (document.documentElement && document.documentElement.classList) { document.documentElement.classList.remove(PENDING); }
    }

    function init() {
        if (started || !document.querySelector('[data-exphelp]')) { endEarly(); return; }
        started = true;
        arr(document.querySelectorAll('form[data-exphelp-search]')).forEach(function (form) {
            var s = new Search(form);
            if (s.box) { searches.push(s); }
        });
        try {
            arr(document.querySelectorAll("nav[data-exphelp-nav]")).forEach(function (nav) { setupNavFilter(nav, strings(closestRoot(nav))); });
        } finally {
            // the tree is complete and the stored filter applied: show it, stop watching the parser
            endEarly();
        }
        var controls = arr(document.querySelectorAll('[data-exphelp-contents-controls]'));
        controls.forEach(function (box) { setupContentsControls(box, strings(closestRoot(box))); });
        // the contents page: an #anchor of a folder opens it (and the folders around it)
        if (controls.length) { revealHash(); }
        var content = contentOf(document);
        if (content) {
            var t = strings(closestRoot(content));
            setupCopy(content, t);
            setupCollapse(content, t);
            setupRecords(content, t);
            revealHash();
            var toc = document.querySelector('[data-exphelp-toc]');
            if (toc) {
                spy = new Spy(content, toc);
                spy.update();
                window.addEventListener('scroll', function () { spy.schedule(); }, { passive: true });
                window.addEventListener('resize', function () { spy.schedule(); }, { passive: true });
            }
        }
        window.addEventListener('hashchange', revealHash);
        // find in page or a link opened a folded section by itself: its button follows
        document.addEventListener('beforematch', function (event) {
            var section = event.target;
            if (!section || !section.classList || !section.classList.contains('a4-help-section') || !section.id) { return; }
            var b = document.querySelector('[aria-controls="' + section.id + '"][data-exphelp-collapse]');
            if (b) { toggle(b, true); }
            if (spy) { spy.schedule(); }
        }, true);
        // "Print this page": shown only where it can work (it stays hidden without JavaScript)
        if (typeof window.print === 'function') {
            arr(document.querySelectorAll('[data-exphelp-print]')).forEach(function (b) { b.hidden = false; });
        }

        document.addEventListener('click', function (event) {
            var target = event.target && event.target.closest ? event.target : null;
            if (!target) { return; }
            var b = target.closest('[data-exphelp-copy]');
            if (b) { event.preventDefault(); copy(b); return; }
            b = target.closest('[data-exphelp-print]');
            if (b) { event.preventDefault(); window.print(); return; }
            b = target.closest('[data-exphelp-collapse]');
            if (b) { event.preventDefault(); toggle(b); return; }
            // a click outside a search closes its live results
            searches.forEach(function (s) {
                if (!s.form.contains(target) && !s.box.contains(target) && s.box.querySelectorAll('[data-exphelp-generated]').length) { s.close(false); }
            });
        });

        // / goes to the help search, not to the admin header's: this listener runs in the capture phase, before the
        // design's own / shortcut (admin4.js), which leaves an event alone once its default is prevented
        document.addEventListener('keydown', function (event) {
            if (event.key !== '/' || event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey || event.isComposing) { return; }
            var t = event.target;
            if (typing(t) || (t && t.closest && t.closest('[role="textbox"], [role="combobox"], [role="dialog"], [aria-modal="true"], dialog'))) { return; }
            var visible = searches.filter(function (s) { return !s.input.disabled && s.input.offsetParent !== null; });
            if (!visible.length) { return; }
            event.preventDefault();
            visible[0].input.focus();
            if (visible[0].input.select) { visible[0].input.select(); }
        }, true);

        document.addEventListener('keydown', function (event) {
            if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey || typing(event.target)) { return; }
            var key = event.key;
            var c = contentOf(document);
            if ((key === 'j' || key === 'k') && c) {
                if (jump(c, key === 'j' ? 1 : -1)) { event.preventDefault(); if (spy) { spy.schedule(); } }
                return;
            }
            if (key === '[' || key === ']') {
                var link = document.querySelector(key === '[' ? 'a[data-exphelp-prev]' : 'a[data-exphelp-next]');
                if (link && safeUrl(link.getAttribute('href'))) { event.preventDefault(); window.location.assign(link.getAttribute('href')); }
            }
        });
    }

    window.expHelp = { init: init, snippetParts: snippetParts, safeUrl: safeUrl, openStored: openStored };

    earlyObserver = earlyRestore();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
