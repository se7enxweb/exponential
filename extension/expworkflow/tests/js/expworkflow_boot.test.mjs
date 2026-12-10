// Copyright CJW Network and Exponential Foundation. All rights reserved.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

// The scripts load in the head: while the document is loading they must wait for DOMContentLoaded.
function run( file, readyState ) {
    const code = readFileSync( new URL( '../../design/admin4/javascript/' + file, import.meta.url ), 'utf8' );
    const calls = { api: 0, init: 0 }, listeners = {};
    const document = {
        readyState,
        addEventListener: ( n, f ) => { listeners[n] = f; },
        getElementById: () => null, querySelector: () => null
    };
    const window = {
        document, fetch: () => {}, location: { reload() {} },
        expworkflowApi: { create: () => { calls.api++; return {}; } },
        expworkflowList: { init: () => { calls.init++; } },
        expworkflowTab: { init: () => { calls.init++; } },
        expworkflowBoard: { init: () => { calls.init++; } },
        expworkflowConvert: {}, X6: {}
    };
    window.window = window;
    vm.runInNewContext( code, window );
    return { calls, listeners };
}

for ( const file of [ 'expworkflow_list_boot.js', 'expworkflow_tab_boot.js', 'expworkflow_board_boot.js' ] ) {
    test( file + ' waits for DOMContentLoaded while loading', () => {
        const r = run( file, 'loading' );
        assert.equal( r.calls.init, 0 );
        r.listeners.DOMContentLoaded();
        assert.equal( r.calls.init, 1 );
    } );
    test( file + ' starts at once once the document is ready', () => {
        assert.equal( run( file, 'complete' ).calls.init, 1 );
    } );
}

test( 'expworkflow_editor.js waits for DOMContentLoaded while loading', () => {
    const code = readFileSync( new URL( '../../design/admin4/javascript/expworkflow_editor.js', import.meta.url ), 'utf8' );
    for ( const [ state, expectLookup ] of [ [ 'loading', 0 ], [ 'complete', 1 ] ] ) {
        let lookups = 0, listener = null;
        const document = { readyState: state, addEventListener: ( n, f ) => { listener = f; }, getElementById: () => { lookups++; return null; } };
        const window = { document };
        window.window = window;
        vm.runInNewContext( code, window );
        assert.equal( lookups, expectLookup );
        if ( state === 'loading' ) {
            listener();
            assert.ok( lookups > 0 );
        }
    }
} );
