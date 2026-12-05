<?php
/**
 * File containing the expCollaborationActions class.
 *
 * What the collaboration pages do with one item, as functions both the pages and the API (the set collaboration,
 * doc/eng-us/headless/collaboration.md) call, so the two never answer differently:
 *
 * - canOpen(): who may open an item and act on it (its participants, and whoever the filter
 *   collaboration/item/access lets in or keeps out); collaboration/item and collaboration/action ask it.
 * - messageRefusal() and addMessage(): a comment on an item, with the rules of the approval page (only while an
 *   approval waits, never an empty one).
 * - markRead(): what opening an item does (the handler's readItem(): the last read time of the requester).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCollaborationActions
{
    /** The longest message the API takes; the page has no limit of its own beyond the column */
    const MAX_MESSAGE_LENGTH = 2000;

    /**
     * Whether $user may open $item, and act on it in collaboration/action. Participants may; the filter
     * collaboration/item/access gets that answer with the item and the user, so an extension can let others in (a
     * supervisor of an approval) or keep a participant out. Only true opens it.
     *
     * @param eZCollaborationItem $item
     * @param eZUser $user
     * @param bool $isParticipant Set to whether $user takes part in the item
     * @return bool
     */
    public static function canOpen( $item, $user, &$isParticipant = false )
    {
        $isParticipant = (bool)$item->userIsParticipant( $user );
        $allowed = ezpEvent::getInstance()->filter( 'collaboration/item/access', $isParticipant, $item, $user ) === true;
        if ( $allowed !== $isParticipant )
        {
            eZDebug::writeNotice( 'A listener of collaboration/item/access ' . ( $allowed ? 'let' : 'kept' ) . ' user ' .
                                  (int)$user->attribute( 'contentobject_id' ) . ( $allowed ? ' into' : ' out of' ) . ' collaboration item ' .
                                  (int)$item->attribute( 'id' ), __METHOD__ );
        }
        return $allowed;
    }

    /**
     * Why a message cannot be added to $item, or null when it can.
     *
     * - closed: an approval that is decided (the approval page's "This approval is closed"), or an item of another
     *   type whose inbox state is not open or waiting;
     * - no_messages: the item's type keeps no messages;
     * - empty: the text is empty (the page's "Write a comment first");
     * - too_long: more than MAX_MESSAGE_LENGTH characters (only the API asks with a length).
     *
     * @param eZCollaborationItem $item
     * @param string $text
     * @param bool $checkLength
     * @return string|null
     */
    public static function messageRefusal( $item, $text, $checkLength = false )
    {
        if ( (string)$item->attribute( 'type_identifier' ) === 'ezapprove' )
        {
            if ( (int)$item->attribute( 'data_int3' ) !== eZApproveCollaborationHandler::STATUS_WAITING )
                return 'closed';
        }
        else
        {
            if ( !in_array( expCollaborationInbox::stateOf( $item ), array( expCollaborationInbox::STATE_OPEN, expCollaborationInbox::STATE_WAITING ), true ) )
                return 'closed';
            if ( !$item->attribute( 'use_messages' ) )
                return 'no_messages';
        }
        if ( trim( (string)$text ) == '' )
            return 'empty';
        if ( $checkLength && mb_strlen( (string)$text ) > self::MAX_MESSAGE_LENGTH )
            return 'too_long';
        return null;
    }

    /**
     * Adds $text as a message of $userID to $item, as the approval page's comment does: a simple message of the type
     * <type>_comment, linked with the message type of the item's handler, the item's modified time moved on. Checks
     * nothing: ask messageRefusal() first. An empty text adds nothing.
     *
     * @param eZCollaborationItem $item
     * @param string $text
     * @param int|false $userID false: the current user
     * @return eZCollaborationSimpleMessage|null the message, null when nothing was added
     */
    public static function addMessage( $item, $text, $userID = false )
    {
        if ( trim( (string)$text ) == '' )
            return null;
        if ( $userID === false )
            $userID = (int)eZUser::currentUserID();
        $type = (string)$item->attribute( 'type_identifier' );
        $message = eZCollaborationSimpleMessage::create( $type . '_comment', (string)$text, (int)$userID );
        $message->store();
        eZCollaborationItemMessageLink::addMessage( $item, $message, self::messageType( $item ), (int)$userID );
        // the participants but the author hear it (collaboration.message.added: one recipient each, never a webhook)
        if ( class_exists( 'expApiCollaborationOperations' ) )
            expApiCollaborationOperations::noteMessageAdded( $item, $message, (int)$userID );
        return $message;
    }

    /**
     * The message type a comment of $item is linked with: the approval's MESSAGE_TYPE_APPROVE, else 1 (a handler's
     * first message type).
     *
     * @param eZCollaborationItem $item
     * @return int
     */
    public static function messageType( $item )
    {
        return (string)$item->attribute( 'type_identifier' ) === 'ezapprove' ? eZApproveCollaborationHandler::MESSAGE_TYPE_APPROVE : 1;
    }

    /**
     * Marks $item read for the current user, as opening it on collaboration/item does (the handler's readItem()).
     *
     * @param eZCollaborationItem $item
     * @return bool false when the item has no handler
     */
    public static function markRead( $item )
    {
        $handler = $item->handler();
        if ( !$handler instanceof eZCollaborationItemHandler )
            return false;
        $handler->readItem( $item );
        return true;
    }
}

?>
