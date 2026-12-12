// Runs design/standard/javascript/exphelp.js (the help pages) against mini_dom.js: the instant search (request, stale
// answers, filters, results built as text, unsafe links dropped, errors), its keys (/, arrows, Enter, Esc), copy buttons
// on code, collapsible sections, the table of contents following the reading position, j/k and [ ]. Each case gets a
// fresh document and script. Prints one JSON line per case.
// Usage: node exphelp.js <path to exphelp.js>
'use strict';
const fs = require('fs');
const vm = require('vm');
const { createDocument } = require('./mini_dom.js');

const source = fs.readFileSync(process.argv[2], 'utf8');
const attr = (value) => JSON.stringify(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');

const SEARCH = '<div class="a4-help-frame" data-exphelp data-exphelp-i18n="' + attr({ resultsCount: '%count Treffer', copy: 'Kopieren', copied: 'Kopiert' }) + '">'
    + '<form data-exphelp-search action="/admin/exphelp/search" method="post" data-exphelp-endpoint="/admin/exphelp/search">'
    + '<input type="search" name="q" id="q" data-exphelp-search-input aria-controls="res" />'
    + '<label data-exphelp-facet="audience:editor"><input type="radio" name="audience" value="" data-exphelp-filter checked="checked" />All</label>'
    + '<label data-exphelp-facet="audience:editor"><input type="radio" name="audience" value="editor" id="aud-editor" data-exphelp-filter />Editors <span data-exphelp-count>?</span></label>'
    + '<select name="category" data-exphelp-filter><option>x</option></select>'
    + '<button type="submit">Search</button></form>'
    + '<div id="res" data-exphelp-results hidden></div></div>';

const VIEWER = '<div class="a4-help-frame" data-exphelp><form data-exphelp-search data-exphelp-endpoint="/admin/exphelp/search?x=1">'
    + '<input type="search" name="q" id="q" data-exphelp-search-input /></form>'
    + '<nav data-exphelp-toc><a href="#one" id="t1">One</a><a href="#two" id="t2">Two</a><a href="#deep" id="t3">Deep</a></nav>'
    + '<article class="a4-help-body a4-help-prose" data-exphelp-content data-exphelp-collapsible="h2"><div class="a4-help-body">'
    + '<h1 id="top">Title</h1><p>intro</p>'
    + '<h2 id="one" class="a4-help-h">One <a class="a4-help-anchor" href="#one" aria-hidden="true" tabindex="-1">#</a></h2><p>a</p><pre><code>echo 1;</code></pre>'
    + '<h2 id="two" class="a4-help-h">Two <a class="a4-help-anchor" href="#two" aria-hidden="true" tabindex="-1">#</a></h2><h3 id="deep">Deep</h3><div class="a4-help-code" data-lang="php" data-label="PHP"><pre class="a4-help-pre" tabindex="0"><code class="language-php">$a = 1 &lt; 2;</code></pre></div>'
    + '<details class="a4-help-details" id="det"><summary>More</summary><p id="inner">hidden</p></details>'
    + '</div></article>'
    + '<a href="/admin/exphelp/viewer/(path)/doc/a.md" data-exphelp-prev rel="prev">Prev</a>'
    + '<a href="javascript:alert(1)" data-exphelp-next rel="next">Next</a></div>';

function setup(html, opts) {
    opts = opts || {};
    const document = createDocument(html);
    // the capture phase, which mini_dom leaves out: the document's capture listeners run before every other one
    const capture = [];
    const add = document.addEventListener;
    document.addEventListener = function (type, fn, useCapture) {
        if (useCapture === true || (useCapture && useCapture.capture)) { capture.push({ type, fn }); return; }
        add.call(document, type, fn);
    };
    const dispatch = document.dispatch;
    document.dispatch = function (type, target, props) {
        const pre = Object.assign({ type, target, defaultPrevented: false, ctrlKey: false, metaKey: false, altKey: false }, props || {});
        pre.preventDefault = () => { pre.defaultPrevented = true; };
        pre.stopPropagation = () => {};
        capture.filter((c) => c.type === type).forEach((c) => c.fn.call(document, pre));
        return dispatch.call(document, type, target, Object.assign({}, props || {}, { defaultPrevented: pre.defaultPrevented }));
    };
    // admin4.js: its own / shortcut to the header search, registered before exphelp.js, skips a prevented event
    if (opts.admin4) {
        add.call(document, 'keydown', (e) => {
            if (e.key !== '/' || e.defaultPrevented) return;
            e.preventDefault();
            document.getElementById('searchtext').focus();
        });
    }
    // what mini_dom leaves out and the script uses
    const proto = Object.getPrototypeOf(Object.getPrototypeOf(document.body));
    proto.insertBefore = function (child, ref) {
        if (!ref) return this.appendChild(child);
        if (child.parentNode) child.parentNode.removeChild(child);
        child.parentNode = this; this.childNodes.splice(this.childNodes.indexOf(ref), 0, child); return child;
    };
    const Element = Object.getPrototypeOf(document.body);
    Element.blur = function () { if (document.activeElement === this) document.activeElement = null; };
    Element.select = function () { this.selected = true; };
    const scrolled = [];
    Element.scrollIntoView = function () { scrolled.push(this.id); };
    const tops = opts.tops || {};
    Element.getBoundingClientRect = function () {
        const top = tops[this.id] === undefined ? 1000 : tops[this.id];
        return { top, bottom: top + 20, left: 0, right: 100, width: 100, height: 20 };
    };

    const timers = [];
    const requests = [];
    const copied = [];
    const assigned = [];
    const replaced = [];
    const winListeners = {};
    const sandbox = {
        document, console, JSON, Array, Object, String, Math, Error, Promise, encodeURIComponent, decodeURIComponent,
        setTimeout: (fn, ms) => { timers.push({ fn, ms }); return timers.length; },
        clearTimeout: (id) => { if (timers[id - 1]) timers[id - 1].fn = null; },
        requestAnimationFrame: (fn) => fn(),
        fetch: (url, init) => new Promise((resolve, reject) => { requests.push({ url, init, resolve, reject }); }),
        navigator: { clipboard: opts.noClipboard ? undefined : { writeText: (t) => { copied.push(t); return Promise.resolve(); } } },
        location: { hash: opts.hash || '', pathname: opts.pathname || '/admin/exphelp/dashboard', assign: (u) => assigned.push(u) },
        history: { replaceState: (a, b, h) => { replaced.push(h); if (String(h).charAt(0) === '#') sandbox.location.hash = h; } },
        addEventListener: (type, fn) => { (winListeners[type] = winListeners[type] || []).push(fn); },
    };
    if (opts.noFetch) delete sandbox.fetch;
    // localStorage: a given stand-in, or one whose every access throws (blocked storage)
    if (opts.storage) sandbox.localStorage = opts.storage;
    if (opts.storageThrows) Object.defineProperty(sandbox, 'localStorage', { get() { throw new Error('SecurityError'); } });
    // a page still being parsed: readyState "loading" and a MutationObserver stand-in the case drives by hand
    const observers = [];
    if (opts.loading) {
        document.readyState = 'loading';
        sandbox.MutationObserver = class {
            constructor(fn) { this.fn = fn; this.on = false; observers.push(this); }
            observe() { this.on = true; }
            disconnect() { this.on = false; }
        };
    }
    sandbox.__observers = observers;
    sandbox.window = sandbox;
    vm.createContext(sandbox);
    vm.runInContext(source, sandbox);
    const runTimers = (maxMs) => {
        let ran = 0;
        for (const t of timers.splice(0)) {
            if (!t.fn) continue;
            if (maxMs !== undefined && t.ms > maxMs) { timers.push(t); continue; }
            t.fn(); ran++;
        }
        return ran;
    };
    const flush = () => new Promise((r) => setImmediate(r));
    const type = async (value) => {
        const input = document.getElementById('q');
        input.value = value;
        document.dispatch('input', input, { bubbles: true });
        runTimers(500);
        await flush();
    };
    const key = (target, k) => document.dispatch('keydown', target, { key: k });
    const answer = async (i, data, ok) => {
        requests[i].resolve({ ok: ok !== false, status: ok === false ? 500 : 200, json: () => Promise.resolve(data) });
        await flush(); await flush(); await flush();
    };
    return { document, sandbox, requests, copied, assigned, replaced, scrolled, timers, runTimers, flush, type, key, answer, winListeners };
}

const RESULTS = {
    query: 'cache', terms: ['cache'], total: 3, relaxed: false,
    results: [
        { path: 'doc/a.md', url: '/admin/exphelp/viewer/(path)/doc/a.md#clear', title: 'Clearing <b>caches</b>', section: 'Clear', anchor: 'clear',
          snippet_parts: [['Run the ', false], ['cache', true], [' <img src=x onerror=alert(1)> tool', false]], audience: ['admin'], category: 'operations' },
        { path: 'doc/b.md', url: 'javascript:alert(1)', title: 'Evil' },
        { path: 'doc/c.md', url: '/admin/exphelp/viewer/(path)/doc/c.md', title: 'Fallback', snippet: 'a &lt;b&gt; <mark>cache</mark> &amp; more', audience: 'editor' },
    ],
    facets: { audience: { editor: 7, admin: 2 } },
};

const cases = [];
const out = (name, data) => cases.push(Object.assign({ name }, data));

(async () => {
    {
        const h = setup(SEARCH);
        const box = h.document.getElementById('res');
        h.document.getElementById('aud-editor').checked = true;
        await h.type('  cache ');
        const req = h.requests[0];
        await h.answer(0, RESULTS);
        const links = box.querySelectorAll('a');
        out('search', {
            requests: h.requests.length, url: req.url, accept: req.init.headers.Accept, hidden: box.hidden,
            links: links.map((a) => a.getAttribute('href')), titles: box.querySelectorAll('.a4-help-result__title').map((n) => n.textContent),
            marks: box.querySelectorAll('mark').map((n) => n.textContent), imgs: box.querySelectorAll('img').length,
            snippet: box.querySelectorAll('.a4-help-result__snippet').map((n) => n.textContent),
            tags: box.querySelectorAll('.a4-tag').map((n) => n.textContent),
            status: box.querySelector('[data-exphelp-status]').textContent,
            count: h.document.querySelector('[data-exphelp-count]').textContent,
            expanded: h.document.getElementById('q').getAttribute('aria-expanded'),
        });
    }
    {
        const h = setup(SEARCH);
        await h.type('cac');
        await h.type('cache');
        await h.answer(1, { total: 1, results: [{ url: '/new', title: 'New' }] });
        await h.answer(0, { total: 1, results: [{ url: '/old', title: 'Old' }] });
        const box = h.document.getElementById('res');
        out('stale answer ignored', { requests: h.requests.length, links: box.querySelectorAll('a').map((a) => a.getAttribute('href')), status: box.querySelector('[data-exphelp-status]').textContent });
    }
    {
        const h = setup(SEARCH);
        h.document.getElementById('q').value = 'x';
        await h.type('cache');
        await h.answer(0, RESULTS);
        h.key(h.document.body, '/');
        const focusInput = h.document.activeElement && h.document.activeElement.id;
        const input = h.document.getElementById('q');
        h.key(input, 'ArrowDown');
        const first = h.document.activeElement.getAttribute('href');
        h.key(h.document.activeElement, 'ArrowDown');
        const second = h.document.activeElement.getAttribute('href');
        h.key(h.document.activeElement, 'ArrowDown');
        const stays = h.document.activeElement.getAttribute('href');
        h.key(h.document.activeElement, 'ArrowUp');
        h.key(h.document.activeElement, 'ArrowUp');
        const back = h.document.activeElement.id;
        const enter = h.key(input, 'Enter');
        const esc1 = h.key(input, 'Escape');
        const box = h.document.getElementById('res');
        const afterEsc = { hidden: box.hidden, links: box.querySelectorAll('a').length, value: input.value };
        h.key(input, 'Escape');
        const value2 = input.value;
        out('keys', { focusInput, first, second, stays, back, assigned: h.assigned, enterPrevented: enter.defaultPrevented,
            escPrevented: esc1.defaultPrevented, afterEsc, value2,
            slashInInput: h.key(input, '/').defaultPrevented });
    }
    {
        const h = setup(SEARCH);
        await h.type('cache');
        // Enter before the answer: the form goes to the search page
        const early = h.key(h.document.getElementById('q'), 'Enter').defaultPrevented;
        await h.answer(0, {}, false);
        const box = h.document.getElementById('res');
        out('error', { early, hidden: box.hidden, status: box.querySelector('[data-exphelp-status]').textContent, links: box.querySelectorAll('a').length });
    }
    {
        const h = setup(SEARCH);
        await h.type('   ');
        out('empty query', { requests: h.requests.length, hidden: h.document.getElementById('res').hidden });
    }
    {
        const h = setup(SEARCH, { noFetch: true });
        await h.type('cache');
        out('no fetch', { status: h.document.querySelector('[data-exphelp-status]').textContent });
    }
    {
        const h = setup(SEARCH);
        await h.type('cache');
        h.document.querySelector('select').value = 'x';
        h.document.dispatch('change', h.document.querySelector('select'), {});
        await h.flush();
        out('filter change', { requests: h.requests.length, url: h.requests[1] && h.requests[1].url });
    }
    {
        const h = setup(VIEWER, { tops: { top: -400, one: -200, two: 50, deep: 300 } });
        const d = h.document;
        const article = d.querySelector('[data-exphelp-content]');
        const wraps = article.querySelectorAll('.a4-help-code');
        const buttons = article.querySelectorAll('[data-exphelp-copy]');
        d.dispatch('click', buttons[1], {});
        await h.flush();
        const label = buttons[1].textContent;
        h.runTimers();
        out('copy', { wraps: wraps.length, buttons: buttons.length, types: buttons.map((b) => b.getAttribute('type')),
            perWrap: wraps.map((w) => w.querySelectorAll('[data-exphelp-copy]').length),
            copied: h.copied, label, after: buttons[1].textContent, announced: d.querySelector('[data-exphelp-announce]').textContent });
    }
    {
        const h = setup(VIEWER, { noClipboard: true });
        const b = h.document.querySelector('[data-exphelp-copy]');
        h.document.dispatch('click', b, {});
        out('copy without clipboard', { label: b.textContent });
    }
    {
        const h = setup(VIEWER, { tops: { top: -400, one: -200, two: 50, deep: 300 } });
        const d = h.document;
        const toggles = d.querySelectorAll('[data-exphelp-collapse]');
        const sections = d.querySelectorAll('.a4-help-section');
        const before = toggles.map((b) => b.getAttribute('aria-expanded'));
        const sectionOneText = sections[0].textContent;
        d.dispatch('click', toggles[1], {});
        const closed = { expanded: toggles[1].getAttribute('aria-expanded'), hidden: sections[1].hidden, label: toggles[1].getAttribute('aria-label') };
        h.sandbox.location.hash = '#deep';
        (h.winListeners.hashchange || []).forEach((fn) => fn());
        h.sandbox.location.hash = '#inner';
        (h.winListeners.hashchange || []).forEach((fn) => fn());
        out('collapse', { toggles: toggles.length, before, sectionOneText, closed,
            reopened: { expanded: toggles[1].getAttribute('aria-expanded'), hidden: sections[1].hidden },
            detailsOpen: d.getElementById('det').hasAttribute('open'),
            controls: toggles.map((b) => b.getAttribute('aria-controls')) });
    }
    {
        // a long page folded by the server (Viewer::folded()): section two arrives in div.a4-help-section hidden="until-found"
        const folded = VIEWER.replace('<h3 id="deep">', '<div class="a4-help-section" id="two-section" hidden="until-found"><h3 id="deep">')
            .replace('</details>', '</details></div>');
        const h = setup(folded, { tops: { one: -200, two: 50, deep: 300 } });
        const d = h.document;
        const toggles = d.querySelectorAll('[data-exphelp-collapse]');
        const sections = d.querySelectorAll('.a4-help-section');
        const before = toggles.map((b) => b.getAttribute('aria-expanded'));
        const label = toggles[1].getAttribute('aria-label');
        const nested = d.querySelectorAll('.a4-help-section .a4-help-section').length;
        const foldedHasDeep = !!d.getElementById('two-section').querySelector('#deep');
        h.sandbox.location.hash = '#deep';
        (h.winListeners.hashchange || []).forEach((fn) => fn());
        const opened = { expanded: toggles[1].getAttribute('aria-expanded'), hidden: sections[1].hidden };
        d.dispatch('click', toggles[1], {});
        const closedAgain = { expanded: toggles[1].getAttribute('aria-expanded'), hidden: sections[1].hidden };
        sections[1].hidden = false;   // what the browser does on a find-in-page match before beforematch
        d.dispatch('beforematch', sections[1], {});
        out('collapse folded', { toggles: toggles.length, sections: sections.length, before, label, nested, foldedHasDeep, opened, closedAgain,
            afterMatch: toggles[1].getAttribute('aria-expanded'), controls: toggles[1].getAttribute('aria-controls') });
    }
    {
        const h = setup(VIEWER, { tops: { one: -200, two: 50, deep: 300 } });
        const d = h.document;
        const current = () => d.querySelectorAll('[data-exphelp-toc] a').filter((a) => a.getAttribute('aria-current') === 'location').map((a) => a.id);
        const first = current();
        const tops = { one: -500, two: -300, deep: 40 };
        Object.getPrototypeOf(d.body).getBoundingClientRect = function () { const t = tops[this.id] === undefined ? 1000 : tops[this.id]; return { top: t, bottom: t + 20 }; };
        (h.winListeners.scroll || []).forEach((fn) => fn());
        const second = current();
        out('scrollspy', { first, second, cls: d.getElementById('t3').classList.contains('is-current'), old: d.getElementById('t1').classList.contains('is-current') });
    }
    {
        const h = setup(VIEWER, { tops: { one: 40, two: 300, deep: 600 } });
        const d = h.document;
        h.key(d.body, 'j');
        h.key(d.body, 'k');
        const typingJ = h.key(d.getElementById('q'), 'j').defaultPrevented;
        const prev = h.key(d.body, '[').defaultPrevented;
        const next = h.key(d.body, ']').defaultPrevented;
        const ctrl = d.dispatch('keydown', d.body, { key: '/', ctrlKey: true }).defaultPrevented;
        out('page keys', { scrolled: h.scrolled, hash: h.sandbox.location.hash, typingJ, prev, next, assigned: h.assigned, ctrl });
    }
    {
        // a record page (expHelpRecordRenderer): a filter field over every row, sort buttons in the headers
        const table = (rows) => '<div class="a4-help-table-wrap"><table class="a4-table a4-help-records-table" data-exphelp-sortable><thead><tr>'
            + '<th scope="col">Version</th><th scope="col">Date</th><th scope="col" data-sort="none">Notes</th></tr></thead><tbody>'
            + rows.map((r) => '<tr id="' + r[0] + '"><th scope="row" data-sort-value="' + r[1] + '">' + r[0] + '</th><td data-sort-value="' + r[2] + '">' + r[2] + '</td><td>' + r[3] + '</td></tr>').join('')
            + '</tbody></table></div>';
        const page = '<div class="a4-help-frame" data-exphelp data-exphelp-i18n="' + attr({ recordsCount: '%count von %total' }) + '">'
            + '<article data-exphelp-content><div class="a4-help-body a4-help-records" data-exphelp-records><h1 id="top">Release history</h1>'
            + '<p class="a4-help-records-stats">3 releases</p>'
            + '<h2 id="s3">Series 3.x</h2>' + table([['3.0-1', '000003.000000-000001', '2003-03-24', 'first'], ['3.10-1', '000003.000010-000001', '2008-01-01', '']])
            + '<h2 id="s4">Series 4.x</h2>' + table([['4.0.0', '000004.000000.000000', '2007-11-19', 'beta <b>x</b>']])
            + '</div></article></div>';
        const h = setup(page);
        const d = h.document;
        const input = d.querySelector('[data-exphelp-records-filter]');
        const tools = d.querySelector('.a4-help-records-tools');
        const afterStats = tools && tools.parentNode.children.indexOf(tools) === tools.parentNode.children.indexOf(d.querySelector('.a4-help-records-stats')) + 1;
        const visible = () => d.querySelectorAll('tbody tr').filter((r) => !r.hidden).map((r) => r.id);
        input.value = '4.0';
        d.dispatch('input', input, { bubbles: true });
        h.runTimers(500);
        const filtered = visible();
        const wraps = d.querySelectorAll('.a4-help-table-wrap').map((w) => w.hidden);
        const status = d.querySelector('.a4-help-records-count').textContent;
        input.value = '';
        d.dispatch('input', input, { bubbles: true });
        h.runTimers(500);
        const cleared = visible();
        const buttons = d.querySelectorAll('.a4-help-sort');
        const labels = buttons.map((b) => b.getAttribute('aria-label'));
        d.dispatch('click', buttons[0], {});
        const asc = d.querySelectorAll('tbody tr').map((r) => r.id).slice(0, 2);
        const sortAsc = buttons[0].parentNode.getAttribute('aria-sort');
        d.dispatch('click', buttons[0], {});
        const desc = d.querySelectorAll('tbody tr').map((r) => r.id).slice(0, 2);
        const sortDesc = buttons[0].parentNode.getAttribute('aria-sort');
        out('records', { afterStats, filtered, wraps, status, cleared, buttons: buttons.length, labels, asc, sortAsc, desc, sortDesc,
            type: input.getAttribute('type'), label: tools.querySelector('label').textContent });
    }
    {
        // the canonical address: the form sent with JavaScript, the search page kept in step, browse results
        const CANON = SEARCH.replace('data-exphelp-endpoint="/admin/exphelp/search"',
            'data-exphelp-endpoint="/admin/exphelp/search" data-exphelp-canonical-base="/admin/exphelp/search/"');
        const h = setup(CANON);
        const d = h.document;
        d.getElementById('q').value = ' a/b (c)  d+e ';
        d.getElementById('aud-editor').checked = true;
        d.querySelector('select').value = 'guides';
        const submit = d.dispatch('submit', d.querySelector('form'), {});
        const plain = setup(SEARCH);
        const plainSubmit = plain.document.dispatch('submit', plain.document.querySelector('form'), {});
        const empty = setup(CANON);
        empty.document.dispatch('submit', empty.document.querySelector('form'), {});

        // the dashboard: no address change; an empty field with a filter browses
        const dash = setup(CANON);
        dash.document.getElementById('aud-editor').checked = true;
        dash.document.dispatch('change', dash.document.getElementById('aud-editor'), {});
        await dash.flush();
        await dash.answer(0, { mode: 'browse', total: 2, results: [{ url: '/x', href: '/admin/exphelp/viewer/x.md', title: 'X', snippet_parts: [['Summary', false]] }],
            canonical_href: '/admin/exphelp/search/(audience)/editor' });
        const dashBox = dash.document.getElementById('res');

        // the search page itself: the address follows the search
        const page = setup(CANON, { pathname: '/admin/exphelp/search/(q)/old' });
        await page.type('cache');
        await page.answer(0, { total: 1, results: [{ href: '/y', title: 'Y' }], canonical_href: '/admin/exphelp/search/(q)/cache' });
        await page.type('cach');
        await page.answer(1, { total: 1, results: [{ href: '/y', title: 'Y' }], canonical_href: 'javascript:alert(1)' });
        await page.type('');
        out('canonical address', {
            submitPrevented: submit.defaultPrevented, assigned: h.assigned, plainPrevented: plainSubmit.defaultPrevented, emptyAssigned: empty.assigned,
            browseUrl: dash.requests[0] && dash.requests[0].url, browseLinks: dashBox.querySelectorAll('a').map((a) => a.getAttribute('href')),
            browseStatus: dashBox.querySelector('[data-exphelp-status]').textContent, dashReplaced: dash.replaced,
            pageReplaced: page.replaced,
        });
    }
    {
        // the admin header's search and its / shortcut (admin4.js) on the same page
        const page = '<form id="header"><input type="text" id="searchtext" name="SearchText" /></form>' + SEARCH;
        const h = setup(page, { admin4: true });
        const slash = h.key(h.document.body, '/');
        const help = h.document.activeElement && h.document.activeElement.id;
        const hidden = setup(page.replace('data-exphelp-search-input', 'data-exphelp-search-input disabled'), { admin4: true });
        hidden.key(hidden.document.body, '/');
        const dialog = setup('<div role="dialog"><button id="d">x</button></div>' + page, { admin4: true });
        dialog.key(dialog.document.getElementById('d'), '/');
        out('slash beats the header search', { prevented: slash.defaultPrevented, focused: help,
            disabledGoesToHeader: hidden.document.activeElement && hidden.document.activeElement.id,
            fromDialog: dialog.document.activeElement && dialog.document.activeElement.id });
    }
    {
        // the contents page: folders closed, Expand all / Collapse all, the filter opens its matches and puts back the
        // folders as they were, an #anchor opens its folder
        const CONTENTS = '<div class="a4-help-frame" data-exphelp data-exphelp-i18n="' + attr({ allOpen: 'Alle offen.', allClosed: 'Alle zu.' }) + '">'
            + '<nav id="tree" data-exphelp-nav><input type="search" id="f" data-exphelp-navfilter hidden /><p data-exphelp-navfilter-status></p>'
            + '<ul><li><details id="exphelp-folder-a" data-nav-path="a"><summary>Alpha</summary><ul>'
            + '<li><a href="/x/a1">Install</a></li>'
            + '<li><details id="exphelp-folder-a-b" data-nav-path="a/b"><summary>Beta</summary><ul><li><a href="/x/b1">Cache</a></li></ul></details></li>'
            + '</ul></details></li>'
            + '<li><details id="exphelp-folder-c" data-nav-path="c"><summary>Gamma</summary><ul><li><a href="/x/c1">Upgrade</a></li></ul></details></li></ul></nav>'
            + '<div id="ctl" data-exphelp-contents-controls hidden><button type="button" id="ex" aria-controls="tree" data-exphelp-expand-all>Expand all</button>'
            + '<button type="button" id="co" aria-controls="tree" data-exphelp-collapse-all>Collapse all</button></div></div>';
        const h = setup(CONTENTS);
        const d = h.document;
        const opens = () => d.querySelectorAll('details').map((x) => x.hasAttribute('open'));
        const status = () => d.querySelector('[data-exphelp-navfilter-status]').textContent;
        const filter = (value) => { const f = d.getElementById('f'); f.value = value; d.dispatch('input', f, {}); h.runTimers(500); };
        const res = { shown: !d.getElementById('ctl').hidden, filterShown: !d.getElementById('f').hidden, start: opens() };
        d.dispatch('click', d.getElementById('ex'), {});
        res.expanded = opens(); res.expandedStatus = status();
        d.dispatch('click', d.getElementById('co'), {});
        res.collapsed = opens(); res.collapsedStatus = status();
        filter('cache');
        res.filtered = opens();
        res.filteredHidden = d.querySelectorAll('li').map((li) => li.hidden);
        h.key(d.getElementById('f'), 'Escape');
        res.cleared = opens();
        d.dispatch('click', d.getElementById('ex'), {});
        filter('upgrade');
        res.filteredFromOpen = opens();
        filter('');
        res.backOpen = opens();
        const deep = setup(CONTENTS, { hash: '#exphelp-folder-a-b' });
        res.hash = deep.document.querySelectorAll('details').map((x) => x.hasAttribute('open'));
        const nojs = setup(CONTENTS.replace(' data-exphelp-contents-controls', ''));
        res.otherBoxHidden = nojs.document.getElementById('ctl').hidden;
        out('contents controls', res);
    }
    {
        // the navigation's state from page to page: filter text and folders by data-nav-path in localStorage, the
        // current page's folder always open, a clear button and Esc, storage blocked or broken
        const NAV = '<div class="a4-help-frame" data-exphelp><nav id="tree" data-exphelp-nav>'
            + '<input type="search" id="f" data-exphelp-navfilter hidden />'
            + '<button type="button" id="clr" aria-controls="f" data-exphelp-navfilter-clear hidden>Clear filter</button>'
            + '<p data-exphelp-navfilter-status></p><ul>'
            + '<li><details data-nav-path="a"><summary id="sa">Alpha</summary><ul><li><a href="/x/a1">Install</a></li></ul></details></li>'
            + '<li><details data-nav-path="b"><summary id="sb">Beta</summary><ul><li><a href="/x/b1" aria-current="page">Cache</a></li></ul></details></li>'
            + '<li><details data-nav-path="c" open><summary id="sc">Gamma</summary><ul><li><a href="/x/c1">Upgrade</a></li></ul></details></li>'
            + '</ul></nav>'
            + '<div data-exphelp-contents-controls hidden><button type="button" id="ex" aria-controls="tree" data-exphelp-expand-all>E</button>'
            + '<button type="button" id="co" aria-controls="tree" data-exphelp-collapse-all>C</button></div></div>';
        const memory = (init) => {
            const m = Object.assign({}, init || {});
            return { m, getItem: (k) => (Object.prototype.hasOwnProperty.call(m, k) ? m[k] : null), setItem: (k, v) => { m[k] = String(v); } };
        };
        const stored = (s) => JSON.parse(s.m['exphelp-nav'] || 'null');
        const opens = (d) => d.querySelectorAll('details').map((x) => x.hasAttribute('open'));
        const shown = (d) => d.querySelectorAll('li').map((li) => !li.hidden);
        const res = {};

        // a first page: nothing stored
        const s = memory();
        let h = setup(NAV, { storage: s });
        let d = h.document;
        res.firstOpens = opens(d);
        res.firstClearHidden = d.getElementById('clr').hidden;
        d.dispatch('click', d.getElementById('sa'), {});   // the reader opens Alpha (the browser toggles it after the click)
        d.getElementById('sa').parentNode.setAttribute('open', '');
        d.dispatch('click', d.getElementById('sc'), {});   // and closes Gamma
        d.getElementById('sc').parentNode.removeAttribute('open');
        res.afterClicks = stored(s);
        const f = d.getElementById('f');
        f.value = 'upgrade'; d.dispatch('input', f, {}); h.runTimers(500);
        res.typed = { filter: stored(s).filter, clearShown: !d.getElementById('clr').hidden, opens: opens(d), shown: shown(d) };

        // the next page: the same filter, and Alpha open, Gamma closed underneath it
        h = setup(NAV, { storage: s });
        d = h.document;
        res.next = { value: d.getElementById('f').value, clearShown: !d.getElementById('clr').hidden, opens: opens(d), shown: shown(d) };
        d.dispatch('click', d.getElementById('clr'), {});
        res.cleared = { value: d.getElementById('f').value, filter: stored(s).filter, clearHidden: d.getElementById('clr').hidden,
            opens: opens(d), focused: d.activeElement && d.activeElement.id };
        // Esc in the box clears it too
        const f2 = d.getElementById('f');
        f2.value = 'install'; d.dispatch('input', f2, {}); h.runTimers(500);
        const esc = h.key(f2, 'Escape');
        res.esc = { value: f2.value, filter: stored(s).filter, prevented: esc.defaultPrevented };
        // Expand all / Collapse all are kept too
        d.dispatch('click', d.getElementById('co'), {});
        res.collapseAll = { stored: stored(s).open, opens: opens(d) };
        h = setup(NAV, { storage: s });
        res.afterCollapseAll = opens(h.document);

        // storage blocked: the page works for itself
        h = setup(NAV, { storageThrows: true });
        d = h.document;
        const f3 = d.getElementById('f');
        f3.value = 'upgrade'; d.dispatch('input', f3, {}); h.runTimers(500);
        d.dispatch('click', d.getElementById('sa'), {});
        res.blocked = { opens: opens(d), shown: shown(d), clearShown: !d.getElementById('clr').hidden };
        // a broken or foreign value is ignored; a failing setItem too
        h = setup(NAV, { storage: { getItem: () => '{"filter": 5, "open": [1]', setItem: () => { throw new Error('QuotaExceeded'); } } });
        d = h.document;
        d.dispatch('click', d.getElementById('sa'), {});
        res.broken = { opens: opens(d), value: d.getElementById('f').value };
        out('nav state', res);
    }
    {
        // the stored state before the first paint: while the page is parsed, the stored folders open as the parser
        // inserts them (only opens), a stored filter hides the tree until init() applies it; then the watch stops
        const NAV = '<div class="a4-help-frame" data-exphelp><nav id="tree" data-exphelp-nav>'
            + '<input type="search" id="f" data-exphelp-navfilter hidden />'
            + '<button type="button" id="clr" aria-controls="f" data-exphelp-navfilter-clear hidden>Clear filter</button><ul class="a4-help-nav-list is-top">'
            + '<li><details data-nav-path="a"><summary>Alpha</summary><ul><li><a href="/x/a1">Install</a></li></ul></details></li>'
            + '<li><details data-nav-path="b" open><summary>Beta</summary><ul><li><a href="/x/b1" aria-current="page">Cache</a></li></ul></details></li>'
            + '<li><details data-nav-path="c"><summary>Gamma</summary><ul><li><a href="/x/c1">Upgrade</a></li></ul></details></li>'
            + '</ul></nav></div>';
        const store = (value) => ({ getItem: () => value, setItem: () => {} });
        const opens = (d) => d.querySelectorAll('details').map((x) => x.hasAttribute('open'));
        const res = {};
        // folders only: no class, an observer
        let h = setup(NAV, { loading: true, storage: store(JSON.stringify({ filter: '', open: { a: true, b: false } })) });
        let d = h.document;
        const obs = h.sandbox.__observers;
        res.observers = obs.length;
        res.watching = obs.length ? obs[0].on : false;
        res.pendingWithoutFilter = d.documentElement.classList.contains('exp-help-nav-pending');
        res.beforeParse = opens(d);
        obs[0].fn([{ addedNodes: [d.getElementById('tree')] }]);   // the parser inserted the tree
        res.afterParse = opens(d);   // a opened; b (the current page's) stays open although stored closed
        (d.listeners.DOMContentLoaded || []).forEach((fn) => fn());
        res.afterInit = opens(d);
        res.stopped = !obs[0].on;
        // a stored filter: the tree waits (class) until init() applied it
        h = setup(NAV, { loading: true, storage: store(JSON.stringify({ filter: 'upgrade', open: {} })) });
        d = h.document;
        res.filterObservers = h.sandbox.__observers.length;
        res.pending = d.documentElement.classList.contains('exp-help-nav-pending');
        (d.listeners.DOMContentLoaded || []).forEach((fn) => fn());
        res.pendingAfterInit = d.documentElement.classList.contains('exp-help-nav-pending');
        res.filterValue = d.getElementById('f').value;
        res.clearShown = !d.getElementById('clr').hidden;
        // nothing stored, or storage blocked: nothing to do before the paint
        h = setup(NAV, { loading: true, storage: store(null) });
        res.nothingStored = { observers: h.sandbox.__observers.length, pending: h.document.documentElement.classList.contains('exp-help-nav-pending') };
        h = setup(NAV, { loading: true, storageThrows: true });
        res.blocked = { observers: h.sandbox.__observers.length, pending: h.document.documentElement.classList.contains('exp-help-nav-pending') };
        // a page that is not a help page: the class never stays
        h = setup('<div><p>no help here</p></div>', { loading: true, storage: store(JSON.stringify({ filter: 'x', open: {} })) });
        (h.document.listeners.DOMContentLoaded || []).forEach((fn) => fn());
        res.otherPagePending = h.document.documentElement.classList.contains('exp-help-nav-pending');
        out('nav state before paint', res);
    }
    {
        const h = setup('<div><p>no help here</p></div>');
        out('other pages untouched', { listeners: Object.keys(h.document.listeners).length, api: typeof h.sandbox.expHelp.init });
    }
    for (const c of cases) process.stdout.write(JSON.stringify(c) + '\n');
})().catch((e) => { process.stdout.write(JSON.stringify({ name: 'crash', error: String(e && e.stack || e) }) + '\n'); });
