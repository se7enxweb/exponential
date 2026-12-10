import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire( import.meta.url );
const canvasModule = require( '../../design/admin4/javascript/expworkflow_canvas.js' );
const { labelOffset, canConnect, pinchZoom, portRadius } = canvasModule;

/* The subset of X6 the module calls. */
class FakeNode {
    constructor( o ) { this.id = o.id; this.pos = { x: o.x, y: o.y }; this.size = { w: o.width, h: o.height }; this.ports = [ { id: 'in' } ]; this.isEdge = false; }
    addPort( p ) { this.ports.push( p ); }
    removePort( id ) { this.ports = this.ports.filter( ( p ) => p.id !== id ); }
    resize( w, h ) { this.size = { w, h }; }
    getPosition() { return this.pos; }
    setPosition( x, y ) { this.pos = { x, y }; }
}
class FakeView {
    constructor() { this.classes = new Set(); }
    addClass( c ) { this.classes.add( c ); return this; }
    removeClass( c ) { this.classes.delete( c ); return this; }
}
class FakeEdge {
    constructor( o ) { this.id = 'e' + ( FakeEdge.n++ ); this.source = o.source; this.target = o.target; this.data = o.data; this.labels = []; this.isEdge = true; }
    getSourceCellId() { return this.source.cell; }
    getSourcePortId() { return this.source.port; }
    getTargetCellId() { return this.target.cell; }
    getData() { return this.data; }
    setData( d ) { this.data = d; }
    setLabels( l ) { this.labels = l; }
    addTools( t ) { this.tools = t; }
    removeTools() { this.tools = null; }
    hasTools() { return !!this.tools; }
}
FakeEdge.n = 1;
class FakeGraph {
    constructor( o ) { this.options = o; this.cells = []; this.handlers = {}; this.calls = []; FakeGraph.last = this; FakeGraph.order.push( 'graph' ); }
    on( n, f ) { this.handlers[n] = f; }
    emit( n, a ) { this.handlers[n]( a ); }
    addNode( o ) { const n = new FakeNode( o ); this.cells.push( n ); return n; }
    addEdge( o ) { const e = new FakeEdge( o ); this.cells.push( e ); return e; }
    createEdge() { return new FakeEdge( { source: {}, target: {} } ); }
    getEdges() { return this.cells.filter( ( c ) => c.isEdge ); }
    removeCell( c ) { this.cells = this.cells.filter( ( x ) => x !== c ); }
    clearCells() { this.cells = []; }
    findViewByCell( c ) { return ( this.views = this.views || new Map() ).get( c ) || ( this.views.set( c, new FakeView() ), this.views.get( c ) ); }
    use( p ) { ( this.plugins = this.plugins || [] ).push( p ); }
    zoom() { return this.scale === undefined ? 1 : this.scale; }
    disablePanning() { this.calls.push( [ 'disablePanning' ] ); }
    enablePanning() { this.calls.push( [ 'enablePanning' ] ); }
    zoomTo( z, o ) { this.scale = z; this.calls.push( [ 'zoomTo', z, o ] ); this.emit( 'scale', { sx: z, sy: z } ); }
    translate( x, y ) { if ( x === undefined ) { return { tx: this.tx || 0, ty: this.ty || 0 }; } this.tx = x; this.ty = y; this.calls.push( [ 'translate', x, y ] ); }
    zoomToFit( o ) { this.calls.push( [ 'zoomToFit', o ] ); }
    centerCell( c ) { this.calls.push( [ 'centerCell', c ] ); }
}
class FakeMiniMap { constructor( o ) { this.options = o; } }
class FakeSnapline { constructor( o ) { this.options = o; } }
FakeGraph.order = [];
const makeX6 = () => {
    const X6 = { Graph: FakeGraph, MiniMap: FakeMiniMap, Snapline: FakeSnapline, Config: { set autoInsertCSS( v ) { FakeGraph.order.push( 'css:' + v ); } }, registered: [], Shape: { HTML: { register( d ) { X6.registered.push( d ); } } } };
    return X6;
};

