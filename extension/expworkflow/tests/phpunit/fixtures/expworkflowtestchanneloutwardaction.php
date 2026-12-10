<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/** Test outward action: one recipient per channel in params `channels`; `self::$refuse` channels fail. Registered only in tests. */
class expWorkflowTestChannelOutwardAction implements expWorkflowAction, expWorkflowOutwardAction
{
    /** @var array list of array( recipient, mode ) */
    public static $deliveries = array();

    /** @var string[] channels that refuse delivery */
    public static $refuse = array();

    public function validate( array $params, array $definition ) { return null; }
    public function run( expWorkflowInstance $instance, array $params ) {}
    public function isJob() { return true; }
    public function isOutward() { return true; }
    public function label() { return 'Test channel outward'; }

    public function recipients( expWorkflowInstance $instance, array $params )
    {
        return array_map( function ( $c ) { return 'channel:' . $c; }, array_values( (array) ( $params['channels'] ?? array() ) ) );
    }

    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        self::$deliveries[] = array( $recipient, $mode->value() );
        if ( in_array( substr( $recipient, 8 ), self::$refuse, true ) )
            return expWorkflowDeliveryResult::failed( 'channel refused' );
        return expWorkflowDeliveryResult::delivered();
    }

    public function preview( expWorkflowInstance $instance, array $params, $recipient )
    {
        return array( 'channel' => substr( $recipient, 8 ) );
    }

    public function sendsMail() { return false; }
    public function repeatSafe() { return true; }
}
