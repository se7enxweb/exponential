<?php
/**
 * The code of kernel/content/collectinformation.php, moved into a class (#207 stage 1). The file kernel/content/collectinformation.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/collectinformation.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Content
{

class Collectinformation extends \Exponential\Runnable\ModuleView
{
    /**
     * The node the collection works with. The posted node counts only when it is a location of $object that the
     * current user may read; otherwise the main node, then any other readable location of the object is used.
     *
     * @param \eZContentObject $object
     * @param mixed $postedNodeID the posted value, anything
     * @return \eZContentObjectTreeNode|null null when no location of the object is readable
     */
    public static function collectorNode( \eZContentObject $object, $postedNodeID )
    {
        if ( is_int( $postedNodeID ) || ( is_string( $postedNodeID ) && ctype_digit( $postedNodeID ) ) )
        {
            if ( (int)$postedNodeID > 0 )
            {
                $node = \eZContentObjectTreeNode::fetch( (int)$postedNodeID );
                if ( $node instanceof \eZContentObjectTreeNode
                     && (int)$node->attribute( 'contentobject_id' ) === (int)$object->attribute( 'id' )
                     && $node->canRead() )
                {
                    return $node;
                }
            }
        }

        $node = $object->attribute( 'main_node' );
        if ( $node instanceof \eZContentObjectTreeNode && $node->canRead() )
        {
            return $node;
        }

        foreach ( $object->assignedNodes() as $node )
        {
            if ( $node instanceof \eZContentObjectTreeNode && $node->canRead() )
            {
                return $node;
            }
        }

        return null;
    }

    /**
     * Sends the mail of a collection when collect.ini [EmailSettings] SendEmailList[] asks for it for the object's
     * collector type: the template design:content/collectedinfomail/<type>.tpl gives subject, receivers, sender and
     * reply-to, as the form view does. Also called by the API set forms (forms.submit).
     *
     * @param \eZContentObject $object
     * @param \eZContentObjectTreeNode $node
     * @param \eZInformationCollection $collection
     * @param string $viewMode
     * @param array $userParameters
     * @return array|false false when the object sends no mail; else sent (the transport accepted it) and redirect (the
     *                     template's redirect_to_node_id)
     */
    public static function sendCollectedMail( $object, $node, $collection, $viewMode = 'full', array $userParameters = array() )
    {
        if ( !\eZInformationCollection::sendOutEmail( $object ) || !$node instanceof \eZContentObjectTreeNode )
            return false;
        $tpl = \eZTemplate::factory();

        $attributeHideList = \eZInformationCollection::attributeHideList();
        $informationCollectionTemplate = \eZInformationCollection::templateForObject( $object );

        $navigationPartIdentifier = 'ezcontentnavigationpart';
        $section = \eZSection::fetch( $object->attribute( 'section_id' ) );
        if ( $section )
            $navigationPartIdentifier = $section->attribute( 'navigation_part_identifier' );

        $res = \eZTemplateDesignResource::instance();
        $res->setKeys( array( array( 'object', $object->attribute( 'id' ) ),
                              array( 'node', $node->attribute( 'node_id' ) ),
                              array( 'parent_node', $node->attribute( 'parent_node_id' ) ),
                              array( 'class', $object->attribute( 'contentclass_id' ) ),
                              array( 'class_identifier', $object->attribute( 'class_identifier' ) ),
                              array( 'viewmode', $viewMode ),
                              array( 'remote_id', $object->attribute( 'remote_id' ) ),
                              array( 'node_remote_id', $node->attribute( 'remote_id' ) ),
                              array( 'navigation_part_identifier', $navigationPartIdentifier ),
                              array( 'depth', $node->attribute( 'depth' ) ),
                              array( 'url_alias', $node->attribute( 'url_alias' ) ),
                              array( 'class_group', $object->attribute( 'match_ingroup_id_list' ) ),
                              array( 'state', $object->attribute( 'state_id_array' ) ),
                              array( 'state_identifier', $object->attribute( 'state_identifier_array' ) )
                              ) );

        $tpl->setVariable( 'node_id', $node->attribute( 'node_id' ) );
        $tpl->setVariable( 'collection_id', $collection->attribute( 'id' ) );
        $tpl->setVariable( 'collection', $collection );
        $tpl->setVariable( 'node', $node );
        $tpl->setVariable( 'viewmode', $viewMode );
        $tpl->setVariable( 'view_parameters', $userParameters );
        $tpl->setVariable( 'object', $object );
        $tpl->setVariable( 'attribute_hide_list', $attributeHideList );

        $tpl->setVariable( 'collection', $collection );
        $tpl->setVariable( 'object', $object );
        // the mail leaves the site: encrypted values go out as a notice to read them after signing in (expEncryption)
        $templateResult = class_exists( 'expEncryptionContent' )
            ? \expEncryptionContent::outgoing( function () use ( $tpl, $informationCollectionTemplate ) {
                return $tpl->fetch( 'design:content/collectedinfomail/' . $informationCollectionTemplate . '.tpl' );
            } )
            : $tpl->fetch( 'design:content/collectedinfomail/' . $informationCollectionTemplate . '.tpl' );

        $subject = $tpl->variable( 'subject' );
        $receiver = $tpl->variable( 'email_receiver' );
        $ccReceivers = $tpl->variable( 'email_cc_receivers' );
        $bccReceivers = $tpl->variable( 'email_bcc_receivers' );
        $sender = $tpl->variable( 'email_sender' );
        $replyTo = $tpl->variable( 'email_reply_to' );
        $redirectToNodeID = $tpl->variable( 'redirect_to_node_id' );

        $ini = \eZINI::instance();
        $mail = new \eZMail();

        if ( $tpl->hasVariable( 'content_type' ) )
            $mail->setContentType( $tpl->variable( 'content_type' ) );

        if ( !$mail->validate( $receiver ) )
        {
            $receiver = $ini->variable( "InformationCollectionSettings", "EmailReceiver" );
            if ( !$receiver )
                $receiver = $ini->variable( "MailSettings", "AdminEmail" );
        }
        $mail->setReceiver( $receiver );

        if ( !$mail->validate( $sender ) )
        {
            $sender = $ini->variable( "MailSettings", "EmailSender" );
        }
        $mail->setSender( $sender );

        if ( !$mail->validate( $replyTo ) )
        {
            // If replyTo address is not set in the template, take it from the settings
            $replyTo = $ini->variable( "MailSettings", "EmailReplyTo" );
            if ( !$mail->validate( $replyTo ) )
            {
                // If replyTo address is not set in the settings, use the sender address
                $replyTo = $sender;
            }
        }
        $mail->setReplyTo( $replyTo );

        // Handle CC recipients
        if ( $ccReceivers )
        {
            if ( !is_array( $ccReceivers ) )
                $ccReceivers = array( $ccReceivers );
            foreach ( $ccReceivers as $ccReceiver )
            {
                if ( $mail->validate( $ccReceiver ) )
                    $mail->addCc( $ccReceiver );
            }
        }

        // Handle BCC recipients
        if ( $bccReceivers )
        {
            if ( !is_array( $bccReceivers ) )
                $bccReceivers = array( $bccReceivers );

            foreach ( $bccReceivers as $bccReceiver )
            {
                if ( $mail->validate( $bccReceiver ) )
                    $mail->addBcc( $bccReceiver );
            }
        }

        $mail->setSubject( $subject );
        \expMailTemplateBody::apply( $mail, $tpl, $templateResult );
        // encrypted values: the mail is encrypted (PGP/MIME or S/MIME) for its receivers when every one has a key, with
        // the values themselves; otherwise it keeps the notice it was rendered with (expEncryption)
        if ( class_exists( 'expEncryptionMailer' ) && \expEncryptionContent::collectionHasProtected( $collection ) )
        {
            \expEncryptionMailer::protectIfPossible( $mail, function () use ( $tpl, $informationCollectionTemplate ) {
                return $tpl->fetch( 'design:content/collectedinfomail/' . $informationCollectionTemplate . '.tpl' );
            }, $tpl->hasVariable( 'content_type' ) && stripos( (string)$tpl->variable( 'content_type' ), 'html' ) !== false ? 'text/html' : 'text/plain' );
        }
        $mailResult = \eZMailTransport::send( $mail );
        return array( 'sent' => (bool)$mailResult, 'redirect' => $redirectToNodeID );
    }

    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];
        $http = \eZHTTPTool::instance();
        $userParameters = array();

        if ( isset( $Params['UserParameters'] ) )
        {
            $userParameters = $Params['UserParameters'];
        }

        if ( $Module->isCurrentAction( 'CollectInformation' ) )
        {
            $ObjectID = $Module->actionParameter( 'ContentObjectID' );
            $NodeID = $Module->actionParameter( 'ContentNodeID' );
            $ViewMode = 'full';
            if ( $Module->hasActionParameter( 'ViewMode' ) )
                $ViewMode = $Module->actionParameter( 'ViewMode' );

            $object = \eZContentObject::fetch( $ObjectID );
            if ( !$object )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            if ( !$object->attribute( 'can_read' ) )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            $version = $object->currentVersion();
            $contentObjectAttributes = $version->contentObjectAttributes();

            $isInformationCollector = false;
            foreach ( $contentObjectAttributes as $contentObjectAttribute )
            {
                if ( $contentObjectAttribute->contentClassAttributeIsInformationCollector() )
                {
                    $isInformationCollector = true;
                    break;
                }
            }
            if ( !$isInformationCollector )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }

            $node = self::collectorNode( $object, $NodeID );
            if ( $node === null )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }
            $NodeID = (int)$node->attribute( 'node_id' );

            $user = \eZUser::currentUser();
            $isLoggedIn = $user->attribute( 'is_logged_in' );
            $allowAnonymous = true;
            if ( !$isLoggedIn )
            {
                $allowAnonymous = \eZInformationCollection::allowAnonymous( $object );
            }

            $newCollection = false;
            $collection = false;
            $userDataHandling = \eZInformationCollection::userDataHandling( $object );
            if ( $userDataHandling == 'unique' or
                 $userDataHandling == 'overwrite'  )
                $collection = \eZInformationCollection::fetchByUserIdentifier( \eZInformationCollection::currentUserIdentifier(), $object->attribute( 'id' ) );
            if ( ( !$isLoggedIn and
                   !$allowAnonymous ) or
                 ( $userDataHandling == 'unique' and
                   $collection ) )
            {
                $tpl = \eZTemplate::factory();

                $attributeHideList = \eZInformationCollection::attributeHideList();
                $informationCollectionTemplate = \eZInformationCollection::templateForObject( $object );

                $collectionID = false;
                if ( $collection )
                    $collectionID = $collection->attribute( 'id' );

                $tpl->setVariable( 'node_id', $node->attribute( 'node_id' ) );
                $tpl->setVariable( 'collection_id', $collectionID );
                $tpl->setVariable( 'collection', $collection );
                $tpl->setVariable( 'node', $node );
                $tpl->setVariable( 'object', $object );
                $tpl->setVariable( 'viewmode', $ViewMode );
                $tpl->setVariable( 'view_parameters', $userParameters );
                $tpl->setVariable( 'attribute_hide_list', $attributeHideList );
                $tpl->setVariable( 'error', true );
                $tpl->setVariable( 'error_existing_data', ( $userDataHandling == 'unique' and $collection ) );
                $tpl->setVariable( 'error_anonymous_user', ( !$isLoggedIn and !$allowAnonymous ) );

                $section = \eZSection::fetch( $object->attribute( 'section_id' ) );
                if ( $section )
                    $navigationPartIdentifier = $section->attribute( 'navigation_part_identifier' );

                $res = \eZTemplateDesignResource::instance();
                $res->setKeys( array( array( 'object', $object->attribute( 'id' ) ),
                                      array( 'node', $node->attribute( 'node_id' ) ),
                                      array( 'parent_node', $node->attribute( 'parent_node_id' ) ),
                                      array( 'class', $object->attribute( 'contentclass_id' ) ),
                                      array( 'class_identifier', $object->attribute( 'class_identifier' ) ),
                                      array( 'viewmode', $ViewMode ),
                                      array( 'remote_id', $object->attribute( 'remote_id' ) ),
                                      array( 'node_remote_id', $node->attribute( 'remote_id' ) ),
                                      array( 'navigation_part_identifier', $navigationPartIdentifier ),
                                      array( 'depth', $node->attribute( 'depth' ) ),
                                      array( 'url_alias', $node->attribute( 'url_alias' ) ),
                                      array( 'class_group', $object->attribute( 'match_ingroup_id_list' ) ),
                                      array( 'state', $object->attribute( 'state_id_array' ) ),
                                      array( 'state_identifier', $object->attribute( 'state_identifier_array' ) )
                                      ) );

                $Result = array();
                $Result['content'] = $tpl->fetch( 'design:content/collectedinfo/' . $informationCollectionTemplate . '.tpl' );
                $Result['section_id'] = $object->attribute( 'section_id' );
                $Result['node_id'] = $node->attribute( 'node_id' );
                $Result['view_parameters'] = $userParameters;
                $Result['navigation_part'] = $navigationPartIdentifier;

                $title = $object->attribute( 'name' );
                if ( $tpl->hasVariable( 'title' ) )
                    $title = $tpl->variable( 'title' );

                // create path
                $parents = $node->attribute( 'path' );

                $path = array();
                foreach ( $parents as $parent )
                {
                    $path[] = array( 'text' => $parent->attribute( 'name' ),
                                     'url' => '/content/view/full/' . $parent->attribute( 'node_id' ),
                                     'url_alias' => $parent->attribute( 'url_alias' ),
                                     'node_id' => $parent->attribute( 'node_id' ) );
                }

                $titlePath = $path;
                $path[] = array( 'text' => $object->attribute( 'name' ),
                                 'url' => false,
                                 'url_alias' => false,
                                 'node_id' => $node->attribute( 'node_id' ) );

                $titlePath[] = array( 'text' => $title,
                                      'url' => false,
                                      'url_alias' => false );

                $Result['path'] = $path;
                $Result['title_path'] = $titlePath;

                return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );
            }
            if ( !$collection )
            {
                $collection = \eZInformationCollection::create( $ObjectID, \eZInformationCollection::currentUserIdentifier() );
                $collection->store();
                $newCollection = true;
            }
            else
                $collection->setAttribute( 'modified', time() );


            // Check every attribute if it's supposed to collect information
            $attributeDataBaseName = 'ContentObjectAttribute';
            $unvalidatedAttributes = array();
            $canCollect = true;
            $requireFixup = false;
            foreach ( array_keys( $contentObjectAttributes ) as $key )
            {
                $contentObjectAttribute = $contentObjectAttributes[$key];
                $contentClassAttribute = $contentObjectAttribute->contentClassAttribute();

                if ( $contentClassAttribute->attribute( 'is_information_collector' ) )
                {
                    $inputParameters = null;
                    $status = $contentObjectAttribute->validateInformation( $http, $attributeDataBaseName, $inputParameters );
                    if ( $status == \eZInputValidator::STATE_INTERMEDIATE )
                        $requireFixup = true;
                    else if ( $status == \eZInputValidator::STATE_INVALID )
                    {
                        $canCollect = false;
                        $description = $contentObjectAttribute->attribute( 'validation_error' );
                        $hasValidationError = $contentObjectAttribute->attribute( 'has_validation_error' );
                        if ( $hasValidationError )
                        {
                            if ( !$description )
                                $description = false;
                            $validationName = $contentClassAttribute->attribute( 'name' );
                            $unvalidatedAttributes[] = array( 'id' => $contentObjectAttribute->attribute( 'id' ),
                                                              'identifier' => $contentClassAttribute->attribute( 'identifier' ),
                                                              'name' => $validationName,
                                                              'description' => $description );
                        }
                        else
                        {
                            $validationName = $contentClassAttribute->attribute( 'name' );
                            $unvalidatedAttributes[] = array( 'id' => $contentObjectAttribute->attribute( 'id' ),
                                                              'identifier' => $contentClassAttribute->attribute( 'identifier' ),
                                                              'name' => $validationName,
                                                              'description' => 'Attribute did not validate as it seems to missing in form.' );
                        }
                    }
                    else if ( $status == \eZInputValidator::STATE_ACCEPTED )
                    {
                    }
                }
            }
            $collectionAttributes = array();

            $db = \eZDB::instance();
            $db->begin();
            try
            {

                foreach ( array_keys( $contentObjectAttributes ) as $key )
                {
                    $contentObjectAttribute = $contentObjectAttributes[$key];
                    $contentClassAttribute = $contentObjectAttribute->contentClassAttribute();

                    if ( $contentClassAttribute->attribute( 'is_information_collector' ) )
                    {
                        // Collect the information for the current attribute
                        if ( $newCollection )
                            $collectionAttribute = \eZInformationCollectionAttribute::create( $collection->attribute( 'id' ) );
                        else
                            $collectionAttribute = \eZInformationCollectionAttribute::fetchByObjectAttributeID( $collection->attribute( 'id' ), $contentObjectAttribute->attribute( 'id' ) );
                        if ( $collectionAttribute and $contentObjectAttribute->collectInformation( $collection, $collectionAttribute, $http, "ContentObjectAttribute" ) )
                        {
                            if ( $canCollect )
                            {
                                $collectionAttribute->store();
                            }
                        }
                        else
                        {
                        }
                        $collectionAttributes[$contentObjectAttribute->attribute( 'id' )] = $collectionAttribute;
                    }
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

            if ( $canCollect )
            {
                $collection->sync();

                $mailed = self::sendCollectedMail( $object, $node, $collection, $ViewMode, $userParameters );
                $redirectToNodeID = $mailed ? $mailed['redirect'] : false;

                $icMap = array();
                if ( $http->hasSessionVariable( 'InformationCollectionMap' ) )
                    $icMap = $http->sessionVariable( 'InformationCollectionMap' );
                $icMap[$object->attribute( 'id' )] = $collection->attribute( 'id' );
                $http->setSessionVariable( 'InformationCollectionMap', $icMap );

                if ( is_numeric( $redirectToNodeID ) )
                {
                    $Module->redirectToView( 'view', array( 'full', $redirectToNodeID ) );
                }
                else
                {
                    $display = \eZInformationCollection::displayHandling( $object );
                    if ( $display == 'node' )
                    {
                        $Module->redirectToView( 'view', array( $ViewMode, $NodeID ) );
                    }
                    else if ( $display == 'redirect' )
                    {
                        $redirectURL = \eZInformationCollection::redirectURL( $object );
                        $Module->redirectTo( $redirectURL );
                    }
                    else
                    {
                        $Module->redirectToView( 'collectedinfo', array( $NodeID ) );
                    }
                }
            }
            else
            {
                $collection->remove();

                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->run( 'view', array( $ViewMode, $NodeID ),
                                     array( 'ViewCache' => false,
                                            'AttributeValidation' => array( 'processed' => true,
                                                                            'attributes' => $unvalidatedAttributes ),
                                            'CollectionAttributes' => $collectionAttributes ) ) );
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  \eZModule::HOOK_STATUS_CANCEL_RUN );
        }

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
