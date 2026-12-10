/* Conversion between a stored workflow definition and an editor-neutral graph (X6). Pure, no DOM. */
( function ( root ) {
    'use strict';

    /* A 220 px box plus room for the arrow and its label; rows clear the tallest usual box. Same grid as freeCell() in the editor. D:fix-workflow-browser-findings/1 */
    var COL_STEP = 360, ROW_STEP = 200;
    var BOX_WIDTH = 220, LABEL_GAP = 140, ROW_OVERLAP = 60;

    /* Stretches x so that stages in one row are BOX_WIDTH + LABEL_GAP apart centre to centre; order, rows and y stay.
       Idempotent: a spread layout is not tight. Returns new nodes. D:fix-workflow-browser-findings/1 */
    function spread( nodes, box ) {
        var width = ( box && box.width ) || BOX_WIDTH, gap = ( box && box.gap ) || LABEL_GAP, want = width + gap;
        var d = Infinity, minX = Infinity, f, i, j, dx;
        for ( i = 0; i < nodes.length; i++ ) {
            minX = Math.min( minX, nodes[i].x );
            for ( j = i + 1; j < nodes.length; j++ ) {
                dx = Math.abs( nodes[i].x - nodes[j].x );
                if ( Math.abs( nodes[i].y - nodes[j].y ) < ROW_OVERLAP && dx >= 1 ) { d = Math.min( d, dx ); }
            }
        }
        if ( d >= want - 1 ) { return nodes.map( function ( n ) { return Object.assign( {}, n ); } ); }
        f = want / d;
        return nodes.map( function ( n ) { return Object.assign( {}, n, { x: Math.round( minX + ( n.x - minX ) * f ) } ); } );
    }

    function clone( v ) {
        return JSON.parse( JSON.stringify( v ) );
    }

    /* Editor-neutral graph of a definition: node key = stage order, edge = k-th transition of a node. D:migrate-workflow-canvas-to-x6/12 */
    function toGraph( definition ) {
        var stages = definition.stages || [], transitions = definition.transitions || [];
        var layout = definition.layout || {}, keyByStage = {}, nodes = [], edges = [];

        stages.forEach( function ( s, idx ) { keyByStage[s.id] = String( idx + 1 ); } );
        stages.forEach( function ( s, idx ) {
            var pos = layout[s.id], stage = clone( s );
            stage.transitions = transitions.filter( function ( t ) { return t.from === s.id; } ).map( clone );
            nodes.push( {
                key: keyByStage[s.id], stage: stage,
                x: Array.isArray( pos ) ? pos[0] : ( idx % 4 ) * COL_STEP,
                y: Array.isArray( pos ) ? pos[1] : Math.floor( idx / 4 ) * ROW_STEP
            } );
            stage.transitions.forEach( function ( t, k ) {
                if ( keyByStage[t.to] !== undefined ) { edges.push( { from: keyByStage[s.id], index: k, to: keyByStage[t.to] } ); }
            } );
        } );
        return { nodes: spread( nodes ), edges: edges };
    }

    function fromGraph( nodes, edges, head ) {
        var stageOf = {}, def = { identifier: head.identifier, name: head.name, start: head.start };
        var stages = [], transitions = [], layout = {};

        if ( head.state_group !== undefined ) { def.state_group = head.state_group; }
        if ( head.share_notes !== undefined ) { def.share_notes = head.share_notes; }
        nodes.forEach( function ( n ) { stageOf[n.key] = n.stage.id; } );

        nodes.forEach( function ( n ) {
            var stage = clone( n.stage ), outs = stage.transitions || [];
            delete stage.transitions;
            /* "anyone" is the default and is not stored. */
            if ( stage.edit === 'anyone' ) { delete stage.edit; }
            stages.push( stage );
            layout[stage.id] = [ n.x, n.y ];
            outs.forEach( function ( t, k ) {
                var tr = clone( t ), edge = null;
                edges.forEach( function ( e ) { if ( !edge && e.from === n.key && e.index === k ) { edge = e; } } );
                tr.from = stage.id;
                [ 'quorum', 'author_selects', 'remind' ].forEach( function ( o ) {
                    if ( tr[o] && typeof tr[o] === 'object' && !Array.isArray( tr[o] ) && Object.keys( tr[o] ).length === 0 ) { delete tr[o]; }
                } );
                tr.to = edge && stageOf[edge.to] !== undefined ? stageOf[edge.to] : '';
                transitions.push( tr );
            } );
        } );

        def.stages = stages;
        def.transitions = transitions;
        def.layout = layout;
        return def;
    }

    function transitionClass( by ) {
        if ( by === 'job' ) { return 'expwf-by-job'; }
        if ( by === 'timer' ) { return 'expwf-by-timer'; }
        if ( by === 'state' ) { return 'expwf-by-state'; }
        if ( by === 'condition' ) { return 'expwf-by-condition'; }
        if ( by === 'callback' ) { return 'expwf-by-callback'; }
        if ( by === 'join' ) { return 'expwf-by-join'; }
        return 'expwf-by-person';
    }

    /* The same transition fired by something else: id, name, from, to and actions stay, the keys of the old trigger go,
       the new trigger starts from its defaults. */
    function switchTrigger( transition, by ) {
        var out = { id: transition.id, name: transition.name, from: transition.from, to: transition.to };
        if ( by === 'job' ) {
            out.by = 'job';
            out.on = 'done';
        } else if ( by === 'timer' ) {
            out.by = 'timer';
            out.at = { after: DEFAULT_AFTER };
        } else if ( by === 'state' ) {
            /* Empty until chosen; the validator reports state_trigger_missing. D:add-workflow-object-state-trigger/10 */
            out.by = 'state';
            out.state = { group: '', state: '' };
        } else if ( by === 'condition' ) {
            /* No test yet; the validator reports condition_missing. D:add-workflow-condition-transitions/7 */
            out.by = 'condition';
            out.when = { all: [] };
        } else if ( by === 'callback' ) {
            /* No hook yet; the validator reports the missing hook. D:add-workflow-inbound-callbacks/11 */
            out.by = 'callback';
            out.hook = '';
            out.expires = DEFAULT_EXPIRES;
        } else if ( by === 'join' ) {
            /* No language yet; the validator reports join_no_languages. D:add-workflow-translation-join/9 */
            out.by = 'join';
            out.languages = [];
        } else {
            out.by = 'person';
        }
        if ( transition.actions !== undefined ) { out.actions = clone( transition.actions ); }
        return out;
    }

    var TRIGGERS = [ 'person', 'job', 'timer', 'state', 'condition', 'callback', 'join' ];

    /* A callback waits seven days unless the transition says otherwise. D:add-workflow-inbound-callbacks/11 */
    var DEFAULT_EXPIRES = 'P7D';

    /* A new timer fires one day after the stage is entered; { fallback } alone is neither form the validator accepts. */
    var DEFAULT_AFTER = 'P1D';

    /* The durations the editor offers as number and unit; any other ISO 8601 duration stays a text field. */
    var DURATION_UNITS = { minutes: [ 'PT', 'M' ], hours: [ 'PT', 'H' ], days: [ 'P', 'D' ] };

    /* { amount, unit } of a simple duration (PT30M, PT2H, P3D), or null. */
    function parseDuration( value ) {
        var m = typeof value === 'string' ? /^(PT|P)([1-9][0-9]*)([MHD])$/.exec( value ) : null, unit = null;
        if ( !m ) { return null; }
        Object.keys( DURATION_UNITS ).forEach( function ( u ) {
            if ( DURATION_UNITS[u][0] === m[1] && DURATION_UNITS[u][1] === m[3] ) { unit = u; }
        } );
        return unit ? { amount: Number( m[2] ), unit: unit } : null;
    }

    /* The ISO 8601 duration of an amount in minutes, hours or days; undefined for no positive whole amount. */
    function formatDuration( amount, unit ) {
        var n = Number( amount ), u = DURATION_UNITS[unit];
        if ( !u || !isFinite( n ) || n < 1 || Math.floor( n ) !== n ) { return undefined; }
        return u[0] + String( n ) + u[1];
    }

    /* An identifier from a name, as the validator wants it (a lowercase letter, then letters, digits or underscores, at
       most 30 characters), not in taken; prefix starts it when the name gives no letter first. */
    function slugId( name, prefix, taken ) {
        var map = { '\u00e4': 'ae', '\u00f6': 'oe', '\u00fc': 'ue', '\u00df': 'ss' }, base, id, n = 2, tail;
        base = String( name || '' ).toLowerCase().replace( /[\u00e4\u00f6\u00fc\u00df]/g, function ( c ) { return map[c]; } );
        if ( typeof base.normalize === 'function' ) { base = base.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ); }
        base = base.replace( /[^a-z0-9]+/g, '_' ).replace( /^_+|_+$/g, '' );
        if ( !/^[a-z]/.test( base ) ) { base = base ? prefix + '_' + base : prefix; }
        base = base.slice( 0, 30 ).replace( /_+$/, '' );
        id = base;
        taken = taken || [];
        while ( taken.indexOf( id ) !== -1 ) {
            tail = '_' + n++;
            id = base.slice( 0, 30 - tail.length ).replace( /_+$/, '' ) + tail;
        }
        return id;
    }

    function push( map, key, text ) {
        ( map[key] = map[key] || [] ).push( text );
    }

    /* Maps server findings (target_type, target_id, text) to nodes, edges ("<nodeId>:<k>") and the definition. */
    function findingTargets( findings, nodeIdsByStage, definition ) {
        var out = { nodes: {}, edges: {}, definition: [] }, edgeOf = {}, perStage = {};
        ( ( definition && definition.transitions ) || [] ).forEach( function ( t ) {
            var n = perStage[t.from] = ( perStage[t.from] || 0 ) + 1;
            if ( nodeIdsByStage[t.from] !== undefined ) { edgeOf[t.id] = nodeIdsByStage[t.from] + ':' + n; }
        } );
        ( findings || [] ).forEach( function ( f ) {
            var text = f.text !== undefined ? f.text : f.key;
            if ( f.target_type === 'stage' && nodeIdsByStage[f.target_id] !== undefined ) {
                push( out.nodes, nodeIdsByStage[f.target_id], text );
            } else if ( f.target_type === 'transition' && edgeOf[f.target_id] !== undefined ) {
                push( out.edges, edgeOf[f.target_id], text );
            } else {
                out.definition.push( text );
            }
        } );
        return out;
    }

    /* Stage ids and transition ids that hold an action the config marks outward. D:add-workflow-outward-action-safeguards/9 */
    function outwardTargets( definition, actions ) {
        var names = {}, out = { stages: [], transitions: [] };
        ( actions || [] ).forEach( function ( a ) { if ( a.outward ) { names[a.name] = true; } } );
        function has( list ) { return Array.isArray( list ) && list.some( function ( x ) { return typeof x === 'object' && x !== null && names[x.action] === true; } ); }
        ( ( definition && definition.stages ) || [] ).forEach( function ( s ) { if ( has( s.on_enter ) ) { out.stages.push( s.id ); } } );
        ( ( definition && definition.transitions ) || [] ).forEach( function ( t ) { if ( has( t.actions ) ) { out.transitions.push( t.id ); } } );
        return out;
    }

    var STAGE_KINDS = [ 'draft', 'waiting', 'published', 'closed' ];
    var EDIT_RULES = [ 'anyone', 'author', 'assignees', 'nobody' ];
    var COMMENT_MODES = [ 'none', 'optional', 'required' ];
    var JOB_OUTCOMES = [ 'done', 'failed' ];
    var FALLBACKS = [ 'now', 'never' ];

    var RECIPIENTS = [ 'author', 'owner', 'assignees' ];

    /* Choices { id: stored value, name: shown text }. The label comes from context.labels under prefix + value,
       and is the stored value itself where the context has none. */
    function enumOptions( values, prefix, context ) {
        var labels = ( context && context.labels ) || {};
        return values.map( function ( v ) {
            return { id: v, name: labels[prefix + v] !== undefined ? labels[prefix + v] : v };
        } );
    }

    /* Group radios (the workflow's own group left out), then the states of the chosen group; a notice when no other group
       exists. D:add-workflow-object-state-trigger/10 */
    function stateFields( t, context ) {
        var own = context && context.ownStateGroup, chosen = t.state && typeof t.state === 'object' ? t.state.group : '', group = null;
        var groups = ( ( context && context.stateGroups ) || [] ).filter( function ( g ) { return g.identifier !== own; } );
        var out = [];
        if ( !groups.length ) { return [ { name: 'state', type: 'notice', text: ( context && context.labels && context.labels.state_group_missing ) || '' } ]; }
        groups.forEach( function ( g ) { if ( g.identifier === chosen ) { group = g; } } );
        out.push( { name: 'state.group', type: 'radio', options: groups.map( function ( g ) { return { id: g.identifier, name: g.name || g.identifier }; } ) } );
        if ( group ) {
            out.push( { name: 'state.state', type: 'radio', options: Object.keys( group.states || {} ).map( function ( k ) { return { id: k, name: group.states[k] }; } ) } );
        }
        return out;
    }

    /* The hook as radios from the configured webhooks, or the notice when there is none; then the expiry as text.
       D:add-workflow-inbound-callbacks/11 */
    function callbackFields( context ) {
        var hooks = ( context && context.hooks ) || [], out = [];
        if ( !hooks.length ) {
            out.push( { name: 'hook', type: 'notice', text: ( context && context.labels && context.labels.callback_no_hooks ) || '' } );
        } else {
            out.push( { name: 'hook', type: 'radio', options: hooks.map( function ( h ) { return { id: String( h ), name: String( h ) }; } ) } );
        }
        out.push( { name: 'expires', type: 'text' } );
        return out;
    }

    /* The attributes a test of a condition row can use: of the bound classes, once each, of a datatype the test fits
       (`filled` fits any). The test-to-datatype map comes from the server config. D:add-workflow-condition-transitions/7 */
    function conditionAttributes( spec, test ) {
        var types = spec && spec.datatypes && spec.datatypes[test];
        return ( ( spec && spec.attributes ) || [] ).filter( function ( a ) { return !types || types.indexOf( a.datatype ) !== -1; } );
    }

    function conditionField( context ) {
        var c = ( context && context.condition ) || {}, labels = ( context && context.labels ) || {}, classAttrs = ( context && context.classAttributes ) || {}, seen = {}, attributes = [];
        Object.keys( classAttrs ).forEach( function ( cls ) {
            ( classAttrs[cls] || [] ).forEach( function ( a ) {
                if ( !seen[a.identifier] ) { seen[a.identifier] = true; attributes.push( { id: a.identifier, identifier: a.identifier, name: a.name || a.identifier, datatype: a.datatype } ); }
            } );
        } );
        return {
            name: 'when', type: 'condition', max: c.max || 20, datatypes: c.datatypes || {}, attributes: attributes,
            bound: Object.keys( classAttrs ).length > 0,
            tests: ( c.tests || [] ).map( function ( id ) { return { id: id, name: labels['condition_' + id] || id }; } ),
            classes: [ { id: '', name: labels.condition_any_class || '' } ].concat( ( ( context && context.classes ) || [] ).map( function ( k ) { return { id: k.identifier, name: k.name || k.identifier }; } ) )
        };
    }

    /* The fields of the side panel. type: text | radio | checkbox | json; options for radio and checkbox; free on a radio adds a text field. */
    function panelFields( target, context ) {
        var f = [], t, dates = ( context && context.dateAttributes ) || [];
        if ( target.type === 'stage' ) {
            return [
                { name: 'id', type: 'text' }, { name: 'name', type: 'text' },
                { name: 'description', type: 'text' },
                { name: 'kind', type: 'radio', options: enumOptions( STAGE_KINDS, 'kind_', context ) },
                { name: 'edit', type: 'radio', options: enumOptions( EDIT_RULES, 'edit_', context ) },
                { name: 'color', type: 'swatch' },
                { name: 'assignee.groups', type: 'checkbox', options: ( context && context.groups ) || [] },
                { name: 'on_enter', type: 'actions' }
            ];
        }
        t = target.transition || {};
        f.push( { name: 'by', type: 'segment', options: TRIGGERS.map( function ( by ) {
            var o = { id: by, name: ( context && context.labels && context.labels['by_' + by] ) || by };
            if ( by === 'job' && t.by !== 'job' && context && typeof context.stageRunsJob === 'function' && !context.stageRunsJob( t.from ) ) {
                o.disabled = true;
                o.title = ( context.labels && context.labels.job_needs_action ) || '';
            }
            return o;
        } ) } );
        /* leads_to is no stored key: the editor reads and sets the target through the canvas connection of the transition's port. */
        f.push( { name: 'id', type: 'text' }, { name: 'name', type: 'text' }, { name: 'leads_to', type: 'target' } );
        if ( t.by === 'job' ) {
            f.push( { name: 'on', type: 'radio', options: enumOptions( JOB_OUTCOMES, 'on_', context ) } );
        } else if ( t.by === 'timer' ) {
            /* at is { attribute [, fallback] } xor { after }: the editor draws one choice of the two forms. */
            f.push(
                { name: 'at', type: 'timer', dateAttributes: dates, fallbacks: enumOptions( FALLBACKS, 'fallback_', context ) },
                { name: 'remind.before', type: 'duration' },
                /* free: a text field beside the radios takes user:<id> or group:<id>. */
                { name: 'remind.to', type: 'radio', options: enumOptions( RECIPIENTS, 'to_', context ), free: true }
            );
        } else if ( t.by === 'state' ) {
            f.push.apply( f, stateFields( t, context ) );
        } else if ( t.by === 'condition' ) {
            f.push( conditionField( context ) );
        } else if ( t.by === 'callback' ) {
            f.push.apply( f, callbackFields( context ) );
        } else if ( t.by === 'join' ) {
            /* The content languages whose workflows must all be finished; no person options. D:add-workflow-translation-join/9 */
            f.push( { name: 'languages', type: 'checkbox', options: ( ( context && context.languages ) || [] ).map( function ( l ) { return { id: l.locale, name: l.name || l.locale }; } ) } );
        } else {
            f.push(
                { name: 'roles', type: 'checkbox', options: ( context && context.roles ) || [] },
                { name: 'comment', type: 'radio', options: enumOptions( COMMENT_MODES, 'comment_', context ) },
                { name: 'submit', type: 'checkbox', options: [ true ] }
            );
            if ( context && typeof context.stageKindOf === 'function' && context.stageKindOf( t.from ) === 'waiting' ) {
                f.push(
                    { name: 'quorum.min', type: 'number', min: 1 },
                    { name: 'veto', type: 'toggle' },
                    { name: 'author_selects', type: 'group', fields: [
                        { name: 'author_selects.from_groups', type: 'checkbox', options: context.groups || [] },
                        { name: 'author_selects.min', type: 'number', min: 1 },
                        { name: 'author_selects.max', type: 'number', min: 1 }
                    ] },
                    { name: 'reviewers_may_edit', type: 'toggle' }
                );
            }
        }
        f.push( { name: 'actions', type: 'actions' } );
        return f;
    }

    var api = {
        toGraph: toGraph, fromGraph: fromGraph, findingTargets: findingTargets,
        spread: spread, COL_STEP: COL_STEP, transitionClass: transitionClass, switchTrigger: switchTrigger, outwardTargets: outwardTargets, panelFields: panelFields, conditionAttributes: conditionAttributes,
        parseDuration: parseDuration, formatDuration: formatDuration, slugId: slugId, DEFAULT_AFTER: DEFAULT_AFTER
    };
    if ( typeof module !== 'undefined' && module.exports ) {
        module.exports = api;
    } else {
        root.expworkflowConvert = api;
    }
}( typeof window !== 'undefined' ? window : this ) );
