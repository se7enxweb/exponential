<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Job type `expworkflow.check`: fires the first fact transition (definition order) that holds for one instance, as the
 * system user. Payload `{instance, stage, entered}` checks one instance; payload `{object, states, user}` first starts
 * the workflows bound to the assigned states, then checks every running instance of the object. Fact transitions are
 * `state` (held object state) and `condition` (tests over the instance version's attributes).
 * D:add-workflow-object-state-trigger/3, /5, D:add-workflow-condition-transitions/4
 */
class expWorkflowCheckHandler extends expQueueHandlerBase
{
    /** @var expWorkflowInstanceRepository|null */
    protected $repository;

    /** @var expWorkflowEngine|null */
    protected $engine;

    /** @var callable|null expWorkflowInstance => expWorkflowDefinition|null */
    protected $definitionOf;

    /** @var int|null */
    protected $systemUserId;

    /** @var expWorkflowContentFacts|null */
    protected $facts;

    /** @var callable|null ( objectId, 'group/state', userId ) => expWorkflowInstance|null; tests pass a fake */
    protected $starter;

    /** Without arguments everything comes from the database and the ini; tests pass fakes. */
    public function __construct( ?expWorkflowInstanceRepository $repository = null, ?expWorkflowEngine $engine = null,
                                 ?callable $definitionOf = null, $systemUserId = null, ?expWorkflowContentFacts $facts = null,
                                 ?callable $starter = null )
    {
        $this->repository = $repository;
        $this->engine = $engine;
        $this->definitionOf = $definitionOf;
        $this->systemUserId = $systemUserId;
        $this->facts = $facts;
        $this->starter = $starter;
    }

    public function run( expQueueJob $job, expQueueContext $context )
    {
        return $this->execute( $job->payloadArray() );
    }

    public function describe( expQueueJob $job )
    {
        return 'Workflow check';
    }

    /**
     * @param array $payload instance (uuid), stage (id), entered (int); or object (id), states (list), user (id)
     * @return expQueueResult
     */
    public function execute( array $payload )
    {
        if ( isset( $payload['object'] ) && is_numeric( $payload['object'] ) )
            return $this->executeObject( $payload );
        if ( !isset( $payload['instance'] ) || !is_scalar( $payload['instance'] ) )
            return expQueueResult::done( array(), 'unsupported payload' );
        $stage = isset( $payload['stage'] ) && is_scalar( $payload['stage'] ) ? (string) $payload['stage'] : '';
        $entered = isset( $payload['entered'] ) && is_numeric( $payload['entered'] ) ? (int) $payload['entered'] : 0;
        return $this->guard( function () use ( $payload, $stage, $entered )
        {
            return $this->checkInstance( (string) $payload['instance'], $stage, $entered );
        } );
    }

    /**
     * State assignment: the starts first, in the order given, then one evaluation per running instance of the object.
     * Starting does not ask the start policy; the rule is the administrator's decision. D:add-workflow-object-state-trigger/5
     */
    protected function executeObject( array $payload )
    {
        $objectId = (int) $payload['object'];
        $userId = isset( $payload['user'] ) && is_numeric( $payload['user'] ) ? (int) $payload['user'] : 0;
        $states = array();
        foreach ( (array) ( $payload['states'] ?? array() ) as $state )
        {
            if ( is_string( $state ) && expWorkflowBinding::parseStartState( $state ) !== null )
                $states[] = $state;
        }
        $started = 0;
        $fired = 0;
        $failure = null;
        foreach ( $states as $state )
        {
            $result = $this->guard( function () use ( $objectId, $state, $userId, &$started )
            {
                // A stale assignment or a late retry: the object no longer holds the state. D:add-workflow-object-state-trigger/5
                $facts = $this->facts ?? new expWorkflowKernelContentFacts();
                if ( in_array( $state, $facts->objectStates( $objectId ), true ) && $this->startFor( $objectId, $state, $userId ) )
                    $started++;
                return expQueueResult::done();
            } );
            if ( $result->outcome !== expQueueResult::DONE )
                $failure = $failure ?? $result;
        }
        $uuids = array();
        $repository = null;
        $result = $this->guard( function () use ( $objectId, &$uuids, &$repository )
        {
            $repository = $this->repository ?? new expWorkflowDbInstanceRepository();
            foreach ( $repository->allRunningForObject( $objectId ) as $instance )
                $uuids[] = $instance->uuid;
            return expQueueResult::done();
        } );
        if ( $result->outcome !== expQueueResult::DONE )
            return $result;
        foreach ( $uuids as $uuid )
        {
            // Whatever stage it is in now; the instance lock decides. D:add-workflow-object-state-trigger/3
            $result = $this->guard( function () use ( $uuid )
            {
                return $this->checkInstance( $uuid, null, null );
            } );
            if ( $result->outcome !== expQueueResult::DONE )
                $failure = $failure ?? $result;
            elseif ( !empty( $result->data['fired'] ) )
                $fired++;
        }
        return $failure ?? expQueueResult::done( array( 'started' => $started, 'fired' => $fired ) );
    }

    /**
     * @return bool whether a workflow was started
     */
    protected function startFor( $objectId, $state, $userId )
    {
        if ( $this->starter !== null )
            return call_user_func( $this->starter, (int) $objectId, (string) $state, (int) $userId ) !== null;
        $object = eZContentObject::fetch( (int) $objectId );
        // The current version: the published one, or the only draft of a never published object. D:add-workflow-object-state-trigger/6
        $version = $object ? $object->currentVersion() : false;
        if ( !$object || !$version )
            return false;
        // Neither published nor draft (archived, trashed): nothing to start on. D:add-workflow-object-state-trigger/5
        if ( !in_array( (int) $object->attribute( 'status' ), array( eZContentObject::STATUS_PUBLISHED, eZContentObject::STATUS_DRAFT ), true ) )
            return false;
        $facts = expWorkflowKernelBindingFacts::forVersion( $object, $version, $state );
        $store = new expWorkflowDefinitionStore();
        $stateGroup = (string) ( expWorkflowBinding::parseStartState( $state )['group'] ?? '' );
        $lookup = static function ( $identifier ) use ( $store, $stateGroup )
        {
            $row = $store->fetch( $identifier );
            if ( !$row )
                return null;
            $definition = expWorkflowDefinition::fromJson( $row['body'] );
            // The workflow's own stage group never starts it: that is drift. D:add-workflow-object-state-trigger/5
            return expWorkflowStateSync::groupIdentifier( $definition ) === $stateGroup ? null : array( 'id' => (int) $row['id'], 'definition' => $definition );
        };
        $repository = $this->repository ?? new expWorkflowDbInstanceRepository();
        $engine = $this->engine ?? new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $result = $engine->start( ( new expWorkflowBindingStore() )->listRules(), $facts, $lookup,
            array( 'objectId' => (int) $objectId, 'version' => (int) $facts['version'], 'language' => $facts['language'],
                   'userId' => (int) $userId, 'access' => array( 'accessWord' => 'yes' ) ) );
        if ( !$result->ok || $result->instance === null )
            return false; // already_running and no_binding end silently
        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $result->instance->id;
        $entry->fromStage = $result->instance->stage;
        $entry->toStage = $result->instance->stage;
        $entry->transition = '';
        $entry->firedBy = 'state';
        $entry->kind = 'fire';
        $entry->userId = (int) $userId;
        $entry->note = 'state_start:' . $state;
        $entry->created = time();
        $repository->appendHistory( $entry );
        return true;
    }

    /**
     * @param string|null $stage null: the instance may be in any stage (object payload)
     * @param int|null $entered
     */
    protected function checkInstance( $uuid, $stage, $entered )
    {
        $facts = $this->facts;
        if ( $facts === null )
            $facts = new expWorkflowKernelContentFacts();

        $repository = $this->repository ?? new expWorkflowDbInstanceRepository();
        $engine = $this->engine ?? new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $userId = $this->systemUserId ?? (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );

        // A concurrent change reloads the instance; it may then have moved on. D:add-workflow-object-state-trigger/3
        for ( $attempt = 0; $attempt < 3; $attempt++ )
        {
            $instance = $repository->loadByUuid( $uuid );
            if ( !$this->isCurrent( $instance, $stage, $entered ) )
                return expQueueResult::done( array(), 'instance moved on' );
            $result = $repository->transaction( function () use ( $repository, $engine, $facts, $instance, $stage, $entered, $userId )
            {
                $repository->lockInstance( $instance->id );
                // Re-read after the lock: what was read before it may be stale. D:add-workflow-object-state-trigger/3
                $fresh = $repository->loadByUuid( $instance->uuid );
                if ( !$this->isCurrent( $fresh, $stage, $entered ) )
                    return null;
                $definition = $this->definitionOf !== null ? call_user_func( $this->definitionOf, $fresh ) : $this->loadDefinition( $fresh );
                if ( $definition === null )
                    throw new expQueuePermanentException( "definition of instance {$fresh->uuid} not found", 'not_found' );
                // Facts are read lazily and at most once per evaluation. D:add-workflow-condition-transitions/4
                $held = null;
                $versionFacts = null;
                $transition = expWorkflowFactTransitions::firstHolding( $definition, $fresh->stage, function ( array $t ) use ( $facts, $fresh, &$held, &$versionFacts )
                {
                    if ( ( $t['by'] ?? null ) === 'condition' )
                    {
                        $versionFacts = $versionFacts ?? $facts->versionFacts( $fresh->objectId, $fresh->version );
                        return expWorkflowCondition::holds( $t['when'] ?? null, $versionFacts );
                    }
                    $held = $held ?? $facts->objectStates( $fresh->objectId );
                    return in_array( ( $t['state']['group'] ?? '' ) . '/' . ( $t['state']['state'] ?? '' ), $held, true );
                } );
                if ( $transition === null )
                    return 'nothing holds';
                return $engine->fire( $fresh, $definition, (string) $transition['id'], (string) $transition['by'], array( 'userId' => $userId, 'comment' => '' ) );
            } );
            if ( $result === null )
                return expQueueResult::done( array(), 'instance moved on' );
            if ( $result === 'nothing holds' )
                return expQueueResult::done( array(), 'nothing holds' );
            if ( $result->ok )
                return expQueueResult::done( array( 'fired' => true ) );
            if ( $result->reason !== 'stale' )
                return expQueueResult::done( array( 'refused' => $result->reason ), 'instance moved on' );
        }
        // Still stale: the next event, entry or sweep checks again.
        return expQueueResult::done( array(), 'stale' );
    }

    /** Runs the work and turns what it throws into the queue result the handler contract wants. */
    protected function guard( callable $work )
    {
        try
        {
            return $work();
        }
        catch ( expQueueCancelledException $e )
        {
            throw $e;
        }
        catch ( expQueuePermanentException $e )
        {
            return expQueueResult::fail( $e->getMessage(), $e->errorClass );
        }
        catch ( expQueueRetryableException $e )
        {
            return expQueueResult::retry( $e->getMessage(), $e->retryAfter, $e->errorClass !== '' ? $e->errorClass : 'retryable' );
        }
        catch ( Throwable $e )
        {
            return expQueueResult::retry( $e->getMessage() );
        }
    }

    protected function isCurrent( ?expWorkflowInstance $instance, $stage, $entered )
    {
        if ( $instance === null || !$instance->isRunning() )
            return false;
        return $stage === null || ( $instance->stage === $stage && (int) $instance->entered === (int) $entered );
    }

    protected function loadDefinition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }
}
