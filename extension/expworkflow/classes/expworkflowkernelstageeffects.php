<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Stage effects on the kernel: object state now, tasks and timers. D:add-workflow-runtime/1
 */
class expWorkflowKernelStageEffects implements expWorkflowStageEffects
{
    /** @var expWorkflowQueue|null */
    protected $queue;

    /** @var expWorkflowActionRegistry|null */
    protected $registry;

    /** @var expWorkflowHookDispatcher|null */
    protected $dispatcher;

    /** @var expWorkflowInstanceRepository|null */
    protected $repository;

    /** Without arguments the queue is expqueue and the registry comes from the ini; tests pass fakes. */
    public function __construct( ?expWorkflowQueue $queue = null, ?expWorkflowActionRegistry $registry = null,
                                 ?expWorkflowHookDispatcher $dispatcher = null, ?expWorkflowInstanceRepository $repository = null )
    {
        $this->queue = $queue;
        $this->registry = $registry;
        $this->dispatcher = $dispatcher;
        $this->repository = $repository;
    }

    public function prepare( expWorkflowDefinition $definition )
    {
        expWorkflowStateSync::ensure( $definition );
    }

    public function setState( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        expWorkflowStateSync::setState( $instance->objectId, $definition, isset( $stage['id'] ) ? $stage['id'] : '' );
    }

