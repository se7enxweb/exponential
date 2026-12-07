<?php
/**
 * Content edit locks (doc/eng-us/features/6.0/content-edit-locks.md): one user holds a content object in a language for
 * editing, until the lock expires (content.ini [EditLockSettings] Timeout) or is given back. The lock is advisory: the
 * edit page tells others who holds it and offers to view the object or, with the policy content/unlock, to break the
 * lock; publishing is never blocked by it.
 *
 * Off unless content.ini [EditLockSettings] Enabled=true: without it nothing is read or written and the lock operations
 * of the set editorial are not listed.
 *
 * The table ezcontentobject_lock has one row per object and language: the holder (user_id), when the lock was taken
 * (acquired), when it ends (expires) and, after an administrator broke it, who did (broken_by; expires is 0 then). A
 * broken row is kept until its holder next stores the draft, so the edit page can tell them; an expired row is free for
 * anyone and is removed by the cronjob part unlock.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentLock
{
    const TABLE = 'ezcontentobject_lock';

    /** Seconds a lock lasts after its last extension when content.ini says nothing */
    const DEFAULT_TIMEOUT = 1800;

    /** What decide() finds */
    const FREE = 'free';
    const MINE = 'mine';
    const LOCKED = 'locked';

    /**
     * @return bool content.ini [EditLockSettings] Enabled
     */
    public static function isEnabled()
    {
        $ini = eZINI::instance( 'content.ini' );
        if ( !$ini->hasVariable( 'EditLockSettings', 'Enabled' ) )
            return false;
        return in_array( strtolower( trim( (string)$ini->variable( 'EditLockSettings', 'Enabled' ) ) ), array( 'true', 'enabled', '1', 'yes' ), true );
    }

    /**
     * @return int seconds, content.ini [EditLockSettings] Timeout (at least 60)
     */
    public static function timeout()
    {
        $ini = eZINI::instance( 'content.ini' );
        $timeout = $ini->hasVariable( 'EditLockSettings', 'Timeout' ) ? (int)$ini->variable( 'EditLockSettings', 'Timeout' ) : self::DEFAULT_TIMEOUT;
        return max( 60, $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT );
    }

    // ------------------------------------------------------------------ pure

    /**
     * Who may take a lock, from its row (pure).
     *
     * @param array|null $row the row of the object and language, or null
     * @param int $userId the user asking
     * @param int $now
     * @return string FREE (nobody holds it: no row, an expired or a broken one), MINE (the user holds it) or LOCKED
     */
    public static function decide( $row, $userId, $now )
    {
        if ( !is_array( $row ) || (int)$row['expires'] <= (int)$now )
            return self::FREE;
        return (int)$row['user_id'] === (int)$userId ? self::MINE : self::LOCKED;
    }

    /**
     * What the user should be told about the lock they held before this store (pure).
     *
     * @param array|null $row the row as it was before
     * @param int $userId
     * @param int $now
     * @return string|null broken (an administrator broke it), expired (it ran out) or null
     */
    public static function warning( $row, $userId, $now )
    {
        if ( !is_array( $row ) || (int)$row['user_id'] !== (int)$userId || (int)$row['expires'] > (int)$now )
            return null;
        return (int)$row['broken_by'] > 0 ? 'broken' : 'expired';
    }

    /**
     * @param array $row
     * @return array the row with integer fields
     */
    protected static function normalise( array $row )
    {
        return array( 'contentobject_id' => (int)$row['contentobject_id'], 'language_code' => (string)$row['language_code'], 'user_id' => (int)$row['user_id'],
                      'acquired' => (int)$row['acquired'], 'expires' => (int)$row['expires'], 'broken_by' => (int)$row['broken_by'] );
    }

    // ------------------------------------------------------------------ database

    /**
     * @return array|null the row of an object and language, whatever its state
     */
    public static function row( $objectId, $language, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $rows = $db->arrayQuery( 'SELECT contentobject_id, language_code, user_id, acquired, expires, broken_by FROM ' . self::TABLE
                                 . ' WHERE contentobject_id = ' . (int)$objectId . " AND language_code = '" . $db->escapeString( (string)$language ) . "'" );
        return is_array( $rows ) && isset( $rows[0] ) ? self::normalise( $rows[0] ) : null;
    }

    /**
     * @return array|null the lock that holds an object in a language now (not expired, not broken), or null
     */
    public static function holderOf( $objectId, $language, $now = null, $db = null )
    {
        $row = self::row( $objectId, $language, $db );
        $now = $now === null ? time() : (int)$now;
        return is_array( $row ) && (int)$row['expires'] > $now ? $row : null;
    }

    /**
     * Takes or extends the lock of a user: it succeeds when nobody else holds the object in the language, and moves
     * the end of one's own lock to now + Timeout.
     *
     * @param int $objectId
     * @param string $language
     * @param int $userId
     * @param int|null $now
     * @param eZDBInterface|null $db
     * @return array status (acquired, extended or locked), lock (the row that holds it now: the user's own, or the
     *               holder's when locked), warning (broken or expired: the user's earlier lock; null otherwise)
     */
    public static function acquire( $objectId, $language, $userId, $now = null, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $now = $now === null ? time() : (int)$now;
        $objectId = (int)$objectId;
        $userId = (int)$userId;
        $language = (string)$language;
        $where = ' WHERE contentobject_id = ' . $objectId . " AND language_code = '" . $db->escapeString( $language ) . "'";
        $row = self::row( $objectId, $language, $db );
        $expires = $now + self::timeout();
        switch ( self::decide( $row, $userId, $now ) )
        {
            case self::LOCKED:
                return array( 'status' => 'locked', 'lock' => $row, 'warning' => null );

            case self::MINE:
                $db->query( 'UPDATE ' . self::TABLE . ' SET expires = ' . $expires . $where . ' AND user_id = ' . $userId );
                $row['expires'] = $expires;
                return array( 'status' => 'extended', 'lock' => $row, 'warning' => null );
        }
        $warning = self::warning( $row, $userId, $now );
        // an expired or broken row goes, but only if it is still the one read (another user may have taken it since)
        if ( $row !== null )
            $db->query( 'DELETE FROM ' . self::TABLE . $where . ' AND user_id = ' . (int)$row['user_id'] . ' AND expires = ' . (int)$row['expires'] );
        $mine = array( 'contentobject_id' => $objectId, 'language_code' => $language, 'user_id' => $userId, 'acquired' => $now, 'expires' => $expires,
                       'broken_by' => 0 );
        $inserted = $db->query( 'INSERT INTO ' . self::TABLE . ' ( contentobject_id, language_code, user_id, acquired, expires, broken_by ) VALUES ( '
                                . $objectId . ", '" . $db->escapeString( $language ) . "', " . $userId . ', ' . $now . ', ' . $expires . ', 0 )' );
        if ( $inserted === false )
        {
            // somebody was quicker (the primary key refused the row): theirs holds it
            $nowRow = self::row( $objectId, $language, $db );
            if ( self::decide( $nowRow, $userId, $now ) !== self::MINE )
                return array( 'status' => 'locked', 'lock' => $nowRow, 'warning' => $warning );
            $mine = $nowRow;
        }
        expApiEditorialEvents::lockAcquired( $objectId, $language, $userId, $expires );
        return array( 'status' => 'acquired', 'lock' => $mine, 'warning' => $warning );
    }

    /**
     * Moves the end of the user's own lock that holds now to now + Timeout, and does nothing else: a store that does
     * not go through the edit page (the autosave, eZContentObject::storeInput()) keeps the lock alive, and a script
     * that never took one takes none.
     *
     * @return bool the user held the lock and it was extended
     */
    public static function extend( $objectId, $language, $userId, $now = null, $db = null )
    {
        try
        {
            $db = $db ?: eZDB::instance();
            $now = $now === null ? time() : (int)$now;
            $row = self::row( $objectId, $language, $db );
            if ( self::decide( $row, $userId, $now ) !== self::MINE )
                return false;
            $db->query( 'UPDATE ' . self::TABLE . ' SET expires = ' . ( $now + self::timeout() ) . ' WHERE contentobject_id = ' . (int)$objectId
                        . " AND language_code = '" . $db->escapeString( (string)$language ) . "' AND user_id = " . (int)$userId );
            return true;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * Gives back the user's own lock (also an expired or broken row of theirs, which is only a note then).
     *
     * @return bool a row of the user was removed
     */
    public static function release( $objectId, $language, $userId, $now = null, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $now = $now === null ? time() : (int)$now;
        $row = self::row( $objectId, $language, $db );
        if ( $row === null || (int)$row['user_id'] !== (int)$userId )
            return false;
        $db->query( 'DELETE FROM ' . self::TABLE . ' WHERE contentobject_id = ' . (int)$objectId . " AND language_code = '"
                    . $db->escapeString( (string)$language ) . "' AND user_id = " . (int)$userId );
        if ( (int)$row['expires'] > $now )
            expApiEditorialEvents::lockReleased( (int)$objectId, (string)$language, (int)$userId, false );
        return true;
    }

    /**
     * Breaks the lock of anyone (the caller checked content/unlock): the row stays as a note for its holder, who is
     * told at the next store, and the break is audited (content.object.lock.break).
     *
     * @param int $byUserId who breaks it
     * @return array|null the lock that was broken, or null when nobody held the object in the language
     */
    public static function forceRelease( $objectId, $language, $byUserId, $now = null, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $now = $now === null ? time() : (int)$now;
        $row = self::holderOf( $objectId, $language, $now, $db );
        if ( $row === null )
            return null;
        $db->query( 'UPDATE ' . self::TABLE . ' SET expires = 0, broken_by = ' . (int)$byUserId . ' WHERE contentobject_id = ' . (int)$objectId
                    . " AND language_code = '" . $db->escapeString( (string)$language ) . "' AND user_id = " . (int)$row['user_id'] );
        if ( class_exists( 'expAuditHook' ) )
        {
            // built only when the name is recorded, and never failing the break (the hook catches)
            expAuditHook::emit( 'content.object.lock.break', function () use ( $objectId, $language, $row, $byUserId ) {
                return array(
                    'object' => expAuditHook::object( (int)$objectId ),
                    'before' => array( 'language' => (string)$language, 'holder_id' => (int)$row['user_id'], 'acquired' => (int)$row['acquired'],
                                       'expires' => (int)$row['expires'] ),
                    'after' => array( 'broken_by' => (int)$byUserId ),
                );
            } );
        }
        expApiEditorialEvents::lockReleased( (int)$objectId, (string)$language, (int)$row['user_id'], true );
        return $row;
    }

    /**
     * Removes the rows that ended before $now: expired locks and the notes of broken ones (the cronjob part unlock).
     *
     * @return int|null rows removed (null: the table is not there)
     */
    public static function removeExpired( $now = null, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $now = $now === null ? time() : (int)$now;
        try
        {
            $rows = $db->arrayQuery( 'SELECT COUNT(*) AS n FROM ' . self::TABLE . ' WHERE expires < ' . $now );
        }
        catch ( Throwable $e )
        {
            $rows = false;
        }
        if ( !is_array( $rows ) )
            return null;
        $count = isset( $rows[0] ) ? (int)array_values( $rows[0] )[0] : 0;
        if ( $count > 0 )
            $db->query( 'DELETE FROM ' . self::TABLE . ' WHERE expires < ' . $now );
        return $count;
    }

    /**
     * A lock as the edit page and the set editorial show it: the holder by id and name only.
     *
     * @param array $row
     * @param int $userId the requester
     * @return array userId, userName, acquired, expires (timestamps), mine
     */
    public static function describe( array $row, $userId )
    {
        $holder = class_exists( 'eZContentObject' ) ? eZContentObject::fetch( (int)$row['user_id'] ) : null;
        return array( 'userId' => (int)$row['user_id'], 'userName' => $holder instanceof eZContentObject ? (string)$holder->attribute( 'name' ) : '',
                      'acquired' => (int)$row['acquired'], 'expires' => (int)$row['expires'], 'mine' => (int)$row['user_id'] === (int)$userId );
    }

    /**
     * @return bool the user may break locks of others (content/unlock)
     */
    public static function canUnlock( eZUser $user )
    {
        $access = $user->hasAccessTo( 'content', 'unlock' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }
}

?>
