<?php
/**
 * File containing the eZApproveCollaborationHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZApproveCollaborationHandler ezapprovecollaborationhandler.php
  \brief Handles approval communication using the collaboration system

  The handler uses the fields data_int1, data_int2 and data_int3 to store
  information on the contentobject and the approval status.

  - data_int1 - The content object ID
  - data_int2 - The content object version
  - data_int3 - The status of the approval, see defines.

*/

class eZApproveCollaborationHandler extends eZCollaborationItemHandler
{
    /// Approval message type
    const MESSAGE_TYPE_APPROVE = 1;

    /// Default status, no approval decision has been made
    const STATUS_WAITING = 0;

    /// The contentobject was approved and will be published.
    const STATUS_ACCEPTED = 1;

    /// The contentobject was denied and will be archived.
    const STATUS_DENIED = 2;

    /// The contentobject was deferred and will be a draft again for reediting.
    const STATUS_DEFERRED = 3;

    public function __construct()
    {
        parent::__construct(
            'ezapprove',
            ezpI18n::tr( 'kernel/classes', 'Approval' ),
            array(
                'use-messages' => true,
                'notification-types' => true,
                'notification-collection-handling' => eZCollaborationItemHandler::NOTIFICATION_COLLECTION_PER_PARTICIPATION_ROLE
            )
        );
    }

    function title( $collaborationItem )
    {
        return ezpI18n::tr( 'kernel/classes', 'Approval' );
    }

    function content( $collaborationItem )
    {
        return array( "content_object_id" => $collaborationItem->attribute( "data_int1" ),
                      "content_object_version" => $collaborationItem->attribute( "data_int2" ),
                      "approval_status" => $collaborationItem->attribute( "data_int3" ) );
    }

    function notificationParticipantTemplate( $participantRole )
    {
        if ( $participantRole == eZCollaborationItemParticipantLink::ROLE_APPROVER )
        {
            return 'approve.tpl';
        }
        else if ( $participantRole == eZCollaborationItemParticipantLink::ROLE_AUTHOR )
        {
            return 'author.tpl';
        }
        else
            return false;
    }

    /**
     * The version an approval is about, false when it is gone (or the item is). An item that names no version gives
     * false as well: eZContentObjectVersion::fetchVersion() reads 0 as the current version, which is not the one that
     * waits for approval.
     *
     * @param eZCollaborationItem|null $collaborationItem
     * @return eZContentObjectVersion|false
     */
    static function contentObjectVersion( $collaborationItem )
    {
        if ( !$collaborationItem instanceof eZCollaborationItem )
            return false;
        $contentObjectID = $collaborationItem->contentAttribute( 'content_object_id' );
        $contentObjectVersion = (int)$collaborationItem->contentAttribute( 'content_object_version' );
        if ( $contentObjectVersion < 1 )
            return false;
        return eZContentObjectVersion::fetchVersion( $contentObjectVersion, $contentObjectID );
    }

    /*!
     Updates the last_read for the participant link.
    */
    function readItem( $collaborationItem, $viewMode = false )
    {
        $collaborationItem->setLastRead();
    }

    /*!
     \return the number of messages for the approve item.
    */
    function messageCount( $collaborationItem )
    {
        return eZCollaborationItemMessageLink::fetchItemCount( array( 'item_id' => $collaborationItem->attribute( 'id' ) ) );
    }

    /*!
     \return the number of unread messages for the approve item.
    */
    function unreadMessageCount( $collaborationItem )
    {
        $lastRead = 0;
        $status = $collaborationItem->attribute( 'user_status' );
        if ( $status )
            $lastRead = $status->attribute( 'last_read' );
        return eZCollaborationItemMessageLink::fetchItemCount( array( 'item_id' => $collaborationItem->attribute( 'id' ),
                                                                      'conditions' => array( 'modified' => array( '>', $lastRead ) ) ) );
    }

    /*!
     \static
     \return the status of the approval collaboration item \a $approvalID.
    */
    static function checkApproval( $approvalID )
    {
        $collaborationItem = eZCollaborationItem::fetch( $approvalID );
        if ( $collaborationItem !== null )
        {
            return $collaborationItem->attribute( 'data_int3' );
        }
        return false;
    }

