import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire( import.meta.url );
const { create } = require( '../../design/admin4/javascript/expworkflow_api.js' );

const doc = ( { title, input } = {} ) => ( {
    getElementById: ( id ) => ( id === 'ezxform_token_js' && title !== undefined ? { getAttribute: () => title } : null ),
    querySelector: ( sel ) => ( sel === 'input[name="ezxform_token"]' && input !== undefined ? { value: input } : null ),
} );
const answer = ( body, status = 200 ) => async () => ( { ok: status < 400, status, text: async () => body } );
const spy = ( inner ) => { const calls = []; const f = ( ...a ) => { calls.push( a ); return inner( ...a ); }; f.calls = calls; return f; };

test( 'posts to ezjscore/call with header, function and token in the body', async () => {
    const f = spy( answer( '{"ok":true,"findings":[]}' ) );
    const r = await create( { document: doc( { title: 'T0K' } ), fetch: f, base: '/site' } ).post( 'validate', { definition: { a: 1 }, id: 7 } );
    assert.deepEqual( r, { ok: true, findings: [] } );
    const [ url, init ] = f.calls[0];
    assert.equal( url, '/site/ezjscore/call' );
    assert.equal( init.method, 'POST' );
    assert.equal( init.headers['X-CSRF-Token'], 'T0K' );
    assert.ok( init.body.includes( 'ezjscServer_function_arguments=expworkflow%3A%3Avalidate' ) );
    assert.ok( init.body.includes( 'ezxform_token=T0K' ) );
    assert.ok( init.body.includes( 'definition=' + encodeURIComponent( '{"a":1}' ) ) );
    assert.ok( init.body.includes( 'id=7' ) );
} );

test( 'token falls back to input[name=ezxform_token]', async () => {
    const f = spy( answer( '{"ok":true}' ) );
    const r = await create( { document: doc( { input: 'IN' } ), fetch: f, base: '/' } ).post( 'save' );
    assert.deepEqual( r.findings, [] );
    assert.equal( f.calls[0][0], '/ezjscore/call' );
    assert.equal( f.calls[0][1].headers['X-CSRF-Token'], 'IN' );
} );

test( 'failures resolve to ok:false', async () => {
    const mk = ( fetch ) => create( { document: doc(), fetch, base: '/' } ).post( 'x' );
    for ( const r of [
        await mk( async () => { throw new Error( 'down' ); } ),
        await mk( () => { throw new Error( 'sync' ); } ),
        await mk( answer( 'nope', 500 ) ),
        await mk( answer( '<html>' ) ),
        await mk( answer( 'null' ) ),
    ] ) {
        assert.equal( r.ok, false );
        assert.deepEqual( r.findings, [] );
        assert.ok( r.error );
    }
} );

test( 'unwraps the ezjscore envelope', async () => {
    const mk = ( body ) => create( { document: doc(), fetch: answer( body ), base: '/' } ).post( 'move' );
    const ok = await mk( '{"error_text":"","content":{"ok":false,"findings":[],"error":"e","refused":[{"id":1,"stage":"s"}]}}' );
    assert.equal( ok.ok, false );
    assert.deepEqual( ok.refused, [ { id: 1, stage: 's' } ] );
    const denied = await mk( '{"error_text":"Access denied","content":""}' );
    assert.equal( denied.ok, false );
    assert.equal( denied.error, 'Access denied' );
} );

test( 'call() posts any ezjscore function by its full name and unwraps the content', async () => {
    const f = spy( answer( '{"error_text":"","content":{"SearchResult":[{"main_node_id":61}]}}' ) );
    const r = await create( { document: doc( { title: 'T' } ), fetch: f, base: '/' } ).call( 'ezjsc::search', { SearchStr: 'Essay', SearchLimit: 8 } );
    assert.ok( f.calls[0][1].body.includes( 'ezjscServer_function_arguments=ezjsc%3A%3Asearch' ) );
    assert.ok( f.calls[0][1].body.includes( 'SearchStr=Essay' ) );
    assert.deepEqual( r.SearchResult, [ { main_node_id: 61 } ] );
} );

test( 'setLabels() words the transport failures (D:fix-workflow-editor-usability/7)', async () => {
    const mk = ( fetch ) => {
        const api = create( { document: doc(), fetch, base: '/' } );
        api.setLabels( { http: 'Der Server antwortete mit HTTP %s.', invalid: 'Antwort unlesbar.', network: 'Keine Verbindung.' } );
        return api.post( 'x' );
    };
    assert.equal( ( await mk( answer( 'nope', 500 ) ) ).error, 'Der Server antwortete mit HTTP 500.' );
    assert.equal( ( await mk( answer( '<html>' ) ) ).error, 'Antwort unlesbar.' );
    assert.equal( ( await mk( answer( '{"error_text":"","content":""}' ) ) ).error, 'Antwort unlesbar.' );
    assert.equal( ( await mk( async () => { throw new Error( 'down' ); } ) ).error, 'Keine Verbindung.' );
    assert.equal( ( await mk( () => { throw new Error( 'sync' ); } ) ).error, 'Keine Verbindung.' );
    assert.equal( ( await create( { document: doc(), fetch: answer( 'nope', 502 ), base: '/' } ).post( 'x' ) ).error, 'HTTP 502' );
} );