function setup( extra = {} ) {
    const X6 = makeX6(), calls = { connect: [], moved: [], stage: [], transition: [], blank: 0 };
    const c = canvasModule.create( {
        X6, container: {}, document: {}, window: {},
        onConnect: ( k, i, t ) => calls.connect.push( [ k, i, t ] ),
        onMoved: ( k, x, y ) => calls.moved.push( [ k, x, y ] ),
        onSelectStage: ( k ) => calls.stage.push( k ),
        onSelectTransition: ( k, i ) => calls.transition.push( [ k, i ] ),
        onBlank: () => { calls.blank++; },
        ...extra
    } );
    const g = FakeGraph.last, box = ( h ) => ( { offsetHeight: h } );
    c.addStage( '1', box( 60 ), 0, 0, 2 );
    c.addStage( '2', box( 60 ), 300, 0, 1 );
    c.addStage( '3', box( 60 ), 600, 0, 1 );
    return { X6, c, g, calls, box };
}
const portOf = ( g, key, idx ) => g.cells.find( ( n ) => n.id.endsWith( 'n' + key ) && !n.isEdge ).ports[idx + 1].id;
const cellId = ( g, key ) => g.cells.find( ( n ) => n.id.endsWith( 'n' + key ) && !n.isEdge ).id;
/* What X6 does after a drag from a port: a new edge with source and target, then edge:connected. */
const drag = ( g, key, idx, target ) => {
    const e = g.addEdge( { source: { cell: cellId( g, key ), port: portOf( g, key, idx ) }, target: { cell: cellId( g, target ), port: 'in' } } );
    g.emit( 'edge:connected', { isNew: true, edge: e } );
    return e;
};

test( 'labelOffset: lone transition 0, both of a pair the same non-zero offset', () => {
    assert.equal( labelOffset( false ), 0 );
    assert.equal( labelOffset( true ), 14 );
    assert.notEqual( labelOffset( true ), 0 );
} );

test( 'same signed offset puts opposite edges\' labels 28 px apart', () => {
    const normal = ( dx, dy ) => { const l = Math.hypot( dx, dy ); return [ -dy / l, dx / l ]; };
    const o = labelOffset( true );
    const ab = normal( 1, 0 ).map( ( v ) => v * o ), ba = normal( -1, 0 ).map( ( v ) => v * o );
    assert.equal( Math.hypot( ab[0] - ba[0], ab[1] - ba[1] ), 28 );
} );

test( 'shape is registered once even when create() runs twice', () => {
    const X6 = makeX6();
    canvasModule.create( { X6, container: {} } );
    canvasModule.create( { X6, container: {} } );
    assert.equal( X6.registered.length, 1 );
    assert.equal( X6.registered[0].shape, 'expwf-stage' );
    assert.equal( 'effect' in X6.registered[0], false );
} );

test( 'shape html returns the editor-owned box', () => {
    const { X6, g, box } = setup();
    const b = box( 10 );
    FakeGraph.last.cells.length = 0;
    const c = canvasModule.create( { X6, container: {} } );
    c.addStage( '9', b, 0, 0, 0 );
    const id = FakeGraph.last.cells[0].id;
    assert.strictEqual( X6.registered[0].html( { id } ), b );
    c.removeStage( '9' );
    assert.equal( X6.registered[0].html( { id } ), undefined );
} );

test( 'validateConnection: out port to in port of another stage only', () => {
    const a = { id: 'a' }, b = { id: 'b' };
    assert.equal( canConnect( { sourcePort: 'p1', targetPort: 'in', sourceCell: a, targetCell: b } ), true );
    assert.equal( canConnect( { sourcePort: 'p1', targetPort: 'in', sourceCell: a, targetCell: a } ), false );
    assert.equal( canConnect( { sourcePort: 'p1', targetPort: 'p2', sourceCell: a, targetCell: b } ), false );
    assert.equal( canConnect( { sourcePort: 'in', targetPort: 'in', sourceCell: a, targetCell: b } ), false );
    assert.equal( canConnect( { sourcePort: undefined, targetPort: 'in', sourceCell: a, targetCell: b } ), false );
    const { g } = setup();
    const o = g.options.connecting;
    assert.equal( o.allowLoop, false );
    assert.equal( o.allowBlank, false );
    assert.equal( o.allowMulti, true );
    assert.equal( o.validateConnection, canConnect );
} );

test( 'Connected transition dragged again: one edge, to the new target, onConnect with it', () => {
    const { c, g, calls } = setup();
    c.connect( '1', 0, '2' );
    assert.equal( c.targetOf( '1', 0 ), '2' );
    drag( g, '1', 0, '3' );
    assert.equal( g.getEdges().length, 1 );
    assert.equal( c.targetOf( '1', 0 ), '3' );
    assert.deepEqual( calls.connect, [ [ '1', 0, '3' ] ] );
} );

