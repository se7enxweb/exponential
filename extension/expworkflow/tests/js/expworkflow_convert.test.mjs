import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';

const require = createRequire( import.meta.url );
const { toGraph, fromGraph, findingTargets, transitionClass, panelFields, outwardTargets } = require( '../../design/admin4/javascript/expworkflow_convert.js' );
const convert = require( '../../design/admin4/javascript/expworkflow_convert.js' );
const load = () => JSON.parse( readFileSync( new URL( './fixtures/news_article.json', import.meta.url ), 'utf8' ) );
const headOf = ( d ) => ( { identifier: d.identifier, name: d.name, start: d.start } );

test( 'each by maps to its class', () => {
    assert.equal( transitionClass( 'person' ), 'expwf-by-person' );
    assert.equal( transitionClass( 'job' ), 'expwf-by-job' );
    assert.equal( transitionClass( 'timer' ), 'expwf-by-timer' );
} );

test( 'findings map to node, edge and definition', () => {
    const d = load();
    const ids = {};
    d.stages.forEach( ( s, i ) => { ids[s.id] = String( i + 1 ); } );
    const r = findingTargets( [
        { target_type: 'stage', target_id: 'expired', text: 'orphan' },
        { target_type: 'transition', target_id: 'send_back', text: 'bad' },
        { target_type: 'definition', target_id: '', text: 'no start' },
        { target_type: 'binding', target_id: '3', text: 'tie' }
    ], ids, d );
    assert.deepStrictEqual( r.nodes, { '7': [ 'orphan' ] } );
    assert.deepStrictEqual( r.edges, { '4:2': [ 'bad' ] } );
    assert.deepStrictEqual( r.definition, [ 'no start', 'tie' ] );
} );

test( 'remind.to is a radio of the three recipient tokens with their labels', () => {
    const f = panelFields( { type: 'transition', transition: { by: 'timer' } }, { labels: { to_author: 'Author', to_owner: 'Owner', to_assignees: 'Assignees' } } );
    const r = f.find( x => x.name === 'remind.to' );
    assert.equal( r.type, 'radio' );
    assert.deepStrictEqual( r.options, [ { id: 'author', name: 'Author' }, { id: 'owner', name: 'Owner' }, { id: 'assignees', name: 'Assignees' } ] );
    assert.equal( r.free, true, 'a user:<id> or group:<id> token has a free field beside the radios' );
} );

test( 'a user or group token in remind.to survives the round trip', () => {
    for ( const to of [ 'user:5', 'group:3' ] ) {
        const def = { identifier: 'x', name: 'X', start: 'a', stages: [ { id: 'a', kind: 'waiting' }, { id: 'b', kind: 'closed' } ],
            transitions: [ { id: 't', from: 'a', to: 'b', by: 'timer', at: { after: 'P1D' }, remind: { before: 'PT1H', to } } ] };
        assert.deepStrictEqual( ( () => { const g = toGraph( def ); return fromGraph( g.nodes, g.edges, def ); } )().transitions[0].remind, { before: 'PT1H', to } );
    }
} );

test( 'panelFields of a timer transition offers the time as one field and the reminder as a duration', () => {
    const f = panelFields( { type: 'transition', transition: { by: 'timer' } }, { dateAttributes: [ 'publish_date' ] } );
    const a = f.find( x => x.name === 'at' );
    assert.equal( a.type, 'timer' );
    assert.deepStrictEqual( a.dateAttributes, [ 'publish_date' ] );
    assert.deepStrictEqual( a.fallbacks.map( ( o ) => o.id ), [ 'now', 'never' ] );
    assert.equal( f.find( x => x.name === 'remind.before' ).type, 'duration' );
} );

test( 'durations: number and unit to ISO 8601 and back, other forms are not simple', () => {
    assert.equal( convert.formatDuration( 30, 'minutes' ), 'PT30M' );
    assert.equal( convert.formatDuration( '2', 'hours' ), 'PT2H' );
    assert.equal( convert.formatDuration( 3, 'days' ), 'P3D' );
    assert.equal( convert.formatDuration( 0, 'days' ), undefined );
    assert.equal( convert.formatDuration( 1.5, 'days' ), undefined );
    assert.equal( convert.formatDuration( 2, 'weeks' ), undefined );
    assert.deepStrictEqual( convert.parseDuration( 'PT30M' ), { amount: 30, unit: 'minutes' } );
    assert.deepStrictEqual( convert.parseDuration( 'P3D' ), { amount: 3, unit: 'days' } );
    assert.equal( convert.parseDuration( 'P1M' ), null );
    assert.equal( convert.parseDuration( 'P1DT12H' ), null );
    assert.equal( convert.parseDuration( undefined ), null );
} );

