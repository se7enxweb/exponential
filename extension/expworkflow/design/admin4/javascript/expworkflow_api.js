/* Server calls of the workflow designer over ezjscore/call. document and fetch are passed in. No DOM writes. */
( function ( root ) {
    'use strict';

    function create( options ) {
        var doc = options.document, fetchFn = options.fetch;
        /* English fallbacks; the pages hand in their translated texts. D:fix-workflow-editor-usability/7 */
        var texts = { http: null, invalid: 'Invalid JSON answer', network: null };

        function setLabels( given ) {
            [ 'http', 'invalid', 'network' ].forEach( function ( k ) {
                if ( given && typeof given[k] === 'string' && given[k] !== '' ) { texts[k] = given[k]; }
            } );
        }

        function httpText( status ) {
            return texts.http !== null ? texts.http.replace( '%s', String( status ) ) : 'HTTP ' + status;
        }

        function networkText( e ) {
            return texts.network !== null ? texts.network : ( e && e.message ? e.message : e );
        }

        function token() {
            var node = doc.getElementById( 'ezxform_token_js' );
            if ( node ) {
                return node.getAttribute( 'title' ) || '';
            }
            var input = doc.querySelector( 'input[name="ezxform_token"]' );
            return input ? input.value : '';
        }

        function base() {
            var b = String( options.base || '/' );
            return b.charAt( b.length - 1 ) === '/' ? b : b + '/';
        }

        function failure( text ) {
            return { ok: false, findings: [], error: String( text ) };
        }

        function post( fn, args ) {
            return call( 'expworkflow::' + fn, args );
        }

        /* Any ezjscore server function by its full name (class::function), e.g. ezjsc::search. */
        function call( name, args ) {
            var tok = token(), parts = [], key;
            parts.push( 'ezjscServer_function_arguments=' + encodeURIComponent( name ) );
            parts.push( 'ezxform_token=' + encodeURIComponent( tok ) );
            args = args || {};
            for ( key in args ) {
                if ( args[key] === undefined || args[key] === null ) {
                    continue;
                }
                var v = typeof args[key] === 'object' ? JSON.stringify( args[key] ) : String( args[key] );
                parts.push( encodeURIComponent( key ) + '=' + encodeURIComponent( v ) );
            }
            var request;
            try {
                request = fetchFn( base() + 'ezjscore/call', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': tok
                    },
                    body: parts.join( '&' )
                } );
            } catch ( e ) {
                return Promise.resolve( failure( networkText( e ) ) );
            }
            return Promise.resolve( request ).then( function ( response ) {
                return response.text().then( function ( text ) {
                    if ( !response.ok ) {
                        return failure( httpText( response.status ) );
                    }
                    var data;
                    try {
                        data = JSON.parse( text );
                    } catch ( e ) {
                        return failure( texts.invalid );
                    }
                    if ( !data || typeof data !== 'object' ) {
                        return failure( texts.invalid );
                    }
                    // ezjscore/call wraps every result as { error_text, content }.
                    if ( 'content' in data || 'error_text' in data ) {
                        if ( data.content && typeof data.content === 'object' ) {
                            data = data.content;
                        } else {
                            return failure( data.error_text || texts.invalid );
                        }
                    }
                    if ( !Array.isArray( data.findings ) ) {
                        data.findings = [];
                    }
                    return data;
                } );
            } ).catch( function ( e ) {
                return failure( networkText( e ) );
            } );
        }

        return { post: post, call: call, token: token, setLabels: setLabels };
    }

    var api = { create: create };
    if ( typeof module !== 'undefined' && module.exports ) {
        module.exports = api;
    } else {
        root.expworkflowApi = api;
    }
}( typeof window !== 'undefined' ? window : this ) );
