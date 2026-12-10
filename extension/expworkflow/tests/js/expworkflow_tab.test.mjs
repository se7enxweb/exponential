import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire( import.meta.url );
const { init } = require( '../../design/admin4/javascript/expworkflow_tab.js' );
const convert = require( '../../design/admin4/javascript/expworkflow_convert.js' );

const node = ( tag ) => {
    const n = { tag, children: [], textContent: '', attrs: {}, listeners: {}, classes: [], appendChild( c ) { this.children.push( c ); return c; } };
    n.classList = { add: ( c ) => n.classes.push( c ), contains: ( c ) => n.classes.includes( c ) };
    n.setAttribute = ( k, v ) => { n.attrs[k] = String( v ); };
    n.addEventListener = ( t, f ) => { n.listeners[t] = f; };
    return n;
};

function setup( answer, comment = 'ok', extra = {} ) {
    const result = node( 'div' );
    result.getAttribute = () => null;
    const input = { value: comment };
    const box = { querySelector: ( s ) => ( s === 'input[data-expwf-comment]' ? input : null ) };
    let listener = null;
    const doc = {
        getElementById: ( id ) => ( id === 'expwf-tab-result' ? result : null ),
        createElement: node,
        querySelectorAll: () => extra.boxes || [],
        addEventListener: ( t, f ) => { if ( t === 'click' ) listener = f; },
    };
    const calls = [];
    const api = { post: async ( fn, args ) => { calls.push( [ fn, args ] ); return answer; } };
    let reloads = 0;
    init( { document: doc, api, reload: () => { reloads++; }, X6: extra.X6, canvasModule: extra.canvasModule, window: extra.window, convert } );
    const button = ( action, attrs = {} ) => {
        const a = { 'data-expwf-action': action, ...attrs };
        const b = { disabled: false, getAttribute: ( n ) => a[n] ?? null, closest: ( s ) => ( s === '.expwf-instance' ? box : b ) };
        return b;
    };
    return { result, calls, button, click: ( b ) => listener( { target: b, preventDefault() {} } ), reloads: () => reloads };
}

const fireAttrs = { 'data-instance': 'u1', 'data-transition': 'approve', 'data-comment-mode': 'optional', 'data-stage': 'review',
    'data-modified': '1700000000' };

test( 'fire posts uuid, transition, comment and the seen modified (D:add-workflow-review-options/2), then reloads', async () => {
    const t = setup( { ok: true } );
    const b = t.button( 'fire', fireAttrs );
    const p = t.click( b );
    assert.equal( b.disabled, true );
    await p;
    assert.deepEqual( t.calls, [ [ 'fire', { instance: 'u1', transition: 'approve', comment: 'ok', stage: 'review',
        seen: '1700000000' } ] ] );
    assert.equal( t.result.children[0].textContent, 'Transition fired.' );
    assert.equal( t.reloads(), 1 );
} );

test( 'a required comment left empty posts nothing', async () => {
    const t = setup( { ok: true }, '  ' );
    await t.click( t.button( 'fire', { ...fireAttrs, 'data-comment-mode': 'required' } ) );
    assert.equal( t.calls.length, 0 );
    assert.equal( t.result.children[0].textContent, 'This transition needs a comment.' );
} );

test( 'a failure shows the error and re-enables the button', async () => {
    const t = setup( { ok: false, error: 'Stage changed.' } );
    const b = t.button( 'fire', fireAttrs );
    await t.click( b );
    assert.equal( b.disabled, false );
    assert.equal( t.result.children[0].textContent, 'The action failed. Stage changed.' );
    assert.equal( t.reloads(), 0 );
} );

test( 'start posts object and version', async () => {
    const t = setup( { ok: true } );
    await t.click( t.button( 'start', { 'data-object': '7', 'data-version': '2' } ) );
    assert.deepEqual( t.calls, [ [ 'start', { object: '7', version: '2' } ] ] );
    assert.equal( t.result.children[0].textContent, 'Workflow started.' );
    assert.equal( t.reloads(), 1 );
} );

const definition = { identifier: 'n', name: 'N', start: 'a', stages: [ { id: 'a', name: 'A' }, { id: 'b', name: 'B' } ], transitions: [ { id: 't', from: 'a', to: 'b' } ] };

function graphBox( raw ) {
    const el = { getAttribute: () => raw, offsetWidth: 0 };
    const box = { getAttribute: ( n ) => ( n === 'data-stage' ? 'b' : null ), querySelector: ( s ) => ( s === '.expwf-minigraph' ? el : null ) };
    return { box, el };
}

