<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Test action that runs as a queued job. Registered only in tests.
 */
class expWorkflowTestJobAction implements expWorkflowAction
{
    public function validate( array $params, array $definition )
    {
        return null;
    }

    public function run( expWorkflowInstance $instance, array $params )
    {
    }

    public function isOutward()
    {
        return false;
    }

    public function isJob()
    {
        return true;
    }

    public function label()
    {
        return 'Test job';
    }
}
