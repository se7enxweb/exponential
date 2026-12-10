<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * In-memory expWorkflowQueue for tests. D:add-workflow-jobs-and-timers/7
 */
class expWorkflowArrayQueue implements expWorkflowQueue
{
    /** @var array[] every enqueued job in order: uuid, type, payload, options, state */
    public $jobs = array();

    /** @var bool */
    public $available = true;

    /** @var array type . "\0" . key => uuid */
    protected $keys = array();

    public function enqueue( $type, array $payload = array(), array $options = array() )
    {
        $key = isset( $options['idempotency_key'] ) ? (string) $options['idempotency_key'] : '';
        if ( $key !== '' && isset( $this->keys[$type . "\0" . $key] ) )
            return $this->keys[$type . "\0" . $key];
        $uuid = sprintf( '00000000-0000-4000-8000-%012x', count( $this->jobs ) + 1 );
        $this->jobs[$uuid] = array( 'uuid' => $uuid, 'type' => (string) $type, 'payload' => $payload,
                                    'options' => $options, 'state' => 'queued' );
        if ( $key !== '' )
            $this->keys[$type . "\0" . $key] = $uuid;
        return $uuid;
    }

    public function state( $uuid )
    {
        return isset( $this->jobs[$uuid] ) ? $this->jobs[$uuid]['state'] : null;
    }

    public function result( $uuid )
    {
        return isset( $this->jobs[$uuid]['result'] ) ? $this->jobs[$uuid]['result'] : array();
    }

    /** Test helper: the result a finished job carries. */
    public function setResult( $uuid, array $result )
    {
        $this->jobs[$uuid]['result'] = $result;
    }

    public function cancel( $uuid )
    {
        if ( isset( $this->jobs[$uuid] ) && !in_array( $this->jobs[$uuid]['state'], array( 'done', 'dead', 'cancelled' ), true ) )
            $this->jobs[$uuid]['state'] = 'cancelled';
    }

    public function deadCount( $type )
    {
        $n = 0;
        foreach ( $this->jobs as $job )
        {
            if ( $job['type'] === (string) $type && $job['state'] === 'dead' )
                $n++;
        }
        return $n;
    }

    public function available()
    {
        return $this->available;
    }

    /** Test helper: sets the state a worker would have left. */
    public function setState( $uuid, $state )
    {
        $this->jobs[$uuid]['state'] = $state;
    }
}
