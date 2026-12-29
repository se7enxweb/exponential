<?php
/**
 * The code of kernel/workflow/edit.php, moved into a class (#207 stage 1). The file kernel/workflow/edit.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/workflow/edit.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Workflow
{

class Edit extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];

        $WorkflowID = ( isset( $Params["WorkflowID"] ) ) ? $Params["WorkflowID"] : false;

        switch ( $Params["FunctionName"] )
        {
        case "up":
        case "down":
            {
                if ( $WorkflowID !== false )
                {
                    if ( isset( $Params["EventID"] ) )
                    {
                        /** @var eZWorkflowEvent $event */
                        $event = \eZWorkflowEvent::fetch(
                            $Params["EventID"],
                            true,
                            1,
                            array( "workflow_id", "version", "placement" )
                        );

                        if ( $event instanceof \eZWorkflowEvent )
                        {
                            $event->move( $Params["FunctionName"] == "up" ? false : true );
                        }

                        $Module->redirectTo( $Module->functionURI( 'edit' ) . '/' . $WorkflowID );
                        return $this->viewResult( isset( $Result ) ? $Result : null, null );
                    }
                    else
                    {
                        \eZDebug::writeError( "Missing parameter EventID for function: " . $params["Function"] );
                        $Module->setExitStatus( \eZModule::STATUS_FAILED );
                        return $this->viewResult( isset( $Result ) ? $Result : null, null );
                    }
                }
                else
                {
                    \eZDebug::writeError( "Missing parameter WorkfowID for function: " . $params["Function"] );
                    $Module->setExitStatus( \eZModule::STATUS_FAILED );
                    return $this->viewResult( isset( $Result ) ? $Result : null, null );
                }
            } break;
        case "edit":
            {
            } break;
        default:
            {
                \eZDebug::writeError( "Undefined function: " . $params["Function"] );
                $Module->setExitStatus( \eZModule::STATUS_FAILED );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }
        }

        $GroupID = ( isset( $Params["GroupID"] ) ) ? $Params["GroupID"] : false;
        $GroupName = ( isset( $Params["GroupName"] ) ) ? $Params["GroupName"] : false;

        if ( is_numeric( $WorkflowID ) )
        {
            // try to fetch temporary version of workflow
            $workflow = \eZWorkflow::fetch( $WorkflowID, true, 1 );

            // If temporary version does not exist fetch the current
            if ( !is_object( $workflow ) )
            {
                $workflow = \eZWorkflow::fetch( $WorkflowID, true, 0 );
                if ( is_object( $workflow ) )
                {
                    $workflowGroups = \eZWorkflowGroupLink::fetchGroupList( $WorkflowID, 0, true );

                    $db = \eZDB::instance();
                    $db->begin();
                    try
                    {
                        foreach ( $workflowGroups as $workflowGroup )
                        {
                            $groupID = $workflowGroup->attribute( "group_id" );
                            $groupName = $workflowGroup->attribute( "group_name" );
                            $ingroup = \eZWorkflowGroupLink::create( $WorkflowID, 1, $groupID, $groupName );
                            $ingroup->store();
                        }
                    }
                    catch ( \Throwable $e )
                    {
                        // nothing of a transaction that failed half way is committed by a later commit()
                        if ( $db->transactionCounter() > 0 )
                            $db->rollback();
                        throw $e;
                    }
                    $db->commit();
                }
                else
                {
                    \eZDebug::writeError( "Cannot fetch workflow with WorkfowID = " . $WorkflowID );
                    $Module->setExitStatus( \eZModule::STATUS_FAILED );
                    return $this->viewResult( isset( $Result ) ? $Result : null, null );
                }
            }
        }
        else
        {
            // if WorkflowID was not given then create new workflow
            $user = \eZUser::currentUser();
            $user_id = $user->attribute( "contentobject_id" );
            $workflow = \eZWorkflow::create( $user_id );
            $workflowCount = \eZWorkflow::fetchListCount();
            ++$workflowCount;
            $workflow->setAttribute( "name", \ezpI18n::tr( 'kernel/workflow/edit', "New Workflow" ) . "$workflowCount" );

            $db = \eZDB::instance();
            $db->begin();
            try
            {
                $workflow->store();
                $WorkflowID = $workflow->attribute( "id" );
                $WorkflowVersion = $workflow->attribute( "version" );
                $ingroup = \eZWorkflowGroupLink::create( $WorkflowID, $WorkflowVersion, $GroupID, $GroupName );
                $ingroup->store();
            }
            catch ( \Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectTo( $Module->functionURI( 'edit' ) . '/' . $WorkflowID . '/' . $GroupID ) );
        }

        $http = \eZHTTPTool::instance();
        $WorkflowVersion = $workflow->attribute( "version" );

        if ( $http->hasPostVariable( "DiscardButton" ) )
        {
            $workflow->setVersion( 1 );

            $db = \eZDB::instance();
            $db->begin();
            try
            {
                $workflow->removeThis( true );
                \eZWorkflowGroupLink::removeWorkflowMembers( $WorkflowID, 1 );
            }
            catch ( \Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();

            $workflowGroups= \eZWorkflowGroupLink::fetchGroupList( $WorkflowID, 0, true );
            $groupID = false;
            if ( count( $workflowGroups ) > 0 )
                $groupID = $workflowGroups[0]->attribute( 'group_id' );
            if ( !$groupID )
                $groupID = $GroupID;
            if ( $groupID )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'workflowlist', array( $groupID ) ) );
            else
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'grouplist' ) );
        }

        $validation = array( 'processed' => false,
                             'groups' => array(),
                             'attributes' => array(),
                             'events' => array() );

        if ( $http->hasPostVariable( "AddGroupButton" ) && $http->hasPostVariable( "Workflow_group") )
        {
            $selectedGroup = $http->postVariable( "Workflow_group" );
            \eZWorkflowFunctions::addGroup( $WorkflowID, $WorkflowVersion, $selectedGroup );
        }

        if ( $http->hasPostVariable( "DeleteGroupButton" ) && $http->hasPostVariable( "group_id_checked" ) )
        {
            $selectedGroup = $http->postVariable( "group_id_checked" );
            if ( !\eZWorkflowFunctions::removeGroup( $WorkflowID, $WorkflowVersion, $selectedGroup ) )
            {
                $validation['groups'][] = array( 'text' => \ezpI18n::tr( 'kernel/workflow', 'You have to have at least one group that the workflow belongs to!' ) );
                $validation['processed'] = true;
            }
        }

        // Fetch events and types
        $event_list = $workflow->fetchEvents();
        $type_list = \eZWorkflowType::fetchRegisteredTypes();

        // Validate input
        $canStore = true;
        $requireFixup = false;
        foreach( $event_list as $event )
        {
            $eventType = $event->eventType();
            if ( !$eventType instanceof \eZWorkflowEventType )
            {
                // Can't find eventype. Most likely deactivated while workflow has not been cleant up
                \eZDebug::writeError( "Couldn't load eventype '{$event->attribute( 'workflow_type_string' )}' for workflow. Is it activated ?", 'eZWorkflow edit' );
                continue;
            }

            $status = $eventType->validateHTTPInput( $http, "WorkflowEvent", $event, $validation );

            if ( $status == \eZInputValidator::STATE_INTERMEDIATE )
                $requireFixup = true;
            else if ( $status == \eZInputValidator::STATE_INVALID )
                $canStore = false;
        }

        // Fixup input
        if ( $requireFixup )
        {
            foreach( $event_list as $event )
            {
                $eventType = $event->eventType();
                if ( !$eventType instanceof \eZWorkflowEventType )
                {
                    \eZDebug::writeError( "Couldn't load eventype '{$event->attribute( 'workflow_type_string' )}' for workflow. Is it activated ?" );
                    continue;
                }

                $status = $eventType->fixupHTTPInput( $http, "WorkflowEvent", $event );
            }
        }

        $cur_type = 0;
        // Apply HTTP POST variables
        \eZHTTPPersistence::fetch( "WorkflowEvent", \eZWorkflowEvent::definition(),
                                  $event_list, $http, true );
        if ( $http->hasPostVariable( "DeleteButton" ) )
        {
            if ( \eZHTTPPersistence::splitSelected( "WorkflowEvent", $event_list, $http, "id", $keepers, $rejects ) )
            {
                $db = \eZDB::instance();
                $db->begin();
                try
                {
                    foreach ( $rejects as $reject )
                    {
                        $reject->remove();
                    }
                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();
                $event_list = $keepers;
            }
        }

        \eZHTTPPersistence::fetch( "Workflow", \eZWorkflow::definition(),
                                  $workflow, $http, false );
        if ( $http->hasPostVariable( "WorkflowTypeString" ) )
            $cur_type = $http->postVariable( "WorkflowTypeString" );

        // set temporary version to edited workflow
        $workflow->setVersion( 1, $event_list );

        // Set new modification date
        $date_time = time();
        $workflow->setAttribute( "modified", $date_time );
        $user = \eZUser::currentUser();
        $user_id = $user->attribute( "contentobject_id" );
        $workflow->setAttribute( "modifier_id", $user_id );


        /********** Custom Action Code Start ***************/
        $customAction = false;
        $customActionAttributeID = null;
        // Check for custom actions
        if ( $http->hasPostVariable( "CustomActionButton" ) )
        {
            $customActionArray = $http->postVariable( "CustomActionButton" );
            $customActionString = key( $customActionArray );

            $customActionAttributeID = preg_match( "#^([0-9]+)_(.*)$#", $customActionString, $matchArray );
            $customActionAttributeID = $matchArray[1];
            $customAction = $matchArray[2];
        }
        /********** Custom Action Code End ***************/


        // Fetch HTTP input
        foreach( $event_list as $event )
        {
            $eventType = $event->eventType();
            if ( !$eventType instanceof \eZWorkflowEventType )
            {
                \eZDebug::writeError( "Couldn't load eventype '{$event->attribute( 'workflow_type_string' )}' for workflow. Is it activated ?" );
                continue;
            }

            try
            {
                $eventType->fetchHTTPInput( $http, "WorkflowEvent", $event );
            }
            catch ( \RuntimeException $e )
            {
                // the form is shown again with the reason, and nothing is stored
                $canStore = false;
                $validation['processed'] = true;
                $validation['events'][] = array( 'id' => $event->attribute( 'id' ), 'placement' => $event->attribute( 'placement' ),
                                                 'workflow_type' => $eventType, 'reason' => array( 'text' => $e->getMessage() ) );
            }
            if ( $customActionAttributeID == $event->attribute( "id" ) )
            {
                $event->customHTTPAction( $http, $customAction );
            }
        }

        if ( $http->hasPostVariable( "StoreButton" ) and $canStore )
        {
            // Discard existing events, workflow version 1 and store version 0
            $db = \eZDB::instance();
            $db->begin();

            $workflow->store( $event_list ); // store changes.

            // Remove old version 0 first
            \eZWorkflowGroupLink::removeWorkflowMembers( $WorkflowID, 0 );

            $workflowgroups = \eZWorkflowGroupLink::fetchGroupList( $WorkflowID, 1 );
            foreach( $workflowgroups as $workflowgroup )
            {
                $workflowgroup->setAttribute("workflow_version", 0 );
                $workflowgroup->store();
            }
            // Remove version 1
            \eZWorkflowGroupLink::removeWorkflowMembers( $WorkflowID, 1 );

            \eZWorkflow::removeEvents( false, $WorkflowID, 0 );
            $workflow->removeThis( true );
            $workflow->setVersion( 0, $event_list );
            $workflow->adjustEventPlacements( $event_list );
        //    $workflow->store( $event_list );
            $workflow->storeDefined( $event_list );
            $workflow->cleanupWorkFlowProcess();

            $db->commit();

            $workflowGroups= \eZWorkflowGroupLink::fetchGroupList( $WorkflowID, 0, true );
            $groupID = false;
            if ( count( $workflowGroups ) > 0 )
                $groupID = $workflowGroups[0]->attribute( 'group_id' );
            if ( $groupID )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'workflowlist', array( $groupID ) ) );
            else
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'grouplist' ) );
        }
        // Remove events which are to be deleted
        else if ( $http->hasPostVariable( "DeleteButton" ) )
        {
            if ( $canStore )
                $workflow->store( $event_list );
        }
        // Add new workflow event
        else if ( $http->hasPostVariable( "NewButton" ) )
        {
            if ( $canStore )
            {
                $new_event = \eZWorkflowEvent::create( $WorkflowID, $cur_type );
                $new_event_type = $new_event->eventType();
                $db = \eZDB::instance();
                $db->begin();
                try
                {

                    $new_event_type->initializeEvent( $new_event );
                    $new_event->store();

                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();
                $event_list[] = $new_event;
            }
        }
        else if ( $canStore )
        {
            $workflow->store( $event_list );
        }

        $Module->setTitle( \ezpI18n::tr( 'kernel/workflow', 'Edit workflow' ) . ' ' . $workflow->attribute( "name" ) );

        // Template handling

        $tpl = \eZTemplate::factory();

        $res = \eZTemplateDesignResource::instance();

        $res->setKeys( array( array( "workflow", $workflow->attribute( "id" ) ) ) );

        if ( isset( $GLOBALS['eZWaitUntilDateSelectedClass'] ) )
            $tpl->setVariable( "selectedClass", $GLOBALS['eZWaitUntilDateSelectedClass'] );

        $tpl->setVariable( "http", $http );
        $tpl->setVariable( "can_store", $canStore );
        $tpl->setVariable( "require_fixup", $requireFixup );
        $tpl->setVariable( "module", $Module );
        $tpl->setVariable( "workflow", $workflow );
        $tpl->setVariable( "event_list", $event_list );
        $tpl->setVariable( "workflow_type_list", $type_list );
        $tpl->setVariable( "workflow_type", $cur_type );
        $tpl->setVariable( 'validation', $validation );
        if ( isset( $GroupID ) )
        {
            $tpl->setVariable( "group_id", $GroupID );
        }

        $Result = array();
        $Result['content'] = $tpl->fetch( "design:workflow/edit.tpl" );
        $Result['path'] = array( array( 'text' => \ezpI18n::tr( 'kernel/workflow', 'Workflow' ),
                                        'url' => false ),
                                 array( 'text' => \ezpI18n::tr( 'kernel/workflow', 'Edit' ),
                                        'url' => false ) );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
