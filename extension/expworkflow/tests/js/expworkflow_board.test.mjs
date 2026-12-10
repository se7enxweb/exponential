// Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire( import.meta.url );
const { init, dropDecision } = require( '../../design/admin4/javascript/expworkflow_board.js' );

// A small element tree: enough for compound selectors such as .a.b[data-x] or [data-x="y"].
function matches( el, selector ) {
    const re = /\.([\w-]+)|\[([\w-]+)(?:="([^"]*)")?\]/g;
    let m, any = false;
    while ( ( m = re.exec( selector ) ) ) {
        any = true;
        if ( m[1] && !el.classList.contains( m[1] ) ) return false;
        if ( m[2] && ( !( m[2] in el.attrs ) || ( m[3] !== undefined && el.attrs[m[2]] !== m[3] ) ) ) return false;
    }
    return any;
}
class El {
    constructor( tag, attrs = {}, classes = [] ) {
        this.tag = tag; this.attrs = { ...attrs }; this.children = []; this.parent = null; this.textContent = ''; this.hidden = false;
        this.disabled = false; this.clicks = 0; this.listeners = {};
        const set = new Set( classes );
        this.classList = {
            add: ( ...c ) => c.forEach( ( x ) => set.add( x ) ),
            remove: ( ...c ) => c.forEach( ( x ) => set.delete( x ) ),
            contains: ( c ) => set.has( c ),
            toggle: ( c, on ) => { const v = on === undefined ? !set.has( c ) : !!on; if ( v ) set.add( c ); else set.delete( c ); return v; },
            values: () => [ ...set ],
        };
    }
    append( ...kids ) { kids.forEach( ( k ) => { k.parent = this; this.children.push( k ); } ); return this; }
    appendChild( k ) { return this.append( k ); }
    getAttribute( n ) { return n in this.attrs ? this.attrs[n] : null; }
    setAttribute( n, v ) { this.attrs[n] = String( v ); }
    removeAttribute( n ) { delete this.attrs[n]; }
    closest( s ) { let e = this; while ( e ) { if ( matches( e, s ) ) return e; e = e.parent; } return null; }
    querySelectorAll( s ) { const out = []; const walk = ( e ) => e.children.forEach( ( c ) => { if ( matches( c, s ) ) out.push( c ); walk( c ); } ); walk( this ); return out; }
    querySelector( s ) { return this.querySelectorAll( s )[0] || null; }
    addEventListener( t, f ) { this.listeners[t] = f; }
    click() { this.clicks++; }
}

const moves = ( ...list ) => JSON.stringify( list );

function card( uuid, stage, list, buttons = [] ) {
    const c = new El( 'li', { 'data-expwf-card': uuid, 'data-stage': stage, 'data-expwf-moves': moves( ...list ) }, [ 'expwf-card' ] );
    buttons.forEach( ( id ) => c.append( new El( 'button', { 'data-expwf-action': 'fire', 'data-transition': id } ) ) );
    return c;
}

function column( stage ) {
    const toggle = new El( 'button', { 'data-expwf-collapse': '1', 'aria-expanded': 'true' } );
    toggle.append( new El( 'span', {}, [ 'a4-icon', 'a4-bi-arrows-collapse-vertical' ] ), new El( 'span', {}, [ 'a4-sr-only' ] ) );
    return new El( 'div', { 'data-stage': stage }, [ 'expwf-column' ] ).append( toggle );
}

