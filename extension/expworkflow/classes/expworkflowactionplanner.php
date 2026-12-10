<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Builds and enqueues the `expworkflow.action` jobs of a stage entry; no kernel, no database. The kernel effects
 * pass a callable that persists wait_job. D:add-workflow-jobs-and-timers/2
 */
class expWorkflowActionPlanner
{
    const ACTION_TYPE = 'expworkflow.action';
    const WATCH_TYPE = 'expworkflow.watch';

    /** @var expWorkflowQueue */
    protected $queue;

    /** @var expWorkflowActionRegistry */
    protected $registry;

    /** @var int */
    protected $systemUserId;

    /** @var callable|null function ( expWorkflowInstance $instance ) persisting $instance->waitJob */
    protected $persistWaitJob;

    public function __construct( expWorkflowQueue $queue, expWorkflowActionRegistry $registry, $systemUserId, $persistWaitJob = null )
    {
        $this->queue = $queue;
        $this->registry = $registry;
        $this->systemUserId = (int) $systemUserId;
        $this->persistWaitJob = $persistWaitJob;
    }

    /**
     * The transition's actions, then the stage's on_enter, in order. Key `expwf:{uuid}:{historyId}:{n}` with n the
     * position in this combined list, so a second entry into a stage enqueues again. D:add-workflow-jobs-and-timers/3
     *
     * @return array[] each: name, params, key, isJob, ref, outward
     */
    public function plan( expWorkflowInstance $instance, array $stage, array $context )
    {
        $transition = isset( $context['transition'] ) && is_array( $context['transition'] ) ? $context['transition'] : array();
        $own = self::entries( $transition['actions'] ?? null );
        $entries = array_merge( $own, self::entries( $stage['on_enter'] ?? null ) );
        $historyId = (int) ( $context['historyId'] ?? 0 );
        $plan = array();
        foreach ( $entries as $n => $entry )
        {
            // A notify that lists no `enter` (resp. `transition`) waits for its own event. D:add-workflow-review-options/7
            $place = $n < count( $own ) ? 'transition' : 'on_enter';
            $params = self::entryParams( $entry );
            if ( $entry['action'] === 'notify' && !in_array( $place === 'transition' ? 'transition' : 'enter', expWorkflowNotifyAction::eventsOf( $params, $place ), true ) )
                continue;
            $name = (string) $entry['action'];
            $action = $this->registry->get( $name );
            if ( $action === null )
                throw new RuntimeException( "Action '$name' is not known" );
            // Ledger reference of an outward action: <stage|transition id>:<position>:<name>. D:add-workflow-outward-action-safeguards/4
            $owner = $place === 'transition' ? (string) ( $transition['id'] ?? '' ) : (string) ( $stage['id'] ?? '' );
            $plan[] = array( 'name' => $name, 'params' => $params, 'isJob' => (bool) $action->isJob(), 'outward' => (bool) $action->isOutward(),
                             'ref' => $owner . ':' . ( $place === 'transition' ? $n : $n - count( $own ) ) . ':' . $name,
                             'key' => 'expwf:' . $instance->uuid . ':' . $historyId . ':' . $n );
        }
        return $plan;
    }

    /**
     * The stage's on_enter `notify` actions that listen to a review event (vote, comment, transition). Key
     * `expwf:{uuid}:{historyId}:{n}` with n the position in on_enter, `from{n}` for `transition` so it cannot meet the key of
     * the entered stage's own plan. The event data goes into params. D:add-workflow-review-options/7
     *
     * @param string $event vote, comment or transition
     * @param array $context historyId, userId, transition (id), votes, needed, comment
     * @return array[] each: name, params, key
     */
    public function planEvent( expWorkflowInstance $instance, array $stage, $event, array $context )
    {
        $data = array( 'event' => $event, 'stage' => (string) ( $stage['id'] ?? '' ), 'user' => (int) ( $context['userId'] ?? 0 ), 'transition' => (string) ( $context['transition'] ?? '' ) );
        if ( $event === 'vote' )
            $data += array( 'votes' => (int) ( $context['votes'] ?? 0 ), 'needed' => (int) ( $context['needed'] ?? 0 ) );
        if ( $event !== 'transition' )
            $data['comment'] = (string) ( $context['comment'] ?? '' );
        $plan = array();
        foreach ( self::entries( $stage['on_enter'] ?? null ) as $n => $entry )
        {
            $params = self::entryParams( $entry );
            if ( $entry['action'] !== 'notify' || !in_array( $event, expWorkflowNotifyAction::eventsOf( $params, 'on_enter' ), true ) )
                continue;
            $plan[] = array( 'name' => 'notify', 'params' => $data + $params,
                             'key' => 'expwf:' . $instance->uuid . ':' . (int) ( $context['historyId'] ?? 0 ) . ':' . ( $event === 'transition' ? 'from' : '' ) . $n );
        }
        return $plan;
    }

