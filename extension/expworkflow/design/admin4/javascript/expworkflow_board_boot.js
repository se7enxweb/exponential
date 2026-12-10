/* Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved. */
/* Starts the board behaviour of the editorial dashboard (expworkflow_board.js). */
( function ( root ) {
    'use strict';
    /* Scripts load in the head: wait for the page. */
    function start() {
        var storage = null;
        try {
            storage = root.localStorage;
        } catch ( e ) {
            // blocked storage: columns start expanded
        }
        root.expworkflowBoard.init( { document: root.document, window: root, storage: storage } );
    }
    if ( root.document.readyState === 'loading' ) {
        root.document.addEventListener( 'DOMContentLoaded', start );
    } else {
        start();
    }
}( window ) );