/* The canvas module's interface (D3), recording what the tab asks of it. */
function fakeCanvas() {
    const seen = { options: null, stages: [], edges: [], marks: [], fits: 0 };
    const module = { create( o ) {
        seen.options = o;
        return {
            addStage( key, holder, x, y, ports ) { seen.stages.push( { key, holder, x, y, ports } ); },
            connect( from, index, to ) { seen.edges.push( [ from, index, to ] ); },
            markStage( key, cls, on ) { seen.marks.push( [ key, cls, on ] ); },
            fit() { seen.fits++; }
        };
    } };
    return { seen, module };
}

test( 'the mini graph is read-only and marks the current stage', () => {
    const g = graphBox( JSON.stringify( definition ) ), c = fakeCanvas();
    setup( { ok: true }, '', { boxes: [ g.box ], X6: {}, canvasModule: c.module } );
    assert.equal( c.seen.options.readOnly, true );
    assert.equal( c.seen.options.container, g.el );
    assert.deepEqual( c.seen.stages.map( ( s ) => [ s.key, s.ports ] ), [ [ '1', 1 ], [ '2', 0 ] ] );
    assert.deepEqual( c.seen.edges, [ [ '1', 0, '2' ] ] );
    assert.deepEqual( c.seen.marks, [ [ '2', 'expwf-current-stage', true ] ] );
    assert.equal( c.seen.stages[1].holder.children[0].textContent, 'B' );
} );

test( 'the mini graph fits at once when the box has a size', () => {
    const g = graphBox( JSON.stringify( definition ) ), c = fakeCanvas();
    g.el.offsetWidth = 300;
    setup( { ok: true }, '', { boxes: [ g.box ], X6: {}, canvasModule: c.module } );
    assert.equal( c.seen.fits, 1 );
} );

test( 'the mini graph of a hidden tab fits once, when the box gets a size', () => {
    const g = graphBox( JSON.stringify( definition ) ), c = fakeCanvas();
    let notify = null, disconnected = 0;
    const win = { ResizeObserver: class { constructor( f ) { notify = f; } observe() {} disconnect() { disconnected++; } } };
    setup( { ok: true }, '', { boxes: [ g.box ], X6: {}, canvasModule: c.module, window: win } );
    assert.equal( c.seen.fits, 0 );
    notify();
    assert.equal( c.seen.fits, 0 );
    g.el.offsetWidth = 300;
    notify();
    assert.equal( c.seen.fits, 1 );
    assert.equal( disconnected, 1 );
} );

test( 'a hidden box without ResizeObserver is fitted at once', () => {
    const g = graphBox( JSON.stringify( definition ) ), c = fakeCanvas();
    setup( { ok: true }, '', { boxes: [ g.box ], X6: {}, canvasModule: c.module, window: {} } );
    assert.equal( c.seen.fits, 1 );
} );

test( 'an invalid definition or a missing X6 does not throw', () => {
    const c = fakeCanvas();
    assert.doesNotThrow( () => setup( { ok: true }, '', { boxes: [ graphBox( '{nope' ).box ], X6: {}, canvasModule: c.module } ) );
    assert.doesNotThrow( () => setup( { ok: true }, '', { boxes: [ graphBox( JSON.stringify( definition ) ).box ], canvasModule: c.module } ) );
    assert.equal( c.seen.stages.length, 0 );
} );

/* A fake element enough for the in-page cancel dialog: attributes, classes, children, listeners. */
function element( tag ) {
    const attrs = {}, listeners = {}, classes = new Set();
    const e = {
        tag, children: [], textContent: '', value: '', disabled: false, parentNode: null, id: '', htmlFor: '', type: '',
        classList: { add: ( c ) => classes.add( c ), contains: ( c ) => classes.has( c ) },
        setAttribute: ( n, v ) => { attrs[n] = String( v ); },
        getAttribute: ( n ) => attrs[n] ?? null,
        addEventListener: ( t, f ) => { listeners[t] = f; },
        appendChild( c ) { c.parentNode = e; e.children.push( c ); return c; },
        removeChild( c ) { e.children.splice( e.children.indexOf( c ), 1 ); c.parentNode = null; return c; },
        focus() { e.focused = true; },
        fire: ( t ) => listeners[t] && listeners[t]( { preventDefault() {} } ),
        fireWith: ( t, ev ) => listeners[t] && listeners[t]( ev ),
        find: ( pred ) => {
            for ( const c of e.children ) {
                if ( pred( c ) ) return c;
                const deeper = c.find ? c.find( pred ) : null;
                if ( deeper ) return deeper;
            }
            return null;
        },
    };
    return e;
}