test( 'dragging again keeps the label of the replaced edge', () => {
    const { c, g } = setup();
    c.connect( '1', 0, '2' );
    c.setEdgeLabel( '1', 0, 'Submit', 'person' );
    drag( g, '1', 0, '3' );
    assert.equal( g.getEdges()[0].labels[0].attrs.label.text, 'Submit' );
} );

test( 'Opposite transitions: same non-zero offset on both; a lone one gets 0', () => {
    const { c, g } = setup();
    c.connect( '1', 0, '2' );
    c.setEdgeLabel( '1', 0, 'Submit', 'person' );
    const lone = g.getEdges()[0].labels[0];
    assert.equal( lone.position.offset, 0 );
    assert.equal( lone.position.distance, 0.5 );
    c.connect( '2', 0, '1' );
    c.setEdgeLabel( '2', 0, 'Send back', 'person' );
    const [ a, b ] = g.getEdges().map( ( e ) => e.labels[0].position.offset );
    assert.notEqual( a, 0 );
    assert.equal( a, b );
    c.connect( '2', 0, null );
    assert.equal( g.getEdges()[0].labels[0].position.offset, 0 );
} );

test( 'connect( null ) removes the edge; connect replaces the port edge', () => {
    const { c, g, calls } = setup();
    c.connect( '1', 0, '2' );
    c.connect( '1', 0, '3' );
    assert.equal( g.getEdges().length, 1 );
    assert.equal( c.targetOf( '1', 0 ), '3' );
    c.connect( '1', 0, null );
    assert.equal( g.getEdges().length, 0 );
    assert.equal( c.targetOf( '1', 0 ), null );
    assert.deepEqual( calls.connect, [] );
} );

test( 'edges carry node and port of their source; ports use internal keys', () => {
    const { c, g } = setup();
    c.connect( '1', 1, '3' );
    const e = g.getEdges()[0];
    assert.equal( e.getData().node, '1' );
    assert.match( e.getData().port, /^p\d+$/ );
    assert.equal( e.getSourcePortId(), e.getData().port );
    assert.equal( e.getTargetCellId(), cellId( g, '3' ) );
    assert.equal( g.cells.find( ( n ) => n.id === cellId( g, '1' ) ).ports[0].id, 'in' );
} );

test( 'setPorts grows and shrinks and drops edges of removed ports', () => {
    const { c, g } = setup();
    c.connect( '1', 0, '2' );
    c.connect( '1', 1, '3' );
    const node = g.cells.find( ( n ) => n.id === cellId( g, '1' ) );
    assert.equal( node.ports.length, 3 );
    c.setPorts( '1', 1 );
    assert.equal( node.ports.length, 2 );
    assert.equal( g.getEdges().length, 1 );
    assert.equal( c.targetOf( '1', 0 ), '2' );
    assert.equal( c.targetOf( '1', 1 ), null );
    c.setPorts( '1', 4 );
    assert.equal( node.ports.length, 5 );
    assert.equal( new Set( node.ports.map( ( p ) => p.id ) ).size, 5 );
    assert.ok( node.ports.slice( 1 ).every( ( p ) => p.group === 'out' ) );
} );

test( 'resize: max of box height and ports * 28 + 16', () => {
    const { c, g, box } = setup();
    const node = g.cells.find( ( n ) => n.id === cellId( g, '1' ) );
    assert.equal( node.size.h, 72 );
    node.box = null;
    c.removeStage( '1' );
    c.addStage( '1', box( 200 ), 0, 0, 2 );
    const n2 = g.cells.find( ( n ) => n.id === cellId( g, '1' ) );
    assert.equal( n2.size.h, 200 );
    assert.equal( n2.size.w, 220 );
    c.setPorts( '1', 10 );
    assert.equal( n2.size.h, 296 );
} );

test( 'removeStage removes edges from and to it', () => {
    const { c, g } = setup();
    c.connect( '1', 0, '2' );
    c.connect( '2', 0, '3' );
    c.connect( '3', 0, '2' );
    c.removeStage( '2' );
    assert.equal( g.getEdges().length, 0 );
    assert.equal( g.cells.length, 2 );
    assert.deepEqual( Object.keys( c.positions() ), [ '1', '3' ] );
} );

test( 'positions, moveTo and onMoved', () => {
    const { c, g, calls } = setup();
    assert.deepEqual( c.positions(), { 1: [ 0, 0 ], 2: [ 300, 0 ], 3: [ 600, 0 ] } );
    c.moveTo( '2', 10, 20 );
    assert.deepEqual( c.positions()['2'], [ 10, 20 ] );
    g.emit( 'node:moved', { node: g.cells.find( ( n ) => n.id === cellId( g, '3' ) ) } );
    assert.deepEqual( calls.moved, [ [ '3', 600, 0 ] ] );
} );