    /*!
     \static
     \return makes sure the approval item is activated for all participants \a $approvalID.
    */
    static function activateApproval( $approvalID )
    {
        $collaborationItem = eZCollaborationItem::fetch( $approvalID );
        if ( $collaborationItem !== null )
        {
            $collaborationItem->setAttribute( 'data_int3', self::STATUS_WAITING );
            $collaborationItem->setAttribute( 'status', eZCollaborationItem::STATUS_ACTIVE );
            $timestamp = time();
            $collaborationItem->setAttribute( 'modified', $timestamp );
            $collaborationItem->store();
            $participantList = eZCollaborationItemParticipantLink::fetchParticipantList( array( 'item_id' => $approvalID ) );
            foreach( $participantList as $participantLink )
            {
                $collaborationItem->setIsActive( true, $participantLink->attribute( 'participant_id' ) );
            }
            return true;
        }
        return false;
    }

    /*!
     Creates a new approval collaboration item which will approve the content object \a $contentObjectID
     with version \a $contentObjectVersion.
     The item will be added to the author \a $authorID and the approver array \a $approverIDArray.
     \return the collaboration item.
    */
    static function createApproval( $contentObjectID, $contentObjectVersion, $authorID, $approverIDArray )
    {
        $collaborationItem = eZCollaborationItem::create( 'ezapprove', $authorID );
        $collaborationItem->setAttribute( 'data_int1', $contentObjectID );
        $collaborationItem->setAttribute( 'data_int2', $contentObjectVersion );
        $collaborationItem->setAttribute( 'data_int3', false );
        $collaborationItem->store();
        $collaborationID = $collaborationItem->attribute( 'id' );

        $participantList = array( array( 'id' => array( $authorID ),
                                         'role' => eZCollaborationItemParticipantLink::ROLE_AUTHOR ),
                                  array( 'id' => $approverIDArray,
                                         'role' => eZCollaborationItemParticipantLink::ROLE_APPROVER ) );
        foreach ( $participantList as $participantItem )
        {
            foreach( $participantItem['id'] as $participantID )
            {
                $participantRole = $participantItem['role'];
                $link = eZCollaborationItemParticipantLink::create( $collaborationID, $participantID,
                                                                    $participantRole, eZCollaborationItemParticipantLink::TYPE_USER );
                $link->store();

                $profile = eZCollaborationProfile::instance( $participantID );
                $groupID = $profile->attribute( 'main_group' );
                eZCollaborationItemGroupLink::addItem( $groupID, $collaborationID, $participantID );
            }
        }

        // Create the notification
        $collaborationItem->createNotificationEvent();
        // the event approval.requested of the API set editorial, where that set is served (never fails)
        if ( class_exists( 'expApiEditorialEvents' ) )
            expApiEditorialEvents::approvalRequested( $collaborationItem );
        return $collaborationItem;
    }

