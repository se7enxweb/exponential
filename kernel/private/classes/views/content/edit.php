<?php
/**
 * The code of kernel/content/edit.php, moved into a class (#207 stage 1). The file kernel/content/edit.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/edit.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace
{


// Its own name, not the shared checkContentActions of the original views: under a persistent-worker server (Velocity,
// ForkPerRequest=disabled) a worker keeps every function it ever defined, so with one shared name whichever view
// ran first in a worker supplied the action check of the other (a content/edit Publish then ran user/register).
if ( !function_exists( 'expContentEditCheckContentActions' ) )
{
    function expContentEditCheckContentActions( $module, $class, $object, $version, $contentObjectAttributes, $EditVersion, $EditLanguage, $FromLanguage, &$Result )
    {
        if ( $module->isCurrentAction( 'Preview' ) )
        {
            $module->redirectToView( 'versionview', array( $object->attribute('id'), $EditVersion, $EditLanguage, $FromLanguage ) );
            return eZModule::HOOK_STATUS_CANCEL_RUN;
        }

        if ( $module->isCurrentAction( 'Translate' ) )
        {
            $module->redirectToView( 'translate', array( $object->attribute( 'id' ), $EditVersion, $EditLanguage, $FromLanguage ) );
            return eZModule::HOOK_STATUS_CANCEL_RUN;
        }

        if ( $module->isCurrentAction( 'VersionEdit' ) )
        {
            if ( isset( $GLOBALS['eZRequestedURI'] ) and is_object( $GLOBALS['eZRequestedURI'] ) )
            {
                $uri = $GLOBALS['eZRequestedURI'];
                $uri = $uri->originalURIString();
                $http = eZHTTPTool::instance();
                $http->setSessionVariable( 'LastAccessesVersionURI', $uri );
            }
            $module->redirectToView( 'history', array( $object->attribute( 'id' ), $EditVersion, $EditLanguage ) );
            return eZModule::HOOK_STATUS_CANCEL_RUN;
        }

        if ( $module->isCurrentAction( 'EditLanguage' ) )
        {
            if ( $module->hasActionParameter( 'SelectedLanguage' ) )
            {
                $EditLanguage = $module->actionParameter( 'SelectedLanguage' );
                // We reset the from language to disable the translation look
                $FromLanguage = false;
                $module->redirectToView( 'edit', array( $object->attribute('id'), $EditVersion, $EditLanguage, $FromLanguage ) );
                return eZModule::HOOK_STATUS_CANCEL_RUN;
            }
        }

        if ( $module->isCurrentAction( 'TranslateLanguage' ) )
        {
            if ( $module->hasActionParameter( 'SelectedLanguage' ) )
            {
                $FromLanguage = $EditLanguage;
                $EditLanguage = $module->actionParameter( 'SelectedLanguage' );
                $module->redirectToView( 'edit', array( $object->attribute('id'), $EditVersion, $EditLanguage, $FromLanguage ) );
                return eZModule::HOOK_STATUS_CANCEL_RUN;
            }
        }

        if ( $module->isCurrentAction( 'FromLanguage' ) )
        {
            $FromLanguage = $module->actionParameter( 'FromLanguage' );
            $module->redirectToView( 'edit', array( $object->attribute('id'), $EditVersion, $EditLanguage, $FromLanguage ) );
            return eZModule::HOOK_STATUS_CANCEL_RUN;
        }

        if ( $module->isCurrentAction( 'Discard' ) )
        {
            $http = eZHTTPTool::instance();
            $objectID = $object->attribute( 'id' );
            $discardConfirm = true;
            if ( $http->hasPostVariable( 'DiscardConfirm' ) )
                $discardConfirm = $http->postVariable( 'DiscardConfirm' );
            $http->setSessionVariable( 'DiscardObjectID', $objectID );
            $http->setSessionVariable( 'DiscardObjectVersion', $EditVersion );
            $http->setSessionVariable( 'DiscardObjectLanguage', $EditLanguage );
            $http->setSessionVariable( 'DiscardConfirm', $discardConfirm );
            // the edit lock goes with the draft (content edit locks)
            if ( class_exists( 'expContentLock' ) && expContentLock::isEnabled() )
                expContentLock::release( $objectID, $EditLanguage, eZUser::currentUserID() );
            $module->redirectTo( $module->functionURI( 'removeeditversion' ) . '/' );
            return eZModule::HOOK_STATUS_CANCEL_RUN;
        }

        if ( !function_exists( 'expModuleViewContentEditComputeRedirect' ) )
        {
        // helper function which computes the redirect after
        // publishing and final store of a draft.
        function expModuleViewContentEditComputeRedirect( $module, $object, $version, $EditLanguage = false )
        {
            $http = eZHTTPTool::instance();

            $node = $object->mainNode();

            if ( $http->hasSessionVariable( 'RedirectIfDiscarded' ) )
            {
                $http->removeSessionVariable( 'RedirectIfDiscarded' );
            }

            $hasRedirected = false;
            if ( $http->hasSessionVariable( 'ParentObject' ) && $http->sessionVariable( 'NewObjectID' ) == $object->attribute( 'id' ) )
            {
                $parentArray = $http->sessionVariable( 'ParentObject' );
                $parentURL = $module->redirectionURI( 'content', 'edit', $parentArray );
                $parentObject = eZContentObject::fetch( $parentArray[0] );
                $db = eZDB::instance();
                $db->begin();
                try
                {
                    $parentObject->addContentObjectRelation( $object->attribute( 'id' ), $parentArray[1] );
                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();
                $http->removeSessionVariable( 'ParentObject' );
                $http->removeSessionVariable( 'NewObjectID' );
                $module->redirectTo( $parentURL );
                $hasRedirected = true;
            }
            if ( $http->hasSessionVariable( 'RedirectURIAfterPublish' ) && !$hasRedirected )
            {
                $uri = $http->sessionVariable( 'RedirectURIAfterPublish' );
                $http->removeSessionVariable( 'RedirectURIAfterPublish' );
                $module->redirectTo( $uri );
                $hasRedirected = true;
            }
            if ( $http->hasPostVariable( 'RedirectURIAfterPublish' )  && !$hasRedirected )
            {
                $uri = $http->postVariable( 'RedirectURIAfterPublish' );
                $module->redirectTo( $uri );
                $hasRedirected = true;
            }
            if ( $http->hasPostVariable( "BackToEdit" ) && $http->postVariable( "BackToEdit" ) )
            {
                $uri = $module->redirectionURI( 'content', 'edit', array( $object->attribute( 'id'), 'f', $EditLanguage ) );
                $module->redirectTo( $uri );
                eZDebug::writeDebug( $uri, "uri  " .  $object->attribute( 'id')  );
                $hasRedirected = true;
            }

            if ( !$hasRedirected )
            {
                if ( $http->hasPostVariable( 'RedirectURI' ) )
                {
                    $uri = $http->postVariable( 'RedirectURI' );
                    $module->redirectTo( $uri );
                }
                else if ( $node !== null )
                {
                    $ini = eZINI::instance( 'site.ini' );
                    $redirection = $ini->variable( "ContentSettings", "RedirectAfterPublish" );

                    switch ( $redirection )
                    {
                        case 'node':
                            $nodeNode = $node->attribute( 'node_id' );
                            $module->redirectToView( 'view', array( 'full', $nodeNode ) );
                            break;

                        case 'mainNode':
                            $mainNode = $node->attribute( 'main_node_id' );
                            $module->redirectToView( 'view', array( 'full', $mainNode ) );
                            break;

                        case 'rootNode':
                            $contentINI = eZINI::instance( 'content.ini' );
                            $rootNodeID = $contentINI->variable( 'NodeSettings', 'RootNode' );
                            $module->redirectToView( 'view', array( 'full', $rootNodeID ) );
                            break;

                        case 'uri':
                            $http = eZHTTPTool::instance();
                            $uri = $http->postVariable(
                                'RedirectAfterPublishUri',
                                $ini->variable( 'ContentSettings', 'RedirectAfterPublishUri' )
                            );

                            if ( !empty( $uri ) )
                            {
                                $module->redirectTo( $uri );
                                // Intentionally break inside the if condition block. Will fallback to the next case if $uri is empty.
                                break;
                            }

                        case 'parentNode':
                        default:
                            $parentNode = $node->attribute( 'parent_node_id' );
                            if ( $parentNode == 1 )
                            {
                                $parentNode = $node->attribute( 'node_id' );
                            }
                            $module->redirectToView( 'view', array( 'full', $parentNode ) );
                            break;
                    }
                }
                else
                {
                    $module->redirectToView( 'view', array( 'full', $version->attribute( 'main_parent_node_id' ) ) );
                }
            }

        }
        }

        if( $module->isCurrentAction( 'StoreExit' ) )
        {
            expModuleViewContentEditComputeRedirect( $module, $object, $version, $EditLanguage );
            return eZModule::HOOK_STATUS_CANCEL_RUN;
        }

        if ( $module->isCurrentAction( 'Publish' ) )
        {
            // Checking the source and destination language from the url,
            // if they are the same no confirmation is needed.
            if ( $EditLanguage != $FromLanguage )
            {
                $conflictingVersions = $version->hasConflicts( $EditLanguage );
                if ( $conflictingVersions )
                {
                    $tpl = eZTemplate::factory();
                    $res = eZTemplateDesignResource::instance();
                    $res->setKeys( array( array( 'object', $object->attribute( 'id' ) ),
                                        array( 'remote_id', $object->attribute( 'remote_id' ) ),
                                        array( 'class', $class->attribute( 'id' ) ),
                                        array( 'class_identifier', $class->attribute( 'identifier' ) ),
                                        array( 'class_group', $class->attribute( 'match_ingroup_id_list' ) ) ) );

                    $tpl->setVariable( 'edit_language', $EditLanguage );
                    $tpl->setVariable( 'current_version', $version->attribute( 'version' ) );
                    $tpl->setVariable( 'object', $object );
                    $tpl->setVariable( 'draft_versions', $conflictingVersions );
                    $tpl->setVariable( 'publish_without_notification', eZContentOperationCollection::publishWithoutNotification( 'PublishNotNotifyButton' ) );

                    $Result = array();
                    $Result['content'] = $tpl->fetch( 'design:content/edit_conflict.tpl' );
                    return eZModule::HOOK_STATUS_CANCEL_RUN;
                }
            }

            eZDebug::accumulatorStart( 'publish', '', 'publish' );
            $oldObjectName = $object->name();

            $behaviour = new ezpContentPublishingBehaviour();
            $behaviour->isTemporary = true;
            $behaviour->disableAsynchronousPublishing = false;
            ezpContentPublishingBehaviour::setBehaviour( $behaviour );

            $operationResult = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $object->attribute( 'id' ),
                                                                                         'version' => $version->attribute( 'version' ),
                                                                                         'notify' => !eZContentOperationCollection::publishWithoutNotification( 'PublishNotNotifyButton' ) ) );
            eZDebug::accumulatorStop( 'publish' );

            if ( ( array_key_exists( 'status', $operationResult ) && $operationResult['status'] != eZModuleOperationInfo::STATUS_CONTINUE ) )
            {
                eZDebug::writeDebug( $operationResult, getcwd() . '/kernel/content/edit.php' );
                switch( $operationResult['status'] )
                {
                    case eZModuleOperationInfo::STATUS_REPEAT:
                    {
                        eZContentOperationCollection::setVersionStatus( $object->attribute( 'id' ),
                            $version->attribute( 'version' ), eZContentObjectVersion::STATUS_REPEAT );
                    }
                    case eZModuleOperationInfo::STATUS_HALTED:
                    {
                        if ( isset( $operationResult['redirect_url'] ) )
                        {
                            $module->redirectTo( $operationResult['redirect_url'] );
                            return;
                        }
                        else if ( isset( $operationResult['result'] ) )
                        {
                            $Result = array();
                            $result = $operationResult['result'];
                            $resultContent = false;
                            if ( is_array( $result ) )
                            {
                                if ( isset( $result['content'] ) )
                                {
                                    $resultContent = $result['content'];
                                }
                                if ( isset( $result['path'] ) )
                                {
                                    $Result['path'] = $result['path'];
                                }
                            }
                            else
                            {
                                $resultContent = $result;
                            }
                            // Temporary fix to make approval workflow work with edit.
                            if ( strpos( $resultContent, 'Deffered to cron' ) === 0 )
                            {
                                $Result = null;
                            }
                            else
                            {
                                $Result['content'] = $resultContent;
                            }
                        }
                    }break;
                    case eZModuleOperationInfo::STATUS_CANCELLED:
                    {
                        $Result = array();
                        $Result['content'] = "Content publish cancelled<br/>";
                    }
                }

                /* If we already have a correct module result
                 * we don't need to continue module execution.
                 */
                if ( is_array( $Result ) )
                    return eZModule::HOOK_STATUS_CANCEL_RUN;
            }

            // update content object attributes array by refetching them from database
            $object = eZContentObject::fetch( $object->attribute( 'id' ) );
            $contentObjectAttributes = $object->attribute( 'contentobject_attributes' );

            // set chosen hidden/invisible attributes for object nodes
            $http          = eZHTTPTool::instance();
            $assignedNodes = $object->assignedNodes( true );
            foreach ( $assignedNodes as $node )
            {
                $nodeID               = $node->attribute( 'node_id' );
                $parentNodeID         = $node->attribute( 'parent_node_id' );
                $updateNodeVisibility =  false;
                $postVarName          = "FutureNodeHiddenState_$parentNodeID";

                if ( !$http->hasPostVariable( $postVarName ) )
                    $updateNodeVisibility = true;
                else
                {
                    $futureNodeHiddenState = $http->postVariable( $postVarName );
                    $db = eZDB::instance();
                    $db->begin();
                    try
                    {
                        if ( $futureNodeHiddenState == 'hidden' )
                            eZContentObjectTreeNode::hideSubTree( $node );
                        else if ( $futureNodeHiddenState == 'visible' )
                        {
                            // Shows without the hide operation: listeners of the filter content/show may keep the node hidden.
                            if ( !$node->attribute( 'is_hidden' ) || ezpEvent::getInstance()->filter( 'content/show', true, $node ) )
                                eZContentObjectTreeNode::unhideSubTree( $node );
                            else
                                $updateNodeVisibility = true;
                        }
                        else if ( $futureNodeHiddenState == 'unchanged' )
                            $updateNodeVisibility = true;
                        else
                            eZDebug::writeWarning( "Unknown value for the future node hidden state: '$futureNodeHiddenState'" );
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

                if ( $updateNodeVisibility )
                {
                    // this might be redundant
                    $db = eZDB::instance();
                    $db->begin();
                    try
                    {
                        $parentNode = eZContentObjectTreeNode::fetch( $parentNodeID );
                        eZContentObjectTreeNode::updateNodeVisibility( $node, $parentNode, /* $recursive = */ false );
                    }
                    catch ( \Throwable $e )
                    {
                        // nothing of a transaction that failed half way is committed by a later commit()
                        if ( $db->transactionCounter() > 0 )
                            $db->rollback();
                        throw $e;
                    }
                    $db->commit();
                    unset( $node, $parentNode );
                }
            }
            unset( $assignedNodes );

            $object = eZContentObject::fetch( $object->attribute( 'id' ) );

            $newObjectName = $object->name();

            $http = eZHTTPTool::instance();

            // published: the edit lock is given back (content edit locks)
            if ( class_exists( 'expContentLock' ) && expContentLock::isEnabled() )
                expContentLock::release( $object->attribute( 'id' ), $EditLanguage, eZUser::currentUserID() );

            expModuleViewContentEditComputeRedirect( $module, $object, $version, $EditLanguage );
            // we have set redirection URI for module so we don't need to continue module execution
            return eZModule::HOOK_STATUS_CANCEL_RUN;
        }
    }
}
}