test( 'selection callbacks', () => {
    const { c, g, calls } = setup();
    c.connect( '1', 1, '2' );
    g.emit( 'node:click', { node: g.cells[1] } );
    g.emit( 'edge:click', { edge: g.getEdges()[0] } );
    g.emit( 'blank:click', {} );
    assert.deepEqual( calls.stage, [ '2' ] );
    assert.deepEqual( calls.transition, [ [ '1', 1 ] ] );
    assert.equal( calls.blank, 1 );
} );

test( 'clear empties the graph and allows reuse of keys', () => {
    const { c, g, box } = setup();
    c.connect( '1', 0, '2' );
    c.clear();
    assert.equal( g.cells.length, 0 );
    c.addStage( '1', box( 10 ), 5, 6, 1 );
    assert.deepEqual( c.positions(), { 1: [ 5, 6 ] } );
} );

test( 'readOnly blocks interaction', () => {
    const { g } = setup( { readOnly: true } );
    assert.equal( g.options.interacting, false );
    assert.equal( g.options.panning, true );
} );

test( 'Config.autoInsertCSS is false before the first graph', () => {
    FakeGraph.order.length = 0;
    setup();
    assert.deepEqual( FakeGraph.order.slice( 0, 2 ), [ 'css:false', 'graph' ] );
} );

test( 'readOnly: no arrowhead tool, no snapline, minimap stays', () => {
    const { c, g } = setup( { readOnly: true, overview: {} } );
    c.connect( '1', 0, '2' );
    c.selectEdge( '1', 0 );
    assert.equal( g.getEdges()[0].hasTools(), false );
    assert.equal( ( g.plugins || [] ).some( ( p ) => p instanceof FakeSnapline ), false );
    assert.equal( ( g.plugins || [] ).filter( ( p ) => p instanceof FakeMiniMap ).length, 1 );
    assert.ok( g.findViewByCell( g.getEdges()[0] ).classes.has( 'expwf-edge-selected' ) );
} );

test( 'editable: snapline, and minimap only into a given host', () => {
    const host = {};
    const a = setup( { overview: host } );
    assert.ok( a.g.plugins.some( ( p ) => p instanceof FakeSnapline ) );
    assert.strictEqual( a.g.plugins.find( ( p ) => p instanceof FakeMiniMap ).options.container, host );
    const b = setup();
    assert.equal( b.g.plugins.some( ( p ) => p instanceof FakeMiniMap ), false );
} );

test( 'resize measures the content of the holder, not the holder the node already sized', () => {
    const { c, g } = setup();
    const holder = { offsetHeight: 44, clientHeight: 42, firstElementChild: { offsetHeight: 87 } };
    c.addStage( '9', holder, 0, 0, 0 );
    const node = g.cells.find( ( n ) => n.id === cellId( g, '9' ) );
    assert.equal( node.size.h, 89, 'content 87 plus the holder border 2' );
    holder.firstElementChild.offsetHeight = 30;
    c.resize( '9' );
    assert.equal( node.size.h, 32, 'shrinks with its content' );
} );

test( 'a content change measured later resizes the node again (ResizeObserver on the content)', () => {
    const observers = [];
    class FakeRO { constructor( cb ) { this.cb = cb; this.seen = []; observers.push( this ); } observe( e ) { this.seen.push( e ); } unobserve( e ) { this.seen = this.seen.filter( ( x ) => x !== e ); } disconnect() { this.seen = []; } }
    const { c, g } = setup( { window: { ResizeObserver: FakeRO } } );
    const inner = { offsetHeight: 0 }, holder = { offsetHeight: 0, clientHeight: 0, firstElementChild: inner };
    c.addStage( '9', holder, 0, 0, 1 );
    const node = g.cells.find( ( n ) => n.id === cellId( g, '9' ) );
    assert.equal( node.size.h, 44, 'not laid out yet: the port minimum' );
    assert.equal( observers.length, 1 );
    assert.ok( observers[0].seen.includes( inner ) );
    inner.offsetHeight = 87; holder.offsetHeight = 44; holder.clientHeight = 42;
    observers[0].cb( [ { target: inner } ] );
    assert.equal( node.size.h, 89 );
    c.removeStage( '9' );
    assert.equal( observers[0].seen.includes( inner ), false, 'removed stage is no longer observed' );
} );

