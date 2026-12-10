<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Cron sweep: fires overdue timers whose job is lost, hands lost watchers to the watcher logic, and recomputes timers
 * whose date attribute moved in a newer published version. Kernel-free; the cron script passes the callables.
 * D:add-workflow-jobs-and-timers/9
 */
class expWorkflowSweep
{
    /** Days a mail link row is kept: the longest link lifetime (720 hours) plus a day. D:add-workflow-mail-approval-links/11 */
    const MAIL_LINK_KEEP_DAYS = 31;

    /**
     * Days a callback row is kept. An expiry is validated as at most 90 days counted from the epoch, where P2M31D or P3M
     * is 90 days; from a real date the same value is up to 93 days (two 31-day months plus 31 days). Plus a day: 94.
     * D:add-workflow-inbound-callbacks/8
     */
    const CALLBACK_KEEP_DAYS = 94;

    /** A failure counter file is idle after two of the 900 s windows of expWorkflowKernelCallbackPorts. D:add-workflow-inbound-callbacks/6 */
    const FAILURE_COUNTER_IDLE = 1800;

    /** @var expWorkflowInstanceRepository */
    protected $repository;
    /** @var expWorkflowQueue */
    protected $queue;
    /** @var object with execute( array $payload ), as expWorkflowTimerHandler */
    protected $timerHandler;
    /** @var object with execute( array $payload ), as expWorkflowWatchHandler */
    protected $watchHandler;
    /** @var callable expWorkflowInstance => expWorkflowDefinition|null */
    protected $definitionOf;
    /** @var callable expWorkflowInstance => int|null newer published version of the object, null without one */
    protected $newerVersion;
    /** @var callable ( expWorkflowInstance, int $version, string $attribute ) => mixed value of the date attribute */
    protected $attributeValue;
    /** @var int */
    protected $systemUserId;
    /** @var int */
    protected $limit;
    /** @var int */
    protected $grace;
    /** @var callable|null () => int */
    protected $clock;
    /** @var object|null port of the translation step: rows( $afterId, $limit ), watermark(), setWatermark( $id ), eligible( $row ), publish( $row ) */
    protected $translations;
    /** @var object|null port of the delivery log: prune( int $olderThan, int $limit ) => int rows deleted */
    protected $deliveries;
    /** @var int days a delivery row is kept */
    protected $keepDeliveryDays;
    /** @var object|null port of the publish step: candidates( int $limit ) => instances, publish( $instance ) => bool */
    protected $publisher;
    /** @var object|null port of the account step: candidates( int $limit ) => instances, enable( $instance ) => string `enabled`|`awaits_confirmation`|`skipped`, throws when the account stays disabled */
    protected $accountEnabler;
    /** @var object|null port of the checks step: execute( array $payload ) as expWorkflowCheckHandler */
    protected $checkHandler;
    /** @var object|null port of the checks step: get() => int, set( int $id ); the id of the last instance looked at */
    protected $checkWatermark;
    /** @var object|null port of the mail link rows: prune( int $olderThan, int $limit ) => int rows deleted */
    protected $mailLinks;
    /** @var object|null port of the callback failure counter files: prune( int $olderThan, int $limit ) => int files deleted */
    protected $failureCounters;
    /** @var object|null port of the callback rows: prune( int $olderThan, int $limit ) => int rows deleted */
    protected $callbackRows;
    /** @var object|null port of the join step: execute( array $payload ) as expWorkflowJoinHandler */
    protected $joinHandler;
    /** @var int failed attempts per timer row or wait job before the sweep gives up; 0 = never */
    protected $maxAttempts = 5;

