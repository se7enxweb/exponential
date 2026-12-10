import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { existsSync, readFileSync } from 'node:fs';

const require = createRequire( import.meta.url );
const editorJs = require( '../../design/admin4/javascript/expworkflow_editor.js' );
const convert = require( '../../design/admin4/javascript/expworkflow_convert.js' );
const definition = JSON.parse( readFileSync( new URL( './fixtures/news_article.json', import.meta.url ), 'utf8' ) );

/* The document of the current setup(): focus() of an element double sets its activeElement. */
let focusDoc = null;

function fakeEl( tag ) {
    const e = { tag, children: [], attrs: {}, listeners: {}, props: {}, classes: [] };
    e.focus = () => { if ( focusDoc ) focusDoc.activeElement = e; };
    /* As in the DOM: the text is the own text plus the children's; setting it replaces the children. */
    let own = '';
    Object.defineProperty( e, 'textContent', { enumerable: true, configurable: true,
        get: () => own + e.children.map( ( c ) => c.textContent || '' ).join( '' ),
        set: ( v ) => { own = String( v ); e.children.splice( 0 ); e.firstChild = undefined; } } );
    e.classList = { add: ( c ) => { if ( !e.classes.includes( c ) ) e.classes.push( c ); }, remove: ( c ) => { e.classes = e.classes.filter( ( x ) => x !== c ); }, contains: ( c ) => e.classes.includes( c ) };
    e.removeAttribute = ( k ) => { delete e.attrs[k]; };
    e.style = { setProperty: ( k, v ) => { e.props[k] = v; } };
    e.appendChild = ( c ) => { Object.defineProperty( c, 'parentNode', { value: e, writable: true, configurable: true, enumerable: false } ); e.children.push( c ); e.firstChild = e.children[0]; return c; };
    e.removeChild = ( c ) => { c.parentNode = null; e.children.splice( e.children.indexOf( c ), 1 ); e.firstChild = e.children[0]; };
    e.setAttribute = ( k, v ) => { e.attrs[k] = v; };
    e.getAttribute = ( k ) => ( k in e.attrs ? e.attrs[k] : null );
    e.addEventListener = ( n, f ) => { e.listeners[n] = f; };
    return e;
}

function setup( withLib = true, api = null, labelsJson = null, confExtra = null, findingsHost = null, initExtra = null, canvasSize = null ) {
    const host = {};
    const els = { 'expwf-editor': fakeEl( 'div' ), 'expwf-editor-status': fakeEl( 'div' ), 'expwf-palette': fakeEl( 'div' ), 'expwf-panel': fakeEl( 'div' ), 'expwf-canvas': fakeEl( 'div' ), 'expwf-legend': fakeEl( 'div' ), 'expwf-versions': fakeEl( 'div' ), 'expwf-overview': fakeEl( 'div' ) };
    els['expwf-editor'].attrs['data-conf'] = JSON.stringify( { definition, roles: [ { id: 3, name: 'Reviewer' } ], groups: [ { id: 7, name: 'Editors' } ], dateAttributes: { article: [ { identifier: 'publish_date' } ] }, identifier: 'news_article', stateGroups: [ { identifier: 'editorial', name: 'Editorial workflow', states: { approved: 'Approved' } } ], actions: [
        { name: 'notify', label: 'Notify', outward: false, job: false, params: [ { name: 'to', type: 'tokens' } ] },
        { name: 'webhook', label: 'Webhook', outward: true, job: false, params: [ { name: 'hook', type: 'radio', options: '@hooks' } ] },
        { name: 'hide', label: 'Hide', outward: false, job: false, params: [] },
        { name: 'run', label: 'Run', outward: false, job: true, params: [] },
        { name: 'unhide', label: 'Unhide', outward: false, job: false, params: [] },
        { name: 'expai.draft', label: 'AI draft', outward: false, job: false, params: [ { name: 'prompt_attribute', type: 'radio', options: '@textAttributes' }, { name: 'target_attribute', type: 'radio', options: '@xmlAttributes' }, { name: 'alias', type: 'text' } ] },
        { name: 'approval_mail', label: 'Approval mail', outward: false, job: false, params: [ { name: 'transitions', type: 'checkbox', options: '@stageTransitions' } ] },
        { name: 'expai.translation.check', label: 'Check translations', outward: false, job: false, params: [ { name: 'languages', type: 'checkbox', options: '@languages' }, { name: 'mode', type: 'radio', options: [ 'patch', 'full' ] } ] }
      ], hooks: [ 'crm', 'slack' ], textAttributes: { article: [ { identifier: 'intro', name: 'Intro', datatype: 'ezstring' }, { identifier: 'body', name: 'Body', datatype: 'ezxmltext' } ] }, languages: [ { locale: 'ger-DE', name: 'German' } ],
      version: 3, status: 'published', published: 3, running: { 2: 12 }, classes: [ { identifier: 'article', name: 'Article' }, { identifier: 'folder', name: 'Folder' } ], sections: [ { id: 1, name: 'Standard' } ], bindings: [ { id: 5, class: 'article', subtree: '', section: '', language: '', priority: 1, enabled: true } ] } );
    if ( confExtra ) els['expwf-editor'].attrs['data-conf'] = JSON.stringify( Object.assign( JSON.parse( els['expwf-editor'].attrs['data-conf'] ), confExtra ) );
    if ( labelsJson ) els['expwf-editor'].attrs['data-labels'] = JSON.stringify( labelsJson );
    els['expwf-toolbar'] = fakeEl( 'div' );
    els['expwf-bindings'] = fakeEl( 'div' );
    els['expwf-header'] = fakeEl( 'div' );
    if ( findingsHost ) els['expwf-findings'] = findingsHost;
    /* The interface of D:migrate-workflow-canvas-to-x6/3 as a double: nodes with a box and one target per port. */
    const log = { added: [], handlers: {}, connected: [], resized: [], revealed: [], removedStages: [], portCalls: [], fits: 0, cleared: 0, labels: {}, marks: { stage: {}, edge: {} }, selection: null, zoom: 1, created: null };
    const cvNodes = {};
    const cvMark = ( table, key, cls, on ) => { const set = ( table[key] = table[key] || [] ); const i = set.indexOf( cls ); if ( on && i < 0 ) set.push( cls ); if ( !on && i >= 0 ) set.splice( i, 1 ); };
    const FakeCanvas = {
        create( o ) {
            log.created = o;
            const cb = o;
            log.handlers.nodeSelected = ( id ) => cb.onSelectStage( String( id ) );
            log.handlers.edgeSelected = ( key, i ) => cb.onSelectTransition( String( key ), i );
            log.handlers.blank = () => cb.onBlank();
            log.handlers.longPress = ( payload ) => cb.onLongPress( payload );
            log.handlers.nodeMoved = ( id ) => cb.onMoved( String( id ), cvNodes[id].x, cvNodes[id].y );
            log.handlers.connect = ( key, i, to ) => { cvNodes[key].targets[i] = String( to ); cb.onConnect( String( key ), i, String( to ) ); };
            return {
                clear() { log.cleared++; for ( const k of Object.keys( cvNodes ) ) delete cvNodes[k]; log.labels = {}; log.marks = { stage: {}, edge: {} }; log.selection = null; },
                addStage( key, box, x, y, count ) {
                    cvNodes[key] = { box, x, y, targets: new Array( count ).fill( null ) };
                    host[key] = box; host['n' + key] = box;
                    log.added.push( { key, box, x, y, ports: count } );
                },
                removeStage( key ) {
                    delete cvNodes[key]; delete host[key]; delete host['n' + key];
                    for ( const n of Object.values( cvNodes ) ) n.targets = n.targets.map( ( t ) => ( t === key ? null : t ) );
                    log.removedStages.push( key );
                },
                setPorts( key, count ) {
                    const n = cvNodes[key];
                    log.portCalls.push( [ key, count ] );
                    while ( n.targets.length < count ) n.targets.push( null );
                    n.targets.length = count;
                    for ( const k of Object.keys( log.labels ) ) { const [ sk, si ] = k.split( ':' ); if ( sk === key && Number( si ) >= count ) delete log.labels[k]; }
                },
                resize( key ) { log.resized.push( key ); },
                connect( key, index, to ) {
                    log.connected.push( [ key, index, to === undefined ? null : to ] );
                    /* As the real canvas: the edge is replaced, so its marks and the arrowhead tool go with the old one. */
                    log.marks.edge[key + ':' + index] = [];
                    if ( log.selection && log.selection.stage === key && log.selection.edge === index ) log.selection = null;
                    if ( cvNodes[key] && index < cvNodes[key].targets.length ) cvNodes[key].targets[index] = to === undefined || to === null ? null : String( to );
                },
                targetOf( key, index ) { const n = cvNodes[key]; return n && n.targets[index] !== undefined ? n.targets[index] : null; },
                positions() { const out = {}; for ( const [ k, n ] of Object.entries( cvNodes ) ) out[k] = [ n.x, n.y ]; return out; },
                moveTo( key, x, y ) { cvNodes[key].x = x; cvNodes[key].y = y; },
                setEdgeLabel( key, i, text, by ) {
                    const n = cvNodes[key];
                    if ( n && n.targets[i] ) log.labels[key + ':' + i] = { text, by }; else delete log.labels[key + ':' + i];
                },
                markStage( key, cls, on ) { cvMark( log.marks.stage, key, cls, on ); },
                markEdge( key, i, cls, on ) { cvMark( log.marks.edge, key + ':' + i, cls, on ); },
                selectStage( key ) { log.selection = { stage: key }; },
                selectEdge( key, i ) { log.selection = { stage: key, edge: i }; },
                unselect() { log.selection = null; },
                zoom() { return log.zoom; },
                zoomBy( f ) { log.zoom *= f; },
                view() { return { zoom: log.zoom, tx: log.tx || 0, ty: log.ty || 0 }; },
                setView( v ) { log.zoom = v.zoom; log.tx = v.tx; log.ty = v.ty; log.setViews = ( log.setViews || 0 ) + 1; },
                fit() { log.fits++; },
                reveal( key ) { log.revealed.push( key ); }
            };
        }
    };
    if ( canvasSize ) Object.assign( els['expwf-canvas'], canvasSize );
    if ( initExtra && initExtra.withTest ) els['expwf-test'] = fakeEl( 'div' );
    log.docListeners = {};
    const doc = { getElementById: ( id ) => els[id] || null, createElement: fakeEl, addEventListener: ( n, f ) => { log.docListeners[n] = f; }, activeElement: null };
    focusDoc = doc;
    const res = editorJs.init( Object.assign( { document: doc, X6: withLib ? {} : undefined, canvasModule: FakeCanvas, convert, api }, initExtra || {} ) );
    return { res, els, host, log, doc, cv: cvNodes };
}

test( 'newStage and newTransition pick free ids', () => {
    assert.equal( editorJs.newStage( [ 'stage_1' ] ).id, 'stage_2' );
    const t = editorJs.newTransition( 'timer', 'a', [ 't_1' ] );
    assert.deepEqual( [ t.id, t.by, t.from, t.to ], [ 't_2', 'timer', 'a', '' ] );
    assert.equal( editorJs.newTransition( 'job', 'a', [] ).on, 'done' );
} );

test( 'init imports the definition and builds node content', () => {
    const { res, host, log, els } = setup();
    assert.ok( log.created );
    assert.equal( log.created.readOnly, false );
    assert.equal( log.added.length, definition.stages.length );
    assert.equal( Object.keys( res.model ).length, definition.stages.length );
    const box = host['1'].children[0];
    assert.ok( box.children[0].classes.includes( 'expwf-dot' ) );
    assert.equal( box.children[1].textContent, res.model['1'].name || res.model['1'].id );
    assert.equal( els['expwf-palette'].children.length, 5 );
} );

test( 'every stage is handed to the canvas once with its port count and resized after its box is filled', () => {
    const { res, log } = setup();
    for ( const id of Object.keys( res.model ) ) {
        const added = log.added.filter( ( a ) => a.key === id );
        assert.equal( added.length, 1 );
        assert.equal( added[0].ports, res.model[id].transitions.length );
        assert.ok( added[0].box.children.length > 0 && log.resized.includes( id ), id );
    }
    /* Edges come from toGraph(): one connect() per transition that has a target. */
    const linked = definition.transitions.filter( ( t ) => t.to ).length;
    assert.equal( log.connected.filter( ( c ) => c[2] !== null ).length, linked );
} );

/* The canvas the editor talks to (res.canvas is the object create() returned). */
function cvOf( res ) { return res.canvas; }
function host1( res ) { return res.holders['1'].children[0]; }

function boxOf( host, id ) { return host[id].children[0]; }
function hasClass( node, cls ) { return node.classes.includes( cls ); }
function childWith( node, cls ) { return node.children.find( ( c ) => hasClass( c, cls ) ); }

test( 'the box shows dot, name, description, start mark and job badge', () => {
    const { res, host, log, els } = setup();
    const startId = Object.keys( res.model ).find( ( id ) => res.model[id].id === definition.start );
    const other = Object.keys( res.model ).find( ( id ) => id !== startId && res.model[id].kind === 'waiting' );
    assert.ok( hasClass( boxOf( host, startId ), 'expwf-start' ) );
    assert.ok( childWith( boxOf( host, startId ), 'expwf-start-mark' ) );
    assert.ok( !hasClass( boxOf( host, other ), 'expwf-start' ) );
    assert.ok( !childWith( boxOf( host, other ), 'expwf-start-mark' ) );
    log.handlers.nodeSelected( other );
    const panel = els['expwf-panel'];
    const rerender = ( n ) => { const input = findField( panel, 'Name' ).children[1]; input.value = n; input.listeners.change(); };
    res.model[other].description = 'Inbox: Editors';
    rerender( 'Review ' + other );
    assert.ok( hasClass( boxOf( host, other ).children[0], 'expwf-dot-waiting' ) );
    assert.equal( childWith( boxOf( host, other ), 'expwf-stage-desc' ).textContent, 'Inbox: Editors' );
    assert.ok( !hasClass( boxOf( host, other ), 'expwf-has-job' ) );
    assert.ok( !childWith( boxOf( host, other ), 'expwf-job-badge' ) );
    res.model[other].color = '#a53b3b';
    res.model[other].on_enter = [ { action: 'expai.draft' } ];
    res.conf.actions = [ { name: 'expai.draft', job: true } ];
    rerender( 'Review again' );
    assert.ok( hasClass( boxOf( host, other ), 'expwf-has-job' ) );
    assert.ok( childWith( boxOf( host, other ), 'expwf-job-badge' ) );
    assert.ok( boxOf( host, other ).children[0].classes.some( ( c ) => c.startsWith( 'expwf-swatch-' ) ) );
    res.model[other].color = '#123456';
    rerender( 'Review third' );
    const dot = boxOf( host, other ).children[0];
    assert.ok( hasClass( dot, 'expwf-dot-waiting' ) );
    assert.ok( !dot.classes.some( ( c ) => c.startsWith( 'expwf-swatch-' ) ) );
} );

test( 'the legend names the seven arrow colours and every edge label carries its trigger', () => {
    const { res, els, log } = setup();
    const items = els['expwf-legend'].children;
    assert.deepEqual( items.map( ( i ) => i.classes.filter( ( c ) => c.startsWith( 'expwf-by-' ) )[0] ), [ 'expwf-by-person', 'expwf-by-job', 'expwf-by-timer', 'expwf-by-state', 'expwf-by-condition', 'expwf-by-callback', 'expwf-by-join' ] );
    assert.deepEqual( items.map( ( i ) => i.children.at( -1 ).textContent ), [ 'Person', 'Job', 'Timer', 'Object state', 'Condition', 'External callback', 'All translations finished' ] );
    assert.ok( items[3].children.some( ( c ) => c.classes.includes( 'a4-bi-flag' ) ) );
    assert.ok( items[4].children.some( ( c ) => c.classes.includes( 'a4-bi-check2-square' ) ) );
    res.model['1'].transitions[0].by = 'job';
    res.model['1'].transitions.push( Object.assign( {}, res.model['1'].transitions[0], { id: 'tt', by: 'timer' } ) );
    res.refreshLabels();
    assert.equal( log.labels['1:0'].by, 'job' );
} );

test( 'changing the start stage in the panel moves the start mark', () => {
    const { res, els, host } = setup();
    const ids = Object.keys( res.model );
    const oldId = ids.find( ( id ) => res.model[id].id === definition.start );
    const newId = ids.find( ( id ) => id !== oldId );
    assert.ok( hasClass( boxOf( host, oldId ), 'expwf-start' ) );
    const group = findField( els['expwf-panel'], 'Start stage' ).children[1];
    const radio = group.children.map( ( row ) => row.children[0] ).find( ( b ) => b.value === res.model[newId].id );
    radio.checked = true;
    radio.listeners.change();
    assert.ok( !hasClass( boxOf( host, oldId ), 'expwf-start' ) );
    assert.ok( !childWith( boxOf( host, oldId ), 'expwf-start-mark' ) );
    assert.ok( hasClass( boxOf( host, newId ), 'expwf-start' ) );
    assert.ok( childWith( boxOf( host, newId ), 'expwf-start-mark' ) );
} );

test( 'a new stage takes the next free key, a box of its own and no port', () => {
    const { res, log, host } = setup();
    const before = Object.keys( res.model ).length;
    const id = res.addStage();
    assert.equal( id, String( before + 1 ) );
    const added = log.added[log.added.length - 1];
    assert.deepEqual( [ added.key, added.ports ], [ id, 0 ] );
    assert.equal( added.box, host[id] );
    assert.equal( host[id].attrs['data-expwf-node'], id );
    assert.equal( host[id].attrs.tabindex, '0' );
    assert.deepEqual( log.revealed, [ id ] );
    assert.equal( res.model[id].kind, 'waiting' );
} );

test( 'transition needs a selected stage, adds a port and removing it drops the transition', () => {
    const { res, log, els, host } = setup();
    assert.equal( res.addTransition( 'person' ), null );
    assert.match( els['expwf-editor-status'].textContent, /Select a stage/ );
    log.handlers.nodeSelected( 1 );
    const before = res.model['1'].transitions.length;
    const tr = res.addTransition( 'job' );
    assert.deepEqual( log.portCalls, [ [ '1', before + 1 ] ] );
    assert.equal( res.model['1'].transitions.length, before + 1 );
    const rows = host['1'].children[0].children.find( ( c ) => c.tag === 'ul' ).children;
    rows[rows.length - 1].children[1].listeners.click();
    assert.deepEqual( log.portCalls.at( -1 ), [ '1', before ] );
    assert.ok( !res.model['1'].transitions.includes( tr ) );
} );

test( 'missing library reports and returns', () => {
    const { res, els } = setup( false );
    assert.ok( res.conf );
    assert.match( els['expwf-editor-status'].textContent, /did not load/ );
} );

test( 'without the canvas module the editor says so as well', () => {
    const { res, els } = setup( true, null, null, null, null, { canvasModule: undefined } );
    assert.ok( res.conf );
    assert.match( els['expwf-editor-status'].textContent, /did not load/ );
} );

/* Scenarios: New transition connected by dragging; Connected transition dragged again. */
test( 'a new timer transition dragged onto a stage leads there, replaces an earlier target, and makes the editor dirty', () => {
    const { res, log } = setup();
    const approved = idKey( res, 'approved' ), expired = idKey( res, 'expired' ), published = idKey( res, 'published' );
    log.handlers.nodeSelected( approved );
    const tr = res.addTransition( 'timer' );
    const index = res.model[approved].transitions.length - 1;
    assert.equal( res.isDirty(), true );
    const clean = JSON.stringify( res.currentDefinition().transitions.find( ( t ) => t.id === tr.id ) );
    assert.equal( JSON.parse( clean ).to, '' );
    log.handlers.connect( approved, index, expired );
    assert.equal( res.currentDefinition().transitions.find( ( t ) => t.id === tr.id ).to, 'expired' );
    assert.equal( log.labels[approved + ':' + index].by, 'timer' );
    log.handlers.connect( approved, 0, published );
    assert.equal( res.currentDefinition().transitions.find( ( t ) => t.id === 'go_live' ).to, 'published' );
} );

test( 'a connection made by dragging marks the editor dirty', () => {
    const { res, log } = setup();
    const draft = idKey( res, 'draft' ), manual = idKey( res, 'manual' );
    assert.equal( res.isDirty(), false );
    log.handlers.connect( draft, 0, manual );
    assert.equal( res.isDirty(), true );
    assert.equal( res.currentDefinition().transitions.find( ( t ) => t.id === 'submit' ).to, 'manual' );
} );

test( 'removing a middle transition moves the later targets up and keeps every target of the stage', () => {
    const { res, log } = setup();
    const review = idKey( res, 'review' ), expired = idKey( res, 'expired' ), draft = idKey( res, 'draft' );
    log.handlers.nodeSelected( review );
    res.addTransition( 'person' );
    log.handlers.connect( review, 2, expired );
    assert.deepEqual( res.model[review].transitions.map( ( t ) => t.id ), [ 'approve', 'send_back', res.model[review].transitions[2].id ] );
    res.selectTransition( review, 0 );
    const rows = res.holders[review].children[0].children.find( ( c ) => c.tag === 'ul' ).children;
    rows[0].children[1].listeners.click();
    assert.equal( res.model[review].transitions.length, 2 );
    assert.equal( cvOf( res ).targetOf( review, 0 ), draft );
    assert.equal( cvOf( res ).targetOf( review, 1 ), expired );
    assert.deepEqual( log.portCalls.at( -1 ), [ review, 2 ] );
    const def = res.currentDefinition();
    assert.equal( def.transitions.find( ( t ) => t.id === 'send_back' ).to, 'draft' );
    assert.equal( def.transitions.find( ( t ) => t.id === res.model[review].transitions[1].id ).to, 'expired' );
} );