test( 'clear gives the stages of the next load new cell ids, so no old view of the same id is left behind', () => {
    const { c, g, box } = setup();
    const before = cellId( g, '1' );
    c.clear();
    c.addStage( '1', box( 60 ), 0, 0, 1 );
    const after = cellId( g, '1' );
    assert.ok( after );
    assert.notEqual( after, before );
} );

test( 'resize reads the natural height of a holder with a style: height auto for the reading, then put back', () => {
    const { c, g } = setup();
    const set = [];
    const holder = {
        natural: 28, style: { props: {}, getPropertyValue( k ) { return this.props[k] || ''; }, setProperty( k, v ) { set.push( [ k, v ] ); this.props[k] = v; }, removeProperty( k ) { set.push( [ k, null ] ); delete this.props[k]; } },
        get offsetHeight() { return this.style.props.height === 'auto' ? this.natural : 16; }
    };
    c.addStage( '9', holder, 0, 0, 0 );
    const node = g.cells.find( ( n ) => n.id === cellId( g, '9' ) );
    assert.equal( node.size.h, 28, 'padding and an inline child count, the node height does not' );
    assert.deepEqual( holder.style.props, {}, 'no style left behind' );
    assert.deepEqual( set[0], [ 'height', 'auto' ] );
} );

test( 'stages are measured again in the next frame, once for all', () => {
    const frames = [];
    const { c, g } = setup( { window: { requestAnimationFrame: ( f ) => { frames.push( f ); return frames.length; } } } );
    const holder = { offsetHeight: 0 };
    c.addStage( '9', holder, 0, 0, 0 );
    c.addStage( '8', { offsetHeight: 0 }, 0, 0, 0 );
    const count = frames.length;
    assert.ok( count >= 1 );
    holder.offsetHeight = 50;
    frames.splice( 0 ).forEach( ( f ) => f() );
    assert.equal( g.cells.find( ( n ) => n.id === cellId( g, '9' ) ).size.h, 50 );
} );

test( 'a canvas drawn while hidden measures its stages again when its container gets a size', () => {
    const observers = [];
    class FakeRO { constructor( cb ) { this.cb = cb; this.seen = []; observers.push( this ); } observe( e ) { this.seen.push( e ); } unobserve() {} disconnect() {} }
    const container = {};
    const X6 = makeX6();
    const c = canvasModule.create( { X6, container, document: {}, window: { ResizeObserver: FakeRO } } );
    const g = FakeGraph.last, holder = { offsetHeight: 0 };
    c.addStage( '9', holder, 0, 0, 0 );
    assert.ok( observers[0].seen.includes( container ) );
    holder.offsetHeight = 30;
    observers[0].cb( [ { target: container } ] );
    assert.equal( g.cells.find( ( n ) => n.id === cellId( g, '9' ) ).size.h, 30 );
} );

test( 'an opposite pair whose midpoints are known: the higher label goes up, the other down, 26 px apart at least', () => {
    const { c, g } = setup();
    c.connect( '1', 0, '2' );
    c.setEdgeLabel( '1', 0, 'Submit', 'person' );
    c.connect( '2', 0, '1' );
    const [ e1, e2 ] = g.getEdges();
    g.findViewByCell( e1 ).getPointAtRatio = () => ( { x: 270, y: 723 } );
    g.findViewByCell( e2 ).getPointAtRatio = () => ( { x: 278, y: 713 } );
    c.setEdgeLabel( '2', 0, 'Send back', 'person' );
    assert.deepEqual( e1.labels[0].position.offset, { x: 0, y: 13 } );
    assert.deepEqual( e2.labels[0].position.offset, { x: 0, y: -13 } );
    g.emit( 'node:moved', { node: g.cells.find( ( n ) => n.id === cellId( g, '1' ) ) } );
    g.findViewByCell( e1 ).getPointAtRatio = () => ( { x: 270, y: 600 } );
    g.emit( 'node:moved', { node: g.cells.find( ( n ) => n.id === cellId( g, '1' ) ) } );
    assert.deepEqual( e1.labels[0].position.offset, { x: 0, y: -13 }, 'moving a stage sorts them again' );
} );

