/* Starts the workflow list page: wires expworkflow_api.js to expworkflow_list.js. */
( function ( root ) {
    'use strict';
    /* Scripts load in the head: wait for the page. */
    function start() {
        var node = root.document.getElementById( 'expwf-list-result' );
        var api = root.expworkflowApi.create( {
            document: root.document,
            fetch: root.fetch.bind( root ),
            base: node ? node.getAttribute( 'data-base' ) : '/'
        } );
        root.expworkflowList.init( {
            document: root.document,
            api: api,
            reload: function () { root.location.reload(); }
        } );
    }
    if ( root.document.readyState === 'loading' ) {
        root.document.addEventListener( 'DOMContentLoaded', start );
    } else {
        start();
    }
}( window ) );