test( 'a replaced edge keeps the selection mark and the finding marks (Leads to, drag, stage removal)', async () => {
    const api = { post: () => Promise.resolve( { ok: false, findings: [ { target_type: 'transition', target_id: 'approve', text: 'Bad edge' } ] } ) };
    const { res, els, log } = setup( true, api );
    const review = idKey( res, 'review' ), published = idKey( res, 'published' ), approved = idKey( res, 'approved' );
    await res.validate();
    assert.deepEqual( log.marks.edge[review + ':0'], [ 'expwf-has-finding' ] );
    res.selectTransition( review, 0 );
    assert.deepEqual( log.selection, { stage: review, edge: 0 } );
    const radios = all( findField( els['expwf-panel'], 'Leads to' ), ( n ) => n.tag === 'input' && n.attrs.type === 'radio' );
    const r = radios.find( ( x ) => x.attrs.value === 'published' );
    r.checked = true;
    r.listeners.change();
    assert.deepEqual( log.selection, { stage: review, edge: 0 }, 'selection after Leads to' );
    assert.deepEqual( log.marks.edge[review + ':0'], [ 'expwf-has-finding' ], 'finding mark after Leads to' );
    log.handlers.connect( review, 0, approved );
    assert.deepEqual( log.selection, { stage: review, edge: 0 }, 'selection after a drag' );
    assert.deepEqual( log.marks.edge[review + ':0'], [ 'expwf-has-finding' ], 'finding mark after a drag' );
    assert.equal( published !== approved, true );
} );

test( 'the canvas marks the selected stage and transition; Escape clears the mark', () => {
    const { res, log } = setup();
    log.handlers.nodeSelected( 1 );
    assert.deepEqual( log.selection, { stage: '1' } );
    log.handlers.edgeSelected( '1', 0 );
    assert.deepEqual( res.selection(), { node: '1', transition: 0 } );
    assert.deepEqual( log.selection, { stage: '1', edge: 0 } );
    log.docListeners.keydown( { key: 'Escape', target: { tagName: 'BODY' } } );
    assert.equal( log.selection, null );
} );

test( 'the kind radio shows the label and stores the id', () => {
    const { res, log, els } = setup( true, null, { kind_draft: 'Entwurf', kind_waiting: 'Wartend', kind_published: 'Veröffentlicht', kind_closed: 'Geschlossen' } );
    log.handlers.nodeSelected( 1 );
    const kind = findField( els['expwf-panel'], 'Kind' );
    const rows = kind.children[1].children;
    assert.deepEqual( rows.map( ( r ) => r.children[1].textContent ), [ 'Entwurf', 'Wartend', 'Veröffentlicht', 'Geschlossen' ] );
    rows[0].children[0].listeners.change();
    assert.equal( res.model['1'].kind, 'draft' );
} );

function findField( panel, labelText ) {
    return panel.children.find( ( c ) => c.classes.includes( 'expwf-field' ) && c.children[0].textContent === labelText );
}

/* A field anywhere below node (sub-fields of the timer), by its label. */
function findDeep( node, labelText ) {
    if ( node.classes && node.classes.includes( 'expwf-field' ) && node.children[0] && node.children[0].textContent === labelText ) return node;
    for ( const c of node.children || [] ) { const hit = findDeep( c, labelText ); if ( hit ) return hit; }
    return null;
}

function allNodes( node, out = [] ) {
    out.push( node );
    ( node.children || [] ).forEach( ( c ) => allNodes( c, out ) );
    return out;
}

test( 'selecting a stage shows radio and checkbox fields and writes changes to the model', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const panel = els['expwf-panel'];
    assert.equal( panel.children[0].textContent, 'Stage' );
    const kind = findField( panel, 'Kind' );
    assert.ok( kind.children[1].children.every( ( r ) => r.children[0].attrs.type === 'radio' ) );
    kind.children[1].children[3].children[0].listeners.change();
    assert.equal( res.model['1'].kind, 'closed' );
    const groups = findField( panel, 'Assignee groups' );
    groups.children[1].children[0].children[0].checked = true;
    groups.children[1].children[0].children[0].listeners.change();
    assert.deepEqual( res.model['1'].assignee.groups, [ 7 ] );
    const color = findField( panel, 'Colour' );
    assert.equal( all( color, ( c ) => c.attrs.type === 'radio' ).length, 6 );
    assert.ok( !JSON.stringify( panel ).includes( '"type":"color"' ) );
} );

test( 'a new timer fires one day after entry; the attribute form offers the date attributes and a fallback', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'timer' );
    assert.deepStrictEqual( tr.at, { after: 'P1D' } );
    const panel = els['expwf-panel'];
    assert.equal( panel.children[0].textContent, 'Transition' );
    const fires = findField( panel, 'Fires' );
    const modes = fires.children[1].children.map( ( r ) => r.children[0] );
    assert.deepStrictEqual( modes.map( ( r ) => [ r.attrs.value, r.checked ] ), [ [ 'attribute', false ], [ 'after', true ] ] );
    assert.ok( !findDeep( panel, 'Date attribute' ) );
    modes[0].checked = true;
    modes[0].listeners.change();
    assert.deepStrictEqual( tr.at, { attribute: 'publish_date', fallback: 'now' } );
    const attr = findDeep( els['expwf-panel'], 'Date attribute' );
    assert.equal( attr.children[1].children[0].children[1].textContent, 'publish_date' );
    const fallback = findDeep( els['expwf-panel'], 'Fallback' );
    assert.deepStrictEqual( fallback.children[1].children.map( ( r ) => r.children[0].attrs.value ), [ 'now', 'never' ] );
    fallback.children[1].children[1].children[0].listeners.change();
    assert.deepStrictEqual( tr.at, { attribute: 'publish_date', fallback: 'never' } );
    assert.ok( findField( els['expwf-panel'], 'Actions' ) );
} );

test( 'adding a timer opens its panel with the duration as number and unit', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'timer' );
    const panel = els['expwf-panel'];
    const nodes = allNodes( findField( panel, 'Fires' ) );
    const amount = nodes.find( ( n ) => n.tag === 'input' && n.attrs.type === 'number' );
    assert.equal( amount.value, '1' );
    const units = nodes.filter( ( n ) => n.tag === 'button' && n.classes.includes( 'expwf-segment-button' ) );
    assert.deepStrictEqual( units.map( ( b ) => [ b.textContent, b.attrs['aria-pressed'] ] ), [ [ 'minutes', 'false' ], [ 'hours', 'false' ], [ 'days', 'true' ] ] );
    amount.value = '6';
    amount.listeners.change();
    assert.deepStrictEqual( tr.at, { after: 'P6D' } );
    units[1].listeners.click();
    assert.deepStrictEqual( tr.at, { after: 'PT6H' } );
    assert.ok( nodes.some( ( n ) => n.textContent === 'Stored as PT6H.' ) );
    assert.match( els['expwf-editor-status'].textContent, /connect|Connect|drag/i );
} );

test( 'a stored duration of another form stays a text field', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'timer' );
    tr.at = { after: 'P1DT12H' };
    res.selectTransition( 1, res.model['1'].transitions.length - 1 );
    const nodes = allNodes( findField( els['expwf-panel'], 'Fires' ) );
    const raw = nodes.find( ( n ) => n.tag === 'input' && n.attrs.type === 'text' );
    assert.equal( raw.value, 'P1DT12H' );
    assert.ok( !nodes.some( ( n ) => n.attrs && n.attrs.type === 'number' ) );
} );

test( 'the reminder takes a duration as number and unit too', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'timer' );
    const before = findField( els['expwf-panel'], 'Reminder before (duration)' );
    const amount = allNodes( before ).find( ( n ) => n.attrs && n.attrs.type === 'number' );
    amount.value = '30';
    allNodes( before ).find( ( n ) => n.textContent === 'minutes' && n.tag === 'button' ).listeners.click();
    amount.listeners.change();
    assert.deepStrictEqual( tr.remind, { before: 'PT30M' } );
} );

test( 'remind.to radio stores owner and keeps a stored user token until a radio is picked', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'timer' );
    tr.remind = { before: 'P2D', to: 'user:5' };
    res.selectTransition( 1, res.model['1'].transitions.length - 1 );
    let to = findField( els['expwf-panel'], 'Reminder to' );
    const radios = to.children[1].children.map( ( r ) => r.children[0] );
    assert.deepEqual( radios.map( ( r ) => r.checked ), [ false, false, false ] );
    assert.equal( tr.remind.to, 'user:5' );
    radios[1].checked = true;
    radios[1].listeners.change();
    assert.deepEqual( tr.remind, { before: 'P2D', to: 'owner' } );
} );

test( 'renaming a stage id moves its transitions', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const input = findField( els['expwf-panel'], 'Identifier' ).children[1];
    input.value = 'renamed';
    input.listeners.change();
    assert.equal( res.model['1'].id, 'renamed' );
    assert.ok( res.model['1'].transitions.every( ( tr ) => tr.from === 'renamed' ) );
} );

test( 'removing a transition keeps the selection consistent', () => {
    const { res, els, log, host } = setup();
    log.handlers.nodeSelected( 1 );
    res.addTransition( 'person' );
    res.addTransition( 'job' );
    const rows = () => host['1'].children[0].children.find( ( c ) => c.tag === 'ul' ).children;
    const n = res.model['1'].transitions.length;
    // removing a lower index keeps the same transition selected
    res.selectTransition( 1, n - 1 );
    const keep = res.model['1'].transitions[n - 1];
    rows()[0].children[1].listeners.click();
    assert.equal( els['expwf-panel'].children[0].textContent, 'Transition' );
    assert.equal( findField( els['expwf-panel'], 'Identifier' ).children[1].value, keep.id );
    // removing the selected one falls back to the stage panel
    rows()[rows().length - 1].children[1].listeners.click();
    assert.equal( els['expwf-panel'].children[0].textContent, 'Stage' );
} );

test( 'edge labels carry the transition name and trigger and go when the transition goes', () => {
    const { res, log } = setup();
    res.refreshLabels();
    const tr = res.model['1'].transitions[0];
    assert.deepEqual( log.labels['1:0'], { text: tr.name || tr.id, by: tr.by } );
    log.handlers.nodeMoved( 1 );
    assert.deepEqual( log.labels['1:0'], { text: tr.name || tr.id, by: tr.by } );
    const last = res.model['1'].transitions.length - 1;
    assert.ok( log.labels['1:' + last] );
    log.handlers.nodeSelected( 1 );
    const rows = host1( res ).children.find( ( c ) => c.tag === 'ul' ).children;
    rows[last].children[1].listeners.click();
    assert.ok( !log.labels['1:' + last] );
} );

function fakeApi( answers ) {
    const calls = [];
    return { calls, post: ( fn, args ) => { calls.push( [ fn, args ] ); return Promise.resolve( answers[fn] || { ok: true, findings: [] } ); } };
}

test( 'validate marks a node and an edge and shows definition findings', async () => {
    const tr = definition.transitions[0];
    const api = fakeApi( { validate: { ok: false, error: 'Boom.', findings: [
        { target_type: 'stage', target_id: definition.stages[0].id, text: 'Bad stage' },
        { target_type: 'transition', target_id: tr.id, text: 'Bad edge' },
        { target_type: 'definition', text: 'Bad def' } ] } } );
    const { res, host, els, log } = setup( true, api );
    res.refreshLabels();
    await res.validate();
    assert.equal( api.calls[0][0], 'validate' );
    assert.equal( api.calls[0][1].definition.identifier, definition.identifier );
    assert.deepEqual( log.marks.stage['1'], [ 'expwf-has-finding' ] );
    assert.equal( host['1'].attrs.title, 'Bad stage' );
    assert.deepEqual( log.marks.edge['1:0'], [ 'expwf-has-finding' ] );
    assert.match( els['expwf-editor-status'].textContent, /Boom\. Findings: 3/ );
    api.post = () => Promise.resolve( { ok: true, findings: [] } );
    await res.validate();
    assert.deepEqual( log.marks.stage['1'], [] );
    assert.deepEqual( log.marks.edge['1:0'], [] );
    assert.equal( host['1'].attrs.title, undefined );
    assert.equal( els['expwf-editor-status'].textContent, 'No findings.' );
} );

test( 'findings list selects the stage, the transition, or only lists a definition finding', async () => {
    const tr = definition.transitions[0];
    const api = fakeApi( { validate: { ok: false, findings: [
        { target_type: 'stage', target_id: definition.stages[0].id, text: 'Unreachable' },
        { target_type: 'transition', target_id: tr.id, text: 'Bad edge' },
        { target_type: 'definition', text: 'Bad def' } ] } } );
    const fh = fakeEl( 'div' );
    const { res, els, log } = setup( true, api, null, null, fh );
    res.refreshLabels();
    await res.validate();
    const items = fh.children[1].children;
    assert.equal( items.length, 3 );
    assert.equal( els['expwf-editor-status'].textContent, 'Findings: 3' );
    log.revealed.length = 0;
    items[0].children[0].listeners.click();
    assert.deepEqual( res.selection(), { node: '1', transition: null } );
    const stageTitle = els['expwf-panel'].children[0].textContent;
    assert.deepEqual( log.revealed, [ '1' ] );
    assert.deepEqual( log.selection, { stage: '1' } );
    items[1].children[0].listeners.click();
    assert.deepEqual( res.selection(), { node: '1', transition: 0 } );
    assert.notEqual( els['expwf-panel'].children[0].textContent, stageTitle );
    assert.deepEqual( log.revealed, [ '1', '1' ] );
    assert.deepEqual( log.selection, { stage: '1', edge: 0 } );
    items[0].children[0].listeners.click();
    assert.equal( els['expwf-panel'].children[0].textContent, stageTitle );
    /* Every row has the same form; a definition finding names the workflow and leads to its panel. */
    assert.ok( items.every( ( li ) => li.children[0].tag === 'button' && li.children[0].classes.includes( 'expwf-finding-link' ) ) );
    assert.deepStrictEqual( items[2].children[0].children.map( ( c ) => c.textContent ), [ 'Workflow', 'Bad def' ] );
    items[2].children[0].listeners.click();
    assert.deepEqual( res.selection(), { node: null, transition: null } );
    assert.ok( findField( els['expwf-panel'], 'Start stage' ) );
    api.post = () => Promise.resolve( { ok: true, findings: [] } );
    await res.validate();
    assert.equal( fh.children.length, 0 );
} );

test( 'save then publish passes the saved version', async () => {
    const api = fakeApi( { save: { ok: true, findings: [], identifier: 'x', version: 7 } } );
    const { res, els } = setup( true, api );
    const [ , saveBtn, publishBtn ] = els['expwf-toolbar'].children;
    assert.equal( publishBtn.disabled, true );
    await res.save();
    assert.equal( api.calls[0][0], 'save' );
    assert.equal( saveBtn.textContent, 'Save as v8' );
    assert.equal( publishBtn.disabled, false );
    await res.publish();
    assert.deepEqual( [ api.calls[1][0], api.calls[1][1].version ], [ 'publish', 7 ] );
} );

test( 'adding a stage after a save disables publish', async () => {
    const { res, els } = setup( true, fakeApi( { save: { ok: true, findings: [], identifier: 'x', version: 7 } } ) );
    const publishBtn = els['expwf-toolbar'].children[2];
    await res.save();
    assert.equal( publishBtn.disabled, false );
    res.addStage();
    assert.equal( publishBtn.disabled, true );
} );

test( 'discard asks in the page and re-imports the stored definition', () => {
    const { res, els, log } = setup( true, fakeApi( {} ) );
    res.model['1'].name = 'changed';
    const imports = () => log.cleared || 0;
    res.discardDialog();
    const dialog = els['expwf-toolbar'].children.at( -1 );
    assert.equal( dialog.children[0].textContent, 'Discard all unsaved changes?' );
    dialog.children[2].listeners.click();
    assert.equal( imports(), 1 );
    assert.equal( els['expwf-toolbar'].children.includes( dialog ), false );
    res.discardDialog();
    els['expwf-toolbar'].children.at( -1 ).children[1].listeners.click();
    assert.equal( imports(), 2 );
    assert.notEqual( res.model['1'].name, 'changed' );
} );

test( 'discard clears the findings list and the finding count, also from later status lines', async () => {
    const findingsHost = fakeEl( 'div' );
    const api = fakeApi( { validate: { ok: false, findings: [ { target_type: 'definition', text: 'Bad def' } ] }, save: { ok: true, findings: [], identifier: 'x', version: 7 } } );
    const { res, els } = setup( true, api, null, null, findingsHost );
    res.addStage();
    await res.validate();
    assert.ok( findingsHost.children.length > 0 );
    assert.match( els['expwf-editor-status'].textContent, /Findings: 1/ );
    res.addStage();
    res.discardDialog();
    els['expwf-toolbar'].children.at( -1 ).children.find( ( c ) => c.classes && c.classes.includes( 'a4-btn-danger' ) ).listeners.click();
    assert.equal( findingsHost.children.length, 0 );
    assert.doesNotMatch( els['expwf-editor-status'].textContent, /Findings/ );
    await res.save();
    assert.doesNotMatch( els['expwf-editor-status'].textContent, /Findings/ );
} );

test( 'an undo step keeps the finding count in the status line', async () => {
    const findingsHost = fakeEl( 'div' );
    const api = fakeApi( { validate: { ok: false, findings: [ { target_type: 'definition', text: 'Bad def' } ] } } );
    const { res, els } = setup( true, api, null, null, findingsHost );
    res.addStage();
    await res.validate();
    undoBtn( els ).listeners.click();
    assert.match( els['expwf-editor-status'].textContent, /Findings: 1/ );
} );

test( 'discard clears the canvas and rebuilds stages and labels, and publish state follows the reloaded state', async () => {
    const api = fakeApi( { save: { ok: false, findings: [] } } );
    const { res, els, log, host } = setup( true, api );
    const [ , , publishBtn ] = els['expwf-toolbar'].children;
    const oldBox = host['1'], cleared = log.cleared;
    assert.ok( log.labels['1:0'] );
    res.discardDialog();
    els['expwf-toolbar'].children.at( -1 ).children[1].listeners.click();
    assert.equal( log.cleared, cleared + 1 );
    assert.notEqual( host['1'], oldBox );
    assert.ok( log.labels['1:0'] );
    assert.equal( publishBtn.disabled, true );
    await res.save();
    assert.equal( publishBtn.disabled, true );
} );

test( 'publish is blocked while the graph has unsaved edits', async () => {
    const api = fakeApi( { save: { ok: true, findings: [], version: 4 } } );
    const { res, els, log } = setup( true, api );
    const [ , , publishBtn ] = els['expwf-toolbar'].children;
    await res.save();
    assert.equal( publishBtn.disabled, false );
    cvOf( res ).moveTo( '1', 999, 999 );
    log.handlers.nodeMoved( 1 );
    assert.equal( publishBtn.disabled, true );
    assert.equal( await res.publish(), null );
    assert.equal( api.calls.length, 1 );
} );

test( 'renaming a transition refreshes its edge label', () => {
    const { res, els, log } = setup();
    res.refreshLabels();
    log.handlers.nodeSelected( 1 );
    res.selectTransition( 1, 0 );
    const input = findField( els['expwf-panel'], 'Name' ).children[1];
    input.value = 'Renamed edge';
    input.listeners.change();
    assert.equal( log.labels['1:0'].text, 'Renamed edge' );
} );

const flush = () => new Promise( ( r ) => setImmediate( r ) );

test( 'binding chips: toggle and delete call the server and update the chips', async () => {
    const api = fakeApi( { bindingDelete: { ok: true, findings: [] } } );
    const { res, els } = setup( true, api );
    const host = els['expwf-bindings'];
    const chip = host.children[0];
    assert.ok( chip.classes.includes( 'expwf-chip' ) );
    const sw = chip.children[1];
    sw.checked = false;
    sw.listeners.change();
    await flush();
    assert.deepEqual( api.calls[0], [ 'bindingToggle', { id: 5, enabled: 0 } ] );
    assert.equal( res.conf.bindings[0].enabled, false );
    host.children[0].children[2].listeners.click();
    await flush();
    assert.deepEqual( api.calls[1], [ 'bindingDelete', { id: 5 } ] );
    assert.equal( res.conf.bindings.length, 0 );
    assert.ok( !host.children.some( ( c ) => c.classes.includes( 'expwf-chip' ) ) );
} );

test( 'binding form saves a rule, shows warnings and adds a chip', async () => {
    const api = fakeApi( { bindingSave: { ok: true, findings: [], id: 9 } } );
    const { res, els } = setup( true, api );
    const host = els['expwf-bindings'];
    host.children[host.children.length - 1].listeners.click();
    const form = host.children[host.children.length - 1];
    assert.ok( form.classes.includes( 'expwf-binding-form' ) );
    const classRadios = form.children[0].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    const article = classRadios.children[1].children[0];
    assert.equal( article.attrs.value, 'article' );
    article.checked = true;
    article.listeners.change();
    form.children[4].children[1].value = '3';
    form.children[9].listeners.click();
    await flush();
    assert.equal( api.calls[0][0], 'bindingSave' );
    assert.equal( api.calls[0][1].definition, 'news_article' );
    assert.equal( api.calls[0][1].class, 'article' );
    assert.equal( api.calls[0][1].priority, '3' );
    assert.equal( api.calls[0][1].enabled, '1' );
    assert.equal( res.conf.bindings[1].id, 9 );
    assert.equal( host.children.filter( ( c ) => c.classes.includes( 'expwf-chip' ) ).length, 2 );
    assert.ok( !host.children.some( ( c ) => c.classes.includes( 'expwf-binding-form' ) ) );
} );

test( 'binding form: the Gates radios send the operation, the hint shows for other operations, the rule text names it', async () => {
    const api = fakeApi( { bindingSave: { ok: true, findings: [], id: 9 } } );
    const { res, els } = setup( true, api );
    const host = els['expwf-bindings'];
    host.children.at( -1 ).listeners.click();
    const form = host.children.at( -1 );
    const gates = form.children[7].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    const hint = form.children[8];
    assert.deepEqual( gates.children.map( ( r ) => r.children[0].attrs.value ), [ 'publish', 'delete', 'move', 'hide', 'removelocation', 'register' ] );
    assert.equal( gates.children[0].children[0].checked, true, 'publishing is the default' );
    assert.equal( hint.attrs.hidden, 'hidden' );
    const del = gates.children[1].children[0];
    del.checked = true;
    del.listeners.change();
    assert.ok( !( 'hidden' in hint.attrs ) || hint.attrs.hidden === null, 'the hint shows' );
    form.children[9].listeners.click();
    await flush();
    assert.equal( api.calls[0][1].operation, 'delete' );
    assert.equal( res.conf.bindings[1].operation, 'delete' );
    const texts = host.children.filter( ( c ) => c.classes.includes( 'expwf-chip' ) ).map( ( c ) => JSON.stringify( walkText( c ) ) );
    assert.ok( texts[1].includes( 'gates: Deleting' ), texts[1] );
    assert.ok( !texts[0].includes( 'gates:' ), 'an existing rule without an operation keeps its text' );
} );