    public function __construct( expWorkflowInstanceRepository $repository, expWorkflowQueue $queue, $timerHandler, $watchHandler,
                                 callable $definitionOf, callable $newerVersion, callable $attributeValue,
                                 $systemUserId, $limit = 200, $grace = 300, ?callable $clock = null, $translations = null,
                                 $deliveries = null, $keepDeliveryDays = 30 )
    {
        $this->repository = $repository;
        $this->queue = $queue;
        $this->timerHandler = $timerHandler;
        $this->watchHandler = $watchHandler;
        $this->definitionOf = $definitionOf;
        $this->newerVersion = $newerVersion;
        $this->attributeValue = $attributeValue;
        $this->systemUserId = (int) $systemUserId;
        $this->limit = max( 1, (int) $limit );
        $this->grace = max( 0, (int) $grace );
        $this->clock = $clock;
        $this->translations = $translations;
        $this->deliveries = $deliveries;
        $this->keepDeliveryDays = max( 1, (int) $keepDeliveryDays );
    }

    /**
     * Failed attempts per timer row or wait job before the sweep gives up (`[Runtime] SweepMaxAttempts`); 0 never gives
     * up. D:fix-workflow-runtime-robustness/10
     *
     * @return $this
     */
    public function setMaxAttempts( $max )
    {
        $this->maxAttempts = max( 0, (int) $max );
        return $this;
    }

    /**
     * Sets the port of the publish step: versions of instances in a `published` stage that no kernel process waits for.
     *
     * @param object|null $publisher as expWorkflowStagePublisher
     * @return $this
     */
    public function setPublisher( $publisher )
    {
        $this->publisher = $publisher;
        return $this;
    }

    /**
     * Sets the port of the account step: accounts of approved registrations. D:add-workflow-registration-approval/4
     *
     * @param object|null $accountEnabler as expWorkflowAccountEnabler
     * @return $this
     */
    public function setAccountEnabler( $accountEnabler )
    {
        $this->accountEnabler = $accountEnabler;
        return $this;
    }

    /**
     * Sets the ports of the checks step: instances in a stage with fact transitions are evaluated, so a lost event or
     * check job does not leave them waiting. D:add-workflow-object-state-trigger/7
     *
     * @param object|null $handler execute( array $payload ), as expWorkflowCheckHandler
     * @param object|null $watermark get() and set( $id ); the step rotates through the instances by id
     * @return $this
     */
    public function setChecks( $handler, $watermark )
    {
        $this->checkHandler = $handler;
        $this->checkWatermark = $watermark;
        return $this;
    }

    /**
     * Sets the port of the join step: running instances with a finished child of their entry are offered to the handler,
     * so a lost join job does not leave a complete round waiting. D:add-workflow-translation-join/5
     *
     * @param object|null $handler execute( array $payload ), as expWorkflowJoinHandler
     * @return $this
     */
    public function setJoinHandler( $handler )
    {
        $this->joinHandler = $handler;
        return $this;
    }

    /**
     * Sets the port of the mail link rows (`expwf_mail_link`), pruned after MAIL_LINK_KEEP_DAYS.
     * D:add-workflow-mail-approval-links/11
     *
     * @param object|null $mailLinks prune( int $olderThan, int $limit ) => int
     * @return $this
     */
    public function setMailLinks( $mailLinks )
    {
        $this->mailLinks = $mailLinks;
        return $this;
    }

    /**
     * Sets the port of the callback rows (`expwf_callback`), pruned after CALLBACK_KEEP_DAYS.
     * D:add-workflow-inbound-callbacks/8
     *
     * @param object|null $callbackRows prune( int $olderThan, int $limit ) => int
     * @return $this
     */
    public function setCallbackRows( $callbackRows )
    {
        $this->callbackRows = $callbackRows;
        return $this;
    }

    /**
     * Sets the port of the callback failure counter files, pruned when idle for FAILURE_COUNTER_IDLE seconds.
     * D:add-workflow-inbound-callbacks/6
     *
     * @param object|null $failureCounters prune( int $olderThan, int $limit ) => int
     * @return $this
     */
    public function setFailureCounters( $failureCounters )
    {
        $this->failureCounters = $failureCounters;
        return $this;
    }

