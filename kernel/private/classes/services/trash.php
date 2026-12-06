<?php
/**
 * File containing the Exponential\Service\Trash class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */

namespace Exponential\Service;

/**
 * Emptying the trash: one service for the trash view (content/trash), the command (bin/php/trashpurge.php)
 * and the cronjob part (cronjobs/trashpurge.php). Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 *
 *   Trash::purge( $cli, false, false, $script, 100, 1, 30 )   batched, transactional, with progress (CLI, cron)
 *   Trash::emptyTrash()                                        the view's Empty button: purgeInBatches(), then emptyArchived()
 *   Trash::purgeInBatches()                                    the batches, each in a transaction, a pause between them
 *   Trash::emptyArchived()                                     every archived object, 100 at a time
 *   Trash::purgeObjects( $ids )                                the selected objects (the view's Remove button), only those in the trash
 *   Trash::trashedIDs( $ids )                                  which of these ids are in the trash
 *   Trash::canEmpty( $user )                                   content/cleantrash
 *
 * Nothing here purges an object that is not in the trash. An object is in the trash when its status is archived
 * (eZContentObject::STATUS_ARCHIVED), the rule of the trash view, the content finder, the migration step "trash" and
 * the content API: an id posted to the Remove button whose object is published, a draft or gone is skipped, and a
 * trash entry left behind for an object that is no longer archived is dropped without touching the object.
 */
class Trash
{
    /** @var int depth of audited trash operations in progress: the outermost one is the parent event */
    private static $auditDepth = 0;

    /**
     * Runs a trash operation as one content.trash.empty event (doc/eng-us/bc/6.0/audit.md) whose children are the
     * content.object.purge events of the objects; nested calls belong to the outermost one.
     *
     * @param string $how purge_objects, empty_archived, purge_in_batches, empty_trash
     * @param callable $work returns an int count, or array( 'purged' => int, ... )
     * @param array $data extra after fields
     * @return mixed what $work returns
     */
    private static function audited( $how, $work, array $data = array() )
    {
        if ( self::$auditDepth > 0 || !class_exists( 'expAuditHook' ) || !\expAuditHook::on( 'content.trash.empty' ) )
        {
            self::$auditDepth++;
            try
            {
                return call_user_func( $work );
            }
            finally
            {
                self::$auditDepth--;
            }
        }
        $before = (int)\eZContentObjectTrashNode::trashListCount( array( 'Limitation' => array() ) );
        $parent = \expAuditHook::begin( 'content.trash.empty', array( 'object' => array( 'type' => 'trash', 'id' => $how ),
                                                                       'before' => array( 'count' => $before ) ) );
        self::$auditDepth++;
        try
        {
            $result = \expAuditHook::withParent( $parent, $work );
        }
        catch ( \Throwable $e )
        {
            self::$auditDepth--;
            \expAuditHook::end( $parent, array( 'result' => 'failed', 'reason' => 'error' ) );
            throw $e;
        }
        self::$auditDepth--;
        $purged = is_array( $result ) ? ( isset( $result['purged'] ) ? (int)$result['purged'] : 0 ) : (int)$result;
        $ok = !is_array( $result ) || !isset( $result['ok'] ) || $result['ok'];
        \expAuditHook::end( $parent, array( 'result' => $ok ? 'success' : 'failed', 'reason' => $ok ? null : 'error',
                                             'after' => $data + array( 'purged' => $purged,
                                                                       'count' => (int)\eZContentObjectTrashNode::trashListCount( array( 'Limitation' => array() ) ) ) ) );
        return $result;
    }

    /**
     * The user may empty the trash: content/cleantrash, granted fully or with limitations.
     *
     * @param \eZUser $user
     * @return bool
     */
    public static function canEmpty( $user )
    {
        $access = $user->hasAccessTo( 'content', 'cleantrash' );
        return $access['accessWord'] == 'yes' || $access['accessWord'] == 'limited';
    }