test( 'binding form: Registering an account is offered, sent, shown with its own hint and named in the rule text', async () => {
    const api = fakeApi( { bindingSave: { ok: true, findings: [], id: 9 } } );
    const { res, els } = setup( true, api );
    const host = els['expwf-bindings'];
    host.children.at( -1 ).listeners.click();
    const form = host.children.at( -1 );
    const gates = form.children[7].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    const hint = form.children[8];
    const reg = gates.children.find( ( r ) => r.children[0].attrs.value === 'register' ).children[0];
    reg.checked = true;
    reg.listeners.change();
    assert.ok( !( 'hidden' in hint.attrs ) || hint.attrs.hidden === null, 'the hint shows' );
    assert.equal( hint.textContent, 'A published stage enables the account, a closed stage keeps it disabled.' );
    const del = gates.children.find( ( r ) => r.children[0].attrs.value === 'delete' ).children[0];
    del.checked = true;
    del.listeners.change();
    assert.match( hint.textContent, /^For an operation other than publishing/ );
    reg.checked = true;
    reg.listeners.change();
    form.children[9].listeners.click();
    await flush();
    assert.equal( api.calls[0][1].operation, 'register' );
    const texts = host.children.filter( ( c ) => c.classes.includes( 'expwf-chip' ) ).map( ( c ) => JSON.stringify( walkText( c ) ) );
    assert.ok( texts[1].includes( 'gates: Registering an account' ), texts[1] );
} );

test( 'binding form: publishing is sent by default', async () => {
    const api = fakeApi( { bindingSave: { ok: true, findings: [], id: 9 } } );
    const { els } = setup( true, api );
    const host = els['expwf-bindings'];
    host.children.at( -1 ).listeners.click();
    host.children.at( -1 ).children[9].listeners.click();
    await flush();
    assert.equal( api.calls[0][1].operation, 'publish' );
} );

test( 'binding form: the start choice defaults to publishing and posts no start_state', async () => {
    const api = fakeApi( { bindingSave: { ok: true, findings: [], id: 9 } } );
    const { res, els } = setup( true, api );
    const host = els['expwf-bindings'];
    host.children.at( -1 ).listeners.click();
    const form = host.children.at( -1 );
    const start = form.children[6].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    assert.deepEqual( start.children.map( ( r ) => r.children[0].attrs.value ), [ 'publish', 'state' ] );
    assert.equal( start.children[0].children[0].checked, true );
    form.children[9].listeners.click();
    await flush();
    assert.ok( !( 'start_state' in api.calls[0][1] ), 'nothing is posted for the default' );
    assert.equal( api.calls[0][1].operation, 'publish' );
    assert.ok( !( 'start_state' in res.conf.bindings[1] ) );
} );

test( 'binding form: a state start posts start_state and operation publish, hides the Gates, and the rule text names the state', async () => {
    const api = fakeApi( { bindingSave: { ok: true, findings: [], id: 9 } } );
    const { res, els } = setup( true, api, null, { stateGroups: [ { identifier: 'wf_news_article', name: 'Own', states: { a: 'A' } }, { identifier: 'rights', name: 'Rights', states: { cleared: 'Cleared', open: 'Open' } } ] } );
    const host = els['expwf-bindings'];
    host.children.at( -1 ).listeners.click();
    const form = host.children.at( -1 );
    const startWrap = form.children[6];
    const start = startWrap.children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    const stateBox = startWrap.children[2];
    assert.equal( stateBox.attrs.hidden, 'hidden' );
    const gates = form.children[7].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    const del = gates.children[1].children[0];
    del.checked = true;
    del.listeners.change();
    const pick = start.children[1].children[0];
    pick.checked = true;
    pick.listeners.change();
    assert.equal( form.children[7].attrs.hidden, 'hidden', 'Gates hidden' );
    assert.ok( !( 'hidden' in stateBox.attrs ) || stateBox.attrs.hidden === null );
    const groupList = stateBox.children[0].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    assert.deepEqual( groupList.children.map( ( r ) => r.children[0].attrs.value ), [ 'rights' ], 'the own group is left out' );
    form.children[9].listeners.click();
    await flush();
    assert.equal( api.calls.length, 0, 'no group and state chosen yet: nothing is saved' );
    groupList.children[0].children[0].checked = true;
    groupList.children[0].children[0].listeners.change();
    const stateList = stateBox.children[1].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    assert.deepEqual( stateList.children.map( ( r ) => r.children[0].attrs.value ), [ 'cleared', 'open' ] );
    stateList.children[0].children[0].checked = true;
    stateList.children[0].children[0].listeners.change();
    form.children[9].listeners.click();
    await flush();
    assert.equal( api.calls[0][1].start_state, 'rights/cleared' );
    assert.equal( api.calls[0][1].operation, 'publish' );
    assert.equal( res.conf.bindings[1].start_state, 'rights/cleared' );
    const texts = host.children.filter( ( c ) => c.classes.includes( 'expwf-chip' ) ).map( ( c ) => JSON.stringify( walkText( c ) ) );
    assert.ok( texts[1].includes( 'starts at state rights/cleared' ), texts[1] );
    assert.ok( !texts[0].includes( 'starts at state' ) );
} );

test( 'binding form: without a usable state group the state choice names the gap and blocks the save', async () => {
    const api = fakeApi( { bindingSave: { ok: true, findings: [], id: 9 } } );
    const { els } = setup( true, api, null, { stateGroups: [ { identifier: 'wf_news_article', name: 'Own', states: { a: 'A' } } ] } );
    const host = els['expwf-bindings'];
    host.children.at( -1 ).listeners.click();
    const form = host.children.at( -1 );
    const pick = form.children[6].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) ).children[1].children[0];
    pick.checked = true;
    pick.listeners.change();
    assert.match( JSON.stringify( walkText( form.children[6] ) ), /Create a state group first/ );
    form.children[9].listeners.click();
    await flush();
    assert.equal( api.calls.length, 0 );
    assert.ok( els['expwf-editor-status'].textContent.includes( 'Create a state group first' ) );
} );

test( 'binding form: the class filter hides rows, the content search fills the subtree, section and language are radios', async () => {
    const api = fakeApi( { bindingSave: { ok: true, findings: [], id: 9 } } );
    api.call = ( fn, args ) => { api.calls.push( [ fn, args ] ); return Promise.resolve( { SearchResult: [ { name: 'Referenz', class_name: 'Folder', main_node_id: 17286 } ] } ); };
    const { els } = setup( true, api );
    const host = els['expwf-bindings'];
    host.children.at( -1 ).listeners.click();
    const form = host.children.at( -1 );
    const filter = form.children[0].children.find( ( c ) => c.classes.includes( 'expwf-radio-filter' ) );
    const list = form.children[0].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) );
    assert.equal( list.children.length, 3, 'any, article, folder' );
    filter.value = 'fold';
    filter.listeners.input();
    assert.equal( list.children[1].attrs.hidden, 'hidden' );
    assert.ok( !( 'hidden' in list.children[0].attrs ), 'the chosen row (any) stays visible' );
    assert.ok( !( 'hidden' in list.children[2].attrs ) || list.children[2].attrs.hidden === null );
    const subtree = form.children[1];
    const row = subtree.children.find( ( c ) => c.classes.includes( 'expwf-test-search-row' ) );
    row.children[0].value = 'Referenz';
    row.children[1].listeners.click();
    await flush();
    const hits = subtree.children.find( ( c ) => c.classes.includes( 'expwf-test-hits' ) );
    hits.children[0].children[0].listeners.click();
    assert.equal( subtree.children[1].value, '17286' );
    const section = form.children[2].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) ).children[1].children[0];
    section.checked = true;
    section.listeners.change();
    const language = form.children[3].children.find( ( c ) => c.classes.includes( 'expwf-radio-list' ) ).children[1].children[0];
    language.checked = true;
    language.listeners.change();
    form.children[9].listeners.click();
    await flush();
    const sent = api.calls.find( ( c ) => c[0] === 'bindingSave' )[1];
    assert.deepEqual( [ sent.class, sent.subtree, sent.section, sent.language ], [ '', '17286', '1', 'ger-DE' ] );
} );

test( 'after publishing, Publish is disabled and the header names the published version once', async () => {
    const api = fakeApi( { save: { ok: true, findings: [], version: 4, creator: 'Ann Admin' }, publish: { ok: true, findings: [] } } );
    const { res, els } = setup( true, api );
    const publishBtn = els['expwf-toolbar'].children[2];
    res.model['1'].name = 'X';
    await res.save();
    assert.equal( res.conf.versions[0].creator, 'Ann Admin' );
    assert.equal( publishBtn.disabled, false );
    await res.publish();
    assert.equal( publishBtn.disabled, true );
    const text = JSON.stringify( walkText( els['expwf-header'] ) );
    assert.equal( ( text.match( /v4/g ) || [] ).length, 1, text );
} );

function walkText( node ) {
    const kids = node.children || [];
    return kids.length ? kids.flatMap( walkText ) : [ node.textContent || '' ];
}

test( 'a failed binding save keeps the form and reports the error', async () => {
    const api = fakeApi( { bindingSave: { ok: false, findings: [], error: 'No.' } } );
    const { res, els } = setup( true, api );
    const host = els['expwf-bindings'];
    host.children[host.children.length - 1].listeners.click();
    host.children[host.children.length - 1].children[9].listeners.click();
    await flush();
    assert.equal( res.conf.bindings.length, 1 );
    assert.ok( els['expwf-editor-status'].textContent.includes( 'No.' ) );
    assert.ok( host.children.some( ( c ) => c.classes.includes( 'expwf-binding-form' ) ) );
} );

test( 'discard restores the last saved state and conf follows a save', async () => {
    const api = fakeApi( { save: { ok: true, findings: [], identifier: 'saved_id', version: 7 } } );
    const { res, els } = setup( true, api );
    const publishBtn = els['expwf-toolbar'].children[2];
    res.model['1'].name = 'X';
    await res.save();
    assert.deepEqual( [ res.conf.identifier, res.conf.version, res.conf.status ], [ 'saved_id', 7, 'draft' ] );
    res.model['1'].name = 'Y';
    res.discardDialog();
    els['expwf-toolbar'].children.at( -1 ).children[1].listeners.click();
    assert.equal( res.model['1'].name, 'X' );
    assert.equal( publishBtn.disabled, false );
} );

test( 'the definition panel edits name and start, and renaming the start stage moves start', async () => {
    const api = fakeApi( {} );
    const { res, els, log } = setup( true, api );
    const panel = els['expwf-panel'];
    const labels = panel.children.filter( ( c ) => c.classes.includes( 'expwf-field' ) ).map( ( c ) => c.children[0].textContent );
    assert.deepEqual( labels.slice( 0, 3 ), [ 'Identifier', 'Name', 'Start stage' ] );
    const fields = panel.children.filter( ( c ) => c.classes.includes( 'expwf-field' ) );
    const box = fields[3].children[0].children[0];
    assert.equal( fields[3].children[0].children[1].textContent.trim(), 'Share comments with webhooks' );
    assert.equal( box.checked, false );
    box.checked = true;
    box.listeners.change();
    assert.equal( res.isDirty(), true );
    const nameInput = findField( panel, 'Name' ).children[1];
    nameInput.value = 'My flow';
    nameInput.listeners.change();
    const startId = Object.keys( res.model ).find( ( id ) => res.model[id].id === definition.start );
    log.handlers.nodeSelected( startId );
    const idInput = findField( els['expwf-panel'], 'Identifier' ).children[1];
    idInput.value = 'renamed_start';
    idInput.listeners.change();
    await res.validate();
    const sent = api.calls.at( -1 )[1].definition;
    assert.equal( sent.name, 'My flow' );
    assert.equal( sent.start, 'renamed_start' );
} );

test( 'a binding needs a saved identifier', async () => {
    const api = fakeApi( {} );
    const { res, els } = setup( true, api );
    res.conf.identifier = '';
    res.toggleBindingForm();
    const form = res.bindingsHost.children.at( -1 );
    form.children.find( ( c ) => c.textContent === 'Add binding' ).listeners.click();
    assert.equal( api.calls.length, 0 );
    assert.equal( els['expwf-editor-status'].textContent, 'Save the workflow first.' );
} );

test( 'testChoices offers transition ids, or done/failed at a job stage', () => {
    const def = { transitions: [
        { id: 'a', from: 's', to: 't', by: 'person' },
        { id: 'j1', from: 'w', to: 'x', by: 'job', on: 'done' },
        { id: 'j2', from: 'w', to: 'y', by: 'job', on: 'failed' },
        { id: 'tm', from: 'w', to: 'z', by: 'timer' }
    ] };
    assert.deepEqual( editorJs.testChoices( def, 's' ), [ 'a' ] );
    assert.deepEqual( editorJs.testChoices( def, 'w' ), [ 'done', 'failed' ] );
    assert.deepEqual( editorJs.testChoices( def, 'none' ), [] );
} );

test( 'a new transition says how to connect it', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'person' );
    assert.ok( els['expwf-editor-status'].textContent.includes( tr.id ) );
    assert.match( els['expwf-editor-status'].textContent, /drag from its new output/ );
} );

test( 'the start stage is a radio group of the stages on the canvas, not a select', async () => {
    const api = fakeApi( {} );
    const { res, els } = setup( true, api );
    const group = findField( els['expwf-panel'], 'Start stage' ).children[1];
    assert.notEqual( group.tag, 'select' );
    const boxes = group.children.map( ( row ) => row.children[0] );
    for ( const b of boxes ) assert.equal( b.attrs.type, 'radio' );
    const values = boxes.map( ( b ) => b.value );
    for ( const id of Object.keys( res.model ) ) assert.ok( values.includes( res.model[id].id ) );
    assert.equal( boxes.find( ( b ) => b.checked ).value, definition.start );
    const other = boxes.find( ( b ) => b.value !== definition.start );
    other.checked = true;
    other.listeners.change();
    assert.equal( res.isDirty(), true );
    await res.validate();
    assert.equal( api.calls.at( -1 )[1].definition.start, other.value );
} );

test( 'field labels point at their controls and choice groups are named', () => {
    const { els, log } = setup();
    for ( const name of [ 'Identifier', 'Name' ] ) {
        const f = findField( els['expwf-panel'], name );
        assert.ok( f.children[0].attrs.for, name );
        assert.equal( f.children[0].attrs.for, f.children[1].attrs.id, name );
    }
    const start = findField( els['expwf-panel'], 'Start stage' );
    assert.equal( start.children[1].attrs.role, 'group' );
    assert.equal( start.children[1].attrs['aria-labelledby'], start.children[0].attrs.id );
    log.handlers.nodeSelected( 1 );
    const kind = findField( els['expwf-panel'], 'Kind' );
    assert.equal( kind.children[1].attrs.role, 'group' );
    assert.equal( kind.children[1].attrs['aria-labelledby'], kind.children[0].attrs.id );
} );

const toolbarControls = ( els ) => els['expwf-toolbar'].children.flatMap( ( c ) => ( c.classes && c.classes.includes( 'expwf-tool-group' ) ? c.children : [ c ] ) );

test( 'toolbar, palette and binding buttons are admin4 buttons', () => {
    const { els } = setup();
    for ( const b of toolbarControls( els ) ) assert.ok( b.classes.includes( 'a4-btn' ) );
    for ( const b of els['expwf-palette'].children ) assert.deepEqual( b.classes.slice( 0, 2 ), [ 'a4-btn', 'a4-btn-small' ] );
    assert.deepEqual( els['expwf-palette'].children.map( ( b ) => b.textContent ), [ 'Stage', 'Person transition', 'Job transition', 'Timer transition', 'Object state transition' ] );
    assert.ok( els['expwf-palette'].children[4].classes.includes( 'expwf-by-state' ) );
    assert.ok( els['expwf-palette'].children[2].classes.includes( 'expwf-by-job' ) );
    assert.ok( els['expwf-toolbar'].children[1].classes.includes( 'a4-btn-primary' ) );
    assert.ok( els['expwf-bindings'].children.at( -1 ).classes.includes( 'a4-btn' ) );
} );

test( 'a swatch sets the colour value, as a class and without a free text field', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const color = findField( els['expwf-panel'], 'Colour' );
    const radios = all( color, ( c ) => c.attrs.type === 'radio' );
    assert.equal( radios.length, 6 );
    assert.ok( radios.every( ( r, n ) => r.classes.includes( 'expwf-swatch-' + n ) ) );
    assert.ok( !all( color, ( c ) => c.attrs.type === 'text' ).length );
    assert.ok( radios.every( ( r ) => !( '--expwf-stage-color' in r.props ) ) );
    radios[3].listeners.change();
    assert.equal( res.model['1'].color, '#a53b3b' );
} );

test( 'a free colour survives load and save', async () => {
    const posted = [];
    const { res, log } = setup( true, { post: ( fn, args ) => { posted.push( [ fn, args ] ); return Promise.resolve( { ok: true, findings: [], version: 1 } ); } } );
    res.model['1'].color = '#123456';
    log.handlers.nodeSelected( 1 );
    await res.save();
    const call = posted.find( ( p ) => p[0] === 'save' );
    assert.ok( JSON.stringify( call[1].definition ).includes( '#123456' ) );
} );

test( 'freeCell skips taken cells and stays inside the visible rect', () => {
    const rect = { x: 0, y: 0, width: 900, height: 400 };
    assert.deepEqual( editorJs.freeCell( [], rect ), { x: 0, y: 0 } );
    assert.deepEqual( editorJs.freeCell( [ { x: 0, y: 0 } ], rect ), { x: 360, y: 0 } );
    assert.deepEqual( editorJs.freeCell( [ { x: 0, y: 0 }, { x: 360, y: 0 }, { x: 600, y: 0 } ], rect ), { x: 0, y: 200 } );
    const full = [ 0, 200 ].flatMap( ( y ) => [ 0, 360, 600 ].map( ( x ) => ( { x, y } ) ) );
    assert.equal( editorJs.freeCell( full, rect ).y, 400 );
    assert.deepEqual( editorJs.freeCell( [], { x: 400, y: 250, width: 700, height: 500 } ), { x: 720, y: 400 } );
} );

test( 'a new stage lands in a free cell', () => {
    const { res, log } = setup();
    res.addStage();
    const a = log.added[log.added.length - 1];
    res.addStage();
    const b = log.added[log.added.length - 1];
    assert.notDeepEqual( [ a.x, a.y ], [ b.x, b.y ] );
} );

test( 'a new stage skips an off-grid stage', () => {
    assert.deepEqual( editorJs.freeCell( [ { x: 100, y: 60 } ], { x: 0, y: 0, width: 1100, height: 400 } ), { x: 720, y: 0 } );
} );

test( 'a free colour checks no swatch and survives another edit', async () => {
    const posted = [];
    const { res, els, log } = setup( true, { post: ( fn, args ) => { posted.push( [ fn, args ] ); return Promise.resolve( { ok: true, findings: [], version: 1 } ); } } );
    res.model['1'].color = '#123456';
    log.handlers.nodeSelected( 1 );
    const radios = all( findField( els['expwf-panel'], 'Colour' ), ( c ) => c.attrs.type === 'radio' );
    assert.ok( radios.every( ( r ) => !r.checked ) );
    findField( els['expwf-panel'], 'Name' ).children[1].value = 'Renamed';
    findField( els['expwf-panel'], 'Name' ).children[1].listeners.change();
    await res.save();
    assert.ok( JSON.stringify( posted.find( ( p ) => p[0] === 'save' )[1].definition ).includes( '#123456' ) );
} );

test( 'a number field stores an integer at a dotted path and deletes the key when emptied', () => {
    const { res } = setup();
    const target = {};
    const w = res.field( target, { name: 'author_selects.min', type: 'number', min: 1 }, 1 );
    const input = w.children.find( ( c ) => c.attrs.type === 'number' );
    assert.equal( w.children[0].attrs.for, input.attrs.id );
    assert.equal( input.attrs.min, '1' );
    input.value = '3';
    input.listeners.change();
    assert.deepEqual( target, { author_selects: { min: 3 } } );
    input.value = 'abc';
    input.listeners.change();
    assert.equal( target.author_selects.min, 3 );
    input.value = '0';
    input.listeners.change();
    assert.equal( target.author_selects.min, 1 );
    input.value = '';
    input.listeners.change();
    assert.equal( target.author_selects.min, undefined );
    assert.ok( !( 'min' in target.author_selects ) );
} );

test( 'a toggle stores true and deletes the key when off', () => {
    const { res } = setup();
    const target = { flag: true };
    const w = res.field( target, { name: 'flag', type: 'toggle' }, 1 );
    const input = w.children.find( ( c ) => c.attrs.type === 'checkbox' );
    assert.equal( input.checked, true );
    assert.equal( w.children[0].attrs.for, input.attrs.id );
    input.checked = false;
    input.listeners.change();
    assert.ok( !( 'flag' in target ) );
    input.checked = true;
    input.listeners.change();
    assert.equal( target.flag, true );
} );

test( 'a segment is a button group with aria-pressed and disabled options', () => {
    const { res } = setup();
    const target = { mode: 'b' };
    const w = res.field( target, { name: 'mode', type: 'segment', options: [ { id: 'a', name: 'A' }, { id: 'b', name: 'B' }, { id: 'c', name: 'C', disabled: true, title: 'Not now' } ] }, 1 );
    const group = w.children.find( ( c ) => c.attrs.role === 'group' );
    assert.equal( group.attrs['aria-labelledby'], w.children[0].attrs.id );
    const buttons = group.children;
    assert.ok( buttons.every( ( b ) => b.tag === 'button' && b.attrs.type === 'button' ) );
    assert.deepEqual( buttons.map( ( b ) => b.attrs['aria-pressed'] ), [ 'false', 'true', 'false' ] );
    assert.equal( buttons[2].attrs.disabled, 'disabled' );
    assert.equal( buttons[2].attrs.title, 'Not now' );
    buttons[0].listeners.click();
    assert.equal( target.mode, 'a' );
} );

