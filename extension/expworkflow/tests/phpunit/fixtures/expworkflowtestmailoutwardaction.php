<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/** Test outward action that sends mail, not repeat-safe. Records deliveries. Registered only in tests. */
class expWorkflowTestMailOutwardAction implements expWorkflowAction, expWorkflowOutwardAction
{
    /** @var array list of array( recipient, mode ) */
    public static $deliveries = array();

    /** @var array params of the last deliver() call */
    public static $lastParams = array();

    public function validate( array $params, array $definition ) { return null; }
    public function run( expWorkflowInstance $instance, array $params ) {}
    public function isJob() { return false; }
    public function isOutward() { return true; }
    public function label() { return 'Test mail outward'; }

    public function recipients( expWorkflowInstance $instance, array $params )
    {
        return array_map( function ( $id ) { return 'user:' . (int) $id; }, (array) ( $params['users'] ?? array() ) );
    }

    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        self::$lastParams = $params;
        self::$deliveries[] = array( $recipient, $mode->value() );
        return expWorkflowDeliveryResult::delivered();
    }

    public function preview( expWorkflowInstance $instance, array $params, $recipient )
    {
        return array( 'to' => $recipient, 'subject' => 'Test' );
    }

    public function sendsMail() { return true; }
    public function repeatSafe() { return false; }
}