namespace Exponential\View\Kernel\Content
{

class Edit extends \Exponential\Runnable\ModuleView
{
    /**
     * Tells whether a language code names a content language of the installation.
     *
     * A valid locale is not enough: a code the installation does not know as a
     * content language cannot be resolved in a permission check.
     *
     * @param mixed $code
     * @return bool
     */
    public static function isContentLanguage( $code ): bool
    {
        return is_string( $code ) && $code !== '' && \eZContentLanguage::fetchByLocale( $code ) instanceof \eZContentLanguage;
    }

    /**
     * Reads the address of the draft page's buttons in both forms.
     *
     * The older form puts the edit language in the version position and the source
     * language in the edit position; the current form is f/<edit>/<from>.
     *
     * @param bool $draftPageRequest whether the request has a draft page button
     * @return array version, edit language and source language slots
     */
    public static function draftPageSlots( $draftPageRequest, $editVersion, $editLanguage, $fromLanguage ): array
    {
        if ( $draftPageRequest && is_string( $editVersion ) && !is_numeric( $editVersion )
            && $editVersion !== 'f' && $editVersion !== 'a' && self::isContentLanguage( $editVersion ) )
        {
            return array( 'f', $editVersion, ( is_string( $editLanguage ) && $editLanguage !== '' ) ? $editLanguage : false );
        }
        return array( $editVersion, $editLanguage, $fromLanguage );
    }

