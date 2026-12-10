<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Test action: requires the parameter `to`. Records its runs. Registered only in tests.
 */
class expWorkflowTestNotifyAction implements expWorkflowAction
{
    /** @var array */
    public static $runs = array();

    public function validate( array $params, array $definition )
    {
        return empty( $params['to'] ) ? 'action_param_missing' : null;
    }

    public function run( expWorkflowInstance $instance, array $params )
    {
        self::$runs[] = $params;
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
        return 'Test notify';
    }
}