test( 'a group renders its nested fields against the same target', () => {
    const { res } = setup();
    const target = {};
    const w = res.field( target, { name: 'author_selects', type: 'group', fields: [ { name: 'author_selects.min', type: 'number' }, { name: 'extra', type: 'toggle' } ] }, 1 );
    assert.ok( w.children[0].textContent.length > 0 );
    assert.equal( w.attrs.role, 'group' );
    assert.equal( w.attrs['aria-labelledby'], w.children[0].attrs.id );
    const inputs = [];
    ( function walk( e ) { if ( e.attrs && e.attrs.type ) inputs.push( e ); e.children.forEach( walk ); } )( w );
    assert.equal( inputs.length, 2 );
    inputs[0].value = '2';
    inputs[0].listeners.change();
    assert.equal( target.author_selects.min, 2 );
    inputs[1].checked = true;
    inputs[1].listeners.change();
    assert.equal( target.extra, true );
} );

test( 'a disabled or already pressed segment button does not change the model', () => {
    const { res } = setup();
    const target = { mode: 'b' };
    const w = res.field( target, { name: 'mode', type: 'segment', options: [ { id: 'a', name: 'A' }, { id: 'b', name: 'B' }, { id: 'c', name: 'C', disabled: true } ] }, 1 );
    const buttons = w.children.find( ( c ) => c.attrs.role === 'group' ).children;
    buttons[2].listeners.click();
    assert.equal( target.mode, 'b' );
    target.mode = 'changed-elsewhere';
    buttons[1].listeners.click();
    assert.equal( target.mode, 'changed-elsewhere' );
} );

test( 'a number field is an integer input with step 1', () => {
    const { res } = setup();
    const w = res.field( {}, { name: 'n', type: 'number' }, 1 );
    assert.equal( w.children.find( ( c ) => c.attrs.type === 'number' ).attrs.step, '1' );
} );

function nestedLabels( e, out = [] ) {
    if ( e.tag === 'label' || ( e.classes && e.classes.includes( 'expwf-field-label' ) ) ) { out.push( e.textContent ); }
    ( e.children || [] ).forEach( ( c ) => nestedLabels( c, out ) );
    return out;
}

function findInputs( e, out = [] ) {
    if ( e.attrs && e.attrs.type ) { out.push( e ); }
    ( e.children || [] ).forEach( ( c ) => findInputs( c, out ) );
    return out;
}

test( 'setting minimum votes stores quorum.min 2', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 4 );
    res.selectTransition( 4, 0 );
    const w = findField( els['expwf-panel'], 'Minimum votes' );
    const input = w.children.find( ( c ) => c.attrs.type === 'number' );
    input.value = '2';
    input.listeners.change();
    assert.deepEqual( res.model['4'].transitions[0].quorum, { min: 2 } );
} );

test( 'author selection min, max and groups write nested keys', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 4 );
    res.selectTransition( 4, 0 );
    const panel = els['expwf-panel'];
    const group = panel.children.find( ( c ) => c.classes.includes( 'expwf-group' ) );
    const inputs = findInputs( group );
    const numbers = inputs.filter( ( i ) => i.attrs.type === 'number' );
    numbers[0].value = '1';
    numbers[0].listeners.change();
    numbers[1].value = '3';
    numbers[1].listeners.change();
    const box = inputs.find( ( i ) => i.attrs.type === 'checkbox' );
    box.checked = true;
    box.listeners.change();
    assert.deepEqual( res.model['4'].transitions[0].author_selects, { min: 1, max: 3, from_groups: [ 7 ] } );
} );

test( 'a draft stage transition panel shows no review options', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 3 );
    res.selectTransition( 3, 0 );
    const texts = nestedLabels( els['expwf-panel'] );
    [ 'Minimum votes', 'Veto', 'Reviewer chosen by the author', 'Reviewers may edit' ].forEach( ( l ) => assert.ok( !texts.includes( l ), l ) );
} );

test( 'an emptied author selection leaves no empty object in the saved definition', () => {
    const g = convert.toGraph( definition );
    const node = g.nodes.find( ( n ) => n.stage.id === 'review' );
    node.stage.transitions[0].author_selects = {};
    node.stage.transitions[0].quorum = {};
    const out = convert.fromGraph( g.nodes, g.edges, { identifier: 'x', name: 'x', start: definition.start } );
    const t = out.transitions.find( ( x ) => x.id === 'approve' );
    assert.ok( !( 'author_selects' in t ) );
    assert.ok( !( 'quorum' in t ) );
} );

test( 'switching a person transition to timer keeps its identity, recolours the arrow and asks for the date attribute', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'person' );
    tr.name = 'Publish';
    const index = res.model['1'].transitions.length - 1;
    log.handlers.connect( '1', index, '2' );
    res.selectTransition( 1, index );
    const panel = els['expwf-panel'];
    const by = findField( panel, 'Fired by' );
    const buttons = by.children[1].children;
    assert.deepStrictEqual( buttons.map( ( b ) => b.textContent ), [ 'Person', 'Job', 'Timer', 'Object state', 'Condition', 'External callback', 'All translations finished' ] );
    assert.equal( buttons[1].attrs.disabled, 'disabled' );
    assert.equal( buttons[1].attrs.title, 'The stage needs a job action first.' );
    buttons[2].listeners.click();
    const now = res.model['1'].transitions[index];
    assert.equal( now.by, 'timer' );
    assert.equal( now.id, tr.id );
    assert.equal( now.name, 'Publish' );
    assert.deepStrictEqual( now.at, { after: 'P1D' } );
    assert.ok( findField( els['expwf-panel'], 'Fires' ) );
    assert.equal( findField( els['expwf-panel'], 'Fired by' ).children[1].children[2].attrs['aria-pressed'], 'true' );
    assert.equal( log.labels['1:' + index].by, 'timer' );
    findField( els['expwf-panel'], 'Fired by' ).children[1].children[0].listeners.click();
    const back = res.model['1'].transitions[index];
    assert.equal( back.by, 'person' );
    assert.ok( !( 'at' in back ) );
    assert.equal( log.labels['1:' + index].by, 'person' );
    assert.equal( log.labels['1:' + index].text, 'Publish' );
} );

test( 'the description field writes the stage description and the box shows it', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 4 );
    const input = findField( els['expwf-panel'], 'Description' ).children[1];
    input.value = 'Check the facts';
    input.listeners.change();
    assert.equal( res.model['4'].description, 'Check the facts' );
} );

test( 'the workflow panel chooses the state group and the stage panel shows group and state or the creation notice', () => {
    const { res, els, log } = setup();
    const grp = findField( els['expwf-panel'], 'State group' );
    assert.equal( grp.children[1].attrs.role, 'group' );
    const radios = grp.children[1].children.map( ( l ) => l.children[0] );
    assert.deepEqual( radios.map( ( r ) => r.value ), [ '', 'editorial' ] );
    assert.equal( radios[0].checked, true );
    radios[1].checked = true;
    radios[1].listeners.change();
    assert.equal( res.isDirty(), true );
    const lineText = () => els['expwf-panel'].children.find( ( c ) => c.classes.includes( 'expwf-state-line' ) ).children.map( ( c ) => c.textContent ).join( '' );
    res.model[Object.keys( res.model )[0]].id = 'approved';
    assert.equal( res.stateLine( 'approved' ), 'Editorial workflow / Approved' );
    assert.equal( res.stateLine( 'legal' ), 'The state "legal" will be created when the workflow is published.' );
    log.handlers.nodeSelected( Object.keys( res.model )[0] );
    assert.equal( lineText(), 'Object state: Editorial workflow / Approved' );
} );

test( 'the own group writes an empty state_group', () => {
    const { res, els } = setup();
    const grp = findField( els['expwf-panel'], 'State group' );
    const radios = grp.children[1].children.map( ( l ) => l.children[0] );
    radios[1].checked = true; radios[1].listeners.change();
    const again = findField( els['expwf-panel'], 'State group' ).children[1].children.map( ( l ) => l.children[0] );
    again[0].checked = true; again[0].listeners.change();
    assert.equal( res.stateLine( 'x' ).includes( 'will be created' ), true );
    assert.equal( again[0].value, '' );
    assert.equal( res.stateLine( 'approved' ).includes( 'will be created' ), true );
} );

/* Action picker. */
function walk( node, fn ) { fn( node ); ( node.children || [] ).forEach( ( c ) => walk( c, fn ) ); }
function all( node, pred ) { const out = []; walk( node, ( n ) => { if ( pred( n ) ) out.push( n ); } ); return out; }
function actionsOf( panel, label ) { return findField( panel, label ); }
function addButton( panel, label, text ) { return all( actionsOf( panel, label ), ( n ) => n.tag === 'button' && n.textContent === 'Action ' + text )[0]; }
function rowsOf( panel, label ) { return all( actionsOf( panel, label ), ( n ) => n.classes.includes( 'expwf-action-row' ) ); }
function stageById( res, id ) { return res.model[Object.keys( res.model ).filter( ( k ) => res.model[k].id === id )[0]]; }
function selectStage( log, res, id ) { log.handlers.nodeSelected( Object.keys( res.model ).filter( ( k ) => res.model[k].id === id )[0] ); }
function checkbox( row, text ) { return all( row, ( n ) => n.classes.includes( 'expwf-choice' ) && n.children[1].textContent === text )[0].children[0]; }

test( 'adding notify and ticking the author stores the action with its recipients', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Notify' ).listeners.click();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'notify' } ] );
    const row = rowsOf( els['expwf-panel'], 'Actions on entering' )[0];
    const box = checkbox( row, 'Author' );
    box.checked = true;
    box.listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'notify', params: { to: [ 'author' ] } } ] );
    assert.equal( res.isDirty(), true );
} );

test( 'a token the checkboxes do not cover stays in the list', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = [ { action: 'notify', params: { to: [ 'user:5' ] } } ];
    log.handlers.nodeSelected( Object.keys( res.model ).filter( ( k ) => res.model[k].id === 'manual' )[0] );
    const box = checkbox( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], 'Owner' );
    box.checked = true;
    box.listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter[0].params.to, [ 'user:5', 'owner' ] );
} );

test( 'an action outside the config is one raw row and saves unchanged', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    const entry = { action: 'ext.foo', params: { x: 1 } };
    stageById( res, 'manual' ).on_enter = [ entry ];
    selectStage( log, res, 'manual' );
    const rows = rowsOf( els['expwf-panel'], 'Actions on entering' );
    assert.equal( rows.length, 1 );
    assert.ok( rows[0].classes.includes( 'expwf-action-raw' ) );
    assert.equal( all( rows[0], ( n ) => n.tag === 'textarea' )[0].value, JSON.stringify( entry ) );
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'ext.foo', params: { x: 1 } } ] );
} );

test( 'notify with an extra key renders raw and stays unchanged', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = [ { action: 'notify', params: { to: [ 'author' ], cc: 'x' } } ];
    selectStage( log, res, 'manual' );
    const rows = rowsOf( els['expwf-panel'], 'Actions on entering' );
    assert.ok( rows[0].classes.includes( 'expwf-action-raw' ) );
    assert.ok( all( rows[0], ( n ) => n.classes.includes( 'expwf-action-remove' ) ).length === 1 );
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'notify', params: { to: [ 'author' ], cc: 'x' } } ] );
} );

test( 'an outward action row carries the outward mark', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Webhook' ).listeners.click();
    const row = rowsOf( els['expwf-panel'], 'Actions on entering' )[0];
    assert.equal( all( row, ( n ) => n.classes.includes( 'expwf-outward-mark' ) ).length, 1 );
    addButton( els['expwf-panel'], 'Actions on entering', 'Hide' ).listeners.click();
    const rows = rowsOf( els['expwf-panel'], 'Actions on entering' );
    assert.equal( all( rows[1], ( n ) => n.classes.includes( 'expwf-outward-mark' ) ).length, 0 );
    assert.equal( all( rows[1], ( n ) => n.classes.includes( 'expwf-param' ) ).length, 0 );
} );

test( 'removing the last action deletes the key, removing the last param deletes params', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Notify' ).listeners.click();
    let box = checkbox( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], 'Author' );
    box.checked = true; box.listeners.change();
    box = checkbox( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], 'Author' );
    box.checked = false; box.listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'notify' } ] );
    all( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], ( n ) => n.classes.includes( 'expwf-action-remove' ) )[0].listeners.click();
    assert.equal( 'on_enter' in stageById( res, 'manual' ), false );
} );

test( 'the webhook radio offers every hook as first choice and picks a hook', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Webhook' ).listeners.click();
    const radios = ( ) => all( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], ( n ) => n.classes.includes( 'expwf-choice' ) );
    assert.deepStrictEqual( radios().map( ( r ) => r.children[1].textContent ), [ 'Every matching hook', 'crm', 'slack' ] );
    assert.equal( radios()[0].children[0].checked, true );
    radios()[2].children[0].checked = true; radios()[2].children[0].listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'webhook', params: { hook: 'slack' } } ] );
    const again = radios();
    again[0].children[0].checked = true; again[0].children[0].listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'webhook' } ] );
} );

test( 'a stored value outside the options stays shown and checked; xml attributes list only xml text', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = [ { action: 'expai.draft', params: { prompt_attribute: 'gone' } } ];
    selectStage( log, res, 'manual' );
    const groups = all( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], ( n ) => n.classes.includes( 'expwf-param' ) );
    const texts = ( g ) => all( g, ( n ) => n.classes.includes( 'expwf-choice' ) ).map( ( r ) => r.children[1].textContent );
    assert.deepStrictEqual( texts( groups[0] ), [ 'Not set', 'intro', 'body', 'gone' ] );
    assert.equal( all( groups[0], ( n ) => n.classes.includes( 'expwf-choice' ) )[3].children[0].checked, true );
    assert.deepStrictEqual( texts( groups[1] ), [ 'Not set', 'body' ] );
} );

test( 'invalid JSON in a raw row keeps the entry and says so; valid JSON replaces it', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = [ { action: 'ext.foo' } ];
    selectStage( log, res, 'manual' );
    const area = all( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], ( n ) => n.tag === 'textarea' )[0];
    area.value = '{nope';
    area.listeners.change();
    assert.match( els['expwf-editor-status'].textContent, /not valid JSON/ );
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'ext.foo' } ] );
    assert.equal( area.value, '{"action":"ext.foo"}' );
    area.value = '{"action":"hide"}';
    area.listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'hide' } ] );
    assert.equal( rowsOf( els['expwf-panel'], 'Actions on entering' )[0].classes.includes( 'expwf-action-raw' ), false );
} );

test( 'a transition panel lists its actions and the round trip of the fixture is unchanged', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'review' );
    res.selectTransition( Object.keys( res.model ).filter( ( k ) => res.model[k].id === 'review' )[0], 0 );
    const rows = rowsOf( els['expwf-panel'], 'Actions' );
    assert.equal( rows.length, 2 );
    assert.equal( rows.every( ( r ) => !r.classes.includes( 'expwf-action-raw' ) ), true );
    Object.keys( res.model ).forEach( ( k ) => { log.handlers.nodeSelected( k ); res.model[k].transitions.forEach( ( _, i ) => res.selectTransition( k, i ) ); } );
    const out = res.currentDefinition();
    assert.deepStrictEqual( { ...out, layout: undefined }, { ...definition, layout: undefined } );
} );

function rawArea( panel, label, i = 0 ) { return all( rowsOf( panel, label )[i], ( n ) => n.tag === 'textarea' )[0]; }
function idKey( res, id ) { return Object.keys( res.model ).filter( ( k ) => res.model[k].id === id )[0]; }

test( 'a raw row rejects anything that is not an object with an action name', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = [ { action: 'ext.foo' } ];
    selectStage( log, res, 'manual' );
    [ 'null', '5', '{"a":1}', '[1]' ].forEach( ( text ) => {
        els['expwf-editor-status'].textContent = '';
        const area = rawArea( els['expwf-panel'], 'Actions on entering' );
        area.value = text;
        area.listeners.change();
        assert.match( els['expwf-editor-status'].textContent, /not valid JSON/, text );
        assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'ext.foo' } ], text );
    } );
} );

test( 'the whole-list raw row accepts only an array of action objects', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = { odd: true };
    selectStage( log, res, 'manual' );
    const area = rawArea( els['expwf-panel'], 'Actions on entering' );
    area.value = '{"a":1}';
    area.listeners.change();
    assert.match( els['expwf-editor-status'].textContent, /not valid JSON/ );
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, { odd: true } );
    area.value = '[{"action":"hide"}]';
    area.listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'hide' } ] );
} );

test( 'a non-object entry in on_enter does not break the box or the outward marks', () => {
    const { res, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = [ null, 5 ];
    assert.doesNotThrow( () => res.renderPanel() );
    assert.doesNotThrow( () => res.refreshLabels() );
} );

test( 'the free token input keeps the order and never duplicates an own token', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = [ { action: 'notify', params: { to: [ 'user:5', 'author' ] } } ];
    selectStage( log, res, 'manual' );
    const input = all( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], ( n ) => n.classes.includes( 'expwf-tokens-extra' ) )[0];
    input.value = 'user:5, author, group:3';
    input.listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter[0].params.to, [ 'user:5', 'author', 'group:3' ] );
} );

test( 'the mode radio has a not-set choice that deletes the key', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Check translations' ).listeners.click();
    const choices = () => all( all( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], ( n ) => n.classes.includes( 'expwf-param' ) )[1], ( n ) => n.classes.includes( 'expwf-choice' ) );
    assert.deepStrictEqual( choices().map( ( c ) => c.children[1].textContent ), [ 'Not set', 'patch', 'full' ] );
    choices()[2].children[0].checked = true; choices()[2].children[0].listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'expai.translation.check', params: { mode: 'full' } } ] );
    choices()[0].children[0].checked = true; choices()[0].children[0].listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'expai.translation.check' } ] );
} );

test( 'the alias text sets and clears its key', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    addButton( els['expwf-panel'], 'Actions on entering', 'AI draft' ).listeners.click();
    const input = () => all( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], ( n ) => n.tag === 'input' && n.classes.includes( 'expwf-input' ) )[0];
    input().value = 'default'; input().listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'expai.draft', params: { alias: 'default' } } ] );
    input().value = ''; input().listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'expai.draft' } ] );
} );

test( 'the languages checkbox lists the configured languages and stores locales', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Check translations' ).listeners.click();
    const box = checkbox( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], 'German' );
    box.checked = true; box.listeners.change();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter[0].params.languages, [ 'ger-DE' ] );
} );

test( 'removing the middle of three rows keeps the other two', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    stageById( res, 'manual' ).on_enter = [ { action: 'hide' }, { action: 'notify' }, { action: 'unhide' } ];
    selectStage( log, res, 'manual' );
    all( rowsOf( els['expwf-panel'], 'Actions on entering' )[1], ( n ) => n.classes.includes( 'expwf-action-remove' ) )[0].listeners.click();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'hide' }, { action: 'unhide' } ] );
    const b = all( rowsOf( els['expwf-panel'], 'Actions on entering' )[1], ( n ) => n.classes.includes( 'expwf-action-remove' ) )[0];
    b.listeners.click();
    assert.deepStrictEqual( stageById( res, 'manual' ).on_enter, [ { action: 'hide' } ] );
} );

test( 'a transition action list shows the outward mark on its webhook row', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    res.selectTransition( idKey( res, 'manual' ), 0 );
    addButton( els['expwf-panel'], 'Actions', 'Webhook' ).listeners.click();
    assert.deepStrictEqual( res.model[idKey( res, 'manual' )].transitions[0].actions, [ { action: 'webhook' } ] );
    assert.equal( all( rowsOf( els['expwf-panel'], 'Actions' )[0], ( n ) => n.classes.includes( 'expwf-outward-mark' ) ).length, 1 );
} );

test( 'adding a job action to a stage enables the Job trigger of its transitions', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'manual' );
    res.selectTransition( idKey( res, 'manual' ), 0 );
    const jobButton = () => all( els['expwf-panel'], ( n ) => n.classes.includes( 'expwf-segment-button' ) && n.textContent === 'Job' )[0];
    assert.equal( jobButton().attrs.disabled, 'disabled' );
    selectStage( log, res, 'manual' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Run' ).listeners.click();
    res.selectTransition( idKey( res, 'manual' ), 0 );
    assert.equal( jobButton().attrs.disabled, undefined );
} );

function allText( e ) {
    return ( e.textContent || '' ) + ' ' + ( e.children || [] ).map( allText ).join( ' ' );
}

test( 'header shows chips, version and the instances on an older version', () => {
    const { els } = setup();
    const text = allText( els['expwf-header'] );
    assert.match( text, /article/ );
    assert.match( text, /class article/ );
    assert.match( text, /v3 · Published/ );
    assert.match( text, /12 running instances on v2/ );
} );

test( 'header lists instances on older versions in numeric order', () => {
    const { res, els } = setup();
    res.conf.running = { 10: 1, 2: 3 };
    res.renderHeader();
    const text = allText( els['expwf-header'] );
    assert.ok( text.indexOf( 'on v2' ) > -1 && text.indexOf( 'on v2' ) < text.indexOf( 'on v10' ), text );
} );

/* Dirty state by comparison, zoom and delete selected. */
function toolbarButton( els, text ) { return toolbarControls( els ).find( ( c ) => c.textContent === text ); }

test( 'nothing changed: the save button is disabled until the definition differs and again after changing back', () => {
    const { res, els } = setup();
    assert.equal( res.isDirty(), false );
    const save = els['expwf-toolbar'].children.find( ( c ) => c.textContent.startsWith( 'Save as' ) );
    assert.equal( save.disabled, true );
    const input = findField( els['expwf-panel'], 'Name' ).children[1];
    const original = input.value;
    input.value = 'Another name';
    input.listeners.change();
    assert.equal( res.isDirty(), true );
    assert.equal( save.disabled, false );
    input.value = original;
    input.listeners.change();
    assert.equal( res.isDirty(), false );
    assert.equal( save.disabled, true );
} );

test( 'moving a stage makes the editor dirty, moving it back does not; zoom and translate do not', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model )[0], cv = cvOf( res );
    const [ x, y ] = cv.positions()[id];
    cv.moveTo( id, x + 50, y );
    log.handlers.nodeMoved( id );
    assert.equal( res.isDirty(), true );
    cv.moveTo( id, x, y );
    log.handlers.nodeMoved( id );
    assert.equal( res.isDirty(), false );
    cv.zoomBy( 1.2 );
    assert.equal( res.isDirty(), false );
} );