function setup( { stored = {}, labels = null, scroll = { scrollWidth: 800, clientWidth: 800, scrollLeft: 0 } } = {} ) {
    const page = new El( 'div', labels ? { 'data-board-labels': JSON.stringify( labels ) } : {}, [ 'expwf-dashboard' ] );
    const result = new El( 'div' );
    const board = new El( 'section', { 'data-expwf-board': 'news' }, [ 'expwf-board' ] );
    const hint = new El( 'span', {}, [ 'expwf-scroll-hint' ] );
    hint.hidden = true;
    const scroller = Object.assign( new El( 'div', {}, [ 'expwf-columns' ] ), scroll );
    const cols = { draft: column( 'draft' ), review: column( 'review' ), published: column( 'published' ), archive: column( 'archive' ) };
    Object.values( cols ).forEach( ( c ) => scroller.append( c ) );
    board.append( hint, scroller );
    page.append( result, board );
    const other = new El( 'section', { 'data-expwf-board': 'other' }, [ 'expwf-board' ] ).append( column( 'one' ) );
    page.append( other );
    const docListeners = {};
    const doc = {
        querySelector: ( s ) => ( matches( page, s ) ? page : page.querySelector( s ) ),
        querySelectorAll: ( s ) => page.querySelectorAll( s ),
        getElementById: ( id ) => ( id === 'expwf-tab-result' ? result : null ),
        createElement: ( t ) => new El( t ),
        addEventListener: ( t, f ) => { docListeners[t] = f; },
    };
    const store = { ...stored };
    const storage = { getItem: ( k ) => ( k in store ? store[k] : null ), setItem: ( k, v ) => { store[k] = v; }, removeItem: ( k ) => { delete store[k]; } };
    const api = init( { document: doc, storage } );
    const message = () => ( result.children.length ? result.children[result.children.length - 1].textContent : '' ); // textContent = '' empties a real element
    const event = ( target ) => {
        const ev = { target, prevented: false, preventDefault() { this.prevented = true; },
                     dataTransfer: { data: {}, setData( k, v ) { this.data[k] = v; } } };
        return ev;
    };
    return { api, cols, board, other, hint, scroller, store, message, event, docListeners };
}

test( 'dropDecision fires only one unambiguous transition without a required comment', () => {
    const list = [ { id: 'approve', to: 'published', comment: false }, { id: 'reject', to: 'draft', comment: true },
                   { id: 'a', to: 'archive', comment: false }, { id: 'b', to: 'archive', comment: false } ];
    assert.deepEqual( dropDecision( list, 'review', 'published' ), { ok: true, transition: 'approve', reason: '' } );
    assert.deepEqual( dropDecision( list, 'review', 'draft' ), { ok: false, transition: 'reject', reason: 'comment' } );
    assert.equal( dropDecision( list, 'review', 'archive' ).reason, 'many' );
    assert.equal( dropDecision( list, 'review', 'nowhere' ).reason, 'none' );
    assert.equal( dropDecision( list, 'review', 'review' ).reason, 'same' );
    assert.equal( dropDecision( undefined, 'review', 'published' ).reason, 'none' );
} );

test( 'a drop on the one target clicks that transition button, so firing runs through the tab script', () => {
    const t = setup();
    const c = card( 'u1', 'review', [ { id: 'approve', to: 'published', comment: false }, { id: 'back', to: 'draft', comment: false } ], [ 'back', 'approve' ] );
    t.cols.review.append( c );
    const start = t.event( c );
    t.api.onDragStart( start );
    assert.equal( start.dataTransfer.data['text/plain'], 'u1' );
    assert.ok( c.classList.contains( 'expwf-dragging' ) );
    assert.ok( t.board.classList.contains( 'expwf-drag-active' ) );
    assert.ok( t.cols.published.classList.contains( 'expwf-drop-ok' ) );
    assert.ok( t.cols.archive.classList.contains( 'expwf-drop-no' ) );
    assert.ok( !t.cols.review.classList.contains( 'expwf-drop-ok' ) && !t.cols.review.classList.contains( 'expwf-drop-no' ) );
    const over = t.event( t.cols.published );
    t.api.onDragOver( over );
    assert.ok( over.prevented );
    assert.ok( t.cols.published.classList.contains( 'expwf-drop-over' ) );
    t.api.onDrop( t.event( t.cols.published ) );
    const [ back, approve ] = c.children;
    assert.equal( approve.clicks, 1 );
    assert.equal( back.clicks, 0 );
    assert.equal( t.message(), '' );
    assert.ok( !t.board.classList.contains( 'expwf-drag-active' ) );
    assert.ok( !t.cols.published.classList.contains( 'expwf-drop-ok' ) );
} );

test( 'a refused drop clicks nothing and says why, in the labels of the page', () => {
    const t = setup( { labels: { drop_many: 'Mehrere.', drop_none: 'Keiner.', drop_comment: 'Kommentar.' } } );
    const list = [ { id: 'a', to: 'archive', comment: false }, { id: 'b', to: 'archive', comment: false }, { id: 'reject', to: 'draft', comment: true } ];
    const c = card( 'u2', 'review', list, [ 'a', 'b' ] );
    t.cols.review.append( c );
    for ( const [ target, text ] of [ [ 'archive', 'Mehrere.' ], [ 'published', 'Keiner.' ], [ 'draft', 'Kommentar.' ] ] ) {
        t.api.onDragStart( t.event( c ) );
        t.api.onDrop( t.event( t.cols[target] ) );
        assert.equal( t.message(), text, target );
    }
    assert.deepEqual( c.children.map( ( b ) => b.clicks ), [ 0, 0 ] );
} );