    /*!
     Adds a new comment, approves the item or denies the item.
    */
    function handleCustomAction( $module, $collaborationItem )
    {
        $redirectView = 'item';
        $redirectParameters = array( 'full', $collaborationItem->attribute( 'id' ) );
        $addComment = false;

        $title = expCollaborationInbox::approvalTitle( (int)$collaborationItem->attribute( 'data_int1' ), (int)$collaborationItem->attribute( 'data_int2' ) );
        $notice = false;

        if ( $this->isCustomAction( 'Comment' ) )
        {
            $addComment = true;
            // the rules of a comment, shared with the API (expCollaborationActions)
            $refusal = expCollaborationActions::messageRefusal( $collaborationItem, $this->customInput( 'ApproveComment' ) );
            if ( $refusal === 'closed' )
            {
                expCollaborationGroupManager::setNotice( 'warning', ezpI18n::tr( 'kernel/collaboration', 'This approval is closed: comments can no longer be added.' ) );
                return $module->redirectToView( $redirectView, $redirectParameters );
            }
            if ( $refusal === 'empty' )
            {
                expCollaborationGroupManager::setNotice( 'warning', ezpI18n::tr( 'kernel/collaboration', 'Write a comment first.' ) );
                return $module->redirectToView( $redirectView, $redirectParameters );
            }
            $notice = array( 'success', ezpI18n::tr( 'kernel/collaboration', 'Your comment was added.' ) );
        }
        else if ( $this->isCustomAction( 'Accept' ) or
                  $this->isCustomAction( 'Deny' ) or
                  $this->isCustomAction( 'Defer' ) )
        {
            // check user's rights to approve
            $user = eZUser::currentUser();
            $userID = $user->attribute( 'contentobject_id' );
            $participantList = eZCollaborationItemParticipantLink::fetchParticipantList( array( 'item_id' => $collaborationItem->attribute( 'id' ) ) );

            $approveAllowed = false;
            foreach( $participantList as $participant )
            {
                if ( $participant->ParticipantID == $userID &&
                     $participant->ParticipantRole == eZCollaborationItemParticipantLink::ROLE_APPROVER )
                {
                    $approveAllowed = true;
                    break;
                }
            }
            if ( !$approveAllowed )
            {
                expCollaborationGroupManager::setNotice( 'error', ezpI18n::tr( 'kernel/collaboration', 'Only an approver of this item can approve or deny it.' ) );
                return $module->redirectToView( $redirectView, $redirectParameters );
            }

            $contentObjectVersion = $this->contentObjectVersion( $collaborationItem );
            $status = self::STATUS_DENIED;
            if ( $this->isCustomAction( 'Accept' ) )
                $status = self::STATUS_ACCEPTED;
//             else if ( $this->isCustomAction( 'Defer' ) )
//                 $status = self::STATUS_DEFERRED;
//             else if ( $this->isCustomAction( 'Deny' ) )
//                 $status = self::STATUS_DENIED;
            else if ( $this->isCustomAction( 'Defer' ) or
                      $this->isCustomAction( 'Deny' ) )
                $status = self::STATUS_DENIED;
            if ( (int)$collaborationItem->attribute( 'data_int3' ) !== self::STATUS_WAITING )
            {
                expCollaborationGroupManager::setNotice( 'warning', ezpI18n::tr( 'kernel/collaboration', 'This approval was decided already.' ) );
                return $module->redirectToView( $redirectView, $redirectParameters );
            }
            $notice = $status == self::STATUS_ACCEPTED
                ? array( 'success', ezpI18n::tr( 'kernel/collaboration', '"%1" was approved. It is published when the publishing workflow continues.', null, array( $title ) ) )
                : array( 'success', ezpI18n::tr( 'kernel/collaboration', '"%1" was denied. It is a draft for the author again.', null, array( $title ) ) );
            $collaborationItem->setAttribute( 'data_int3', $status );
            $collaborationItem->setAttribute( 'status', eZCollaborationItem::STATUS_INACTIVE );
            $timestamp = time();
            $collaborationItem->setAttribute( 'modified', $timestamp );
            $collaborationItem->setIsActive( false );
            $redirectView = 'view';
            $redirectParameters = array( 'summary' );
            $addComment = true;
        }
        if ( $addComment )
        {
            // an empty text adds nothing
            expCollaborationActions::addMessage( $collaborationItem, $this->customInput( 'ApproveComment' ) );
        }
        $collaborationItem->sync();
        // the event approval.decided of the API set editorial, where that set is served (never fails)
        if ( isset( $status ) && class_exists( 'expApiEditorialEvents' ) )
            expApiEditorialEvents::approvalDecided( $collaborationItem, $status == self::STATUS_ACCEPTED, (int)eZUser::currentUserID() );
        // An item of the event "Approve user accounts": recorded, and the workflow continues now instead of at the
        // next run of the workflow cronjob (doc/eng-us/bc/6.0/user-account-approval.md)
        if ( isset( $status ) && class_exists( 'expUserApproval' ) )
        {
            $resumed = expUserApproval::decided( $collaborationItem, $status == self::STATUS_ACCEPTED );
            if ( $resumed === 'done' && $status == self::STATUS_ACCEPTED )
                $notice = array( 'success', ezpI18n::tr( 'kernel/collaboration', 'The account "%1" was approved and published: it can sign in now.', null, array( $title ) ) );
            else if ( $resumed !== null && $status != self::STATUS_ACCEPTED )
                $notice = array( 'success', ezpI18n::tr( 'kernel/collaboration', 'The account "%1" was denied. It is not published and cannot sign in; it is a draft of its author again.', null, array( $title ) ) );
        }
        if ( $notice )
            expCollaborationGroupManager::setNotice( $notice[0], $notice[1] );
        return $module->redirectToView( $redirectView, $redirectParameters );
    }

}

?>
