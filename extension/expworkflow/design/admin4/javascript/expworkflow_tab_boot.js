/* Starts the Workflow tab: wires expworkflow_api.js, X6 and expworkflow_convert.js to expworkflow_tab.js. */
( function ( root ) {
    'use strict';
    /* Scripts load in the head: wait for the page. */
    function start() {
        var node = root.document.querySelector( '.expwf-tab' );
        var storage = null;
        try {
            storage = root.sessionStorage;
        } catch ( e ) {
            // blocked storage: the message of an action is lost with the reload
        }
        var api = root.expworkflowApi.create( {
            document: root.document,
            fetch: root.fetch.bind( root ),
            base: node ? node.getAttribute( 'data-base' ) : '/'
        } );
        root.expworkflowTab.init( {
            document: root.document,
            api: api,
            storage: storage,
            X6: root.X6,
            window: root,
            convert: root.expworkflowConvert,
            reload: function () { root.location.reload(); }
        } );
    }
    if ( root.document.readyState === 'loading' ) {
        root.document.addEventListener( 'DOMContentLoaded', start );
    } else {
        start();
    }
}( window ) );
