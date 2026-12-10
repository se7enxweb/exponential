<?php
/**
 * Template fetch functions of the module expworkflow (modules/expworkflow/function_definition.php).
 *
 * The kernel creates this class with "new $className()" and no arguments (eZModuleFunctionInfo::objectForClass()),
 * so it must not need constructor arguments; expWorkflowContentTab does.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package expworkflow
 */
class expWorkflowFunctionCollection
{
    /**
     * fetch( 'expworkflow', 'content_tab', hash( 'object_id', … ) ) for the current user.
     *
     * @param int $objectId
     * @return array array( 'result' => array( 'instances' => …, 'drafts' => … ) )
     */
    public function fetchContentTab( $objectId )
    {
        return expWorkflowContentTab::fetchContentTab( $objectId );
    }
}