    /** Item for the stage's assignees; the instance row keeps its id in collab_id. D:add-workflow-runtime/9 */
    public function openTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        if ( !expWorkflowTaskLogic::hasTask( $stage ) || (int) $instance->id <= 0 )
            return;
        // The author is the user whose publish started the instance; the first firing user otherwise.
        eZCollaborationItemHandler::instantiate( 'expworkflow' ); // loads the handler class from collaboration/
        $author = (int) eZUser::currentUser()->attribute( 'contentobject_id' );
        $item = expWorkflowCollaborationHandler::createTask( $instance, $stage, $author,
            ( new expWorkflowDbInstanceRepository() )->reviewers( $instance->id, $stage['id'] ) ); // D:add-workflow-review-options/5
        if ( !$item )
            return;
        $instance->collabId = (int) $item->attribute( 'id' );
        eZDB::instance()->query( 'UPDATE expwf_instance SET collab_id = ' . $instance->collabId . ' WHERE id = ' . (int) $instance->id );
        // The approvers hear of the task; the emitter swallows every failure. D:add-notification-channels/14
        try
        {
            $notifications = expWorkflowNotifications::instance();
            if ( $notifications->available() )
            {
                $approvers = array();
                foreach ( eZCollaborationItemParticipantLink::fetchParticipantList( array( 'item_id' => $instance->collabId ) ) as $link )
                {
                    if ( (int) $link->ParticipantRole === eZCollaborationItemParticipantLink::ROLE_APPROVER )
                        $approvers[] = (int) $link->ParticipantID;
                }
                $notifications->taskOpened( $instance, $approvers, $instance->collabId );
            }
        }
        catch ( Throwable $e )
        {
            // a notification never breaks the stage
        }
    }

    /**
     * At the call the instance is already in the target stage: its kind gives the outcome. A cancelled instance stays
     * in its stage; its item gets the outcome `cancelled`.
     */
    public function closeTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        if ( (int) $instance->collabId <= 0 )
            return;
        eZCollaborationItemHandler::instantiate( 'expworkflow' );
        expWorkflowCollaborationHandler::closeTask( $instance->collabId, $instance->status === 'cancelled'
            ? expWorkflowTaskLogic::OUTCOME_CANCELLED : expWorkflowTaskLogic::outcome( $definition, $instance->stage ) );
        $instance->collabId = 0;
        eZDB::instance()->query( 'UPDATE expwf_instance SET collab_id = 0 WHERE id = ' . (int) $instance->id );
    }

    /**
     * expwf_timer has no stage column: the timers of a stage are the pending rows of this instance whose
     * transition leaves it. Rows become cancelled; their queue job is cancelled only if expqueue is installed.
     */
    public function cancelTimers( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        // Leave-stage hook (the engine is the only caller). wait_job is cleared; the watcher is not cancelled: the queue
        // port cannot look it up and expwf_instance keeps no watcher uuid, so the watcher ends itself `done` ("instance
        // moved on") when wait_job no longer matches. D:add-workflow-jobs-and-timers/4
        if ( $instance->waitJob !== '' && (int) $instance->id > 0 )
        {
            $instance->waitJob = '';
            eZDB::instance()->query( "UPDATE expwf_instance SET wait_job = '' WHERE id = " . (int) $instance->id );
        }
        $ids = self::leavingTransitionIds( $definition, isset( $stage['id'] ) ? (string) $stage['id'] : '' );
        if ( !$ids || (int) $instance->id <= 0 )
            return;
        $db = eZDB::instance();
        $in = array();
        foreach ( $ids as $id )
            $in[] = "'" . $db->escapeString( $id ) . "'";
        $where = 'instance_id = ' . (int) $instance->id . " AND state = 'pending' AND transition IN ( " . implode( ', ', $in ) . ' )';
        $rows = $db->arrayQuery( 'SELECT id, job_uuid FROM expwf_timer WHERE ' . $where );
        if ( !is_array( $rows ) || !$rows )
            return;
        $db->query( "UPDATE expwf_timer SET state = 'cancelled' WHERE " . $where );
        if ( !class_exists( 'expQueue' ) )
            return;
        foreach ( $rows as $row )
        {
            $uuid = isset( $row['job_uuid'] ) ? (string) $row['job_uuid'] : '';
            // cancel() returns null for an unknown or already finished job, which is the wanted end state; errors propagate.
            if ( $uuid !== '' )
                expQueue::cancel( $uuid, 'workflow stage left' );
        }
    }

    /** One pending expwf_timer row and one expworkflow.timer job per timer transition leaving the stage. D:add-workflow-jobs-and-timers/5 */
    public function scheduleTimers( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        if ( (int) $instance->id <= 0 )
            return;
        $db = eZDB::instance();
        $planner = new expWorkflowTimerPlanner( $this->queue ?: new expWorkflowExpQueue(),
            (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' ),
            static function ( expWorkflowInstance $i, $attribute )
            {
                $object = eZContentObject::fetch( (int) $i->objectId );
                $version = $object ? $object->version( (int) $i->version ) : false;
                $map = $version ? $version->dataMap() : array();
                if ( !isset( $map[$attribute] ) )
                {
                    // Treated as empty, so the fallback applies. D:add-workflow-jobs-and-timers/5
                    eZDebug::writeWarning( "expworkflow: timer attribute '$attribute' missing", __METHOD__ );
                    return null;
                }
                return $map[$attribute]->attribute( 'data_int' );
            },
            static function ( expWorkflowInstance $i, $transition, $due, $kind ) use ( $db )
            {
                $db->query( 'INSERT INTO expwf_timer ( instance_id, transition, due, job_uuid, state, kind ) VALUES ( '
                    . (int) $i->id . ", '" . $db->escapeString( $transition ) . "', " . (int) $due . ", '', 'pending', '" . $db->escapeString( $kind ) . "' )" );
                return (int) $db->lastSerialID( 'expwf_timer', 'id' );
            },
            static function ( $rowId, $uuid ) use ( $db )
            {
                $db->query( "UPDATE expwf_timer SET job_uuid = '" . $db->escapeString( $uuid ) . "' WHERE id = " . (int) $rowId );
            } );
        $planner->schedule( $instance, $definition->transitions(), isset( $stage['id'] ) ? (string) $stage['id'] : '' );
    }

    /**
     * One expworkflow.check job per entry, only for a stage with a fact transition; the key holds the entry time, so a
     * second entry into the stage queues again. D:add-workflow-object-state-trigger/4
     */
    public function scheduleChecks( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        $stageId = isset( $stage['id'] ) ? (string) $stage['id'] : '';
        if ( (int) $instance->id <= 0 || !self::hasFactTransition( $definition, $stageId ) )
            return;
        $queue = $this->queue ?: new expWorkflowExpQueue();
        if ( !$queue->available() )
        {
            // The cron sweep still covers the stage. D:add-workflow-object-state-trigger/4
            eZDebug::writeWarning( "expworkflow: expqueue is not available, no entry check for instance {$instance->uuid}", __METHOD__ );
            return;
        }
        $queue->enqueue( 'expworkflow.check', array( 'instance' => $instance->uuid, 'stage' => $stageId, 'entered' => (int) $instance->entered ),
            array( 'idempotency_key' => 'expwf:check:' . $instance->uuid . ':' . $stageId . ':' . (int) $instance->entered,
                   'user_id' => (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' ) ) );
    }

    /** @return bool a transition leaving the stage has a fact kind */
    public static function hasFactTransition( expWorkflowDefinition $definition, $stageId )
    {
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['from'] ?? null ) === $stageId && expWorkflowFactTransitions::isFactKind( $transition['by'] ?? null ) )
                return true;
        }
        return false;
    }

    /**
     * One expworkflow.join job per finished child; the key holds parent, entry and child, so a retry of the fire does
     * not queue twice. D:add-workflow-translation-join/5
     */
    public function childFinished( expWorkflowInstance $child )
    {
        if ( (int) $child->parentId <= 0 )
            return;
        $queue = $this->queue ?: new expWorkflowExpQueue();
        if ( !$queue->available() )
        {
            // The sweep covers the round. D:add-workflow-translation-join/5
            eZDebug::writeWarning( "expworkflow: expqueue is not available, no join check for parent {$child->parentId}", __METHOD__ );
            return;
        }
        $queue->enqueue( 'expworkflow.join', array( 'parent' => (int) $child->parentId, 'entered' => (int) $child->parentEntered ),
            array( 'idempotency_key' => 'expwf:join:' . (int) $child->parentId . ':' . (int) $child->parentEntered . ':' . (int) $child->id,
                   'user_id' => (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' ) ) );
    }

    /** Enqueues the transition's actions, then the stage's on_enter. D:add-workflow-jobs-and-timers/2 */
    public function runActions( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, array $context = array() )
    {
        $planner = new expWorkflowActionPlanner( $this->queue ?: new expWorkflowExpQueue(),
            $this->registry ?: expWorkflowActionRegistry::fromIni(),
            (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' ),
            static function ( expWorkflowInstance $i )
            {
                if ( (int) $i->id > 0 )
                    eZDB::instance()->query( "UPDATE expwf_instance SET wait_job = '" . eZDB::instance()->escapeString( $i->waitJob ) . "' WHERE id = " . (int) $i->id );
            } );
        $planner->enqueue( $instance, $stage, $context );
        $this->notifyHooks( $instance, $context );
    }

    /**
     * Last step after runActions(): queues the hooks whose events match the fired history entry. No entry (start()) means
     * no event to subscribe to. D:add-workflow-webhooks-and-importers/5
     */
    public function notifyHooks( expWorkflowInstance $instance, array $context )
    {
        $historyId = (int) ( $context['historyId'] ?? 0 );
        if ( $historyId <= 0 )
            return;
        $repository = $this->repository ?: new expWorkflowDbInstanceRepository();
        foreach ( $repository->history( $instance->id ) as $entry )
        {
            if ( (int) $entry->id === $historyId )
            {
                $dispatcher = $this->dispatcher ?: new expWorkflowHookDispatcher( $this->queue );
                $dispatcher->dispatch( $instance, $entry );
                return;
            }
        }
    }

    /** Enqueues the stage's notify actions for a review event. D:add-workflow-review-options/7 */
    public function raiseEvent( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, $event, array $context )
    {
        $planner = new expWorkflowActionPlanner( $this->queue ?: new expWorkflowExpQueue(),
            $this->registry ?: expWorkflowActionRegistry::fromIni(),
            (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' ) );
        $planner->enqueueEvent( $instance, $stage, $event, $context );
    }

    public function cancelJob( expWorkflowInstance $instance, $uuid )
    {
        self::cancelQueuedJob( $this->queue ?: new expWorkflowExpQueue(), (string) $uuid );
    }

    /**
     * Cancels the job only in a state before it runs; nothing happens without a usable queue. A worker may pick the
     * job up between the state read and the cancel; that is harmless: the job then ends cancelled at its next
     * cancellation check.
     */
    public static function cancelQueuedJob( expWorkflowQueue $queue, $uuid )
    {
        if ( (string) $uuid === '' || !$queue->available() )
            return;
        if ( in_array( $queue->state( (string) $uuid ), array( 'queued', 'ready', 'retry', 'held' ), true ) )
            $queue->cancel( (string) $uuid );
    }

    /** As the publish gate does when it ends a cancelled instance's process. */
    public function versionToDraft( expWorkflowInstance $instance )
    {
        $version = eZContentObjectVersion::fetchVersion( (int) $instance->version, (int) $instance->objectId );
        if ( !$version || (int) $version->attribute( 'status' ) !== eZContentObjectVersion::STATUS_PENDING )
            return;
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT );
        $version->sync();
    }

    /** @return string[] Ids of the transitions whose `from` is the stage. */
    public static function leavingTransitionIds( expWorkflowDefinition $definition, $stageId )
    {
        $ids = array();
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['from'] ?? null ) === $stageId && isset( $transition['id'] ) && is_scalar( $transition['id'] ) )
                $ids[] = (string) $transition['id'];
        }
        return $ids;
    }
}
