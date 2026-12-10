<?php
/**
 * Template fetch functions of expworkflow:
 *
 *   fetch( 'expworkflow', 'content_tab', hash( 'object_id', $id ) )   the data of the Workflow tab (expWorkflowFunctionCollection -> expWorkflowContentTab)
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved. D:add-workflow-admin-ui/7
 */

$FunctionList = array();
$FunctionList['content_tab'] = array( 'name' => 'content_tab',
                                      'operation_types' => array( 'read' ),
                                      'call_method' => array( 'class' => 'expWorkflowFunctionCollection', 'method' => 'fetchContentTab' ),
                                      'parameter_type' => 'standard',
                                      'parameters' => array( array( 'name' => 'object_id', 'type' => 'integer', 'required' => true ) ) );