test( 'slugId derives a valid, unique identifier from a name', () => {
    assert.equal( convert.slugId( 'In Prüfung', 'stage', [] ), 'in_pruefung' );
    assert.equal( convert.slugId( 'Veröffentlichungsdatum', 't', [] ), 'veroeffentlichungsdatum' );
    assert.equal( convert.slugId( 'Straße & Café', 'stage', [] ), 'strasse_cafe' );
    assert.equal( convert.slugId( '2. Lesung', 'stage', [] ), 'stage_2_lesung' );
    assert.equal( convert.slugId( '!!!', 't', [] ), 't' );
    assert.equal( convert.slugId( 'Einreichen', 't', [ 'einreichen' ] ), 'einreichen_2' );
    assert.equal( convert.slugId( 'Einreichen', 't', [ 'einreichen', 'einreichen_2' ] ), 'einreichen_3' );
    const long = convert.slugId( 'Eine sehr lange Bezeichnung für eine Stufe', 'stage', [] );
    assert.ok( /^[a-z][a-z0-9_]{0,29}$/.test( long ), long );
    const longTaken = convert.slugId( 'Eine sehr lange Bezeichnung für eine Stufe', 'stage', [ long ] );
    assert.ok( /^[a-z][a-z0-9_]{0,29}$/.test( longTaken ) && longTaken !== long && longTaken.endsWith( '_2' ), longTaken );
} );

test( 'panelFields per kind', () => {
    const names = ( t ) => panelFields( t, {} ).map( x => x.name );
    assert.ok( names( { type: 'stage' } ).includes( 'kind' ) );
    assert.ok( names( { type: 'transition', transition: { by: 'job' } } ).includes( 'on' ) );
    assert.ok( names( { type: 'transition', transition: { by: 'person' } } ).includes( 'roles' ) );
    assert.ok( !names( { type: 'transition', transition: { by: 'person' } } ).includes( 'at' ) );
} );

test( 'panelFields gives translated names but stored ids', () => {
    const labels = { kind_draft: 'Draft', kind_waiting: 'Waiting', kind_published: 'Published', kind_closed: 'Closed',
        comment_none: 'none', comment_optional: 'optional', comment_required: 'required',
        fallback_now: 'now', fallback_never: 'no fallback', on_done: 'done', on_failed: 'failed' };
    const find = ( f, n ) => f.find( x => x.name === n ).options;
    const stage = panelFields( { type: 'stage' }, { labels } );
    assert.deepStrictEqual( find( stage, 'kind' ), [ { id: 'draft', name: 'Draft' }, { id: 'waiting', name: 'Waiting' }, { id: 'published', name: 'Published' }, { id: 'closed', name: 'Closed' } ] );
    assert.deepStrictEqual( find( panelFields( { type: 'transition', transition: { by: 'person' } }, { labels } ), 'comment' ).map( o => o.id ), [ 'none', 'optional', 'required' ] );
    assert.deepStrictEqual( find( panelFields( { type: 'transition', transition: { by: 'job' } }, { labels } ), 'on' ), [ { id: 'done', name: 'done' }, { id: 'failed', name: 'failed' } ] );
    assert.deepStrictEqual( panelFields( { type: 'transition', transition: { by: 'timer' } }, { labels } ).find( x => x.name === 'at' ).fallbacks, [ { id: 'now', name: 'now' }, { id: 'never', name: 'no fallback' } ] );
    assert.deepStrictEqual( find( panelFields( { type: 'stage' }, {} ), 'kind' )[0], { id: 'draft', name: 'draft' } );
} );

const ACTIONS = [ { name: 'webhook', outward: true }, { name: 'notify', outward: false } ];

test( 'Scenario: Webhook marked in the editor', () => {
    const d = { stages: [ { id: 'a', on_enter: [ { action: 'webhook' } ] }, { id: 'b' } ], transitions: [
        { id: 't1', from: 'a', to: 'b', actions: [ { action: 'notify' }, { action: 'webhook' } ] },
        { id: 't2', from: 'b', to: 'a' } ] };
    assert.deepStrictEqual( outwardTargets( d, ACTIONS ), { stages: [ 'a' ], transitions: [ 't1' ] } );
} );