    /**
     * Returns the language posted with the new-draft button, or the given one without it.
     *
     * @return mixed
     */
    protected static function postedDraftLanguage( $http, $editLanguage )
    {
        if ( $http->hasPostVariable( 'NewDraftButton' ) && $http->hasPostVariable( 'ContentObjectLanguageCode' ) )
        {
            $postedLanguage = $http->postVariable( 'ContentObjectLanguageCode' );
            if ( is_string( $postedLanguage ) && $postedLanguage !== '' )
            {
                return $postedLanguage;
            }
        }
        return $editLanguage;
    }

    /**
     * Refuses an edit or source language that is no content language of the installation.
     *
     * @return mixed the error result, or $this when run() goes on
     */
    protected function refuseUnknownLanguages( $obj, $editLanguage, $fromLanguage, &$Result, $Module )
    {
        foreach ( array( $editLanguage, $fromLanguage ) as $givenLanguage )
        {
            if ( $givenLanguage !== null && $givenLanguage !== false && $givenLanguage !== '' && !self::isContentLanguage( $givenLanguage ) )
            {
                \eZDebug::writeError( "No such content language!", 'Can not find language.' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_LANGUAGE_NOT_FOUND, 'kernel',
                          array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
            }
        }
        return $this;
    }

    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];
        require 'kernel/content/node_edit.php';
        initializeNodeEdit( $Module );
        require 'kernel/content/relation_edit.php';
        initializeRelationEdit( $Module );
        require 'kernel/content/section_edit.php';
        initializeSectionEdit( $Module );
        require 'kernel/content/state_edit.php';
        initializeStateEdit( $Module );

