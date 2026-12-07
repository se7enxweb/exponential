<?php
/**
 * The events of the set editorial (doc/eng-us/headless/versions-and-editorial.md) in the event journal, so webhooks,
 * GraphQL subscriptions and events.feed offer them: a version was created, a draft was scheduled, an approval was
 * requested or decided, an edit lock was taken or given back (content edit locks, expContentLock). They are noted wherever it happens (the administration, the API, a workflow), but only where
 * the set editorial is served (its kinds are registered) and somebody listens; anywhere else noting is a no-op and
 * never fails the work that caused it.
 *
 * Every kind is bound to the content object (only who may read it hears it) and to content/versionread. The fields
 * are numbers and codes; never a field value or a name.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiEditorialEvents
{
    const VERSION_CREATED = 'version.created';
    const VERSION_SCHEDULED = 'version.scheduled';
    const APPROVAL_REQUESTED = 'approval.requested';
    const APPROVAL_DECIDED = 'approval.decided';
    const LOCK_ACQUIRED = 'content.lock.acquired';
    const LOCK_RELEASED = 'content.lock.released';

    /**
     * @return array the kinds, as expApiOperationEventProvider::eventKinds() declares them
     */
    public static function kinds()
    {
        $policy = array( 'content', 'versionread' );
        return array(
            self::VERSION_CREATED => array( 'description' => 'A version (a draft) of a content object was created.', 'object' => true, 'policy' => $policy,
                                            'fields' => array( 'version' => 'int', 'language' => 'string', 'creatorId' => 'int', 'fromVersion' => 'int' ) ),
            self::VERSION_SCHEDULED => array( 'description' => 'A draft got a publish or take-down date (and was published to wait for it).', 'object' => true,
                                              'policy' => $policy,
                                              'fields' => array( 'version' => 'int', 'publishAt' => 'string', 'takeDownAt' => 'string', 'deferred' => 'bool',
                                                                 'status' => 'string' ) ),
            self::APPROVAL_REQUESTED => array( 'description' => 'A version waits for an approval (ezapprove).', 'object' => true, 'policy' => $policy,
                                               'fields' => array( 'itemId' => 'int', 'version' => 'int', 'authorId' => 'int' ) ),
            self::APPROVAL_DECIDED => array( 'description' => 'An approval was decided: approved or denied.', 'object' => true, 'policy' => $policy,
                                             'fields' => array( 'itemId' => 'int', 'version' => 'int', 'decision' => 'string', 'deciderId' => 'int' ) ),
            self::LOCK_ACQUIRED => array( 'description' => 'A user took the edit lock of a content object in a language.', 'object' => true, 'policy' => $policy,
                                          'fields' => array( 'language' => 'string', 'userId' => 'int', 'expires' => 'string' ) ),
            self::LOCK_RELEASED => array( 'description' => 'The edit lock of a content object in a language was given back or broken (forced).', 'object' => true,
                                          'policy' => $policy, 'fields' => array( 'language' => 'string', 'userId' => 'int', 'forced' => 'bool' ) ),
        );
    }

    /**
     * Notes an event of the set where its kind is registered; never throws.
     *
     * @param string $kind
     * @param array $fields
     * @param int $objectId
     * @return bool it was noted
     */
    public static function note( $kind, array $fields, $objectId )
    {
        try
        {
            if ( (int)$objectId <= 0 || !class_exists( 'expGraphQLEventListener' ) || !class_exists( 'expGraphQLEventKinds' ) || !expGraphQLEventListener::active() )
                return false;
            if ( expGraphQLEventKinds::forSiteAccess()->definition( $kind ) === null )
                return false;
            return expGraphQLEventListener::packageEvent( $kind, $fields, (int)$objectId );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * eZContentObject::createNewVersion() made a version.
     */
    public static function versionCreated( $object, $version, $fromVersion = 0 )
    {
        if ( !is_object( $object ) || !is_object( $version ) )
            return false;
        return self::note( self::VERSION_CREATED, array( 'version' => (int)$version->attribute( 'version' ), 'language' => (string)$version->initialLanguageCode(),
                                                         'creatorId' => (int)$version->attribute( 'creator_id' ), 'fromVersion' => (int)$fromVersion ),
                           (int)$object->attribute( 'id' ) );
    }

    /**
     * eZApproveCollaborationHandler::createApproval() made an approval item.
     */
    public static function approvalRequested( $item )
    {
        if ( !is_object( $item ) )
            return false;
        return self::note( self::APPROVAL_REQUESTED, array( 'itemId' => (int)$item->attribute( 'id' ), 'version' => (int)$item->attribute( 'data_int2' ),
                                                            'authorId' => (int)$item->attribute( 'creator_id' ) ), (int)$item->attribute( 'data_int1' ) );
    }

    /**
     * An approval was decided (the approval page or editorial.approval.approve|reject).
     */
    public static function approvalDecided( $item, $accepted, $deciderId )
    {
        if ( !is_object( $item ) )
            return false;
        return self::note( self::APPROVAL_DECIDED, array( 'itemId' => (int)$item->attribute( 'id' ), 'version' => (int)$item->attribute( 'data_int2' ),
                                                          'decision' => $accepted ? 'approved' : 'denied', 'deciderId' => (int)$deciderId ),
                           (int)$item->attribute( 'data_int1' ) );
    }

    /**
     * editorial.schedule.set wrote dates into a draft.
     */
    public static function versionScheduled( $objectId, $version, $publishAt, $takeDownAt, $deferred, $status )
    {
        return self::note( self::VERSION_SCHEDULED, array( 'version' => (int)$version, 'publishAt' => (string)$publishAt, 'takeDownAt' => (string)$takeDownAt,
                                                           'deferred' => (bool)$deferred, 'status' => (string)$status ), (int)$objectId );
    }

    /**
     * expContentLock::acquire() took a lock (not when it only extended one).
     */
    public static function lockAcquired( $objectId, $language, $userId, $expires )
    {
        return self::note( self::LOCK_ACQUIRED, array( 'language' => (string)$language, 'userId' => (int)$userId,
                                                       'expires' => gmdate( 'Y-m-d\TH:i:s\Z', (int)$expires ) ), (int)$objectId );
    }

    /**
     * expContentLock::release() gave back or forceRelease() broke a lock; userId is the holder.
     */
    public static function lockReleased( $objectId, $language, $userId, $forced )
    {
        return self::note( self::LOCK_RELEASED, array( 'language' => (string)$language, 'userId' => (int)$userId, 'forced' => (bool)$forced ), (int)$objectId );
    }
}

?>
