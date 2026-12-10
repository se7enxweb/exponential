/* Workflow tab of the content view: fire, start and cancel through expworkflow_api.js, plus a read-only mini graph per instance.
   Cancel asks in the page (no browser dialog) for a confirmation and a comment. Texts via textContent only. D:add-workflow-admin-ui/7 */
( function ( root ) {
    'use strict';

    var DEFAULT_LABELS = {
        done_fire: 'Transition fired.',
        done_start: 'Workflow started.',
        done_reviewers: 'Reviewers chosen.',
        done_comment: 'Comment added.',
        comment_empty: 'The comment is empty.',
        error: 'The action failed.',
        comment_required: 'This transition needs a comment.',
        done_cancel: 'Workflow cancelled.',
        cancel_confirm: 'Cancel this workflow? The version becomes a draft again.',
        cancel_comment: 'Comment',
        cancel_yes: 'Cancel workflow',
        cancel_no: 'Keep running',
        reload: 'Reload',
        reviewers_too_few: 'Choose at least %s reviewers.',
        reviewers_too_many: 'Choose at most %s reviewers.',
        reviewers_invalid: 'Not a user ID: %s. Enter user IDs separated by commas.',
        error_http: 'The server answered with HTTP %s.',
        error_invalid_answer: 'The server answer could not be read.',
        error_network: 'The server could not be reached.'
    };

    /* The message of an action is kept in sessionStorage across the reload that follows it. D:fix-workflow-editor-usability/8 */
    var STORE_KEY = 'expwf-tab-result';

    function init( options ) {
        var doc = options.document, api = options.api;
        var reload = options.reload || function () {};
        var storage = options.storage || null;
        var result = doc.getElementById( 'expwf-tab-result' );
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

        function t( key ) {
            return labels[key] !== undefined ? labels[key] : DEFAULT_LABELS[key];
        }

        function show( text ) {
            if ( !result ) {
                return;
            }
            result.textContent = '';
            var line = doc.createElement( 'p' );
            line.textContent = text;
            result.appendChild( line );
        }

        if ( api && typeof api.setLabels === 'function' ) {
            api.setLabels( { http: t( 'error_http' ), invalid: t( 'error_invalid_answer' ), network: t( 'error_network' ) } );
        }

        function keep( text ) {
            try {
                if ( storage ) {
                    storage.setItem( STORE_KEY, text );
                }
            } catch ( e ) {
                // a blocked storage only loses the message
            }
        }

        function kept() {
            try {
                var text = storage ? storage.getItem( STORE_KEY ) : null;
                if ( text ) {
                    storage.removeItem( STORE_KEY );
                }
                return text;
            } catch ( e ) {
                return null;
            }
        }

        /* A failure names the reason and offers a reload: the card or tab may show an outdated stage. */
        function showFailure( text ) {
            show( text );
            if ( !result ) {
                return;
            }
            var again = el( 'button', 'a4-btn a4-btn-small', t( 'reload' ) );
            again.setAttribute( 'type', 'button' );
            again.addEventListener( 'click', function () { reload(); } );
            result.appendChild( again );
        }

        /* The instance box, draft card or board card a button belongs to. */
        function holderOf( button ) {
            return button && button.closest ? button.closest( '[data-expwf-card], .expwf-instance, .expwf-draft' ) : null;
        }

        function isBusy( button ) {
            var holder = holderOf( button );
            return !!holder && typeof holder.getAttribute === 'function' && holder.getAttribute( 'aria-busy' ) === 'true';
        }

        /* All action buttons of the instance wait for the answer; unlock() enables only those that were enabled. */
        function lock( button ) {
            var holder = holderOf( button ), buttons = [], was;
            if ( holder && holder.querySelectorAll ) {
                buttons = Array.prototype.slice.call( holder.querySelectorAll( '[data-expwf-action]' ) );
            }
            if ( buttons.indexOf( button ) === -1 ) {
                buttons.push( button );
            }
            was = buttons.filter( function ( b ) { return !b.disabled; } );
            buttons.forEach( function ( b ) { b.disabled = true; } );
            if ( holder && holder.setAttribute ) {
                holder.setAttribute( 'aria-busy', 'true' );
            }
            return function () {
                was.forEach( function ( b ) { b.disabled = false; } );
                if ( holder && holder.removeAttribute ) {
                    holder.removeAttribute( 'aria-busy' );
                }
            };
        }

        function commentOf( button ) {
            var box = button.closest ? button.closest( '.expwf-instance' ) : null;
            var input = box ? box.querySelector( 'input[data-expwf-comment]' ) : null;
            return input ? String( input.value ).trim() : '';
        }

        function send( button, fn, args, done ) {
            var unlock = lock( button );
            return api.post( fn, args ).then( function ( answer ) {
                if ( answer && answer.ok ) {
                    keep( done );
                    show( done );
                    reload();
                    return;
                }
                unlock();
                showFailure( answer && answer.error ? t( 'error' ) + ' ' + answer.error : t( 'error' ) );
            } );
        }

        function el( tag, cls, text ) {
            var e = doc.createElement( tag );
            if ( cls ) {
                String( cls ).split( /\s+/ ).forEach( function ( c ) { if ( c ) { e.classList.add( c ); } } );
            }
            if ( text !== undefined ) {
                e.textContent = text;
            }
            return e;
        }

        /* The in-page confirmation of a cancel: text, comment field, confirm and keep buttons. One per instance box. */
        var cancelSerial = 0;
        function openCancel( button ) {
            var holder = button.closest ? button.closest( '.expwf-cancel' ) : null;
            if ( !holder ) {
                return;
            }
            var i;
            for ( i = 0; i < holder.children.length; i++ ) {
                if ( holder.children[i].classList && holder.children[i].classList.contains( 'expwf-dialog' ) ) {
                    return;
                }
            }
            var dialog = el( 'div', 'expwf-dialog' ), question = el( 'p', 'expwf-dialog-text', t( 'cancel_confirm' ) ), field = el( 'input', 'a4-input' ), label = el( 'label', 'a4-label', t( 'cancel_comment' ) );
            var yes = el( 'button', 'a4-btn a4-btn-danger', t( 'cancel_yes' ) ), no = el( 'button', 'a4-btn', t( 'cancel_no' ) );
            cancelSerial++;
            dialog.setAttribute( 'role', 'alertdialog' );
            question.id = 'expwf-cancel-text-' + cancelSerial;
            dialog.setAttribute( 'aria-labelledby', question.id );
            dialog.setAttribute( 'aria-describedby', question.id );
            field.type = 'text';
            field.id = 'expwf-cancel-comment-' + cancelSerial;
            label.htmlFor = field.id;
            yes.setAttribute( 'type', 'button' );
            no.setAttribute( 'type', 'button' );
            dialog.appendChild( question );
            dialog.appendChild( label );
            dialog.appendChild( field );
            dialog.appendChild( yes );
            dialog.appendChild( no );
            yes.addEventListener( 'click', function () {
                return send( yes, 'cancel', { instance: button.getAttribute( 'data-instance' ), comment: String( field.value ).trim() }, t( 'done_cancel' ) );
            } );
            function close() {
                if ( dialog.parentNode ) {
                    holder.removeChild( dialog );
                }
                if ( typeof button.focus === 'function' ) {
                    button.focus();
                }
            }
            no.addEventListener( 'click', close );
            dialog.addEventListener( 'keydown', function ( e ) {
                if ( e.key !== 'Escape' ) {
                    return;
                }
                e.preventDefault();
                if ( e.stopPropagation ) {
                    e.stopPropagation();
                }
                close();
            } );
            holder.appendChild( dialog );
            if ( field.focus ) {
                field.focus();
            }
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
            if ( isBusy( button ) ) {
                return;
            }
            var action = button.getAttribute( 'data-expwf-action' ), fn, args, done;

            if ( action === 'fire' ) {
                var comment = commentOf( button );
                if ( button.getAttribute( 'data-comment-mode' ) === 'required' && comment === '' ) {
                    show( labels.comment_required );
                    return;
                }
                fn = 'fire';
                args = { instance: button.getAttribute( 'data-instance' ), transition: button.getAttribute( 'data-transition' ),
                         comment: comment, stage: button.getAttribute( 'data-stage' ), seen: button.getAttribute( 'data-modified' ) };
                done = labels.done_fire;
            } else if ( action === 'comment' ) {
                var cbox = button.closest ? button.closest( '.expwf-comment' ) : null;
                var cinput = cbox ? cbox.querySelector( 'input[data-expwf-newcomment]' ) : null;
                var text = cinput ? String( cinput.value ).trim() : '';
                if ( text === '' ) {
                    show( labels.comment_empty );
                    return;
                }
                fn = 'comment';
                args = { instance: button.getAttribute( 'data-instance' ), stage: button.getAttribute( 'data-stage' ), comment: text };
                done = labels.done_comment;
            } else if ( action === 'start' ) {
                fn = 'start';
                args = { object: button.getAttribute( 'data-object' ), version: button.getAttribute( 'data-version' ) };
                done = labels.done_start;
            } else if ( action === 'cancel' ) {
                openCancel( button );
                return;
            } else if ( action === 'reviewers' ) {
                var box = button.closest ? button.closest( '.expwf-reviewers' ) : null;
                var group = box ? box.querySelector( '[data-expwf-reviewer-group]' ) : null;
                var ids;
                if ( group ) {
                    /* Ticked names: the number is checked here, the server checks again. D:fix-workflow-browser-findings/6 */
                    ids = Array.prototype.filter.call( group.querySelectorAll( 'input[data-expwf-reviewer]' ), function ( c ) { return c.checked; } )
                        .map( function ( c ) { return parseInt( c.getAttribute( 'data-expwf-reviewer' ), 10 ); } );
                    var min = parseInt( group.getAttribute( 'data-min' ), 10 ) || 0, max = parseInt( group.getAttribute( 'data-max' ), 10 ) || 0;
                    if ( ids.length < min ) {
                        show( t( 'reviewers_too_few' ).replace( '%s', function () { return String( min ); } ) );
                        return;
                    }
                    if ( max > 0 && ids.length > max ) {
                        show( t( 'reviewers_too_many' ).replace( '%s', function () { return String( max ); } ) );
                        return;
                    }
                } else {
                    var field = box ? box.querySelector( 'input[data-expwf-reviewers]' ) : null;
                    /* Only user ids: a name or "12a" is refused, not dropped. D:fix-workflow-editor-usability/10 */
                    var tokens = String( field ? field.value : '' ).split( /[\s,]+/ ).filter( function ( v ) { return v !== ''; } );
                    var wrong = tokens.filter( function ( v ) { return !/^[1-9][0-9]*$/.test( v ); } );
                    if ( wrong.length ) {
                        show( t( 'reviewers_invalid' ).replace( '%s', function () { return wrong[0]; } ) );
                        return;
                    }
                    ids = tokens.map( function ( v ) { return parseInt( v, 10 ); } );
                }
                fn = 'chooseReviewers';
                args = { object: button.getAttribute( 'data-object' ), version: button.getAttribute( 'data-version' ), reviewers: ids };
                done = labels.done_reviewers;
            } else {
                return;
            }

            return send( button, fn, args, done );
        }

        var before = kept();
        if ( before ) {
            show( before );
        }
        doc.addEventListener( 'click', onClick );
        initGraphs( options );
        return { onClick: onClick, labels: labels };
    }

    /* One read-only graph per instance through the canvas module; a missing library or a bad definition leaves the
       box empty. D:migrate-workflow-canvas-to-x6/10 */
    function initGraphs( options ) {
        var doc = options.document, boxes = doc.querySelectorAll ? doc.querySelectorAll( '.expwf-instance' ) : [], i;

        for ( i = 0; i < boxes.length; i++ ) {
            try {
                drawGraph( doc, boxes[i], options );
            } catch ( e ) {
                // show nothing
            }
        }
    }

    function drawGraph( doc, box, options ) {
        var el = box.querySelector( '.expwf-minigraph' );
        var raw = el ? el.getAttribute( 'data-definition' ) : null;
        var canvasModule = options.canvasModule || root.expworkflowCanvas, convert = options.convert;
        if ( !el || !raw || !options.X6 || !canvasModule || !convert ) {
            return;
        }
        var graph = convert.toGraph( JSON.parse( raw ) ), current = box.getAttribute( 'data-stage' );
        var cv = canvasModule.create( { X6: options.X6, document: doc, window: options.window, container: el, readOnly: true } );

        graph.nodes.forEach( function ( n ) {
            var holder = doc.createElement( 'div' ), label = doc.createElement( 'span' );
            holder.setAttribute( 'class', 'expwf-stage-holder expwf-tab-stage' );
            label.textContent = String( n.stage.name || n.stage.id );
            holder.appendChild( label );
            cv.addStage( n.key, holder, n.x, n.y, n.stage.transitions.length );
        } );
        graph.edges.forEach( function ( e ) { cv.connect( e.from, e.index, e.to ); } );
        graph.nodes.forEach( function ( n ) {
            if ( n.stage.id === current ) { cv.markStage( n.key, 'expwf-current-stage', true ); }
        } );
        fitWhenShown( el, cv, options.window || root );
    }

    /* A hidden tab gives the box no size, and fitting then collapses the graph. Fit once, when the box has a size. */
    function fitWhenShown( el, cv, win ) {
        if ( el.offsetWidth > 0 ) {
            cv.fit();
            return;
        }
        if ( typeof win.ResizeObserver !== 'function' ) {
            cv.fit();
            return;
        }
        var watcher = new win.ResizeObserver( function () {
            if ( el.offsetWidth > 0 ) {
                watcher.disconnect();
                cv.fit();
            }
        } );
        watcher.observe( el );
    }

    var tab = { init: init };
    if ( typeof module !== 'undefined' && module.exports ) {
        module.exports = tab;
    } else {
        root.expworkflowTab = tab;
    }
}( typeof window !== 'undefined' ? window : this ) );