test( 'saving takes a new snapshot', async () => {
    const api = fakeApi( { save: { ok: true, findings: [], version: 4 } } );
    const { res, els } = setup( true, api );
    const input = findField( els['expwf-panel'], 'Name' ).children[1];
    input.value = 'Renamed';
    input.listeners.change();
    assert.equal( res.isDirty(), true );
    await res.save();
    assert.equal( res.isDirty(), false );
} );

test( 'zoom buttons zoom the canvas and leave the editor clean', () => {
    const { res, els, log } = setup();
    toolbarButton( els, 'Zoom in' ).listeners.click();
    assert.equal( log.zoom > 1, true );
    toolbarButton( els, 'Zoom out' ).listeners.click();
    toolbarButton( els, 'Zoom out' ).listeners.click();
    assert.equal( log.zoom < 1, true );
    assert.equal( res.isDirty(), false );
} );

test( 'the fit button asks the canvas to fit and leaves the editor clean', () => {
    const { res, els, log } = setup();
    toolbarButton( els, 'Fit to window' ).listeners.click();
    assert.equal( log.fits, 1 );
    assert.equal( res.isDirty(), false );
} );

test( '+, - and 0 on the focused canvas zoom in, out and fit; with a modifier or in a text field they do nothing', () => {
    const { els, log } = setup();
    const press = ( key, extra ) => { const e = Object.assign( { key, target: { tagName: 'DIV' }, preventDefault() { this.prevented = true; } }, extra ); els['expwf-canvas'].listeners.keydown( e ); return e; };
    assert.equal( press( '+' ).prevented, true );
    assert.ok( log.zoom > 1 );
    press( '-' ); press( '-' );
    assert.ok( log.zoom < 1 );
    press( '0' );
    assert.equal( log.fits, 1 );
    const before = [ log.zoom, log.fits ];
    press( '+', { ctrlKey: true } );
    press( '+', { target: { tagName: 'INPUT' } } );
    assert.deepEqual( [ log.zoom, log.fits ], before );
} );

test( 'delete selected removes the stage and the target of transitions that pointed at it', () => {
    const { res, els, log } = setup();
    const target = Object.keys( res.model ).find( ( id ) => res.currentDefinition().transitions.some( ( t ) => t.to === res.model[id].id ) );
    const stageId = res.model[target].id;
    log.handlers.nodeSelected( target );
    toolbarButton( els, 'Delete selected' ).listeners.click();
    assert.ok( res.model[target], 'asks first' );
    els['expwf-toolbar'].children.at( -1 ).children.find( ( c ) => c.classes.includes( 'a4-btn-danger' ) ).listeners.click();
    assert.equal( res.model[target], undefined );
    const def = res.currentDefinition();
    assert.equal( def.stages.some( ( s ) => s.id === stageId ), false );
    assert.equal( def.transitions.some( ( t ) => t.to === stageId ), false );
    assert.equal( res.isDirty(), true );
} );

test( 'delete selected removes a selected transition and does nothing without a selection', () => {
    const { res, els, log } = setup();
    toolbarButton( els, 'Delete selected' ).listeners.click();
    assert.equal( res.isDirty(), false );
    const id = Object.keys( res.model ).find( ( k ) => res.model[k].transitions.length );
    const before = res.model[id].transitions.length;
    res.selectTransition( id, 0 );
    toolbarButton( els, 'Delete selected' ).listeners.click();
    assert.equal( res.model[id].transitions.length, before - 1 );
    assert.equal( res.isDirty(), true );
} );

test( 'deleting the selected stage clears the selection and shows the empty panel', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model )[0];
    log.handlers.nodeSelected( id );
    toolbarButton( els, 'Delete selected' ).listeners.click();
    els['expwf-toolbar'].children.at( -1 ).children.find( ( c ) => c.classes.includes( 'a4-btn-danger' ) ).listeners.click();
    assert.equal( res.model[id], undefined );
    assert.equal( els['expwf-panel'].children[0].classes.includes( 'expwf-panel-empty' ), true );
    toolbarButton( els, 'Delete selected' ).listeners.click();
    assert.equal( Object.keys( res.model ).length, definition.stages.length - 1 );
} );

test( 'an edit made while the save request is in flight keeps the editor dirty', async () => {
    let release;
    const api = { calls: [], post: () => new Promise( ( r ) => { release = () => r( { ok: true, findings: [], version: 4 } ); } ) };
    const { res, els } = setup( true, api );
    const input = findField( els['expwf-panel'], 'Name' ).children[1];
    input.value = 'First';
    input.listeners.change();
    const pending = res.save();
    input.value = 'Second';
    input.listeners.change();
    release();
    await pending;
    assert.equal( res.isDirty(), true );
} );

test( 'a workflow without identifier can be saved while unchanged', () => {
    const { res, els } = setup( true, null, null, { identifier: '' } );
    assert.equal( res.isDirty(), false );
    const save = els['expwf-toolbar'].children.find( ( c ) => c.textContent.startsWith( 'Save as' ) );
    assert.equal( save.disabled, false );
} );

test( 'a finding whose stage was removed after rendering does not throw when clicked', async () => {
    const tr = definition.transitions[0];
    const api = fakeApi( { validate: { ok: false, findings: [
        { target_type: 'stage', target_id: definition.stages[0].id, text: 'Unreachable' },
        { target_type: 'transition', target_id: tr.id, text: 'Bad edge' } ] } } );
    const fh = fakeEl( 'div' );
    const { res, log } = setup( true, api, null, null, fh );
    res.refreshLabels();
    await res.validate();
    const items = fh.children[1].children;
    delete res.model['1'];
    assert.doesNotThrow( () => items[0].children[0].listeners.click() );
    assert.doesNotThrow( () => items[1].children[0].listeners.click() );
} );

/* Versions section, read-only view of an older version, deleting a draft. */
const versionRows = [ { version: 4, status: 'draft', modified: 1700000000, creator: 'Ann' }, { version: 3, status: 'published', modified: 1690000000, creator: '' },
                      { version: 2, status: 'archived', modified: 1680000000, creator: '' }, { version: 1, status: 'draft', modified: 1670000000, creator: '' } ];

test( 'the Versions section lists every version with state and date and offers delete only on drafts', () => {
    const { els } = setup( true, { post: () => Promise.resolve( { ok: true, findings: [] } ) }, null, { versions: versionRows, versionsTotal: 4, version: 3, nextVersion: 5 } );
    const text = allText( els['expwf-versions'] );
    assert.match( text, /Versions/ );
    assert.match( text, /v4/ );
    assert.match( text, /Draft/ );
    assert.match( text, /2023-11-14/ );
    const rows = els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) ).children;
    assert.equal( rows.length, 4 );
    const deletes = rows.map( ( r ) => r.children.find( ( c ) => c.classes.includes( 'expwf-version-delete' ) ) );
    assert.deepEqual( deletes.map( Boolean ), [ true, false, false, true ] );
    const link = rows[2].children.find( ( c ) => c.tag === 'a' );
    assert.match( link.attrs.href, /expworkflow\/edit\/news_article\/\(version\)\/2$/ );
} );

test( 'the Versions section says when the list is cut', () => {
    const { els } = setup( true, null, null, { versions: versionRows.slice( 0, 2 ), versionsTotal: 4, version: 3 } );
    assert.match( allText( els['expwf-versions'] ), /2 of 4 versions shown/ );
} );

test( 'delete draft asks in the page first, then posts identifier and version and drops the row', async () => {
    const posted = [];
    const { els } = setup( true, { post: ( fn, args ) => { posted.push( [ fn, args ] ); return Promise.resolve( { ok: true, findings: [] } ); } }, null, { versions: versionRows, versionsTotal: 4, version: 3 } );
    const list = () => els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) );
    list().children[3].children.find( ( c ) => c.classes.includes( 'expwf-version-delete' ) ).listeners.click();
    assert.deepEqual( posted, [], 'nothing is posted before the confirmation' );
    const yes = els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-dialog' ) ).children.find( ( c ) => c.classes.includes( 'a4-btn-danger' ) );
    await yes.listeners.click();
    assert.deepEqual( posted, [ [ 'deleteDraft', { identifier: 'news_article', version: 1 } ] ] );
    assert.equal( list().children.length, 3 );
    assert.match( els['expwf-editor-status'].textContent, /Deleted draft v1/ );
} );

test( 'a refused delete keeps the row and shows the server text', async () => {
    const { els } = setup( true, { post: () => Promise.resolve( { ok: false, findings: [], error: 'refused text' } ) }, null, { versions: versionRows, versionsTotal: 4, version: 3 } );
    const list = () => els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) );
    list().children[0].children.find( ( c ) => c.classes.includes( 'expwf-version-delete' ) ).listeners.click();
    await els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-dialog' ) ).children.find( ( c ) => c.classes.includes( 'a4-btn-danger' ) ).listeners.click();
    assert.equal( list().children.length, 4 );
    assert.match( els['expwf-editor-status'].textContent, /refused text/ );
} );

test( 'a read-only version has no save, publish, discard or delete button, a notice, and disabled panel inputs', () => {
    const { res, els, log } = setup( true, { post: () => Promise.resolve( { ok: true, findings: [] } ) }, null, { versions: versionRows, versionsTotal: 4, version: 2, status: 'archived', readOnly: true } );
    const labels = els['expwf-toolbar'].children.map( ( c ) => c.textContent );
    for ( const gone of [ 'Publish', 'Discard' ] ) assert.ok( !labels.includes( gone ), gone );
    assert.ok( !labels.some( ( l ) => /^Save/.test( l ) ), labels.join( '|' ) );
    assert.ok( !labels.includes( 'Delete selected' ) );
    assert.ok( labels.includes( 'Validate' ) );
    assert.equal( els['expwf-palette'].children.length, 0 );
    assert.match( allText( els['expwf-editor-status'] ), /read-only/ );
    assert.equal( res.saveBtn, undefined );
    assert.equal( log.created.readOnly, true, 'the graph does not interact: stages cannot be dragged, connected or deleted' );
    log.handlers.nodeSelected( 1 );
    assert.ok( els['expwf-panel'].children.length > 1, 'the panel shows the selected stage' );
    const walk = ( e, out = [] ) => { if ( e.tag === 'input' || e.tag === 'textarea' || e.tag === 'button' ) out.push( e ); ( e.children || [] ).forEach( ( c ) => walk( c, out ) ); return out; };
    const inputs = walk( els['expwf-panel'] );
    assert.ok( inputs.length > 0 );
    assert.ok( inputs.every( ( i ) => i.disabled === true ), 'every control in the panel is disabled' );
} );

test( 'a read-only version cannot save or publish even if called', async () => {
    const posted = [];
    const { res } = setup( true, { post: ( fn, args ) => { posted.push( fn ); return Promise.resolve( { ok: true, findings: [] } ); } }, null, { versions: versionRows, versionsTotal: 4, version: 2, status: 'archived', readOnly: true } );
    await res.save();
    await res.publish();
    assert.deepEqual( posted, [] );
} );

test( 'saving and publishing refresh the Versions section', async () => {
    const api = { post: ( fn ) => Promise.resolve( fn === 'save' ? { ok: true, findings: [], version: 5, identifier: 'news_article' } : { ok: true, findings: [] } ) };
    const { res, els } = setup( true, api, null, { versions: versionRows, versionsTotal: 4, version: 3, status: 'published', nextVersion: 5 } );
    const rows = () => els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) ).children;
    res.addStage();
    await res.save();
    assert.equal( rows().length, 5 );
    assert.match( allText( rows()[0] ), /v5 · Draft/ );
    await res.publish();
    assert.match( allText( rows()[0] ), /v5 · Published/ );
    assert.match( allText( rows()[2] ), /v3 · Archived/ );
} );

test( 'the box shows the translated stage kind', () => {
    const { res, host } = setup( true, null, { kind_draft: 'Entwurf', kind_waiting: 'Wartend', kind_published: 'Veröffentlicht', kind_closed: 'Geschlossen' } );
    const byKind = ( kind ) => Object.keys( res.model ).find( ( k ) => res.model[k].kind === kind );
    assert.equal( childWith( boxOf( host, byKind( 'waiting' ) ), 'expwf-stage-kind' ).textContent, 'Wartend' );
    assert.equal( childWith( boxOf( host, byKind( 'draft' ) ), 'expwf-stage-kind' ).textContent, 'Entwurf' );
    assert.equal( childWith( boxOf( host, byKind( 'published' ) ), 'expwf-stage-kind' ).textContent, 'Veröffentlicht' );
    assert.equal( childWith( boxOf( host, byKind( 'closed' ) ), 'expwf-stage-kind' ).textContent, 'Geschlossen' );
} );

test( 'remind.to takes a user or group token in its free field, keeps it through save, and a radio replaces it', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'timer' );
    tr.remind = { before: 'P2D', to: 'user:5' };
    res.selectTransition( 1, res.model['1'].transitions.length - 1 );
    const to = findField( els['expwf-panel'], 'Reminder to' );
    const free = to.children.find( ( c ) => hasClass( c, 'expwf-tokens-extra' ) );
    assert.ok( free, 'a free token field beside the radios' );
    assert.equal( free.value, 'user:5' );
    free.value = ' group:3 ';
    free.listeners.change();
    assert.equal( tr.remind.to, 'group:3' );
    assert.deepEqual( res.currentDefinition().transitions.find( ( x ) => x.id === tr.id ).remind, { before: 'P2D', to: 'group:3' } );
    const radios = to.children[1].children.map( ( r ) => r.children[0] );
    radios[0].checked = true;
    radios[0].listeners.change();
    assert.equal( tr.remind.to, 'author' );
    assert.equal( free.value, '' );
    free.value = 'owner';
    free.listeners.change();
    assert.equal( tr.remind.to, 'owner' );
    assert.deepEqual( radios.map( ( r ) => r.checked ), [ false, true, false ] );
    assert.equal( free.value, '' );
} );

test( 'the open draft can be deleted and the editor then loads the workflow anew', async () => {
    const posted = [], went = [];
    const api = { post: ( fn, args ) => { posted.push( [ fn, args ] ); return Promise.resolve( { ok: true, findings: [] } ); } };
    const { els } = setup( true, api, null, { versions: versionRows, versionsTotal: 4, version: 4, status: 'draft' }, null, { navigate: ( url ) => went.push( url ) } );
    const list = () => els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) );
    const del = list().children[0].children.find( ( c ) => c.classes.includes( 'expwf-version-delete' ) );
    assert.ok( del, 'the open draft offers delete' );
    del.listeners.click();
    await els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-dialog' ) ).children.find( ( c ) => c.classes.includes( 'a4-btn-danger' ) ).listeners.click();
    assert.deepEqual( posted, [ [ 'deleteDraft', { identifier: 'news_article', version: 4 } ] ] );
    assert.deepEqual( went, [ '/expworkflow/edit/news_article' ] );
} );

test( 'a refused delete of the open draft stays on the page', async () => {
    const went = [];
    const api = { post: () => Promise.resolve( { ok: false, findings: [], error: 'refused text' } ) };
    const { els } = setup( true, api, null, { versions: versionRows, versionsTotal: 4, version: 4, status: 'draft' }, null, { navigate: ( url ) => went.push( url ) } );
    const list = () => els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) );
    list().children[0].children.find( ( c ) => c.classes.includes( 'expwf-version-delete' ) ).listeners.click();
    await els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-dialog' ) ).children.find( ( c ) => c.classes.includes( 'a4-btn-danger' ) ).listeners.click();
    assert.deepEqual( went, [] );
    assert.match( els['expwf-editor-status'].textContent, /refused text/ );
} );

test( 'the only version, even an open draft, offers no delete', () => {
    const { els } = setup( true, null, null, { versions: [ versionRows[0] ], versionsTotal: 1, version: 4, status: 'draft' } );
    const rows = els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) ).children;
    assert.ok( !rows[0].children.some( ( c ) => c.classes.includes( 'expwf-version-delete' ) ) );
} );

test( 'a read-only version: a click on a box shows its panel, no remove buttons on boxes, binding controls locked', () => {
    const { res, els, host, log } = setup( true, { post: () => Promise.resolve( { ok: true, findings: [] } ) }, null, { versions: versionRows, versionsTotal: 4, version: 2, status: 'archived', readOnly: true } );
    assert.equal( log.created.readOnly, true );
    const box = boxOf( host, '1' );
    assert.equal( typeof box.listeners.click, 'function' );
    box.listeners.click();
    assert.equal( els['expwf-panel'].children[0].textContent, 'Stage' );
    const walk = ( e, out = [] ) => { out.push( e ); ( e.children || [] ).forEach( ( c ) => walk( c, out ) ); return out; };
    for ( const id of Object.keys( res.model ) ) {
        assert.ok( !walk( boxOf( host, id ) ).some( ( e ) => hasClass( e, 'expwf-remove' ) ), 'no remove button in box ' + id );
    }
    const chips = walk( els['expwf-bindings'] );
    assert.ok( chips.filter( ( e ) => hasClass( e, 'expwf-chip-switch' ) ).every( ( e ) => e.disabled === true ) );
    assert.ok( !chips.some( ( e ) => hasClass( e, 'expwf-remove' ) ), 'no binding remove button' );
    assert.ok( !chips.some( ( e ) => e.tag === 'button' && e.textContent === 'Binding' ), 'no add binding button' );
} );

test( 'an editable version keeps box remove buttons and no box click handler', () => {
    const { host, log } = setup();
    assert.equal( log.created.readOnly, false );
    assert.equal( boxOf( host, '1' ).listeners.click, undefined );
} );

test( 'label keys of the editor are literal so the catalogue guard sees them', () => {
    const src = readFileSync( new URL( '../../design/admin4/javascript/expworkflow_editor.js', import.meta.url ), 'utf8' );
    assert.deepEqual( src.match( /\bt\(\s*'[a-z_]*'\s*\+/g ) || [], [] );
} );

/* Labels of opposite transitions are placed by the canvas module (labelOffset), tested in expworkflow_canvas.test.mjs. */
test( 'a workflow is fitted on load; a canvas without a size is left alone', () => {
    const sized = setup( true, null, null, null, null, null, { clientWidth: 900, clientHeight: 560 } );
    assert.equal( sized.log.fits, 1 );
    assert.equal( sized.res.isDirty(), false );
    const unsized = setup();
    assert.equal( unsized.log.fits, 0 );
    assert.equal( unsized.res.fitOnLoad(), false );
} );

test( 'toolbar buttons carry a Bootstrap icon; zoom, fit and delete are icon buttons named by hidden text and title', () => {
    const { els } = setup();
    const iconOf = ( b ) => b.children[0].classes.find( ( c ) => c.startsWith( 'a4-bi-' ) );
    const byText = ( text ) => toolbarControls( els ).find( ( c ) => c.textContent === text );
    assert.deepEqual( [ 'Validate', 'Publish', 'Discard', 'Zoom in', 'Zoom out', 'Fit to window', 'Delete selected' ].map( ( x ) => iconOf( byText( x ) ) ),
        [ 'a4-bi-check2-square', 'a4-bi-upload', 'a4-bi-x-lg', 'a4-bi-plus-lg', 'a4-bi-dash', 'a4-bi-arrows-move', 'a4-bi-trash' ] );
    for ( const text of [ 'Zoom in', 'Zoom out', 'Fit to window', 'Delete selected' ] ) {
        const b = byText( text );
        assert.ok( b.children[1].classes.includes( 'a4-sr-only' ), text );
        assert.equal( b.attrs.title, text );
        assert.equal( b.children[0].attrs['aria-hidden'], 'true' );
    }
    assert.ok( byText( 'Zoom in' ).classes.includes( 'expwf-tool-view' ) );
    const save = els['expwf-toolbar'].children.find( ( c ) => c.textContent.startsWith( 'Save as' ) );
    assert.equal( iconOf( save ), 'a4-bi-check-lg', 'the icon survives the text update' );
    for ( const b of els['expwf-palette'].children ) assert.equal( iconOf( b ), 'a4-bi-plus-lg' );
    assert.equal( iconOf( els['expwf-bindings'].children.at( -1 ) ), 'a4-bi-plus-lg' );
} );

test( 'the remove button of a transition row is an x icon named "Remove transition"; panel inputs are admin4 fields', () => {
    const { els, host, log } = setup();
    const row = host['1'].children[0].children.find( ( c ) => c.tag === 'ul' ).children[0];
    const rm = row.children.find( ( c ) => c.classes.includes( 'expwf-remove' ) );
    assert.ok( rm.children[0].classes.includes( 'a4-bi-x-lg' ) );
    assert.equal( rm.textContent, 'Remove transition' );
    log.handlers.nodeSelected( 1 );
    const inputs = [];
    const walk = ( n ) => { if ( n.tag === 'input' && n.classes.includes( 'expwf-input' ) ) inputs.push( n ); ( n.children || [] ).forEach( walk ); };
    walk( els['expwf-panel'] );
    assert.ok( inputs.length > 0 );
    for ( const i of inputs ) assert.ok( i.classes.includes( 'a4-input' ) );
    assert.ok( els['expwf-panel'].children[0].children[0].classes.includes( 'a4-icon' ), 'the panel title has an icon' );
} );

test( 'a click on the empty canvas and Escape go back to the workflow panel', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    assert.equal( els['expwf-panel'].children[0].textContent, 'Stage' );
    assert.deepEqual( log.selection, { stage: '1' } );
    log.handlers.blank();
    assert.deepEqual( res.selection(), { node: null, transition: null } );
    assert.equal( log.selection, null );
    assert.ok( findField( els['expwf-panel'], 'Start stage' ) );
    res.selectTransition( 1, 0 );
    log.docListeners.keydown( { key: 'Escape', target: { tagName: 'INPUT' } } );
    assert.deepEqual( res.selection(), { node: '1', transition: 0 } );
    log.docListeners.keydown( { key: 'Escape', target: { tagName: 'BODY' } } );
    assert.deepEqual( res.selection(), { node: null, transition: null } );
} );

test( 'the start stage can be chosen after a stage was selected', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    log.handlers.blank();
    const start = findField( els['expwf-panel'], 'Start stage' );
    const radio = start.children[1].children[1].children[0];
    radio.checked = true;
    radio.listeners.change();
    assert.equal( res.currentDefinition().start, radio.attrs.value );
} );