test( 'a refused column takes the dragover, so the drop can say why', () => {
    const t = setup();
    const c = card( 'u5', 'review', [ { id: 'approve', to: 'published', comment: false } ], [ 'approve' ] );
    t.cols.review.append( c );
    t.api.onDragStart( t.event( c ) );
    const over = t.event( t.cols.archive );
    over.dataTransfer.dropEffect = 'none';
    t.api.onDragOver( over );
    assert.ok( over.prevented );
    assert.equal( over.dataTransfer.dropEffect, 'move' );
    assert.ok( t.cols.archive.classList.contains( 'expwf-drop-no' ) );
    t.api.onDrop( t.event( t.cols.archive ) );
    assert.equal( t.message(), 'No transition you may fire leads to this stage.' );
    assert.equal( c.children[0].clicks, 0 );
} );

test( 'a drag that ends outside any column clears the drag and says nothing', () => {
    const t = setup();
    const c = card( 'u6', 'review', [ { id: 'approve', to: 'published', comment: false } ], [ 'approve' ] );
    t.cols.review.append( c );
    t.api.onDragStart( t.event( c ) );
    t.api.onDragEnd( t.event( t.board ) );
    assert.ok( !t.board.classList.contains( 'expwf-drag-active' ) );
    assert.ok( !t.cols.archive.classList.contains( 'expwf-drop-no' ) );
    assert.equal( t.message(), '' );
} );

test( 'a drop on its own column or on another board does nothing', () => {
    const t = setup();
    const c = card( 'u3', 'review', [ { id: 'approve', to: 'published', comment: false } ], [ 'approve' ] );
    t.cols.review.append( c );
    t.api.onDragStart( t.event( c ) );
    const own = t.event( t.cols.review );
    t.api.onDragOver( own );
    assert.equal( own.prevented, false );
    t.api.onDrop( t.event( t.cols.review ) );
    t.api.onDragStart( t.event( c ) );
    const foreign = t.event( t.other.children[0] );
    t.api.onDragOver( foreign );
    assert.equal( foreign.prevented, false );
    t.api.onDrop( foreign );
    assert.equal( c.children[0].clicks, 0 );
    assert.equal( t.message(), '' );
    assert.ok( !c.classList.contains( 'expwf-dragging' ) );
} );

test( 'a disabled button (a fire in flight) is not clicked again', () => {
    const t = setup();
    const c = card( 'u4', 'review', [ { id: 'approve', to: 'published', comment: false } ], [ 'approve' ] );
    c.children[0].disabled = true;
    t.cols.review.append( c );
    t.api.onDragStart( t.event( c ) );
    t.api.onDrop( t.event( t.cols.published ) );
    assert.equal( c.children[0].clicks, 0 );
    assert.equal( t.message(), 'No transition you may fire leads to this stage.' );
} );

test( 'the collapse toggle narrows the column, swaps icon and name, and is remembered per board and stage', () => {
    const t = setup();
    const toggle = t.cols.draft.children[0];
    t.api.onClick( { target: toggle.children[0] } );
    assert.ok( t.cols.draft.classList.contains( 'expwf-collapsed' ) );
    assert.equal( toggle.getAttribute( 'aria-expanded' ), 'false' );
    assert.equal( toggle.getAttribute( 'title' ), 'Expand column' );
    assert.equal( toggle.children[1].textContent, 'Expand column' );
    assert.ok( toggle.children[0].classList.contains( 'a4-bi-arrows-expand-vertical' ) );
    assert.ok( !toggle.children[0].classList.contains( 'a4-bi-arrows-collapse-vertical' ) );
    assert.equal( t.store['expwf-board-collapsed:news:draft'], '1' );
    t.api.onClick( { target: toggle } );
    assert.ok( !t.cols.draft.classList.contains( 'expwf-collapsed' ) );
    assert.equal( toggle.getAttribute( 'aria-expanded' ), 'true' );
    assert.ok( !( 'expwf-board-collapsed:news:draft' in t.store ) );
} );