    /** Enqueues planEvent(); notify is not a job, so there is no watcher. D:add-workflow-review-options/7 */
    public function enqueueEvent( expWorkflowInstance $instance, array $stage, $event, array $context )
    {
        $plan = $this->planEvent( $instance, $stage, $event, $context );
        if ( !$plan )
            return;
        if ( !$this->queue->available() )
            throw new RuntimeException( 'expqueue is not available' );
        $userId = (int) ( $context['userId'] ?? 0 ) > 0 ? (int) $context['userId'] : $this->systemUserId;
        foreach ( $plan as $n => $item )
            $this->queue->enqueue( self::ACTION_TYPE,
                array( 'instance' => $instance->uuid, 'action' => $item['name'],
                       'params' => $item['params'] + array( '_history' => (int) ( $context['historyId'] ?? 0 ) ) ) + self::origin( $instance ),
                array( 'idempotency_key' => $item['key'], 'user_id' => $userId, 'priority' => max( 0, 100 - $n ) ) );
    }

    /**
     * Enqueues the plan. With nothing to run the queue is not touched.
     *
     * @throws RuntimeException When there are actions and expqueue is not available. D:add-workflow-jobs-and-timers/8
     */
    public function enqueue( expWorkflowInstance $instance, array $stage, array $context )
    {
        $plan = $this->plan( $instance, $stage, $context );
        if ( !$plan )
            return;
        if ( !$this->queue->available() )
            throw new RuntimeException( 'expqueue is not available' );
        $by = (string) ( $context['by'] ?? '' );
        $userId = $by === 'person' && (int) ( $context['userId'] ?? 0 ) > 0 ? (int) $context['userId'] : $this->systemUserId;
        foreach ( $plan as $n => $item )
        {
            // Outward jobs carry the bulk reason of the enqueuing moment. D:add-workflow-outward-action-safeguards/6
            $bulk = !empty( $item['outward'] ) ? expWorkflowBulk::reason() : null;
            // Queue order within the class is priority, then age (expqueue scheduler): a falling priority (higher runs first) keeps
            // the list order. D:add-workflow-jobs-and-timers/2
            $uuid = $this->queue->enqueue( self::ACTION_TYPE,
                array( 'instance' => $instance->uuid, 'action' => $item['name'], 'ref' => $item['ref'],
                      ) + ( $bulk !== null ? array( 'suppressed' => $bulk ) : array() ) + array(
                      // The history entry of the fire, for actions that report it (webhook). D:add-workflow-integrations/4
                      'params' => $item['params'] + array( '_history' => (int) ( $context['historyId'] ?? 0 ) ) ) + self::origin( $instance ),
                array( 'idempotency_key' => $item['key'], 'user_id' => $userId, 'priority' => max( 0, 100 - $n ) ) );
            if ( !$item['isJob'] )
                continue;
            $instance->waitJob = $uuid;
            if ( $this->persistWaitJob !== null )
                call_user_func( $this->persistWaitJob, $instance );
            // No depends_on: a dead parent would cancel the watcher and lose the failure path. D:add-workflow-jobs-and-timers/4
            $this->queue->enqueue( self::WATCH_TYPE, array( 'instance' => $instance->uuid, 'job' => $uuid ),
                array( 'idempotency_key' => 'expwf:watch:' . $uuid, 'user_id' => $this->systemUserId ) );
        }
    }

    /**
     * Stage and entry time of the instance at enqueueing; the handler skips the job once they changed.
     * D:fix-workflow-runtime-robustness/5
     *
     * @return array stage, entered
     */
    public static function origin( expWorkflowInstance $instance )
    {
        return array( 'stage' => (string) $instance->stage, 'entered' => (int) $instance->entered );
    }

    /**
     * The parameters of one action entry. An entry carries them flat (`{ "action": "notify", "to": [...] }`) or under
     * `params` (`{ "action": "notify", "params": { "to": [...] } }`, the form the editor writes); a key in `params`
     * wins over the same flat key.
     *
     * @return array
     */
    public static function entryParams( array $entry )
    {
        $params = $entry;
        unset( $params['action'], $params['params'] );
        if ( isset( $entry['params'] ) && is_array( $entry['params'] ) )
            $params = $entry['params'] + $params;
        elseif ( array_key_exists( 'params', $entry ) )
            $params['params'] = $entry['params'];
        return $params;
    }

    /** @return array[] the list entries that are arrays with an action name */
    protected static function entries( $list )
    {
        $out = array();
        foreach ( is_array( $list ) ? $list : array() as $entry )
        {
            if ( is_array( $entry ) && isset( $entry['action'] ) && is_scalar( $entry['action'] ) )
                $out[] = $entry;
        }
        return $out;
    }
}