    /** @return array counts: checked (instances moved on by a fact transition), timers, watchers, recomputed, published (versions made live), joined (translation rounds completed), accounts (accounts enabled), translations (rows handled; rows left alone are not counted), deliveries (rows deleted), mail_links (rows deleted), callbacks (rows deleted), failure_counters (files deleted) */
    public function run()
    {
        $left = $this->limit;
        $counts = array( 'timers' => 0, 'watchers' => 0, 'checked' => 0, 'recomputed' => 0, 'translations' => 0, 'deliveries' => 0, 'published' => 0, 'accounts' => 0, 'joined' => 0, 'mail_links' => 0, 'callbacks' => 0, 'failure_counters' => 0 );
        $now = $this->clock !== null ? (int) call_user_func( $this->clock ) : time();

        // Retention first and on its own budget: the steps below return early under load and must not starve it.
        // D:add-workflow-webhooks-and-importers/9
        if ( $this->deliveries !== null )
            $counts['deliveries'] = (int) $this->deliveries->prune( $now - $this->keepDeliveryDays * 86400, $this->limit );
        if ( $this->mailLinks !== null )
            $counts['mail_links'] = (int) $this->mailLinks->prune( $now - self::MAIL_LINK_KEEP_DAYS * 86400, $this->limit );

        if ( $this->callbackRows !== null )
            $counts['callbacks'] = (int) $this->callbackRows->prune( $now - self::CALLBACK_KEEP_DAYS * 86400, $this->limit );

        if ( $this->failureCounters !== null )
            $counts['failure_counters'] = (int) $this->failureCounters->prune( $now - self::FAILURE_COUNTER_IDLE, $this->limit );

        // Recompute first: a moved date must not fire on the old one. Fetching per row each minute is bounded by one
        // lookup per instance; instance->version is not advanced, so a recomputed row stays a candidate. D:add-workflow-jobs-and-timers/9
        $newerCache = array();
        $rows = $this->repository->pendingTimers();
        foreach ( $rows as $row )
        {
            if ( $left <= 0 )
                return $counts;
            if ( $row['kind'] === 'fire' && $row['state'] === 'pending' && $this->recompute( $row, $rows, $newerCache ) )
            {
                $counts['recomputed']++;
                $left--;
            }
        }

        foreach ( $this->repository->pendingTimers( $now - $this->grace ) as $row )
        {
            if ( $left <= 0 )
                return $counts;
            if ( !$this->isLost( (string) $row['job_uuid'] ) )
                continue;
            $instance = $this->repository->load( $row['instance_id'] );
            if ( $instance === null )
            {
                // Nothing can ever fire it. D:add-workflow-jobs-and-timers/9
                $this->repository->setTimerState( $row['id'], 'cancelled' );
                continue;
            }
            // Planning is not atomic: a row without a job on a stage entered within the grace may still be planned.
            if ( (string) $row['job_uuid'] === '' && (int) $instance->entered >= $now - $this->grace )
                continue;
            $result = $this->timerHandler->execute( array( 'instance' => $instance->uuid, 'timer' => (int) $row['id'] ) );
            if ( $this->fired( $result ) )
            {
                $counts['timers']++;
                $left--;
            }
            elseif ( $this->failed( $result ) && $this->countFailure( $instance, 'timer:' . (int) $row['id'], $result ) )
            {
                $this->repository->setTimerState( $row['id'], 'cancelled' );
                $this->note( $instance, 'sweep_gave_up timer:' . (int) $row['id'] );
            }
        }

        foreach ( $this->repository->waitingInstances() as $instance )
        {
            if ( $left <= 0 )
                return $counts;
            // The watcher's uuid is not stored (D4a): a live watcher gets the grace to see the final job itself.
            if ( (int) $instance->entered >= $now - $this->grace || !$this->isFinal( $this->queue->state( $instance->waitJob ) ) )
                continue;
            $result = $this->watchHandler->execute( array( 'instance' => $instance->uuid, 'job' => $instance->waitJob ) );
            if ( $this->fired( $result ) )
            {
                $counts['watchers']++;
                $left--;
            }
            elseif ( $this->failed( $result ) && $this->countFailure( $instance, 'job:' . $instance->waitJob, $result )
                && $this->repository->clearWaitJob( $instance->id, $instance->waitJob ) )
            {
                $this->note( $instance, 'sweep_gave_up job:' . $instance->waitJob );
            }
        }

        // A fire outside the gate's deferred process (tab, dashboard, CLI, timer, job) leaves no process that would
        // publish the version when its instance enters a `published` stage. A failed publish uses up budget too, so
        // a version that cannot be published does not starve the steps below.
        if ( $this->publisher !== null && $left > 0 )
        {
            foreach ( $this->publisher->candidates( $left ) as $instance )
            {
                if ( $left <= 0 )
                    break;
                $left--;
                if ( $this->publisher->publish( $instance ) )
                    $counts['published']++;
            }
        }

        // After the publisher: an approved registration is enabled and finished here. Every candidate uses up budget.
        // D:add-workflow-registration-approval/4
        if ( $this->accountEnabler !== null && $left > 0 )
        {
            try
            {
                $candidates = $this->accountEnabler->candidates( $left );
            }
            catch ( Throwable $e )
            {
                $candidates = array();
                $this->logFailure( 'account candidates: ' . get_class( $e ) . ': ' . $e->getMessage() );
            }
            foreach ( $candidates as $instance )
            {
                if ( $left <= 0 )
                    break;
                $left--;
                try
                {
                    if ( $this->accountEnabler->enable( $instance ) === 'enabled' )
                        $counts['accounts']++;
                }
                catch ( Throwable $e )
                {
                    // One account must not stall the others; it gives up after maxAttempts. D:add-workflow-registration-approval/4
                    $this->accountFailed( $instance, $e );
                }
            }
        }

        // A lost join job: the handler checks the round itself and ends an incomplete one without a fire, which uses no
        // budget. D:add-workflow-translation-join/5
        if ( $this->joinHandler !== null && $left > 0 )
        {
            foreach ( $this->repository->joinCandidates( $left ) as $instance )
            {
                if ( $left <= 0 )
                    break;
                $result = $this->joinHandler->execute( array( 'parent' => (int) $instance->id, 'entered' => (int) $instance->entered ) );
                if ( $this->fired( $result ) )
                {
                    $counts['joined']++;
                    $left--;
                }
                elseif ( $this->failed( $result ) )
                    $this->logFailure( 'join of instance ' . (int) $instance->id . ': ' . (string) $result->message ); // tried again next run
            }
        }

        // Translation drafts of expai go to the gate, which starts their review. The watermark moves past every row
        // looked at, also one without a binding: it is not re-examined, a binding added later is not applied
        // retroactively and nothing is published unreviewed. D:add-workflow-integrations/7
        if ( $this->translations !== null && $left > 0 )
        {
            foreach ( $this->translations->rows( (int) $this->translations->watermark(), $left ) as $row )
            {
                if ( $left <= 0 )
                    break;
                if ( $this->translations->eligible( $row ) )
                {
                    // A failed publish ends the step without moving the watermark: next run retries. D:add-workflow-integrations/7
                    if ( !$this->translations->publish( $row ) )
                        break;
                    $counts['translations']++;
                    $left--;
                }
                $this->translations->setWatermark( (int) $row['id'] );
            }
        }

        // Last: the remaining budget goes to the fact transitions, rotating by instance id. D:add-workflow-object-state-trigger/7
        if ( $this->checkHandler !== null && $this->checkWatermark !== null && $left > 0 )
            $counts['checked'] = $this->checkFacts( $left );
        return $counts;
    }

