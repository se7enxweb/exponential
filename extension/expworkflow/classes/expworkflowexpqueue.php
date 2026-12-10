<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * expWorkflowQueue over expqueue. D:add-workflow-jobs-and-timers/7
 */
class expWorkflowExpQueue implements expWorkflowQueue
{
    public function enqueue( $type, array $payload = array(), array $options = array() )
    {
        return (string) expQueue::enqueue( $type, $payload, $options )->attribute( 'uuid' );
    }

    public function state( $uuid )
    {
        $job = expQueue::fetch( (string) $uuid );
        return $job ? (string) $job->attribute( 'state' ) : null;
    }

    public function result( $uuid )
    {
        $job = expQueue::fetch( (string) $uuid );
        return $job ? $job->resultArray() : array();
    }

    public function cancel( $uuid )
    {
        expQueue::cancel( (string) $uuid );
    }

    public function deadCount( $type )
    {
        return expQueue::count( array( 'type' => (string) $type, 'state' => 'dead' ) );
    }

    public function available()
    {
        return class_exists( 'expQueue' ) && expQueue::installed();
    }
}
