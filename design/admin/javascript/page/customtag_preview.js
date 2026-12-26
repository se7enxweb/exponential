/*
 * Setup > Custom tags, one tag (customtag/tag): the live preview. The form posts the attribute values and the text to
 * the light frame (that is all it does without scripts); here every change, a moment after the last keystroke, sends
 * it to both frames, light and dark, and the design select changes the siteaccess of both. Vanilla JavaScript, a file
 * of its own so the page runs under a Content Security Policy without 'unsafe-inline'.
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md ("Live preview")
 */
(function () {
    var form = document.getElementById( 'exp-customtag-preview-form' );
    if ( !form || !window.HTMLFormElement ) return;
    var base = form.getAttribute( 'data-base' );
    var light = form.getAttribute( 'data-light-action' );
    var dark = form.getAttribute( 'data-dark-action' );
    var timer = null;

    function addresses()
    {
        var select = form.querySelector( '[data-customtag-siteaccess]' );
        if ( !select || !base ) return [ light, dark ];
        var sa = '/(siteaccess)/' + encodeURIComponent( select.value );
        return [ base + sa + '/(theme)/light', base + sa + '/(theme)/dark' ];
    }

    function send()
    {
        var to = addresses();
        var keep = { action: form.getAttribute( 'action' ), target: form.getAttribute( 'target' ) };
        form.setAttribute( 'action', to[0] );
        form.setAttribute( 'target', 'exp-customtag-preview-light' );
        HTMLFormElement.prototype.submit.call( form );
        form.setAttribute( 'action', to[1] );
        form.setAttribute( 'target', 'exp-customtag-preview-dark' );
        HTMLFormElement.prototype.submit.call( form );
        form.setAttribute( 'action', keep.action );
        form.setAttribute( 'target', keep.target );
    }

    function later()
    {
        if ( timer ) window.clearTimeout( timer );
        timer = window.setTimeout( send, 400 );
    }

    form.addEventListener( 'submit', function ( event ) {
        event.preventDefault();
        if ( timer ) window.clearTimeout( timer );
        send();
    } );
    form.addEventListener( 'input', later );
    form.addEventListener( 'change', later );
})();