    /**
     * Evaluates running instances whose stage has fact transitions, at most $budget of them, after the watermark. The
     * watermark wraps to 0 once the end is reached. A check that keeps failing gives up per stage entry.
     * D:add-workflow-object-state-trigger/7
     *
     * @return int instances moved on
     */
    protected function checkFacts( $budget )
    {
        $stagesByDefinition = array();
        foreach ( $this->repository->runningDefinitionIds() as $definitionId )
        {
            $probe = new expWorkflowInstance();
            $probe->definitionId = (int) $definitionId;
            try
            {
                $definition = call_user_func( $this->definitionOf, $probe );
            }
            catch ( Throwable $e )
            {
                // One unreadable definition must not stop the run. D:add-workflow-object-state-trigger/7
                $this->logFailure( 'check definition ' . (int) $definitionId . ': ' . get_class( $e ) . ': ' . $e->getMessage() );
                continue;
            }
            if ( $definition === null )
                continue;
            foreach ( $definition->stages() as $stage )
            {
                $id = (string) ( $stage['id'] ?? '' );
                if ( $id !== '' && expWorkflowFactTransitions::firstHolding( $definition, $id, static function () { return true; } ) !== null )
                    $stagesByDefinition[(int) $definitionId][] = $id;
            }
        }
        if ( $stagesByDefinition === array() )
        {
            $this->checkWatermark->set( 0 );
            return 0;
        }
        $after = (int) $this->checkWatermark->get();
        $instances = $this->repository->runningInStages( $stagesByDefinition, $after, $budget );
        $fired = 0;
        foreach ( $instances as $instance )
        {
            $after = (int) $instance->id;
            if ( $this->gaveUp( $instance ) )
                continue;
            $result = $this->checkHandler->execute( array( 'instance' => $instance->uuid, 'stage' => $instance->stage, 'entered' => (int) $instance->entered ) );
            if ( $this->fired( $result ) )
                $fired++;
            elseif ( $this->failed( $result ) )
            {
                $key = 'check:' . $instance->stage;
                if ( $this->countFailure( $instance, $key, $result, (int) $instance->entered ) )
                    $this->note( $instance, 'sweep_gave_up ' . $key );
            }
        }
        // Fewer than the budget: the end of the list is reached, start again next run.
        $this->checkWatermark->set( count( $instances ) < $budget ? 0 : $after );
        return $fired;
    }

