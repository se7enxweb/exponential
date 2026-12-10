/* The only module that calls AntV X6: stage nodes with one output port per transition, edges, labels.
   Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved. */
( function ( root ) {
    'use strict';

    var SHAPE = 'expwf-stage', BOX_WIDTH = 220, PORT_PITCH = 28, PORT_PAD = 16, LABEL_SHIFT = 14, PAIR_GAP = 13;
    var LONG_PRESS_MS = 500, LONG_PRESS_SLOP = 8, ZOOM_MIN = 0.2, ZOOM_MAX = 2;
    var registered = [], boxes = {}, canvasCount = 0;

    /* A label of more than LABEL_MAX characters is cut to LABEL_MAX - 1 plus an ellipsis; the panel keeps the name. D:fix-workflow-browser-findings/1 */
    var LABEL_MAX = 22;
    function labelText( text ) {
        text = String( text );
        return text.length > LABEL_MAX ? text.slice( 0, LABEL_MAX - 1 ) + '\u2026' : text;
    }

    /* Both labels of an opposite pair get the same signed offset: each is perpendicular to its own edge direction,
       so they land on opposite sides. D:migrate-workflow-canvas-to-x6/13 */
    function labelOffset( hasReverse ) {
        return hasReverse ? LABEL_SHIFT : 0;
    }

    /* Zoom of a two-finger gesture from the ratio of the finger distances, clamped. D:migrate-workflow-canvas-to-x6/9 */
    function pinchZoom( startDistance, distance, startZoom, min, max ) {
        var lo = min === undefined ? ZOOM_MIN : min, hi = max === undefined ? ZOOM_MAX : max, z;
        if ( !( startDistance > 0 ) || !( distance > 0 ) ) { return startZoom; }
        z = startZoom * distance / startDistance;
        return Math.min( hi, Math.max( lo, z ) );
    }

    /* 24 px targets on touch screens, 12 px otherwise. D:migrate-workflow-canvas-to-x6/9 */
    function portRadius( coarse ) {
        return coarse ? 12 : 6;
    }

    /* Only an output port of one stage onto the input port of another stage. D:migrate-workflow-canvas-to-x6/5 */
    function canConnect( a ) {
        var s = a.sourceCell || ( a.sourceView && a.sourceView.cell ), t = a.targetCell || ( a.targetView && a.targetView.cell );
        if ( !a.sourcePort || a.sourcePort === 'in' || a.targetPort !== 'in' ) { return false; }
        return !!s && !!t && s.id !== t.id;
    }

    /* The shape is registered once per X6; the box is owned by the editor and never rebuilt. D:migrate-workflow-canvas-to-x6/7 */
    function registerShape( X6, coarse ) {
        var name = coarse ? SHAPE + '-touch' : SHAPE, r = portRadius( coarse );
        if ( registered.some( function ( x ) { return x.X6 === X6 && x.name === name; } ) ) { return name; }
        registered.push( { X6: X6, name: name } );
        X6.Shape.HTML.register( {
            shape: name, width: BOX_WIDTH, height: PORT_PITCH + PORT_PAD,
            html: function ( cell ) { return boxes[cell.id]; },
            ports: {
                groups: {
                    in: { position: 'left', attrs: { circle: { r: r, magnet: 'passive', class: 'expwf-port expwf-port-in' } } },
                    out: { position: 'right', attrs: { circle: { r: r, magnet: true, class: 'expwf-port expwf-port-out' } } }
                },
                items: [ { id: 'in', group: 'in' } ]
            }
        } );
        return name;
    }

    /* The minimap draws each stage as an empty box. A stage box is one element with one parent: the minimap's own
       HTML view would take it out of the canvas and leave every stage there blank. */
    function minimapOptions( X6 ) {
        var Html = X6.NodeView && X6.NodeView.registry && X6.NodeView.registry.get( 'html-view' );
        if ( !Html || typeof Reflect === 'undefined' ) { return {}; }
        function MinimapStageView() { return Reflect.construct( Html, arguments, MinimapStageView ); }
        MinimapStageView.prototype = Object.create( Html.prototype, { constructor: { value: MinimapStageView, writable: true, configurable: true } } );
        Object.setPrototypeOf( MinimapStageView, Html );
        MinimapStageView.prototype.renderHTMLComponent = function () {
            var fo = this.selectors && this.selectors.foContent, box;
            if ( !fo ) { return; }
            fo.textContent = '';
            box = fo.ownerDocument.createElement( 'div' );
            box.className = 'expwf-minimap-stage';
            fo.appendChild( box );
        };
        return { createCellView: function ( cell ) { return cell.isNode() ? MinimapStageView : undefined; } };
    }

    function create( options ) {
        var X6 = options.X6, cb = options, readOnly = !!options.readOnly;
        var prefix = 'c' + ( ++canvasCount ) + 'n', nodes = {}, byCell = {}, portCounter = 0, graph;
        var win = options.window || {}, coarse = !!( win.matchMedia && win.matchMedia( '(pointer: coarse)' ).matches );
        var shape = registerShape( X6, coarse );
        var setTimer = options.setTimeout || function ( f, ms ) { return setTimeout( f, ms ); };
        var clearTimer = options.clearTimeout || function ( t ) { clearTimeout( t ); };
        /* A box measured before it has layout (the first stage on load) is measured again when its content changes size. */
        var watched = {}, observer = typeof win.ResizeObserver === 'function' ? new win.ResizeObserver( function ( entries ) {
            entries.forEach( function ( entry ) {
                if ( entry.target === options.container ) { Object.keys( nodes ).forEach( resize ); return; }
                Object.keys( watched ).forEach( function ( key ) { if ( watched[key] === entry.target ) { resize( key ); } } );
            } );
        } ) : null;
        /* A canvas drawn in a hidden tab measures 0 everywhere: it measures again once its container is shown. */
        if ( observer && options.container ) { observer.observe( options.container ); }

        function lineAttrs() {
            return { line: { class: 'expwf-edge', stroke: 'currentColor', strokeWidth: 2, targetMarker: { name: 'block', width: 10, height: 8 } } };
        }

        function sourceKey( e ) { return byCell[e.getSourceCellId()]; }

        function indexOf( e ) {
            var k = sourceKey( e );
            return k === undefined ? -1 : nodes[k].ports.indexOf( e.getSourcePortId() );
        }

        function edgeAt( key, index ) {
            var n = nodes[key], port = n && n.ports[index], found = null;
            if ( port === undefined ) { return null; }
            graph.getEdges().forEach( function ( e ) {
                if ( !found && sourceKey( e ) === key && e.getSourcePortId() === port ) { found = e; }
            } );
            return found;
        }

        /* Labels sit at the middle; a pair of opposite edges is pushed apart. */
        function midpoint( e ) {
            var v = graph.findViewByCell ? graph.findViewByCell( e ) : null, p = null;
            try { p = v && typeof v.getPointAtRatio === 'function' ? v.getPointAtRatio( 0.5 ) : null; } catch ( err ) { p = null; }
            return p && isFinite( p.y ) ? p : null;
        }

        /* Opposite edges: the perpendicular offset depends on each curve's direction at its middle, and two curved edges
           between the same stages put their labels 10 px apart (measured). With both midpoints known, the label of the
           higher one goes up and the other down, so they are at least 2 x PAIR_GAP apart. */
        function pairOffset( e, s, t, reverse ) {
            var a, b;
            if ( !reverse ) { return 0; }
            a = midpoint( e );
            b = midpoint( reverse );
            if ( !a || !b ) { return labelOffset( true ); }
            return { x: 0, y: a.y < b.y || ( a.y === b.y && String( s ) < String( t ) ) ? -PAIR_GAP : PAIR_GAP };
        }

        function refreshLabels() {
            var edges = graph.getEdges();
            edges.forEach( function ( e ) {
                var d = e.getData() || {}, s = sourceKey( e ), t = byCell[e.getTargetCellId()], reverse;
                if ( !d.text ) { e.setLabels( [] ); return; }
                reverse = edges.filter( function ( o ) { return o !== e && sourceKey( o ) === t && byCell[o.getTargetCellId()] === s; } )[0] || null;
                e.setLabels( [ {
                    position: { distance: 0.5, offset: pairOffset( e, s, t, reverse ) },
                    attrs: {
                        label: { text: labelText( d.text ), class: 'expwf-label-text expwf-by-' + d.by },
                        body: { class: 'expwf-label-body expwf-by-' + d.by, ref: 'label', refWidth: 16, refHeight: 6, refX: -8, refY: -3, rx: 9, ry: 9 }
                    }
                } ] );
            } );
        }

        function dropEdge( e ) { graph.removeCell( e ); }

        /* The stylesheet ships in expworkflow.css, not injected at runtime; panning is separate from interacting.
           D:migrate-workflow-canvas-to-x6/8, /10 */
        if ( X6.Config ) { X6.Config.autoInsertCSS = false; }
        graph = new X6.Graph( {
            container: options.container, autoResize: true, panning: true,
            interacting: readOnly ? false : true,
            connecting: {
                allowBlank: false, allowLoop: false, allowNode: false, allowMulti: true, snap: true, highlight: true,
                connector: { name: 'smooth' },
                createEdge: function () { return graph.createEdge( { attrs: lineAttrs(), connector: { name: 'smooth' } } ); },
                validateConnection: canConnect
            }
        } );

        /* One edge per transition: the port's earlier edge goes before the callback. D:migrate-workflow-canvas-to-x6/5 */
        graph.on( 'edge:connected', function ( a ) {
            var e = a.edge, key = sourceKey( e ), port = e.getSourcePortId(), target = byCell[e.getTargetCellId()], d, keep = e.getData() || {};
            if ( key === undefined || target === undefined ) { return; }
            graph.getEdges().slice().forEach( function ( o ) {
                if ( o !== e && sourceKey( o ) === key && o.getSourcePortId() === port ) {
                    d = o.getData() || {};
                    if ( keep.text === undefined && d.text !== undefined ) { keep = { text: d.text, by: d.by }; }
                    dropEdge( o );
                }
            } );
            e.setData( { node: key, port: port, text: keep.text, by: keep.by }, { overwrite: true } );
            refreshLabels();
            if ( cb.onConnect ) { cb.onConnect( key, nodes[key].ports.indexOf( port ), target ); }
        } );
        /* The overview is navigation, so a read-only version keeps it; the snapline only helps moving. D:migrate-workflow-canvas-to-x6/10 */
        if ( !readOnly && X6.Snapline ) { graph.use( new X6.Snapline( { enabled: true } ) ); }
        if ( options.overview && X6.MiniMap ) { graph.use( new X6.MiniMap( { container: options.overview, width: 180, height: 120, graphOptions: minimapOptions( X6 ) } ) ); }
        graph.on( 'scale', function ( a ) { if ( cb.onZoom ) { cb.onZoom( a.sx ); } } );
        graph.on( 'node:click', function ( a ) { if ( cb.onSelectStage ) { cb.onSelectStage( byCell[a.node.id] ); } } );
        graph.on( 'edge:click', function ( a ) {
            if ( cb.onSelectTransition ) { cb.onSelectTransition( sourceKey( a.edge ), indexOf( a.edge ) ); }
        } );
        graph.on( 'blank:click', function () { if ( cb.onBlank ) { cb.onBlank(); } } );
        graph.on( 'node:moved', function ( a ) {
            var p = a.node.getPosition();
            refreshLabels();
            if ( cb.onMoved ) { cb.onMoved( byCell[a.node.id], p.x, p.y ); }
        } );

        /* Touch: two fingers zoom around their midpoint and pause panning; one finger held on a cell is a long press,
           because iOS Safari sends no contextmenu. D:migrate-workflow-canvas-to-x6/9 */
        var pinch = null, press = null, pressFired = false;

        function cancelPress() {
            if ( press ) { clearTimer( press.timer ); press = null; }
        }

        function singleTouch( e ) {
            var src = e && ( e.originalEvent || e ), t = src && src.touches;
            return t && t.length === 1 ? { x: t[0].clientX, y: t[0].clientY } : null;
        }

        function longPress( payload ) {
            pressFired = true;
            if ( !readOnly && cb.onLongPress ) { cb.onLongPress( payload ); }
        }

        function armPress( e, payload ) {
            var at = singleTouch( e );
            pressFired = false;
            cancelPress();
            if ( readOnly || !at ) { return; }
            press = { x: at.x, y: at.y, timer: setTimer( function () { press = null; longPress( payload ); }, LONG_PRESS_MS ) };
        }

        function contextMenu( e, payload ) {
            if ( e && e.preventDefault ) { e.preventDefault(); }
            cancelPress();
            if ( !pressFired ) { longPress( payload ); }
        }

        function edgePayload( edge ) { return { transition: { stage: sourceKey( edge ), index: indexOf( edge ) } }; }

        graph.on( 'node:mousedown', function ( a ) { armPress( a.e, { stage: byCell[a.node.id] } ); } );
        graph.on( 'edge:mousedown', function ( a ) { armPress( a.e, edgePayload( a.edge ) ); } );
        graph.on( 'node:contextmenu', function ( a ) { contextMenu( a.e, { stage: byCell[a.node.id] } ); } );
        graph.on( 'edge:contextmenu', function ( a ) { contextMenu( a.e, edgePayload( a.edge ) ); } );

        function touchSpan( t ) {
            var dx = t[1].clientX - t[0].clientX, dy = t[1].clientY - t[0].clientY;
            return { distance: Math.sqrt( dx * dx + dy * dy ), x: ( t[0].clientX + t[1].clientX ) / 2, y: ( t[0].clientY + t[1].clientY ) / 2 };
        }

        function centerIn( x, y ) {
            var r = options.container.getBoundingClientRect ? options.container.getBoundingClientRect() : { left: 0, top: 0 };
            return { x: x - r.left, y: y - r.top };
        }

        function endPinch() {
            if ( !pinch ) { return; }
            pinch = null;
            if ( graph.enablePanning ) { graph.enablePanning(); }
        }

        function onTouchStart( e ) {
            var s;
            if ( e.touches.length === 2 ) {
                cancelPress();
                s = touchSpan( e.touches );
                if ( !pinch && graph.disablePanning ) { graph.disablePanning(); }
                pinch = { distance: s.distance, zoom: graph.zoom() };
                e.preventDefault();
            }
        }

        function onTouchMove( e ) {
            var s, from;
            if ( pinch && e.touches.length === 2 ) {
                s = touchSpan( e.touches );
                graph.zoomTo( pinchZoom( pinch.distance, s.distance, pinch.zoom ), { center: centerIn( s.x, s.y ), minScale: ZOOM_MIN, maxScale: ZOOM_MAX } );
                e.preventDefault();
                return;
            }
            from = press && e.touches.length === 1 ? e.touches[0] : null;
            if ( from && Math.hypot( from.clientX - press.x, from.clientY - press.y ) > LONG_PRESS_SLOP ) { cancelPress(); }
        }

        function onTouchEnd( e ) {
            cancelPress();
            if ( e.touches.length < 2 ) { endPinch(); }
        }

        if ( options.container && options.container.addEventListener ) {
            options.container.addEventListener( 'touchstart', onTouchStart, { passive: false } );
            options.container.addEventListener( 'touchmove', onTouchMove, { passive: false } );
            options.container.addEventListener( 'touchend', onTouchEnd, { passive: false } );
            options.container.addEventListener( 'touchcancel', onTouchEnd, { passive: false } );
        }

        /* The holder fills the node (height 100%), so its own height is the node's: it is read with height auto, which
           counts its padding, border and inline content, and the style is put back. */
        function contentHeight( box ) {
            var st = box.style, prev, h, inner;
            if ( st && typeof st.setProperty === 'function' ) {
                prev = st.getPropertyValue( 'height' );
                st.setProperty( 'height', 'auto' );
                h = box.offsetHeight || 0;
                if ( prev ) { st.setProperty( 'height', prev ); } else { st.removeProperty( 'height' ); }
                return h;
            }
            inner = box.firstElementChild;
            if ( !inner ) { return box.offsetHeight || 0; }
            return ( inner.offsetHeight || 0 ) + ( box.offsetHeight || 0 ) - ( box.clientHeight || 0 );
        }

        function resize( key ) {
            var n = nodes[key], h;
            if ( !n ) { return; }
            h = Math.max( contentHeight( n.box ), n.ports.length * PORT_PITCH + PORT_PAD );
            n.node.resize( BOX_WIDTH, h );
            watch( key, n.box.firstElementChild );
        }

        /* A stage added before the canvas is laid out measures 0; all are measured again in the next frame, and the labels
           of opposite pairs placed once the edges have a path. */
        var frame = null;
        function measureSoon() {
            if ( frame !== null || typeof win.requestAnimationFrame !== 'function' ) { return; }
            frame = win.requestAnimationFrame( function () { frame = null; Object.keys( nodes ).forEach( resize ); refreshLabels(); } );
        }

        function watch( key, el ) {
            if ( !observer || watched[key] === el ) { return; }
            if ( watched[key] ) { observer.unobserve( watched[key] ); }
            if ( el ) { watched[key] = el; observer.observe( el ); } else { delete watched[key]; }
        }

        function setPorts( key, count ) {
            var n = nodes[key], id, k, e;
            if ( !n ) { return; }
            while ( n.ports.length < count ) {
                id = 'p' + ( ++portCounter );
                n.ports.push( id );
                n.node.addPort( { id: id, group: 'out' } );
            }
            while ( n.ports.length > count ) {
                k = n.ports.length - 1;
                e = edgeAt( key, k );
                if ( e ) { dropEdge( e ); }
                n.node.removePort( n.ports.pop() );
            }
            resize( key );
            refreshLabels();
        }

        /* Selection stays editor state; the canvas only marks it. D:migrate-workflow-canvas-to-x6/8 */
        var markedStage = null, markedEdge = null;

        function toggle( cell, cls, on ) {
            var v = cell && graph.findViewByCell( cell );
            if ( !v ) { return; }
            if ( on ) { v.addClass( cls ); } else { v.removeClass( cls ); }
        }

        function stageCell( key ) { return nodes[key] ? nodes[key].node : null; }

        function unselect() {
            if ( markedStage ) { toggle( markedStage, 'expwf-selected', false ); }
            if ( markedEdge ) {
                toggle( markedEdge, 'expwf-edge-selected', false );
                if ( markedEdge.hasTools() ) { markedEdge.removeTools(); }
            }
            markedStage = markedEdge = null;
        }

        function connect( key, index, targetKey ) {
            var n = nodes[key], old = edgeAt( key, index ), keep = old && old.getData() || {};
            if ( !n || n.ports[index] === undefined ) { return; }
            if ( old ) { dropEdge( old ); }
            if ( targetKey !== null && targetKey !== undefined && nodes[targetKey] ) {
                graph.addEdge( {
                    source: { cell: n.cellId, port: n.ports[index] }, target: { cell: nodes[targetKey].cellId, port: 'in' },
                    attrs: lineAttrs(), connector: { name: 'smooth' },
                    data: { node: key, port: n.ports[index], text: keep.text, by: keep.by }
                } );
            }
            refreshLabels();
        }

        return {
            markStage: function ( key, cls, on ) { toggle( stageCell( key ), cls, on ); },
            markEdge: function ( key, index, cls, on ) { toggle( edgeAt( key, index ), cls, on ); },
            selectStage: function ( key ) {
                var c = stageCell( key );
                unselect();
                if ( !c ) { return; }
                markedStage = c;
                toggle( c, 'expwf-selected', true );
            },
            selectEdge: function ( key, index ) {
                var e = edgeAt( key, index );
                unselect();
                if ( !e ) { return; }
                markedEdge = e;
                toggle( e, 'expwf-edge-selected', true );
                if ( !readOnly ) {
                    e.addTools( coarse ? { name: 'target-arrowhead', args: { attrs: { d: 'M 0 -12 L -24 0 L 0 12 z' } } } : 'target-arrowhead' );
                }
            },
            unselect: unselect,
            zoom: function () { return graph.zoom(); },
            zoomBy: function ( factor ) { graph.zoomTo( graph.zoom() * factor ); },
            /* Zoom and translation as one value, for undo and redo. D:migrate-workflow-canvas-to-x6/6 */
            view: function () { var t = graph.translate(); return { zoom: graph.zoom(), tx: t.tx, ty: t.ty }; },
            setView: function ( v ) { graph.zoomTo( v.zoom, { minScale: ZOOM_MIN, maxScale: ZOOM_MAX } ); graph.translate( v.tx, v.ty ); },
            fit: function () { graph.zoomToFit( { padding: 16, maxScale: 1 } ); },
            reveal: function ( key ) { var c = stageCell( key ); if ( c ) { graph.centerCell( c ); } },
            clear: function () {
                markedStage = markedEdge = null;
                Object.keys( nodes ).forEach( function ( k ) { delete boxes[nodes[k].cellId]; watch( k, null ); } );
                graph.clearCells();
                nodes = {}; byCell = {};
                /* X6 removes the views of cleared cells later: a stage added again under the same id kept its old view. */
                prefix = 'c' + ( ++canvasCount ) + 'n';
            },
            addStage: function ( key, box, x, y, portCount ) {
                var cellId = prefix + key;
                if ( nodes[key] ) { return; }
                boxes[cellId] = box;
                nodes[key] = { cellId: cellId, box: box, ports: [], node: null };
                byCell[cellId] = key;
                nodes[key].node = graph.addNode( { id: cellId, shape: shape, x: x, y: y, width: BOX_WIDTH, height: PORT_PITCH + PORT_PAD } );
                setPorts( key, portCount );
                measureSoon();
            },
            removeStage: function ( key ) {
                var n = nodes[key];
                if ( !n ) { return; }
                graph.getEdges().slice().forEach( function ( e ) {
                    if ( e.getSourceCellId() === n.cellId || e.getTargetCellId() === n.cellId ) { dropEdge( e ); }
                } );
                graph.removeCell( n.node );
                watch( key, null );
                delete boxes[n.cellId]; delete byCell[n.cellId]; delete nodes[key];
                refreshLabels();
            },
            setPorts: setPorts,
            resize: resize,
            connect: connect,
            targetOf: function ( key, index ) {
                var e = edgeAt( key, index );
                return e ? byCell[e.getTargetCellId()] : null;
            },
            positions: function () {
                var out = {};
                Object.keys( nodes ).forEach( function ( k ) {
                    var p = nodes[k].node.getPosition();
                    out[k] = [ p.x, p.y ];
                } );
                return out;
            },
            moveTo: function ( key, x, y ) { if ( nodes[key] ) { nodes[key].node.setPosition( x, y ); } },
            setEdgeLabel: function ( key, index, text, by ) {
                var e = edgeAt( key, index ), d;
                if ( !e ) { return; }
                d = e.getData() || {};
                e.setData( { node: d.node, port: d.port, text: text, by: by }, { overwrite: true } );
                refreshLabels();
            }
        };
    }

    var api = { create: create, labelText: labelText, labelOffset: labelOffset, canConnect: canConnect, pinchZoom: pinchZoom, portRadius: portRadius, SHAPE: SHAPE };
    if ( typeof module !== 'undefined' && module.exports ) {
        module.exports = api;
    } else {
        root.expworkflowCanvas = api;
    }
}( typeof window !== 'undefined' ? window : this ) );