test( 'minimap draws its own empty stage box and never takes the canvas box', () => {
    class FakeHtmlView { constructor( cell ) { this.cell = cell; } renderHTMLComponent() { throw new Error( 'the canvas box would move' ); } }
    const X6 = makeX6();
    X6.NodeView = { registry: { get: ( n ) => ( n === 'html-view' ? FakeHtmlView : null ) } };
    canvasModule.create( { X6, container: {}, document: {}, window: {}, overview: {} } );
    const g = FakeGraph.last, mm = g.plugins.find( ( p ) => p instanceof FakeMiniMap );
    const make = mm.options.graphOptions.createCellView;
    assert.equal( make( { isNode: () => false } ), undefined, 'edges keep the default view' );
    const View = make( { isNode: () => true } );
    const view = new View( { id: 'x' } );
    assert.ok( view instanceof FakeHtmlView );
    const added = [];
    const fo = { textContent: 'old', appendChild: ( e ) => added.push( e ), ownerDocument: { createElement: ( t ) => ( { tag: t } ) } };
    view.selectors = { foContent: fo };
    view.renderHTMLComponent();
    assert.equal( fo.textContent, '' );
    assert.deepEqual( added, [ { tag: 'div', className: 'expwf-minimap-stage' } ] );
} );

test( 'selectEdge puts the arrowhead tool on that edge only; unselect and other edge move it', () => {
    const { c, g } = setup();
    c.connect( '1', 0, '2' );
    c.connect( '2', 0, '3' );
    const [ e1, e2 ] = g.getEdges();
    c.selectEdge( '1', 0 );
    assert.equal( e1.tools, 'target-arrowhead' );
    assert.equal( e2.hasTools(), false );
    c.selectEdge( '2', 0 );
    assert.equal( e1.hasTools(), false );
    assert.equal( e2.hasTools(), true );
    assert.equal( g.findViewByCell( e1 ).classes.has( 'expwf-edge-selected' ), false );
    c.unselect();
    assert.equal( e2.hasTools(), false );
    assert.equal( g.findViewByCell( e2 ).classes.has( 'expwf-edge-selected' ), false );
} );

test( 'selectStage marks one stage and unselect clears it', () => {
    const { c, g } = setup();
    const n1 = g.cells.find( ( n ) => n.id === cellId( g, '1' ) ), n2 = g.cells.find( ( n ) => n.id === cellId( g, '2' ) );
    c.selectStage( '1' );
    c.selectStage( '2' );
    assert.equal( g.findViewByCell( n1 ).classes.has( 'expwf-selected' ), false );
    assert.equal( g.findViewByCell( n2 ).classes.has( 'expwf-selected' ), true );
    c.unselect();
    assert.equal( g.findViewByCell( n2 ).classes.has( 'expwf-selected' ), false );
} );

test( 'markStage and markEdge toggle classes', () => {
    const { c, g } = setup();
    c.connect( '1', 0, '2' );
    const n1 = g.cells.find( ( n ) => n.id === cellId( g, '1' ) ), e = g.getEdges()[0];
    c.markStage( '1', 'expwf-current-stage', true );
    c.markEdge( '1', 0, 'expwf-finding', true );
    assert.ok( g.findViewByCell( n1 ).classes.has( 'expwf-current-stage' ) );
    assert.ok( g.findViewByCell( e ).classes.has( 'expwf-finding' ) );
    c.markStage( '1', 'expwf-current-stage', false );
    c.markEdge( '1', 0, 'expwf-finding', false );
    assert.equal( g.findViewByCell( n1 ).classes.size, 0 );
    assert.equal( g.findViewByCell( e ).classes.size, 0 );
    c.markStage( 'nope', 'x', true );
    c.markEdge( '1', 1, 'x', true );
} );

test( 'arrowhead moved: onConnect with the new target, label kept, one edge per port', () => {
    const { c, g, calls } = setup();
    c.connect( '1', 0, '2' );
    c.setEdgeLabel( '1', 0, 'Submit', 'person' );
    const e = g.getEdges()[0];
    e.target = { cell: cellId( g, '3' ), port: 'in' };
    g.emit( 'edge:connected', { isNew: false, edge: e } );
    assert.equal( g.getEdges().length, 1 );
    assert.equal( c.targetOf( '1', 0 ), '3' );
    assert.deepEqual( calls.connect, [ [ '1', 0, '3' ] ] );
    assert.equal( e.getData().text, 'Submit' );
    assert.equal( e.getData().by, 'person' );
    assert.equal( e.labels[0].attrs.label.text, 'Submit' );
} );