test( 'Scenario: Notify is not outward', () => {
    const d = { stages: [ { id: 'a', on_enter: [ { action: 'notify' } ] } ], transitions: [ { id: 't', from: 'a', to: 'a', actions: [ { action: 'notify' } ] } ] };
    assert.deepStrictEqual( outwardTargets( d, ACTIONS ), { stages: [], transitions: [] } );
    assert.deepStrictEqual( outwardTargets( {}, undefined ), { stages: [], transitions: [] } );
} );

test( 'review fields only for person transitions from waiting stages', () => {
    const d = load();
    const ctx = { groups: [ { id: 7, name: 'Editors' } ], stageKindOf: ( id ) => d.stages.find( ( s ) => s.id === id ).kind };
    const names = ( t ) => panelFields( { type: 'transition', transition: t }, ctx ).map( ( x ) => x.name );
    const byId = ( id ) => d.transitions.find( ( t ) => t.id === id );
    assert.deepStrictEqual( names( byId( 'approve' ) ).filter( ( n ) => [ 'quorum.min', 'veto', 'author_selects', 'reviewers_may_edit' ].includes( n ) ), [ 'quorum.min', 'veto', 'author_selects', 'reviewers_may_edit' ] );
    const f = panelFields( { type: 'transition', transition: byId( 'approve' ) }, ctx );
    const g = f.find( ( x ) => x.name === 'author_selects' );
    assert.equal( g.type, 'group' );
    assert.deepStrictEqual( g.fields.map( ( x ) => [ x.name, x.type ] ), [ [ 'author_selects.from_groups', 'checkbox' ], [ 'author_selects.min', 'number' ], [ 'author_selects.max', 'number' ] ] );
    assert.deepStrictEqual( g.fields[0].options, ctx.groups );
    assert.equal( f.find( ( x ) => x.name === 'quorum.min' ).min, 1 );
    assert.equal( f.find( ( x ) => x.name === 'veto' ).type, 'toggle' );
    const none = ( t ) => names( t ).some( ( n ) => [ 'quorum.min', 'veto', 'author_selects', 'reviewers_may_edit' ].includes( n ) );
    assert.ok( !none( byId( 'submit' ) ) );
    assert.ok( !none( { by: 'job', from: 'review' } ) );
    assert.ok( !none( { by: 'timer', from: 'review' } ) );
    assert.ok( !none( { by: 'person', from: 'published' } ) );
} );

test( 'switchTrigger keeps id, name, from, to and actions and drops the old keys', () => {
    const person = { id: 't1', name: 'Publish', from: 'a', to: 'b', by: 'person', roles: [ 3 ], comment: 'required', veto: true, actions: [ { action: 'notify' } ] };
    const timer = convert.switchTrigger( person, 'timer' );
    assert.deepStrictEqual( timer, { id: 't1', name: 'Publish', from: 'a', to: 'b', by: 'timer', at: { after: 'P1D' }, actions: [ { action: 'notify' } ] } );
    const back = convert.switchTrigger( timer, 'person' );
    assert.deepStrictEqual( back, { id: 't1', name: 'Publish', from: 'a', to: 'b', by: 'person', actions: [ { action: 'notify' } ] } );
    assert.deepStrictEqual( convert.switchTrigger( back, 'job' ).on, 'done' );
    assert.ok( !( 'actions' in convert.switchTrigger( { id: 'x', name: '', from: 'a', to: '', by: 'job', on: 'done' }, 'person' ) ) );
} );

test( 'panelFields leads a transition with the trigger segment, job disabled without a job action', () => {
    const labels = { by_person: 'Person', by_job: 'Job', by_timer: 'Timer', job_needs_action: 'Needs job' };
    const t = { id: 't1', from: 'a', to: 'b', by: 'person' };
    const f = convert.panelFields( { type: 'transition', transition: t }, { labels, stageRunsJob: () => false } );
    assert.equal( f[0].name, 'by' );
    assert.equal( f[0].type, 'segment' );
    assert.deepStrictEqual( f[0].options.map( ( o ) => o.id ), [ 'person', 'job', 'timer', 'state', 'condition', 'callback', 'join' ] );
    assert.equal( f[0].options[1].disabled, true );
    assert.equal( f[0].options[1].title, 'Needs job' );
    const ok = convert.panelFields( { type: 'transition', transition: t }, { labels, stageRunsJob: () => true } );
    assert.ok( !ok[0].options[1].disabled );
    const isJob = convert.panelFields( { type: 'transition', transition: { ...t, by: 'job' } }, { labels, stageRunsJob: () => false } );
    assert.ok( !isJob[0].options[1].disabled );
} );

