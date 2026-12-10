/* The print layout's bar (templates/print_pagelayout.tpl): shows the Print button, which is hidden without
   JavaScript (the browser's own print works the same), and prints the page when it is pressed. */
( function () {
    'use strict';
    function init() {
        var button = document.querySelector( '[data-exp-print]' );
        if ( !button || typeof window.print !== 'function' ) return;
        button.hidden = false;
        button.addEventListener( 'click', function () { window.print(); } );
    }
    // the script is loaded in the head, before the bar exists
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', init );
    else init();
} )();
