<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The only place of expworkflow that knows the kernel notification service. Every call logs and swallows
 * what goes wrong: a notification never breaks a task, a timer or a gate. D:add-notification-channels/14
 */
class expWorkflowNotifications
{
    const SOURCE = 'expworkflow';
    const TASK_WAITING = 'workflow.task_waiting';
    const REGISTRATION_WAITING = 'workflow.registration_waiting';
    const TIMER_EXPIRED = 'workflow.timer_expired';
    const REQUEST_REFUSED = 'workflow.request_refused';
    const SUBMITTED = 'workflow.submitted';

    /** @var self|null */
    private static $instance = null;
    /** @var callable|null function( string $type, array $recipients, array $data, array $options ) replaces the service */
    private $sender;
    /** @var bool|null replaces the class_exists() check */
    private $available;
    /** @var bool|null replaces expWorkflowOutwardGate::switchFromIni() for the outward flag */
    private $outwardSwitch;

    /**
     * @param callable|null $sender    null calls expUserNotificationService::notify()
     * @param bool|null     $available null asks class_exists( 'expUserNotificationService' )
     * @param bool|null     $outwardSwitch null reads expWorkflowOutwardGate::switchFromIni()
     */
    public function __construct( ?callable $sender = null, ?bool $available = null, ?bool $outwardSwitch = null )
    {
        $this->outwardSwitch = $outwardSwitch;
        $this->sender = $sender;
        $this->available = $available;
    }

    public static function instance()
    {
        if ( self::$instance === null )
            self::$instance = new self();
        return self::$instance;
    }

    /** @param self|null $instance null restores the real one */
    public static function setInstanceForTest( ?self $instance )
    {
        self::$instance = $instance;
    }

    /** @return bool false where the kernel has no notification service; every method then returns at once */
    public function available()
    {
        return $this->available ?? class_exists( 'expUserNotificationService' );
    }

    /**
     * @param expWorkflowInstance $instance
     * @param int[]               $assigneeIds the item's approver participants
     * @param int                 $itemId      the collaboration item
     */
    public function taskOpened( $instance, array $assigneeIds, $itemId )
    {
        $assigneeIds = self::userIds( $assigneeIds );
        $register = $instance->operation === 'register';
        $this->emit( $register ? self::REGISTRATION_WAITING : self::TASK_WAITING, $assigneeIds,
                     array( 'instance' => (int) $instance->id, 'item' => (int) $itemId, 'count' => count( $assigneeIds ),
                            'object' => $register ? 0 : (int) $instance->objectId ),
                     array( 'reference' => 'instance:' . (int) $instance->id, 'eventKey' => 'task:' . (int) $itemId,
                            'contentObjectId' => $register ? 0 : (int) $instance->objectId ) );
    }

    /**
     * @param expWorkflowInstance $instance
     * @param int[]               $assigneeIds the assignees of the stage that was left
     * @param int                 $rowId       the timer row
     */
    public function timerExpired( $instance, array $assigneeIds, $rowId )
    {
        $assigneeIds = self::userIds( $assigneeIds );
        $this->emit( self::TIMER_EXPIRED, $assigneeIds,
                     array( 'instance' => (int) $instance->id, 'count' => count( $assigneeIds ), 'object' => (int) $instance->objectId ),
                     array( 'reference' => 'instance:' . (int) $instance->id, 'eventKey' => 'timer:' . (int) $rowId,
                            'contentObjectId' => (int) $instance->objectId ) );
    }

    /**
     * @param string $operation   the refused kernel operation
     * @param int[]  $objectIds
     * @param int    $requesterId
     * @param int    $processId
     */
    public function gateRefused( $operation, array $objectIds, $requesterId, $processId )
    {
        $objectIds = array_values( array_map( 'intval', $objectIds ) );
        $this->emit( self::REQUEST_REFUSED, array( (int) $requesterId ),
                     array( 'operation' => (string) $operation, 'objects' => $objectIds, 'count' => count( $objectIds ), 'process' => (int) $processId ),
                     array( 'eventKey' => 'refused:' . (int) $processId, 'contentObjectId' => $objectIds[0] ?? 0 ) );
    }