test( 'a new stage and a new transition take their ids from the name until the id is edited', () => {
    const { res, els, log } = setup();
    const id = res.addStage();
    log.handlers.nodeSelected( id );
    const name = () => findField( els['expwf-panel'], 'Name' ).children[1];
    const ident = () => findField( els['expwf-panel'], 'Identifier' ).children[1];
    name().value = 'Zweite Prüfung';
    name().listeners.change();
    assert.equal( res.model[id].id, 'zweite_pruefung' );
    assert.equal( ident().value, 'zweite_pruefung' );
    assert.ok( allNodes( findField( els['expwf-panel'], 'Identifier' ) ).some( ( n ) => hasClass( n, 'expwf-field-hint' ) ) );
    /* A name another stage already has as id gets a number. */
    name().value = 'Review';
    name().listeners.change();
    assert.equal( res.model[id].id, 'review_2' );
    const tr = res.addTransition( 'person' );
    name().value = 'Zurück an Entwurf';
    name().listeners.change();
    assert.equal( tr.id, 'zurueck_an_entwurf' );
    assert.equal( tr.from, 'review_2' );
    /* Edited by hand: the name no longer changes it. */
    ident().value = 'back';
    ident().listeners.change();
    name().value = 'Anders';
    name().listeners.change();
    assert.equal( tr.id, 'back' );
} );

test( 'a loaded stage keeps its id when its name changes', () => {
    const { res, els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const before = res.model['1'].id;
    const input = findField( els['expwf-panel'], 'Name' ).children[1];
    input.value = 'Ganz anders';
    input.listeners.change();
    assert.equal( res.model['1'].id, before );
} );

test( 'a name changed after another stage was selected redraws the box that holds the transition', () => {
    const { res, els, log, host } = setup();
    res.selectTransition( 1, 0 );
    const input = findField( els['expwf-panel'], 'Name' ).children[1];
    /* The change event of the field fires on blur, after the click that selected stage 2. */
    log.handlers.nodeSelected( 2 );
    input.value = 'Neu benannt';
    input.listeners.change();
    const rows = host['1'].children[0].children.find( ( c ) => c.tag === 'ul' ).children;
    assert.equal( rows[0].children[0].textContent, 'Neu benannt' );
    assert.equal( log.labels['1:0'].text, 'Neu benannt' );
} );

test( 'choices name their input: value and label for', () => {
    const { els, log } = setup();
    log.handlers.nodeSelected( 1 );
    const radios = allNodes( els['expwf-panel'] ).filter( ( n ) => n.tag === 'input' && ( n.attrs.type === 'radio' || n.attrs.type === 'checkbox' ) && !hasClass( n, 'expwf-swatch' ) );
    assert.ok( radios.length > 5 );
    for ( const r of radios ) {
        assert.ok( r.attrs.value !== undefined && r.attrs.value !== 'on', JSON.stringify( r.attrs ) );
        assert.ok( r.attrs.id && r.parentNode.attrs.for === r.attrs.id, JSON.stringify( r.attrs ) );
    }
} );

test( 'the AI draft action explains the attribute choice when no class offers one, and takes a prompt text', () => {
    const { res, els, log } = setup( true, null, null, { textAttributes: {} } );
    res.conf.actions.find( ( a ) => a.name === 'expai.draft' ).params.splice( 1, 0, { name: 'prompt', type: 'text' } );
    log.handlers.nodeSelected( 1 );
    res.model['1'].on_enter = [ { action: 'expai.draft' } ];
    res.renderPanel();
    const texts = allNodes( els['expwf-panel'] ).filter( ( n ) => hasClass( n, 'expwf-field-hint' ) ).map( ( n ) => n.textContent );
    assert.ok( texts.some( ( x ) => /bind a class first, or write the prompt text/.test( x ) ), texts.join( '|' ) );
    assert.ok( texts.some( ( x ) => /first one of the content class is used/.test( x ) ), texts.join( '|' ) );
    const prompt = allNodes( els['expwf-panel'] ).find( ( n ) => hasClass( n, 'expwf-field-label' ) && n.textContent === 'Prompt text' );
    const input = prompt.parentNode.children[1];
    input.value = 'Schreibe einen Teaser';
    input.listeners.change();
    assert.deepStrictEqual( res.model['1'].on_enter, [ { action: 'expai.draft', params: { prompt: 'Schreibe einen Teaser' } } ] );
} );

test( 'a new stage is revealed by the canvas, which also moves a box that lies outside the view', () => {
    const { res, log } = setup( true, null, null, null, null, null, { clientWidth: 620, clientHeight: 420 } );
    const id = res.addStage();
    assert.deepEqual( log.revealed, [ id ] );
    const at = cvOf( res ).positions()[id];
    assert.ok( at[0] >= 0 && at[1] >= 0 );
} );

test( 'the test section searches content and a hit fills the node ID', async () => {
    const calls = [];
    const api = { post: () => Promise.resolve( { ok: true, findings: [] } ), call: ( name, args ) => { calls.push( [ name, args ] ); return Promise.resolve( { SearchResult: [ { name: 'Artikel A', class_name: 'Article', main_node_id: 61 }, { name: 'Article A', class_name: 'Article', main_node_id: 61 } ], findings: [] } ); } };
    const { res, els } = setup( true, api, null, null, null, { withTest: true } );
    const nodes = allNodes( els['expwf-test'] );
    const search = nodes.find( ( n ) => n.tag === 'input' && n.attrs.type === 'search' );
    const node = nodes.find( ( n ) => n.tag === 'input' && hasClass( n, 'expwf-test-node' ) );
    assert.ok( node.attrs['aria-describedby'] );
    assert.ok( nodes.some( ( n ) => n.tag === 'label' && hasClass( n, 'expwf-field-label' ) && n.attrs.for === node.attrs.id ) );
    search.value = 'Artikel';
    await search.listeners.keydown( { key: 'Enter', preventDefault() {} } );
    await new Promise( ( r ) => setTimeout( r, 0 ) );
    assert.deepStrictEqual( calls[0], [ 'ezjsc::search', { SearchStr: 'Artikel', SearchLimit: 8 } ] );
    node.focus = () => {};
    assert.equal( allNodes( els['expwf-test'] ).filter( ( n ) => n.tag === 'button' && hasClass( n, 'expwf-test-hit' ) ).length, 1 );
    const hit = allNodes( els['expwf-test'] ).find( ( n ) => n.tag === 'button' && hasClass( n, 'expwf-test-hit' ) );
    assert.equal( hit.textContent, 'Artikel A (Article), node 61' );
    hit.listeners.click();
    assert.equal( node.value, '61' );
    assert.ok( res.testHost );
    /* Stage and choices by name, not by id. */
    const start = definition.stages.find( ( x ) => x.id === definition.start );
    const shown = allNodes( els['expwf-test'] ).find( ( n ) => hasClass( n, 'expwf-test-stage' ) );
    assert.ok( shown.textContent.includes( start.name || start.id ), shown.textContent );
    const leaving = definition.transitions.filter( ( x ) => x.from === definition.start && x.by !== 'job' && x.name );
    if ( leaving.length ) {
        assert.ok( allNodes( els['expwf-test'] ).some( ( n ) => n.tag === 'button' && n.textContent === leaving[0].name ) );
    }
} );

/* Scenario: Name with an umlaut / Name that looks like markup. D:fix-workflow-designer-followups/3 */
test( 'decodeEntities turns the names of ezjsc::search into plain text, one level, unknown and invalid ones kept', () => {
    const d = editorJs.decodeEntities;
    assert.equal( d( 'Ver&ouml;ffentlichung' ), 'Veröffentlichung' );
    assert.equal( d( '&#246;&#xF6;&#XF6;' ), 'ööö' );
    assert.equal( d( '&lt;b&gt;Draft&lt;/b&gt; &amp; notes &quot;x&quot; &#039;y&#039;' ), '<b>Draft</b> & notes "x" \'y\'' );
    assert.equal( d( '&amp;ouml;' ), '&ouml;' );
    assert.equal( d( '&bogus; &#0; &#xD800; &#x110000; & ;' ), '&bogus; &#0; &#xD800; &#x110000; & ;' );
    assert.equal( d( '&euro; &hellip; &Omega;' ), '€ … Ω' );
    assert.equal( d( undefined ), '' );
} );

test( 'search hits show name and class name decoded, as text', async () => {
    const api = { post: () => Promise.resolve( { ok: true, findings: [] } ), call: () => Promise.resolve( { SearchResult: [ { name: 'Ver&ouml;ffentlichung &lt;b&gt;', class_name: 'Ordner &amp; Co', main_node_id: 61 } ], findings: [] } ) };
    const { els } = setup( true, api, null, null, null, { withTest: true } );
    const search = allNodes( els['expwf-test'] ).find( ( n ) => n.tag === 'input' && n.attrs.type === 'search' );
    search.value = 'Ver';
    await search.listeners.keydown( { key: 'Enter', preventDefault() {} } );
    await new Promise( ( r ) => setTimeout( r, 0 ) );
    const hit = allNodes( els['expwf-test'] ).find( ( n ) => n.tag === 'button' && hasClass( n, 'expwf-test-hit' ) );
    assert.equal( hit.textContent, 'Veröffentlichung <b> (Ordner & Co), node 61' );
} );

/* fix-workflow-editor-usability: keyboard editing (D1, D2). */
function dialogIn( host ) { return host.children.find( ( c ) => c.classes.includes( 'expwf-dialog' ) ); }
function dangerOf( dialog ) { return dialog.children.find( ( c ) => c.classes.includes( 'a4-btn-danger' ) ); }
function keepOf( dialog ) { return dialog.children.find( ( c ) => c.tag === 'button' && !c.classes.includes( 'a4-btn-danger' ) ); }
function keyEvent( key, target, extra = {} ) {
    const ev = { key, target, prevented: false, stopped: false, preventDefault() { ev.prevented = true; }, stopPropagation() { ev.stopped = true; }, stopImmediatePropagation() { ev.stopped = true; }, ...extra };
    return ev;
}

test( 'the transition panel offers "Leads to" and a choice reconnects the transition through the canvas', () => {
    const { res, els, log } = setup();
    const review = idKey( res, 'review' ), approved = idKey( res, 'approved' ), published = idKey( res, 'published' );
    res.selectTransition( review, 0 );
    const field = findField( els['expwf-panel'], 'Leads to' );
    assert.ok( field, 'Leads to field' );
    const radios = all( field, ( n ) => n.tag === 'input' && n.attrs.type === 'radio' );
    const texts = all( field, ( n ) => n.classes.includes( 'expwf-choice-text' ) ).map( ( n ) => n.textContent );
    assert.ok( texts.includes( 'Published' ) && texts.includes( 'Not connected' ) && !texts.includes( 'In review' ), texts.join( ',' ) );
    assert.equal( radios.find( ( r ) => r.checked ).attrs.value, 'approved' );
    const toPublished = radios.find( ( r ) => r.attrs.value === 'published' );
    const loaded = log.connected.length;
    toPublished.checked = true;
    toPublished.listeners.change();
    assert.deepEqual( log.connected.slice( loaded ), [ [ review, 0, published ] ] );
    assert.equal( cvOf( res ).targetOf( review, 0 ), published );
    assert.equal( approved !== published, true );
    assert.equal( res.currentDefinition().transitions.find( ( t ) => t.id === 'approve' ).to, 'published' );
    assert.equal( res.isDirty(), true );
    const none = all( findField( els['expwf-panel'], 'Leads to' ), ( n ) => n.tag === 'input' && n.attrs.value === '' )[0];
    none.checked = true;
    none.listeners.change();
    assert.equal( res.currentDefinition().transitions.find( ( t ) => t.id === 'approve' ).to, '' );
    assert.deepEqual( log.connected.slice( loaded ).at( -1 ), [ review, 0, null ] );
    assert.equal( cvOf( res ).targetOf( review, 0 ), null );
} );

test( 'on a read-only version "Leads to" is shown but locked', () => {
    const { res, els } = setup( true, { post: () => Promise.resolve( { ok: true, findings: [] } ) }, null, { versions: versionRows, versionsTotal: 4, version: 2, status: 'archived', readOnly: true } );
    res.selectTransition( idKey( res, 'review' ), 0 );
    const radios = all( findField( els['expwf-panel'], 'Leads to' ), ( n ) => n.tag === 'input' );
    assert.ok( radios.length > 1 && radios.every( ( r ) => r.disabled === true ) );
} );

test( 'a transition name in a box is a button, and a stage box takes the keyboard focus', () => {
    const { res, host } = setup();
    const review = idKey( res, 'review' );
    const name = all( boxOf( host, review ), ( n ) => n.classes.includes( 'expwf-transition-name' ) )[0];
    assert.equal( name.tag, 'button' );
    assert.equal( name.attrs.type, 'button' );
    name.listeners.click();
    assert.deepEqual( res.selection(), { node: review, transition: 0 } );
    const node = host['n' + review];
    assert.equal( node.attrs.tabindex, '0' );
    assert.equal( node.attrs['aria-label'], 'In review' );
} );

test( 'Enter on a focused stage box selects the stage', () => {
    const { res, els, host, log } = setup();
    const review = idKey( res, 'review' ), node = host['n' + review];
    const ev = keyEvent( 'Enter', node );
    els['expwf-canvas'].listeners.keydown( ev );
    assert.deepEqual( res.selection(), { node: review, transition: null } );
    assert.deepEqual( log.selection, { stage: review } );
    assert.ok( ev.prevented );
    assert.equal( els['expwf-panel'].children[0].textContent, 'Stage' );
} );

test( 'Delete on a focused stage box asks in the page; Keep leaves it, Delete removes it, and no other handler sees the key', () => {
    const { res, els, host } = setup();
    const review = idKey( res, 'review' ), node = host['n' + review];
    const ev = keyEvent( 'Delete', node );
    els['expwf-canvas'].listeners.keydown( ev );
    assert.ok( ev.stopped && ev.prevented );
    let dialog = dialogIn( els['expwf-toolbar'] );
    assert.ok( dialog, 'confirmation' );
    assert.equal( dialog.children[0].textContent, 'Delete the stage "In review" and its transitions?' );
    keepOf( dialog ).listeners.click();
    assert.ok( res.model[review] );
    assert.equal( dialogIn( els['expwf-toolbar'] ), undefined );
    els['expwf-canvas'].listeners.keydown( keyEvent( 'Delete', node ) );
    dangerOf( dialogIn( els['expwf-toolbar'] ) ).listeners.click();
    assert.equal( res.model[review], undefined );
} );

test( 'Delete with a transition selected removes the transition at once; Delete in a text field and on a read-only version does nothing', () => {
    const { res, els, host } = setup();
    const review = idKey( res, 'review' );
    res.selectTransition( review, 0 );
    const before = res.model[review].transitions.length;
    els['expwf-canvas'].listeners.keydown( keyEvent( 'Delete', host['n' + review] ) );
    assert.equal( res.model[review].transitions.length, before - 1 );
    assert.equal( dialogIn( els['expwf-toolbar'] ), undefined );
    const input = fakeEl( 'input' );
    input.tagName = 'INPUT';
    const ev = keyEvent( 'Delete', input );
    els['expwf-canvas'].listeners.keydown( ev );
    assert.equal( ev.stopped, false );
    assert.equal( dialogIn( els['expwf-toolbar'] ), undefined );
    const ro = setup( true, { post: () => Promise.resolve( { ok: true, findings: [] } ) }, null, { versions: versionRows, versionsTotal: 4, version: 2, status: 'archived', readOnly: true } );
    const k = idKey( ro.res, 'review' );
    ro.els['expwf-canvas'].listeners.keydown( keyEvent( 'Delete', ro.host['n' + k] ) );
    assert.ok( ro.res.model[k] );
    assert.equal( dialogIn( ro.els['expwf-toolbar'] ), undefined );
} );

/* fix-workflow-editor-usability: request guards (D3). */
function pendingApi() {
    const calls = [], waiting = [];
    return { calls, waiting, post: ( fn, args ) => new Promise( ( r ) => { calls.push( [ fn, args ] ); waiting.push( r ); } ) };
}

test( 'Save, Publish and Validate send one request at a time and stay disabled until the answer settles', async () => {
    const api = pendingApi();
    const { res, els } = setup( true, api );
    const [ validateBtn, saveBtn, publishBtn ] = els['expwf-toolbar'].children;
    res.model['1'].name = 'Changed';
    const first = res.save();
    const second = res.save();
    assert.equal( api.calls.length, 1 );
    assert.equal( await second, null );
    assert.ok( validateBtn.disabled && saveBtn.disabled && publishBtn.disabled );
    assert.equal( await res.validate(), null );
    assert.equal( api.calls.length, 1 );
    api.waiting[0]( { ok: true, findings: [], version: 4 } );
    await first;
    assert.equal( validateBtn.disabled, false );
    assert.equal( publishBtn.disabled, false, 'saved version may be published' );
    const p1 = res.publish();
    assert.equal( await res.publish(), null );
    assert.equal( api.calls.filter( ( c ) => c[0] === 'publish' ).length, 1 );
    api.waiting[1]( { ok: false, findings: [], error: 'No.' } );
    await p1;
    assert.equal( validateBtn.disabled, false );
} );

test( 'a binding switch or remove button sends once while its request runs', async () => {
    const api = pendingApi();
    const { els } = setup( true, api );
    const chip = els['expwf-bindings'].children[0];
    const sw = chip.children[1], rm = chip.children[2];
    sw.checked = false;
    sw.listeners.change();
    assert.ok( sw.disabled && rm.disabled );
    rm.listeners.click();
    sw.listeners.change();
    assert.equal( api.calls.length, 1 );
    api.waiting[0]( { ok: false, findings: [], error: 'No.' } );
    await flush();
    assert.equal( sw.checked, true, 'switch back after a refusal' );
    assert.equal( sw.disabled, false );
} );

test( 'findings of a binding call point at the stages and transitions on the canvas, not at the last saved ones', async () => {
    const findingsHost = fakeEl( 'div' );
    const api = { post: ( fn ) => Promise.resolve( fn === 'bindingToggle' ? { ok: true, findings: [ { target_type: 'transition', target_id: 'fresh', text: 'Odd' } ] } : { ok: true, findings: [] } ) };
    const { res, els, log } = setup( true, api, null, null, findingsHost );
    log.handlers.nodeSelected( '1' );
    const tr = res.addTransition( 'person' );
    tr.id = 'fresh';
    tr.name = 'Fresh one';
    const sw = els['expwf-bindings'].children[0].children[1];
    sw.checked = false;
    sw.listeners.change();
    await flush();
    const place = all( findingsHost, ( n ) => n.classes.includes( 'expwf-finding-place' ) )[0];
    assert.equal( place.textContent, 'Fresh one' );
} );

test( 'an older test-run answer that arrives last is ignored', async () => {
    const api = pendingApi();
    const { res, els } = setup( true, api, null, null, null, { withTest: true } );
    const node = allNodes( els['expwf-test'] ).find( ( n ) => n.tag === 'input' && hasClass( n, 'expwf-test-node' ) );
    node.value = '61';
    const a = res.runTest( [ 'ai_ok' ] );
    const b = res.runTest( [ 'ai_failed' ] );
    api.waiting[1]( { ok: true, findings: [], result: { stage: 'manual', steps: [ { transition: 'ai_failed', from: 'ai_draft', to: 'manual' } ] } } );
    await b;
    api.waiting[0]( { ok: true, findings: [], result: { stage: 'draft', steps: [ { transition: 'ai_ok', from: 'ai_draft', to: 'draft' } ] } } );
    await a;
    const stage = allNodes( els['expwf-test'] ).find( ( n ) => hasClass( n, 'expwf-test-stage' ) );
    assert.equal( stage.textContent, 'Simulated stage: Write manually' );
} );

/* fix-workflow-editor-usability: unsaved changes (D4). */
function fakeWindow() {
    const w = { listeners: {}, addEventListener: ( n, f ) => { w.listeners[n] = f; } };
    return w;
}
function unloadEvent() {
    const ev = { prevented: false, returnValue: undefined, preventDefault() { ev.prevented = true; } };
    return ev;
}
function versionLink( els, version ) {
    const list = els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) );
    const row = list.children.find( ( r ) => r.children[0].textContent.startsWith( 'v' + version + ' ' ) );
    return row.children.find( ( c ) => c.tag === 'a' );
}

test( 'leaving the page with unsaved changes makes the browser ask, a clean editor does not', async () => {
    const win = fakeWindow();
    const { res } = setup( true, fakeApi( { save: { ok: true, findings: [], version: 4 } } ), null, null, null, { window: win } );
    let ev = unloadEvent();
    win.listeners.beforeunload( ev );
    assert.equal( ev.prevented, false );
    res.model['1'].name = 'Changed';
    ev = unloadEvent();
    win.listeners.beforeunload( ev );
    assert.equal( ev.prevented, true );
    assert.equal( ev.returnValue, '' );
    await res.save();
    ev = unloadEvent();
    win.listeners.beforeunload( ev );
    assert.equal( ev.prevented, false );
} );

test( '"Open" of another version asks first while there are unsaved changes, and the editor\'s own navigation is not asked again', () => {
    const win = fakeWindow(), went = [];
    const { res, els } = setup( true, fakeApi( {} ), null, { versions: versionRows, versionsTotal: 4, version: 4, status: 'draft' }, null, { window: win, navigate: ( url ) => went.push( url ) } );
    const clean = { prevented: false, preventDefault() { clean.prevented = true; } };
    versionLink( els, 2 ).listeners.click( clean );
    assert.equal( clean.prevented, false );
    res.model['1'].name = 'Changed';
    const ev = { prevented: false, preventDefault() { ev.prevented = true; } };
    versionLink( els, 2 ).listeners.click( ev );
    assert.equal( ev.prevented, true );
    const dialog = dialogIn( els['expwf-versions'] );
    assert.equal( dialog.children[0].textContent, 'Leave without saving? Unsaved changes are lost.' );
    keepOf( dialog ).listeners.click();
    assert.deepEqual( went, [] );
    versionLink( els, 2 ).listeners.click( { preventDefault() {} } );
    dangerOf( dialogIn( els['expwf-versions'] ) ).listeners.click();
    assert.deepEqual( went, [ '/expworkflow/edit/news_article/(version)/2' ] );
    const u = unloadEvent();
    win.listeners.beforeunload( u );
    assert.equal( u.prevented, false );
} );

