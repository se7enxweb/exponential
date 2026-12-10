<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Change gate: trigger content/delete, move, hide and removelocation (before). A bound request starts the workflow of
 * each affected object and waits for the workflow cron run; a published stage approves, a closed stage refuses.
 * D:add-workflow-content-change-gates/4
 */
class expWorkflowChangeGateType extends eZWorkflowEventType
{
    const WORKFLOW_TYPE_STRING = 'expworkflowchangegate';

    const OPERATIONS = array( 'delete', 'move', 'hide', 'removelocation' );

    /** start enters a stage the decision handles; more rounds than that is a loop. */
    const MAX_ROUNDS = 3;

    public function __construct()
    {
        parent::__construct( self::WORKFLOW_TYPE_STRING, ezpI18n::tr( 'extension/expworkflow', 'Workflow change gate' ) );
        $this->setTriggerTypes( array( 'content' => array(
            'delete' => array( 'before' ), 'move' => array( 'before' ),
            'hide' => array( 'before' ), 'removelocation' => array( 'before' ) ) ) );
    }

    public function execute( $process, $event )
    {
        try
        {
            return $this->gate( $process );
        }
        catch ( Throwable $e )
        {
            // An error must not abort the cron loop or carry the change out: fail closed. D:add-workflow-content-change-gates/4
            eZDebug::writeError( 'expworkflow change gate: ' . get_class( $e ) . ': ' . $e->getMessage(), __METHOD__ );
            $this->errorNote( $process );
            return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
        }
    }

    /** Notes gate_error on the instances of the process, if any; never throws. */
    protected function errorNote( $process )
    {
        try
        {
            $parameters = (array) $process->attribute( 'parameter_list' );
            $repository = new expWorkflowDbInstanceRepository();
            foreach ( $this->instancesOfProcess( (int) $process->attribute( 'id' ), (string) ( $parameters['module_function'] ?? '' ) ) as $instance )
                $this->note( $repository, $instance, (int) $process->attribute( 'user_id' ), 'gate_error' );
        }
        catch ( Throwable $ignored )
        {
            // the logged error is the one to report
        }
    }

    protected function gate( $process )
    {
        $parameters = (array) $process->attribute( 'parameter_list' );
        $operation = (string) ( $parameters['module_function'] ?? '' );
        if ( !in_array( $operation, self::OPERATIONS, true ) )
        {
            eZDebug::writeError( "expworkflow change gate: not a change operation: '$operation'", __METHOD__ );
            return eZWorkflowType::STATUS_ACCEPTED;
        }

        // First run: the requesting user. Later runs come from cron, where nobody is logged in.
        if ( (int) $process->attribute( 'user_id' ) === 0 )
            $process->setAttribute( 'user_id', eZUser::currentUser()->id() );
        $userId = (int) $process->attribute( 'user_id' );
        $processId = (int) $process->attribute( 'id' );

        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );

        // One decision per affected object, then the request's outcome. D:add-workflow-content-change-gates/6
        list( $groups, $preconditions ) = $this->targets( $operation, $parameters );
        $instances = $this->instancesOfProcess( $processId, $operation );
        if ( !$preconditions && !$instances && $this->unresolvable( $operation, $parameters ) )
        {
            // Nothing to decide on: the request names a node that cannot be read. Fail closed. D:add-workflow-content-change-gates/7
            eZDebug::writeError( 'expworkflow change gate: a named node does not exist', __METHOD__ );
            return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
        }
        foreach ( $instances as $objectId => $instance )
        {
            if ( !isset( $groups[$objectId] ) )
            {
                $groups[$objectId] = array( 'nodes' => array(), 'hidden' => false );
                $preconditions = false; // the node of a held object is gone
            }
        }

        $situations = array();
        foreach ( $groups as $objectId => $group )
            $situations[$objectId] = $this->situation( $repository, $operation, $objectId, $group, $instances[$objectId] ?? null, $preconditions, $parameters );

        // A refusal already known is not worth starting the other workflows for.
        $refused = false;
        foreach ( $situations as $situation )
            $refused = $refused || $situation['decision']['outcome'] === expWorkflowChangeGateDecision::OUTCOME_CANCEL;

        $outcomes = array();
        foreach ( $situations as $objectId => $situation )
        {
            $outcomes[] = $this->resolveObject( $repository, $engine, $operation, $objectId, $groups[$objectId], $situation, $refused, $processId, $userId, $parameters, $preconditions );
        }

