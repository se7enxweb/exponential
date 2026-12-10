/* List page of the workflow designer: duplicate, archive and move through expworkflow_api.js. document, api and reload are passed in. Texts are written with textContent only. */
( function ( root ) {
    'use strict';

    var DEFAULT_LABELS = {
        duplicated: 'Workflow duplicated.',
        archived: 'Workflow archived.',
        moved: 'Running instances moved.',
        refused: 'Refused instances:',
        error: 'The action failed.',
        identifier_required: 'Enter an identifier for the copy.'
    };

    function init( options ) {
        var doc = options.document, api = options.api;
        var reload = options.reload || function () {};
        var result = doc.getElementById( 'expwf-list-result' );
        var labels = {}, key, raw;

        for ( key in DEFAULT_LABELS ) {
            labels[key] = DEFAULT_LABELS[key];
        }
        raw = result && result.getAttribute ? result.getAttribute( 'data-labels' ) : null;
        if ( raw ) {
            try {
                var given = JSON.parse( raw );
                for ( key in given ) {
                    labels[key] = String( given[key] );
                }
            } catch ( e ) {
                // keep the defaults
            }
        }

        function show( text, refused ) {
            if ( !result ) {
                return;
            }
            result.textContent = '';
            var line = doc.createElement( 'p' );
            line.textContent = text;
            result.appendChild( line );
            if ( refused && refused.length ) {
                var list = doc.createElement( 'ul' ), i, item, entry;
                for ( i = 0; i < refused.length; i++ ) {
                    entry = refused[i];
                    item = doc.createElement( 'li' );
                    item.textContent = typeof entry === 'object' && entry !== null
                        ? String( entry.id !== undefined ? entry.id : '' ) + ( entry.stage ? ' (' + entry.stage + ')' : '' )
                        : String( entry );
                    list.appendChild( item );
                }
                result.appendChild( list );
            }
        }

        function newIdentifier( button ) {
            var row = button.closest ? button.closest( 'tr' ) : null;
            var input = row ? row.querySelector( 'input[data-expwf-new-identifier]' ) : null;
            return input ? String( input.value ).trim() : '';
        }

        function onClick( event ) {
            var target = event.target;
            var button = target && target.closest ? target.closest( '[data-expwf-action]' ) : null;
            if ( !button ) {
                return;
            }
            if ( event.preventDefault ) {
                event.preventDefault();
            }
            var action = button.getAttribute( 'data-expwf-action' );
            var identifier = button.getAttribute( 'data-identifier' );
            var args = { identifier: identifier }, fn, done;

            if ( action === 'duplicate' ) {
                var fresh = newIdentifier( button );
                if ( fresh === '' ) {
                    show( labels.identifier_required );
                    return;
                }
                args.new_identifier = fresh;
                fn = 'duplicate';
                done = labels.duplicated;
            } else if ( action === 'archive' ) {
                fn = 'archive';
                done = labels.archived;
            } else if ( action === 'move' ) {
                args.to = button.getAttribute( 'data-version' );
                fn = 'move';
                done = labels.moved;
            } else {
                return;
            }

            button.disabled = true;
            return api.post( fn, args ).then( function ( answer ) {
                button.disabled = false;
                if ( answer && answer.ok ) {
                    show( done );
                    reload();
                    return;
                }
                var text = answer && answer.error ? labels.error + ' ' + answer.error : labels.error;
                show( text, answer && answer.refused );
            } );
        }

        doc.addEventListener( 'click', onClick );
        return { onClick: onClick, labels: labels };
    }

    var list = { init: init };
    if ( typeof module !== 'undefined' && module.exports ) {
        module.exports = list;
    } else {
        root.expworkflowList = list;
    }
}( typeof window !== 'undefined' ? window : this ) );