test( 'deleting the open draft with unsaved changes says that they are lost', () => {
    const { res, els } = setup( true, fakeApi( {} ), null, { versions: versionRows, versionsTotal: 4, version: 4, status: 'draft' } );
    res.model['1'].name = 'Changed';
    const list = els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) );
    list.children[0].children.find( ( c ) => c.classes.includes( 'expwf-version-delete' ) ).listeners.click();
    assert.equal( dialogIn( els['expwf-versions'] ).children[0].textContent, 'Delete draft v4? This cannot be undone. Unsaved changes are lost.' );
} );

/* fix-workflow-editor-usability: focus and dialogs (D5). */
test( 'the focus stays on the same control when the panel is redrawn after a change', () => {
    const { res, els, log, doc } = setup();
    log.handlers.nodeSelected( '1' );
    const swatch = () => all( findField( els['expwf-panel'], 'Colour' ), ( n ) => n.tag === 'input' && n.attrs.value === '#a53b3b' )[0];
    const old = swatch();
    old.focus();
    old.checked = true;
    old.listeners.change();
    assert.notEqual( swatch(), old, 'the panel was rebuilt' );
    assert.equal( doc.activeElement, swatch() );
    res.selectTransition( idKey( res, 'review' ), 0 );
    const timer = () => all( findField( els['expwf-panel'], 'Fired by' ), ( n ) => n.tag === 'button' && n.textContent === 'Timer' )[0];
    const before = timer();
    before.focus();
    before.listeners.click();
    assert.notEqual( timer(), before );
    assert.equal( doc.activeElement, timer() );
} );

test( 'a redraw leaves the focus alone when it is outside the panel', () => {
    const { res, doc } = setup();
    const outside = fakeEl( 'button' );
    outside.focus();
    res.renderPanel();
    assert.equal( doc.activeElement, outside );
} );

test( 'a confirmation is named by its question, starts on the keeping button, closes on Escape and gives the focus back', () => {
    const { els, doc } = setup();
    const discard = toolbarButton( els, 'Discard' );
    discard.focus();
    discard.listeners.click();
    const dialog = dialogIn( els['expwf-toolbar'] );
    assert.equal( dialog.attrs.role, 'alertdialog' );
    assert.equal( dialog.attrs['aria-labelledby'], dialog.children[0].attrs.id );
    assert.equal( doc.activeElement, keepOf( dialog ) );
    assert.equal( keepOf( dialog ).textContent, 'Keep editing' );
    const ev = keyEvent( 'Escape', keepOf( dialog ) );
    dialog.listeners.keydown( ev );
    assert.ok( ev.prevented );
    assert.equal( dialogIn( els['expwf-toolbar'] ), undefined );
    assert.equal( doc.activeElement, discard );
} );

test( 'the version delete confirmation behaves the same', () => {
    const { els, doc } = setup( true, fakeApi( {} ), null, { versions: versionRows, versionsTotal: 4, version: 3 } );
    const list = els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) );
    const del = list.children[0].children.find( ( c ) => c.classes.includes( 'expwf-version-delete' ) );
    del.focus();
    del.listeners.click();
    const dialog = dialogIn( els['expwf-versions'] );
    assert.equal( dialog.attrs['aria-labelledby'], dialog.children[0].attrs.id );
    assert.equal( doc.activeElement, keepOf( dialog ) );
    keepOf( dialog ).listeners.click();
    assert.equal( doc.activeElement, del );
} );

/* fix-workflow-editor-usability: named swatches and translated texts (D6, D7). */
test( 'each swatch is named by its colour, and the chosen one carries a check mark', () => {
    const { els, log } = setup( true, null, { colour_red: 'Rot' } );
    log.handlers.nodeSelected( 1 );
    const color = findField( els['expwf-panel'], 'Colour' );
    const choices = all( color, ( n ) => n.classes.includes( 'expwf-swatch-choice' ) );
    assert.equal( choices.length, 6 );
    assert.equal( choices[0].tag, 'label' );
    const names = choices.map( ( c ) => all( c, ( n ) => n.classes.includes( 'a4-sr-only' ) )[0].textContent );
    assert.deepEqual( names, [ 'Blue', 'Green', 'Amber', 'Rot', 'Purple', 'Grey' ] );
    const red = all( choices[3], ( n ) => n.tag === 'input' )[0];
    assert.equal( red.attrs.title, 'Rot' );
    assert.equal( red.attrs.value, '#a53b3b' );
    assert.ok( choices.every( ( c ) => all( c, ( n ) => n.classes.includes( 'expwf-swatch-check' ) && n.attrs['aria-hidden'] === 'true' ).length === 1 ) );
} );

test( 'the editor hands its translated transport texts to the api client', () => {
    let given = null;
    const api = { post: () => Promise.resolve( { ok: true, findings: [] } ), setLabels: ( l ) => { given = l; } };
    setup( true, api, { error_http: 'HTTP-Fehler %s.', error_invalid_answer: 'Unlesbar.', error_network: 'Keine Verbindung.' } );
    assert.deepEqual( given, { http: 'HTTP-Fehler %s.', invalid: 'Unlesbar.', network: 'Keine Verbindung.' } );
} );

test( 'a test run shows action labels and translated results and path errors', async () => {
    const api = { post: () => Promise.resolve( { ok: true, findings: [], result: { stage: 'review', error: 'unknown_stage', steps: [ { transition: 'submit', from: 'draft', to: 'review', actions: [
        { action: 'notify', result: 'recorded, not executed' }, { action: 'webhook', result: 'preview, not sent' }, { action: 'mailer', result: 'delivered to tester', recipients: [ 'user:14' ] }, { action: 'odd', result: 'something new' } ] } ] } } ) };
    const { res, els } = setup( true, api, { test_result_recorded: 'aufgezeichnet' }, null, null, { withTest: true } );
    allNodes( els['expwf-test'] ).find( ( n ) => n.tag === 'input' && hasClass( n, 'expwf-test-node' ) ).value = '61';
    await res.runTest( [ 'submit' ] );
    const lines = allNodes( els['expwf-test'] ).filter( ( n ) => n.tag === 'li' && !n.children.length ).map( ( n ) => n.textContent );
    assert.ok( lines.includes( 'Notify: aufgezeichnet' ), lines.join( '|' ) );
    assert.ok( lines.includes( 'Webhook: preview, not sent' ) );
    assert.ok( lines.includes( 'mailer: delivered to tester (user:14)' ) );
    assert.ok( lines.includes( 'odd: something new' ) );
    assert.ok( lines.includes( 'The path stopped: the stage is not in the workflow.' ), lines.join( '|' ) );
} );

test( 'version labels come from the page labels', () => {
    const { els } = setup( true, null, { version_short: 'Fassung %s' }, { versions: versionRows, versionsTotal: 4, version: 3 } );
    assert.ok( allText( els['expwf-header'] ).includes( 'Fassung 3' ) );
    const list = els['expwf-versions'].children.find( ( c ) => c.classes.includes( 'expwf-version-list' ) );
    assert.ok( list.children[0].children[0].textContent.startsWith( 'Fassung 4 ' ) );
} );

/* Undo and redo (D:migrate-workflow-canvas-to-x6/6): snapshots of the definition, one step per completed change. */
const undoBtn = ( els ) => toolbarButton( els, 'Undo' );
const redoBtn = ( els ) => toolbarButton( els, 'Redo' );
const pressDoc = ( log, key, extra ) => { const e = Object.assign( { key, target: { tagName: 'DIV' }, preventDefault() { this.prevented = true; } }, extra ); log.docListeners.keydown( e ); return e; };
const rename = ( els, value ) => { const input = findField( els['expwf-panel'], 'Name' ).children[1]; input.value = value; input.listeners.change(); };

test( 'undo and redo icons are defined in the admin4 icon stylesheet and differ from the Discard icon', () => {
    const { els } = setup();
    const css = [ '../../../../design/admin4/stylesheets/components.css', '../../../admin4_bs_icons/design/admin4/stylesheets/admin4_bs_icons.css' ].filter( ( f ) => existsSync( new URL( f, import.meta.url ) ) ).map( ( f ) => readFileSync( new URL( f, import.meta.url ), 'utf8' ) ).join( '\n' );
    const iconOf = ( b ) => b.children[0].classes.find( ( c ) => c.startsWith( 'a4-bi-' ) );
    const icons = [ undoBtn( els ), redoBtn( els ) ].map( iconOf );
    for ( const i of icons ) assert.ok( new RegExp( '^\\.' + i + ' \\{[^}]*mask-image', 'm' ).test( css ), i + ' is defined' );
    assert.notEqual( icons[0], icons[1] );
    assert.ok( !icons.includes( iconOf( toolbarButton( els, 'Discard' ) ) ) );
} );

test( 'undo and redo buttons: icon buttons, disabled with an empty stack, enabled after a change', () => {
    const { res, els } = setup();
    assert.equal( undoBtn( els ).disabled, true );
    assert.equal( redoBtn( els ).disabled, true );
    assert.equal( undoBtn( els ).attrs.title, 'Undo' );
    assert.ok( undoBtn( els ).children[1].classes.includes( 'a4-sr-only' ) );
    res.addStage();
    assert.equal( undoBtn( els ).disabled, false );
    assert.equal( redoBtn( els ).disabled, true );
    undoBtn( els ).listeners.click();
    assert.equal( undoBtn( els ).disabled, true );
    assert.equal( redoBtn( els ).disabled, false );
} );

test( 'stage removal undone: the stage is back with its arrows and the editor is clean again', () => {
    const { res, els, log } = setup();
    const target = Object.keys( res.model ).find( ( id ) => res.currentDefinition().transitions.some( ( t ) => t.to === res.model[id].id ) );
    const before = JSON.stringify( res.currentDefinition() ), stageId = res.model[target].id;
    log.handlers.nodeSelected( target );
    toolbarButton( els, 'Delete selected' ).listeners.click();
    els['expwf-toolbar'].children.at( -1 ).children.find( ( c ) => c.classes.includes( 'a4-btn-danger' ) ).listeners.click();
    assert.equal( res.model[target], undefined );
    assert.equal( res.isDirty(), true );
    undoBtn( els ).listeners.click();
    assert.ok( res.model[target] );
    assert.equal( JSON.stringify( res.currentDefinition() ), before );
    assert.equal( res.isDirty(), false );
    assert.equal( els['expwf-toolbar'].children.find( ( c ) => c.textContent.startsWith( 'Save as' ) ).disabled, true );
    redoBtn( els ).listeners.click();
    assert.equal( Object.values( res.model ).some( ( st ) => st.id === stageId ), false );
    assert.equal( res.isDirty(), true );
} );

test( 'panel edit undone with Ctrl+Z on the document; the box and the panel show the old name', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model )[0];
    const old = res.model[id].name;
    log.handlers.nodeSelected( id );
    rename( els, 'Review' );
    assert.equal( res.model[id].name, 'Review' );
    assert.equal( pressDoc( log, 'z', { ctrlKey: true } ).prevented, true );
    assert.equal( res.model[id].name, old );
    assert.equal( findField( els['expwf-panel'], 'Name' ).children[1].value, old );
    assert.deepEqual( res.selection(), { node: id, transition: null } );
    assert.equal( res.isDirty(), false );
} );

test( 'keys: Cmd+Z undo, Ctrl+Y and Ctrl+Shift+Z redo; ignored in text fields, with Alt, without a modifier and in a dialog', () => {
    const { res, els, log } = setup();
    res.addStage();
    const n = Object.keys( res.model ).length;
    pressDoc( log, 'z', { metaKey: true } );
    assert.equal( Object.keys( res.model ).length, n - 1 );
    pressDoc( log, 'y', { ctrlKey: true } );
    assert.equal( Object.keys( res.model ).length, n );
    pressDoc( log, 'z', { ctrlKey: true } );
    pressDoc( log, 'Z', { ctrlKey: true, shiftKey: true } );
    assert.equal( Object.keys( res.model ).length, n );
    pressDoc( log, 'z', { ctrlKey: true } );
    const m = Object.keys( res.model ).length;
    for ( const target of [ { tagName: 'INPUT' }, { tagName: 'TEXTAREA' }, { tagName: 'SELECT' }, { tagName: 'DIV', isContentEditable: true } ] ) {
        const e = pressDoc( log, 'y', { ctrlKey: true, target } );
        assert.equal( e.prevented, undefined );
        assert.equal( Object.keys( res.model ).length, m );
    }
    pressDoc( log, 'y', {} );
    pressDoc( log, 'y', { ctrlKey: true, altKey: true } );
    assert.equal( Object.keys( res.model ).length, m );
} );

test( 'undo and redo are disabled on a read-only version and the keys do nothing', () => {
    const { res, els, log } = setup( true, undefined, null, { readOnly: true, version: 2, status: 'archived' } );
    assert.equal( undoBtn( els ).disabled, true );
    assert.equal( redoBtn( els ).disabled, true );
    const e = pressDoc( log, 'z', { ctrlKey: true } );
    assert.equal( e.prevented, undefined );
    assert.equal( res.isDirty(), false );
} );

test( 'equal consecutive snapshots are not pushed', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model )[0];
    log.handlers.nodeSelected( id );
    const input = findField( els['expwf-panel'], 'Name' ).children[1];
    input.value = 'One'; input.listeners.change();
    input.listeners.change();
    input.listeners.change();
    undoBtn( els ).listeners.click();
    assert.equal( undoBtn( els ).disabled, true, 'one step only' );
} );

test( 'the stack holds 50 snapshots: older steps fall off', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model )[0];
    log.handlers.nodeSelected( id );
    for ( let i = 1; i <= 60; i++ ) rename( els, 'N' + i );
    let steps = 0;
    while ( !undoBtn( els ).disabled && steps < 100 ) { undoBtn( els ).listeners.click(); steps++; }
    assert.equal( steps, 49 );
    assert.equal( res.model[id].name, 'N11' );
} );

test( 'a new change after an undo drops the redo steps', () => {
    const { res, els } = setup();
    res.addStage();
    undoBtn( els ).listeners.click();
    assert.equal( redoBtn( els ).disabled, false );
    res.addStage();
    assert.equal( redoBtn( els ).disabled, true );
} );

test( 'loading a definition pushes nothing and starts the history at the loaded state', () => {
    const { res, els } = setup();
    assert.equal( undoBtn( els ).disabled, true );
    res.addStage();
    undoBtn( els ).listeners.click();
    undoBtn( els ).listeners.click();
    assert.equal( res.model[ Object.keys( res.model )[0] ] !== undefined, true );
    assert.equal( Object.keys( res.model ).length, definition.stages.length );
    assert.equal( undoBtn( els ).disabled, true );
} );

test( 'undo and redo restore zoom and translation and the selected transition', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model ).find( ( k ) => res.model[k].transitions.length );
    res.selectTransition( id, 0 );
    rename( els, 'Changed' );
    log.zoom = 1.5; log.tx = 40; log.ty = -20;
    undoBtn( els ).listeners.click();
    assert.deepEqual( [ log.zoom, log.tx, log.ty ], [ 1.5, 40, -20 ] );
    assert.deepEqual( res.selection(), { node: id, transition: 0 } );
    assert.deepEqual( log.selection, { stage: id, edge: 0 } );
    log.zoom = 0.8; log.tx = 5; log.ty = 6;
    redoBtn( els ).listeners.click();
    assert.deepEqual( [ log.zoom, log.tx, log.ty ], [ 0.8, 5, 6 ] );
} );

test( 'a move and a connection are undo steps', () => {
    const { res, els, log, cv } = setup();
    const id = Object.keys( res.model )[0];
    const [ x, y ] = [ cv[id].x, cv[id].y ];
    cv[id].x = x + 70;
    log.handlers.nodeMoved( id );
    assert.equal( res.isDirty(), true );
    undoBtn( els ).listeners.click();
    assert.equal( cv[id].x, x );
    assert.equal( res.isDirty(), false );
} );

test( 'a drag connection and a Leads-to pick are undo steps', () => {
    const { res, els, log, cv } = setup();
    const id = Object.keys( res.model ).find( ( k ) => res.model[k].transitions.length );
    const other = Object.keys( res.model ).find( ( k ) => k !== id );
    const before = JSON.stringify( res.currentDefinition() );
    log.handlers.connect( id, 0, other );
    assert.equal( res.isDirty(), true );
    undoBtn( els ).listeners.click();
    assert.equal( JSON.stringify( res.currentDefinition() ), before );
    assert.equal( res.isDirty(), false );
    const review = idKey( res, 'review' ), published = idKey( res, 'published' );
    const was = JSON.stringify( res.currentDefinition() );
    res.selectTransition( review, 0 );
    const radios = all( findField( els['expwf-panel'], 'Leads to' ), ( n ) => n.tag === 'input' && n.attrs.type === 'radio' );
    const r = radios.find( ( x ) => x.attrs.value === 'published' );
    r.checked = true;
    r.listeners.change();
    assert.equal( res.isDirty(), true );
    undoBtn( els ).listeners.click();
    assert.equal( JSON.stringify( res.currentDefinition() ), was );
    assert.equal( res.isDirty(), false );
} );

test( 'a second load (discard) pushes nothing and restarts the history', () => {
    const { res, els } = setup();
    res.addStage();
    assert.equal( undoBtn( els ).disabled, false );
    els['expwf-toolbar'].children.find( ( c ) => c.textContent === 'Discard' ).listeners.click();
    els['expwf-toolbar'].children.at( -1 ).children[1].listeners.click();
    assert.equal( undoBtn( els ).disabled, true );
    assert.equal( redoBtn( els ).disabled, true );
    assert.equal( res.isDirty(), false );
} );

test( 'undo of a stage id rename restores the stage selection with one snapshot', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model )[0];
    const oldId = res.model[id].id;
    log.handlers.nodeSelected( id );
    const input = findField( els['expwf-panel'], 'Identifier' );
    assert.ok( input, 'id field' );
    const f = input.children[1];
    f.value = 'renamed_stage'; f.listeners.change();
    assert.equal( res.model[id].id, 'renamed_stage' );
    undoBtn( els ).listeners.click();
    assert.equal( res.model[id].id, oldId );
    assert.deepEqual( res.selection(), { node: id, transition: null } );
    assert.equal( undoBtn( els ).disabled, true, 'a single step' );
    redoBtn( els ).listeners.click();
    assert.equal( res.model[id].id, 'renamed_stage' );
    assert.deepEqual( res.selection(), { node: id, transition: null } );
} );

test( 'after a save an undo makes the editor dirty again', async () => {
    const api = fakeApi( { save: { ok: true, findings: [], version: 4 } } );
    const { res, els, log } = setup( true, api );
    const id = Object.keys( res.model )[0];
    log.handlers.nodeSelected( id );
    rename( els, 'Saved name' );
    await res.save();
    assert.equal( res.isDirty(), false );
    undoBtn( els ).listeners.click();
    assert.equal( res.isDirty(), true );
    redoBtn( els ).listeners.click();
    assert.equal( res.isDirty(), false );
} );

/* D:migrate-workflow-canvas-to-x6/8, /9 */
const menuIn = ( els ) => els['expwf-toolbar'].children.find( ( c ) => c.attrs.role === 'alertdialog' );
const keyOn = ( node, key ) => { const e = { key, preventDefault() {}, stopPropagation() {} }; node.listeners.keydown( e ); return e; };

test( 'the overview host is given to the canvas and named', () => {
    const { els, log } = setup();
    assert.equal( log.created.overview, els['expwf-overview'] );
    assert.equal( els['expwf-overview'].attrs['aria-label'], 'Overview of the workflow' );
} );

test( 'long press on a stage offers Remove stage, which asks before removing', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model )[0];
    log.handlers.longPress( { stage: id } );
    const menu = menuIn( els );
    assert.ok( menu );
    const remove = menu.children.find( ( c ) => c.classes && c.classes.includes( 'a4-btn-danger' ) );
    assert.match( remove.textContent, /Remove stage/ );
    remove.listeners.click();
    assert.ok( res.model[id], 'not removed before the confirmation' );
    assert.equal( menuIn( els ).children[0].textContent.includes( res.model[id].name ), true );
    menuIn( els ).children.find( ( c ) => c.classes && c.classes.includes( 'a4-btn-danger' ) ).listeners.click();
    assert.equal( res.model[id], undefined );
} );

test( 'long press on an arrow removes the transition at once and Undo brings it back', () => {
    const { res, els, log } = setup();
    const id = Object.keys( res.model ).find( ( k ) => res.model[k].transitions.length );
    const before = res.model[id].transitions.length;
    log.handlers.longPress( { transition: { stage: id, index: 0 } } );
    const remove = menuIn( els ).children.find( ( c ) => c.classes && c.classes.includes( 'a4-btn-danger' ) );
    assert.match( remove.textContent, /Remove transition/ );
    remove.listeners.click();
    assert.equal( res.model[id].transitions.length, before - 1 );
    assert.equal( menuIn( els ), undefined );
    undoBtn( els ).listeners.click();
    assert.equal( res.model[id].transitions.length, before );
} );

test( 'Escape closes the long-press menu and the focus returns to where it was', () => {
    const { res, els, log, doc } = setup();
    const opener = fakeEl( 'button' );
    doc.activeElement = opener;
    log.handlers.longPress( { stage: Object.keys( res.model )[0] } );
    const menu = menuIn( els );
    keyOn( menu, 'Escape' );
    assert.equal( menuIn( els ), undefined );
    assert.equal( doc.activeElement, opener );
} );

test( 'a read-only version shows no long-press menu', () => {
    const { res, els, log } = setup( true, null, null, { readOnly: true } );
    log.handlers.longPress( { stage: Object.keys( res.model )[0] } );
    assert.equal( menuIn( els ), undefined );
} );

/* Object state trigger (D:add-workflow-object-state-trigger/10). */
const stateConf = { ownStateGroup: 'wf_news_article', stateGroups: [
    { identifier: 'wf_news_article', name: 'Own', states: { a: 'A' } },
    { identifier: 'rights', name: 'Rights', states: { cleared: 'Cleared', open: 'Open' } },
    { identifier: 'review', name: 'Review', states: { done: 'Done' } } ] };
const segmentButton = ( panel, text ) => all( panel, ( n ) => n.classes.includes( 'expwf-segment-button' ) && n.textContent === text )[0];
const radioOf = ( node, value ) => all( node, ( n ) => n.tag === 'input' && n.attrs.type === 'radio' && n.attrs.value === value )[0];

