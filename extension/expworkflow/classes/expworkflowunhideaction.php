<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The `unhide` action: unhides every location of the object; object and versions stay. D:add-workflow-integrations/3
 */
class expWorkflowUnhideAction extends expWorkflowVisibilityAction
{
    protected function wantHidden()
    {
        return false;
    }

    public function label()
    {
        return 'Unhide';
    }
}