    /**
     * The one-time notice for the author whose publish the gate has just held in review: the actor is notified on
     * purpose. The event key carries the instance's modified stamp: a repeated call of one submit is a no-op, a later
     * submit of the same stage (draft, review, draft, review) is announced again. D:fix-workflow-browser-findings/5
     *
     * @param expWorkflowInstance   $instance
     * @param expWorkflowDefinition $definition
     * @param mixed                 $version the held content version (unused: the instance carries the object)
     * @param int                   $userId  the publishing user
     */
    public function submitted( $instance, $definition, $version, $userId )
    {
        try
        {
            $stage = $definition->stage( $instance->stage );
            $name = trim( (string) ( $stage['name'] ?? '' ) );
            $this->emit( self::SUBMITTED, array( (int) $userId ),
                         array( 'instance' => (int) $instance->id, 'object' => (int) $instance->objectId,
                                'stage' => $name !== '' ? $name : (string) $instance->stage, 'node' => $this->mainNodeId( $instance->objectId ) ),
                         array( 'reference' => 'instance:' . (int) $instance->id, 'eventKey' => 'submitted:' . (int) $instance->id . ':' . $instance->stage . ':' . (int) $instance->modified,
                                'contentObjectId' => (int) $instance->objectId, 'notifyActor' => true ) );
        }
        catch ( Throwable $e )
        {
            $this->log( self::SUBMITTED, $e );
        }
    }

    /** @return int 0 where the object has no node (yet) or cannot be read */
    private function mainNodeId( $objectId )
    {
        try
        {
            $object = $this->available() && class_exists( 'eZContentObject' ) ? eZContentObject::fetch( (int) $objectId ) : null;
            return $object ? (int) $object->attribute( 'main_node_id' ) : 0;
        }
        catch ( Throwable $e )
        {
            return 0;
        }
    }

    /**
     * The guard registered as `[Outward] Guards[expworkflow]`: true only while the workflow's own outward switch is on
     * and the script is not a bulk one. Asked at enqueue and at send. D:add-notification-channels/7
     *
     * @param bool|null     $switch  null reads expWorkflowOutwardGate::switchFromIni()
     * @param array|null    $argv    null reads $_SERVER['argv']
     * @param string[]|null $scripts null reads `[Outward] BulkScripts[]`
     * @param array|null    $frames  null reads the real stack
     * @return bool
     */
    public static function outwardAllowed( ?bool $switch = null, ?array $argv = null, ?array $scripts = null, ?array $frames = null )
    {
        try
        {
            if ( !( $switch ?? expWorkflowOutwardGate::switchFromIni() ) )
                return false;
            return expWorkflowBulk::reason( $frames, $argv, $scripts ) === null;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /** @return int[] positive ids, each once */
    private static function userIds( array $ids )
    {
        return array_values( array_unique( array_filter( array_map( 'intval', $ids ), static function ( $id ) { return $id > 0; } ) ) );
    }

    private function emit( $type, array $recipients, array $data, array $options )
    {
        try
        {
            if ( !$this->available() )
                return;
            $recipients = self::userIds( $recipients );
            if ( $recipients === array() )
                return;
            // The kernel lets an event leave the site only for an explicit true; fail closed, a bulk script counts as off.
            // D:add-notification-channels/7
            try
            {
                $outward = self::outwardAllowed( $this->outwardSwitch ) === true;
            }
            catch ( Throwable $e )
            {
                $outward = false;
            }
            $options += array( 'source' => self::SOURCE, 'outward' => $outward );
            if ( $this->sender !== null )
                call_user_func( $this->sender, $type, $recipients, $data, $options );
            else
                expUserNotificationService::notify( $type, $recipients, $data, $options );
        }
        catch ( Throwable $e )
        {
            $this->log( $type, $e );
        }
    }

    private function log( $type, Throwable $e )
    {
        $line = 'expworkflow notification ' . $type . ' failed: ' . get_class( $e );
        try
        {
            if ( class_exists( 'eZDebug', false ) )
                eZDebug::writeError( $line, __CLASS__ );
        }
        catch ( Throwable $ignored )
        {
        }
    }
}