test( 'zoomBy, zoom, fit, reveal call through; onZoom fires', () => {
    const zooms = [];
    const { c, g } = setup( { onZoom: ( z ) => zooms.push( z ) } );
    assert.equal( c.zoom(), 1 );
    c.zoomBy( 1.25 );
    assert.equal( c.zoom(), 1.25 );
    c.zoomBy( 2 );
    assert.deepEqual( zooms, [ 1.25, 2.5 ] );
    c.fit();
    c.reveal( '2' );
    c.reveal( 'nope' );
    assert.deepEqual( g.calls.filter( ( x ) => x[0] !== 'zoomTo' ), [ [ 'zoomToFit', { padding: 16, maxScale: 1 } ], [ 'centerCell', g.cells.find( ( n ) => n.id === cellId( g, '2' ) ) ] ] );
} );

/* Touch (D9): a container that records listeners, a manual timer, touch events as plain objects. */
function touchSetup( extra = {} ) {
    const listeners = {}, timers = [], long = [];
    const container = { addEventListener: ( n, f, o ) => { listeners[n] = { f, o }; }, getBoundingClientRect: () => ( { left: 10, top: 20 } ) };
    const s = setup( {
        container, onLongPress: ( p ) => long.push( p ),
        setTimeout: ( f, ms ) => { timers.push( { f, ms, live: true } ); return timers.length - 1; },
        clearTimeout: ( i ) => { timers[i].live = false; },
        ...extra
    } );
    const fire = ( n, touches ) => { const e = { touches, prevented: false, preventDefault() { this.prevented = true; } }; listeners[n].f( e ); return e; };
    const tick = () => timers.filter( ( t ) => t.live ).forEach( ( t ) => { t.live = false; t.f(); } );
    return { ...s, listeners, timers, long, fire, tick };
}
const finger = ( x, y ) => ( { clientX: x, clientY: y } );
const press = ( g, key, x, y ) => g.emit( 'node:mousedown', { node: g.cells.find( ( n ) => n.id.endsWith( 'n' + key ) && !n.isEdge ), e: { touches: [ finger( x, y ) ] } } );
const nodeOf = ( g, key ) => g.cells.find( ( n ) => n.id.endsWith( 'n' + key ) && !n.isEdge );

test( 'pinchZoom: ratio of distances, clamped to 0.2-2, bad input keeps the start zoom', () => {
    assert.equal( pinchZoom( 100, 200, 1 ), 2 );
    assert.equal( pinchZoom( 100, 150, 1 ), 1.5 );
    assert.equal( pinchZoom( 100, 900, 1 ), 2 );
    assert.equal( pinchZoom( 100, 1, 1 ), 0.2 );
    assert.equal( pinchZoom( 100, 50, 1, 0.5, 3 ), 0.5 );
    assert.equal( pinchZoom( 0, 50, 1.3 ), 1.3 );
} );

test( 'portRadius: 12 for coarse pointers, 6 otherwise; shape follows matchMedia', () => {
    assert.equal( portRadius( true ), 12 );
    assert.equal( portRadius( false ), 6 );
    const fine = setup( { window: { matchMedia: () => ( { matches: false } ) } } );
    assert.equal( fine.X6.registered[0].ports.groups.out.attrs.circle.r, 6 );
    const coarse = setup( { window: { matchMedia: ( q ) => ( { matches: q === '(pointer: coarse)' } ) } } );
    assert.equal( coarse.X6.registered[0].ports.groups.in.attrs.circle.r, 12 );
    assert.equal( coarse.X6.registered[0].ports.groups.out.attrs.circle.r, 12 );
    assert.equal( FakeGraph.last.cells[0].id.length > 0, true );
} );

test( 'coarse pointer: arrowhead tool gets a 24 px path', () => {
    const { c, g } = setup( { window: { matchMedia: () => ( { matches: true } ) } } );
    c.connect( '1', 0, '2' );
    c.selectEdge( '1', 0 );
    assert.equal( g.getEdges()[0].tools.name, 'target-arrowhead' );
    assert.ok( g.getEdges()[0].tools.args.attrs.d );
} );

test( 'two fingers: zoom around the midpoint, panning paused, page not scrolled', () => {
    const { g, listeners, fire } = touchSetup();
    assert.equal( listeners.touchmove.o.passive, false );
    let e = fire( 'touchstart', [ finger( 0, 0 ), finger( 100, 0 ) ] );
    assert.equal( e.prevented, true );
    assert.deepEqual( g.calls.at( -1 ), [ 'disablePanning' ] );
    e = fire( 'touchmove', [ finger( -50, 0 ), finger( 150, 0 ) ] );
    assert.equal( e.prevented, true );
    const z = g.calls.at( -1 );
    assert.equal( z[0], 'zoomTo' );
    assert.equal( z[1], 2 );
    assert.deepEqual( z[2].center, { x: 40, y: -20 } );
    fire( 'touchend', [ finger( 150, 0 ) ] );
    assert.deepEqual( g.calls.at( -1 ), [ 'enablePanning' ] );
} );

