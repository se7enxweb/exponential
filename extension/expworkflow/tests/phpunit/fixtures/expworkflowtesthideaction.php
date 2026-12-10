<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Test action without parameters. Registered only in tests.
 */
class expWorkflowTestHideAction implements expWorkflowAction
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
        return false;
    }

    public function label()
    {
        return 'Test hide';
    }
}
