import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire( import.meta.url );
const { init } = require( '../../design/admin4/javascript/expworkflow_list.js' );

const node = ( tag ) => ( { tag, children: [], textContent: '', appendChild( c ) { this.children.push( c ); } } );

function setup( answer, inputValue = 'copy_of_a' ) {
    const result = node( 'div' );
    result.getAttribute = ( n ) => ( n === 'data-labels' ? '{"archived":"Archiviert."}' : null );
    const input = { value: inputValue };
    const row = { querySelector: ( s ) => ( s === 'input[data-expwf-new-identifier]' ? input : null ) };
    let listener = null;
    const doc = {
        getElementById: ( id ) => ( id === 'expwf-list-result' ? result : null ),
        createElement: node,
        addEventListener: ( t, f ) => { if ( t === 'click' ) listener = f; },
    };
    const calls = [];
    const api = { post: async ( fn, args ) => { calls.push( [ fn, args ] ); return answer; } };
    let reloads = 0;
    init( { document: doc, api, reload: () => { reloads++; } } );
    const button = ( action, extra = {} ) => {
        const attrs = { 'data-expwf-action': action, 'data-identifier': 'a', ...extra };
        const b = { disabled: false, getAttribute: ( n ) => attrs[n] ?? null, closest: ( s ) => ( s === 'tr' ? row : b ) };
        return b;
    };
    const click = ( b ) => listener( { target: b, preventDefault() {} } );
    return { result, calls, button, click, reloads: () => reloads };
}

test( 'duplicate sends the new identifier, shows success and reloads', async () => {
    const t = setup( { ok: true, findings: [] } );
    const b = t.button( 'duplicate' );
    const p = t.click( b );
    assert.equal( b.disabled, true );
    await p;
    assert.equal( b.disabled, false );
    assert.deepEqual( t.calls, [ [ 'duplicate', { identifier: 'a', new_identifier: 'copy_of_a' } ] ] );
    assert.equal( t.result.children[0].textContent, 'Workflow duplicated.' );
    assert.equal( t.reloads(), 1 );
} );

test( 'duplicate without identifier makes no call and shows a message', async () => {
    const t = setup( { ok: true }, '  ' );
    await t.click( t.button( 'duplicate' ) );
    assert.equal( t.calls.length, 0 );
    assert.equal( t.result.children[0].textContent, 'Enter an identifier for the copy.' );
    assert.equal( t.reloads(), 0 );
} );

test( 'archive uses the label from data-labels', async () => {
    const t = setup( { ok: true } );
    await t.click( t.button( 'archive' ) );
    assert.deepEqual( t.calls, [ [ 'archive', { identifier: 'a' } ] ] );
    assert.equal( t.result.children[0].textContent, 'Archiviert.' );
    assert.equal( t.reloads(), 1 );
} );

test( 'move lists refused instances and does not reload', async () => {
    const t = setup( { ok: false, error: 'partly', refused: [ { id: 7, stage: 'review' }, { id: 9, stage: 'draft' } ] } );
    await t.click( t.button( 'move', { 'data-version': '3' } ) );
    assert.deepEqual( t.calls, [ [ 'move', { identifier: 'a', to: '3' } ] ] );
    assert.equal( t.result.children[0].textContent, 'The action failed. partly' );
    assert.deepEqual( t.result.children[1].children.map( ( c ) => c.textContent ), [ '7 (review)', '9 (draft)' ] );
    assert.equal( t.reloads(), 0 );
} );

test( 'error is shown and the button is enabled again', async () => {
    const t = setup( { ok: false, findings: [], error: 'HTTP 500' } );
    const b = t.button( 'archive' );
    await t.click( b );
    assert.equal( b.disabled, false );
    assert.equal( t.result.children[0].textContent, 'The action failed. HTTP 500' );
} );

test( 'clicks outside an action button are ignored', () => {
    const t = setup( { ok: true } );
    t.click( { closest: () => null } );
    assert.equal( t.calls.length, 0 );
} );

test( 'duplicate from a confirm button inside the details reads the identifier of its row', async () => {
    const t = setup( { ok: true, findings: [] }, 'copy_b' );
    const b = t.button( 'duplicate' );
    const inner = { ...b, closest: ( s ) => ( s === 'tr' ? b.closest( 'tr' ) : s === 'details' ? {} : b ) };
    await t.click( inner );
    assert.deepEqual( t.calls, [ [ 'duplicate', { identifier: 'a', new_identifier: 'copy_b' } ] ] );
} );