test( 'the stage panel has a text field for the description', () => {
    const f = panelFields( { type: 'stage' }, {} ).find( ( x ) => x.name === 'description' );
    assert.equal( f.type, 'text' );
} );

test( 'panelFields gives the actions field type for entering and transition actions', () => {
    assert.equal( panelFields( { type: 'stage' }, {} ).find( ( x ) => x.name === 'on_enter' ).type, 'actions' );
    assert.equal( panelFields( { type: 'transition', transition: { by: 'person' } }, {} ).find( ( x ) => x.name === 'actions' ).type, 'actions' );
} );

test( 'panelFields of every transition kind offers the target after id and name (D:fix-workflow-editor-usability/1)', () => {
    for ( const by of [ 'person', 'job', 'timer' ] ) {
        const names = panelFields( { type: 'transition', transition: { by } }, {} ).map( ( x ) => x.name );
        assert.equal( names.indexOf( 'leads_to' ), names.indexOf( 'name' ) + 1, by );
        assert.equal( panelFields( { type: 'transition', transition: { by } }, {} ).find( ( x ) => x.name === 'leads_to' ).type, 'target' );
    }
    assert.ok( !panelFields( { type: 'stage' }, {} ).some( ( x ) => x.name === 'leads_to' ) );
} );

const deepFreeze = ( o ) => { if ( o && typeof o === 'object' ) { Object.values( o ).forEach( deepFreeze ); Object.freeze( o ); } return o; };

/* The fixture's boxes sit 245 px apart; the graph spreads them (D:fix-workflow-browser-findings/1), everything else is unchanged. */
const spreadFixture = ( d ) => {
    const out = JSON.parse( JSON.stringify( d ) );
    toGraph( d ).nodes.forEach( ( n ) => { out.layout[n.stage.id] = [ n.x, n.y ]; } );
    return out;
};

test( 'graph round trip equals the fixture', () => {
    const d = load();
    const g = toGraph( d );
    assert.deepStrictEqual( fromGraph( g.nodes, g.edges, headOf( d ) ), spreadFixture( d ) );
} );

test( 'graph has one node per stage, keyed by stage order', () => {
    const d = load();
    const g = toGraph( d );
    assert.deepStrictEqual( g.nodes.map( n => n.key ), d.stages.map( ( s, i ) => String( i + 1 ) ) );
    assert.equal( g.nodes[3].stage.id, 'review' );
    assert.equal( g.nodes[3].x, 20 + Math.round( ( 510 - 20 ) * 360 / 245 ) );
} );

test( 'k-th transition is the edge with index k', () => {
    const d = load();
    const g = toGraph( d );
    const review = g.nodes[3];
    assert.equal( review.stage.transitions[1].id, 'send_back' );
    const edge = g.edges.find( e => e.from === '4' && e.index === 1 );
    assert.equal( g.nodes.find( n => n.key === edge.to ).stage.id, 'draft' );
} );

test( 'graph: edge-less port gives empty to', () => {
    const d = load();
    const g = toGraph( d );
    const edges = g.edges.filter( e => !( e.from === '4' && e.index === 1 ) );
    const out = fromGraph( g.nodes, edges, headOf( d ) );
    assert.equal( out.transitions.find( t => t.id === 'send_back' ).to, '' );
    assert.equal( out.transitions.find( t => t.id === 'approve' ).to, 'approved' );
} );

test( 'graph: unknown target gives no edge', () => {
    const d = load();
    d.transitions[0].to = 'nowhere';
    assert.equal( toGraph( d ).edges.length, d.transitions.length - 1 );
} );

test( 'graph: missing layout gives distinct grid positions', () => {
    const d = load();
    delete d.layout;
    const nodes = toGraph( d ).nodes;
    nodes.forEach( n => { assert.equal( typeof n.x, 'number' ); assert.equal( typeof n.y, 'number' ); } );
    assert.equal( new Set( nodes.map( n => n.x + ',' + n.y ) ).size, nodes.length );
} );

test( 'graph: empty nested options are dropped', () => {
    const d = load();
    const g = toGraph( d );
    g.nodes[3].stage.transitions[0].quorum = {};
    g.nodes[3].stage.transitions[0].author_selects = {};
    g.nodes[3].stage.transitions[0].remind = {};
    const out = fromGraph( g.nodes, g.edges, headOf( d ) );
    assert.deepStrictEqual( out, spreadFixture( d ) );
} );

