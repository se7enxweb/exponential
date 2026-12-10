<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The read-only overview. Section 1: definitions, their rules and the warnings about the rule set.
 * Section 2: kernel triggers, gate conflicts, double approval. Section 3: running work.
 * definitions()/kernel()/running() read from the stores, buildDefinitions()/buildKernel()/buildRunning() work on plain arrays. D:add-workflow-admin-ui/8
 */
class expWorkflowOverview
{
    /** Warning key for a published definition that no enabled rule binds. */
    const NEVER_RUNS = 'definition_never_runs';
    const CALLBACK_NOT_READY = 'callback_not_ready';

    /** Warning keys of section 2. */
    const GATE_MISSING = 'gate_missing';
    const GATE_TWICE = 'gate_twice';
    const DOUBLE_APPROVAL = 'double_approval';

    /** Marked event types: type string => mark. */
    protected static $marks = array(
        'event_ezapprove' => 'approve', 'event_ezwaituntildate' => 'wait_until_date',
        'event_ezmultiplexer' => 'multiplexer', 'event_expworkflowgate' => 'gate',
    );

    /** @var object a definition store (listVersions) */
    protected $store;

    /** @var object a binding store (listRules) */
    protected $bindings;

    /** @var expWorkflowInstanceRepository|null */
    protected $instances;

    /** @var expWorkflowQueue|null */
    protected $queue;

    public function __construct( $store = null, $bindings = null, $instances = null, $queue = null )
    {
        $this->store = $store ?: new expWorkflowDefinitionStore();
        $this->bindings = $bindings ?: new expWorkflowBindingStore();
        $this->instances = $instances;
        $this->queue = $queue;
    }

    /** @return array see buildDefinitions() */
    public function definitions()
    {
        $versions = $this->store->listVersions();
        $callbackDefinitions = array();
        foreach ( $versions as $v )
        {
            if ( $v['status'] !== 'published' )
                continue;
            $row = $this->store->fetch( $v['identifier'] );
            $body = $row ? json_decode( (string) $row['body'], true ) : null;
            foreach ( is_array( $body ) ? (array) ( $body['transitions'] ?? array() ) : array() as $t )
            {
                if ( is_array( $t ) && ( $t['by'] ?? null ) === 'callback' )
                {
                    $callbackDefinitions[] = (string) $v['identifier'];
                    break;
                }
            }
        }
        $ports = new expWorkflowKernelCallbackPorts();
        $key = $ports->enabled() ? $ports->tokenKey() : null;
        $ready = is_string( $key ) && strlen( $key ) >= expWorkflowCallbackToken::MIN_KEY_BYTES && trim( (string) eZINI::instance( 'expworkflow.ini' )->variable( 'Callback', 'BaseURL' ) ) !== '';
        return self::buildDefinitions( $versions, $this->bindings->listRules(), new expWorkflowKernelEnvironment(), $callbackDefinitions, $ready );
    }

