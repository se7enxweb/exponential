<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The `hide` action: hides every location of the object; object and versions stay. D:add-workflow-integrations/3
 */
class expWorkflowHideAction extends expWorkflowVisibilityAction
{
    protected function wantHidden()
    {
        return true;
    }

    public function label()
    {
        return 'Hide';
    }
}