    /**
     * The ids of $objectIDs whose objects are in the trash (status archived), each once, in the order given. An id
     * that is no positive whole number, or whose object is published, a draft or gone, is left out.
     *
     * @param mixed $objectIDs content object ids, as posted
     * @return int[]
     */
    public static function trashedIDs( $objectIDs )
    {
        if ( !is_array( $objectIDs ) )
            return array();
        $ids = array();
        foreach ( $objectIDs as $id )
        {
            if ( is_int( $id ) ? $id > 0 : ( is_string( $id ) && preg_match( '/^[1-9][0-9]{0,18}$/D', trim( $id ) ) ) )
                $ids[(int)$id] = true;
        }
        if ( !$ids )
            return array();
        $archived = array();
        foreach ( array_chunk( array_keys( $ids ), 500 ) as $chunk )
        {
            $rows = \eZPersistentObject::fetchObjectList( \eZContentObject::definition(),
                                                          array( 'id' ),
                                                          array( 'id' => array( $chunk ), 'status' => \eZContentObject::STATUS_ARCHIVED ),
                                                          null,
                                                          null,
                                                          false );
            foreach ( (array)$rows as $row )
                $archived[(int)$row['id']] = true;
        }
        $trashed = array();
        foreach ( array_keys( $ids ) as $id )
        {
            if ( isset( $archived[$id] ) )
                $trashed[] = $id;
        }
        return $trashed;
    }

    /**
     * Purges the objects with these ids that are in the trash (trashedIDs()); every other id is skipped, untouched,
     * and noted in the debug output. Who may purge is the caller's check (canEmpty() for the trash view).
     *
     * @param mixed $objectIDs content object ids, as posted
     * @return int the number of objects purged
     */
    public static function purgeObjects( $objectIDs )
    {
        return self::audited( 'purge_objects', function () use ( $objectIDs )
        {
            $trashed = self::trashedIDs( $objectIDs );
            $isTrashed = array_flip( array_map( 'strval', $trashed ) );
            $skipped = array();
            foreach ( is_array( $objectIDs ) ? $objectIDs : array( $objectIDs ) as $id )
            {
                $key = is_scalar( $id ) ? substr( trim( (string)$id ), 0, 20 ) : gettype( $id );
                if ( !isset( $isTrashed[$key] ) )
                    $skipped[$key] = true;
            }
            if ( $skipped )
                \eZDebug::writeDebug( 'Skipped, not in the trash: ' . implode( ', ', array_keys( $skipped ) ), __METHOD__ );

            $purged = 0;
            foreach ( $trashed as $deleteID )
            {
                // read again just before the purge: an object restored meanwhile is no longer archived
                $objectList = \eZPersistentObject::fetchObjectList( \eZContentObject::definition(),
                                                                   null,
                                                                   array( 'id' => $deleteID, 'status' => \eZContentObject::STATUS_ARCHIVED ),
                                                                   null,
                                                                   null,
                                                                   true );
                if ( !$objectList )
                    \eZDebug::writeDebug( "Skipped object $deleteID: no longer in the trash", __METHOD__ );
                foreach ( (array)$objectList as $object )
                {
                    $object->purge();
                    $purged++;
                }
            }
            return $purged;
        } );
    }

    /**
     * Purges every archived (trashed) object, $batchSize at a time to limit the size of each transaction.
     *
     * @param int $batchSize
     * @return int the number of objects purged
     */
    public static function emptyArchived( $batchSize = 100 )
    {
        return self::audited( 'empty_archived', function () use ( $batchSize )
        {
            $purged = 0;
            while ( true )
            {
                $objectList = \eZPersistentObject::fetchObjectList( \eZContentObject::definition(),
                                                                   null,
                                                                   array( 'status' => \eZContentObject::STATUS_ARCHIVED ),
                                                                   null,
                                                                   $batchSize,
                                                                   true );
                if ( count( $objectList ) < 1 )
                    break;

                foreach ( $objectList as $object )
                {
                    $object->purge();
                    $purged++;
                }
            }
            return $purged;
        } );
    }