    /**
     * @param array[] $versions rows of listVersions() (identifier, def_version, status, name)
     * @param expWorkflowBinding[] $rules
     * @param expWorkflowEnvironment|null $environment looks up start states for the binding warnings
     * @param string[] $callbackDefinitions identifiers of published definitions with a callback transition
     * @param bool $callbackReady callbacks are enabled, a key is set and BaseURL is not empty; D:add-workflow-inbound-callbacks/10
     * @return array array( 'definitions' => rows, 'warnings' => array( array( key, target_type, target_id, params ) ) ).
     *         A row: identifier, name, published (version or null), rules (arrays: id, class, subtree, section, language, priority, enabled; the template cannot read object properties),
     *         never_runs (published and no enabled rule binds it).
     */
    public static function buildDefinitions( array $versions, array $rules, ?expWorkflowEnvironment $environment = null, array $callbackDefinitions = array(), $callbackReady = true )
    {
        $rows = array();
        $published = array();
        foreach ( $versions as $v )
        {
            $identifier = (string) $v['identifier'];
            if ( !isset( $rows[$identifier] ) )
                $rows[$identifier] = array( 'identifier' => $identifier, 'name' => (string) $v['name'], 'published' => null,
                                            'rules' => array(), 'never_runs' => false );
            if ( $v['status'] === 'published' )
            {
                $rows[$identifier]['published'] = (int) $v['def_version'];
                $published[] = $identifier;
            }
        }

        $bound = array();
        foreach ( $rules as $rule )
        {
            if ( isset( $rows[$rule->definition] ) )
                $rows[$rule->definition]['rules'][] = array( 'id' => $rule->id, 'class' => $rule->class, 'subtree' => $rule->subtree,
                    'section' => $rule->section, 'language' => $rule->language, 'priority' => $rule->priority, 'enabled' => (bool) $rule->enabled,
                    'operation' => $rule->operation );
            if ( $rule->enabled )
                $bound[$rule->definition] = true;
        }

        $warnings = array();
        foreach ( ( new expWorkflowBindingResolver() )->check( $rules, $published, $environment ) as $finding )
            $warnings[] = array( 'key' => $finding->key, 'target_type' => $finding->targetType,
                                 'target_id' => $finding->targetId, 'params' => $finding->params );

        foreach ( $rows as $identifier => &$row )
        {
            if ( $row['published'] !== null && !isset( $bound[$identifier] ) )
            {
                $row['never_runs'] = true;
                $warnings[] = array( 'key' => self::NEVER_RUNS, 'target_type' => expWorkflowFinding::TARGET_DEFINITION,
                                     'target_id' => $identifier, 'params' => array( 'definition' => $identifier ) );
            }
        }
        unset( $row );

        // Offered nowhere, so the transition can never fire. D:add-workflow-inbound-callbacks/10
        foreach ( $callbackReady ? array() : array_unique( $callbackDefinitions ) as $identifier )
        {
            if ( isset( $rows[$identifier] ) && $rows[$identifier]['published'] !== null )
                $warnings[] = array( 'key' => self::CALLBACK_NOT_READY, 'target_type' => expWorkflowFinding::TARGET_DEFINITION,
                                     'target_id' => $identifier, 'params' => array( 'definition' => $identifier ) );
        }

        return array( 'definitions' => array_values( $rows ), 'warnings' => $warnings );
    }

    /** @return array see buildOutward() */
    public function outward( ?expWorkflowActionRegistry $registry = null )
    {
        $registry = $registry ?: expWorkflowActionRegistry::fromIni();
        $outwardNames = array();
        foreach ( $registry->names() as $name )
        {
            // A broken class entry must not blank the overview; it counts as not outward here.
            try { $action = $registry->get( $name ); }
            catch ( RuntimeException $e ) { $action = null; }
            if ( $action !== null && $action->isOutward() )
                $outwardNames[] = $name;
        }
        $published = array();
        foreach ( $this->store->listVersions() as $v )
        {
            if ( $v['status'] !== 'published' )
                continue;
            $row = $this->store->fetch( $v['identifier'] );
            $body = $row ? json_decode( (string) $row['body'], true ) : null;
            $published[] = array( 'identifier' => (string) $v['identifier'], 'name' => (string) $v['name'],
                                  'definition' => is_array( $body ) ? $body : array() );
        }
        return self::buildOutward( expWorkflowOutwardGate::switchFromIni(), $published, $outwardNames );
    }

    /**
     * @param bool $switchOn `[Outward] Delivery` is enabled
     * @param array[] $published each: identifier, name, definition (the decoded body with stages and transitions)
     * @param string[] $outwardNames registry action names whose class isOutward()
     * @return array array( 'switch' => 'enabled'|'disabled', 'definitions' => rows ( identifier, name, places ) of the
     *         published definitions with at least one outward action; a place: type (stage|transition), id, actions
     *         (names, in order) ). D:add-workflow-outward-action-safeguards/9
     */
    public static function buildOutward( $switchOn, array $published, array $outwardNames )
    {
        $rows = array();
        foreach ( $published as $p )
        {
            $def = is_array( $p['definition'] ?? null ) ? $p['definition'] : array();
            $places = array();
            foreach ( array( 'stage' => array( 'stages', 'on_enter' ), 'transition' => array( 'transitions', 'actions' ) ) as $type => $where )
            {
                foreach ( is_array( $def[$where[0]] ?? null ) ? $def[$where[0]] : array() as $item )
                {
                    $names = array();
                    foreach ( is_array( $item[$where[1]] ?? null ) ? $item[$where[1]] : array() as $entry )
                    {
                        if ( is_array( $entry ) && isset( $entry['action'] ) && is_scalar( $entry['action'] )
                            && in_array( (string) $entry['action'], $outwardNames, true ) )
                            $names[] = (string) $entry['action'];
                    }
                    if ( $names )
                        $places[] = array( 'type' => $type, 'id' => (string) ( $item['id'] ?? '' ), 'actions' => $names );
                }
            }
            if ( $places )
                $rows[] = array( 'identifier' => (string) $p['identifier'], 'name' => (string) $p['name'], 'places' => $places );
        }
        return array( 'switch' => $switchOn ? 'enabled' : 'disabled', 'definitions' => $rows );
    }