test( 'one finger moving does not zoom or prevent default', () => {
    const { g, fire } = touchSetup();
    fire( 'touchstart', [ finger( 0, 0 ) ] );
    const e = fire( 'touchmove', [ finger( 30, 0 ) ] );
    assert.equal( e.prevented, false );
    assert.equal( g.calls.length, 0 );
} );

test( 'long press: 500 ms on a stage calls onLongPress once', () => {
    const { g, timers, long, tick } = touchSetup();
    press( g, '2', 5, 5 );
    assert.equal( timers[0].ms, 500 );
    tick();
    assert.deepEqual( long, [ { stage: '2' } ] );
} );

test( 'long press is cancelled by a move over 8 px, kept for 8 px, and cancelled by touchend', () => {
    const a = touchSetup();
    press( a.g, '1', 0, 0 );
    a.fire( 'touchmove', [ finger( 5, 5 ) ] );
    a.tick();
    assert.equal( a.long.length, 1 );
    const b = touchSetup();
    press( b.g, '1', 0, 0 );
    b.fire( 'touchmove', [ finger( 9, 0 ) ] );
    b.tick();
    assert.equal( b.long.length, 0 );
    const c = touchSetup();
    press( c.g, '1', 0, 0 );
    c.fire( 'touchend', [] );
    c.tick();
    assert.equal( c.long.length, 0 );
} );

test( 'a second finger cancels a pending long press', () => {
    const { g, fire, tick, long } = touchSetup();
    press( g, '1', 0, 0 );
    fire( 'touchstart', [ finger( 0, 0 ), finger( 50, 0 ) ] );
    tick();
    assert.equal( long.length, 0 );
} );

test( 'edge long press and edge:contextmenu report the transition; contextmenu after the timer does not repeat', () => {
    const { c, g, long, tick } = touchSetup();
    c.connect( '1', 1, '3' );
    const edge = g.getEdges()[0];
    g.emit( 'edge:mousedown', { edge, e: { touches: [ finger( 1, 1 ) ] } } );
    tick();
    assert.deepEqual( long, [ { transition: { stage: '1', index: 1 } } ] );
    g.emit( 'edge:contextmenu', { edge, e: { preventDefault() {} } } );
    assert.equal( long.length, 1 );
    g.emit( 'edge:mousedown', { edge, e: { clientX: 1 } } );
    g.emit( 'edge:contextmenu', { edge, e: { preventDefault() {} } } );
    assert.equal( long.length, 2 );
    g.emit( 'node:mousedown', { node: nodeOf( g, '3' ), e: {} } );
    g.emit( 'node:contextmenu', { node: nodeOf( g, '3' ), e: {} } );
    assert.deepEqual( long.at( -1 ), { stage: '3' } );
} );

test( 'read-only: no long press from timer or contextmenu', () => {
    const { c, g, long, tick, timers } = touchSetup( { readOnly: true } );
    c.connect( '1', 0, '2' );
    press( g, '1', 0, 0 );
    tick();
    g.emit( 'edge:contextmenu', { edge: g.getEdges()[0], e: {} } );
    g.emit( 'node:contextmenu', { node: nodeOf( g, '1' ), e: {} } );
    assert.equal( timers.length, 0 );
    assert.equal( long.length, 0 );
} );

test( 'view() reads zoom and translation, setView() sets both', () => {
    const { c, g } = setup();
    assert.deepEqual( c.view(), { zoom: 1, tx: 0, ty: 0 } );
    c.setView( { zoom: 1.5, tx: 30, ty: -10 } );
    assert.deepEqual( c.view(), { zoom: 1.5, tx: 30, ty: -10 } );
    assert.deepEqual( g.calls.filter( ( x ) => x[0] === 'translate' ), [ [ 'translate', 30, -10 ] ] );
} );

test( 'labelText keeps 22 characters and shortens longer text to 21 plus an ellipsis', () => {
    const { labelText } = canvasModule;
    assert.equal( labelText( 'a'.repeat( 22 ) ), 'a'.repeat( 22 ) );
    assert.equal( labelText( 'Approve' ), 'Approve' );
    assert.equal( labelText( 'b'.repeat( 23 ) ), 'b'.repeat( 21 ) + '…' );
} );