test( 'a remembered column starts collapsed; a storage that throws leaves all expanded', () => {
    const t = setup( { stored: { 'expwf-board-collapsed:news:published': '1' } } );
    assert.ok( t.cols.published.classList.contains( 'expwf-collapsed' ) );
    assert.ok( !t.cols.draft.classList.contains( 'expwf-collapsed' ) );
    const bad = { getItem() { throw new Error( 'blocked' ); }, setItem() { throw new Error( 'blocked' ); }, removeItem() {} };
    const page = new El( 'div', {}, [ 'expwf-dashboard' ] );
    const col = column( 'x' );
    page.append( new El( 'section', { 'data-expwf-board': 'b' }, [ 'expwf-board' ] ).append( col ) );
    const doc = { querySelector: () => page, querySelectorAll: ( s ) => page.querySelectorAll( s ), getElementById: () => null,
                  createElement: ( tag ) => new El( tag ), addEventListener() {} };
    const api = init( { document: doc, storage: bad } );
    api.onClick( { target: col.children[0] } );
    assert.ok( col.classList.contains( 'expwf-collapsed' ) );
} );

test( 'the scroll hint and edge shades appear only while stages lie outside the view', () => {
    const fits = setup();
    assert.equal( fits.hint.hidden, true );
    assert.ok( !fits.board.classList.contains( 'expwf-more-right' ) );
    const wide = setup( { scroll: { scrollWidth: 1600, clientWidth: 800, scrollLeft: 0 } } );
    assert.equal( wide.hint.hidden, false );
    assert.ok( wide.board.classList.contains( 'expwf-more-right' ) );
    assert.ok( !wide.board.classList.contains( 'expwf-more-left' ) );
    wide.scroller.scrollLeft = 800;
    wide.scroller.listeners.scroll();
    assert.ok( wide.board.classList.contains( 'expwf-more-left' ) );
    assert.ok( !wide.board.classList.contains( 'expwf-more-right' ) );
} );

test( 'unknown label keys are ignored and broken labels keep the defaults', () => {
    assert.equal( setup( { labels: { collapse: 'Einklappen', evil: 'x' } } ).api.labels.collapse, 'Einklappen' );
    assert.equal( setup( { labels: { collapse: 'Einklappen', evil: 'x' } } ).api.labels.evil, undefined );
} );

test( 'init listens for clicks and the drag events on the document', () => {
    const t = setup();
    assert.deepEqual( Object.keys( t.docListeners ).sort(), [ 'click', 'dragend', 'dragover', 'dragstart', 'drop', 'focusin', 'focusout' ] );
} );

/* fix-workflow-editor-usability: busy card and text fields in cards (D9). */
test( 'a card whose request is running is not fired again by a drop, and the board says it is busy', () => {
    const t = setup( { labels: { drop_busy: 'Wird bearbeitet.' } } );
    const c = card( 'u1', 'review', [ { id: 'approve', to: 'published', comment: false } ], [ 'approve' ] );
    t.cols.review.append( c );
    c.setAttribute( 'aria-busy', 'true' );
    c.children[0].disabled = true;
    t.api.onDragStart( t.event( c ) );
    t.api.onDrop( t.event( t.cols.published ) );
    assert.equal( c.children[0].clicks, 0 );
    assert.equal( t.message(), 'Wird bearbeitet.' );
    t.api.onDragStart( t.event( c ) );
    t.api.onDrop( t.event( t.cols.review ) );
    assert.equal( t.message(), 'Wird bearbeitet.', 'own column: no new message' );
} );

test( 'a text field in a draggable card switches the drag off while it has the focus', () => {
    const t = setup();
    const c = card( 'u1', 'review', [ { id: 'approve', to: 'published', comment: false } ], [ 'approve' ] );
    c.setAttribute( 'draggable', 'true' );
    const input = new El( 'input' );
    input.tagName = 'INPUT';
    c.append( new El( 'div', {}, [ 'expwf-cancel' ] ).append( input ) );
    t.cols.review.append( c );
    t.docListeners.focusin( { target: input } );
    assert.equal( c.getAttribute( 'draggable' ), 'false' );
    t.docListeners.focusout( { target: input } );
    assert.equal( c.getAttribute( 'draggable' ), 'true' );
    const plain = card( 'u2', 'review', [], [] );
    const field = new El( 'textarea' );
    field.tagName = 'TEXTAREA';
    plain.append( field );
    t.cols.review.append( plain );
    t.docListeners.focusin( { target: field } );
    assert.equal( plain.getAttribute( 'draggable' ), null, 'a card that was not draggable stays so' );
    t.docListeners.focusout( { target: field } );
    assert.equal( plain.getAttribute( 'draggable' ), null );
} );
