<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/** Test action that claims to be outward but lacks expWorkflowOutwardAction. Registered only in tests. */
class expWorkflowTestOutwardWithoutInterfaceAction implements expWorkflowAction
{
    public function validate( array $params, array $definition ) { return null; }
    public function run( expWorkflowInstance $instance, array $params ) {}
    public function isJob() { return false; }
    public function isOutward() { return true; }
    public function label() { return 'Outward without interface'; }
}