test( 'graph: inputs are not mutated', () => {
    const d = deepFreeze( load() );
    const g = toGraph( d );
    const before = JSON.stringify( g );
    deepFreeze( g );
    fromGraph( g.nodes, g.edges, headOf( d ) );
    assert.equal( JSON.stringify( g ), before );
} );

test( 'graph: state_group and share_notes only when in head', () => {
    const d = load();
    const g = toGraph( d );
    const out = fromGraph( g.nodes, g.edges, { ...headOf( d ), state_group: 7, share_notes: false } );
    assert.equal( out.state_group, 7 );
    assert.strictEqual( out.share_notes, false );
    const plain = fromGraph( g.nodes, g.edges, headOf( d ) );
    assert.ok( !( 'state_group' in plain ) && !( 'share_notes' in plain ) );
} );

test( 'graph: moved node lands in layout', () => {
    const d = load();
    const g = toGraph( d );
    g.nodes[0].x = 11; g.nodes[0].y = 22;
    assert.deepStrictEqual( fromGraph( g.nodes, g.edges, headOf( d ) ).layout[d.stages[0].id], [ 11, 22 ] );
} );

/* D:add-workflow-object-state-trigger/10 */
test( 'the state trigger has its class, survives the graph round trip and the segment offers it', () => {
    assert.equal( transitionClass( 'state' ), 'expwf-by-state' );
    const d = load();
    d.transitions.push( { id: 'cleared', name: 'Cleared', from: d.stages[0].id, to: d.stages[1].id, by: 'state', state: { group: 'rights', state: 'cleared' } } );
    const g = toGraph( d );
    const back = fromGraph( g.nodes, g.edges, headOf( d ) );
    assert.deepStrictEqual( back.transitions.find( ( t ) => t.id === 'cleared' ).state, { group: 'rights', state: 'cleared' } );
    const f = panelFields( { type: 'transition', transition: { by: 'person' } }, {} );
    assert.deepStrictEqual( f[0].options.map( ( o ) => o.id ), [ 'person', 'job', 'timer', 'state', 'condition', 'callback', 'join' ] );
} );

test( 'switchTrigger to state starts empty and away from state drops the key', () => {
    const person = { id: 't1', name: 'Cleared', from: 'a', to: 'b', by: 'person', roles: [ 3 ], comment: 'required' };
    const st = convert.switchTrigger( person, 'state' );
    assert.deepStrictEqual( st, { id: 't1', name: 'Cleared', from: 'a', to: 'b', by: 'state', state: { group: '', state: '' } } );
    assert.ok( !( 'state' in convert.switchTrigger( { ...st, state: { group: 'rights', state: 'cleared' } }, 'timer' ) ) );
    assert.ok( !( 'state' in convert.switchTrigger( st, 'person' ) ) );
} );

test( 'panelFields of a state transition: group radios without the own group, then the states of the chosen group; no roles or comment', () => {
    const context = { ownStateGroup: 'wf_news', labels: { state_group_missing: 'Create a group first' }, stateGroups: [
        { identifier: 'wf_news', name: 'Own', states: { a: 'A' } },
        { identifier: 'rights', name: 'Rights', states: { cleared: 'Cleared', open: 'Open' } },
        { identifier: 'other', name: 'Other', states: {} } ] };
    const t = { id: 't', from: 'a', to: 'b', by: 'state', state: { group: '', state: '' } };
    let f = panelFields( { type: 'transition', transition: t }, context );
    const group = f.find( ( x ) => x.name === 'state.group' );
    assert.equal( group.type, 'radio' );
    assert.deepStrictEqual( group.options, [ { id: 'rights', name: 'Rights' }, { id: 'other', name: 'Other' } ] );
    assert.ok( !f.some( ( x ) => x.name === 'state.state' ) );
    f = panelFields( { type: 'transition', transition: { ...t, state: { group: 'rights', state: 'cleared' } } }, context );
    assert.deepStrictEqual( f.find( ( x ) => x.name === 'state.state' ).options, [ { id: 'cleared', name: 'Cleared' }, { id: 'open', name: 'Open' } ] );
    assert.ok( !f.some( ( x ) => x.name === 'roles' || x.name === 'comment' ) );
    assert.ok( f.some( ( x ) => x.name === 'actions' ) );
} );

