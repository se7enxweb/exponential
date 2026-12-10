<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Dry run of a definition over an object: walks the transitions of a path in memory and says what each action would
 * do. Writes no instance, history, state, gate, timer or ledger row; ignores `[Outward] Delivery`. Only the tester gets
 * a mail, as an `expworkflow.action` job in mode `test`. D:add-workflow-outward-action-safeguards/7
 */
class expWorkflowTestRun
{
    /** @var expWorkflowActionRegistry|null */
    protected $registry;

    /** @var expWorkflowQueue|null */
    protected $queue;

    /** @var callable|null function ( expWorkflowInstance $instance, string $attribute ) : mixed */
    protected $attributeValue;

    /** @var callable|null function () : int */
    protected $clock;

    /** Without arguments registry and queue are the real ones and attributes are read from the kernel; tests pass fakes. */
    public function __construct( ?expWorkflowActionRegistry $registry = null, ?expWorkflowQueue $queue = null,
                                 ?callable $attributeValue = null, ?callable $clock = null )
    {
        $this->registry = $registry;
        $this->queue = $queue;
        $this->attributeValue = $attributeValue;
        $this->clock = $clock;
    }

    /**
     * @param string[] $path transition ids in order; at a stage with job transitions `done` or `failed` picks one
     * @return array stage (where the run ended), steps (each: transition, from, to, actions, timers), error (key, only when the path broke)
     */
    public function run( expWorkflowDefinition $definition, $objectID, array $path, eZUser $tester )
    {
        $registry = $this->registry ?? expWorkflowActionRegistry::fromIni();
        $queue = $this->queue ?? new expWorkflowExpQueue();
        $testerId = (int) $tester->attribute( 'contentobject_id' );
        $now = $this->clock ? (int) call_user_func( $this->clock ) : time();
        $instance = new expWorkflowInstance();
        $instance->uuid = 'test-' . bin2hex( random_bytes( 8 ) );
        $instance->objectId = (int) $objectID;
        $instance->stage = $definition->start();
        $instance->entered = $now;
        $planner = new expWorkflowActionPlanner( $queue, $registry, 0 );
        $timers = new expWorkflowTimerPlanner( $queue, 0, $this->attributeValue ?? array( __CLASS__, 'kernelAttribute' ),
            static function () { return 0; }, static function () {} );
        $steps = array();
        $error = null;
        foreach ( array_values( $path ) as $n => $element )
        {
            $transition = $this->pick( $definition, $instance->stage, (string) $element );
            if ( $transition === null )
            {
                $error = 'unknown_transition';
                break;
            }
            $toStage = $definition->stage( (string) ( $transition['to'] ?? '' ) );
            if ( $toStage === null )
            {
                $error = 'unknown_stage';
                break;
            }
            try
            {
                $actions = $this->describe( $planner->plan( $instance, $toStage, array( 'transition' => $transition, 'historyId' => 0 ) ),
                    $registry, $queue, $instance, $testerId, $n, $definition, $transition );
            }
            catch ( RuntimeException $e )
            {
                $error = $e->getMessage();
                break;
            }
            $from = $instance->stage;
            $instance->stage = (string) $transition['to'];
            $instance->entered = $now;
            $steps[] = array( 'transition' => (string) ( $transition['id'] ?? '' ), 'from' => $from, 'to' => $instance->stage,
                              'actions' => $actions, 'timers' => $this->timersOf( $definition, $timers, $instance ) );
        }
        $result = array( 'stage' => $instance->stage, 'steps' => $steps );
        if ( $error !== null )
            $result['error'] = $error;
        return $result;
    }

    /** The transition left by id, or the job transition whose outcome `done`/`failed` is named. */
    protected function pick( expWorkflowDefinition $definition, $stage, $element )
    {
        $left = array_values( array_filter( $definition->transitions(), static function ( $t ) use ( $stage ) { return ( $t['from'] ?? null ) === $stage; } ) );
        $isJobStage = (bool) array_filter( $left, static function ( $t ) { return ( $t['by'] ?? null ) === 'job'; } );
        foreach ( $isJobStage ? array( 'on', 'id' ) : array( 'id' ) as $key )
        {
            foreach ( $left as $t )
            {
                if ( ( $t[$key] ?? null ) === $element && ( $key === 'id' || ( $t['by'] ?? null ) === 'job' ) )
                    return $t;
            }
        }
        return null;
    }

    protected function timersOf( expWorkflowDefinition $definition, expWorkflowTimerPlanner $timers, expWorkflowInstance $instance )
    {
        $out = array();
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['from'] ?? null ) === $instance->stage && ( $t['by'] ?? null ) === 'timer' )
                $out[] = array( 'transition' => (string) ( $t['id'] ?? '' ), 'due' => $timers->due( $instance, $t ) );
        }
        return $out;
    }

    protected function describe( array $plan, expWorkflowActionRegistry $registry, expWorkflowQueue $queue, expWorkflowInstance $instance, $testerId, $step, ?expWorkflowDefinition $definition = null, array $transition = array() )
    {
        $out = array();
        foreach ( $plan as $n => $item )
        {
            $action = $registry->get( $item['name'] );
            $row = array( 'action' => $item['name'], 'params' => $item['params'] );
            if ( !$item['outward'] || !( $action instanceof expWorkflowOutwardAction ) )
                $row['result'] = 'recorded, not executed';
            elseif ( $action->sendsMail() )
            {
                $recipient = 'user:' . $testerId;
                $row['result'] = 'delivered to tester';
                $row['recipients'] = array( $recipient );
                $row['job'] = $queue->enqueue( expWorkflowActionPlanner::ACTION_TYPE,
                    array( 'instance' => $instance->uuid, 'action' => $item['name'], 'ref' => $item['ref'], 'mode' => 'test',
                           'recipients' => array( $recipient ),
                           'test_instance' => array( 'objectId' => $instance->objectId, 'stage' => $instance->stage, 'entered' => $instance->entered ),
                           'params' => $item['params'] + array( '_test_mark' => '[TEST] ' ) ),
                    array( 'idempotency_key' => 'expwf:test:' . $instance->uuid . ':' . $step . ':' . $n, 'user_id' => $testerId ) );
            }
            else
            {
                $row['result'] = 'preview, not sent';
                $row['previews'] = array();
                // The test instance has id 0 and no history row: hand the action an in-memory entry. D:add-workflow-outward-action-safeguards/9
                $entry = new expWorkflowHistoryEntry();
                $entry->fromStage = (string) $instance->stage;
                $entry->toStage = (string) ( $transition['to'] ?? '' );
                $entry->transition = (string) ( $transition['id'] ?? '' );
                $entry->firedBy = 'person';
                $entry->created = (int) $instance->entered;
                $params = $item['params'] + ( $definition !== null ? array( '_preview' => array( 'entry' => $entry, 'definition' => $definition ) ) : array() );
                foreach ( $action->recipients( $instance, $params ) as $recipient )
                    $row['previews'][$recipient] = $action->preview( $instance, $params, $recipient );
            }
            $out[] = $row;
        }
        return $out;
    }

    /** Attribute value of the object's current version, null when missing. */
    public static function kernelAttribute( expWorkflowInstance $instance, $attribute )
    {
        $object = eZContentObject::fetch( (int) $instance->objectId );
        $map = $object ? $object->dataMap() : array();
        return isset( $map[$attribute] ) ? $map[$attribute]->attribute( 'content' ) : null;
    }
}