        $http = \eZHTTPTool::instance();

        $obj = \eZContentObject::fetch( $ObjectID );

        if ( !$obj )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );

        if ( $http->hasPostVariable( 'ChangeSectionOnly' ) )
            return $this->changeSectionOnlyResult( $http, $obj, $Module, isset( $Result ) ? $Result : null );

        // If the object has status Archived (trash) we redirect to content/restore
        // which can handle this status properly.
        if ( $obj->attribute( 'status' ) == \eZContentObject::STATUS_ARCHIVED )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'restore', array( $ObjectID ) ) );
        }

        // Check if we should switch access mode (http/https) for this object.
        \eZSSLZone::checkObject( 'content', 'edit', $obj );

        // The older address form of the draft page carries the language in the version position.
        list( $EditVersion, $EditLanguage, $FromLanguage ) = self::draftPageSlots(
            $http->hasPostVariable( 'NewDraftButton' ) || $http->hasPostVariable( 'EditButton' ),
            $EditVersion ?? null, $EditLanguage ?? null, $FromLanguage ?? null );

        // This controls if the final access check is done.
        // Some code will turn it off since they do the checking themselves.
        $isAccessChecked = false;
        $classID = $obj->attribute( 'contentclass_id' );
        $class = \eZContentClass::fetch( $classID );

        // Action for the edit_draft.tpl/edit_languages.tpl page.
        // CancelDraftButton is set for the Cancel button.
        // Note: This code is safe to place before permission checking.
        if ( ( $__return = $this->cancelDraft( $http, $obj, $Result, $Module ) ) !== $this )
            return $__return;

        // Remember redirection URI in session for later use.
        // Note: This code is safe to place before permission checking.
        if ( $http->hasPostVariable( 'RedirectURIAfterPublish' ) )
        {
            $http->setSessionVariable( 'RedirectURIAfterPublish', $http->postVariable( 'RedirectURIAfterPublish' ) );
        }
        if ( $http->hasPostVariable( 'RedirectIfDiscarded' ) )
        {
            $http->setSessionVariable( 'RedirectIfDiscarded', $http->postVariable( 'RedirectIfDiscarded' ) );
        }

        // Action for edit_draft.tpl page,
        // EditButton is the button for editing the selected version.
        // Note: This code is safe to place before permission checking.
        if ( $http->hasPostVariable( 'EditButton' ) )
        {
            if ( $http->hasPostVariable( 'SelectedVersion' ) )
            {
                $selectedVersion = $http->postVariable( 'SelectedVersion' );
                // Kept for backwards compatibility, EditLanguage may also be set in URL
                if ( $http->hasPostVariable( 'ContentObjectLanguageCode' ) )
                {
                    $EditLanguage = $http->postVariable( 'ContentObjectLanguageCode' );
                }

                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( "edit", array( $ObjectID, $selectedVersion, $EditLanguage ) ) );
            }
        }

        // A new draft is created in the posted language when there is one (kept for backwards compatibility);
        // it replaces the language of the address first, so every check below sees the language that is used.
        $EditLanguage = self::postedDraftLanguage( $http, $EditLanguage );

        //Check if there is corresponding locale for the supplied language code.
        if ( $EditLanguage != null )
        {
           $localeObject = \eZLocale::instance( $EditLanguage );
               if ( !$localeObject || !$localeObject->isValid() )
               {
                   \eZDebug::writeError( "No such locale $EditLanguage!", 'Can not find language.' );
                   return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_LANGUAGE_NOT_FOUND, 'kernel',
                             array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
               }
        }

        // A given edit or source language has to be a content language as well.
        if ( ( $__return = $this->refuseUnknownLanguages( $obj, $EditLanguage, $FromLanguage, $Result, $Module ) ) !== $this )
            return $__return;

        // Action for edit_draft.tpl page,
        // This will create a new draft of the object which the user can edit.
        if ( ( $__return = $this->newDraft( $http, $obj, $EditLanguage, $Result, $Module, $isAccessChecked, $classID, $version, $FromLanguage, $ObjectID, $params ) ) !== $this )
            return $__return;

        // Action to base current translation on a different language
        if ( $Module->isCurrentAction( 'FromLanguage' ) && $http->hasPostVariable( 'FromLanguage' ) && is_numeric( $EditVersion ) )
        {
            $FromLanguage = $http->postVariable( 'FromLanguage' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $obj->attribute( 'id' ), $EditVersion, $EditLanguage, $FromLanguage ) ) );
        }

        // Action for the edit_language.tpl page.
        // LanguageSelection is used to choose a language to edit the object in.
        if ( ( $__return = $this->selectLanguage( $http, $obj, $user, $Result, $Module, $isAccessChecked, $ObjectID, $version ) ) !== $this )
            return $__return;

        // If we have a version number we check if it exists.
        if ( is_numeric( $EditVersion ) )
        {
            $version = $obj->version( $EditVersion );
            if ( !$version )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }
        }

        // No language was specified in the URL, we need to figure out
        // the language to use.
        if ( ( $__return = $this->chooseEditLanguage( $EditLanguage, $obj, $Result, $Module, $isAccessChecked, $version, $ObjectID, $tpl, $res, $EditVersion, $section ) ) !== $this )
            return $__return;

        $ini = \eZINI::instance();

        // There version is not set but we do have a language.
        // This means we need to create a new draft for the user, or reuse
        // an existing one.
        if ( ( $__return = $this->findEditVersion( $EditVersion, $ini, $obj, $EditLanguage, $Result, $Module, $isAccessChecked, $version, $ObjectID, $section, $tpl, $res, $class, $FromLanguage, $user ) ) !== $this )
            return $__return;

        // If $isAccessChecked is still false we need to check access ourselves.
        if ( !$isAccessChecked )
        {
            // Check permission for object and version in specified language (an extension may let further editors
            // of the draft in, filter content/edit/access)
            if ( !$obj->editAccess( $version, $EditLanguage ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel',
                                             array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
            }
        }
        if ( ( $__return = $this->editLock( $http, $obj, $version, $EditVersion, $EditLanguage, $FromLanguage, $Result, $Module ) ) !== $this )
            return $__return;

        $Module->addHook( 'action_check', 'expContentEditCheckContentActions' );

        $includeResult = include( 'kernel/content/attribute_edit.php' );

        if ( $includeResult != 1 )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $includeResult );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }

    /**
     * Content edit locks (content.ini [EditLockSettings] Enabled=true): every request of the draft page takes or
     * extends the editor's lock of the object in the language. While another user holds it, opening the page shows
     * who and until when instead of the form, with a link to the object and, for a user with content/unlock, a button
     * to break the lock (BreakEditLockButton). A posted form is never refused (publishing is not blocked by a lock):
     * the page tells the editor when their lock was broken or another user holds the object now
     * (design:content/edit/lock_notice.tpl, $content_lock_warning).
     *
     * @return mixed what run() returns, or $this when run() goes on
     */
    protected function editLock( &$http, &$obj, &$version, &$EditVersion, &$EditLanguage, &$FromLanguage, &$Result, &$Module )
    {
        if ( !class_exists( '\expContentLock' ) || !\expContentLock::isEnabled() || !$version instanceof \eZContentObjectVersion )
            return $this;
        $user = \eZUser::currentUser();
        $userId = (int)$user->attribute( 'contentobject_id' );
        $objectId = (int)$obj->attribute( 'id' );
        $language = is_string( $EditLanguage ) && $EditLanguage !== '' ? $EditLanguage : (string)$version->initialLanguageCode();
        $canUnlock = \expContentLock::canUnlock( $user );
        if ( $http->hasPostVariable( 'BreakEditLockButton' ) && $canUnlock )
            \expContentLock::forceRelease( $objectId, $language, $userId );
        $result = \expContentLock::acquire( $objectId, $language, $userId );
        $tpl = \eZTemplate::factory();
        $posted = $Module->currentAction() !== false && $Module->currentAction() !== '';
        if ( $result['status'] === 'locked' && !$posted )
        {
            $tpl->setVariable( 'object', $obj );
            $tpl->setVariable( 'edit_version', $EditVersion );
            $tpl->setVariable( 'edit_language', $language );
            $tpl->setVariable( 'from_language', $FromLanguage );
            $tpl->setVariable( 'content_lock', \expContentLock::describe( $result['lock'], $userId ) );
            $tpl->setVariable( 'can_unlock', $canUnlock );
            $Result = array();
            $Result['content'] = $tpl->fetch( 'design:content/edit_locked.tpl' );
            $Result['path'] = array( array( 'text' => \ezpI18n::tr( 'kernel/content', 'Content' ), 'url' => false ),
                                     array( 'text' => (string)$obj->attribute( 'name' ), 'url' => false ) );
            return $this->viewResult( $Result, null );
        }
        $warning = $result['status'] === 'locked' ? 'taken' : $result['warning'];
        $tpl->setVariable( 'content_lock_warning', $warning === 'broken' || $warning === 'taken' ? $warning : false );
        $tpl->setVariable( 'content_lock', is_array( $result['lock'] ) ? \expContentLock::describe( $result['lock'], $userId ) : false );
        return $this;
    }

    /**
     * Part of run(), moved here unchanged (#207 stage 6); run()'s variables are passed by reference.
     *
     * @return mixed what run() returns, or $this when run() goes on
     */
    /**
     * "Set section" from the edit form (ChangeSectionOnly): assigns the chosen section in the chosen scope and returns
     * where to go next: the content job's progress page when a subtree above content.ini NowLimit nodes became a
     * job, else the form's RedirectRelativeURI (or the site's root).
     *
     * @param \eZHTTPTool $http
     * @param \eZContentObject $obj
     * @param \eZModule $Module
     * @return string
     * @throws \RuntimeException when the database could not be read (eZSection::applyTo())
     */
    protected function changeSectionOnly( &$http, &$obj, &$Module )
    {
        if ( $http->hasPostVariable( 'SelectedSectionId' ) )
        {
            $section = \eZSection::fetch( (int)$http->postVariable( 'SelectedSectionId' ) );
            $scope = \eZSection::scopeFromHTTP( $http );
            if ( $section instanceof \eZSection && $scope !== false )
            {
                $result = $section->applyToOrStartJob( $obj, $scope );
                if ( $result instanceof \expContentJob )
                    return '/content/job/' . $result->id();
            }
        }
        return $Module->hasActionParameter( 'RedirectRelativeURI' ) ? $Module->actionParameter( 'RedirectRelativeURI' ) : '/';
    }

    /**
     * Assigns only the section and goes back, or says that it was not assigned.
     *
     * @param \eZHTTPTool $http
     * @param \eZContentObject $obj
     * @param \eZModule $Module
     * @param array|null $Result
     * @return mixed the result of the view
     */
    private function changeSectionOnlyResult( $http, $obj, $Module, $Result )
    {
        try
        {
            $Module->redirectTo( $this->changeSectionOnly( $http, $obj, $Module ) );
        }
        catch ( \RuntimeException $e )
        {
            \eZDebug::writeError( $e->getMessage(), 'content/edit' );
            $section = \eZSection::fetch( (int)$http->postVariable( 'SelectedSectionId' ) );
            return $this->viewResult( \eZSection::notAssignedResult( $section, '/content/view/full/' . (int)$obj->attribute( 'main_node_id' ) ), null );
        }
        return $this->viewResult( $Result, \eZModule::HOOK_STATUS_CANCEL_RUN );
    }

    protected function cancelDraft( &$http, &$obj, &$Result, &$Module )
    {
        if( $http->hasPostVariable( 'CancelDraftButton' ) )
        {
            $nodes = $obj->assignedNodes();
            $chosenNode = null;
            foreach ( $nodes as $node )
            {
                if ( $node->attribute( 'is_main' ) )
                {
                    $chosenNode = $node;
                }
                else if ( $chosenNode === null )
                {
                    $chosenNode = $node;
                }
            }
            if ( $chosenNode )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'view', array( 'full', $chosenNode->attribute( 'node_id' ) ) ) );
            }
            else
            {
                $contentINI = \eZINI::instance( 'content.ini' );
                $rootNodeID = $contentINI->variable( 'NodeSettings', 'RootNode' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'view', array( 'full', $rootNodeID ) ) );
            }
        }

        return $this;
    }

    /**
     * Part of run(), moved here unchanged (#207 stage 6); run()'s variables are passed by reference.
     *
     * @return mixed what run() returns, or $this when run() goes on
     */
    protected function newDraft( &$http, &$obj, &$EditLanguage, &$Result, &$Module, &$isAccessChecked, &$classID, &$version, &$FromLanguage, &$ObjectID, &$params )
    {
        // Without an edit language no draft is created; the request goes on like an edit request without one.
        if ( $http->hasPostVariable( 'NewDraftButton' ) && is_string( $EditLanguage ) && $EditLanguage !== '' )
        {
            // Check permission for object in specified language
            if ( !$obj->editAccess( null, $EditLanguage ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel',
                                             array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
            }
            $isAccessChecked = true;

            // Check the new version against history limit for class $classID
            $versionlimit = \eZContentClass::versionHistoryLimit( $classID );
            $versionCount = $obj->getVersionCount();
            if ( $versionCount < $versionlimit )
            {
                $version = $obj->createNewVersionIn( $EditLanguage, $FromLanguage, false, true, \eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
                if ( !$http->hasPostVariable( 'DoNotEditAfterNewDraft' ) )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $ObjectID, $version->attribute( 'version' ), $EditLanguage ) ) );
                }
                else
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $ObjectID, 'f', $EditLanguage ) ) );
                }
            }
            else
            {
                $params = array( 'conditions'=> array( 'status' => \eZContentObjectVersion::STATUS_ARCHIVED ) );
                $versions = $obj->versions( true, $params );
                if ( count( $versions ) > 0 )
                {
                    $modified = $versions[0]->attribute( 'modified' );
                    $removeVersion = $versions[0];
                    foreach ( $versions as $version )
                    {
                        $currentModified = $version->attribute( 'modified' );
                        if ( $currentModified < $modified )
                        {
                            $modified = $currentModified;
                            $removeVersion = $version;
                        }
                    }

                    $db = \eZDB::instance();
                    $db->begin();
                    try
                    {
                        $removeVersion->removeThis();
                        $version = $obj->createNewVersionIn( $EditLanguage, false, false, true, \eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
                    }
                    catch ( \Throwable $e )
                    {
                        // nothing of a transaction that failed half way is committed by a later commit()
                        if ( $db->transactionCounter() > 0 )
                            $db->rollback();
                        throw $e;
                    }
                    $db->commit();

                    if( !$http->hasPostVariable( 'DoNotEditAfterNewDraft' ) )
                    {
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $ObjectID, $version->attribute( 'version' ), $EditLanguage ) ) );
                    }
                    else
                    {
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $ObjectID, 'f', $EditLanguage ) ) );
                    }

                    return $this->viewResult( isset( $Result ) ? $Result : null,  \eZModule::HOOK_STATUS_CANCEL_RUN );
                }
                else
                {
                    $http->setSessionVariable( 'ExcessVersionHistoryLimit', true );
                    $currentVersion = $obj->attribute( 'current_version' );
                    $Module->redirectToView( 'history', array( $ObjectID, $currentVersion, $EditLanguage ) );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  \eZModule::HOOK_STATUS_CANCEL_RUN );
                }
            }
        }

        return $this;
    }

    /**
     * Part of run(), moved here unchanged (#207 stage 6); run()'s variables are passed by reference.
     *
     * @return mixed what run() returns, or $this when run() goes on
     */
    protected function selectLanguage( &$http, &$obj, &$user, &$Result, &$Module, &$isAccessChecked, &$ObjectID, &$version )
    {
        if ( $http->hasPostVariable( 'LanguageSelection' ) )
        {
            $selectedEditLanguage = $http->postVariable( 'EditLanguage' );
            $selectedFromLanguage = $http->hasPostVariable( 'FromLanguage' ) ? $http->postVariable( 'FromLanguage' ) : '';
            if ( !self::isContentLanguage( $selectedEditLanguage ) ||
                 ( $selectedFromLanguage !== '' && !self::isContentLanguage( $selectedFromLanguage ) ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_LANGUAGE_NOT_FOUND, 'kernel',
                                             array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
            }
            if ( in_array( $selectedEditLanguage, $obj->availableLanguages() ) )
            {
                $selectedFromLanguage = false;
            }

            $user = \eZUser::currentUser();
            $parameters = array( 'conditions' =>
                                 array( 'status' => array( array( \eZContentObjectVersion::STATUS_DRAFT,
                                                                  \eZContentObjectVersion::STATUS_INTERNAL_DRAFT ) ),
                                        'creator_id' => $user->attribute( 'contentobject_id' ) ) );
            $chosenVersion = null;
            foreach ( $obj->versions( true, $parameters ) as $possibleVersion )
            {
                if ( $possibleVersion->initialLanguageCode() == $selectedEditLanguage )
                {
                    if ( !$chosenVersion ||
                         $chosenVersion->attribute( 'modified' ) < $possibleVersion->attribute( 'modified' ) )
                    {
                        $chosenVersion = $possibleVersion;
                    }
                }
            }
            // We already found a draft by the current user,
            // immediately redirect to edit page for that version.
            if ( $chosenVersion )
            {
                // Check permission for object edit in specified language
                if ( !$obj->editAccess( $chosenVersion, $selectedEditLanguage ) )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel',
                                                 array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
                }
                $isAccessChecked = true;
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $ObjectID, 'f', $selectedEditLanguage, $selectedFromLanguage ) ) );
            }
            // Check permission for object creation in specified language
            if ( !$obj->editAccess( null, $selectedEditLanguage ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel',
                                             array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
            }
            $isAccessChecked = true;

            $version = $obj->createNewVersionIn( $selectedEditLanguage, $selectedFromLanguage, false, true, \eZContentObjectVersion::STATUS_INTERNAL_DRAFT );

            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $ObjectID, $version->attribute( 'version' ), $selectedEditLanguage, $selectedFromLanguage ) ) );
        }

        return $this;
    }

    /**
     * Part of run(), moved here unchanged (#207 stage 6); run()'s variables are passed by reference.
     *
     * @return mixed what run() returns, or $this when run() goes on
     */
    protected function chooseEditLanguage( &$EditLanguage, &$obj, &$Result, &$Module, &$isAccessChecked, &$version, &$ObjectID, &$tpl, &$res, &$EditVersion, &$section )
    {
        if ( $EditLanguage == false )
        {
            // Check permission for object
            if ( !$obj->editAccess( isset( $version ) && $version ? $version : null ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel',
                                             array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
            }
            $isAccessChecked = true;
        //  $isSelfEdit = !$obj->checkAccess( 'edit' );

            // We check the $version variable which might be set above
            if ( isset( $version ) && $version )
            {
                // We have a version so we then know the language directly.
                $translationList = $version->translationList( false, false );
                if ( $translationList )
                {
                    $EditLanguage = $translationList[0];
                    // Check permission for version in specified language (decided like editAccess(), filter content/edit/access)
                    if ( !$obj->filterEditAccess( $version->checkAccess( 'edit', false, false, false, $EditLanguage ) == 1, $version, $EditLanguage ) )
                    {
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
                    }
                }
                else
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
                }
                $obj->cleanupInternalDrafts();
            }
            else
            {
                // No version so we investigate further.
                $obj->cleanupInternalDrafts();

                // Check number of languages
                $languages = \eZContentLanguage::fetchList();
                // If there is only one language we choose it for the user and goes to version choice screen.
                if ( count( $languages ) == 1 )
                {
                    $firstLanguage = array_shift( $languages );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $ObjectID, 'f', $firstLanguage->attribute( 'locale' ) ) ) );
                }

                $canCreateLanguageList = $obj->attribute( 'can_create_languages' );
                $canEditLanguageList = $obj->attribute( 'can_edit_languages' );
                if ( count( $canCreateLanguageList ) == 0 && count( $canEditLanguageList ) == 1 )
                {
                    $firstLanguage = array_shift( $canEditLanguageList );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'edit', array( $ObjectID, 'f', $firstLanguage->attribute( 'locale' ) ) ) );
                }

                // No version found, ask the user.
                $tpl = \eZTemplate::factory();
                $res = \eZTemplateDesignResource::instance();
                $res->setKeys( array( array( 'object', $obj->attribute( 'id' ) ),
                                      array( 'remote_id', $obj->attribute( 'remote_id' ) )
                 ) );

                $tpl->setVariable( 'object', $obj );
                $tpl->setVariable( 'show_existing_languages', ( $EditVersion == 'a' )? false: true );

                $Result = array();
                $Result['content'] = $tpl->fetch( 'design:content/edit_languages.tpl' );
                $Result['path'] = array( array( 'text' => \ezpI18n::tr( 'kernel/content', 'Content' ),
                                         'url' => false ),
                                  array( 'text' => \ezpI18n::tr( 'kernel/content', 'Edit' ),
                                         'url' => false ) );
                $section = \eZSection::fetch( $obj->attribute( 'section_id' ) );
                if ( $section )
                {
                    $Result['navigation_part'] = $section->attribute( 'navigation_part_identifier' );
                    $Result['section_id'] = $section->attribute( 'id' );
                }
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );
            }
        }

        return $this;
    }

    /**
     * Part of run(), moved here unchanged (#207 stage 6); run()'s variables are passed by reference.
     *
     * @return mixed what run() returns, or $this when run() goes on
     */
    protected function findEditVersion( &$EditVersion, &$ini, &$obj, &$EditLanguage, &$Result, &$Module, &$isAccessChecked, &$version, &$ObjectID, &$section, &$tpl, &$res, &$class, &$FromLanguage, &$user )
    {
        if ( !is_numeric( $EditVersion ) )
        {
            if ( $ini->variable( 'ContentSettings', 'EditDirtyObjectAction' ) == 'usecurrent' )
            {
                // Check permission for object in specified language
                if ( !$obj->editAccess( null, $EditLanguage ) )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel',
                                                 array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
                }
                $isAccessChecked = true;

                $obj->cleanupInternalDrafts();
                $version = $obj->createNewVersionIn( $EditLanguage, false, false, true, \eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( "edit", array( $ObjectID, $version->attribute( "version" ), $EditLanguage ) ) );
            }
            else
            {
                $obj->cleanupInternalDrafts();
                $draftVersions = $obj->versions( true, array( 'conditions' => array( 'status' => array( array( \eZContentObjectVersion::STATUS_DRAFT, \eZContentObjectVersion::STATUS_INTERNAL_DRAFT ) ),
                                                                                      'language_code' => $EditLanguage ) ) );
                if ( count( $draftVersions ) > 1 )
                {
                    // No permission checking required since it will ask the user what to do.

                    // There are already drafts for the specified language so we need to ask the user what to do.
                    $mostRecentDraft = $draftVersions[0];
                    foreach( $draftVersions as $currentDraft )
                    {
                        if( $currentDraft->attribute( 'modified' ) > $mostRecentDraft->attribute( 'modified' ) )
                        {
                            $mostRecentDraft = $currentDraft;
                        }
                    }

                    $section = \eZSection::fetch( $obj->attribute( 'section_id' ) );
                    $tpl = \eZTemplate::factory();
                    $res = \eZTemplateDesignResource::instance();
                    $res->setKeys( array( array( 'object', $obj->attribute( 'id' ) ),
                                        array( 'remote_id', $obj->attribute( 'remote_id' ) ),
                                        array( 'class', $class->attribute( 'id' ) ),
                                        array( 'class_identifier', $class->attribute( 'identifier' ) ),
                                        array( 'class_group', $class->attribute( 'match_ingroup_id_list' ) ),
                                        array( 'section', $obj->attribute( 'section_id' ) ),
                                        array( 'section_identifier', $section->attribute( 'identifier' ) ) ) );

                    $tpl->setVariable( 'edit_language', $EditLanguage );
                    $tpl->setVariable( 'from_language', $FromLanguage );
                    $tpl->setVariable( 'object', $obj );
                    $tpl->setVariable( 'class', $class );
                    $tpl->setVariable( 'draft_versions', $draftVersions );
                    $tpl->setVariable( 'most_recent_draft', $mostRecentDraft );

                    $Result = array();
                    $Result['content'] = $tpl->fetch( 'design:content/edit_draft.tpl' );
                    if ( $section )
                    {
                        $Result['navigation_part'] = $section->attribute( 'navigation_part_identifier' );
                        $Result['section_id'] = $section->attribute( 'id' );
                    }
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );
                }
                elseif ( count( $draftVersions ) == 1 )
                {
                    // Check permission for version in specified language
                    if ( !$obj->editAccess( $draftVersions[0], $EditLanguage ) )
                    {
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel',
                                                     array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
                    }
                    // There are already drafts for the specified language so we need to ask the user what to do.
                    $mostRecentDraft = $draftVersions[0];
                    foreach( $draftVersions as $currentDraft )
                    {
                        if( $currentDraft->attribute( 'modified' ) > $mostRecentDraft->attribute( 'modified' ) )
                        {
                            $mostRecentDraft = $currentDraft;
                        }
                    }

                    $section = \eZSection::fetch( $obj->attribute( 'section_id' ) );
                    $tpl = \eZTemplate::factory();
                    $res = \eZTemplateDesignResource::instance();
                    $res->setKeys( array( array( 'object', $obj->attribute( 'id' ) ),
                                        array( 'remote_id', $obj->attribute( 'remote_id' ) ),
                                        array( 'class', $class->attribute( 'id' ) ),
                                        array( 'class_identifier', $class->attribute( 'identifier' ) ),
                                        array( 'class_group', $class->attribute( 'match_ingroup_id_list' ) ),
                                        array( 'section', $obj->attribute( 'section_id' ) ),
                                        array( 'section_identifier', $section->attribute( 'identifier' ) ) ) );

                    $tpl->setVariable( 'edit_language', $EditLanguage );
                    $tpl->setVariable( 'from_language', $FromLanguage );
                    $tpl->setVariable( 'object', $obj );
                    $tpl->setVariable( 'class', $class );
                    $tpl->setVariable( 'draft_versions', $draftVersions );
                    $tpl->setVariable( 'most_recent_draft', $mostRecentDraft );

                    $Result = array();
                    $Result['content'] = $tpl->fetch( 'design:content/edit_draft.tpl' );
                    if ( $section )
                    {
                        $Result['navigation_part'] = $section->attribute( 'navigation_part_identifier' );
                        $Result['section_id'] = $section->attribute( 'id' );
                    }
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );
                }
                else
                {
                    // Check permission for object in specified language
                    if ( !$obj->editAccess( null, $EditLanguage ) )
                    {
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel',
                                                     array( 'AccessList' => $obj->accessList( 'edit' ) ) ) );
                    }
                    $isAccessChecked = true;

                    $version = $obj->createNewVersionIn( $EditLanguage, false, false, true, \eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( "edit", array( $ObjectID, $version->attribute( "version" ), $EditLanguage ) ) );
                }
            }
        }
        elseif ( is_numeric( $EditVersion ) )
        {
            // Fetch version
            $version = \eZContentObjectVersion::fetchVersion( $EditVersion, $obj->attribute( 'id' ) );
            if ( !is_object( $version ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }
            $user = \eZUser::currentUser();
            // Check if $user can edit the current version.
            // We should not allow to edit content without creating a new version.
            if ( ( $version->attribute( 'status' ) != \eZContentObjectVersion::STATUS_INTERNAL_DRAFT and
                   $version->attribute( 'status' ) != \eZContentObjectVersion::STATUS_DRAFT and
                   $version->attribute( 'status' ) != \eZContentObjectVersion::STATUS_REPEAT )
                  or $version->attribute( 'creator_id' ) != $user->id() )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'history', array( $ObjectID, $version->attribute( "version" ), $EditLanguage ) ) );
            }
        }

        return $this;
    }
}

}