        $final = $outcomes ? expWorkflowChangeGateDecision::combine( $outcomes ) : expWorkflowChangeGateDecision::OUTCOME_ACCEPT;
        switch ( expWorkflowChangeGateDecision::statusName( $final ) )
        {
            case 'deferred':
                return eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT;
            case 'cancelled':
                $this->cancelSiblings( $repository, $engine, $processId, $operation, $userId );
                // The requester hears of the refusal, once per process. D:add-notification-channels/14
                try
                {
                    expWorkflowNotifications::instance()->gateRefused( $operation, array_keys( $groups ), $userId, $processId );
                }
                catch ( Throwable $e )
                {
                    // a notification never changes the gate's answer
                }
                return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
        }
        // Cron resumes the operation with nobody logged in; the kernel re-checks the requester's remove right then.
        // D:add-workflow-content-change-gates/6
        if ( !$this->actAsRequester( $userId ) )
        {
            eZDebug::writeError( "expworkflow change gate: requester $userId is gone or disabled, operation cancelled", __METHOD__ );
            return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
        }
        return eZWorkflowType::STATUS_ACCEPTED;
    }

    /** Fail closed: a requester who no longer exists or is disabled does not get the operation carried out. */
    protected function actAsRequester( $userId )
    {
        if ( $userId <= 0 || (int) eZUser::currentUser()->id() === $userId )
            return true;
        $user = eZUser::fetch( $userId );
        if ( !( $user instanceof eZUser ) || !$user->isEnabled() )
            return false;
        eZUser::setCurrentlyLoggedInUser( $user, $userId );
        return true;
    }

    /**
     * @return array [ objectId => array( nodes => eZContentObjectTreeNode[], hidden => bool ), preconditionsHold ].
     *               D7: every named node exists; hide: the node is visible; move: the new parent exists.
     */
    protected function targets( $operation, array $parameters )
    {
        $ids = array();
        switch ( $operation )
        {
            case 'delete': $ids = (array) ( $parameters['node_id_list'] ?? array() ); break;
            case 'removelocation': $ids = (array) ( $parameters['node_list'] ?? array() ); break;
            default: $ids = array( $parameters['node_id'] ?? 0 );
        }
        $holds = true;
        $groups = array();
        foreach ( array_unique( array_map( 'intval', $ids ) ) as $nodeId )
        {
            $node = $nodeId > 0 ? $this->fetchNode( $nodeId ) : null;
            if ( !$node instanceof eZContentObjectTreeNode )
            {
                $holds = false;
                continue;
            }
            $objectId = (int) $node->attribute( 'contentobject_id' );
            $groups[$objectId]['nodes'][] = $node;
            $groups[$objectId]['hidden'] = (bool) $node->attribute( 'is_hidden' );
            if ( $operation === 'hide' && $node->attribute( 'is_hidden' ) )
                $holds = false;
        }
        if ( $operation === 'move' && !$this->fetchNode( (int) ( $parameters['new_parent_node_id'] ?? 0 ) ) )
            $holds = false;
        return array( $groups, $holds );
    }

    /**
     * A node without the language filter: an object outside the siteaccess languages is still gated. The language
     * mode is put back afterwards. D:add-workflow-content-change-gates/5
     */
    protected function fetchNode( $nodeId )
    {
        if ( (int) $nodeId <= 0 )
            return null;
        $previous = !empty( $GLOBALS['eZContentLanguageCronjobMode'] );
        eZContentLanguage::setCronjobMode( true );
        try
        {
            $node = eZContentObjectTreeNode::fetch( (int) $nodeId );
        }
        finally
        {
            eZContentLanguage::setCronjobMode( $previous );
        }
        return $node instanceof eZContentObjectTreeNode ? $node : null;
    }

    /** @return bool whether a node named by the request, or the new parent of a move, cannot be read */
    protected function unresolvable( $operation, array $parameters )
    {
        switch ( $operation )
        {
            case 'delete': $ids = (array) ( $parameters['node_id_list'] ?? array() ); break;
            case 'removelocation': $ids = (array) ( $parameters['node_list'] ?? array() ); break;
            default: $ids = array( $parameters['node_id'] ?? 0 );
        }
        foreach ( $ids as $id )
        {
            if ( !$this->fetchNode( (int) $id ) )
                return true;
        }
        return $operation === 'move' && !$this->fetchNode( (int) ( $parameters['new_parent_node_id'] ?? 0 ) );
    }

    /** @return expWorkflowInstance[] objectId => the newest instance of this process for the object */
    protected function instancesOfProcess( $processId, $operation )
    {
        $out = array();
        if ( $processId <= 0 )
            return $out;
        $rows = eZDB::instance()->arrayQuery( 'SELECT * FROM expwf_instance WHERE process_id = ' . (int) $processId
            . " AND operation = '" . eZDB::instance()->escapeString( $operation ) . "' ORDER BY id ASC" );
        foreach ( (array) $rows as $row )
            $out[(int) $row['object_id']] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    /** @return array facts (for the binding), instance, definition, decision */
    protected function situation( expWorkflowDbInstanceRepository $repository, $operation, $objectId, array $group, $instance, $preconditions, array $parameters )
    {
        $definition = $instance ? $this->definition( $instance ) : null;
        $stage = $definition ? $definition->stage( $instance->stage ) : null;
        $facts = $this->facts( $operation, $objectId, $group, $parameters );
        $bound = false;
        $otherRunning = false;
        if ( !$instance )
        {
            $bound = $facts !== null && $this->boundDefinition( $facts ) !== null;
            $otherRunning = $bound && $repository->runningForOperation( $objectId, $operation ) !== null;
        }
        $decision = expWorkflowChangeGateDecision::decide( array(
            'operation' => $operation,
            'instance' => $instance ? array( 'stage' => $instance->stage, 'status' => $instance->status, 'processId' => $instance->processId ) : null,
            'stageKind' => (string) ( $stage['kind'] ?? '' ),
            'bound' => $bound,
            'otherRunning' => $otherRunning,
            // Only the request itself reveals; a held hide is checked by the precondition. D:add-workflow-content-change-gates/7
            'nodeHidden' => !$instance && $operation === 'hide' && !empty( $group['hidden'] ),
            'preconditionsHold' => $preconditions,
        ) );
        return array( 'facts' => $facts, 'instance' => $instance, 'definition' => $definition, 'decision' => $decision );
    }

    /** @return array|null facts of one object (D5): its class, section, language, the paths of its nodes, for a move the new parent's */
    protected function facts( $operation, $objectId, array $group, array $parameters )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        if ( !$object )
            return null;
        $paths = array();
        foreach ( (array) ( $group['nodes'] ?? array() ) as $node )
            $paths[] = $node->attribute( 'path_string' );
        if ( $operation === 'move' )
        {
            $parent = $this->fetchNode( (int) ( $parameters['new_parent_node_id'] ?? 0 ) );
            if ( $parent )
                $paths[] = $parent->attribute( 'path_string' );
        }
        return array( 'class' => $object->attribute( 'class_identifier' ), 'paths' => $paths,
                      'section' => (int) $object->attribute( 'section_id' ), 'language' => (string) $object->attribute( 'initial_language_code' ),
                      'objectId' => (int) $objectId, 'version' => (int) $object->attribute( 'current_version' ), 'operation' => $operation );
    }

    /** @return string accept, defer or cancel for one object; starts its workflow when the table says start */
    protected function resolveObject( expWorkflowDbInstanceRepository $repository, expWorkflowEngine $engine, $operation, $objectId,
        array $group, array $situation, $refused, $processId, $userId, array $parameters, $preconditions )
    {
        $round = 0;
        $instance = $situation['instance'];
        $decision = $situation['decision'];
        while ( $decision['outcome'] === expWorkflowChangeGateDecision::OUTCOME_START )
        {
            if ( $refused || $round++ >= self::MAX_ROUNDS )
                return expWorkflowChangeGateDecision::OUTCOME_CANCEL;
            $resolved = $this->boundDefinition( $situation['facts'] );
            try
            {
                $started = $engine->start( $resolved['rules'], $situation['facts'], $resolved['lookup'],
                    array( 'objectId' => $objectId, 'version' => $situation['facts']['version'], 'language' => $situation['facts']['language'],
                           'userId' => $userId, 'access' => array( 'accessWord' => 'yes' ),
                           'operation' => $operation, 'operationArgs' => $this->operationArgs( $operation, $group, $parameters ) ) );
            }
            catch ( Throwable $e )
            {
                // An error must not carry the change out: fail closed. D:add-workflow-content-change-gates/4
                eZDebug::writeError( 'expworkflow change gate: ' . get_class( $e ) . ': ' . $e->getMessage(), __METHOD__ );
                return expWorkflowChangeGateDecision::OUTCOME_CANCEL;
            }
            if ( !$started->ok )
                return expWorkflowChangeGateDecision::OUTCOME_CANCEL;
            $instance = $started->instance;
            // The cron re-run finds the instance through the process.
            $instance->processId = $processId;
            $repository->saveFields( $instance, array( 'processId' ) );
            $definition = $this->definition( $instance );
            $stage = $definition ? $definition->stage( $instance->stage ) : null;
            $decision = expWorkflowChangeGateDecision::decide( array(
                'operation' => $operation,
                'instance' => array( 'stage' => $instance->stage, 'status' => $instance->status, 'processId' => $instance->processId ),
                'stageKind' => (string) ( $stage['kind'] ?? '' ),
                'preconditionsHold' => $preconditions,
            ) );
        }

        if ( $decision['note'] !== '' )
        {
            // already_held names the instance that holds the object, the others the one of this process.
            $target = $instance ?: $repository->runningForOperation( $objectId, $operation );
            if ( $target )
                $this->note( $repository, $target, $userId, $decision['note'] );
        }
        return $decision['outcome'];
    }

    /** The kernel parameters of this object's part of the request, for display and the precondition check. */
    protected function operationArgs( $operation, array $group, array $parameters )
    {
        $ids = array_map( static function ( $node ) { return (int) $node->attribute( 'node_id' ); }, (array) $group['nodes'] );
        switch ( $operation )
        {
            case 'delete':
                return array( 'node_id_list' => $ids, 'move_to_trash' => (int) ( $parameters['move_to_trash'] ?? 1 ) );
            case 'removelocation':
                return array( 'node_list' => $ids );
            case 'move':
                return array( 'node_id' => $ids ? $ids[0] : 0, 'new_parent_node_id' => (int) ( $parameters['new_parent_node_id'] ?? 0 ) );
        }
        return array( 'node_id' => $ids ? $ids[0] : 0 );
    }

    /** A refused request drops the workflows it started for the other objects. D:add-workflow-content-change-gates/6 */
    protected function cancelSiblings( expWorkflowDbInstanceRepository $repository, expWorkflowEngine $engine, $processId, $operation, $userId )
    {
        foreach ( $this->instancesOfProcess( $processId, $operation ) as $instance )
        {
            if ( !$instance->isRunning() )
                continue;
            $definition = $this->definition( $instance );
            if ( !$definition )
                continue;
            try
            {
                $engine->cancel( $instance, $definition, $userId, 'request_refused' );
            }
            catch ( Throwable $e )
            {
                eZDebug::writeError( 'expworkflow change gate: ' . get_class( $e ) . ': ' . $e->getMessage(), __METHOD__ );
            }
        }
    }

    protected function note( expWorkflowDbInstanceRepository $repository, expWorkflowInstance $instance, $userId, $note )
    {
        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $instance->id;
        $entry->fromStage = $instance->stage;
        $entry->toStage = $instance->stage;
        $entry->firedBy = 'system';
        $entry->userId = (int) $userId;
        $entry->note = $note;
        $entry->created = time();
        $repository->appendHistory( $entry );
    }

    /** @return expWorkflowDefinition|null the definition the instance is pinned to */
    protected function definition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    /** @return array|null rules and lookup for engine->start(), or null when no rule binds a published workflow */
    protected function boundDefinition( array $facts )
    {
        $store = new expWorkflowDefinitionStore();
        $rules = ( new expWorkflowBindingStore() )->listRules();
        $lookup = static function ( $identifier ) use ( $store ) {
            $row = $store->fetch( $identifier );
            return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
        };
        $rule = ( new expWorkflowBindingResolver() )->resolve( $rules, $facts, static function ( $identifier ) use ( $lookup ) {
            return $lookup( $identifier ) !== null;
        } );
        return $rule === null ? null : array( 'rules' => $rules, 'lookup' => $lookup );
    }
}

eZWorkflowEventType::registerEventType( expWorkflowChangeGateType::WORKFLOW_TYPE_STRING, 'expWorkflowChangeGateType' );
