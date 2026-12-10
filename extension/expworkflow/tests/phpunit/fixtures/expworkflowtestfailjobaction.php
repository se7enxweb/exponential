<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Test job action that fails for good: its job ends in the dead letters at once. Registered only in tests.
 */
class expWorkflowTestFailJobAction implements expWorkflowAction
{
    public function validate( array $params, array $definition )
    {
        return null;
    }

    public function run( expWorkflowInstance $instance, array $params )
    {
        throw new expQueuePermanentException( 'forced failure', 'forced' );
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
        return 'Test failing job';
    }
}