function cancelSetup( answer ) {
    const result = element( 'div' );
    let listener = null;
    const doc = {
        getElementById: ( id ) => ( id === 'expwf-tab-result' ? result : null ),
        createElement: element,
        querySelectorAll: () => [],
        addEventListener: ( t, f ) => { if ( t === 'click' ) listener = f; },
    };
    const calls = [];
    const api = { post: async ( fn, args ) => { calls.push( [ fn, args ] ); return answer; } };
    let reloads = 0;
    init( { document: doc, api, reload: () => { reloads++; }, convert } );
    const holder = element( 'div' );
    const attrs = { 'data-expwf-action': 'cancel', 'data-instance': 'u6' };
    const button = { disabled: false, getAttribute: ( n ) => attrs[n] ?? null,
        closest: ( s ) => ( s === '.expwf-cancel' ? holder : ( s === '[data-expwf-action]' ? button : null ) ) };
    return { result, calls, holder, button, click: () => listener( { target: button, preventDefault() {} } ), reloads: () => reloads };
}

const isYes = ( c ) => c.tag === 'button' && c.classList.contains( 'a4-btn-danger' );

test( 'cancel opens an in-page confirmation and posts nothing yet', async () => {
    const t = cancelSetup( { ok: true } );
    await t.click();
    assert.equal( t.calls.length, 0 );
    const dialog = t.holder.children[0];
    assert.equal( dialog.getAttribute( 'role' ), 'alertdialog' );
    const question = dialog.find( ( c ) => c.tag === 'p' );
    assert.equal( question.textContent, 'Cancel this workflow? The version becomes a draft again.' );
    assert.ok( question.id, 'the question has an id' );
    assert.equal( dialog.getAttribute( 'aria-labelledby' ), question.id );
    assert.equal( dialog.getAttribute( 'aria-describedby' ), question.id );
    const input = dialog.find( ( c ) => c.tag === 'input' );
    const label = dialog.find( ( c ) => c.tag === 'label' );
    assert.equal( label.htmlFor, input.id, 'the comment field is labelled' );
    assert.equal( label.textContent, 'Comment' );
    assert.equal( dialog.find( isYes ).textContent, 'Cancel workflow' );
    // a second click keeps one dialog
    await t.click();
    assert.equal( t.holder.children.length, 1 );
} );

test( 'confirming posts uuid and comment, then reloads (Scenario: Administrator cancels)', async () => {
    const t = cancelSetup( { ok: true } );
    await t.click();
    const dialog = t.holder.children[0];
    dialog.find( ( c ) => c.tag === 'input' ).value = '  obsolete ';
    const yes = dialog.find( isYes );
    const p = yes.fire( 'click' );
    assert.equal( yes.disabled, true );
    await p;
    assert.deepEqual( t.calls, [ [ 'cancel', { instance: 'u6', comment: 'obsolete' } ] ] );
    assert.equal( t.result.children[0].textContent, 'Workflow cancelled.' );
    assert.equal( t.reloads(), 1 );
} );

test( 'keep running closes the dialog; a refused cancel shows the error', async () => {
    const t = cancelSetup( { ok: false, error: 'You do not have access to the workflow designer.' } );
    await t.click();
    t.holder.children[0].find( ( c ) => c.tag === 'button' && !isYes( c ) ).fire( 'click' );
    assert.equal( t.holder.children.length, 0 );
    assert.equal( t.calls.length, 0 );
    await t.click();
    const yes = t.holder.children[0].find( isYes );
    await yes.fire( 'click' );
    assert.equal( yes.disabled, false );
    assert.equal( t.result.children[0].textContent, 'The action failed. You do not have access to the workflow designer.' );
    assert.equal( t.reloads(), 0 );
} );

