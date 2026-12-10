// Runs design/admin4/javascript/page/content_history.js (the version history) against mini_dom.js: the mode list of the
// comparison appears, the side-by-side mode shows the columns and hides the inline markup, every other mode reverses
// it; a comparison of two languages has no mode list and stays as it is. Prints one JSON line per case.
// Usage: node content_history_layout.js <path to content_history.js>
//
// Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
'use strict';
const fs = require('fs');
const vm = require('vm');
const { createDocument } = require('./mini_dom.js');

const source = fs.readFileSync(process.argv[2], 'utf8');
const MODES = ['inlinechanges', 'blockchanges', 'previous', 'latest', 'sidebyside'];
const PAGE = '<div class="a4-content-history"><ul id="history-diff-modes" class="a4-content-history-js-only" hidden>'
    + MODES.map((m, i) => '<li><button type="button" data-mode="' + m + '" aria-pressed="' + (i ? 'false' : 'true') + '"'
        + (i ? '' : ' class="is-current"') + '>' + m + '</button></li>').join('')
    + '</ul><div id="diffview" class="inlinechanges"><ul>'
    + '<li id="f1"><div class="attribute-view-diff">inline</div><div class="a4-content-history-sidebyside" hidden>columns</div></li>'
    + '<li id="f2"><div class="attribute-view-diff">only inline</div></li>'
    + '</ul></div></div>';
const LANGUAGES = '<div class="a4-content-history"><div id="diffview" class="languages"><p>table</p></div></div>';

// mini_dom has no select model: give the selects of the page options and selectedIndex (the selected option, else the first)
function shimSelects(document) {
    document.querySelectorAll('select').forEach((select) => {
        Object.defineProperty(select, 'options', { get: () => select.querySelectorAll('option') });
        Object.defineProperty(select, 'selectedIndex', { get: () => {
            const opts = select.querySelectorAll('option');
            const wanted = select._value !== undefined ? opts.findIndex((o) => o.value === select._value) : opts.findIndex((o) => o.hasAttribute('selected'));
            return wanted < 0 ? 0 : wanted;
        } });
    });
}
function run(html) {
    const document = createDocument(html);
    shimSelects(document);
    const sandbox = { document, console };
    sandbox.window = sandbox;
    vm.createContext(sandbox);
    vm.runInContext(source, sandbox);
    return document;
}
function state(document) {
    const mode = (m) => document.querySelector('button[data-mode="' + m + '"]');
    return {
        modesHidden: document.getElementById('history-diff-modes').hidden,
        viewClass: document.getElementById('diffview').className,
        sideHidden: document.querySelector('.a4-content-history-sidebyside').hidden,
        inlineHidden: document.getElementById('f1').querySelector('.attribute-view-diff').hidden,
        loneInlineHidden: document.getElementById('f2').querySelector('.attribute-view-diff').hidden,
        pressed: MODES.map((m) => mode(m).getAttribute('aria-pressed')),
        current: MODES.map((m) => mode(m).classList.contains('is-current')),
    };
}
function out(name, value) { console.log(JSON.stringify(Object.assign({ name }, value))); }

{
    const d = run(PAGE);
    out('loaded', state(d));
    d.dispatch('click', d.querySelector('button[data-mode="sidebyside"]'));
    out('sidebyside', state(d));
    d.dispatch('click', d.querySelector('button[data-mode="blockchanges"]'));
    out('blockchanges', state(d));
    d.dispatch('click', d.querySelector('button[data-mode="sidebyside"]'));
    d.dispatch('click', d.querySelector('button[data-mode="inlinechanges"]'));
    out('inlinechanges', state(d));
}
{
    let error = '';
    let d;
    try { d = run(LANGUAGES); } catch (e) { error = String(e); }
    out('languages', { error, viewClass: d ? d.getElementById('diffview').className : '', hidden: d ? d.querySelectorAll('[hidden]').length : -1 });
}

const FORM = '<form><select id="from" name="FromVersion" data-language-select="from-language">'
    + '<option value="1" data-languages="de-DE eng-GB" selected="selected">1</option><option value="2" data-languages="de-DE">2</option><option value="3">3 (no list)</option></select>'
    + '<select id="from-language" name="FromLanguage"><option value="de-DE">de</option><option value="eng-GB" selected="selected">en</option></select>'
    + '<select id="to" name="ToVersion" data-language-select="to-language"><option value="2" data-languages="de-DE" selected="selected">2</option></select>'
    + '<select id="to-language" name="ToLanguage"><option value="de-DE">de</option><option value="eng-GB" selected="selected">en</option></select></form>';
function languageState(d) {
    const read = (id) => ({ value: d.getElementById(id).value, disabled: d.getElementById(id).querySelectorAll('option').map((o) => o.disabled) });
    return { from: read('from-language'), to: read('to-language') };
}
{
    const d = run(FORM);
    out('filterLoaded', languageState(d));
    const from = d.getElementById('from');
    from._value = '2';
    d.dispatch('change', from);
    out('filterVersion2', languageState(d));
    from._value = '3';
    d.dispatch('change', from);
    out('filterNoList', languageState(d));
}