    /** @return array see buildRunning() */
    public function running( $now = null )
    {
        $instances = $this->instances ?: new expWorkflowDbInstanceRepository();
        $queue = $this->queue ?: new expWorkflowExpQueue();
        $versions = $this->store->listVersions();
        $ids = array();
        foreach ( $versions as $v )
            $ids[] = (int) $v['id'];
        $now = $now === null ? time() : (int) $now;
        $warnAfter = (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Overview', 'WatcherWarnAfter' );
        $dead = null;
        if ( $queue->available() )
        {
            $dead = array();
            foreach ( array( 'expworkflow.action', 'expworkflow.watch', 'expworkflow.timer' ) as $type )
                $dead[$type] = $queue->deadCount( $type );
        }
        $running = self::buildRunning( $versions, $instances->runningForDefinitions( $ids ), $instances->pendingTimers( $now ),
                                       $dead, $now, $warnAfter );
        return self::labelRunning( $running, $this->labels( $versions ) );
    }

    /** @return array identifier => name, stages (id => name), transitions (id => name) of the latest version of each definition */
    protected function labels( array $versions )
    {
        $labels = array();
        foreach ( $versions as $v )
        {
            $identifier = (string) $v['identifier'];
            if ( isset( $labels[$identifier] ) )
                continue;
            $row = $this->store->fetch( $identifier );
            $body = $row ? json_decode( (string) $row['body'], true ) : null;
            $labels[$identifier] = array( 'name' => (string) $v['name'], 'stages' => array(), 'transitions' => array() );
            foreach ( array( 'stages', 'transitions' ) as $list )
                foreach ( is_array( $body ) && is_array( $body[$list] ?? null ) ? $body[$list] : array() as $item )
                    if ( isset( $item['id'] ) && ( $item['name'] ?? '' ) !== '' )
                        $labels[$identifier][$list][(string) $item['id']] = (string) $item['name'];
        }
        return $labels;
    }

    /**
     * Names for the rows of buildRunning() and one figure per list, for the overview page. An unknown workflow,
     * stage or transition keeps its identifier as its name.
     * @param array $running result of buildRunning()
     * @param array $labels identifier => name, stages (id => name), transitions (id => name)
     * @return array $running plus name/stage_name/transition_name per row and 'totals' (running, overdue, long_waiting,
     *         dead (null without a queue), drift)
     */
    public static function labelRunning( array $running, array $labels )
    {
        $name = static function ( $identifier ) use ( $labels ) {
            return isset( $labels[$identifier]['name'] ) && $labels[$identifier]['name'] !== '' ? $labels[$identifier]['name'] : $identifier;
        };
        $part = static function ( $identifier, $list, $id ) use ( $labels ) {
            return isset( $labels[$identifier][$list][$id] ) ? $labels[$identifier][$list][$id] : $id;
        };
        $total = 0;
        foreach ( array( 'stages', 'long_waiting', 'drift' ) as $list )
            foreach ( $running[$list] as $k => $row )
            {
                $running[$list][$k]['name'] = $name( $row['identifier'] );
                $running[$list][$k]['stage_name'] = $part( $row['identifier'], 'stages', $row['stage'] );
                if ( $list === 'stages' )
                    $total += (int) $row['count'];
            }
        foreach ( $running['overdue_timers'] as $k => $row )
        {
            $running['overdue_timers'][$k]['name'] = $name( $row['identifier'] );
            $running['overdue_timers'][$k]['transition_name'] = $part( $row['identifier'], 'transitions', $row['transition'] );
        }
        $running['totals'] = array( 'running' => $total, 'overdue' => count( $running['overdue_timers'] ),
                                    'long_waiting' => count( $running['long_waiting'] ),
                                    'dead' => $running['dead'] === null ? null : array_sum( $running['dead'] ),
                                    'drift' => count( $running['drift'] ) );
        return $running;
    }

    /**
     * @param array[] $versions rows of listVersions() (id, identifier, def_version)
     * @param expWorkflowInstance[] $instances running instances
     * @param array[] $timers pending expwf_timer rows (instance_id, transition, due, kind); only those with due < $now count
     * @param array|null $dead job type => dead letter count, null without a queue
     * @param int $now
     * @param int $warnAfter seconds in a stage after which an instance with a wait_job is listed (0 or less: never)
     * @return array array( 'stages' => rows ( identifier, stage, count ), 'overdue_timers' => rows ( instance_id, uuid,
     *         identifier, transition, due, late, kind ), 'long_waiting' => rows ( instance_id, uuid, identifier, stage,
     *         wait_job, waiting ), 'dead' => type => count, 'drift' => rows ( instance_id, uuid, identifier, stage,
     *         drift_state ) ). D:add-workflow-admin-ui/8
     */
    public static function buildRunning( array $versions, array $instances, array $timers, ?array $dead, $now, $warnAfter )
    {
        $names = array();
        foreach ( $versions as $v )
            $names[(int) $v['id']] = (string) $v['identifier'];

        $counts = array();
        $byId = array();
        $longWaiting = array();
        $drift = array();
        foreach ( $instances as $i )
        {
            $identifier = isset( $names[(int) $i->definitionId] ) ? $names[(int) $i->definitionId] : '';
            $byId[(int) $i->id] = array( 'identifier' => $identifier, 'uuid' => (string) $i->uuid );
            $counts[$identifier . "\0" . $i->stage] = ( isset( $counts[$identifier . "\0" . $i->stage] ) ? $counts[$identifier . "\0" . $i->stage] : 0 ) + 1;
            if ( $i->waitJob !== '' && $warnAfter > 0 && $now - (int) $i->entered > $warnAfter )
                $longWaiting[] = array( 'instance_id' => (int) $i->id, 'uuid' => (string) $i->uuid, 'identifier' => $identifier,
                                        'stage' => (string) $i->stage, 'wait_job' => (string) $i->waitJob,
                                        'waiting' => $now - (int) $i->entered );
            if ( $i->driftState !== '' )
                $drift[] = array( 'instance_id' => (int) $i->id, 'uuid' => (string) $i->uuid, 'identifier' => $identifier,
                                  'stage' => (string) $i->stage, 'drift_state' => (string) $i->driftState );
        }

        $stages = array();
        ksort( $counts );
        foreach ( $counts as $key => $n )
        {
            list( $identifier, $stage ) = explode( "\0", $key, 2 );
            $stages[] = array( 'identifier' => $identifier, 'stage' => $stage, 'count' => $n );
        }

        $overdue = array();
        foreach ( $timers as $t )
        {
            $iid = (int) $t['instance_id'];
            if ( $t['state'] !== 'pending' || (int) $t['due'] >= $now || !isset( $byId[$iid] ) )
                continue;
            $overdue[] = array( 'instance_id' => $iid, 'uuid' => $byId[$iid]['uuid'], 'identifier' => $byId[$iid]['identifier'],
                                'transition' => (string) $t['transition'], 'due' => (int) $t['due'],
                                'late' => $now - (int) $t['due'], 'kind' => (string) $t['kind'] );
        }

        // null: no queue installed, which is not the same as no dead letters
        $deadCounts = null;
        if ( $dead !== null )
        {
            $deadCounts = array();
            foreach ( array( 'expworkflow.action', 'expworkflow.watch', 'expworkflow.timer' ) as $type )
                $deadCounts[$type] = isset( $dead[$type] ) ? (int) $dead[$type] : 0;
        }

        return array( 'stages' => $stages, 'overdue_timers' => $overdue, 'long_waiting' => $longWaiting,
                      'dead' => $deadCounts, 'drift' => $drift );
    }

    /** @return array see buildFailingHooks() */
    public function failingHooks()
    {
        $queue = $this->queue ?: new expWorkflowExpQueue();
        $last = array();
        $hooks = expWorkflowHook::fetchAll();
        foreach ( $hooks as $hook )
        {
            if ( !$hook->enabled )
                continue;
            $latest = expWorkflowDelivery::fetchByHook( $hook->id, 1 );
            if ( $latest )
                $last[$hook->id] = $latest[0];
        }
        $dead = $queue->available() ? (int) $queue->deadCount( 'expworkflow.webhook' ) : 0;
        return self::buildFailingHooks( $hooks, $last, $dead );
    }

    /**
     * @param expWorkflowHook[] $hooks
     * @param expWorkflowDelivery[] $latest hook id => latest delivery attempt
     * @param int $dead dead letters of the job type expworkflow.webhook (a count per type, not per hook)
     * @return array array( 'hooks' => rows ( id, name, status_code, attempt, created ) of enabled hooks whose latest
     *         delivery was sent and failed (held-back attempts do not count), 'dead' => int ). D:add-workflow-webhooks-and-importers/15
     */
    public static function buildFailingHooks( array $hooks, array $latest, $dead )
    {
        $rows = array();
        foreach ( $hooks as $hook )
        {
            if ( !$hook->enabled || !isset( $latest[$hook->id] ) || $latest[$hook->id]->succeeded() )
                continue;
            $d = $latest[$hook->id];
            // Never sent (switch off or suppressed): not a failure of the receiver. D:fix-workflow-security-hardening/6
            if ( $d->outcome === 'off' || $d->outcome === 'suppressed' )
                continue;
            $rows[] = array( 'id' => (int) $hook->id, 'name' => (string) $hook->name, 'status_code' => (int) $d->statusCode,
                             'attempt' => (int) $d->attempt, 'created' => (int) $d->created );
        }
        return array( 'hooks' => $rows, 'dead' => max( 0, (int) $dead ) );
    }

    /** @return array see buildKernel() */
    public function kernel()
    {
        $triggers = array();
        foreach ( eZTrigger::fetchList() as $trigger )
        {
            $workflowId = (int) $trigger->attribute( 'workflow_id' );
            $workflow = eZWorkflow::fetch( $workflowId );
            $events = array();
            foreach ( eZWorkflowEvent::fetchFilteredList( array( 'workflow_id' => $workflowId, 'version' => 0 ), false ) as $row )
                $events[] = array( 'id' => (int) $row['id'], 'type' => $row['workflow_type_string'], 'sections' => (string) $row['data_text1'] );
            $triggers[] = array( 'module' => $trigger->attribute( 'module_name' ), 'function' => $trigger->attribute( 'function_name' ),
                                 'connect_type' => $trigger->attribute( 'connect_type' ), 'workflow_id' => $workflowId,
                                 'workflow' => $workflow ? (string) $workflow->attribute( 'name' ) : '', 'events' => $events );
        }
        return self::buildKernel( $triggers, expWorkflowGateInstaller::check(), $this->bindings->listRules() );
    }

    /**
     * @param array[] $triggers module, function, connect_type, workflow_id, workflow, events (array of id, type,
     *        sections: the ezapprove selection "1,2" or "-1", other types ignore it)
     * @param array $gateProblems code => message of expWorkflowGateInstaller::check()
     * @param expWorkflowBinding[] $rules
     * @return array array( 'triggers' => rows (the input plus per event 'mark' or null),
     *         'warnings' => array( array( key, target_type, target_id, params ) ) ). D:add-workflow-admin-ui/8
     */
    public static function buildKernel( array $triggers, array $gateProblems, array $rules )
    {
        $warnings = array();
        if ( isset( $gateProblems['gate-missing'] ) )
            $warnings[] = array( 'key' => self::GATE_MISSING, 'target_type' => 'trigger', 'target_id' => 'content/publish/before',
                                 'params' => array() );

        $rows = array();
        foreach ( $triggers as $trigger )
        {
            $isPublish = $trigger['module'] === 'content' && $trigger['function'] === 'publish' && $trigger['connect_type'] === 'b';
            $gates = 0;
            $approvals = array();
            foreach ( $trigger['events'] as &$event )
            {
                $event['mark'] = isset( self::$marks[$event['type']] ) ? self::$marks[$event['type']] : null;
                if ( $event['mark'] === 'gate' )
                    $gates++;
                if ( $event['mark'] === 'approve' )
                    $approvals[] = $event;
            }
            unset( $event );
            $rows[] = $trigger;
            if ( !$isPublish )
                continue;
            if ( $gates > 1 )
                $warnings[] = array( 'key' => self::GATE_TWICE, 'target_type' => 'trigger', 'target_id' => 'content/publish/before',
                                     'params' => array( 'count' => $gates ) );
            if ( $gates === 0 )
                continue;
            foreach ( $approvals as $event )
            {
                // Event sections: "-1" or empty means every section (D:add-workflow-admin-ui/8).
                $ids = array_filter( array_map( 'trim', explode( ',', $event['sections'] ) ), 'strlen' );
                $all = !$ids || in_array( '-1', $ids, true );
                foreach ( $rules as $rule )
                {
                    if ( !$rule->enabled || !( $all || $rule->section === 0 || in_array( (string) $rule->section, $ids, true ) ) )
                        continue;
                    $warnings[] = array( 'key' => self::DOUBLE_APPROVAL, 'target_type' => 'rule', 'target_id' => (string) $rule->id,
                                         'params' => array( 'class' => $rule->class, 'event' => (int) $event['id'] ) );
                }
            }
        }
        return array( 'triggers' => $rows, 'warnings' => $warnings );
    }
}
