/* Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved. */
/* The editorial dashboard as a board: collapsible columns, a scroll hint when the stages do not fit, and drag and drop
   of a card onto another column. A drop fires only when exactly one transition the viewer may fire leads there; it
   then clicks that transition's button, so firing runs through expworkflow_tab.js like a click would. The buttons stay
   the keyboard way. Texts via textContent only, no style attributes. */
( function ( root ) {
    'use strict';

    var DEFAULT_LABELS = {
        drop_none: 'No transition you may fire leads to this stage.',
        drop_many: 'Several transitions lead to this stage: use the buttons on the card.',
        drop_comment: 'This transition needs a comment: fire it from the Workflow tab.',
        drop_busy: 'This card is being processed; wait for the answer.',
        collapse: 'Collapse column',
        expand: 'Expand column'
    };

    var STORE_PREFIX = 'expwf-board-collapsed:';

    /**
     * What a drop of a card on a stage does.
     * @param {Array} moves {id, to, comment} per transition the viewer may fire
     * @return {{ok: boolean, transition: string, reason: string}} reason: same, none, many, comment
     */
    function dropDecision( moves, from, to ) {
        if ( String( to ) === String( from ) ) {
            return { ok: false, transition: '', reason: 'same' };
        }
        var hits = ( moves || [] ).filter( function ( m ) { return m && String( m.to ) === String( to ); } );
        if ( hits.length === 0 ) {
            return { ok: false, transition: '', reason: 'none' };
        }
        if ( hits.length > 1 ) {
            return { ok: false, transition: '', reason: 'many' };
        }
        if ( hits[0].comment ) {
            return { ok: false, transition: String( hits[0].id ), reason: 'comment' };
        }
        return { ok: true, transition: String( hits[0].id ), reason: '' };
    }

    function parseMoves( card ) {
        var raw = card && card.getAttribute ? card.getAttribute( 'data-expwf-moves' ) : null;
        if ( !raw ) {
            return [];
        }
        try {
            var list = JSON.parse( raw );
            return Array.isArray( list ) ? list : [];
        } catch ( e ) {
            return [];
        }
    }

    function each( list, fn ) {
        var i;
        for ( i = 0; list && i < list.length; i++ ) {
            fn( list[i], i );
        }
    }

    function init( options ) {
        var doc = options.document, win = options.window || null, storage = options.storage || null;
        var page = doc.querySelector ? doc.querySelector( '.expwf-dashboard' ) : null;
        var result = doc.getElementById ? doc.getElementById( 'expwf-tab-result' ) : null;
        var labels = {}, key, raw, drag = null;

        for ( key in DEFAULT_LABELS ) {
            labels[key] = DEFAULT_LABELS[key];
        }
        raw = page && page.getAttribute ? page.getAttribute( 'data-board-labels' ) : null;
        if ( raw ) {
            try {
                var given = JSON.parse( raw );
                for ( key in given ) {
                    if ( DEFAULT_LABELS[key] !== undefined ) {
                        labels[key] = String( given[key] );
                    }
                }
            } catch ( e ) {
                // keep the defaults
            }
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

        function remember( name, value ) {
            try {
                if ( storage ) {
                    if ( value ) {
                        storage.setItem( STORE_PREFIX + name, '1' );
                    } else {
                        storage.removeItem( STORE_PREFIX + name );
                    }
                }
            } catch ( e ) {
                // a blocked storage only forgets the state
            }
        }

        function remembered( name ) {
            try {
                return !!storage && storage.getItem( STORE_PREFIX + name ) === '1';
            } catch ( e ) {
                return false;
            }
        }

        function columnKey( column ) {
            var board = column.closest ? column.closest( '[data-expwf-board]' ) : null;
            return ( board ? board.getAttribute( 'data-expwf-board' ) : '' ) + ':' + column.getAttribute( 'data-stage' );
        }

        /* Collapsed: the column shrinks to a strip with its name and count; the toggle says what a click does. */
        function setCollapsed( column, collapsed ) {
            var toggle = column.querySelector( '[data-expwf-collapse]' );
            column.classList.toggle( 'expwf-collapsed', collapsed );
            if ( !toggle ) {
                return;
            }
            toggle.setAttribute( 'aria-expanded', collapsed ? 'false' : 'true' );
            toggle.setAttribute( 'title', collapsed ? labels.expand : labels.collapse );
            var icon = toggle.querySelector( '.a4-icon' ), text = toggle.querySelector( '.a4-sr-only' );
            if ( icon ) {
                icon.classList.toggle( 'a4-bi-arrows-collapse-vertical', !collapsed );
                icon.classList.toggle( 'a4-bi-arrows-expand-vertical', collapsed );
            }
            if ( text ) {
                text.textContent = collapsed ? labels.expand : labels.collapse;
            }
        }

        /* The scroll hint and the edge shades: shown only while stages lie outside the visible part of the board. */
        function updateScroll( scroller ) {
            var frame = scroller.closest ? scroller.closest( '.expwf-board' ) : null;
            if ( !frame ) {
                return;
            }
            var width = scroller.scrollWidth, visible = scroller.clientWidth, left = scroller.scrollLeft;
            var overflow = width > visible + 1;
            frame.classList.toggle( 'expwf-more-left', overflow && left > 1 );
            frame.classList.toggle( 'expwf-more-right', overflow && left + visible < width - 1 );
            var hint = frame.querySelector( '.expwf-scroll-hint' );
            if ( hint ) {
                hint.hidden = !overflow;
            }
        }

        var scrollers = doc.querySelectorAll ? doc.querySelectorAll( '.expwf-columns' ) : [];
        function updateAll() {
            each( scrollers, updateScroll );
        }

        each( doc.querySelectorAll ? doc.querySelectorAll( '.expwf-column[data-stage]' ) : [], function ( column ) {
            if ( remembered( columnKey( column ) ) ) {
                setCollapsed( column, true );
            }
        } );
        each( scrollers, function ( scroller ) {
            scroller.addEventListener( 'scroll', function () { updateScroll( scroller ); } );
        } );
        if ( win && win.addEventListener ) {
            win.addEventListener( 'resize', updateAll );
        }
        updateAll();

        function onClick( event ) {
            var target = event.target;
            var toggle = target && target.closest ? target.closest( '[data-expwf-collapse]' ) : null;
            if ( !toggle ) {
                return;
            }
            var column = toggle.closest( '.expwf-column' );
            if ( !column ) {
                return;
            }
            var collapsed = !column.classList.contains( 'expwf-collapsed' );
            setCollapsed( column, collapsed );
            remember( columnKey( column ), collapsed );
            updateAll();
        }

        function boardOf( el ) {
            return el && el.closest ? el.closest( '[data-expwf-board]' ) : null;
        }

        function clearDrag() {
            if ( !drag ) {
                return;
            }
            drag.card.classList.remove( 'expwf-dragging' );
            drag.board.classList.remove( 'expwf-drag-active' );
            each( drag.board.querySelectorAll( '.expwf-column' ), function ( c ) {
                c.classList.remove( 'expwf-drop-ok', 'expwf-drop-no', 'expwf-drop-over' );
            } );
            drag = null;
        }

        function onDragStart( event ) {
            var card = event.target && event.target.closest ? event.target.closest( '[data-expwf-card]' ) : null;
            if ( !card ) {
                return;
            }
            var board = boardOf( card ), moves = parseMoves( card ), from = card.getAttribute( 'data-stage' );
            if ( !board ) {
                return;
            }
            drag = { card: card, board: board, moves: moves, from: from };
            if ( event.dataTransfer ) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData( 'text/plain', card.getAttribute( 'data-expwf-card' ) || '' );
            }
            card.classList.add( 'expwf-dragging' );
            board.classList.add( 'expwf-drag-active' );
            each( board.querySelectorAll( '.expwf-column' ), function ( c ) {
                var stage = c.getAttribute( 'data-stage' );
                if ( stage === from ) {
                    return;
                }
                c.classList.add( dropDecision( moves, from, stage ).ok ? 'expwf-drop-ok' : 'expwf-drop-no' );
            } );
        }

        function targetColumn( event ) {
            var column = event.target && event.target.closest ? event.target.closest( '.expwf-column' ) : null;
            return column && drag && boardOf( column ) === drag.board ? column : null;
        }

        /* Every other column of the board takes the drop, so a refused drop can say why: dropEffect 'none' would make
           the browser swallow the drop. The red column shows the refusal. D:fix-workflow-designer-followups/1 */
        function onDragOver( event ) {
            var column = targetColumn( event );
            if ( !column || column.getAttribute( 'data-stage' ) === drag.from ) {
                return;
            }
            event.preventDefault();
            if ( event.dataTransfer ) {
                event.dataTransfer.dropEffect = 'move';
            }
            each( drag.board.querySelectorAll( '.expwf-drop-over' ), function ( c ) {
                if ( c !== column ) {
                    c.classList.remove( 'expwf-drop-over' );
                }
            } );
            column.classList.add( 'expwf-drop-over' );
        }

        function onDrop( event ) {
            var column = targetColumn( event );
            if ( !column ) {
                clearDrag();
                return;
            }
            event.preventDefault();
            var card = drag.card;
            var decision = dropDecision( drag.moves, drag.from, column.getAttribute( 'data-stage' ) );
            clearDrag();
            if ( decision.reason === 'same' ) {
                return;
            }
            /* The tab script marks a card whose request runs; its buttons are disabled for that time. D:fix-workflow-editor-usability/9 */
            if ( card.getAttribute( 'aria-busy' ) === 'true' ) {
                show( labels.drop_busy );
                return;
            }
            if ( !decision.ok ) {
                show( decision.reason === 'many' ? labels.drop_many : ( decision.reason === 'comment' ? labels.drop_comment : labels.drop_none ) );
                return;
            }
            var fired = false;
            each( card.querySelectorAll( '[data-expwf-action="fire"]' ), function ( button ) {
                if ( !fired && button.getAttribute( 'data-transition' ) === decision.transition && !button.disabled ) {
                    fired = true;
                    button.click();
                }
            } );
            if ( !fired ) {
                show( labels.drop_none );
            }
        }

        /* A text field in a draggable card: no drag while it has the focus, so the mouse selects text. D:fix-workflow-editor-usability/9 */
        function textFieldCard( event ) {
            var target = event.target, tag = target && target.tagName ? String( target.tagName ).toLowerCase() : '';
            if ( tag !== 'input' && tag !== 'textarea' ) {
                return null;
            }
            return target.closest ? target.closest( '[data-expwf-card]' ) : null;
        }

        function onFocusIn( event ) {
            var card = textFieldCard( event );
            if ( card && card.getAttribute( 'draggable' ) === 'true' ) {
                card.setAttribute( 'draggable', 'false' );
                card.setAttribute( 'data-expwf-draggable', '1' );
            }
        }

        function onFocusOut( event ) {
            var card = textFieldCard( event );
            if ( card && card.getAttribute( 'data-expwf-draggable' ) === '1' ) {
                card.setAttribute( 'draggable', 'true' );
                card.removeAttribute( 'data-expwf-draggable' );
            }
        }

        doc.addEventListener( 'click', onClick );
        doc.addEventListener( 'focusin', onFocusIn );
        doc.addEventListener( 'focusout', onFocusOut );
        doc.addEventListener( 'dragstart', onDragStart );
        doc.addEventListener( 'dragover', onDragOver );
        doc.addEventListener( 'drop', onDrop );
        doc.addEventListener( 'dragend', clearDrag );
        return { labels: labels, onClick: onClick, onDragStart: onDragStart, onDragOver: onDragOver, onDrop: onDrop, onDragEnd: clearDrag,
                 update: updateAll };
    }

    var board = { init: init, dropDecision: dropDecision };
    if ( typeof module !== 'undefined' && module.exports ) {
        module.exports = board;
    } else {
        root.expworkflowBoard = board;
    }
}( typeof window !== 'undefined' ? window : this ) );