test( 'the tab script uses no browser dialog', async () => {
    const { readFile } = await import( 'node:fs/promises' );
    const source = await readFile( new URL( '../../design/admin4/javascript/expworkflow_tab.js', import.meta.url ), 'utf8' );
    assert.doesNotMatch( source, /\b(confirm|alert|prompt)\s*\(/ );
} );

/* fix-workflow-editor-usability: message across the reload, reload offer, busy instance, reviewer check (D8, D10). */
function memoryStorage( broken = {} ) {
    const data = {};
    return { data,
        getItem: ( k ) => { if ( broken.get ) throw new Error( 'blocked' ); return k in data ? data[k] : null; },
        setItem: ( k, v ) => { if ( broken.set ) throw new Error( 'blocked' ); data[k] = String( v ); },
        removeItem: ( k ) => { delete data[k]; } };
}

function busySetup( { answer = { ok: true }, storage = null, reviewers = '', pending = false, group = null } = {} ) {
    const result = node( 'div' );
    result.getAttribute = () => null;
    let listener = null;
    const doc = { getElementById: ( id ) => ( id === 'expwf-tab-result' ? result : null ), createElement: node, querySelectorAll: () => [],
        addEventListener: ( t, f ) => { if ( t === 'click' ) listener = f; } };
    const calls = [], waiting = [];
    let labelsGiven = null;
    const api = { post: ( fn, args ) => { calls.push( [ fn, args ] ); return pending ? new Promise( ( r ) => waiting.push( r ) ) : Promise.resolve( answer ); },
        setLabels: ( l ) => { labelsGiven = l; } };
    let reloads = 0;
    const boxAttrs = {};
    const field = { value: reviewers };
    const groupNode = group ? { getAttribute: ( n ) => ( { 'data-min': String( group.min ), 'data-max': String( group.max ) }[n] ?? null ),
        querySelectorAll: () => group.ticks.map( ( [ id, checked ] ) => ( { checked, getAttribute: () => String( id ) } ) ) } : null;
    const box = { buttons: [], setAttribute: ( k, v ) => { boxAttrs[k] = v; }, removeAttribute: ( k ) => { delete boxAttrs[k]; }, getAttribute: ( k ) => boxAttrs[k] ?? null,
        querySelectorAll: ( s ) => ( s === '[data-expwf-action]' ? box.buttons : [] ), querySelector: ( s ) => ( s === '[data-expwf-reviewer-group]' ? groupNode : s === 'input[data-expwf-reviewers]' ? field : ( s === 'input[data-expwf-comment]' ? { value: '' } : null ) ) };
    const make = ( action, attrs = {}, disabled = false ) => {
        const a = { 'data-expwf-action': action, ...attrs };
        const b = { disabled, getAttribute: ( n ) => a[n] ?? null, closest: ( s ) => ( s.includes( '.expwf-instance' ) || s === '.expwf-reviewers' ? box : ( s === '[data-expwf-action]' ? b : null ) ) };
        box.buttons.push( b );
        return b;
    };
    const res = init( { document: doc, api, storage, reload: () => { reloads++; }, convert } );
    return { res, result, calls, waiting, box, boxAttrs, make, click: ( b ) => listener( { target: b, preventDefault() {} } ), reloads: () => reloads, labelsGiven: () => labelsGiven };
}

test( 'the message of a successful action survives the reload', async () => {
    const storage = memoryStorage();
    const t = busySetup( { storage } );
    await t.click( t.make( 'fire', fireAttrs ) );
    assert.equal( t.reloads(), 1 );
    assert.equal( storage.data['expwf-tab-result'], 'Transition fired.' );
    const again = busySetup( { storage } );
    assert.equal( again.result.children[0].textContent, 'Transition fired.' );
    assert.equal( storage.data['expwf-tab-result'], undefined );
} );

test( 'a blocked storage only loses the message', async () => {
    const t = busySetup( { storage: memoryStorage( { set: true, get: true } ) } );
    await t.click( t.make( 'fire', fireAttrs ) );
    assert.equal( t.reloads(), 1 );
} );

test( 'a failed action names the reason and offers a reload', async () => {
    const t = busySetup( { answer: { ok: false, error: 'The workflow has moved on; reload the tab.' } } );
    await t.click( t.make( 'fire', fireAttrs ) );
    assert.equal( t.result.children[0].textContent, 'The action failed. The workflow has moved on; reload the tab.' );
    const reload = t.result.children[1];
    assert.equal( reload.tag, 'button' );
    assert.equal( reload.textContent, 'Reload' );
    assert.equal( reload.attrs.type, 'button' );
    reload.listeners.click();
    assert.equal( t.reloads(), 1 );
} );

test( 'while a request runs every action button of the instance is disabled, and a failure restores only the enabled ones', async () => {
    const t = busySetup( { pending: true } );
    const approve = t.make( 'fire', fireAttrs ), reject = t.make( 'fire', { ...fireAttrs, 'data-transition': 'reject' } ), voted = t.make( 'fire', fireAttrs, true );
    const p = t.click( approve );
    assert.ok( approve.disabled && reject.disabled && voted.disabled );
    assert.equal( t.boxAttrs['aria-busy'], 'true' );
    await t.click( reject );
    assert.equal( t.calls.length, 1 );
    t.waiting[0]( { ok: false, error: 'No.' } );
    await p;
    assert.equal( approve.disabled, false );
    assert.equal( reject.disabled, false );
    assert.equal( voted.disabled, true );
    assert.equal( t.boxAttrs['aria-busy'], undefined );
} );

test( 'the reviewer field takes only user ids and says which entry is not one', async () => {
    let t = busySetup( { reviewers: '14, Miller' } );
    await t.click( t.make( 'reviewers', { 'data-object': '7', 'data-version': '2' } ) );
    assert.equal( t.calls.length, 0 );
    assert.equal( t.result.children[0].textContent, 'Not a user ID: Miller. Enter user IDs separated by commas.' );
    t = busySetup( { reviewers: '14 15,,16' } );
    await t.click( t.make( 'reviewers', { 'data-object': '7', 'data-version': '2' } ) );
    assert.deepEqual( t.calls[0][1].reviewers, [ 14, 15, 16 ] );
    t = busySetup( { reviewers: '12a' } );
    await t.click( t.make( 'reviewers', { 'data-object': '7', 'data-version': '2' } ) );
    assert.equal( t.calls.length, 0 );
} );

test( 'ticked reviewers are posted by id', async () => {
    const t = busySetup( { group: { min: 2, max: 3, ticks: [ [ 14, true ], [ 15, false ], [ 16, true ] ] } } );
    await t.click( t.make( 'reviewers', { 'data-object': '7', 'data-version': '2' } ) );
    assert.deepEqual( t.calls[0], [ 'chooseReviewers', { object: '7', version: '2', reviewers: [ 14, 16 ] } ] );
} );

test( 'too few or too many ticked reviewers are refused without a request', async () => {
    let t = busySetup( { group: { min: 2, max: 3, ticks: [ [ 14, true ], [ 15, false ] ] } } );
    await t.click( t.make( 'reviewers', { 'data-object': '7', 'data-version': '2' } ) );
    assert.equal( t.calls.length, 0 );
    assert.equal( t.result.children[0].textContent, 'Choose at least 2 reviewers.' );
    t = busySetup( { group: { min: 1, max: 2, ticks: [ [ 14, true ], [ 15, true ], [ 16, true ] ] } } );
    await t.click( t.make( 'reviewers', { 'data-object': '7', 'data-version': '2' } ) );
    assert.equal( t.calls.length, 0 );
    assert.equal( t.result.children[0].textContent, 'Choose at most 2 reviewers.' );
    t = busySetup( { group: { min: 1, max: 0, ticks: [ [ 14, true ], [ 15, true ], [ 16, true ] ] } } );
    await t.click( t.make( 'reviewers', { 'data-object': '7', 'data-version': '2' } ) );
    assert.equal( t.calls[0][1].reviewers.length, 3, 'max 0 means no upper limit' );
} );

test( 'the tab hands its translated transport texts to the api client', () => {
    const t = busySetup();
    assert.deepEqual( Object.keys( t.labelsGiven() ), [ 'http', 'invalid', 'network' ] );
    assert.equal( t.labelsGiven().http, 'The server answered with HTTP %s.' );
} );

test( 'the cancel confirmation closes on Escape and gives the focus back to the cancel button', async () => {
    const t = cancelSetup( { ok: true } );
    t.button.focus = () => { t.button.focused = true; };
    await t.click();
    const dialog = t.holder.children[0];
    dialog.fireWith( 'keydown', { key: 'Enter', preventDefault() {}, stopPropagation() {} } );
    assert.equal( t.holder.children.length, 1, 'other keys do nothing' );
    const ev = { key: 'Escape', prevented: false, preventDefault() { ev.prevented = true; }, stopPropagation() {} };
    dialog.fireWith( 'keydown', ev );
    assert.ok( ev.prevented );
    assert.equal( t.holder.children.length, 0 );
    assert.equal( t.button.focused, true );
} );