    /** The sweep gave up on this stage entry: a later entry of the stage tries again. */
    protected function gaveUp( expWorkflowInstance $instance )
    {
        $note = 'sweep_gave_up check:' . $instance->stage;
        foreach ( $this->repository->history( $instance->id ) as $entry )
        {
            if ( $entry->firedBy === 'system' && (int) $entry->userId === $this->systemUserId && $entry->note === $note
                && (int) $entry->created >= (int) $instance->entered )
                return true;
        }
        return false;
    }

    /** Only a real fire or reminder counts; the handlers end every other case themselves. D:add-workflow-jobs-and-timers/9 */
    protected function fired( $result )
    {
        return $result instanceof expQueueResult && $result->outcome === expQueueResult::DONE
            && ( isset( $result->data['fired'] ) || isset( $result->data['reminded'] ) );
    }

    /** A retry or failure of the handler; done (also "moved on") and defer are not. */
    protected function failed( $result )
    {
        return $result instanceof expQueueResult && in_array( $result->outcome, array( expQueueResult::RETRY, expQueueResult::FAIL ), true );
    }

    /** Counts a failed account step; after maxAttempts the instance is given up (the enabler no longer offers it). */
    protected function accountFailed( expWorkflowInstance $instance, Throwable $e )
    {
        try
        {
            $result = expQueueResult::fail( get_class( $e ) . ': ' . $e->getMessage(), get_class( $e ) );
            $key = 'account:' . (int) $instance->id;
            if ( $this->countFailure( $instance, $key, $result ) )
                $this->note( $instance, 'sweep_gave_up ' . $key );
        }
        catch ( Throwable $inner )
        {
            $this->logFailure( 'account ' . (int) $instance->id . ': ' . get_class( $inner ) . ': ' . $inner->getMessage() );
        }
    }

    protected function logFailure( $message )
    {
        if ( class_exists( 'eZDebug', false ) )
            eZDebug::writeError( $message, 'expworkflow sweep' );
    }

