<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Reads the attributes of an instance's version for the draft action. D:add-workflow-integrations/5
 */
interface expWorkflowDraftReader
{
    /** @return string|null Plain text of the attribute, null when the attribute does not exist. */
    public function text( expWorkflowInstance $instance, $attribute );

    /** @return string First ezxmltext attribute identifier other than $exclude, '' when none. */
    public function firstXmlTextAttribute( expWorkflowInstance $instance, $exclude );
}