test( 'panelFields of a state transition without a usable group shows a notice instead of radios', () => {
    const context = { ownStateGroup: 'wf_news', labels: { state_group_missing: 'Create a group first' }, stateGroups: [ { identifier: 'wf_news', name: 'Own', states: {} } ] };
    const f = panelFields( { type: 'transition', transition: { id: 't', by: 'state' } }, context );
    assert.deepStrictEqual( f.find( ( x ) => x.type === 'notice' ), { name: 'state', type: 'notice', text: 'Create a group first' } );
    assert.ok( !f.some( ( x ) => x.type === 'radio' ) );
} );

/* D:fix-workflow-browser-findings/1 */
const centreGaps = ( nodes ) => {
    const out = [];
    nodes.forEach( ( a, i ) => nodes.slice( i + 1 ).forEach( ( b ) => { if ( Math.abs( a.y - b.y ) < 60 ) { out.push( Math.abs( a.x - b.x ) - 220 ); } } ) );
    return out;
};

test( 'a tight stored layout is spread so labels fit between boxes, order and y kept', () => {
    const d = load();
    const tight = { ...d, layout: Object.fromEntries( d.stages.map( ( s, i ) => [ s.id, [ i * 230, 150 ] ] ) ) };
    const g = toGraph( tight );
    assert.ok( Math.min( ...centreGaps( g.nodes ) ) >= 140 );
    assert.deepEqual( g.nodes.map( ( n ) => n.y ), d.stages.map( () => 150 ) );
    for ( let i = 1; i < g.nodes.length; i++ ) { assert.ok( g.nodes[i].x > g.nodes[i - 1].x ); }
} );

test( 'a second row close vertically counts as the same row; far rows do not', () => {
    const d = load();
    const tight = { ...d, layout: { ...d.layout, manual: [ 265, 270 ], draft: [ 245, 200 ], ai_draft: [ 20, 150 ] } };
    const g = toGraph( tight );
    const pos = ( id ) => g.nodes.find( ( n ) => n.stage.id === id );
    assert.ok( Math.abs( pos( 'draft' ).x - pos( 'ai_draft' ).x ) >= 360 );
    assert.equal( pos( 'draft' ).y, 200 );
    assert.equal( pos( 'manual' ).y, 270 );
} );

test( 'spread is idempotent through fromGraph and toGraph', () => {
    const d = load();
    const tight = { ...d, layout: Object.fromEntries( d.stages.map( ( s, i ) => [ s.id, [ i * 230 + 7, 150 ] ] ) ) };
    const g = toGraph( tight );
    const again = toGraph( fromGraph( g.nodes, g.edges, headOf( d ) ) );
    assert.deepEqual( again.nodes.map( ( n ) => [ n.x, n.y ] ), g.nodes.map( ( n ) => [ n.x, n.y ] ) );
    assert.deepEqual( convert.spread( g.nodes ).map( ( n ) => n.x ), g.nodes.map( ( n ) => n.x ) );
} );

test( 'a definition without layout gets a grid with room for a label', () => {
    const d = load();
    delete d.layout;
    const g = toGraph( d );
    assert.ok( Math.min( ...centreGaps( g.nodes ) ) >= 140 );
} );

/* D:add-workflow-condition-transitions/7 */
const conditionContext = { labels: { condition_filled: 'Filled', condition_any_class: 'Any class' },
    condition: { tests: [ 'filled', 'alt_text', 'relation', 'related' ], datatypes: { alt_text: [ 'ezimage' ], relation: [ 'ezobjectrelation', 'ezobjectrelationlist' ] }, max: 20 },
    classes: [ { identifier: 'article', name: 'Article' } ],
    classAttributes: { article: [ { identifier: 'title', name: 'Title', datatype: 'ezstring' }, { identifier: 'image', name: 'Image', datatype: 'ezimage' } ],
                       page: [ { identifier: 'title', name: 'Title', datatype: 'ezstring' }, { identifier: 'hero', name: 'Hero', datatype: 'ezimage' } ] } };

test( 'the condition trigger has its class, keeps when through the graph and is dropped by switching away', () => {
    assert.equal( transitionClass( 'condition' ), 'expwf-by-condition' );
    const d = load();
    const when = { all: [ { test: 'filled', attribute: 'title' }, { test: 'alt_text', attribute: 'image' }, { test: 'related', class: 'article' } ] };
    d.transitions.push( { id: 'complete', name: 'Complete', from: d.stages[0].id, to: d.stages[1].id, by: 'condition', when } );
    const g = toGraph( d );
    assert.deepStrictEqual( fromGraph( g.nodes, g.edges, headOf( d ) ).transitions.find( ( t ) => t.id === 'complete' ).when, when );
    const st = convert.switchTrigger( { id: 't1', name: 'Done', from: 'a', to: 'b', roles: [ 3 ], comment: 'required' }, 'condition' );
    assert.deepStrictEqual( st, { id: 't1', name: 'Done', from: 'a', to: 'b', by: 'condition', when: { all: [] } } );
    for ( const by of [ 'person', 'job', 'timer', 'state' ] ) assert.ok( !( 'when' in convert.switchTrigger( { ...st, when }, by ) ), by );
} );