    /**
     * Notes the failed attempt in the history; true when the attempts for $key reached the limit.
     * D:fix-workflow-runtime-robustness/10
     *
     * @param int $since only failures noted at or after this time count (the entry of the stage for the checks step)
     */
    protected function countFailure( expWorkflowInstance $instance, $key, expQueueResult $result, $since = 0 )
    {
        // The history shows the error class only; the message may name internals and goes to the log. D:fix-workflow-runtime-robustness/10b
        $class = preg_replace( '/[^a-z0-9_.-]/i', '', (string) $result->errorClass );
        if ( class_exists( 'eZDebug', false ) )
            eZDebug::writeError( "instance {$instance->uuid}, $key: " . (string) $result->message, 'expworkflow sweep' );
        $note = 'sweep_failed ' . $key . ' ' . ( $class !== '' ? $class : 'error' );
        $this->note( $instance, $note );
        if ( $this->maxAttempts <= 0 )
            return false;
        // Only the sweep's own notes count: a comment can read the same. D:fix-workflow-runtime-robustness/10a
        $n = 0;
        foreach ( $this->repository->history( $instance->id ) as $entry )
        {
            if ( $entry->firedBy === 'system' && $entry->kind === 'fire' && (int) $entry->userId === $this->systemUserId
                && $entry->transition === '' && (int) $entry->created >= (int) $since && strpos( $entry->note, 'sweep_failed ' . $key . ' ' ) === 0 )
                $n++;
        }
        return $n >= $this->maxAttempts;
    }

    protected function note( expWorkflowInstance $instance, $note )
    {
        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $instance->id;
        $entry->fromStage = (string) $instance->stage;
        $entry->toStage = (string) $instance->stage;
        $entry->firedBy = 'system';
        $entry->userId = $this->systemUserId;
        $entry->note = mb_substr( $note, 0, 500 );
        $entry->created = $this->clock !== null ? (int) call_user_func( $this->clock ) : time();
        $this->repository->appendHistory( $entry );
    }

    /** A job that is missing or has ended cannot fire its row any more. */
    protected function isLost( $jobUuid )
    {
        return $jobUuid === '' || $this->isFinal( $this->queue->state( $jobUuid ) );
    }

    protected function isFinal( $state )
    {
        return $state === null || in_array( $state, array( 'done', 'dead', 'cancelled' ), true );
    }

    /** @return bool whether the row was replaced */
    protected function recompute( array $row, array $allRows, array &$newerCache )
    {
        $instance = $this->repository->load( $row['instance_id'] );
        if ( $instance === null || !$instance->isRunning() )
            return false;
        if ( !array_key_exists( (int) $instance->id, $newerCache ) )
            $newerCache[(int) $instance->id] = call_user_func( $this->newerVersion, $instance );
        $newer = $newerCache[(int) $instance->id];
        if ( $newer === null || (int) $newer <= (int) $instance->version )
            return false;
        $definition = call_user_func( $this->definitionOf, $instance );
        if ( $definition === null )
            return false;
        $transition = null;
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['id'] ?? null ) === $row['transition'] )
                $transition = $t;
        }
        if ( $transition === null || !isset( $transition['at']['attribute'] ) || ( $transition['from'] ?? null ) !== $instance->stage )
            return false;

        $planner = new expWorkflowTimerPlanner( $this->queue, $this->systemUserId,
            function ( $i, $attribute ) use ( $newer ) { return call_user_func( $this->attributeValue, $i, (int) $newer, $attribute ); },
            function ( $i, $id, $due, $kind ) { return $this->repository->insertTimer( $i->id, $id, $due, $kind ); },
            function ( $rowId, $uuid ) { $this->repository->setTimerJob( $rowId, $uuid ); } );
        $due = $planner->due( $instance, $transition );
        if ( $due === (int) $row['due'] )
            return false;

        // The fire row and the reminder of the same transition move together. D:add-workflow-jobs-and-timers/9
        foreach ( $allRows as $other )
        {
            if ( (int) $other['instance_id'] === (int) $instance->id && $other['transition'] === $row['transition'] && $other['state'] === 'pending' )
            {
                $this->repository->setTimerState( $other['id'], 'cancelled' );
                if ( (string) $other['job_uuid'] !== '' )
                    $this->queue->cancel( $other['job_uuid'] );
            }
        }
        if ( $due !== null )
            $planner->schedule( $instance, array( $transition ), $instance->stage );
        return true;
    }
}