test( 'switching a person transition to object state shows group and state radios, drops roles and comment, and marks the box row', () => {
    const { res, els, log, host } = setup( true, null, null, stateConf );
    selectStage( log, res, 'manual' );
    res.selectTransition( idKey( res, 'manual' ), 0 );
    const tr = res.model[idKey( res, 'manual' )].transitions[0];
    tr.roles = [ 3 ]; tr.comment = 'required';
    segmentButton( els['expwf-panel'], 'Object state' ).listeners.click();
    assert.equal( tr.by, 'state' );
    assert.ok( !( 'roles' in tr ) && !( 'comment' in tr ) );
    assert.ok( !findField( els['expwf-panel'], 'Roles' ) && !findField( els['expwf-panel'], 'Comment' ) );
    const groupField = findField( els['expwf-panel'], 'State group' );
    assert.ok( groupField );
    assert.ok( !radioOf( groupField, 'wf_news_article' ), 'the own group is left out' );
    radioOf( groupField, 'rights' ).checked = true;
    radioOf( groupField, 'rights' ).listeners.change();
    assert.deepStrictEqual( tr.state, { group: 'rights', state: '' } );
    const stateField = findField( els['expwf-panel'], 'Object state' );
    radioOf( stateField, 'cleared' ).checked = true;
    radioOf( stateField, 'cleared' ).listeners.change();
    assert.deepStrictEqual( tr.state, { group: 'rights', state: 'cleared' } );
    assert.equal( res.currentDefinition().transitions.find( ( t ) => t.id === tr.id ).state.state, 'cleared' );
    const row = all( boxOf( host, idKey( res, 'manual' ) ), ( n ) => n.classes.includes( 'expwf-by-state' ) )[0];
    assert.ok( row );
    assert.ok( all( row, ( n ) => n.classes.includes( 'a4-bi-flag' ) ).length >= 1 );
} );

test( 'choosing another group clears the chosen state', () => {
    const { res, els, log } = setup( true, null, null, stateConf );
    selectStage( log, res, 'manual' );
    res.selectTransition( idKey( res, 'manual' ), 0 );
    const tr = res.model[idKey( res, 'manual' )].transitions[0];
    segmentButton( els['expwf-panel'], 'Object state' ).listeners.click();
    tr.state = { group: 'rights', state: 'cleared' };
    res.renderPanel();
    const other = radioOf( findField( els['expwf-panel'], 'State group' ), 'review' );
    other.checked = true;
    other.listeners.change();
    assert.deepStrictEqual( tr.state, { group: 'review', state: '' } );
} );

test( 'with no state group besides the own one the panel says to create one first', () => {
    const { res, els, log } = setup( true, null, null, { ownStateGroup: 'wf_news_article', stateGroups: [ { identifier: 'wf_news_article', name: 'Own', states: {} } ] } );
    selectStage( log, res, 'manual' );
    res.selectTransition( idKey( res, 'manual' ), 0 );
    segmentButton( els['expwf-panel'], 'Object state' ).listeners.click();
    assert.match( allText( els['expwf-panel'] ), /state group first/i );
    assert.equal( all( els['expwf-panel'], ( n ) => n.attrs.type === 'radio' && /state/.test( n.attrs.name || '' ) ).length, 0 );
    assert.deepStrictEqual( res.model[idKey( res, 'manual' )].transitions[0].state, { group: '', state: '' } );
} );

test( 'the palette adds an object state transition with an empty state', () => {
    const { res, els, log } = setup( true, null, null, stateConf );
    selectStage( log, res, 'manual' );
    els['expwf-palette'].children[4].listeners.click();
    const list = res.model[idKey( res, 'manual' )].transitions;
    assert.deepStrictEqual( [ list.at( -1 ).by, list.at( -1 ).state ], [ 'state', { group: '', state: '' } ] );
} );

test( 'a stored layout that gets spread on load is not an unsaved change', () => {
    const { res } = setup();
    assert.equal( res.isDirty(), false );
    const xs = Object.values( res.currentDefinition().layout ).map( ( p ) => p[0] ).sort( ( a, b ) => a - b );
    assert.ok( xs[1] - xs[0] >= 360 );
} );

/* fix-workflow-browser-findings: due dates in the test run (D9). */
test( 'formatDue prints a date and time in the given locale and falls back for a non-number', () => {
    const seconds = 1796144670;
    assert.equal( editorJs.formatDue( seconds, 'de-DE' ), new Intl.DateTimeFormat( 'de-DE', { dateStyle: 'medium', timeStyle: 'short' } ).format( seconds * 1000 ) );
    assert.equal( editorJs.formatDue( seconds, 'en-GB' ), new Intl.DateTimeFormat( 'en-GB', { dateStyle: 'medium', timeStyle: 'short' } ).format( seconds * 1000 ) );
    assert.equal( editorJs.formatDue( seconds, '' ), new Intl.DateTimeFormat( undefined, { dateStyle: 'medium', timeStyle: 'short' } ).format( seconds * 1000 ) );
    assert.equal( editorJs.formatDue( 'soon', 'de-DE' ), 'soon' );
    assert.equal( editorJs.formatDue( NaN, 'de-DE' ), 'NaN' );
    assert.equal( editorJs.formatDue( seconds, 'not a locale!' ), editorJs.formatDue( seconds, '' ) );
} );

test( 'toolbar: Delete selected stands with the edit actions, the view buttons come last as one group', () => {
    const { els } = setup();
    const labels = toolbarControls( els ).map( ( b ) => b.attrs['aria-label'] || b.textContent );
    const del = labels.indexOf( 'Delete selected' ), zoom = labels.indexOf( 'Zoom in' );
    assert.ok( del > labels.indexOf( 'Redo' ) && del < zoom, labels.join( ' | ' ) );
    assert.deepEqual( labels.slice( zoom ), [ 'Zoom in', 'Zoom out', 'Fit to window' ] );
    const group = els['expwf-toolbar'].children.at( -1 );
    assert.ok( group.classes.includes( 'expwf-tool-group' ), 'the view buttons wrap as one group' );
    assert.deepEqual( group.children.map( ( b ) => b.attrs['aria-label'] || b.textContent ), [ 'Zoom in', 'Zoom out', 'Fit to window' ] );
} );

test( 'a test run names a timer by its transition, as the steps do, not by its id', async () => {
    const expire = definition.transitions.find( ( x ) => x.id === 'expire' );
    expire.name = 'Withdraw after a day';
    try {
        const api = fakeApi( { testRun: { ok: true, findings: [], result: { stage: 'draft', steps: [
            { transition: 'ai_ok', from: 'ai_draft', to: 'draft', actions: [], timers: [ { transition: 'expire', due: 1796144670 } ] } ] } } } );
        const { res, els } = setup( true, api, null, null, null, { withTest: true } );
        allNodes( els['expwf-test'] ).find( ( n ) => n.tag === 'input' && hasClass( n, 'expwf-test-node' ) ).value = '61';
        await res.runTest( [ 'ai_ok' ] );
        const line = allNodes( els['expwf-test'] ).find( ( n ) => /^Timer .* is due/.test( n.textContent || '' ) && !n.children.length );
        assert.ok( line.textContent.startsWith( 'Timer Withdraw after a day is due' ), line.textContent );
    } finally {
        delete expire.name;
    }
} );

test( 'a test run shows a timer as a formatted date, never as a ten-digit number', async () => {
    const seconds = 1796144670;
    const api = fakeApi( { testRun: { ok: true, findings: [], result: { stage: 'draft', steps: [
        { transition: 'ai_ok', from: 'ai_draft', to: 'draft', actions: [], timers: [ { transition: 'expire', due: seconds } ] } ] } } } );
    const { res, els } = setup( true, api, null, null, null, { withTest: true } );
    allNodes( els['expwf-test'] ).find( ( n ) => n.tag === 'input' && hasClass( n, 'expwf-test-node' ) ).value = '61';
    await res.runTest( [ 'ai_ok' ] );
    const line = allNodes( els['expwf-test'] ).find( ( n ) => /Timer expire is due/.test( n.textContent || '' ) && !n.children.length );
    assert.ok( line, 'timer line present' );
    assert.ok( !/\d{10}/.test( line.textContent ), line.textContent );
    assert.ok( line.textContent.includes( editorJs.formatDue( seconds, '' ) ) );
} );

/* Condition trigger (D:add-workflow-condition-transitions/7). */
const conditionConf = { conditionTests: { tests: [ 'filled', 'alt_text', 'relation', 'related' ], datatypes: { alt_text: [ 'ezimage' ], relation: [ 'ezobjectrelation', 'ezobjectrelationlist' ] }, max: 3 },
    classAttributes: { article: [ { identifier: 'title', name: 'Title', datatype: 'ezstring' }, { identifier: 'cover', name: 'Cover', datatype: 'ezimage' }, { identifier: 'body', name: 'Body', datatype: 'ezxmltext' } ] } };

function conditionSetup( extra = conditionConf ) {
    const s = setup( true, null, null, extra );
    selectStage( s.log, s.res, 'manual' );
    s.res.selectTransition( idKey( s.res, 'manual' ), 0 );
    const tr = s.res.model[idKey( s.res, 'manual' )].transitions[0];
    tr.roles = [ 3 ]; tr.comment = 'required';
    segmentButton( s.els['expwf-panel'], 'Condition' ).listeners.click();
    return { ...s, tr };
}
const condRowsOf = ( panel ) => all( panel, ( n ) => n.classes.includes( 'expwf-condition-row' ) );
const clickOn = ( node ) => { node.listeners.change ? ( node.checked = true, node.listeners.change() ) : node.listeners.click(); };
const buttonOf = ( panel, cls ) => all( panel, ( n ) => n.tag === 'button' && n.classes.includes( cls ) )[0];

test( 'Build a checklist: switching to condition, adding two rows shows both, roles and comment are gone, the definition carries both tests', () => {
    const { res, els, tr } = conditionSetup();
    assert.equal( tr.by, 'condition' );
    assert.deepStrictEqual( tr.when, { all: [] } );
    assert.ok( !( 'roles' in tr ) && !( 'comment' in tr ) );
    assert.ok( !findField( els['expwf-panel'], 'Roles' ) && !findField( els['expwf-panel'], 'Comment' ) );
    buttonOf( els['expwf-panel'], 'expwf-condition-add' ).listeners.click();
    buttonOf( els['expwf-panel'], 'expwf-condition-add' ).listeners.click();
    assert.equal( condRowsOf( els['expwf-panel'] ).length, 2 );
    assert.deepStrictEqual( tr.when.all, [ { test: 'filled', attribute: '' }, { test: 'filled', attribute: '' } ] );
    let rows = condRowsOf( els['expwf-panel'] );
    clickOn( radioOf( rows[0], 'title' ) );
    rows = condRowsOf( els['expwf-panel'] );
    clickOn( radioOf( rows[1], 'alt_text' ) );
    rows = condRowsOf( els['expwf-panel'] );
    clickOn( radioOf( rows[1], 'cover' ) );
    assert.deepStrictEqual( res.currentDefinition().transitions.find( ( t ) => t.id === tr.id ).when, { all: [ { test: 'filled', attribute: 'title' }, { test: 'alt_text', attribute: 'cover' } ] } );
    clickOn( all( condRowsOf( els['expwf-panel'] )[0], ( n ) => n.tag === 'button' && n.classes.includes( 'expwf-condition-remove' ) )[0] );
    assert.equal( condRowsOf( els['expwf-panel'] ).length, 1 );
    assert.deepStrictEqual( tr.when.all, [ { test: 'alt_text', attribute: 'cover' } ] );
} );

test( 'Only fitting attributes offered: alt text lists image attributes only, filled lists all, a test change drops an unfitting attribute', () => {
    const { els, tr } = conditionSetup();
    buttonOf( els['expwf-panel'], 'expwf-condition-add' ).listeners.click();
    let row = condRowsOf( els['expwf-panel'] )[0];
    assert.deepStrictEqual( all( row, ( n ) => n.tag === 'input' && /_attribute$/.test( n.attrs.name || '' ) ).map( ( n ) => n.attrs.value ), [ 'title', 'cover', 'body' ] );
    clickOn( radioOf( row, 'title' ) );
    clickOn( radioOf( condRowsOf( els['expwf-panel'] )[0], 'alt_text' ) );
    row = condRowsOf( els['expwf-panel'] )[0];
    assert.deepStrictEqual( all( row, ( n ) => n.tag === 'input' && /_attribute$/.test( n.attrs.name || '' ) ).map( ( n ) => n.attrs.value ), [ 'cover' ] );
    assert.deepStrictEqual( tr.when.all, [ { test: 'alt_text', attribute: '' } ] );
} );

test( 'a related-object test offers the classes with any class first and stores the class only when chosen', () => {
    const { els, tr } = conditionSetup();
    buttonOf( els['expwf-panel'], 'expwf-condition-add' ).listeners.click();
    clickOn( radioOf( condRowsOf( els['expwf-panel'] )[0], 'related' ) );
    assert.deepStrictEqual( tr.when.all, [ { test: 'related' } ] );
    const row = condRowsOf( els['expwf-panel'] )[0];
    assert.deepStrictEqual( all( row, ( n ) => n.tag === 'input' && /_class$/.test( n.attrs.name || '' ) ).map( ( n ) => n.attrs.value ), [ '', 'article', 'folder' ] );
    clickOn( radioOf( row, 'folder' ) );
    assert.deepStrictEqual( tr.when.all, [ { test: 'related', class: 'folder' } ] );
    clickOn( radioOf( condRowsOf( els['expwf-panel'] )[0], '' ) );
    assert.deepStrictEqual( tr.when.all, [ { test: 'related' } ] );
} );

test( 'No binding yet: the panel says the attributes come from the bound classes and a binding is needed first', () => {
    const { els } = conditionSetup( { conditionTests: conditionConf.conditionTests, classAttributes: {} } );
    buttonOf( els['expwf-panel'], 'expwf-condition-add' ).listeners.click();
    assert.match( allText( els['expwf-panel'] ), /bound classes: bind a class to this workflow first/ );
    assert.equal( condRowsOf( els['expwf-panel'] ).length, 1 );
} );

test( 'the add button is disabled at the maximum and adds nothing more', () => {
    const { els, tr } = conditionSetup();
    for ( let i = 0; i < 3; i++ ) buttonOf( els['expwf-panel'], 'expwf-condition-add' ).listeners.click();
    const add = buttonOf( els['expwf-panel'], 'expwf-condition-add' );
    assert.equal( add.attrs.disabled, 'disabled' );
    add.listeners.click();
    assert.equal( tr.when.all.length, 3 );
} );

test( 'a condition transition shows the check-square icon in its box row', () => {
    const { res, host, tr } = conditionSetup();
    const row = all( boxOf( host, idKey( res, 'manual' ) ), ( n ) => n.classes.includes( 'expwf-by-condition' ) )[0];
    assert.ok( row );
    assert.ok( all( row, ( n ) => n.classes.includes( 'a4-bi-check2-square' ) ).length >= 1 );
} );

test( 'approval_mail offers the person transitions of its own stage and stores the ticked one', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'review' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Approval mail' ).listeners.click();
    const row = rowsOf( els['expwf-panel'], 'Actions on entering' )[0];
    const texts = all( row, ( n ) => n.classes.includes( 'expwf-choice' ) ).map( ( r ) => r.children[1].textContent );
    assert.deepStrictEqual( texts, [ 'approve', 'send_back' ] );
    const box = checkbox( row, 'approve' );
    box.checked = true;
    box.listeners.change();
    assert.deepStrictEqual( stageById( res, 'review' ).on_enter, [ { action: 'approval_mail', params: { transitions: [ 'approve' ] } } ] );
} );

test( 'approval_mail on a stage without a person transition shows the hint', () => {
    const { res, els, log } = setup();
    selectStage( log, res, 'approved' );
    addButton( els['expwf-panel'], 'Actions on entering', 'Approval mail' ).listeners.click();
    const hints = allNodes( els['expwf-panel'] ).filter( ( n ) => hasClass( n, 'expwf-field-hint' ) ).map( ( n ) => n.textContent );
    assert.ok( hints.includes( 'This stage has no person transition to link.' ), hints.join( '|' ) );
    assert.equal( all( rowsOf( els['expwf-panel'], 'Actions on entering' )[0], ( n ) => n.classes.includes( 'expwf-choice' ) ).length, 0 );
} );

/* D:add-workflow-inbound-callbacks/11 */
test( 'switching a person transition to external callback keeps its identity, shows hook and expiry and recolours the arrow', () => {
    const { res, els, log } = setup( true, null, null, { hooks: [ 'agency', 'erp' ] } );
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'person' );
    tr.name = 'Delivered';
    const index = res.model['1'].transitions.length - 1;
    log.handlers.connect( '1', index, '2' );
    res.selectTransition( 1, index );
    findField( els['expwf-panel'], 'Fired by' ).children[1].children[5].listeners.click();
    const now = res.model['1'].transitions[index];
    assert.equal( now.by, 'callback' );
    assert.equal( now.id, tr.id );
    assert.equal( now.name, 'Delivered' );
    assert.equal( now.hook, '' );
    assert.equal( now.expires, 'P7D' );
    assert.equal( log.labels['1:' + index].by, 'callback' );
    assert.equal( findField( els['expwf-panel'], 'Roles' ), undefined );
    const hookList = findField( els['expwf-panel'], 'Webhook' ).children[1];
    assert.deepEqual( hookList.children.map( ( r ) => r.children[0].attrs.value ), [ 'agency', 'erp' ] );
    hookList.children[0].children[0].checked = true;
    hookList.children[0].children[0].listeners.change();
    assert.equal( res.model['1'].transitions[index].hook, 'agency' );
    const expires = findField( els['expwf-panel'], 'Expires after' ).children[1];
    assert.equal( expires.value, 'P7D' );
    expires.value = 'P2D';
    expires.listeners.change();
    assert.equal( res.model['1'].transitions[index].expires, 'P2D' );
} );

test( 'external callback without webhooks says that a webhook must be created first', () => {
    const { res, els, log } = setup( true, null, null, { hooks: [] } );
    log.handlers.nodeSelected( 1 );
    res.addTransition( 'person' );
    const index = res.model['1'].transitions.length - 1;
    res.selectTransition( 1, index );
    findField( els['expwf-panel'], 'Fired by' ).children[1].children[5].listeners.click();
    assert.match( JSON.stringify( walkText( els['expwf-panel'] ) ), /Create a webhook first\./ );
} );

/* D:add-workflow-translation-join/9 */
test( 'switching a person transition to all translations finished: languages as checkboxes, person options gone, join colour', () => {
    const { res, els, log } = setup( true, null, null, { languages: [ { locale: 'eng-GB', name: 'English' }, { locale: 'fre-FR', name: 'French' }, { locale: 'ger-DE', name: 'German' } ] } );
    log.handlers.nodeSelected( 1 );
    const tr = res.addTransition( 'person' );
    tr.name = 'Complete';
    const index = res.model['1'].transitions.length - 1;
    log.handlers.connect( '1', index, '2' );
    res.selectTransition( 1, index );
    findField( els['expwf-panel'], 'Fired by' ).children[1].children[6].listeners.click();
    const now = res.model['1'].transitions[index];
    assert.equal( now.by, 'join' );
    assert.equal( now.id, tr.id );
    assert.equal( now.name, 'Complete' );
    assert.deepEqual( now.languages, [] );
    assert.equal( log.labels['1:' + index].by, 'join' );
    assert.equal( findField( els['expwf-panel'], 'Roles' ), undefined );
    const list = findField( els['expwf-panel'], 'Languages' ).children[1];
    assert.deepEqual( list.children.map( ( r ) => r.children[0].attrs.value ), [ 'eng-GB', 'fre-FR', 'ger-DE' ] );
    list.children[0].children[0].checked = true;
    list.children[0].children[0].listeners.change();
    list.children[1].children[0].checked = true;
    list.children[1].children[0].listeners.change();
    const saved = res.model['1'].transitions[index];
    assert.equal( saved.by, 'join' );
    assert.deepEqual( saved.languages, [ 'eng-GB', 'fre-FR' ] );
} );

test( 'Scenario: Choose nobody - the edit radio writes the rule, the box gets a lock mark, anyone removes both', () => {
    const labels = { field_edit: 'Who may edit', edit_anyone: 'Anyone', edit_author: 'Author', edit_assignees: 'Assignees', edit_nobody: 'Nobody', edit_lock_mark: 'Locked' };
    const { res, host, log, els } = setup( true, null, labels );
    log.handlers.nodeSelected( 1 );
    assert.ok( !childWith( boxOf( host, 1 ), 'expwf-lock-mark' ) );
    const field = findField( els['expwf-panel'], 'Who may edit' );
    const rows = field.children[1].children;
    assert.deepEqual( rows.map( ( r ) => r.children[1].textContent ), [ 'Anyone', 'Author', 'Assignees', 'Nobody' ] );
    assert.ok( rows.every( ( r ) => r.children[0].attrs.type === 'radio' ) );
    assert.equal( rows[0].children[0].checked, true, 'no key reads as anyone' );
    rows[3].children[0].listeners.change();
    assert.equal( res.model['1'].edit, 'nobody' );
    assert.equal( res.currentDefinition().stages.find( ( s ) => s.id === res.model['1'].id ).edit, 'nobody' );
    assert.equal( childWith( boxOf( host, 1 ), 'expwf-lock-mark' ).textContent, 'Locked' );
    findField( els['expwf-panel'], 'Who may edit' ).children[1].children[0].children[0].listeners.change();
    assert.ok( !( 'edit' in res.model['1'] ) );
    assert.ok( !( 'edit' in res.currentDefinition().stages.find( ( s ) => s.id === res.model['1'].id ) ) );
    assert.ok( !childWith( boxOf( host, 1 ), 'expwf-lock-mark' ) );
    assert.ok( allNodes( boxOf( host, 1 ) ).every( ( n ) => n.tag !== 'select' && !( 'style' in n.attrs ) ) );
} );

test( 'a locked stage shows its mark on load, also in a read-only view', () => {
    const locked = JSON.parse( JSON.stringify( definition ) );
    locked.stages[0].edit = 'nobody';
    for ( const readOnly of [ false, true ] ) {
        const { res, host } = setup( true, null, { edit_lock_mark: 'Locked' }, { definition: locked, readOnly } );
        const id = Object.keys( res.model ).find( ( k ) => res.model[k].id === locked.stages[0].id );
        assert.ok( childWith( boxOf( host, id ), 'expwf-lock-mark' ) );
    }
} );