test( 'panelFields of a condition transition: the condition field alone, no roles or comment, attributes once each, any class first', () => {
    const f = panelFields( { type: 'transition', transition: { id: 't', by: 'condition', when: { all: [] } } }, conditionContext );
    assert.ok( !f.some( ( x ) => x.name === 'roles' || x.name === 'comment' ) );
    const c = f.find( ( x ) => x.name === 'when' );
    assert.equal( c.type, 'condition' );
    assert.equal( c.max, 20 );
    assert.equal( c.bound, true );
    assert.deepStrictEqual( c.attributes.map( ( a ) => a.id ), [ 'title', 'image', 'hero' ] );
    assert.deepStrictEqual( c.tests.map( ( x ) => x.id ), [ 'filled', 'alt_text', 'relation', 'related' ] );
    assert.deepStrictEqual( c.classes, [ { id: '', name: 'Any class' }, { id: 'article', name: 'Article' } ] );
    assert.deepStrictEqual( convert.conditionAttributes( c, 'alt_text' ).map( ( a ) => a.id ), [ 'image', 'hero' ] );
    assert.deepStrictEqual( convert.conditionAttributes( c, 'relation' ), [] );
    assert.equal( convert.conditionAttributes( c, 'filled' ).length, 3 );
} );

test( 'a condition field without bound classes is not bound', () => {
    const f = panelFields( { type: 'transition', transition: { id: 't', by: 'condition' } }, { condition: conditionContext.condition, classAttributes: {} } );
    assert.equal( f.find( ( x ) => x.name === 'when' ).bound, false );
} );

/* D:add-workflow-inbound-callbacks/11 */
test( 'the callback trigger has its class, starts with an empty hook and P7D, keeps hook and expires through the graph', () => {
    assert.equal( transitionClass( 'callback' ), 'expwf-by-callback' );
    const st = convert.switchTrigger( { id: 't1', name: 'Delivered', from: 'a', to: 'b', roles: [ 3 ], comment: 'required', actions: [ { type: 'notify' } ] }, 'callback' );
    assert.deepStrictEqual( st, { id: 't1', name: 'Delivered', from: 'a', to: 'b', by: 'callback', hook: '', expires: 'P7D', actions: [ { type: 'notify' } ] } );
    const d = load();
    d.transitions.push( { id: 'delivered', name: 'Delivered', from: d.stages[0].id, to: d.stages[1].id, by: 'callback', hook: 'agency', expires: 'P2D' } );
    const out = fromGraph( ...( ( g ) => [ g.nodes, g.edges, headOf( d ) ] )( toGraph( d ) ) );
    const t = out.transitions.find( ( x ) => x.id === 'delivered' );
    assert.equal( t.by, 'callback' );
    assert.equal( t.hook, 'agency' );
    assert.equal( t.expires, 'P2D' );
    assert.ok( !( 'roles' in t ) );
    const back = convert.switchTrigger( t, 'person' );
    assert.ok( !( 'hook' in back ) && !( 'expires' in back ) );
} );

test( 'panelFields of a callback transition: hook radios from the config, the expiry text, no person options', () => {
    const f = panelFields( { type: 'transition', transition: { id: 't', by: 'callback', hook: 'agency', expires: 'P7D' } }, { hooks: [ 'agency', 'erp' ] } );
    assert.deepStrictEqual( f[0].options.map( ( o ) => o.id ), [ 'person', 'job', 'timer', 'state', 'condition', 'callback', 'join' ] );
    const names = f.map( ( x ) => x.name );
    assert.deepStrictEqual( names.slice( -3 ), [ 'hook', 'expires', 'actions' ] );
    assert.ok( !names.includes( 'roles' ) && !names.includes( 'comment' ) && !names.includes( 'submit' ) );
    const hook = f.find( ( x ) => x.name === 'hook' );
    assert.equal( hook.type, 'radio' );
    assert.deepStrictEqual( hook.options.map( ( o ) => o.id ), [ 'agency', 'erp' ] );
    assert.equal( f.find( ( x ) => x.name === 'expires' ).type, 'text' );
} );

