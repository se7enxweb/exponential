/* The workflow editor page. Reads data-conf and data-labels of #expwf-editor; palette and nodes. */
( function ( root ) {
    'use strict';

    var DEFAULT_LABELS = {
        config_invalid: 'The workflow data could not be read.',
        no_canvas: 'The drawing library did not load.',
        add_stage: '+ Stage',
        add_person: '+ Person transition',
        add_job: '+ Job transition',
        add_state: '+ Object state transition',
        add_timer: '+ Timer transition',
        remove_transition: 'Remove transition',
        select_stage_first: 'Select a stage first.',
        connect_hint: 'Transition %s added: drag from its new output on the right edge of the stage to the target stage.',
        panel_empty: 'Select a stage or a transition.',
        panel_stage: 'Stage',
        panel_transition: 'Transition',
        field_id: 'Identifier',
        id_hint: 'Technical name in the stored workflow and of the object state: lowercase letters, digits and underscores. A new entry takes it from the name until you change it here.',
        field_name: 'Name',
        field_kind: 'Kind',
        field_edit: 'Who may edit',
        edit_anyone: 'Anyone',
        edit_author: 'Author',
        edit_assignees: 'Assignees',
        edit_nobody: 'Nobody',
        edit_anyone_hint: 'Editing is not restricted by this stage.',
        edit_author_hint: 'Only the author of the version in the workflow may edit.',
        edit_assignees_hint: 'Only the assignees of the stage or the reviewers chosen for it may edit.',
        edit_nobody_hint: 'Nobody may edit while content is in this stage.',
        edit_lock_mark: 'Locked',
        field_color: 'Colour',
        field_description: 'Description',
        field_state_group: 'State group',
        state_group_own: 'Own group of this workflow',
        field_object_state: 'Object state',
        state_created_on_publish: 'The state "%s" will be created when the workflow is published.',
        field_quorum: 'Minimum votes',
        field_veto: 'Veto',
        field_author_selects: 'Reviewer chosen by the author',
        field_from_groups: 'From groups',
        field_min: 'At least',
        field_max: 'At most',
        field_reviewers_may_edit: 'Reviewers may edit',
        field_groups: 'Assignee groups',
        field_on_enter: 'Actions on entering',
        field_roles: 'Roles',
        field_comment: 'Comment',
        field_submit: 'Submit for approval',
        field_on: 'Fires when the job is',
        field_attribute: 'Date attribute',
        field_after: 'After (ISO 8601 duration)',
        field_timer_mode: 'Fires',
        timer_mode_attribute: 'At the date in an attribute of the content',
        timer_mode_after: 'After a time in this stage',
        timer_no_date_attribute: 'No bound class has a date attribute yet: bind a class, or type the identifier of the attribute.',
        timer_attribute_free: 'Attribute identifier',
        timer_fixed_date: 'A fixed calendar date is not supported: use a date attribute of the content (for example its publish date) instead.',
        field_amount: 'Amount',
        unit_minutes: 'minutes',
        unit_hours: 'hours',
        unit_days: 'days',
        duration_iso: 'Stored as %s.',
        field_fallback: 'Fallback',
        field_before: 'Reminder before (duration)',
        field_to: 'Reminder to',
        field_actions: 'Actions',
        action_add: '+ Action',
        action_remove: 'Remove action',
        action_raw: 'Action as JSON',
        param_none: 'Not set',
        param_any_hook: 'Every matching hook',
        param_to: 'Recipients',
        param_hook: 'Webhook',
        param_prompt_attribute: 'Prompt attribute',
        param_prompt: 'Prompt text',
        param_no_text_attribute: 'No bound class has a text attribute yet: bind a class first, or write the prompt text below.',
        param_no_transition: 'This stage has no person transition to link.',
        param_transitions: 'Transitions',
        param_no_xml_attribute: 'No bound class has an XML text attribute yet; without a choice the first one of the content class is used.',
        param_target_attribute: 'Target attribute',
        param_alias: 'Alias',
        param_languages: 'Languages',
        param_mode: 'Mode',
        kind_draft: 'Draft',
        kind_waiting: 'Waiting',
        kind_published: 'Published',
        kind_closed: 'Closed',
        comment_none: 'none',
        comment_optional: 'optional',
        comment_required: 'required',
        fallback_now: 'now',
        fallback_never: 'no fallback',
        on_done: 'done',
        on_failed: 'failed',
        field_by: 'Fired by',
        job_needs_action: 'The stage needs a job action first.',
        by_person: 'Person',
        by_job: 'Job',
        by_timer: 'Timer',
        by_state: 'Object state',
        by_condition: 'Condition',
        by_callback: 'External callback',
        by_join: 'All translations finished',
        field_expires: 'Expires after',
        callback_no_hooks: 'Create a webhook first.',
        field_condition: 'Conditions',
        condition_add: 'Add test',
        condition_remove: 'Remove test',
        condition_test: 'Test',
        condition_attribute: 'Attribute',
        condition_class: 'Related class',
        condition_any_class: 'Any class',
        condition_filled: 'Attribute is filled',
        condition_alt_text: 'Image has alternative text',
        condition_relation: 'Attribute has a related object',
        condition_related: 'Object has a related object',
        condition_no_binding: 'The attributes come from the bound classes: bind a class to this workflow first.',
        condition_no_attribute: 'No attribute of the bound classes fits this test.',
        state_group_missing: 'Create a state group first: besides the group of this workflow there is none to choose from.',
        field_state_trigger_group: 'State group',
        field_state_trigger_state: 'Object state',
        to_author: 'Author',
        to_owner: 'Owner',
        to_assignees: 'Assignees',
        panel_definition: 'Workflow',
        field_share_notes: 'Share comments with webhooks',
        field_start: 'Start stage',
        save_first: 'Save the workflow first.',
        json_invalid: 'This field is not valid JSON.',
        validate: 'Validate',
        save_as: 'Save as v%d',
        publish: 'Publish',
        discard: 'Discard',
        discard_confirm: 'Discard all unsaved changes?',
        discard_yes: 'Discard',
        discard_no: 'Keep editing',
        zoom_in: 'Zoom in',
        zoom_out: 'Zoom out',
        zoom_fit: 'Fit to window',
        undo: 'Undo',
        redo: 'Redo',
        overview_label: 'Overview of the workflow',
        remove_stage: 'Remove stage',
        delete_selected: 'Delete selected',
        validate_ok: 'No findings.',
        findings_title: 'Findings',
        findings_count: 'Findings: %d',
        saved: 'Saved as v%d.',
        published: 'Published v%d.',
        binding_add: '+ Binding',
        binding_class: 'Content class',
        binding_subtree: 'Subtree node ID',
        binding_section: 'Section',
        binding_language: 'Language',
        binding_priority: 'Priority',
        binding_enabled: 'Enabled',
        binding_save: 'Add binding',
        binding_cancel: 'Cancel',
        binding_remove: 'Remove binding',
        binding_any: 'any class',
        binding_any_value: 'Any',
        binding_filter: 'Filter',
        binding_operation: 'Gates',
        binding_operation_publish: 'Publishing',
        binding_operation_delete: 'Deleting',
        binding_operation_move: 'Moving',
        binding_operation_hide: 'Hiding',
        binding_operation_removelocation: 'Removing a location',
        binding_operation_register: 'Registering an account',
        binding_operation_register_hint: 'A published stage enables the account, a closed stage keeps it disabled.',
        binding_operation_hint: 'For an operation other than publishing, a published stage approves it and a closed stage refuses it.',
        chip_operation: 'gates: %s',
        binding_start: 'Starts',
        binding_start_publish: 'When published',
        binding_start_state: 'When the object gets a state',
        binding_state_required: 'Choose the state group and the state the rule starts at.',
        chip_start_state: 'starts at state %s',
        chip_subtree: 'subtree %s',
        chip_section: 'section %s',
        chip_language: 'language %s',
        chip_priority: 'priority %s',
        header_class: 'class %s',
        header_subtree: 'subtree %s',
        header_published: 'v%s published',
        header_status_draft: 'Draft',
        header_status_published: 'Published',
        header_status_archived: 'Archived',
        versions_title: 'Versions',
        versions_open: 'Open',
        versions_more: '%1 of %2 versions shown.',
        version_delete: 'Delete draft',
        version_delete_confirm: 'Delete draft v%d? This cannot be undone.',
        version_delete_yes: 'Delete',
        version_delete_no: 'Keep',
        version_deleted: 'Deleted draft v%d.',
        version_readonly: 'v%1 (%2) is read-only. Open the current version to edit.',
        header_running: '%1 running instances on v%2',
        outward_label: 'Sends data outside',
        test_title: 'Test',
        test_node: 'Node ID',
        test_node_hint: 'The node ID is shown in the Details of the content and in its address (content/view/full/<ID>). Or search for the content:',
        test_search: 'Search content',
        test_search_button: 'Search',
        test_search_none: 'Nothing found.',
        test_result: '%1 (%2), node %3',
        test_stage: 'Simulated stage: %s',
        test_need_node: 'Enter a node ID first.',
        test_reset: 'Reset',
        test_no_choice: 'No transition leaves this stage.',
        test_no_steps: 'No steps yet.',
        test_timer: 'Timer %1 is due: %2',
        test_error: 'The path stopped: %s',
        field_leads_to: 'Leads to',
        target_none: 'Not connected',
        stage_delete_confirm: 'Delete the stage "%s" and its transitions?',
        stage_delete_yes: 'Delete stage',
        stage_delete_no: 'Keep',
        leave_confirm: 'Leave without saving? Unsaved changes are lost.',
        leave_yes: 'Leave',
        leave_no: 'Keep editing',
        unsaved_lost: 'Unsaved changes are lost.',
        colour_blue: 'Blue',
        colour_green: 'Green',
        colour_amber: 'Amber',
        colour_red: 'Red',
        colour_purple: 'Purple',
        colour_grey: 'Grey',
        error_http: 'The server answered with HTTP %s.',
        error_invalid_answer: 'The server answer could not be read.',
        error_network: 'The server could not be reached.',
        test_result_recorded: 'recorded, not executed',
        test_result_tester: 'delivered to tester',
        test_result_preview: 'preview, not sent',
        test_error_unknown_transition: 'the transition is not in the workflow.',
        test_error_unknown_stage: 'the stage is not in the workflow.',
        version_short: 'v%s'
    };

    /* First grid cell, row by row, inside the given rectangle that no stage occupies; below it when the rectangle is full (the search ends once the rows pass every stage). */
    function freeCell( taken, rect ) {
        var cw = 360, ch = 200, row = Math.max( 0, Math.ceil( rect.y / ch ) ), col, c0 = Math.max( 0, Math.ceil( rect.x / cw ) ), cols = Math.max( 1, Math.floor( rect.width / cw ) ), r, x, y;
        function used( px, py ) {
            return taken.some( function ( p ) { return Math.abs( p.x - px ) < cw && Math.abs( p.y - py ) < ch; } );
        }
        for ( r = 0; ; r++ ) {
            for ( col = 0; col < cols; col++ ) {
                x = ( c0 + col ) * cw;
                y = ( row + r ) * ch;
                if ( !used( x, y ) ) { return { x: x, y: y }; }
            }
        }
    }

    var ZOOM_STEP = 1.2, UNDO_LIMIT = 50;

    /* Stored values of the six stage colours; the stylesheet draws them from the chart tokens (class expwf-swatch-<n>). */
    var SWATCHES = [ '#3b6ea5', '#6a8f3a', '#b5791f', '#a53b3b', '#7a4fa0', '#888888' ];

    /* Dotted-path access into a stage or transition object. */
    function getPath( obj, path ) {
        return path.split( '.' ).reduce( function ( o, k ) { return o && o[k] !== undefined ? o[k] : undefined; }, obj );
    }

    function setPath( obj, path, value ) {
        var keys = path.split( '.' ), last = keys.pop(), o = obj;
        keys.forEach( function ( k ) {
            if ( typeof o[k] !== 'object' || o[k] === null ) { o[k] = {}; }
            o = o[k];
        } );
        if ( value === undefined ) { delete o[last]; } else { o[last] = value; }
    }

    function clone( v ) {
        return JSON.parse( JSON.stringify( v ) );
    }

    /* Pure helpers. Ids are the smallest unused "<prefix>_<n>" of the given list. D:add-workflow-admin-ui/4 */
    function freeId( prefix, taken ) {
        var n = 1;
        while ( taken.indexOf( prefix + '_' + n ) !== -1 ) { n++; }
        return prefix + '_' + n;
    }

    function newStage( takenIds ) {
        var id = freeId( 'stage', takenIds );
        return { id: id, name: id, kind: 'waiting', transitions: [] };
    }

    function newTransition( by, from, takenIds ) {
        var t = { id: freeId( 't', takenIds ), name: '', from: from, to: '' };
        if ( by === 'job' ) { t.by = 'job'; t.on = 'done'; } else if ( by === 'timer' ) { t.by = 'timer'; t.at = { after: 'P1D' }; } else if ( by === 'state' ) { t.by = 'state'; t.state = { group: '', state: '' }; } else if ( by === 'condition' ) { t.by = 'condition'; t.when = { all: [] }; } else if ( by === 'callback' ) { t.by = 'callback'; t.hook = ''; t.expires = 'P7D'; } else if ( by === 'join' ) { t.by = 'join'; t.languages = []; } else { t.by = 'person'; }
        return t;
    }

    /* What the Test panel offers at a stage: transition ids, or `done`/`failed` where job transitions leave it (as expWorkflowTestRun::pick). */
    function testChoices( definition, stage ) {
        var left = ( definition.transitions || [] ).filter( function ( tr ) { return tr.from === stage; } ), out = [];
        var isJob = left.some( function ( tr ) { return tr.by === 'job'; } );
        left.forEach( function ( tr ) {
            var value = isJob ? ( tr.by === 'job' ? tr.on : null ) : tr.id;
            if ( value && out.indexOf( value ) === -1 ) { out.push( value ); }
        } );
        return out;
    }

    function init( options ) {
        var doc = options.document, page = doc.getElementById( 'expwf-editor' ), status = doc.getElementById( 'expwf-editor-status' );
        var labels = DEFAULT_LABELS, conf = null, head = {}, cv = null, canvas, palette, panel, model = {}, selected = null, selectedTr = null;
        var convert = options.convert || root.expworkflowConvert;
        options.api = options.api || null;

        function t( key ) {
            return labels[key] !== undefined ? labels[key] : DEFAULT_LABELS[key];
        }

        var holders = {}, findingsHost = null, marked = [], toolbar, savedVersion = null, snapshot = null, loading = false, lastLines = [], nextVersion = 1, saveBtn, publishBtn, undoBtn, redoBtn, dialog = null, undoStack = [], undoAt = -1;

        function say( text ) {
            if ( status ) {
                status.textContent = text;
            }
        }

        function takenIds( key ) {
            var out = [];
            Object.keys( model ).forEach( function ( id ) {
                if ( key === 'stage' ) { out.push( model[id].id ); return; }
                model[id].transitions.forEach( function ( tr ) { out.push( tr.id ); } );
            } );
            return out;
        }

        /* cls may name several classes; classList.add() refuses a string with spaces. */
        function el( tag, cls, text ) {
            var e = doc.createElement( tag );
            if ( cls ) { String( cls ).split( /\s+/ ).forEach( function ( c ) { if ( c ) { e.classList.add( c ); } } ); }
            if ( text !== undefined ) { e.textContent = text; }
            return e;
        }

        /* A Bootstrap Icon of admin4 (a mask in the text colour); its name belongs to the control around it. */
        function icon( name ) {
            var i = el( 'span', 'a4-icon a4-bi-' + name );
            i.setAttribute( 'aria-hidden', 'true' );
            return i;
        }

        /* A button with an icon before its text; iconOnly keeps the text for screen readers and as the title. */
        function button( cls, text, iconName, iconOnly ) {
            var b = el( 'button', cls );
            b.setAttribute( 'type', 'button' );
            if ( iconName ) { b.appendChild( icon( iconName ) ); }
            b.appendChild( el( 'span', iconOnly ? 'a4-sr-only' : 'expwf-btn-text', text ) );
            if ( iconOnly ) { b.classList.add( 'expwf-icon-btn' ); b.setAttribute( 'title', text ); }
            return b;
        }

        function setButtonText( b, text ) {
            b.children[b.children.length - 1].textContent = text;
        }

        /* A heading or link with an icon before its text. */
        function withIcon( tag, cls, text, iconName ) {
            var e = el( tag, cls );
            e.appendChild( icon( iconName ) );
            e.appendChild( el( 'span', null, text ) );
            return e;
        }

        /* "+ Stage" becomes "Stage" beside the plus icon. */
        function addText( text ) {
            return String( text ).replace( /^\+\s*/, '' );
        }

        /* Every field label points at its control, so a screen reader names the control. */
        var controlSerial = 0;
        function labelFor( label, control ) {
            var id = 'expwf-control-' + ( ++controlSerial );
            control.setAttribute( 'id', id );
            label.setAttribute( 'for', id );
            return label;
        }

        /* A short explanation under a field; the control names it as its description. */
        var idInput = null;
        function hint( text, control ) {
            var h = el( 'p', 'expwf-field-hint', text ), id = 'expwf-hint-' + ( ++controlSerial );
            h.setAttribute( 'id', id );
            if ( control ) { control.setAttribute( 'aria-describedby', id ); }
            return h;
        }

        /* One radio with its text; the label points at the input by id as well as wrapping it. */
        function radioRow( groupName, text, value, checked, onSet ) {
            var row = el( 'label', 'expwf-choice' ), box = el( 'input', 'expwf-choice-input' );
            box.setAttribute( 'type', 'radio' );
            box.setAttribute( 'name', groupName );
            box.setAttribute( 'value', String( value ) );
            box.checked = checked;
            box.addEventListener( 'change', function () { if ( box.checked ) { onSet(); } } );
            row.appendChild( box );
            row.appendChild( el( 'span', 'expwf-choice-text', text ) );
            labelFor( row, box );
            return row;
        }

        /* A group of radio buttons or checkboxes is named by the label above it. */
        function labelGroup( label, group ) {
            var id = 'expwf-label-' + ( ++controlSerial );
            label.setAttribute( 'id', id );
            group.setAttribute( 'role', 'group' );
            group.setAttribute( 'aria-labelledby', id );
        }

        /* Dirty means the definition, node positions included, differs from the last loaded or saved one; the viewport is not part of it. */
        function isDirty() {
            return snapshot !== null && JSON.stringify( currentDefinition() ) !== snapshot;
        }

        function takeSnapshot() {
            snapshot = JSON.stringify( currentDefinition() );
        }

        /* Undo and redo step through JSON snapshots of the definition; the model and the canvas stay the one truth each.
           commit() is called where a change is complete, never per keystroke. D:migrate-workflow-canvas-to-x6/6 */
        function commit() {
            var now;
            if ( loading || conf.readOnly || !cv ) { return; }
            now = JSON.stringify( currentDefinition() );
            if ( now === undoStack[undoAt] ) { return; }
            undoStack.length = undoAt + 1;
            undoStack.push( now );
            if ( undoStack.length > UNDO_LIMIT ) { undoStack.shift(); }
            undoAt = undoStack.length - 1;
            updateHistoryButtons();
        }

        function updateHistoryButtons() {
            [ [ undoBtn, undoAt <= 0 ], [ redoBtn, undoAt >= undoStack.length - 1 ] ].forEach( function ( p ) {
                if ( !p[0] ) { return; }
                p[0].disabled = p[1] || !!conf.readOnly;
                if ( p[0].disabled ) { p[0].setAttribute( 'disabled', 'disabled' ); } else if ( p[0].removeAttribute ) { p[0].removeAttribute( 'disabled' ); }
            } );
        }

        /* Loads the snapshot again with the viewport and the selection (stage id, transition index) as they were. */
        function stepTo( index ) {
            var view, node = selected !== null && model[selected] ? model[selected].id : null, tr = selectedTr, at = selected === null ? -1 : Object.keys( model ).indexOf( selected );
            var autos = [], count = Object.keys( model ).length, keys, key;
            if ( conf.readOnly || index < 0 || index >= undoStack.length ) { return; }
            view = cv.view();
            /* Ids derived from names keep deriving after the step; they are carried over by stage id. */
            Object.keys( model ).forEach( function ( k ) {
                if ( autoIds.has( model[k] ) ) { autos.push( [ model[k].id ] ); }
                model[k].transitions.forEach( function ( x ) { if ( autoIds.has( x ) ) { autos.push( [ model[k].id, x.id ] ); } } );
            } );
            undoAt = index;
            loadDefinition( JSON.parse( undoStack[index] ), true );
            cv.setView( view );
            autos.forEach( function ( a ) {
                var k = nodeIdsByStage()[a[0]], x;
                if ( k === undefined ) { return; }
                if ( a.length === 1 ) { autoIds.add( model[k] ); return; }
                x = model[k].transitions.filter( function ( y ) { return y.id === a[1]; } )[0];
                if ( x ) { autoIds.add( x ); }
            } );
            /* The stage by its id in the restored snapshot, else the one at the same place (an id rename was stepped over). */
            keys = Object.keys( model );
            key = node === null ? undefined : ( nodeIdsByStage()[node] !== undefined ? nodeIdsByStage()[node] : ( keys.length === count ? keys[at] : undefined ) );
            if ( key !== undefined ) {
                if ( tr !== null && model[key].transitions[tr] ) { selectTransition( key, tr ); } else { selectNode( key ); }
            }
            if ( findingsHost ) { while ( findingsHost.firstChild ) { findingsHost.removeChild( findingsHost.firstChild ); } }
            remark();
            updateHistoryButtons();
            if ( publishBtn ) { updateButtons(); }
        }

        function undo() { stepTo( undoAt - 1 ); }
        function redo() { stepTo( undoAt + 1 ); }

        /* Ctrl/Cmd+Z undo, Ctrl/Cmd+Y and Ctrl/Cmd+Shift+Z redo; the browser keeps its own text undo in fields. */
        function undoKey( e ) {
            var target = e.target, tag = target && target.tagName ? String( target.tagName ).toLowerCase() : '', k = String( e.key ).toLowerCase();
            if ( conf.readOnly || dialog || versionDialog || !( e.ctrlKey || e.metaKey ) || e.altKey ) { return false; }
            if ( tag === 'input' || tag === 'textarea' || tag === 'select' || ( target && target.isContentEditable ) ) { return false; }
            if ( k === 'z' && !e.shiftKey ) { undo(); } else if ( ( k === 'z' && e.shiftKey ) || ( k === 'y' && !e.shiftKey ) ) { redo(); } else { return false; }
            e.preventDefault();
            return true;
        }

        function touch() {
            commit();
            if ( publishBtn && !loading ) { updateButtons(); }
        }

        /* The model is the truth for stage data; the canvas keeps positions and connections. D:migrate-workflow-canvas-to-x6/3 */
        function sync() {
            touch();
        }

        /* The k-th transition is the k-th port: the later ports take over the targets, the last port goes with its edge. */
        function removeTransition( id, index ) {
            marked = marked.filter( function ( m ) {
                if ( m.edge === undefined || m.key !== id ) { return true; }
                cv.markEdge( m.key, m.edge, 'expwf-has-finding', false );
                return false;
            } );
            var targets = model[id].transitions.map( function ( tr, i ) { return cv.targetOf( id, i ); } ), j;
            targets.splice( index, 1 );
            model[id].transitions.splice( index, 1 );
            for ( j = index; j < targets.length; j++ ) { cv.connect( id, j, targets[j] ); }
            cv.setPorts( id, targets.length );
            if ( selected === id && selectedTr !== null ) {
                selectedTr = selectedTr === index ? null : ( selectedTr > index ? selectedTr - 1 : selectedTr );
            }
            sync( id );
            render( id );
            refreshLabels();
            remark();
            renderPanel();
        }

        /* Outward marks: class expwf-outward, icon and label. D:add-workflow-outward-action-safeguards/9 */
        var outward = { stages: [], transitions: [] };
        function refreshOutward() {
            var ids = Object.keys( model );
            outward = convert.outwardTargets( { stages: ids.map( function ( i ) { return model[i]; } ), transitions: [].concat.apply( [], ids.map( function ( i ) { return model[i].transitions || []; } ) ) }, conf && conf.actions );
        }
        function outwardMark() {
            var m = el( 'span', 'expwf-outward-mark a4-icon a4-bi-box-arrow-up-right' );
            m.setAttribute( 'title', t( 'outward_label' ) );
            m.setAttribute( 'role', 'img' );
            m.setAttribute( 'aria-label', t( 'outward_label' ) );
            return m;
        }

        /* The dot takes the swatch class of a stage colour; a stored free colour falls back to the kind's dot. */
        function dotClass( stage ) {
            var n = SWATCHES.indexOf( stage.color );
            return 'expwf-dot expwf-dot-' + ( stage.kind || 'waiting' ) + ( n >= 0 ? ' expwf-swatch-' + n : '' );
        }

        /* Literal keys, so the catalogue guard finds every label. */
        function kindLabel( kind ) {
            var map = { draft: t( 'kind_draft' ), waiting: t( 'kind_waiting' ), published: t( 'kind_published' ), closed: t( 'kind_closed' ) };
            return map[kind] !== undefined ? map[kind] : String( kind || '' );
        }

        function byLabel( by ) {
            var map = { person: t( 'by_person' ), job: t( 'by_job' ), timer: t( 'by_timer' ), state: t( 'by_state' ), condition: t( 'by_condition' ), callback: t( 'by_callback' ), join: t( 'by_join' ) };
            return map[by] !== undefined ? map[by] : String( by );
        }

        function recipientLabel( token ) {
            var map = { author: t( 'to_author' ), owner: t( 'to_owner' ), assignees: t( 'to_assignees' ) };
            return map[token] !== undefined ? map[token] : String( token );
        }

        /* True when an entering action is configured as a job. */
        function runsJob( stage ) {
            var defs = ( conf && conf.actions ) || [];
            return ( Array.isArray( stage.on_enter ) ? stage.on_enter : [] ).some( function ( a ) {
                return isPlain( a ) && defs.some( function ( d ) { return d.name === a.action && d.job === true; } );
            } );
        }

        /* The holder is made once per stage and handed to the canvas once; it outlives render() and carries the keyboard
           focus. D:migrate-workflow-canvas-to-x6/7, D:fix-workflow-editor-usability/2 */
        function makeHolder( id ) {
            var holder = el( 'div', 'expwf-stage-holder' );
            holder.setAttribute( 'tabindex', '0' );
            holder.setAttribute( 'role', 'group' );
            holder.setAttribute( 'data-expwf-node', String( id ) );
            holders[id] = holder;
            return holder;
        }

        /* A press on a button in the box must not start a node drag. D:migrate-workflow-canvas-to-x6/7 */
        function noDrag( control ) {
            [ 'mousedown', 'touchstart' ].forEach( function ( ev ) {
                control.addEventListener( ev, function ( e ) { if ( e && e.stopPropagation ) { e.stopPropagation(); } } );
            } );
        }

        /* The box is built from text nodes only. D:add-workflow-admin-ui/2 */
        function render( id ) {
            var host = holders[id], stage = model[id], box, rows;
            if ( !host ) { return; }
            refreshOutward();
            while ( host.firstChild ) { host.removeChild( host.firstChild ); }
            box = el( 'div', 'expwf-stage-box' + ( head.start === stage.id ? ' expwf-start' : '' ) + ( runsJob( stage ) ? ' expwf-has-job' : '' ) );
            box.appendChild( el( 'span', dotClass( stage ) ) );
            box.appendChild( el( 'div', 'expwf-stage-name', stage.name || stage.id ) );
            if ( stage.description ) { box.appendChild( el( 'div', 'expwf-stage-desc', stage.description ) ); }
            box.appendChild( el( 'span', 'expwf-stage-kind', kindLabel( stage.kind ) ) );
            if ( head.start === stage.id ) { box.appendChild( el( 'span', 'expwf-start-mark', t( 'field_start' ) ) ); }
            if ( runsJob( stage ) ) { box.appendChild( el( 'span', 'expwf-job-badge', t( 'by_job' ) ) ); }
            if ( stage.edit && stage.edit !== 'anyone' ) { box.appendChild( el( 'span', 'expwf-lock-mark', t( 'edit_lock_mark' ) ) ); }
            if ( outward.stages.indexOf( stage.id ) >= 0 ) { box.appendChild( outwardMark() ); }
            rows = el( 'ul', 'expwf-plain' );
            stage.transitions.forEach( function ( tr, index ) {
                var row = el( 'li', convert.transitionClass( tr.by ) ), btn = button( 'expwf-remove a4-btn a4-btn-small a4-btn-ghost', t( 'remove_transition' ), 'x-lg', true );
                var label = el( 'button', 'expwf-transition-name', tr.name || tr.id );
                label.setAttribute( 'type', 'button' );
                /* The click stops here, or the node's own click would select the stage over this transition. */
                label.addEventListener( 'click', function ( e ) { if ( e && e.stopPropagation ) { e.stopPropagation(); } selectTransition( id, index ); } );
                noDrag( label );
                row.appendChild( label );
                if ( tr.by === 'state' ) { row.appendChild( el( 'span', 'expwf-by-icon a4-icon a4-bi-flag' ) ); }
                if ( tr.by === 'condition' ) { row.appendChild( el( 'span', 'expwf-by-icon expwf-by-icon-condition a4-icon a4-bi-check2-square' ) ); }
                if ( outward.transitions.indexOf( tr.id ) >= 0 ) { row.classList.add( 'expwf-outward' ); row.appendChild( outwardMark() ); }
                if ( !conf.readOnly ) {
                    btn.setAttribute( 'type', 'button' );
                    btn.setAttribute( 'title', t( 'remove_transition' ) );
                    btn.addEventListener( 'click', function ( e ) { if ( e && e.stopPropagation ) { e.stopPropagation(); } removeTransition( id, index ); } );
                    noDrag( btn );
                    row.appendChild( btn );
                }
                rows.appendChild( row );
            } );
            box.appendChild( rows );
            host.setAttribute( 'aria-label', stage.name || stage.id );
            if ( conf.readOnly ) {
                /* A read-only graph does not interact; the box selects its stage itself. D:migrate-workflow-canvas-to-x6/10 */
                box.addEventListener( 'click', function ( e ) {
                    if ( e && e.target && e.target.classList && e.target.classList.contains( 'expwf-transition-name' ) ) { return; }
                    selected = String( id );
                    selectedTr = null;
                    renderPanel();
                } );
            }
            host.appendChild( box );
            if ( cv ) { cv.resize( id ); }
        }

        /* One short sentence per edit rule, shown under its radio. */
        function editHints() {
            return { anyone: t( 'edit_anyone_hint' ), author: t( 'edit_author_hint' ), assignees: t( 'edit_assignees_hint' ), nobody: t( 'edit_nobody_hint' ) };
        }

        function fieldLabel( name ) {
            var map = {
                'id': t( 'field_id' ), 'name': t( 'field_name' ), 'kind': t( 'field_kind' ), 'edit': t( 'field_edit' ), 'color': t( 'field_color' ), 'description': t( 'field_description' ),
                'assignee.groups': t( 'field_groups' ), 'on_enter': t( 'field_on_enter' ), 'roles': t( 'field_roles' ),
                'comment': t( 'field_comment' ), 'submit': t( 'field_submit' ), 'on': t( 'field_on' ),
                'at.attribute': t( 'field_attribute' ), 'at.after': t( 'field_after' ), 'at.fallback': t( 'field_fallback' ),
                'remind.before': t( 'field_before' ), 'remind.to': t( 'field_to' ), 'actions': t( 'field_actions' ),
                'quorum.min': t( 'field_quorum' ), 'veto': t( 'field_veto' ), 'author_selects': t( 'field_author_selects' ),
                'author_selects.from_groups': t( 'field_from_groups' ), 'author_selects.min': t( 'field_min' ),
                'author_selects.max': t( 'field_max' ), 'by': t( 'field_by' ), 'reviewers_may_edit': t( 'field_reviewers_may_edit' ),
                'leads_to': t( 'field_leads_to' ),
                'state.group': t( 'field_state_trigger_group' ), 'state.state': t( 'field_state_trigger_state' ),
                'when': t( 'field_condition' ), 'expires': t( 'field_expires' ), 'hook': t( 'param_hook' )
            };
            if ( !map[name] ) {
                map = {
                    'to': t( 'param_to' ), 'hook': t( 'param_hook' ), 'prompt_attribute': t( 'param_prompt_attribute' ), 'prompt': t( 'param_prompt' ),
                    'target_attribute': t( 'param_target_attribute' ), 'alias': t( 'param_alias' ),
                    'languages': t( 'param_languages' ), 'mode': t( 'param_mode' ), 'transitions': t( 'param_transitions' )
                };
            }
            return map[name] || name;
        }

        /* Date attributes of every bound class, once each. */
        function dateAttributes() {
            var seen = [];
            Object.keys( ( conf && conf.dateAttributes ) || {} ).forEach( function ( cls ) {
                conf.dateAttributes[cls].forEach( function ( a ) {
                    if ( seen.indexOf( a.identifier ) === -1 ) { seen.push( a.identifier ); }
                } );
            } );
            return seen;
        }

        /* The group the stages occupy, as the validator reads it; the trigger panel leaves it out. D:add-workflow-object-state-trigger/10 */
        function ownStateGroup() {
            return head.state_group ? String( head.state_group ) : 'wf_' + ( head.identifier || ( conf && conf.identifier ) || '' );
        }

        function panelContext() {
            return {
                groups: ( conf && conf.groups ) || [], roles: ( conf && conf.roles ) || [],
                dateAttributes: dateAttributes(),
                stateGroups: ( conf && conf.stateGroups ) || [], ownStateGroup: ownStateGroup(),
                hooks: ( conf && conf.hooks ) || [], languages: ( conf && conf.languages ) || [], condition: ( conf && conf.conditionTests ) || {}, classAttributes: ( conf && conf.classAttributes ) || {}, classes: ( conf && conf.classes ) || [],
                stageKindOf: function ( id ) {
                    var key = Object.keys( model ).filter( function ( k ) { return model[k].id === id; } )[0];
                    return key === undefined ? undefined : model[key].kind;
                },
                stageRunsJob: function ( id ) {
                    var key = Object.keys( model ).filter( function ( k ) { return model[k].id === id; } )[0];
                    return key !== undefined && runsJob( model[key] );
                },
                labels: {
                job_needs_action: t( 'job_needs_action' ),
                kind_draft: t( 'kind_draft' ),
                kind_waiting: t( 'kind_waiting' ),
                kind_published: t( 'kind_published' ),
                kind_closed: t( 'kind_closed' ),
                edit_anyone: t( 'edit_anyone' ),
                edit_author: t( 'edit_author' ),
                edit_assignees: t( 'edit_assignees' ),
                edit_nobody: t( 'edit_nobody' ),
                comment_none: t( 'comment_none' ),
                comment_optional: t( 'comment_optional' ),
                comment_required: t( 'comment_required' ),
                fallback_now: t( 'fallback_now' ),
                fallback_never: t( 'fallback_never' ),
                on_done: t( 'on_done' ),
                on_failed: t( 'on_failed' ),
                by_person: t( 'by_person' ),
                by_job: t( 'by_job' ),
                by_timer: t( 'by_timer' ),
                by_state: t( 'by_state' ),
                state_group_missing: t( 'state_group_missing' ),
                by_condition: t( 'by_condition' ),
                by_callback: t( 'by_callback' ),
                by_join: t( 'by_join' ),
                callback_no_hooks: t( 'callback_no_hooks' ),
                condition_filled: t( 'condition_filled' ),
                condition_alt_text: t( 'condition_alt_text' ),
                condition_relation: t( 'condition_relation' ),
                condition_related: t( 'condition_related' ),
                condition_any_class: t( 'condition_any_class' ),
                to_author: t( 'to_author' ),
                to_owner: t( 'to_owner' ),
                to_assignees: t( 'to_assignees' )
                }
            };
        }

        /* A choice is a plain value or an { id, name } row; returns [ value, shown text ]. */
        function choice( o ) {
            return typeof o === 'object' && o !== null ? [ o.id, o.name ] : [ o, String( o ) ];
        }

        /* The node key of the stage that is, or holds, target. The panel may outlive the selection (a change event fires
           on blur, after a click elsewhere selected another stage), so redraws follow the target, not the selection. */
        function ownerOf( target ) {
            var keys = Object.keys( model ), i;
            for ( i = 0; i < keys.length; i++ ) {
                if ( model[keys[i]] === target || ( model[keys[i]].transitions || [] ).indexOf( target ) !== -1 ) { return keys[i]; }
            }
            return null;
        }

        function redraw( target ) {
            var owner = ownerOf( target );
            if ( owner !== null ) { sync( owner ); render( owner ); refreshLabels(); }
        }

        function onChange( target, name, value, after ) {
            if ( name === 'by' && selected !== null && selectedTr !== null && target === model[selected].transitions[selectedTr] ) {
                /* Another trigger rewrites the transition in place; the panel follows the new one. */
                var next = convert.switchTrigger( target, value );
                Object.keys( target ).forEach( function ( k ) { delete target[k]; } );
                Object.keys( next ).forEach( function ( k ) { target[k] = next[k]; } );
                sync( selected );
                render( selected );
                refreshLabels();
                renderPanel();
                return;
            }
            if ( name === 'state.group' && isPlain( target.state ) && target.state.group !== value ) {
                /* Another group: the state of the old one no longer applies. D:add-workflow-object-state-trigger/10 */
                target.state = { group: value, state: '' };
                redraw( target );
                renderPanel();
                return;
            }
            /* "anyone" is the default; the key goes instead of being stored. */
            if ( name === 'edit' && value === 'anyone' ) { value = undefined; }
            setPath( target, name, value );
            redraw( target );
            if ( after ) { after(); }
        }

        /* The action list of a stage or transition: one row per entry, parameters from the config schema.
           An entry the schema does not fully cover is one raw JSON row and stays untouched unless edited. */
        function actionDef( name ) {
            return ( ( conf && conf.actions ) || [] ).filter( function ( d ) { return d.name === name; } )[0];
        }

        function isPlain( v ) {
            return typeof v === 'object' && v !== null && !Array.isArray( v );
        }

        function paramFits( row, v ) {
            if ( row.type === 'text' || row.type === 'radio' ) { return typeof v === 'string'; }
            if ( row.type === 'tokens' ) { return typeof v === 'string' || Array.isArray( v ); }
            if ( row.type === 'checkbox' ) { return Array.isArray( v ); }
            return false;
        }

        function schemaCovers( entry, def ) {
            var rows;
            if ( !isPlain( entry ) || typeof entry.action !== 'string' || !def ) { return false; }
            if ( Object.keys( entry ).some( function ( k ) { return k !== 'action' && k !== 'params'; } ) ) { return false; }
            if ( entry.params === undefined ) { return true; }
            if ( !isPlain( entry.params ) ) { return false; }
            rows = def.params || [];
            return Object.keys( entry.params ).every( function ( k ) {
                var row = rows.filter( function ( r ) { return r.name === k; } )[0];
                return row !== undefined && paramFits( row, entry.params[k] );
            } );
        }

        /* Options of a schema row as [ value, shown text ] pairs. */
        function paramOptions( row ) {
            var o = row.options, out = [], seen = [], attrs = ( conf && conf.textAttributes ) || {};
            if ( Array.isArray( o ) ) { return o.map( function ( v ) { return [ v, String( v ) ]; } ); }
            if ( o === '@hooks' ) { return ( ( conf && conf.hooks ) || [] ).map( function ( v ) { return [ v, String( v ) ]; } ); }
            if ( o === '@languages' ) { return ( ( conf && conf.languages ) || [] ).map( function ( l ) { return [ l.locale, l.name || l.locale ]; } ); }
            if ( o === '@stageTransitions' ) {
                /* Person transitions leaving the stage that owns the entry (the open one). D:add-workflow-mail-approval-links/10 */
                return ( selected !== null && model[selected] ? model[selected].transitions || [] : [] ).filter( function ( tr ) { return tr.by === 'person'; } ).map( function ( tr ) { return [ tr.id, tr.name || tr.id ]; } );
            }
            if ( o === '@textAttributes' || o === '@xmlAttributes' ) {
                Object.keys( attrs ).forEach( function ( cls ) {
                    ( attrs[cls] || [] ).forEach( function ( a ) {
                        if ( ( o === '@xmlAttributes' && a.datatype !== 'ezxmltext' ) || seen.indexOf( a.identifier ) !== -1 ) { return; }
                        seen.push( a.identifier );
                        out.push( [ a.identifier, a.identifier ] );
                    } );
                } );
            }
            return out;
        }

        function actionsField( target, name, serial ) {
            var wrap = el( 'div', 'expwf-field expwf-actions' ), label = wrap.appendChild( el( 'span', 'expwf-field-label', fieldLabel( name ) ) ), rows = el( 'div', 'expwf-action-rows' ), adds = el( 'div', 'expwf-action-add' );
            var list = target[name];
            labelGroup( label, rows );
            wrap.appendChild( rows );

            function commit( again ) {
                redraw( target );
                if ( again ) { renderPanel(); }
            }

            function store() {
                if ( Array.isArray( target[name] ) && target[name].length === 0 ) { delete target[name]; }
            }

            function setParam( entry, key, value ) {
                if ( value === undefined || ( Array.isArray( value ) && value.length === 0 ) ) {
                    if ( entry.params ) {
                        delete entry.params[key];
                        if ( Object.keys( entry.params ).length === 0 ) { delete entry.params; }
                    }
                } else {
                    if ( !isPlain( entry.params ) ) { entry.params = {}; }
                    entry.params[key] = value;
                }
                commit( false );
            }

            /* One textarea over a value that has no form of its own; an invalid text keeps the value. */
            function rawRow( value, apply, accepts ) {
                var row = el( 'div', 'expwf-action-row expwf-action-raw' ), cap = row.appendChild( el( 'label', 'expwf-field-label', t( 'action_raw' ) ) ), input = el( 'textarea', 'a4-input expwf-input' );
                input.setAttribute( 'type', 'text' );
                labelFor( cap, input );
                input.value = JSON.stringify( value );
                input.addEventListener( 'change', function () {
                    var parsed;
                    if ( input.value.trim() === '' ) { apply( undefined ); return; }
                    try { parsed = JSON.parse( input.value ); } catch ( e ) { input.value = JSON.stringify( value ); say( t( 'json_invalid' ) ); return; }
                    if ( accepts && !accepts( parsed ) ) { input.value = JSON.stringify( value ); say( t( 'json_invalid' ) ); return; }
                    apply( parsed );
                } );
                row.appendChild( input );
                return row;
            }

            function isEntry( v ) { return isPlain( v ) && typeof v.action === 'string'; }

            function removeButton( i ) {
                var b = button( 'a4-btn a4-btn-small a4-btn-ghost expwf-action-remove', t( 'action_remove' ), 'trash', true );
                b.setAttribute( 'type', 'button' );
                b.setAttribute( 'title', t( 'action_remove' ) );
                b.addEventListener( 'click', function () { list.splice( i, 1 ); store(); commit( true ); } );
                return b;
            }

            function choiceRow( type, groupName, text, checked, onSet ) {
                var row = el( 'label', 'expwf-choice' ), box = el( 'input', 'expwf-choice-input' );
                box.setAttribute( 'type', type );
                box.setAttribute( 'name', groupName );
                box.setAttribute( 'value', text );
                box.checked = checked;
                box.addEventListener( 'change', function () { onSet( box.checked ); } );
                row.appendChild( box );
                row.appendChild( el( 'span', 'expwf-choice-text', text ) );
                labelFor( row, box );
                return row;
            }

            function paramField( entry, row, index ) {
                var pw = el( 'div', 'expwf-field expwf-param' ), cap = pw.appendChild( el( 'span', 'expwf-field-label', fieldLabel( row.name ) ) );
                var group = el( 'div', 'expwf-choices' ), current = entry.params ? entry.params[row.name] : undefined, groupName = 'expwf_' + serial + '_' + name + '_' + index + '_' + row.name, input, pairs;
                if ( row.type === 'text' ) {
                    input = el( 'input', 'a4-input expwf-input' );
                    input.setAttribute( 'type', 'text' );
                    pw.removeChild( cap );
                    cap = pw.appendChild( el( 'label', 'expwf-field-label', fieldLabel( row.name ) ) );
                    labelFor( cap, input );
                    input.value = current === undefined ? '' : String( current );
                    input.addEventListener( 'change', function () { setParam( entry, row.name, input.value === '' ? undefined : input.value ); } );
                    pw.appendChild( input );
                    return pw;
                }
                labelGroup( cap, group );
                if ( row.type === 'tokens' ) {
                    var own = [ 'author', 'owner', 'assignees' ];
                    var tokens = function () { return Array.isArray( entry.params && entry.params[row.name] ) ? entry.params[row.name].slice() : ( typeof ( entry.params && entry.params[row.name] ) === 'string' ? [ entry.params[row.name] ] : [] ); };
                    own.forEach( function ( tok ) {
                        group.appendChild( choiceRow( 'checkbox', groupName, recipientLabel( tok ), tokens().indexOf( tok ) !== -1, function ( on ) {
                            var next = tokens().filter( function ( x ) { return x !== tok; } );
                            if ( on ) { next.push( tok ); }
                            setParam( entry, row.name, next );
                        } ) );
                    } );
                    pw.appendChild( group );
                    input = el( 'input', 'a4-input expwf-input expwf-tokens-extra' );
                    input.setAttribute( 'type', 'text' );
                    input.setAttribute( 'aria-label', fieldLabel( row.name ) );
                    input.setAttribute( 'placeholder', 'user:5, group:3' );
                    input.value = tokens().filter( function ( x ) { return own.indexOf( x ) === -1; } ).join( ', ' );
                    input.addEventListener( 'change', function () {
                        var extra = input.value.split( /[\s,]+/ ).filter( function ( x ) { return x !== '' && own.indexOf( x ) === -1; } ), next = [];
                        tokens().forEach( function ( x ) { if ( ( own.indexOf( x ) !== -1 || extra.indexOf( x ) !== -1 ) && next.indexOf( x ) === -1 ) { next.push( x ); } } );
                        extra.forEach( function ( x ) { if ( next.indexOf( x ) === -1 ) { next.push( x ); } } );
                        setParam( entry, row.name, next );
                    } );
                    pw.appendChild( input );
                    return pw;
                }
                pairs = paramOptions( row );
                /* The attribute lists come from the bound classes; without a binding there is nothing to choose yet. */
                if ( !pairs.length && row.options === '@textAttributes' ) { pw.appendChild( hint( t( 'param_no_text_attribute' ) ) ); }
                if ( !pairs.length && row.options === '@stageTransitions' ) { pw.appendChild( hint( t( 'param_no_transition' ) ) ); }
                if ( !pairs.length && row.options === '@xmlAttributes' ) { pw.appendChild( hint( t( 'param_no_xml_attribute' ) ) ); }
                if ( row.type === 'radio' ) {
                    group.appendChild( choiceRow( 'radio', groupName, ( row.name === 'hook' ? t( 'param_any_hook' ) : t( 'param_none' ) ), current === undefined, function ( on ) { if ( on ) { setParam( entry, row.name, undefined ); } } ) );
                    if ( current !== undefined && !pairs.some( function ( p ) { return p[0] === current; } ) ) { pairs.push( [ current, String( current ) ] ); }
                    pairs.forEach( function ( p ) {
                        group.appendChild( choiceRow( 'radio', groupName, p[1], current === p[0], function ( on ) { if ( on ) { setParam( entry, row.name, p[0] ); } } ) );
                    } );
                } else {
                    ( Array.isArray( current ) ? current : [] ).forEach( function ( v ) {
                        if ( !pairs.some( function ( p ) { return p[0] === v; } ) ) { pairs.push( [ v, String( v ) ] ); }
                    } );
                    pairs.forEach( function ( p ) {
                        group.appendChild( choiceRow( 'checkbox', groupName, p[1], Array.isArray( current ) && current.indexOf( p[0] ) !== -1, function ( on ) {
                            var now = entry.params && Array.isArray( entry.params[row.name] ) ? entry.params[row.name] : [];
                            var next = now.filter( function ( x ) { return x !== p[0]; } );
                            if ( on ) { next.push( p[0] ); }
                            setParam( entry, row.name, next );
                        } ) );
                    } );
                }
                pw.appendChild( group );
                return pw;
            }

            if ( target[name] !== undefined && !Array.isArray( target[name] ) ) {
                rows.appendChild( rawRow( target[name], function ( v ) { if ( v === undefined ) { delete target[name]; } else { target[name] = v; } commit( true ); }, function ( v ) { return Array.isArray( v ) && v.every( isEntry ); } ) );
                return wrap;
            }
            ( list || [] ).forEach( function ( entry, i ) {
                var def = isPlain( entry ) && typeof entry.action === 'string' ? actionDef( entry.action ) : undefined, row;
                if ( !schemaCovers( entry, def ) ) {
                    row = rawRow( entry, function ( v ) {
                        if ( v === undefined ) { list.splice( i, 1 ); store(); } else { list[i] = v; }
                        commit( true );
                    }, isEntry );
                    row.appendChild( removeButton( i ) );
                    rows.appendChild( row );
                    return;
                }
                row = el( 'div', 'expwf-action-row' );
                var head = row.appendChild( el( 'div', 'expwf-action-head' ) );
                head.appendChild( el( 'span', 'expwf-action-name', def.label || def.name ) );
                if ( def.outward ) { head.appendChild( outwardMark() ); }
                head.appendChild( removeButton( i ) );
                ( def.params || [] ).forEach( function ( p ) { row.appendChild( paramField( entry, p, i ) ); } );
                rows.appendChild( row );
            } );
            ( ( conf && conf.actions ) || [] ).forEach( function ( d ) {
                var b = button( 'a4-btn a4-btn-small expwf-action-add-button', addText( t( 'action_add' ) ) + ' ' + ( d.label || d.name ), 'plus-lg' );
                b.setAttribute( 'type', 'button' );
                b.addEventListener( 'click', function () {
                    if ( !Array.isArray( target[name] ) ) { target[name] = []; }
                    target[name].push( { action: d.name } );
                    commit( true );
                } );
                adds.appendChild( b );
            } );
            wrap.appendChild( adds );
            return wrap;
        }

        /* The port of a transition: [ stage key, index ]; the k-th transition is the k-th port. D:migrate-workflow-canvas-to-x6/4 */
        function portOf( transition ) {
            var owner = ownerOf( transition );
            return owner === null ? null : [ owner, model[owner].transitions.indexOf( transition ) ];
        }

        function targetsOf( port ) {
            var to = cv.targetOf( port[0], port[1] );
            return to === null || to === undefined ? [] : [ String( to ) ];
        }

        /* "Leads to": the canvas holds the connection, so it stays the one truth for targets.
           D:fix-workflow-editor-usability/1, D:migrate-workflow-canvas-to-x6/11 */
        function connectTo( transition, nodeKey ) {
            var port = portOf( transition );
            if ( !port ) { return; }
            cv.connect( port[0], port[1], nodeKey ? String( nodeKey ) : null );
            touch();
            refreshLabels();
            remark();
        }

        function targetField( transition, wrap, label, serial ) {
            var list = el( 'div', 'expwf-radio-list' ), port = portOf( transition ), now = port ? targetsOf( port )[0] : undefined;
            labelGroup( label, list );
            [ [ '', t( 'target_none' ) ] ].concat( Object.keys( model ).filter( function ( k ) { return !port || k !== port[0]; } ).map( function ( k ) {
                return [ k, model[k].name || model[k].id ];
            } ) ).forEach( function ( c ) {
                var row = radioRow( 'expwf_' + serial + '_leads_to', c[1], c[0] === '' ? '' : model[c[0]].id, c[0] === '' ? now === undefined : now === c[0], function () {
                    connectTo( transition, c[0] );
                } );
                list.appendChild( row );
            } );
            wrap.appendChild( list );
            return wrap;
        }

        function field( target, f, serial ) {
            if ( f.type === 'actions' ) { return actionsField( target, f.name, serial ); }
            var wrap = el( 'div', 'expwf-field' ), current = getPath( target, f.name ), input, list;
            if ( f.name === 'edit' && current === undefined ) { current = 'anyone'; }
            if ( f.type === 'notice' ) {
                wrap.appendChild( el( 'p', 'expwf-field-hint', f.text ) );
                return wrap;
            }
            if ( f.type === 'group' ) {
                /* A heading over nested fields; their names are full paths into the same target. */
                wrap.classList.add( 'expwf-group' );
                list = wrap.appendChild( el( 'div', 'expwf-field-label', fieldLabel( f.name ) ) );
                list.setAttribute( 'role', 'heading' );
                list.setAttribute( 'aria-level', '3' );
                labelGroup( list, wrap );
                ( f.fields || [] ).forEach( function ( sub ) { wrap.appendChild( field( target, sub, serial ) ); } );
                return wrap;
            }
            var label = wrap.appendChild( el( 'label', 'expwf-field-label', fieldLabel( f.name ) ) );
            if ( f.type === 'number' ) {
                input = el( 'input', 'a4-input expwf-input expwf-number' );
                input.setAttribute( 'type', 'number' );
                input.setAttribute( 'step', '1' );
                if ( f.min !== undefined ) { input.setAttribute( 'min', String( f.min ) ); }
                labelFor( label, input );
                input.value = current === undefined ? '' : String( current );
                input.addEventListener( 'change', function () {
                    var v = String( input.value ).trim(), n;
                    if ( v === '' ) { onChange( target, f.name, undefined ); return; }
                    n = parseInt( v, 10 );
                    if ( isNaN( n ) ) { input.value = current === undefined ? '' : String( current ); return; }
                    if ( f.min !== undefined && n < f.min ) { n = f.min; }
                    input.value = String( n );
                    current = n;
                    onChange( target, f.name, n );
                } );
                wrap.appendChild( input );
                return wrap;
            }
            if ( f.type === 'toggle' ) {
                input = el( 'input', 'expwf-toggle' );
                input.setAttribute( 'type', 'checkbox' );
                labelFor( label, input );
                input.checked = current === true;
                input.addEventListener( 'change', function () { onChange( target, f.name, input.checked ? true : undefined ); } );
                wrap.appendChild( input );
                return wrap;
            }
            if ( f.type === 'segment' ) {
                list = el( 'div', 'expwf-segment' );
                labelGroup( label, list );
                ( f.options || [] ).forEach( function ( o ) {
                    var c = choice( o ), b = el( 'button', 'expwf-segment-button', c[1] );
                    b.setAttribute( 'type', 'button' );
                    b.setAttribute( 'aria-pressed', current === c[0] ? 'true' : 'false' );
                    if ( o && o.title ) { b.setAttribute( 'title', o.title ); }
                    if ( o && o.disabled ) { b.setAttribute( 'disabled', 'disabled' ); }
                    b.addEventListener( 'click', function () {
                        if ( ( o && o.disabled ) || current === c[0] ) { return; }
                        current = c[0];
                        Array.prototype.forEach.call( list.children, function ( x ) { x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' ); } );
                        onChange( target, f.name, c[0] );
                    } );
                    list.appendChild( b );
                } );
                wrap.appendChild( list );
                return wrap;
            }
            if ( f.type === 'target' ) {
                return targetField( target, wrap, label, serial );
            }
            if ( f.type === 'swatch' ) {
                /* One radio per swatch, coloured by a class, named by its colour; a check mark shows the chosen one
                   (D:fix-workflow-editor-usability/6). A stored free colour stays in the model untouched. */
                var names = [ t( 'colour_blue' ), t( 'colour_green' ), t( 'colour_amber' ), t( 'colour_red' ), t( 'colour_purple' ), t( 'colour_grey' ) ];
                list = el( 'div', 'expwf-swatches' );
                labelGroup( label, list );
                SWATCHES.forEach( function ( c, n ) {
                    var holder = el( 'label', 'expwf-swatch-choice' ), sw = el( 'input', 'expwf-swatch expwf-swatch-' + n ), mark = el( 'span', 'expwf-swatch-check a4-icon a4-bi-check-lg' );
                    sw.setAttribute( 'type', 'radio' );
                    sw.setAttribute( 'name', 'expwf_swatch_' + serial );
                    sw.setAttribute( 'value', c );
                    sw.setAttribute( 'title', names[n] );
                    sw.checked = current === c;
                    sw.addEventListener( 'change', function () { onChange( target, 'color', c, renderPanel ); } );
                    mark.setAttribute( 'aria-hidden', 'true' );
                    holder.appendChild( sw );
                    holder.appendChild( mark );
                    holder.appendChild( el( 'span', 'a4-sr-only', names[n] ) );
                    list.appendChild( holder );
                } );
                wrap.appendChild( list );
                return wrap;
            }
            if ( f.type === 'condition' ) {
                return conditionField( target, f, serial, wrap, label );
            }
            if ( f.type === 'timer' ) {
                wrap.removeChild( label );
                return timerField( target, f, serial, wrap );
            }
            if ( f.type === 'duration' ) {
                labelGroup( label, wrap );
                return durationField( target, f.name, wrap, label );
            }
            if ( f.type === 'text' || f.type === 'json' ) {
                input = el( f.type === 'json' ? 'textarea' : 'input', 'a4-input expwf-input' );
                input.setAttribute( 'type', 'text' );
                labelFor( label, input );
                input.value = f.type === 'json' ? ( current === undefined ? '' : JSON.stringify( current ) ) : ( current === undefined ? '' : String( current ) );
                input.addEventListener( 'change', function () {
                    var v = input.value, parsed, derived;
                    if ( f.type === 'json' ) {
                        if ( v.trim() === '' ) { onChange( target, f.name, undefined ); return; }
                        try { parsed = JSON.parse( v ); } catch ( e ) { say( t( 'json_invalid' ) ); return; }
                        onChange( target, f.name, parsed );
                    } else if ( f.name === 'id' ) {
                        autoIds['delete']( target );
                        renameId( target, v );
                    } else {
                        onChange( target, f.name, v === '' && f.name !== 'name' ? undefined : v );
                        if ( f.name === 'name' ) {
                            derived = deriveId( target, v );
                            if ( derived && idInput && idInput.isConnected !== false ) { idInput.value = derived; }
                        }
                    }
                } );
                wrap.appendChild( input );
                if ( f.name === 'id' ) {
                    idInput = input;
                    wrap.appendChild( hint( t( 'id_hint' ), input ) );
                }
                return wrap;
            }
            list = el( 'div', 'expwf-choices' );
            labelGroup( label, list );
            var boxes = [], free = null, values = ( f.options || [] ).map( function ( o ) { return choice( o )[0]; } );
            ( f.options || [] ).forEach( function ( o ) {
                var c = choice( o ), row = el( 'label', 'expwf-choice' ), box = el( 'input', 'expwf-choice-input' );
                box.setAttribute( 'type', f.type );
                box.setAttribute( 'name', 'expwf_' + serial + '_' + f.name );
                box.setAttribute( 'value', String( c[0] ) );
                labelFor( row, box );
                if ( c[0] === true ) { box.setAttribute( 'aria-label', fieldLabel( f.name ) ); }
                if ( f.type === 'radio' ) {
                    box.checked = current === c[0];
                    boxes.push( [ box, c[0] ] );
                    box.addEventListener( 'change', function () { if ( free ) { free.value = ''; } onChange( target, f.name, c[0] ); } );
                } else if ( c[0] === true ) {
                    box.checked = current === true;
                    box.addEventListener( 'change', function () { onChange( target, f.name, box.checked ? true : undefined ); } );
                } else {
                    box.checked = Array.isArray( current ) && current.indexOf( c[0] ) !== -1;
                    box.addEventListener( 'change', function () {
                        var next = ( Array.isArray( current ) ? current : [] ).filter( function ( x ) { return x !== c[0]; } );
                        if ( box.checked ) { next.push( c[0] ); }
                        current = next;
                        onChange( target, f.name, next.length ? next : undefined );
                    } );
                }
                row.appendChild( box );
                if ( c[0] !== true ) { row.appendChild( el( 'span', 'expwf-choice-text', c[1] ) ); }
                if ( f.name === 'edit' ) { row.appendChild( el( 'span', 'expwf-choice-hint', editHints()[c[0]] ) ); }
                list.appendChild( row );
            } );
            wrap.appendChild( list );
            if ( f.type === 'radio' && f.free ) {
                /* A token none of the radios names (user:<id>, group:<id>); one of their values checks that radio instead. */
                free = el( 'input', 'a4-input expwf-input expwf-tokens-extra' );
                free.setAttribute( 'type', 'text' );
                free.setAttribute( 'aria-label', f.freeLabel || fieldLabel( f.name ) );
                free.setAttribute( 'placeholder', f.placeholder || 'user:5, group:3' );
                free.value = typeof current === 'string' && values.indexOf( current ) === -1 ? current : '';
                free.addEventListener( 'change', function () {
                    var v = String( free.value ).trim();
                    if ( v === '' && values.indexOf( getPath( target, f.name ) ) !== -1 ) { return; }
                    if ( values.indexOf( v ) !== -1 ) { free.value = ''; }
                    boxes.forEach( function ( b ) { b[0].checked = b[1] === v; } );
                    onChange( target, f.name, v === '' ? undefined : v );
                } );
                wrap.appendChild( free );
            }
            return wrap;
        }

        /* The tests of a condition transition, one row each: the test, then the attribute (or the class of a related-object
           test) as radios; adding stops at the maximum. D:add-workflow-condition-transitions/7 */
        function conditionField( target, f, serial, wrap, label ) {
            var rows = isPlain( target.when ) && Array.isArray( target.when.all ) ? target.when.all : [], list = el( 'div', 'expwf-condition' ), add;
            labelGroup( label, list );
            wrap.classList.add( 'expwf-condition-field' );
            if ( !f.bound ) { wrap.appendChild( hint( t( 'condition_no_binding' ) ) ); }
            function write( next ) { onChange( target, 'when', { all: next }, renderPanel ); }
            function replace( i, row ) { write( rows.map( function ( r, k ) { return k === i ? row : r; } ) ); }
            function group( text, name, options, current, onSet ) {
                var box = el( 'div', 'expwf-choices' ), title = el( 'span', 'expwf-field-label', text );
                labelGroup( title, box );
                options.forEach( function ( o ) {
                    box.appendChild( radioRow( name, o.name, o.id, current === o.id, function () { onSet( o.id ); } ) );
                } );
                return [ title, box ];
            }
            rows.forEach( function ( raw, i ) {
                var row = isPlain( raw ) ? raw : {}, box = el( 'div', 'expwf-subfield expwf-condition-row' ), name = 'expwf_' + serial + '_when_' + i, remove, attrs, kids;
                kids = group( t( 'condition_test' ), name + '_test', f.tests, row.test, function ( id ) {
                    var next = { test: id }, fits = convert.conditionAttributes( f, id ).some( function ( a ) { return a.id === row.attribute; } );
                    if ( id !== 'related' ) { next.attribute = fits ? row.attribute : ''; }
                    replace( i, next );
                } );
                kids.forEach( function ( k ) { box.appendChild( k ); } );
                if ( row.test === 'related' ) {
                    kids = group( t( 'condition_class' ), name + '_class', f.classes, row['class'] || '', function ( id ) {
                        replace( i, id === '' ? { test: 'related' } : { test: 'related', 'class': id } );
                    } );
                } else if ( row.test !== undefined ) {
                    attrs = convert.conditionAttributes( f, row.test );
                    if ( row.attribute && !attrs.some( function ( a ) { return a.id === row.attribute; } ) ) { attrs = attrs.concat( [ { id: row.attribute, name: row.attribute } ] ); }
                    kids = group( t( 'condition_attribute' ), name + '_attribute', attrs, row.attribute || '', function ( id ) { replace( i, { test: row.test, attribute: id } ); } );
                    if ( f.bound && !attrs.length ) { kids.push( hint( t( 'condition_no_attribute' ) ) ); }
                } else {
                    kids = [];
                }
                kids.forEach( function ( k ) { box.appendChild( k ); } );
                remove = button( 'a4-btn a4-btn-small a4-btn-ghost expwf-condition-remove', t( 'condition_remove' ), 'trash' );
                remove.addEventListener( 'click', function () { write( rows.filter( function ( r, k ) { return k !== i; } ) ); } );
                box.appendChild( remove );
                list.appendChild( box );
            } );
            wrap.appendChild( list );
            add = button( 'a4-btn a4-btn-small expwf-condition-add', t( 'condition_add' ), 'plus-lg' );
            if ( rows.length >= f.max ) { add.setAttribute( 'disabled', 'disabled' ); }
            add.addEventListener( 'click', function () { if ( rows.length < f.max ) { write( rows.concat( [ { test: 'filled', attribute: '' } ] ) ); } } );
            wrap.appendChild( add );
            return wrap;
        }

        /* The time of a timer transition: a date attribute of the content (with a fallback) or a duration after entering the
           stage, as the runtime knows them (expWorkflowTimerPlanner::due()). */
        function timerField( target, f, serial, wrap ) {
            var at = isPlain( target.at ) ? target.at : {}, has = function ( k ) { return Object.prototype.hasOwnProperty.call( at, k ); };
            var mode = has( 'attribute' ) && !has( 'after' ) ? 'attribute' : 'after', modeLabel = el( 'span', 'expwf-field-label', t( 'field_timer_mode' ) ), modes = el( 'div', 'expwf-choices' ), sub;
            wrap.classList.add( 'expwf-timer' );
            wrap.appendChild( modeLabel );
            labelGroup( modeLabel, modes );
            [ [ 'attribute', t( 'timer_mode_attribute' ) ], [ 'after', t( 'timer_mode_after' ) ] ].forEach( function ( m ) {
                modes.appendChild( radioRow( 'expwf_' + serial + '_at_mode', m[1], m[0], mode === m[0], function () {
                    var next = m[0] === 'after' ? { after: convert.DEFAULT_AFTER } : { attribute: ( f.dateAttributes || [] )[0] || '', fallback: 'now' };
                    onChange( target, 'at', next, renderPanel );
                } ) );
            } );
            wrap.appendChild( modes );
            if ( mode === 'after' ) {
                sub = durationField( target, 'at.after', el( 'div', 'expwf-subfield' ), null );
                wrap.appendChild( sub );
            } else {
                sub = field( target, { name: 'at.attribute', type: 'radio', options: f.dateAttributes || [], free: true, freeLabel: t( 'timer_attribute_free' ), placeholder: 'publish_date' }, serial );
                sub.classList.add( 'expwf-subfield' );
                if ( !( f.dateAttributes || [] ).length ) { sub.appendChild( hint( t( 'timer_no_date_attribute' ) ) ); }
                wrap.appendChild( sub );
                sub = field( target, { name: 'at.fallback', type: 'radio', options: f.fallbacks || [] }, serial );
                sub.classList.add( 'expwf-subfield' );
                wrap.appendChild( sub );
            }
            wrap.appendChild( hint( t( 'timer_fixed_date' ) ) );
            return wrap;
        }

        /* A duration as a number and a unit (minutes, hours, days) that writes the ISO 8601 value; a stored value of another
           form (P1DT12H) stays a text field so nothing is lost. */
        function durationField( target, path, wrap, label ) {
            var current = getPath( target, path ), parsed = convert.parseDuration( current ), unit = parsed ? parsed.unit : 'days', amount, units, iso, raw;
            if ( current !== undefined && current !== '' && !parsed ) {
                raw = el( 'input', 'a4-input expwf-input' );
                raw.setAttribute( 'type', 'text' );
                raw.setAttribute( 'aria-label', label ? label.textContent : t( 'field_after' ) );
                raw.value = String( current );
                raw.addEventListener( 'change', function () {
                    var v = String( raw.value ).trim();
                    onChange( target, path, v === '' ? undefined : v, renderPanel );
                } );
                wrap.appendChild( raw );
                return wrap;
            }
            amount = el( 'input', 'a4-input expwf-input expwf-number' );
            amount.setAttribute( 'type', 'number' );
            amount.setAttribute( 'min', '1' );
            amount.setAttribute( 'step', '1' );
            amount.setAttribute( 'aria-label', ( label ? label.textContent + ': ' : '' ) + t( 'field_amount' ) );
            amount.value = parsed ? String( parsed.amount ) : '';
            units = el( 'div', 'expwf-segment expwf-duration-units' );
            units.setAttribute( 'role', 'group' );
            units.setAttribute( 'aria-label', label ? label.textContent : t( 'timer_mode_after' ) );
            iso = el( 'p', 'expwf-field-hint', parsed ? t( 'duration_iso' ).replace( '%s', String( current ) ) : '' );
            function apply() {
                var v = convert.formatDuration( amount.value, unit );
                onChange( target, path, v );
                iso.textContent = v ? t( 'duration_iso' ).replace( '%s', v ) : '';
            }
            [ [ 'minutes', t( 'unit_minutes' ) ], [ 'hours', t( 'unit_hours' ) ], [ 'days', t( 'unit_days' ) ] ].forEach( function ( u ) {
                var b = el( 'button', 'expwf-segment-button', u[1] );
                b.setAttribute( 'type', 'button' );
                b.setAttribute( 'aria-pressed', unit === u[0] ? 'true' : 'false' );
                b.addEventListener( 'click', function () {
                    unit = u[0];
                    Array.prototype.forEach.call( units.children, function ( x ) { x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' ); } );
                    if ( String( amount.value ).trim() !== '' ) { apply(); }
                } );
                units.appendChild( b );
            } );
            amount.addEventListener( 'change', apply );
            var row = el( 'div', 'expwf-duration' );
            row.appendChild( amount );
            row.appendChild( units );
            wrap.appendChild( row );
            wrap.appendChild( iso );
            return wrap;
        }

        /* The start mark sits on one box, so a new start stage redraws every box. */
        function renderAll() {
            Object.keys( model ).forEach( function ( id ) { render( id ); } );
            refreshLabels();
        }

        /* A new stage id also moves the transitions that leave the stage. */
        function renameId( target, value ) {
            var owner = ownerOf( target );
            if ( value === '' ) { renderPanel(); return; }
            if ( owner !== null && model[owner] === target ) {
                target.transitions.forEach( function ( tr ) { tr.from = value; } );
                if ( head.start === target.id ) { head.start = value; }
            }
            onChange( target, 'id', value, renderAll );
        }

        /* A stage or transition added in this session takes its id from its name until the id is edited by hand; loaded
           and saved entries keep theirs. */
        var autoIds = typeof WeakSet === 'function' ? new WeakSet() : { has: function () { return false; }, add: function () {}, 'delete': function () {} };

        function idsBesides( target ) {
            var isStage = ownerOf( target ) !== null && model[ownerOf( target )] === target;
            return takenIds( isStage ? 'stage' : 'transition' ).filter( function ( x ) { return x !== target.id; } );
        }

        function deriveId( target, name ) {
            var isStage = ownerOf( target ) !== null && model[ownerOf( target )] === target, next;
            if ( !autoIds.has( target ) || String( name ).trim() === '' ) { return null; }
            next = convert.slugId( name, isStage ? 'stage' : 't', idsBesides( target ) );
            if ( next !== target.id ) { renameId( target, next ); }
            return next;
        }

        /* The start stage is a radio group of the stages on the canvas (no select element: WebKit reports every one under the
           admin CSP). A stored value that names no stage stays shown and checked. */
        function startChoices( value ) {
            var list = el( 'div', 'expwf-choices' ), ids = Object.keys( model ).map( function ( id ) { return model[id].id; } );
            if ( value !== '' && ids.indexOf( value ) === -1 ) { ids.unshift( value ); }
            ids.forEach( function ( id ) {
                var row = el( 'label', 'expwf-choice' ), box = el( 'input', 'expwf-choice-input' );
                box.setAttribute( 'type', 'radio' );
                box.setAttribute( 'name', 'expwf_head_start' );
                box.setAttribute( 'value', id );
                box.value = id;
                box.checked = id === value;
                box.addEventListener( 'change', function () { if ( box.checked ) { head.start = id; touch(); renderAll(); } } );
                labelFor( row, box );
                row.appendChild( box );
                row.appendChild( el( 'span', 'expwf-choice-text', stageName( id ) + ' (' + id + ')' ) );
                list.appendChild( row );
            } );
            return list;
        }

        /* The object state group of the workflow: its own group (empty value) or an existing group the kernel does not reserve.
           A stored group that is not offered stays shown and checked. */
        function stateGroupChoices( value ) {
            var list = el( 'div', 'expwf-choices' ), groups = ( conf && conf.stateGroups ) || [];
            var rows = [ { id: '', text: t( 'state_group_own' ) } ].concat( groups.map( function ( g ) { return { id: g.identifier, text: g.name || g.identifier }; } ) );
            if ( value !== '' && !rows.some( function ( r ) { return r.id === value; } ) ) { rows.push( { id: value, text: value } ); }
            rows.forEach( function ( r ) {
                var row = el( 'label', 'expwf-choice' ), box = el( 'input', 'expwf-choice-input' );
                box.setAttribute( 'type', 'radio' );
                box.setAttribute( 'name', 'expwf_head_state_group' );
                box.setAttribute( 'value', r.id );
                box.value = r.id;
                box.checked = r.id === value;
                box.addEventListener( 'change', function () { if ( box.checked ) { head.state_group = r.id; touch(); renderPanel(); } } );
                labelFor( row, box );
                row.appendChild( box );
                row.appendChild( el( 'span', 'expwf-choice-text', r.text ) );
                list.appendChild( row );
            } );
            return list;
        }

        /* Read-only: the group and state a stage sets, or the notice that publishing creates it. */
        function stateLine( stageId ) {
            var groupId = head.state_group ? String( head.state_group ) : 'wf_' + ( head.identifier || ( conf && conf.identifier ) || '' );
            var groups = ( conf && conf.stateGroups ) || [], group = groups.filter( function ( g ) { return g.identifier === groupId; } )[0];
            var states = ( group && group.states ) || {};
            if ( group && Object.prototype.hasOwnProperty.call( states, stageId ) ) {
                return ( group.name || group.identifier ) + ' / ' + states[stageId];
            }
            var name = stageName( stageId );
            return t( 'state_created_on_publish' ).replace( '%s', function () { return name; } );
        }

        function stageName( stageId ) {
            var hit = Object.keys( model ).map( function ( id ) { return model[id]; } ).filter( function ( s ) { return s.id === stageId; } )[0];
            return hit && hit.name ? hit.name : stageId;
        }

        /* The definition's own fields; the identifier is fixed once the workflow has been saved. D:add-workflow-admin-ui/4 */
        function renderHeadPanel() {
            panel.appendChild( withIcon( 'h2', 'expwf-panel-title', t( 'panel_definition' ), 'diagram-3' ) );
            [ [ 'identifier', t( 'field_id' ) ], [ 'name', t( 'field_name' ) ], [ 'start', t( 'field_start' ) ] ].forEach( function ( f ) {
                var wrap = el( 'div', 'expwf-field' ), label = el( 'label', 'expwf-field-label', f[1] ), input;
                var value = head[f[0]] === undefined ? '' : String( head[f[0]] );
                wrap.appendChild( label );
                if ( f[0] === 'start' ) {
                    input = startChoices( value );
                    labelGroup( label, input );
                } else {
                    input = el( 'input', 'a4-input expwf-input' );
                    input.setAttribute( 'type', 'text' );
                    input.value = value;
                    if ( f[0] === 'identifier' && conf.identifier ) { input.setAttribute( 'readonly', 'readonly' ); }
                    labelFor( label, input );
                    input.addEventListener( 'change', function () { head[f[0]] = input.value; touch(); } );
                }
                wrap.appendChild( input );
                panel.appendChild( wrap );
            } );
            var box = el( 'div', 'expwf-field' ), cb = el( 'input', '' ), lab = el( 'label', 'expwf-check' );
            cb.setAttribute( 'type', 'checkbox' );
            cb.setAttribute( 'value', 'share_notes' );
            labelFor( lab, cb );
            cb.checked = head.share_notes === true;
            cb.addEventListener( 'change', function () { head.share_notes = cb.checked; touch(); } );
            lab.appendChild( cb );
            lab.appendChild( el( 'span', '', ' ' + t( 'field_share_notes' ) ) );
            box.appendChild( lab );
            panel.appendChild( box );
            var groupField = el( 'div', 'expwf-field' ), groupLabel = el( 'span', 'expwf-field-label', t( 'field_state_group' ) ), groupInput = stateGroupChoices( head.state_group ? String( head.state_group ) : '' );
            labelGroup( groupLabel, groupInput );
            groupField.appendChild( groupLabel );
            groupField.appendChild( groupInput );
            panel.appendChild( groupField );
        }

        var panelSerial = 0;

        /* An older version is shown, not edited: every control of the panel is disabled. */
        function lockPanel() {
            var walk = function ( node ) {
                if ( node.tag === 'input' || node.tag === 'textarea' || node.tag === 'button' || node.tagName === 'INPUT' || node.tagName === 'TEXTAREA' || node.tagName === 'BUTTON' ) {
                    node.disabled = true;
                    node.setAttribute( 'disabled', 'disabled' );
                }
                Array.prototype.forEach.call( node.children || [], walk );
            };
            if ( conf.readOnly && panel ) { walk( panel ); }
        }

        /* The panel's controls in order, each with a key: field, tag, type, value of a choice, text of a button. */
        function panelControls( node, fieldName, out ) {
            var tag = String( node.tagName || node.tag || '' ).toLowerCase(), own = typeof node.getAttribute === 'function' ? node.getAttribute( 'data-expwf-field' ) : null, type;
            if ( own !== null && own !== undefined ) { fieldName = own; }
            if ( tag === 'input' || tag === 'textarea' || tag === 'button' ) {
                type = String( node.getAttribute( 'type' ) || '' );
                out.push( { el: node, key: [ fieldName, tag, type, type === 'radio' || type === 'checkbox' ? String( node.getAttribute( 'value' ) ) : '', tag === 'button' ? String( node.textContent ) : '' ].join( '|' ) } );
            }
            Array.prototype.forEach.call( node.children || [], function ( c ) { panelControls( c, fieldName, out ); } );
            return out;
        }

        /* A redraw keeps the focus on the same control: same key nearest to the old place, else the same place.
           D:fix-workflow-editor-usability/5 */
        function renderPanel() {
            markSelection();
            var active = doc.activeElement, before = active && panel ? panelControls( panel, '', [] ) : [], at = -1, key = null, after, best = null;
            before.forEach( function ( c, i ) { if ( c.el === active ) { at = i; key = c.key; } } );
            renderPanelNow();
            if ( at < 0 ) { return; }
            after = panelControls( panel, '', [] );
            after.forEach( function ( c, i ) {
                if ( c.key === key && ( best === null || Math.abs( i - at ) < Math.abs( best - at ) ) ) { best = i; }
            } );
            if ( best === null && after.length ) { best = Math.min( at, after.length - 1 ); }
            if ( best !== null ) { giveFocus( after[best].el ); }
        }

        function renderPanelNow() {
            var target, fields, title, titleIcon;
            if ( !panel ) { return; }
            while ( panel.firstChild ) { panel.removeChild( panel.firstChild ); }
            if ( selected === null || !model[selected] ) {
                panel.appendChild( el( 'p', 'expwf-panel-empty', t( 'panel_empty' ) ) );
                renderHeadPanel();
                lockPanel();
                return;
            }
            panelSerial++;
            if ( selectedTr !== null && model[selected].transitions[selectedTr] ) {
                target = model[selected].transitions[selectedTr];
                fields = convert.panelFields( { type: 'transition', transition: target }, panelContext() );
                title = t( 'panel_transition' );
                titleIcon = 'signpost-split';
            } else {
                selectedTr = null;
                target = model[selected];
                fields = convert.panelFields( { type: 'stage', stage: target }, panelContext() );
                title = t( 'panel_stage' );
                titleIcon = 'collection';
            }
            panel.appendChild( withIcon( 'h2', 'expwf-panel-title', title, titleIcon ) );
            fields.forEach( function ( f ) {
                var w = panel.appendChild( field( target, f, panelSerial ) );
                w.setAttribute( 'data-expwf-field', f.name );
            } );
            if ( target === model[selected] ) {
                var line = el( 'p', 'expwf-state-line' );
                line.appendChild( el( 'span', 'expwf-field-label', t( 'field_object_state' ) + ': ' ) );
                line.appendChild( el( 'span', '', stateLine( target.id ) ) );
                panel.appendChild( line );
            }
            lockPanel();
        }

        function selectTransition( id, index ) {
            selected = String( id );
            selectedTr = index;
            renderPanel();
        }

        /* The canvas marks what the editor has selected; it is called with every panel redraw. D:migrate-workflow-canvas-to-x6/8 */
        function markSelection() {
            if ( !cv ) { return; }
            if ( selected === null || !model[selected] ) { cv.unselect(); return; }
            if ( selectedTr !== null && model[selected].transitions[selectedTr] ) { cv.selectEdge( selected, selectedTr ); return; }
            cv.selectStage( selected );
        }

        /* Moves the view onto the box of a stage. */
        function revealNode( id ) {
            if ( !cv || !model[id] ) { return false; }
            cv.reveal( id );
            return true;
        }

        function addStage() {
            var stage = newStage( takenIds( 'stage' ) ), taken = [], pos, id, positions = cv.positions(), zoom = cv.zoom() || 1;
            Object.keys( positions ).forEach( function ( k ) { taken.push( { x: positions[k][0], y: positions[k][1] } ); } );
            /* The canvas does not tell the visible area: search from the origin, then reveal the new box. */
            pos = freeCell( taken, { x: 0, y: 0, width: ( canvas.clientWidth || 980 ) / zoom, height: ( canvas.clientHeight || 480 ) / zoom } );
            id = nextKey();
            model[id] = stage;
            cv.addStage( id, makeHolder( id ), pos.x, pos.y, 0 );
            autoIds.add( stage );
            touch();
            render( id );
            revealNode( id );
            return id;
        }

        /* Keys stay the editor's own numbers; a new stage takes the next free one. D:migrate-workflow-canvas-to-x6/4 */
        function nextKey() {
            var n = 0;
            Object.keys( model ).forEach( function ( k ) { n = Math.max( n, Number( k ) ); } );
            return String( n + 1 );
        }

        function addTransition( by ) {
            var tr;
            if ( selected === null || !model[selected] ) {
                say( t( 'select_stage_first' ) );
                return null;
            }
            tr = newTransition( by, model[selected].id, takenIds( 'transition' ) );
            autoIds.add( tr );
            model[selected].transitions.push( tr );
            cv.setPorts( selected, model[selected].transitions.length );
            sync( selected );
            render( selected );
            refreshLabels();
            selectTransition( selected, model[selected].transitions.length - 1 );
            say( t( 'connect_hint' ).replace( '%s', tr.id ) );
            return tr;
        }

        /* Edge labels are the canvas's: it places them at the middle of each edge. D:migrate-workflow-canvas-to-x6/13 */
        function refreshLabels() {
            if ( !cv ) { return; }
            Object.keys( model ).forEach( function ( id ) {
                model[id].transitions.forEach( function ( tr, i ) { cv.setEdgeLabel( id, i, tr.name || tr.id, tr.by ); } );
            } );
        }

        /* The legend names the seven arrow colours; it is absent from pages without the element. */
        function renderLegend() {
            var host = doc.getElementById( 'expwf-legend' );
            if ( !host ) { return; }
            while ( host.firstChild ) { host.removeChild( host.firstChild ); }
            [ 'person', 'job', 'timer', 'state', 'condition', 'callback', 'join' ].forEach( function ( by ) {
                var item = el( 'span', 'expwf-legend-item expwf-by-' + by );
                if ( by === 'state' ) { item.appendChild( el( 'span', 'a4-icon a4-bi-flag' ) ); }
                if ( by === 'condition' ) { item.appendChild( el( 'span', 'a4-icon a4-bi-check2-square' ) ); }
                item.appendChild( el( 'span', 'expwf-legend-swatch' ) );
                item.appendChild( el( 'span', 'expwf-legend-text', byLabel( by ) ) );
                host.appendChild( item );
            } );
        }

        /* restore: an undo or redo step; the saved baseline and the undo stack stay as they are. */
        function loadDefinition( definition, restore ) {
            var graph = convert.toGraph( definition );
            loading = true;
            head = { identifier: definition.identifier, name: definition.name, start: definition.start, state_group: definition.state_group, share_notes: definition.share_notes };
            clearMarks();
            cv.clear();
            Object.keys( model ).forEach( function ( id ) { delete model[id]; } );
            Object.keys( holders ).forEach( function ( id ) { delete holders[id]; } );
            selected = null;
            selectedTr = null;
            autoIds = typeof WeakSet === 'function' ? new WeakSet() : autoIds;
            graph.nodes.forEach( function ( n ) {
                model[n.key] = clone( n.stage );
                cv.addStage( n.key, makeHolder( n.key ), n.x, n.y, n.stage.transitions.length );
                render( n.key );
            } );
            graph.edges.forEach( function ( e ) { cv.connect( e.from, e.index, e.to ); } );
            refreshLabels();
            renderPanel();
            loading = false;
            if ( restore ) { return; }
            takeSnapshot();
            undoStack = [ snapshot ];
            undoAt = 0;
            updateHistoryButtons();
            savedVersion = conf.status === 'draft' && conf.version ? Number( conf.version ) : null;
            if ( publishBtn ) { updateButtons(); }
        }

        /* The model is the truth for stage data; the canvas supplies positions and connections. D:migrate-workflow-canvas-to-x6/12 */
        function currentDefinition() {
            var positions = cv.positions(), nodes = [], edges = [];
            Object.keys( model ).forEach( function ( key ) {
                var at = positions[key] || [ 0, 0 ];
                nodes.push( { key: key, stage: clone( model[key] ), x: at[0], y: at[1] } );
                model[key].transitions.forEach( function ( tr, index ) {
                    var to = cv.targetOf( key, index );
                    if ( to !== null && to !== undefined ) { edges.push( { from: key, index: index, to: String( to ) } ); }
                } );
            } );
            return convert.fromGraph( nodes, edges, clone( head ) );
        }

        function nodeIdsByStage() {
            var out = {};
            Object.keys( model ).forEach( function ( id ) { out[model[id].id] = id; } );
            return out;
        }

        /* connect() replaces an edge, so its marks (finding, selection) are put on again. D:migrate-workflow-canvas-to-x6/8 */
        function remark() {
            marked.forEach( function ( m ) {
                if ( m.edge === undefined ) { cv.markStage( m.key, 'expwf-has-finding', true ); } else { cv.markEdge( m.key, m.edge, 'expwf-has-finding', true ); }
            } );
            markSelection();
        }

        /* A mark is a class on the stage or edge; a stage also gets the finding text as its title. */
        function clearMarks() {
            marked.forEach( function ( m ) {
                if ( m.edge === undefined ) {
                    cv.markStage( m.key, 'expwf-has-finding', false );
                    if ( holders[m.key] ) { holders[m.key].removeAttribute( 'title' ); }
                } else {
                    cv.markEdge( m.key, m.edge, 'expwf-has-finding', false );
                }
            } );
            marked = [];
        }

        function markStage( key, texts ) {
            if ( !model[key] ) { return; }
            cv.markStage( key, 'expwf-has-finding', true );
            if ( holders[key] ) { holders[key].setAttribute( 'title', texts.join( '\n' ) ); }
            marked.push( { key: key } );
        }

        function markEdge( key, index, texts ) {
            cv.markEdge( key, index, 'expwf-has-finding', true );
            marked.push( { key: key, edge: index } );
        }

        /* Moves the view to an element; a page without the method stays where it is. */
        function reveal( e ) {
            if ( e && typeof e.scrollIntoView === 'function' ) { e.scrollIntoView( { block: 'center', inline: 'center' } ); }
        }

        /* Choosing a finding selects its stage or transition, and shows it. */
        function selectFinding( nodeId, edgeKey ) {
            if ( edgeKey ) {
                selectTransition( edgeKey.split( ':' )[0], Number( edgeKey.split( ':' )[1] ) - 1 );
                revealNode( edgeKey.split( ':' )[0] );
            } else {
                selected = String( nodeId );
                selectedTr = null;
                renderPanel();
                revealNode( String( nodeId ) );
            }
        }

        /* Every finding is one row of the same form: the place (stage, transition or the workflow itself) and the text; a
           click shows that place, the workflow panel for a finding about the definition. */
        function findingItem( text, nodeId, edgeKey ) {
            var li = el( 'li', 'expwf-finding' ), btn, name = t( 'panel_definition' );
            if ( nodeId !== null && model[nodeId] ) { name = model[nodeId].name || model[nodeId].id; }
            if ( edgeKey ) {
                var owner = model[edgeKey.split( ':' )[0]], tr = owner && owner.transitions[Number( edgeKey.split( ':' )[1] ) - 1];
                name = tr ? ( tr.name || tr.id ) : '';
            }
            btn = el( 'button', 'expwf-finding-link' );
            btn.setAttribute( 'type', 'button' );
            if ( name ) { btn.appendChild( el( 'span', 'expwf-finding-place', name ) ); }
            btn.appendChild( el( 'span', 'expwf-finding-text', text ) );
            btn.addEventListener( 'click', function () {
                if ( nodeId === null && !edgeKey ) { unselect(); renderPanel(); reveal( panel ); return; }
                selectFinding( nodeId, edgeKey );
            } );
            li.appendChild( btn );
            return li;
        }

        function renderFindings( findings, perFinding ) {
            var list;
            if ( !findingsHost ) { return; }
            while ( findingsHost.firstChild ) { findingsHost.removeChild( findingsHost.firstChild ); }
            if ( !findings.length ) { return; }
            findingsHost.appendChild( withIcon( 'h2', 'expwf-findings-title', t( 'findings_title' ), 'exclamation-triangle' ) );
            list = el( 'ul', 'expwf-findings-list' );
            findings.forEach( function ( f, i ) {
                var one = perFinding[i], nodeKeys = Object.keys( one.nodes ), edgeKeys = Object.keys( one.edges );
                list.appendChild( findingItem( f.text !== undefined ? f.text : ( f.key !== undefined ? f.key : '' ), nodeKeys.length ? nodeKeys[0] : null, edgeKeys.length ? edgeKeys[0] : null ) );
            } );
            findingsHost.appendChild( list );
        }

        function showResult( res, definition, okText ) {
            var findings = res.findings || [], ids = nodeIdsByStage(), targets = convert.findingTargets( findings, ids, definition ), lines = [], perFinding;
            perFinding = findings.map( function ( f ) { return convert.findingTargets( [ f ], ids, definition ); } );
            clearMarks();
            Object.keys( targets.nodes ).forEach( function ( id ) { markStage( id, targets.nodes[id] ); } );
            Object.keys( targets.edges ).forEach( function ( key ) {
                markEdge( key.split( ':' )[0], Number( key.split( ':' )[1] ) - 1, targets.edges[key] );
            } );
            renderFindings( findings, perFinding );
            if ( res.error ) { lines.push( res.error ); }
            if ( findings.length ) { lines.push( t( 'findings_count' ).replace( '%d', String( findings.length ) ) ); }
            lastLines = lines;
            say( lines.length ? lines.join( ' ' ) : ( okText || '' ) );
        }

        /* One of Validate, Save, Publish at a time: the three wait for the answer. D:fix-workflow-editor-usability/3 */
        var busy = false, validateBtn = null;

        function exclusive( run ) {
            var settle = function () {
                busy = false;
                if ( validateBtn ) { validateBtn.disabled = false; }
                if ( publishBtn ) { updateButtons(); }
            };
            if ( busy ) { return Promise.resolve( null ); }
            busy = true;
            [ validateBtn, saveBtn, publishBtn ].forEach( function ( b ) { if ( b ) { b.disabled = true; } } );
            try {
                return Promise.resolve( run() ).then( function ( r ) { settle(); return r; }, function ( e ) { settle(); throw e; } );
            } catch ( e ) {
                settle();
                throw e;
            }
        }

        function updateButtons() {
            setButtonText( saveBtn, t( 'save_as' ).replace( '%d', String( nextVersion ) ) );
            if ( busy ) { saveBtn.disabled = true; publishBtn.disabled = true; return; }
            var dirty = isDirty();
            /* The saved version is already the published one: nothing to publish until the next save. */
            publishBtn.disabled = savedVersion === null || dirty || Number( conf.published ) === savedVersion;
            /* An existing workflow with no change has nothing to save; a new one can always be saved. */
            saveBtn.disabled = !!conf.identifier && !dirty;
        }

        function answer( request, definition, okText, done ) {
            return request.then( function ( res ) {
                showResult( res, definition, res.ok ? okText : '' );
                if ( done ) { done( res ); }
                return res;
            } );
        }

        function validate() {
            return exclusive( function () {
                var def = currentDefinition();
                return answer( options.api.post( 'validate', { definition: def } ), def, t( 'validate_ok' ) );
            } );
        }

        function save() {
            if ( conf.readOnly ) { return Promise.resolve( null ); }
            return exclusive( saveNow );
        }

        function saveNow() {
            var def = currentDefinition(), posted = JSON.stringify( def );
            return answer( options.api.post( 'save', { definition: def } ), def, t( 'validate_ok' ), function ( res ) {
                if ( res.ok && res.version !== undefined ) {
                    /* Saved ids stay as they are from now on. */
                    autoIds = typeof WeakSet === 'function' ? new WeakSet() : autoIds;
                    savedVersion = Number( res.version );
                    nextVersion = savedVersion + 1;
                    /* The saved state is what Discard restores. */
                    conf.identifier = res.identifier || def.identifier;
                    head.identifier = conf.identifier;
                    conf.definition = def;
                    conf.definition.identifier = conf.identifier;
                    conf.version = savedVersion;
                    conf.status = 'draft';
                    conf.versions = [ { version: savedVersion, status: 'draft', modified: Math.floor( Date.now() / 1000 ), creator: String( res.creator || '' ) } ].concat( ( conf.versions || [] ).filter( function ( v ) { return Number( v.version ) !== savedVersion; } ) );
                    conf.versionsTotal = Math.max( Number( conf.versionsTotal ) || 0, conf.versions.length );
                    renderHeader();
                    renderVersions();
                    /* The snapshot is what was sent, so an edit made while the request was in flight stays dirty. */
                    snapshot = JSON.stringify( Object.assign( { identifier: null }, JSON.parse( posted ), { identifier: conf.identifier } ) );
                    say( [ t( 'saved' ).replace( '%d', String( savedVersion ) ) ].concat( lastLines ).join( ' ' ) );
                    updateButtons();
                }
            } );
        }

        function publish() {
            if ( conf.readOnly || savedVersion === null || isDirty() ) { return Promise.resolve( null ); }
            return exclusive( publishNow );
        }

        function publishNow() {
            return answer( options.api.post( 'publish', { identifier: conf.identifier, version: savedVersion } ), currentDefinition(), t( 'published' ).replace( '%d', String( savedVersion ) ),
                function ( res ) {
                    if ( !res.ok ) { return; }
                    conf.status = 'published';
                    conf.published = savedVersion;
                    ( conf.versions || [] ).forEach( function ( v ) {
                        if ( Number( v.version ) === savedVersion ) { v.status = 'published'; } else if ( v.status === 'published' ) { v.status = 'archived'; }
                    } );
                    renderHeader();
                    renderVersions();
                    updateButtons();
                } );
        }

        /* In-page confirmations: named by the question, Escape keeps, the focus starts on the keeping button (the first
           one destroys) and goes back to the control that opened it. D:fix-workflow-editor-usability/5 */
        function focusedControl() {
            return doc.activeElement || null;
        }

        function giveFocus( e ) {
            if ( e && typeof e.focus === 'function' && e.isConnected !== false ) { e.focus(); }
        }

        function makeDialog( text, yes, no, close ) {
            var d = el( 'div', 'expwf-dialog' ), q = el( 'p', 'expwf-dialog-text', text ), id = 'expwf-dialog-' + ( ++controlSerial );
            d.setAttribute( 'role', 'alertdialog' );
            q.setAttribute( 'id', id );
            d.setAttribute( 'aria-labelledby', id );
            d.appendChild( q );
            d.appendChild( yes );
            d.appendChild( no );
            d.addEventListener( 'keydown', function ( e ) {
                if ( e.key !== 'Escape' ) { return; }
                if ( e.preventDefault ) { e.preventDefault(); }
                if ( e.stopPropagation ) { e.stopPropagation(); }
                close();
            } );
            return d;
        }

        var dialogOpener = null;

        /* quiet: replaced by another dialog, the focus stays where it is. */
        function closeDialog( quiet ) {
            var back = dialogOpener;
            if ( dialog && dialog.parentNode ) { dialog.parentNode.removeChild( dialog ); }
            dialog = null;
            dialogOpener = null;
            if ( quiet !== true ) { giveFocus( back ); }
        }

        function openToolbarDialog( text, yes, no, onYes ) {
            var opener = focusedControl();
            closeDialog( true );
            dialog = makeDialog( text, yes, no, function () { closeDialog(); } );
            dialogOpener = opener;
            yes.addEventListener( 'click', function () { closeDialog(); onYes(); } );
            no.addEventListener( 'click', function () { closeDialog(); } );
            toolbar.appendChild( dialog );
            giveFocus( no );
        }

        function discardDialog() {
            openToolbarDialog( t( 'discard_confirm' ), button( 'a4-btn a4-btn-danger', t( 'discard_yes' ), 'arrow-counterclockwise' ), button( 'a4-btn', t( 'discard_no' ), 'pencil' ),
                /* Discard also resets the finding count and list; undo keeps the count. D:fix-workflow-browser-findings/2 */
                function () { loadDefinition( conf.definition ); renderFindings( [], [] ); lastLines = []; say( '' ); } );
        }

        /* A stage goes only after a confirmation; the canvas drops its connections. D:fix-workflow-editor-usability/2 */
        function confirmRemoveStage( id ) {
            var stage = model[id];
            if ( !stage || !toolbar ) { return; }
            openToolbarDialog( t( 'stage_delete_confirm' ).replace( '%s', function () { return stage.name || stage.id; } ),
                button( 'a4-btn a4-btn-danger', t( 'stage_delete_yes' ), 'trash' ), button( 'a4-btn', t( 'stage_delete_no' ), 'x-lg' ),
                function () { removeStage( id ); } );
        }

        /* A long press (or right click) on a box or an arrow opens a small in-page menu; Escape closes it and the focus
           returns. Removing an arrow is a normal change, so Undo restores it. D:migrate-workflow-canvas-to-x6/9 */
        function longPressMenu( what ) {
            var stage = what && ( what.stage !== undefined ? what.stage : ( what.transition ? what.transition.stage : undefined ) ), tr = what && what.transition, key, i, name;
            if ( conf.readOnly || !toolbar || stage === undefined || !model[String( stage )] ) { return; }
            key = String( stage );
            name = model[key].name || model[key].id;
            if ( tr ) {
                i = tr.index;
                if ( !model[key].transitions[i] ) { return; }
                openToolbarDialog( name, button( 'a4-btn a4-btn-danger', t( 'remove_transition' ), 'trash' ), button( 'a4-btn', t( 'stage_delete_no' ), 'x-lg' ),
                    function () { removeTransition( key, i ); } );
            } else {
                openToolbarDialog( name, button( 'a4-btn a4-btn-danger', t( 'remove_stage' ), 'trash' ), button( 'a4-btn', t( 'stage_delete_no' ), 'x-lg' ),
                    function () { confirmRemoveStage( key ); } );
            }
        }

        function removeStage( id ) {
            if ( !model[id] ) { return; }
            cv.removeStage( id );
            delete model[id];
            delete holders[id];
            if ( selected === String( id ) ) {
                selected = null;
                selectedTr = null;
                renderPanel();
            }
            touch();
            refreshLabels();
            remark();
        }

        /* Selects a stage as a click on its box does. */
        function selectNode( id ) {
            selected = String( id );
            selectedTr = null;
            renderPanel();
        }

        /* +, - and 0 on the focused canvas zoom in, out and fit. D:migrate-workflow-canvas-to-x6/11 */
        function zoomKey( e ) {
            if ( e.ctrlKey || e.metaKey || e.altKey ) { return false; }
            if ( e.key === '+' || e.key === '=' ) { cv.zoomBy( ZOOM_STEP ); } else if ( e.key === '-' ) { cv.zoomBy( 1 / ZOOM_STEP ); } else if ( e.key === '0' ) { fitToWindow(); } else { return false; }
            e.preventDefault();
            return true;
        }

        /* Enter selects a focused box; Delete removes a selected transition at once and a stage after a confirmation.
           Registered in the capture phase before the graph exists, and no other Delete handler is loaded.
           D:fix-workflow-editor-usability/2, D:migrate-workflow-canvas-to-x6/11 */
        function onCanvasKey( e ) {
            var target = e.target, tag = target && target.tagName ? String( target.tagName ).toLowerCase() : '', stageKey;
            var nodeKey = target && typeof target.getAttribute === 'function' ? target.getAttribute( 'data-expwf-node' ) : null;
            if ( tag === 'input' || tag === 'textarea' || ( target && target.isContentEditable ) ) { return; }
            if ( ( e.key === 'Enter' || e.key === ' ' ) && nodeKey !== null && model[nodeKey] ) {
                e.preventDefault();
                selectNode( nodeKey );
                return;
            }
            if ( zoomKey( e ) ) { return; }
            if ( e.key !== 'Delete' && !( e.key === 'Backspace' && e.metaKey ) ) { return; }
            if ( conf.readOnly ) { return; }
            stageKey = nodeKey !== null && model[nodeKey] ? nodeKey : ( selected !== null && model[selected] ? selected : null );
            if ( stageKey === null ) { return; }
            e.preventDefault();
            if ( typeof e.stopImmediatePropagation === 'function' ) { e.stopImmediatePropagation(); } else if ( e.stopPropagation ) { e.stopPropagation(); }
            if ( stageKey === selected && selectedTr !== null ) { removeTransition( selected, selectedTr ); return; }
            confirmRemoveStage( stageKey );
        }

        /* Back to the workflow panel: no stage or transition selected. */
        function unselect() {
            cv.unselect();
            if ( selected === null && selectedTr === null ) { return; }
            selected = null;
            selectedTr = null;
            renderPanel();
        }

        /* Remove the selected transition at once, the selected stage after a confirmation. */
        function deleteSelected() {
            if ( selected === null || !model[selected] ) { return; }
            if ( selectedTr !== null ) { removeTransition( selected, selectedTr ); return; }
            confirmRemoveStage( selected );
        }

        /* On load the drawing is fitted into the canvas (never enlarged); a canvas without a size (not laid out) is left
           alone. D:migrate-workflow-canvas-to-x6/3 */
        function fitOnLoad() {
            if ( !Object.keys( model ).length || !canvas.clientWidth || !canvas.clientHeight ) { return false; }
            cv.fit();
            return true;
        }

        function fitToWindow() {
            if ( Object.keys( model ).length ) { cv.fit(); }
        }

        /* Edit actions first, then the view tools (zoom, fit) as icon buttons at the end of the row. */
        function buildToolbar() {
            var view, defs;
            if ( !toolbar ) { return; }
            view = [ [ button( 'a4-btn expwf-tool-view', t( 'zoom_in' ), 'plus-lg', true ), function () { cv.zoomBy( ZOOM_STEP ); } ],
                     [ button( 'a4-btn', t( 'zoom_out' ), 'dash', true ), function () { cv.zoomBy( 1 / ZOOM_STEP ); } ],
                     [ button( 'a4-btn', t( 'zoom_fit' ), 'arrows-move', true ), fitToWindow ] ];
            validateBtn = button( 'a4-btn', t( 'validate' ), 'check2-square' );
            undoBtn = button( 'a4-btn', t( 'undo' ), 'arrow-counterclockwise', true );
            redoBtn = button( 'a4-btn', t( 'redo' ), 'arrow-clockwise', true );
            if ( conf.readOnly ) {
                defs = [ [ validateBtn, validate ], [ undoBtn, undo ], [ redoBtn, redo ] ].concat( view );
            } else {
                saveBtn = button( 'a4-btn a4-btn-primary', '', 'check-lg' );
                publishBtn = button( 'a4-btn', t( 'publish' ), 'upload' );
                /* Delete stands with the edit actions: after the view buttons it wrapped alone onto a line of its own. */
                defs = [ [ validateBtn, validate ], [ saveBtn, save ], [ publishBtn, publish ],
                         [ button( 'a4-btn', t( 'discard' ), 'x-lg' ), discardDialog ], [ undoBtn, undo ], [ redoBtn, redo ],
                         [ button( 'a4-btn', t( 'delete_selected' ), 'trash', true ), deleteSelected ] ].concat( view );
            }
            /* The view buttons wrap as one group: one by one, Fit to window fell alone onto the next line at 820 px. */
            var group = el( 'span', 'expwf-tool-group' );
            defs.forEach( function ( d ) {
                d[0].addEventListener( 'click', d[1] );
                ( view.indexOf( d ) >= 0 ? group : toolbar ).appendChild( d[0] );
            } );
            toolbar.appendChild( group );
            updateHistoryButtons();
            if ( !conf.readOnly ) { updateButtons(); }
        }

        /* Test panel: stateless on the server, each click posts the whole path with the current editor state. D:add-workflow-outward-action-safeguards/7 */
        var testHost = null, testBody = null, testInput = null, testPath = [], testResult = null;

        function testLine( list, text ) {
            list.appendChild( el( 'li', null, text ) );
        }

        /* A test choice by its name: a job outcome, or the transition's name (its id when it has none). */
        function choiceName( def, value ) {
            var map = { done: t( 'on_done' ), failed: t( 'on_failed' ) }, tr = ( def.transitions || [] ).filter( function ( x ) { return x.id === value; } )[0];
            if ( map[value] !== undefined ) { return map[value]; }
            return tr && tr.name ? tr.name : String( value );
        }

        /* The result words of the test run as translated texts; an unknown one stays as sent. D:fix-workflow-editor-usability/7 */
        function testResultText( result ) {
            var map = { 'recorded, not executed': t( 'test_result_recorded' ), 'delivered to tester': t( 'test_result_tester' ), 'preview, not sent': t( 'test_result_preview' ) };
            return Object.prototype.hasOwnProperty.call( map, result ) ? map[result] : String( result );
        }

        function testErrorText( error ) {
            var map = { unknown_transition: t( 'test_error_unknown_transition' ), unknown_stage: t( 'test_error_unknown_stage' ) };
            return Object.prototype.hasOwnProperty.call( map, error ) ? map[error] : String( error );
        }

        function renderTest() {
            var def, stage, choices, list;
            if ( !testHost ) { return; }
            def = currentDefinition();
            stage = testResult ? testResult.stage : def.start;
            choices = testChoices( def, stage );
            while ( testBody.firstChild ) { testBody.removeChild( testBody.firstChild ); }
            testBody.appendChild( el( 'p', 'expwf-test-stage', t( 'test_stage' ).replace( '%s', stageName( String( stage ) ) ) ) );
            if ( !choices.length ) { testBody.appendChild( el( 'p', 'expwf-field-hint', t( 'test_no_choice' ) ) ); }
            choices.forEach( function ( value ) {
                var b = button( 'a4-btn', choiceName( def, value ), 'chevron-right' );
                b.setAttribute( 'type', 'button' );
                b.addEventListener( 'click', function () { runTest( testPath.concat( [ value ] ) ); } );
                testBody.appendChild( b );
            } );
            var reset = button( 'a4-btn', t( 'test_reset' ), 'arrow-counterclockwise' );
            reset.setAttribute( 'type', 'button' );
            reset.addEventListener( 'click', function () { testPath = []; testResult = null; renderTest(); say( '' ); } );
            testBody.appendChild( reset );
            list = el( 'ul', 'expwf-plain expwf-test-steps' );
            if ( !testResult || !testResult.steps.length ) { testLine( list, t( 'test_no_steps' ) ); }
            ( testResult ? testResult.steps : [] ).forEach( function ( step ) {
                var li = el( 'li', 'expwf-test-step', choiceName( def, step.transition ) + ': ' + stageName( String( step.from ) ) + ' \u2192 ' + stageName( String( step.to ) ) ), sub = el( 'ul', 'expwf-plain expwf-test-sub' );
                ( step.actions || [] ).forEach( function ( a ) {
                    var def = actionDef( a.action );
                    testLine( sub, ( def && def.label ? def.label : String( a.action ) ) + ': ' + testResultText( a.result ) + ( a.recipients ? ' (' + a.recipients.join( ', ' ) + ')' : '' ) );
                } );
                ( step.timers || [] ).forEach( function ( tm ) {
                    testLine( sub, t( 'test_timer' ).replace( '%1', function () { return choiceName( def, tm.transition ); } ).replace( '%2', formatDue( tm.due, doc.documentElement && doc.documentElement.lang ) ) );
                } );
                li.appendChild( sub );
                list.appendChild( li );
            } );
            if ( testResult && testResult.error ) { testLine( list, t( 'test_error' ).replace( '%s', function () { return testErrorText( testResult.error ); } ) ); }
            testBody.appendChild( list );
        }

        /* Only the answer to the latest test request is shown. D:fix-workflow-editor-usability/3 */
        var testSeq = 0;

        function runTest( path ) {
            var mine;
            if ( !String( testInput.value ).trim() ) { say( t( 'test_need_node' ) ); return Promise.resolve( null ); }
            mine = ++testSeq;
            return options.api.post( 'testRun', { definition: currentDefinition(), object: String( testInput.value ).trim(), path: path } ).then( function ( res ) {
                if ( mine !== testSeq ) { return res; }
                if ( !res.ok || !res.result ) { say( res.error || '' ); return res; }
                testResult = res.result;
                if ( !res.result.error ) { testPath = path; }
                say( '' );
                renderTest();
                return res;
            } );
        }

        /* Content for the test run: ezjscore's content search (the one the relation fields use); a hit fills the node ID. */
        function searchContent( text, results, onPick ) {
            while ( results.firstChild ) { results.removeChild( results.firstChild ); }
            if ( !String( text ).trim() || !options.api || typeof options.api.call !== 'function' ) { return Promise.resolve( null ); }
            return options.api.call( 'ezjsc::search', { SearchStr: String( text ).trim(), SearchLimit: 8 } ).then( function ( res ) {
                var hits = res && Array.isArray( res.SearchResult ) ? res.SearchResult : [], seen = {};
                if ( res && res.ok === false ) { say( res.error || '' ); return res; }
                if ( !hits.length ) { results.appendChild( el( 'li', 'expwf-test-none', t( 'test_search_none' ) ) ); }
                hits.forEach( function ( h ) {
                    var node = String( h.main_node_id || h.node_id || '' ), li = el( 'li' ), b;
                    /* The search answers once per translation; one row per node. */
                    if ( !node || seen[node] ) { return; }
                    seen[node] = true;
                    b = button( 'a4-btn a4-btn-small a4-btn-ghost expwf-test-hit', t( 'test_result' ).replace( '%1', decodeEntities( h.name || '' ) ).replace( '%2', decodeEntities( h.class_name || h.class_identifier || '' ) ).replace( '%3', node ), 'file-earmark' );
                    b.addEventListener( 'click', function () {
                        if ( onPick ) { onPick( node ); return; }
                        testInput.value = node;
                        testPath = [];
                        testResult = null;
                        renderTest();
                        testInput.focus();
                    } );
                    li.appendChild( b );
                    results.appendChild( li );
                } );
                return res;
            } );
        }

        function buildTest() {
            var nodeField, searchField, label, search, go, results;
            if ( !testHost ) { return; }
            testHost.appendChild( withIcon( 'h2', 'expwf-test-title', t( 'test_title' ), 'play-fill' ) );
            nodeField = el( 'div', 'expwf-field' );
            label = el( 'label', 'expwf-field-label', t( 'test_node' ) );
            testInput = el( 'input', 'a4-input expwf-input expwf-test-node' );
            testInput.setAttribute( 'type', 'text' );
            testInput.setAttribute( 'inputmode', 'numeric' );
            nodeField.appendChild( labelFor( label, testInput ) );
            nodeField.appendChild( testInput );
            nodeField.appendChild( hint( t( 'test_node_hint' ), testInput ) );
            testHost.appendChild( nodeField );
            searchField = el( 'div', 'expwf-field expwf-test-search' );
            search = el( 'input', 'a4-input expwf-input' );
            search.setAttribute( 'type', 'search' );
            searchField.appendChild( labelFor( el( 'label', 'expwf-field-label', t( 'test_search' ) ), search ) );
            go = button( 'a4-btn', t( 'test_search_button' ), 'search' );
            results = el( 'ul', 'expwf-plain expwf-test-hits' );
            go.addEventListener( 'click', function () { searchContent( search.value, results ); } );
            search.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' ) { e.preventDefault(); searchContent( search.value, results ); } } );
            var row = el( 'div', 'expwf-test-search-row' );
            row.appendChild( search );
            row.appendChild( go );
            searchField.appendChild( row );
            searchField.appendChild( results );
            testHost.appendChild( searchField );
            testBody = el( 'div', 'expwf-test-body' );
            testHost.appendChild( testBody );
            renderTest();
        }

        /* Header: name, bound class and subtree chips, the edited version and instances still on an older one. */
        var headerHost = null;

        function statusText( status ) {
            var map = { draft: t( 'header_status_draft' ), published: t( 'header_status_published' ), archived: t( 'header_status_archived' ) };
            return map[status] || status;
        }

        function versionText( version ) {
            return t( 'version_short' ).replace( '%s', String( version ) );
        }

        function renderHeader() {
            var line, parts = [], seen = {};
            if ( !headerHost ) { return; }
            while ( headerHost.firstChild ) { headerHost.removeChild( headerHost.firstChild ); }
            headerHost.appendChild( el( 'strong', 'expwf-header-name', head.name || conf.identifier || '' ) );
            if ( conf.version ) { headerHost.appendChild( el( 'span', 'expwf-chip', versionText( conf.version ) + ( conf.status ? ' · ' + statusText( conf.status ) : '' ) ) ); }
            ( conf.bindings || [] ).forEach( function ( b ) {
                var cls = b['class'] && b['class'] !== '*' ? t( 'header_class' ).replace( '%s', b['class'] ) : t( 'binding_any' );
                [ cls, b.subtree && String( b.subtree ) !== '0' ? t( 'header_subtree' ).replace( '%s', String( b.subtree ) ) : '' ].forEach( function ( text ) {
                    if ( text && !seen[text] ) { seen[text] = true; headerHost.appendChild( el( 'span', 'expwf-chip', text ) ); }
                } );
            } );
            if ( conf.readOnly ) { parts.push( t( 'version_readonly' ).replace( '%1', String( conf.version ) ).replace( '%2', statusText( conf.status ) ) ); }
            /* The chip already says "vN · Published" when the open version is the published one. */
            if ( conf.published && !( Number( conf.version ) === Number( conf.published ) && conf.status === 'published' ) ) {
                parts.push( t( 'header_published' ).replace( '%s', String( conf.published ) ) );
            }
            Object.keys( conf.running || {} ).sort( function ( a, b ) { return Number( a ) - Number( b ); } ).forEach( function ( v ) {
                if ( Number( conf.running[v] ) > 0 && Number( v ) !== Number( conf.published ) ) {
                    parts.push( t( 'header_running' ).replace( '%1', String( conf.running[v] ) ).replace( '%2', String( v ) ) );
                }
            } );
            if ( parts.length ) { line = el( 'div', 'expwf-header-line', parts.join( ' · ' ) ); headerHost.appendChild( line ); }
        }

        /* Versions: state and date per version, a link to open another one, delete for a draft nothing uses, the open one
           included (the server decides). */
        var versionsHost = null, versionDialog = null;

        function versionDate( seconds ) {
            return Number( seconds ) > 0 ? new Date( Number( seconds ) * 1000 ).toISOString().slice( 0, 10 ) : '';
        }

        function workflowUrl() {
            var base = String( page.getAttribute( 'data-base' ) || '/' );
            if ( base.charAt( base.length - 1 ) !== '/' ) { base += '/'; }
            return base + 'expworkflow/edit/' + encodeURIComponent( conf.identifier );
        }

        function versionUrl( version ) {
            return workflowUrl() + '/(version)/' + String( version );
        }

        /* The editor's own navigation: the unload guard has asked already (or nothing is lost). */
        var leaving = false;

        function navigate( url ) {
            leaving = true;
            if ( typeof options.navigate === 'function' ) { options.navigate( url ); return; }
            if ( root.location && typeof root.location.assign === 'function' ) { root.location.assign( url ); }
        }

        var versionOpener = null;

        function closeVersionDialog( quiet ) {
            var back = versionOpener;
            if ( versionDialog && versionDialog.parentNode ) { versionDialog.parentNode.removeChild( versionDialog ); }
            versionDialog = null;
            versionOpener = null;
            if ( quiet !== true ) { giveFocus( back ); }
        }

        function openVersionDialog( text, yes, no, onYes ) {
            var opener = focusedControl();
            closeVersionDialog( true );
            versionDialog = makeDialog( text, yes, no, function () { closeVersionDialog(); } );
            versionOpener = opener;
            yes.addEventListener( 'click', function () { return onYes(); } );
            no.addEventListener( 'click', function () { closeVersionDialog(); } );
            versionsHost.appendChild( versionDialog );
            giveFocus( no );
        }

        /* Opening another version with unsaved changes asks first. D:fix-workflow-editor-usability/4 */
        function confirmLeave( url ) {
            openVersionDialog( t( 'leave_confirm' ), button( 'a4-btn a4-btn-danger', t( 'leave_yes' ), 'box-arrow-right' ), button( 'a4-btn', t( 'leave_no' ), 'pencil' ),
                function () { closeVersionDialog( true ); navigate( url ); } );
        }

        function deleteVersion( version ) {
            return options.api.post( 'deleteDraft', { identifier: conf.identifier, version: version } ).then( function ( res ) {
                closeVersionDialog();
                if ( res.ok && Number( version ) === Number( conf.version ) ) {
                    /* The open draft is gone: show the version the editor picks now. */
                    say( t( 'version_deleted' ).replace( '%d', String( version ) ) );
                    navigate( workflowUrl() );
                } else if ( res.ok ) {
                    conf.versions = conf.versions.filter( function ( v ) { return Number( v.version ) !== Number( version ); } );
                    conf.versionsTotal = Math.max( 0, Number( conf.versionsTotal || conf.versions.length + 1 ) - 1 );
                    renderVersions();
                    say( t( 'version_deleted' ).replace( '%d', String( version ) ) );
                } else {
                    say( res.error || '' );
                }
                return res;
            } );
        }

        function confirmDelete( version ) {
            var text = t( 'version_delete_confirm' ).replace( '%d', String( version ) );
            /* Deleting the open draft leaves the page. */
            if ( Number( version ) === Number( conf.version ) && isDirty() ) { text += ' ' + t( 'unsaved_lost' ); }
            openVersionDialog( text, button( 'a4-btn a4-btn-danger', t( 'version_delete_yes' ), 'trash' ), button( 'a4-btn', t( 'version_delete_no' ), 'x-lg' ),
                function () { return deleteVersion( version ); } );
        }

        function renderVersions() {
            var list, shown = ( conf.versions || [] ).length, total = Number( conf.versionsTotal ) || shown;
            if ( !versionsHost ) { return; }
            while ( versionsHost.firstChild ) { versionsHost.removeChild( versionsHost.firstChild ); }
            if ( !shown ) { return; }
            versionsHost.appendChild( withIcon( 'h2', null, t( 'versions_title' ), 'clock-history' ) );
            list = el( 'ul', 'expwf-version-list' );
            conf.versions.forEach( function ( v ) {
                var row = el( 'li', 'expwf-version-row' ), isOpen = Number( v.version ) === Number( conf.version ), link, del;
                row.appendChild( el( 'span', 'expwf-version-text', versionText( v.version ) + ' \u00b7 ' + statusText( v.status ) + ( versionDate( v.modified ) ? ' \u00b7 ' + versionDate( v.modified ) : '' ) + ( v.creator ? ' \u00b7 ' + v.creator : '' ) ) );
                if ( !isOpen ) {
                    link = withIcon( 'a', 'a4-btn a4-btn-small', t( 'versions_open' ), 'eye' );
                    link.setAttribute( 'href', versionUrl( v.version ) );
                    link.addEventListener( 'click', function ( e ) {
                        if ( conf.readOnly || !isDirty() ) { return; }
                        e.preventDefault();
                        confirmLeave( versionUrl( v.version ) );
                    } );
                    row.appendChild( link );
                }
                if ( v.status === 'draft' && total > 1 ) {
                    del = button( 'expwf-version-delete a4-btn a4-btn-small', t( 'version_delete' ), 'trash' );
                    del.setAttribute( 'type', 'button' );
                    del.addEventListener( 'click', function () { confirmDelete( v.version ); } );
                    row.appendChild( del );
                }
                list.appendChild( row );
            } );
            versionsHost.appendChild( list );
            if ( total > shown ) { versionsHost.appendChild( el( 'p', 'expwf-version-more', t( 'versions_more' ).replace( '%1', String( shown ) ).replace( '%2', String( total ) ) ) ); }
        }

        /* Bindings are saved at once by the server, independent of Save and Publish. D:add-workflow-admin-ui/4 */
        var bindingsHost = null, bindingForm = null;

        var BINDING_OPERATIONS = [ 'publish', 'delete', 'move', 'hide', 'removelocation', 'register' ];
        function operationLabel( op ) {
            /* Literal keys, so the catalogue guard sees them. */
            var keys = { publish: t( 'binding_operation_publish' ), 'delete': t( 'binding_operation_delete' ), move: t( 'binding_operation_move' ),
                         hide: t( 'binding_operation_hide' ), removelocation: t( 'binding_operation_removelocation' ),
                         register: t( 'binding_operation_register' ) };
            return keys.hasOwnProperty( op ) ? keys[op] : String( op );
        }

        function bindingText( b ) {
            var parts = [ b['class'] && b['class'] !== '*' ? b['class'] : t( 'binding_any' ) ];
            var chip = { subtree: t( 'chip_subtree' ), section: t( 'chip_section' ), language: t( 'chip_language' ) };
            [ 'subtree', 'section', 'language' ].forEach( function ( k ) {
                if ( b[k] && String( b[k] ) !== '0' ) { parts.push( chip[k].replace( '%s', String( b[k] ) ) ); }
            } );
            /* No operation or publish keeps the text of a publishing rule. D:add-workflow-content-change-gates/10 */
            if ( b.operation && b.operation !== 'publish' ) { parts.push( t( 'chip_operation' ).replace( '%s', operationLabel( b.operation ) ) ); }
            /* A rule with a start state starts at that state, not at publishing. D:add-workflow-object-state-trigger/10 */
            if ( b.start_state ) { parts.push( t( 'chip_start_state' ).replace( '%s', function () { return String( b.start_state ); } ) ); }
            parts.push( t( 'chip_priority' ).replace( '%s', String( b.priority || 0 ) ) );
            return parts.join( ' · ' );
        }

        function bindingCall( fn, args, done ) {
            return options.api.post( fn, args ).then( function ( res ) {
                /* The stages on the canvas, not the last saved ones, so a finding points at what is shown. */
                showResult( res, currentDefinition(), '' );
                if ( res.ok ) { done( res ); renderBindings(); }
                return res;
            } );
        }

        function renderBindings() {
            var add;
            if ( !bindingsHost ) { return; }
            while ( bindingsHost.firstChild ) { bindingsHost.removeChild( bindingsHost.firstChild ); }
            conf.bindings.forEach( function ( b ) {
                var chip = el( 'span', 'expwf-chip' ), sw = el( 'input', 'expwf-chip-switch' ), rm = button( 'expwf-remove a4-btn a4-btn-small a4-btn-ghost', t( 'binding_remove' ), 'x-lg', true );
                chip.appendChild( el( 'span', 'expwf-chip-text', bindingText( b ) ) );
                sw.setAttribute( 'type', 'checkbox' );
                sw.setAttribute( 'title', t( 'binding_enabled' ) );
                sw.checked = !!b.enabled;
                if ( conf.readOnly ) { sw.disabled = true; sw.setAttribute( 'disabled', 'disabled' ); }
                /* One request per chip at a time. D:fix-workflow-editor-usability/3 */
                var inFlight = false;
                function hold( on ) {
                    inFlight = on;
                    sw.disabled = on;
                    rm.disabled = on;
                }
                sw.addEventListener( 'change', function () {
                    var want = sw.checked;
                    if ( inFlight ) { sw.checked = !want; return; }
                    hold( true );
                    bindingCall( 'bindingToggle', { id: b.id, enabled: want ? 1 : 0 }, function () { b.enabled = want; } )
                        .then( function ( res ) { hold( false ); if ( !res.ok ) { sw.checked = !want; } } );
                } );
                rm.setAttribute( 'type', 'button' );
                rm.setAttribute( 'title', t( 'binding_remove' ) );
                rm.addEventListener( 'click', function () {
                    if ( inFlight ) { return; }
                    hold( true );
                    bindingCall( 'bindingDelete', { id: b.id }, function () { conf.bindings = conf.bindings.filter( function ( x ) { return x !== b; } ); } )
                        .then( function () { hold( false ); } );
                } );
                chip.appendChild( sw );
                if ( !conf.readOnly ) { chip.appendChild( rm ); }
                bindingsHost.appendChild( chip );
            } );
            if ( conf.readOnly ) { return; }
            add = button( 'a4-btn a4-btn-small', addText( t( 'binding_add' ) ), 'plus-lg' );
            add.setAttribute( 'type', 'button' );
            add.addEventListener( 'click', toggleBindingForm );
            bindingsHost.appendChild( add );
            /* The form starts a new row, under the button that opened it. */
            if ( bindingForm ) { bindingsHost.appendChild( el( 'div', 'expwf-binding-break' ) ); bindingsHost.appendChild( bindingForm ); }
        }

        /* Radios of a binding field: "any" first, then the choices; a filter field hides the rows that do not match. */
        var bindingSerial = 0;
        function bindingRadios( name, label, choices, filterable ) {
            var wrap = el( 'div', 'expwf-field' ), head = el( 'span', 'expwf-field-label', label ), list = el( 'div', 'expwf-radio-list' ), group = 'expwf_binding_' + name + '_' + ( ++bindingSerial );
            var value = '', rows = [], filter;
            labelGroup( head, list );
            wrap.appendChild( head );
            if ( filterable ) {
                filter = el( 'input', 'a4-input expwf-input expwf-radio-filter' );
                filter.setAttribute( 'type', 'search' );
                filter.setAttribute( 'placeholder', t( 'binding_filter' ) );
                filter.setAttribute( 'aria-label', label + ': ' + t( 'binding_filter' ) );
                filter.addEventListener( 'input', function () {
                    var q = String( filter.value ).trim().toLowerCase();
                    rows.forEach( function ( r ) {
                        var box = r.row.querySelector ? r.row.querySelector( 'input' ) : r.row.children[0];
                        var show = q === '' || r.text.toLowerCase().indexOf( q ) !== -1 || !!( box && box.checked );
                        if ( show ) { r.row.removeAttribute( 'hidden' ); } else { r.row.setAttribute( 'hidden', 'hidden' ); }
                    } );
                } );
                wrap.appendChild( filter );
            }
            [ [ '', t( 'binding_any_value' ) ] ].concat( choices ).forEach( function ( c ) {
                var row = radioRow( group, c[1], c[0], c[0] === '', function () { value = String( c[0] ); } );
                rows.push( { row: row, text: c[1] + ' ' + c[0] } );
                list.appendChild( row );
            } );
            wrap.appendChild( list );
            return { wrap: wrap, value: function () { return value; } };
        }

        function toggleBindingForm() {
            var save = button( 'a4-btn a4-btn-primary', t( 'binding_save' ), 'check-lg' ), cancel = button( 'a4-btn', t( 'binding_cancel' ), 'x-lg' ), on;
            var classes, sections, languages, subtreeWrap, subtree, priorityWrap, priority, search, go, results, row;
            if ( bindingForm ) { bindingForm = null; renderBindings(); return; }
            bindingForm = el( 'div', 'expwf-binding-form' );
            classes = bindingRadios( 'class', t( 'binding_class' ), ( conf.classes || [] ).map( function ( c ) { return [ c.identifier, c.name + ' (' + c.identifier + ')' ]; } ), true );
            bindingForm.appendChild( classes.wrap );
            /* The subtree is a node ID; the content search fills it, as in the test section. */
            subtreeWrap = el( 'div', 'expwf-field' );
            subtree = el( 'input', 'a4-input expwf-input' );
            subtree.setAttribute( 'type', 'text' );
            subtree.setAttribute( 'inputmode', 'numeric' );
            subtreeWrap.appendChild( labelFor( el( 'label', 'expwf-field-label', t( 'binding_subtree' ) ), subtree ) );
            subtreeWrap.appendChild( subtree );
            search = el( 'input', 'a4-input expwf-input' );
            search.setAttribute( 'type', 'search' );
            search.setAttribute( 'aria-label', t( 'test_search' ) );
            search.setAttribute( 'placeholder', t( 'test_search' ) );
            go = button( 'a4-btn', t( 'test_search_button' ), 'search' );
            results = el( 'ul', 'expwf-plain expwf-test-hits' );
            function pick( node ) {
                subtree.value = node;
                while ( results.firstChild ) { results.removeChild( results.firstChild ); }
                if ( subtree.focus ) { subtree.focus(); }
            }
            go.addEventListener( 'click', function () { searchContent( search.value, results, pick ); } );
            search.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' ) { e.preventDefault(); searchContent( search.value, results, pick ); } } );
            row = el( 'div', 'expwf-test-search-row' );
            row.appendChild( search );
            row.appendChild( go );
            subtreeWrap.appendChild( row );
            subtreeWrap.appendChild( results );
            bindingForm.appendChild( subtreeWrap );
            sections = bindingRadios( 'section', t( 'binding_section' ), ( conf.sections || [] ).map( function ( c ) { return [ String( c.id ), c.name ]; } ), false );
            bindingForm.appendChild( sections.wrap );
            languages = bindingRadios( 'language', t( 'binding_language' ), ( conf.languages || [] ).map( function ( l ) { return [ l.locale, ( l.name || l.locale ) + ' (' + l.locale + ')' ]; } ), false );
            bindingForm.appendChild( languages.wrap );
            priorityWrap = el( 'div', 'expwf-field' );
            priority = el( 'input', 'a4-input expwf-input expwf-number' );
            priority.setAttribute( 'type', 'number' );
            priority.setAttribute( 'step', '1' );
            priorityWrap.appendChild( labelFor( el( 'label', 'expwf-field-label', t( 'binding_priority' ) ), priority ) );
            priorityWrap.appendChild( priority );
            bindingForm.appendChild( priorityWrap );
            on = el( 'input', 'expwf-choice-input' );
            on.setAttribute( 'type', 'checkbox' );
            on.checked = true;
            bindingForm.appendChild( labelFor( el( 'label', 'expwf-choice', t( 'binding_enabled' ) ), on ) ).appendChild( on );
            /* Start choice: publishing (default) or an object state; only the second posts start_state. D:add-workflow-object-state-trigger/10 */
            var startWrap = el( 'div', 'expwf-field' ), startHead = el( 'span', 'expwf-field-label', t( 'binding_start' ) ), startList = el( 'div', 'expwf-radio-list' );
            var startGroup = 'expwf_binding_start_' + ( ++bindingSerial ), startKind = 'publish', stateGroup = '', stateName = '';
            var stateBox = el( 'div', 'expwf-field' ), stateGroupHost = el( 'div', 'expwf-field' ), stateHost = el( 'div', 'expwf-field' );
            var ownGroup = ownStateGroup(), usableGroups = ( conf.stateGroups || [] ).filter( function ( g ) { return g.identifier !== ownGroup && Object.keys( g.states || {} ).length > 0; } );
            function clearNode( n ) { while ( n.firstChild ) { n.removeChild( n.firstChild ); } }
            function renderStatePick() {
                var group = usableGroups.filter( function ( g ) { return g.identifier === stateGroup; } )[0], serial = ++bindingSerial, list, head;
                clearNode( stateGroupHost );
                clearNode( stateHost );
                if ( !usableGroups.length ) { stateGroupHost.appendChild( el( 'p', 'expwf-field-hint', t( 'state_group_missing' ) ) ); return; }
                head = el( 'span', 'expwf-field-label', t( 'field_state_trigger_group' ) );
                list = el( 'div', 'expwf-radio-list' );
                labelGroup( head, list );
                usableGroups.forEach( function ( g ) {
                    list.appendChild( radioRow( 'expwf_binding_state_group_' + serial, g.name || g.identifier, g.identifier, g.identifier === stateGroup, function () {
                        stateGroup = g.identifier; stateName = ''; renderStatePick();
                    } ) );
                } );
                stateGroupHost.appendChild( head );
                stateGroupHost.appendChild( list );
                if ( !group ) { return; }
                head = el( 'span', 'expwf-field-label', t( 'field_state_trigger_state' ) );
                list = el( 'div', 'expwf-radio-list' );
                labelGroup( head, list );
                Object.keys( group.states ).forEach( function ( id ) {
                    list.appendChild( radioRow( 'expwf_binding_state_' + serial, group.states[id] || id, id, id === stateName, function () { stateName = id; } ) );
                } );
                stateHost.appendChild( head );
                stateHost.appendChild( list );
            }
            labelGroup( startHead, startList );
            startWrap.appendChild( startHead );
            [ [ 'publish', t( 'binding_start_publish' ) ], [ 'state', t( 'binding_start_state' ) ] ].forEach( function ( c ) {
                startList.appendChild( radioRow( startGroup, c[1], c[0], c[0] === 'publish', function () {
                    startKind = c[0];
                    /* The operation choice only means something for publishing. */
                    [ stateBox, gatesWrap, gatesHint ].forEach( function ( n ) { if ( n === stateBox ? startKind === 'state' : startKind === 'publish' ) { n.removeAttribute( 'hidden' ); } else { n.setAttribute( 'hidden', 'hidden' ); } } );
                    if ( startKind === 'publish' && operation === 'publish' ) { gatesHint.setAttribute( 'hidden', 'hidden' ); }
                    if ( startKind === 'state' ) { renderStatePick(); }
                } ) );
            } );
            startWrap.appendChild( startList );
            stateBox.setAttribute( 'hidden', 'hidden' );
            stateBox.appendChild( stateGroupHost );
            stateBox.appendChild( stateHost );
            startWrap.appendChild( stateBox );
            bindingForm.appendChild( startWrap );
            /* The operation the rule gates; publishing is the default. D:add-workflow-content-change-gates/10 */
            var gatesWrap = el( 'div', 'expwf-field' ), gatesHead = el( 'span', 'expwf-field-label', t( 'binding_operation' ) ), gatesList = el( 'div', 'expwf-radio-list' );
            var gatesGroup = 'expwf_binding_operation_' + ( ++bindingSerial ), operation = 'publish', gatesHint = el( 'p', 'expwf-field-hint', t( 'binding_operation_hint' ) );
            labelGroup( gatesHead, gatesList );
            gatesWrap.appendChild( gatesHead );
            BINDING_OPERATIONS.forEach( function ( op ) {
                gatesList.appendChild( radioRow( gatesGroup, operationLabel( op ), op, op === 'publish', function () {
                    operation = op;
                    /* A registration rule enables or keeps disabled an account; the other operations approve or refuse. D:add-workflow-registration-approval/6 */
                    gatesHint.textContent = op === 'register' ? t( 'binding_operation_register_hint' ) : t( 'binding_operation_hint' );
                    if ( op === 'publish' ) { gatesHint.setAttribute( 'hidden', 'hidden' ); } else { gatesHint.removeAttribute( 'hidden' ); }
                } ) );
            } );
            gatesWrap.appendChild( gatesList );
            gatesHint.setAttribute( 'hidden', 'hidden' );
            bindingForm.appendChild( gatesWrap );
            bindingForm.appendChild( gatesHint );
            [ save, cancel ].forEach( function ( b ) { b.setAttribute( 'type', 'button' ); bindingForm.appendChild( b ); } );
            cancel.addEventListener( 'click', toggleBindingForm );
            save.addEventListener( 'click', function () {
                if ( !conf.identifier ) { say( t( 'save_first' ) ); return; }
                if ( save.disabled ) { return; }
                var byState = startKind === 'state';
                if ( byState && ( !stateGroup || !stateName ) ) { say( usableGroups.length ? t( 'binding_state_required' ) : t( 'state_group_missing' ) ); return; }
                save.disabled = true;
                var rule = { 'class': classes.value() || '*', subtree: String( subtree.value ).trim(), section: sections.value(),
                             language: languages.value(), priority: String( priority.value ).trim(), enabled: on.checked, operation: byState ? 'publish' : operation };
                var args = { definition: conf.identifier, 'class': classes.value(), subtree: rule.subtree,
                    section: rule.section, language: rule.language, priority: rule.priority, enabled: on.checked ? '1' : '0', operation: rule.operation };
                if ( byState ) { rule.start_state = args.start_state = stateGroup + '/' + stateName; }
                bindingCall( 'bindingSave', args,
                function ( res ) {
                    rule.id = res.id;
                    if ( res.subtree !== undefined ) { rule.subtree = res.subtree; }
                    conf.bindings.push( rule );
                    bindingForm = null;
                } ).then( function () { save.disabled = false; } );
            } );
            renderBindings();
        }

        function buildPalette() {
            var defs = [
                [ t( 'add_stage' ), addStage, '' ],
                [ t( 'add_person' ), function () { addTransition( 'person' ); }, 'expwf-by-person' ],
                [ t( 'add_job' ), function () { addTransition( 'job' ); }, 'expwf-by-job' ],
                [ t( 'add_timer' ), function () { addTransition( 'timer' ); }, 'expwf-by-timer' ],
                [ t( 'add_state' ), function () { addTransition( 'state' ); }, 'expwf-by-state' ]
            ];
            if ( !palette ) { return; }
            defs.forEach( function ( d ) {
                /* A transition button carries the colour bar of its arrows. */
                var b = button( 'a4-btn a4-btn-small ' + d[2], addText( d[0] ), 'plus-lg' );
                b.addEventListener( 'click', d[1] );
                palette.appendChild( b );
            } );
        }

        if ( !page ) {
            return null;
        }
        try {
            labels = JSON.parse( page.getAttribute( 'data-labels' ) || '{}' );
            conf = JSON.parse( page.getAttribute( 'data-conf' ) || '' );
        } catch ( e ) {
            say( t( 'config_invalid' ) );
            return null;
        }
        if ( options.api && typeof options.api.setLabels === 'function' ) {
            options.api.setLabels( { http: t( 'error_http' ), invalid: t( 'error_invalid_answer' ), network: t( 'error_network' ) } );
        }
        if ( !options.X6 || !( options.canvasModule || root.expworkflowCanvas ) ) {
            say( t( 'no_canvas' ) );
            return { conf: conf, labels: labels };
        }
        canvas = doc.getElementById( 'expwf-canvas' );
        palette = doc.getElementById( 'expwf-palette' );
        panel = doc.getElementById( 'expwf-panel' );
        bindingsHost = doc.getElementById( 'expwf-bindings' );
        headerHost = doc.getElementById( 'expwf-header' );
        versionsHost = doc.getElementById( 'expwf-versions' );
        findingsHost = doc.getElementById( 'expwf-findings' );
        testHost = doc.getElementById( 'expwf-test' );
        conf.bindings = conf.bindings || [];
        toolbar = doc.getElementById( 'expwf-toolbar' );
        nextVersion = Number( conf.nextVersion ) || 1;
        canvas.addEventListener( 'keydown', onCanvasKey, true );
        /* Unsaved changes: the browser asks before the page goes. D:fix-workflow-editor-usability/4 */
        if ( options.window && typeof options.window.addEventListener === 'function' ) {
            options.window.addEventListener( 'beforeunload', function ( e ) {
                if ( leaving || conf.readOnly || !isDirty() ) { return; }
                e.preventDefault();
                e.returnValue = '';
                return '';
            } );
        }
        renderLegend();
        /* The canvas module is the only code that calls X6; a read-only version gets a graph that does not interact.
           D:migrate-workflow-canvas-to-x6/3, /10 */
        /* The overview (D:migrate-workflow-canvas-to-x6/8) lives in a host beside the canvas; the canvas fills it. */
        var overviewHost = doc.getElementById( 'expwf-overview' );
        if ( overviewHost ) { overviewHost.setAttribute( 'aria-label', t( 'overview_label' ) ); }
        cv = ( options.canvasModule || root.expworkflowCanvas ).create( {
            X6: options.X6, document: doc, window: options.window, container: canvas, readOnly: !!conf.readOnly, overview: overviewHost,
            onLongPress: function ( what ) { longPressMenu( what ); },
            onSelectStage: function ( key ) { selected = String( key ); selectedTr = null; renderPanel(); },
            onSelectTransition: function ( key, index ) { selectTransition( key, index ); },
            onBlank: function () { unselect(); },
            onMoved: function () { touch(); },
            onConnect: function () { touch(); refreshLabels(); remark(); }
        } );
        loadDefinition( conf.definition );
        if ( typeof doc.addEventListener === 'function' ) { doc.addEventListener( 'keydown', function ( e ) {
            var tag = e.target && e.target.tagName ? String( e.target.tagName ).toLowerCase() : '';
            if ( undoKey( e ) ) { return; }
            if ( e.key !== 'Escape' || tag === 'input' || tag === 'textarea' || dialog || versionDialog ) { return; }
            unselect();
        } ); }
        buildToolbar();
        if ( !conf.readOnly ) { buildPalette(); }
        fitOnLoad();
        renderPanel();
        renderBindings();
        renderHeader();
        renderVersions();
        if ( conf.readOnly ) { say( t( 'version_readonly' ).replace( '%1', String( conf.version ) ).replace( '%2', statusText( conf.status ) ) ); }
        buildTest();
        return { runTest: runTest, renderTest: renderTest, testHost: testHost, bindingsHost: bindingsHost, renderBindings: renderBindings, renderHeader: renderHeader, toggleBindingForm: toggleBindingForm, refreshLabels: refreshLabels, validate: validate, save: save, publish: publish, discardDialog: discardDialog, isDirty: isDirty, conf: conf, labels: labels, canvas: cv, holders: holders, model: model, addStage: addStage, addTransition: addTransition, deleteSelected: deleteSelected, fitToWindow: fitToWindow, fitOnLoad: fitOnLoad, toolbar: toolbar, saveBtn: saveBtn, publishBtn: publishBtn, selectTransition: selectTransition, renderPanel: renderPanel, field: field, stateLine: stateLine, currentDefinition: currentDefinition, selection: function () { return { node: selected, transition: selectedTr }; }, findingsHost: findingsHost };
    }

    /* ezjsc::search answers names encoded by htmlentities() (HTML 4.01). Decoded here with PHP's table, not by
       parsing HTML (CSP rules of the editor); expWorkflowEditorEntityTableTest holds the table to PHP's.
       D:fix-workflow-designer-followups/3 */
    var ENTITY_TABLE = 'quot:34 amp:38 lt:60 gt:62 nbsp:160 iexcl:161 cent:162 pound:163 curren:164 yen:165 brvbar:166 sect:167 uml:168 copy:169 ordf:170 laquo:171 not:172 shy:173 reg:174 macr:175 deg:176 plusmn:177 sup2:178 sup3:179 acute:180 micro:181 para:182 middot:183 cedil:184 sup1:185 ordm:186 raquo:187 frac14:188 frac12:189 frac34:190 iquest:191 Agrave:192 Aacute:193 Acirc:194 Atilde:195 Auml:196 Aring:197 AElig:198 Ccedil:199 Egrave:200 Eacute:201 Ecirc:202 Euml:203 Igrave:204 Iacute:205 Icirc:206 Iuml:207 ETH:208 Ntilde:209 Ograve:210 Oacute:211 Ocirc:212 Otilde:213 Ouml:214 times:215 Oslash:216 Ugrave:217 Uacute:218 Ucirc:219 Uuml:220 Yacute:221 THORN:222 szlig:223 agrave:224 aacute:225 acirc:226 atilde:227 auml:228 aring:229 aelig:230 ccedil:231 egrave:232 eacute:233 ecirc:234 euml:235 igrave:236 iacute:237 icirc:238 iuml:239 eth:240 ntilde:241 ograve:242 oacute:243 ocirc:244 otilde:245 ouml:246 divide:247 oslash:248 ugrave:249 uacute:250 ucirc:251 uuml:252 yacute:253 thorn:254 yuml:255 OElig:338 oelig:339 Scaron:352 scaron:353 Yuml:376 fnof:402 circ:710 tilde:732 Alpha:913 Beta:914 Gamma:915 Delta:916 Epsilon:917 Zeta:918 Eta:919 Theta:920 Iota:921 Kappa:922 Lambda:923 Mu:924 Nu:925 Xi:926 Omicron:927 Pi:928 Rho:929 Sigma:931 Tau:932 Upsilon:933 Phi:934 Chi:935 Psi:936 Omega:937 alpha:945 beta:946 gamma:947 delta:948 epsilon:949 zeta:950 eta:951 theta:952 iota:953 kappa:954 lambda:955 mu:956 nu:957 xi:958 omicron:959 pi:960 rho:961 sigmaf:962 sigma:963 tau:964 upsilon:965 phi:966 chi:967 psi:968 omega:969 thetasym:977 upsih:978 piv:982 ensp:8194 emsp:8195 thinsp:8201 zwnj:8204 zwj:8205 lrm:8206 rlm:8207 ndash:8211 mdash:8212 lsquo:8216 rsquo:8217 sbquo:8218 ldquo:8220 rdquo:8221 bdquo:8222 dagger:8224 Dagger:8225 bull:8226 hellip:8230 permil:8240 prime:8242 Prime:8243 lsaquo:8249 rsaquo:8250 oline:8254 frasl:8260 euro:8364 image:8465 weierp:8472 real:8476 trade:8482 alefsym:8501 larr:8592 uarr:8593 rarr:8594 darr:8595 harr:8596 crarr:8629 lArr:8656 uArr:8657 rArr:8658 dArr:8659 hArr:8660 forall:8704 part:8706 exist:8707 empty:8709 nabla:8711 isin:8712 notin:8713 ni:8715 prod:8719 sum:8721 minus:8722 lowast:8727 radic:8730 prop:8733 infin:8734 ang:8736 and:8743 or:8744 cap:8745 cup:8746 int:8747 there4:8756 sim:8764 cong:8773 asymp:8776 ne:8800 equiv:8801 le:8804 ge:8805 sub:8834 sup:8835 nsub:8836 sube:8838 supe:8839 oplus:8853 otimes:8855 perp:8869 sdot:8901 lceil:8968 rceil:8969 lfloor:8970 rfloor:8971 lang:9001 rang:9002 loz:9674 spades:9824 clubs:9827 hearts:9829 diams:9830';
    var ENTITIES = null;

    function decodeEntities( text ) {
        if ( !ENTITIES ) {
            ENTITIES = {};
            ENTITY_TABLE.split( ' ' ).forEach( function ( pair ) {
                var i = pair.indexOf( ':' );
                ENTITIES[pair.slice( 0, i )] = String.fromCodePoint( Number( pair.slice( i + 1 ) ) );
            } );
        }
        return String( text === undefined || text === null ? '' : text ).replace( /&(#[0-9]+|#[xX][0-9a-fA-F]+|[A-Za-z][A-Za-z0-9]*);/g, function ( all, ref ) {
            var code;
            if ( ref.charAt( 0 ) !== '#' ) {
                return Object.prototype.hasOwnProperty.call( ENTITIES, ref ) ? ENTITIES[ref] : all;
            }
            code = /^#[xX]/.test( ref ) ? parseInt( ref.slice( 2 ), 16 ) : parseInt( ref.slice( 1 ), 10 );
            /* NUL, surrogates and numbers past Unicode stay as written. */
            return code > 0 && code <= 0x10FFFF && ( code < 0xD800 || code > 0xDFFF ) ? String.fromCodePoint( code ) : all;
        } );
    }

    /* Due time of a timer in the page's language and the browser's time zone; the number as given if it cannot be
       formatted. D:fix-workflow-browser-findings/9 */
    function formatDue( seconds, locale ) {
        var options = { dateStyle: 'medium', timeStyle: 'short' };
        if ( typeof seconds !== 'number' || !isFinite( seconds ) ) { return String( seconds ); }
        try {
            return new Intl.DateTimeFormat( locale || undefined, options ).format( seconds * 1000 );
        } catch ( e ) {
            /* An invalid language tag in the page: the browser's own language, not a raw number. */
            try { return new Intl.DateTimeFormat( undefined, options ).format( seconds * 1000 ); } catch ( e2 ) { return String( seconds ); }
        }
    }

    var api = { init: init, decodeEntities: decodeEntities, formatDue: formatDue, testChoices: testChoices, newStage: newStage, newTransition: newTransition, freeId: freeId, freeCell: freeCell };
    if ( typeof module !== 'undefined' && module.exports ) {
        module.exports = api;
    } else {
        root.expworkflowEditor = api;
        /* Scripts load in the head: the page exists only after DOMContentLoaded. */
        var boot = function () {
            if ( root.document && root.document.getElementById( 'expwf-editor' ) ) {
                init( { document: root.document, window: root, X6: root.X6, canvasModule: root.expworkflowCanvas, convert: root.expworkflowConvert,
                    api: root.expworkflowApi.create( { document: root.document, fetch: root.fetch.bind( root ), base: root.document.getElementById( 'expwf-editor' ).getAttribute( 'data-base' ) } ) } );
            }
        };
        if ( root.document && root.document.readyState === 'loading' ) {
            root.document.addEventListener( 'DOMContentLoaded', boot );
        } else {
            boot();
        }
    }
}( typeof window !== 'undefined' ? window : globalThis ) );
