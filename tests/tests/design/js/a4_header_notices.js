// Runs the header items of design/admin4/javascript/admin4.js (headerNotices() and headerItems()) on mini_dom with a
// stub fetch: one item with a feed and data-a4-header-dismiss, the page's #header. Prints one JSON line per scenario.
// Usage: node a4_header_notices.js <path to admin4.js>
'use strict';
const fs = require('fs');
const vm = require('vm');
const { createDocument } = require('./mini_dom.js');
const source = fs.readFileSync(process.argv[2], 'utf8');
const start = source.indexOf('/*\n * admin4 header menus');
const end = source.indexOf('/*\n * admin4 toasts');
if (start === -1 || end === -1) throw new Error('the header menus block was not found');
const block = source.slice(start, end);

const PAGE = '<div id="page"><div id="header"><div class="header-item a4-header-item" id="a4-hi-x">' +
    '<a class="a4-header-item-link" href="/x">x</a>' +
    '<div class="a4-header-item-wrap" hidden><button type="button" class="a4-header-item-toggle" aria-expanded="false" ' +
    'aria-controls="a4-hi-x-panel" data-a4-header-label="Notifications" data-a4-header-feed="/feed" data-a4-header-dismiss="Dismiss">' +
    '<span class="a4-header-count" hidden>0</span></button>' +
    '<div id="a4-hi-x-panel" class="a4-header-panel" hidden><ul class="a4-header-panel-list"></ul><p class="a4-header-panel-empty">none</p></div></div>' +
    '</div></div><div id="columns"></div></div>';

const tick = () => new Promise((r) => setTimeout(r, 0));

async function scenario(name, answers, act) {
    const doc = createDocument(PAGE);
    let call = 0;
    const sandbox = {
        document: doc,
        window: { fetch() { const a = answers[Math.min(call++, answers.length - 1)]; return Promise.resolve({ ok: true, json: () => Promise.resolve(a) }); }, addEventListener() {} },
        console,
    };
    sandbox.window.document = doc;
    vm.runInNewContext(block, sandbox);
    for (let i = 0; i < 5; i++) await tick();
    if (act) { await act(doc, sandbox); for (let i = 0; i < 5; i++) await tick(); }
    const region = doc.getElementById('a4-header-notices');
    const page = doc.getElementById('page');
    const notices = region ? region.querySelectorAll('.a4-header-notice') : [];
    console.log(JSON.stringify({
        scenario: name,
        region: !!region,
        regions: doc.body.querySelectorAll('#a4-header-notices').length,
        live: region ? region.getAttribute('aria-live') : null,
        afterHeader: region ? (region.parentNode.childNodes[region.parentNode.childNodes.indexOf(region) - 1] || {}).id : null,
        count: notices.length,
        texts: notices.map((n) => n.querySelector('.a4-header-notice-text').textContent),
        tags: notices.map((n) => n.querySelector('.a4-header-notice-text').tagName),
        hrefs: notices.map((n) => n.querySelector('.a4-header-notice-text').getAttribute('href')),
        closeLabels: notices.map((n) => n.querySelector('.a4-header-notice-close').getAttribute('aria-label')),
        focus: doc.activeElement ? (doc.activeElement.className || doc.activeElement.tagName) : null,
        styleAttrs: doc.body.querySelectorAll('[style]').length,
        panelItems: doc.querySelectorAll('.a4-header-panel-list li').length,
        closeCount: region ? region.querySelectorAll('button').length : 0,
        bolds: region ? region.querySelectorAll('b').length : 0,
        html: region ? region.innerHTML : '',
    }));
}

(async () => {
    await scenario('one', [{ count: 1, items: [], notices: [{ text: 'Welcome', url: '/a' }] }]);
    await scenario('plain', [{ count: 0, items: [], notices: [{ text: 'Only text' }] }]);
    await scenario('empty', [{ count: 0, items: [], notices: [] }]);
    await scenario('missing', [{ count: 2, items: [{ text: 'Entry' }] }]);
    await scenario('two', [{ count: 0, items: [], notices: [{ text: 'A', url: '/a' }, { text: 'B' }] }]);
    await scenario('markup', [{ count: 0, items: [], notices: [{ text: '<b>bold</b>', url: '/m' }] }]);
    await scenario('close', [{ count: 0, items: [], notices: [{ text: 'A' }, { text: 'B' }] }], (doc) => {
        doc.querySelector('.a4-header-notice-close').click();
    });
    await scenario('closeAll', [{ count: 0, items: [], notices: [{ text: 'A' }, { text: 'B' }] }], (doc) => {
        doc.querySelector('.a4-header-notice-close').click();
        doc.querySelector('.a4-header-notice-close').click();
    });
    await scenario('unsafe', [{ count: 0, items: [], notices: [{ text: 'Bad', url: 'javascript:alert(1)' }, { text: 'Proto', url: '//evil.example/x' }, { text: 'Back', url: '\\\\evil.example\\x' }, { text: 'Ok', url: 'https://example.org/p' }, { text: 'Rel', url: 'list?a=1' }] }]);
    await scenario('itemsAndNotices', [{ count: 2, items: [{ text: 'One' }, { text: 'Two' }], notices: [{ text: 'N' }] }]);
    await scenario('dismissedAgain', [{ count: 0, items: [], notices: [{ text: 'A' }] }, { count: 0, items: [], notices: [{ text: 'A' }] }], (doc) => {
        doc.querySelector('.a4-header-notice-close').click();
        const button = doc.querySelector('.a4-header-item-toggle');
        button.click();
    });
    // a second answer (the panel opens again): the region stays one, a new notice is added, a shown one is not repeated
    await scenario('second', [{ count: 0, items: [], notices: [{ text: 'A' }] }, { count: 0, items: [], notices: [{ text: 'A' }, { text: 'C' }] }], (doc) => {
        const button = doc.querySelector('.a4-header-item-toggle');
        button.click();
    });
})();