test( 'a callback transition without webhooks gets the notice instead of radios', () => {
    const f = panelFields( { type: 'transition', transition: { id: 't', by: 'callback', hook: '', expires: 'P7D' } }, { hooks: [], labels: { callback_no_hooks: 'Create a webhook first.' } } );
    const n = f.find( ( x ) => x.name === 'hook' );
    assert.equal( n.type, 'notice' );
    assert.equal( n.text, 'Create a webhook first.' );
} );

/* D:add-workflow-translation-join/9 */
test( 'the join trigger has its class, starts without languages and keeps languages through the graph', () => {
    assert.equal( transitionClass( 'join' ), 'expwf-by-join' );
    const st = convert.switchTrigger( { id: 't1', name: 'Complete', from: 'a', to: 'b', roles: [ 3 ], comment: 'required', actions: [ { type: 'notify' } ] }, 'join' );
    assert.deepStrictEqual( st, { id: 't1', name: 'Complete', from: 'a', to: 'b', by: 'join', languages: [], actions: [ { type: 'notify' } ] } );
    const d = load();
    d.transitions.push( { id: 'all_done', name: 'All done', from: d.stages[0].id, to: d.stages[1].id, by: 'join', languages: [ 'eng-GB', 'fre-FR' ] } );
    const out = fromGraph( ...( ( g ) => [ g.nodes, g.edges, headOf( d ) ] )( toGraph( d ) ) );
    const t = out.transitions.find( ( x ) => x.id === 'all_done' );
    assert.equal( t.by, 'join' );
    assert.deepStrictEqual( t.languages, [ 'eng-GB', 'fre-FR' ] );
    assert.ok( !( 'roles' in t ) );
    const back = convert.switchTrigger( t, 'person' );
    assert.ok( !( 'languages' in back ) );
} );

test( 'panelFields of a join transition: language checkboxes from the config, no person options', () => {
    const f = panelFields( { type: 'transition', transition: { id: 't', by: 'join', languages: [ 'eng-GB' ] } }, { languages: [ { locale: 'eng-GB', name: 'English' }, { locale: 'fre-FR', name: 'French' } ] } );
    const names = f.map( ( x ) => x.name );
    assert.deepStrictEqual( names.slice( -2 ), [ 'languages', 'actions' ] );
    assert.ok( !names.includes( 'roles' ) && !names.includes( 'comment' ) && !names.includes( 'submit' ) );
    const l = f.find( ( x ) => x.name === 'languages' );
    assert.equal( l.type, 'checkbox' );
    assert.deepStrictEqual( l.options, [ { id: 'eng-GB', name: 'English' }, { id: 'fre-FR', name: 'French' } ] );
} );

test( 'panelFields of a stage offers the edit rule as radios after kind, texts from the edit_ labels', () => {
    const labels = { edit_anyone: 'Anyone', edit_author: 'Author', edit_assignees: 'Assignees', edit_nobody: 'Nobody' };
    const f = panelFields( { type: 'stage' }, { labels } );
    const names = f.map( ( x ) => x.name );
    const edit = f.find( ( x ) => x.name === 'edit' );
    assert.equal( names.indexOf( 'edit' ), names.indexOf( 'kind' ) + 1 );
    assert.equal( edit.type, 'radio' );
    assert.deepStrictEqual( edit.options, [ { id: 'anyone', name: 'Anyone' }, { id: 'author', name: 'Author' }, { id: 'assignees', name: 'Assignees' }, { id: 'nobody', name: 'Nobody' } ] );
    assert.deepStrictEqual( panelFields( { type: 'stage' }, {} ).find( ( x ) => x.name === 'edit' ).options[3], { id: 'nobody', name: 'nobody' } );
} );

test( 'a stage edit rule survives the round trip; anyone is dropped and the input is not changed', () => {
    const def = { identifier: 'x', name: 'X', start: 'a', stages: [ { id: 'a', kind: 'waiting', edit: 'nobody' }, { id: 'b', kind: 'closed', edit: 'anyone' } ], transitions: [] };
    const before = JSON.stringify( def );
    const g = toGraph( def );
    g.nodes[1].stage.edit = 'anyone';
    const out = fromGraph( g.nodes, g.edges, def );
    assert.equal( out.stages[0].edit, 'nobody' );
    assert.ok( !( 'edit' in out.stages[1] ) );
    assert.equal( JSON.stringify( def ), before );
    assert.equal( g.nodes[1].stage.edit, 'anyone', 'the node passed in keeps its value' );
} );