    /**
     * Purges what is in the trash in batches: $iterationLimit trash items at a time, each batch in a transaction
     * of its own, the content cache cleared and $sleep seconds of pause between batches. The loop of
     * eZScriptTrashPurge (the command and the cronjob part) and of the trash view's Empty button.
     *
     * The trash list is read with the current user's permissions, as content/trash shows it.
     *
     * @param int $iterationLimit trash items per batch
     * @param int $sleep seconds between batches
     * @param int|null $trashed only what was trashed before this timestamp, null for everything
     * @param callable|null $onPurged called after each object is purged, with the object
     * @param callable|null $onBatch called before ('start') and after ('end') each batch
     * @return array( 'ok' => bool, 'purged' => int ); ok is false when a batch could not be committed
     */
    public static function purgeInBatches( $iterationLimit = 100, $sleep = 1, $trashed = null, $onPurged = null, $onBatch = null )
    {
        return self::audited( 'purge_in_batches', function () use ( $iterationLimit, $sleep, $trashed, $onPurged, $onBatch )
        {
            $db = \eZDB::instance();
            $purged = 0;
            $trashCount = \eZContentObjectTrashNode::trashListCount( array( 'Trashed' => $trashed ) );
            while ( $trashCount > 0 )
            {
                if ( $onBatch )
                    call_user_func( $onBatch, 'start' );
                $trashList = \eZContentObjectTrashNode::trashList( array( 'Limit' => $iterationLimit, 'Trashed' => $trashed ), false );

                $db->begin();
                foreach ( $trashList as $trashNode )
                {
                    $object = $trashNode->attribute( 'object' );
                    if ( !$object instanceof \eZContentObject || (int)$object->attribute( 'status' ) !== \eZContentObject::STATUS_ARCHIVED )
                    {
                        // a trash entry left behind for an object that is not in the trash (restored, or published
                        // again): the entry goes, the object stays
                        $objectID = (int)$trashNode->attribute( 'contentobject_id' );
                        \eZDebug::writeDebug( "Skipped object $objectID: not in the trash; its stale trash entry is removed", __METHOD__ );
                        \eZContentObjectTrashNode::purgeForObject( $objectID );
                        continue;
                    }
                    $object->purge();
                    $purged++;
                    if ( $onPurged )
                        call_user_func( $onPurged, $object );
                }
                if ( !$db->commit() )
                    return array( 'ok' => false, 'purged' => $purged );

                $trashCount = \eZContentObjectTrashNode::trashListCount( array( 'Trashed' => $trashed ) );
                if ( $trashCount > 0 )
                {
                    // an empty batch while the count says more: stop rather than loop for ever
                    if ( !$trashList )
                        $trashCount = 0;
                    else
                    {
                        \eZContentObject::clearCache();
                        if ( $sleep > 0 )
                            sleep( $sleep );
                    }
                }
                if ( $onBatch )
                    call_user_func( $onBatch, 'end' );
            }
            return array( 'ok' => true, 'purged' => $purged );
        } );
    }

    /**
     * The trash view's Empty button: purgeInBatches() with the command's batch size and pause, then whatever
     * archived object is left without a trash entry (emptyArchived()), so the trash is empty afterwards.
     *
     * @param int $iterationLimit
     * @param int $sleep
     * @return array( 'ok' => bool, 'purged' => int )
     */
    public static function emptyTrash( $iterationLimit = 100, $sleep = 1 )
    {
        return self::audited( 'empty_trash', function () use ( $iterationLimit, $sleep )
        {
            $result = self::purgeInBatches( $iterationLimit, $sleep );
            if ( $result['ok'] )
                $result['purged'] += self::emptyArchived( $iterationLimit );
            return $result;
        } );
    }

    /**
     * Empties the trash as an unattended job: eZScriptTrashPurge, in batches of $iterationLimit with a
     * transaction each, $sleep seconds between them, optionally only what has been in the trash for
     * $trashedDays days, with progress on $cli.
     *
     * @param \eZCLI $cli
     * @param bool $quiet
     * @param bool $memoryMonitoring log memory use to var/log/trashpurge.log
     * @param \eZScript|null $script for the progress dots
     * @param int|null $iterationLimit null: 100
     * @param int|null $sleep null: 1
     * @param int|null $trashedDays null: everything
     * @return bool the trash was emptied
     */
    public static function purge( $cli, $quiet = true, $memoryMonitoring = false, $script = null,
                                  $iterationLimit = null, $sleep = null, $trashedDays = null )
    {
        $purgeHandler = new \eZScriptTrashPurge( $cli, $quiet, $memoryMonitoring, $script );
        return $purgeHandler->run( $iterationLimit, $sleep, $trashedDays );
    }
}
