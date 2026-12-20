<?php
/**
 * File containing the expUserNotificationService class.
 *
 * Stores and reads the notifications of users (table expusernotif). A static facade over an instance with an
 * injectable clock. Every read and change method takes the owner and filters by it; a notification of another user
 * answers as not found. The write methods never throw into the caller: a database error is logged (the method and
 * the source, never the user) and answered by an empty result, 0 or false. The read methods answer empty on error.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationService
{
    const TABLE = 'expusernotif';
    const DELIVERY_TABLE = 'expusernotif_delivery';

    /** @var expUserNotificationService|null */
    protected static $instance = null;

    /** @var callable returns the current time as an integer */
    protected $clock;

    /**
     * @param callable|null $clock returns the current time as an integer, for tests
     */
    public function __construct( $clock = null )
    {
        $this->clock = $clock !== null ? $clock : 'time';
    }

    /** @return expUserNotificationService */
    public static function instance()
    {
        if ( self::$instance === null )
            self::$instance = new self();
        return self::$instance;
    }

    public static function setInstanceForTest( expUserNotificationService $service )
    {
        self::$instance = $service;
    }

    public static function resetInstance()
    {
        self::$instance = null;
    }

    /**
     * Stores a notification for each recipient.
     *
     * Options: source, reference, eventKey (a notification with the same owner, type and key is stored once; a check before the insert, so two truly concurrent calls can still both store),
     * contentObjectId, actorId (default the current user; not notified unless notifyActor is true), outward (only a
     * true value lets the event go to the outward channels; missing or false keeps it in the site), siteaccess
     * (accepted, not read yet).
     *
     * @param string $type a registered type identifier
     * @param int[] $recipientUserIds
     * @param array $data ids and numbers of the event, never a rendered text
     * @param array $options
     * @return expUserNotificationResult
     */
    public static function notify( $type, array $recipientUserIds, array $data = array(), array $options = array() )
    {
        return self::instance()->notifyUsers( $type, $recipientUserIds, $data, $options );
    }

    public static function find( $userId, array $filter = array(), $offset = 0, $limit = 0 )
    {
        return self::instance()->findFor( $userId, $filter, $offset, $limit );
    }

    public static function count( $userId, array $filter = array() )
    {
        return self::instance()->countFor( $userId, $filter );
    }

    public static function pendingCount( $userId )
    {
        return self::instance()->pendingCountFor( $userId );
    }

    public static function get( $userId, $id )
    {
        return self::instance()->getFor( $userId, $id );
    }

    public static function markRead( $userId, $id )
    {
        return self::instance()->setRead( $userId, $id, true );
    }

    public static function markUnread( $userId, $id )
    {
        return self::instance()->setRead( $userId, $id, false );
    }

    public static function markAllRead( $userId, array $filter = array() )
    {
        return self::instance()->markAllReadFor( $userId, $filter );
    }

    /** @return int number of the user's unread notifications of the source and reference marked read */
    public static function markReadForReference( $userId, $source, $reference )
    {
        return self::instance()->markReadForReferenceFor( $userId, $source, $reference );
    }

    /** @return int number of notifications removed, of all owners */
    public static function removeForReference( $source, $reference )
    {
        return self::instance()->removeForReferenceFor( $source, $reference );
    }

    /**
     * The one-time notices of the browser channel for the user's next admin page. The flag is cleared in the same
     * call, so a notice is shown once (select then update: two simultaneous requests of one user may both get it,
     * and the notification itself stays in the list). The caller checks the user's right to the notifications; the
     * url is the type's own path, not yet made absolute, and empty for gone or hidden content and for a url that is
     * not a path of this site (as in expUserNotificationFeed::row()). A row whose type gives no title is dropped.
     *
     * @return array[] at most [Bell] NoticeLimit entries with the keys text and url (url may be empty)
     */
    public static function takeBrowserNotices( $userId )
    {
        return self::instance()->takeBrowserNoticesFor( $userId );
    }

    public static function delete( $userId, $id )
    {
        return self::instance()->deleteFor( $userId, $id );
    }

    /**
     * Deletes old rows: read notifications older than $readDays, all notifications older than $allDays and finished
     * delivery rows older than $deliveryDays. 0 keeps that class for good.
     *
     * @return array notifications and deliveries, the numbers deleted (the numbers that would be, in a dry run)
     */
    public static function cleanup( $readDays, $allDays, $dryRun = false, $deliveryDays = 30 )
    {
        return self::instance()->cleanupRows( $readDays, $allDays, $dryRun, $deliveryDays );
    }

    /** @return expUserNotificationResult */
    public function notifyUsers( $type, array $recipientUserIds, array $data = array(), array $options = array() )
    {
        $result = new expUserNotificationResult();
        $source = isset( $options['source'] ) && is_scalar( $options['source'] ) ? (string)$options['source'] : '';
        try
        {
            if ( !expUserNotificationTypeRegistry::has( $type ) )
            {
                $this->log( 'notify', $source, 'unknown notification type ' . substr( (string)( is_scalar( $type ) ? $type : '' ), 0, 120 ) );
                return $result->addSkipped( null, 'unknown_type' );
            }

            $actorId = isset( $options['actorId'] ) ? (int)$options['actorId'] : (int)eZUser::currentUserID();
            $notifyActor = !empty( $options['notifyActor'] );
            $eventKey = isset( $options['eventKey'] ) ? (string)$options['eventKey'] : '';
            $json = json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
            if ( $json === false )
                $json = '{}';

            $recipients = array();
            foreach ( $recipientUserIds as $candidate )
            {
                if ( ( is_int( $candidate ) || ( is_string( $candidate ) && ctype_digit( $candidate ) ) ) && (int)$candidate > 0 )
                    $recipients[(int)$candidate] = true;
                else
                    $result->addSkipped( null, 'invalid_recipient' );
            }

            list( $source, $reference, $eventKey ) = $this->normalised( $source, isset( $options['reference'] ) ? $options['reference'] : '', $eventKey );
            $remaining = array();
            foreach ( array_keys( $recipients ) as $userId )
            {
                if ( !$notifyActor && $actorId > 0 && $userId === $actorId )
                    $result->addSkipped( $userId, 'actor' );
                else
                    $remaining[] = $userId;
            }
            if ( $remaining === array() )
                return $result;

            // Without symfony/notifier (optional, see composer.json suggest) nothing can be delivered, and the
            // message and channel classes cannot even be loaded; every recipient is reported as skipped.
            if ( !expUserNotificationChannelRegistry::notifierInstalled() )
            {
                foreach ( $remaining as $userId )
                    $result->addSkipped( $userId, 'notifier_missing' );
                $this->log( 'notify', $source, 'notifier missing' );
                return $result;
            }

            $resolved = expUserNotificationSubscriptions::resolve( $type );
            // The other channels refer to the stored row, so the system channel goes first.
            if ( in_array( 'system', $resolved['channels'], true ) )
                $resolved['channels'] = array_merge( array( 'system' ), array_values( array_diff( $resolved['channels'], array( 'system' ) ) ) );
            // The channels each recipient switched off for this type (expUserNotificationPreferences): recipients with the
            // same channels share one message. Read only when the type goes to a channel that can be switched off.
            $groups = array();
            foreach ( $remaining as $userId )
            {
                $channels = expUserNotificationPreferences::anyOptional( $resolved['channels'] )
                            ? expUserNotificationPreferences::effective( $resolved['channels'], expUserNotificationPreferences::off( $userId ), (string)$type )
                            : $resolved['channels'];
                $groups[implode( ';', $channels )][] = $userId;
            }
            $context = array( 'source' => $source,
                              'reference' => $reference,
                              'eventKey' => $eventKey,
                              'contentObjectId' => isset( $options['contentObjectId'] ) ? (int)$options['contentObjectId'] : 0,
                              'json' => $json,
                              'outward' => !empty( $options['outward'] ),
                              'service' => $this,
                              'result' => $result );
            foreach ( $groups as $key => $userIds )
            {
                $channels = $key === '' ? array() : explode( ';', $key );
                $message = new expUserNotificationMessage( $type, $userIds, $data, $context, $channels );
                foreach ( array_keys( $resolved['skipped'] ) as $name )
                {
                    if ( expUserNotificationOutward::isOutwardChannel( $name ) )
                        expUserNotificationOutward::recordUnavailable( $message, $name );
                }
                if ( $channels === array() )
                {
                    // the site sends the type nowhere, or (without the system channel) the user switched off every channel
                    if ( $resolved['channels'] !== array() )
                        foreach ( $userIds as $userId )
                            $result->addSkipped( $userId, 'channels_off' );
                    continue;
                }
                expUserNotificationChannelRegistry::notifier( $channels )->send( $message );
            }
        }
        catch ( Throwable $e )
        {
            $this->log( 'notify', $source, get_class( $e ) );
        }
        return $result;
    }

    /**
     * Stores the notification for each recipient of the message (the system channel). Never throws; a failure is
     * logged and reported as skipped in the message's result.
     */
    public function storeForMessage( expUserNotificationMessage $message )
    {
        $result = $message->result();
        $now = $this->now();
        foreach ( $message->recipients() as $userId )
        {
            try
            {
                if ( $message->eventKey() !== '' && $this->exists( $userId, $message->type(), $message->eventKey() ) )
                {
                    $result->addSkipped( $userId, 'duplicate' );
                    continue;
                }
                $row = new expUserNotification( array( 'owner_id' => $userId,
                                                       'type' => $message->type(),
                                                       'source' => $message->source(),
                                                       'reference' => $message->reference(),
                                                       'event_key' => $message->eventKey(),
                                                       'contentobject_id' => $message->contentObjectId(),
                                                       'listed' => 1,
                                                       'is_pending' => 1,
                                                       'browser_pending' => 0,
                                                       'created' => $now,
                                                       'read_at' => 0,
                                                       'data' => $message->json() ) );
                $row->store();
                if ( (int)$row->attribute( 'id' ) > 0 )
                {
                    $result->addStored( $row->attribute( 'id' ), $userId );
                    // the live stream of the recipient (API set notifications), where that set is served
                    if ( class_exists( 'expApiNotificationOperations' ) )
                        expApiNotificationOperations::noteCreated( (int)$row->attribute( 'id' ), (int)$userId, $message->type(), $message->source(),
                                                                   $message->reference() );
                }
                else
                    $result->addSkipped( $userId, 'store_failed' );
            }
            catch ( Throwable $e )
            {
                $this->log( 'notify', $message->source(), get_class( $e ) );
                $result->addSkipped( $userId, 'store_failed' );
            }
        }
    }

    /**
     * Marks the message's notification of each recipient for the browser channel; a user who is not subscribed to
     * the system channel gets an unlisted row, so the notice never shows in the bell or the list. Never throws.
     */
    public function markBrowserForMessage( expUserNotificationMessage $message, $withSystem )
    {
        $result = $message->result();
        $db = eZDB::instance();
        $now = $this->now();
        foreach ( $message->recipients() as $userId )
        {
            try
            {
                if ( $withSystem )
                {
                    // No stored row: the system channel found a duplicate or failed, nothing new to announce.
                    $id = $result !== null ? $result->storedIdFor( $userId ) : 0;
                    if ( $id > 0 )
                        $db->query( 'UPDATE ' . self::TABLE . ' SET browser_pending = 1 WHERE id = ' . (int)$id . ' AND owner_id = ' . (int)$userId );
                    continue;
                }
                if ( $message->eventKey() !== '' && $this->exists( $userId, $message->type(), $message->eventKey() ) )
                {
                    if ( $result !== null )
                        $result->addSkipped( $userId, 'duplicate' );
                    continue;
                }
                $row = new expUserNotification( array( 'owner_id' => $userId,
                                                       'type' => $message->type(),
                                                       'source' => $message->source(),
                                                       'reference' => $message->reference(),
                                                       'event_key' => $message->eventKey(),
                                                       'contentobject_id' => $message->contentObjectId(),
                                                       'listed' => 0,
                                                       'is_pending' => 0,
                                                       'browser_pending' => 1,
                                                       'created' => $now,
                                                       'read_at' => $now,
                                                       'data' => $message->json() ) );
                $row->store();
                if ( (int)$row->attribute( 'id' ) <= 0 && $result !== null )
                    $result->addSkipped( $userId, 'store_failed' );
            }
            catch ( Throwable $e )
            {
                $this->log( 'notify', $message->source(), get_class( $e ) );
                if ( $result !== null )
                    $result->addSkipped( $userId, 'store_failed' );
            }
        }
    }

    /** @return array[] see takeBrowserNotices() */
    public function takeBrowserNoticesFor( $userId )
    {
        $notices = array();
        try
        {
            $limit = 3;
            $ini = eZINI::instance( 'usernotification.ini' );
            if ( $ini->hasVariable( 'Bell', 'NoticeLimit' ) )
                $limit = max( 0, (int)$ini->variable( 'Bell', 'NoticeLimit' ) );
            if ( $limit === 0 )
                return $notices;
            $db = eZDB::instance();
            $rows = $db->arrayQuery( 'SELECT * FROM ' . self::TABLE . ' WHERE owner_id = ' . (int)$userId
                                   . ' AND browser_pending = 1 ORDER BY id ASC', array( 'limit' => $limit ) );
            if ( !is_array( $rows ) || $rows === array() )
                return $notices;
            $ids = array();
            foreach ( $rows as $row )
                $ids[] = (int)$row['id'];
            $db->query( 'UPDATE ' . self::TABLE . ' SET browser_pending = 0 WHERE owner_id = ' . (int)$userId
                      . ' AND id IN ( ' . implode( ', ', $ids ) . ' )' );
            $view = new expUserNotificationView( $userId );
            foreach ( $rows as $row )
            {
                // The feed row drops the link of gone or hidden content and of a non-local url.
                $feedRow = expUserNotificationFeed::row( new expUserNotification( $row ), $view );
                if ( trim( $feedRow['title'] ) === '' )
                    continue;
                $notices[] = array( 'text' => $feedRow['title'], 'url' => $feedRow['url'] );
            }
        }
        catch ( Throwable $e )
        {
            $this->log( 'browser', '', get_class( $e ) );
        }
        return $notices;
    }

    /**
     * @param int $userId the owner
     * @param array $filter keys type, source, state (unread|read|all), from, to (timestamps)
     * @return expUserNotification[] newest first
     */
    public function findFor( $userId, array $filter = array(), $offset = 0, $limit = 0 )
    {
        try
        {
            $db = eZDB::instance();
            $sql = 'SELECT * FROM ' . self::TABLE . ' WHERE ' . $this->where( $db, $userId, $filter, true )
                 . ' ORDER BY created DESC, id DESC';
            $params = array();
            if ( (int)$offset > 0 )
                $params['offset'] = (int)$offset;
            if ( (int)$limit > 0 )
                $params['limit'] = (int)$limit;
            $list = array();
            foreach ( (array)$db->arrayQuery( $sql, $params ) as $row )
                $list[] = new expUserNotification( $row );
            return $list;
        }
        catch ( Throwable $e )
        {
            $this->log( 'find', '', get_class( $e ) );
            return array();
        }
    }

    /** @return int number of the owner's listed notifications matching the filter */
    public function countFor( $userId, array $filter = array() )
    {
        try
        {
            $db = eZDB::instance();
            $rows = $db->arrayQuery( 'SELECT COUNT(*) AS cnt FROM ' . self::TABLE . ' WHERE ' . $this->where( $db, $userId, $filter, true ) );
            return isset( $rows[0]['cnt'] ) ? (int)$rows[0]['cnt'] : 0;
        }
        catch ( Throwable $e )
        {
            $this->log( 'count', '', get_class( $e ) );
            return 0;
        }
    }

    /** @return int number of the owner's listed unread notifications */
    public function pendingCountFor( $userId )
    {
        return $this->countFor( $userId, array( 'state' => 'unread' ) );
    }

    /** @return expUserNotification|null null when not found or not the owner's */
    public function getFor( $userId, $id )
    {
        try
        {
            $db = eZDB::instance();
            $rows = $db->arrayQuery( 'SELECT * FROM ' . self::TABLE . ' WHERE id = ' . (int)$id . ' AND owner_id = ' . (int)$userId );
            return isset( $rows[0] ) ? new expUserNotification( $rows[0] ) : null;
        }
        catch ( Throwable $e )
        {
            $this->log( 'get', '', get_class( $e ) );
            return null;
        }
    }

    /** @return bool whether a notification of the owner was changed */
    public function setRead( $userId, $id, $read )
    {
        $method = $read ? 'markRead' : 'markUnread';
        try
        {
            // Not filtered by listed: the row is still the owner's own.
            $row = $this->getFor( $userId, $id );
            if ( $row === null || (bool)(int)$row->attribute( 'is_pending' ) === !$read )
                return false;
            $db = eZDB::instance();
            $ok = $db->query( 'UPDATE ' . self::TABLE . ' SET is_pending = ' . ( $read ? 0 : 1 ) . ', read_at = ' . ( $read ? $this->now() : 0 )
                            . ' WHERE id = ' . (int)$id . ' AND owner_id = ' . (int)$userId . ' AND is_pending = ' . ( $read ? 1 : 0 ) );
            return $ok !== false;
        }
        catch ( Throwable $e )
        {
            $this->log( $method, '', get_class( $e ) );
            return false;
        }
    }

    /**
     * @param int $userId
     * @param array $filter keys type and source
     * @return int number of notifications marked read
     */
    public function markAllReadFor( $userId, array $filter = array() )
    {
        $source = isset( $filter['source'] ) && is_scalar( $filter['source'] ) ? (string)$filter['source'] : '';
        try
        {
            $db = eZDB::instance();
            $filter = array_intersect_key( $filter, array( 'type' => true, 'source' => true ) ) + array( 'state' => 'unread' );
            $rows = $db->arrayQuery( 'SELECT id FROM ' . self::TABLE . ' WHERE ' . $this->where( $db, $userId, $filter, true ) );
            $changed = 0;
            $now = $this->now();
            foreach ( array_chunk( array_map( function ( $row ) { return (int)$row['id']; }, (array)$rows ), 500 ) as $chunk )
            {
                $ok = $db->query( 'UPDATE ' . self::TABLE . ' SET is_pending = 0, read_at = ' . (int)$now
                                . ' WHERE owner_id = ' . (int)$userId . ' AND is_pending = 1 AND id IN ( ' . implode( ', ', $chunk ) . ' )' );
                if ( $ok === false )
                    break;
                $changed += count( $chunk );
            }
            return $changed;
        }
        catch ( Throwable $e )
        {
            $this->log( 'markAllRead', $source, get_class( $e ) );
            return 0;
        }
    }

    /**
     * Marks the owner's unread notifications of one source and reference read, for example when the user opens the
     * page of the object the notifications are about.
     *
     * Unlisted notifications are included on purpose: they can still be pending for the object. The count is read
     * just before the update, so it is approximate under concurrent writes.
     *
     * @return int number of notifications marked read, 0 on error or for an empty source or reference
     */
    public function markReadForReferenceFor( $userId, $source, $reference )
    {
        list( $source, $reference ) = $this->normalised( $source, $reference, '' );
        if ( $source === '' || $reference === '' )
            return 0;
        try
        {
            $db = eZDB::instance();
            $where = 'owner_id = ' . (int)$userId . ' AND is_pending = 1'
                   . " AND source = '" . $db->escapeString( $source ) . "'"
                   . " AND reference = '" . $db->escapeString( $reference ) . "'";
            $rows = $db->arrayQuery( 'SELECT COUNT(*) AS cnt FROM ' . self::TABLE . ' WHERE ' . $where );
            if ( $rows === false )
            {
                $this->log( 'markReadForReference', $source, 'query failed' );
                return 0;
            }
            $count = isset( $rows[0]['cnt'] ) ? (int)$rows[0]['cnt'] : 0;
            if ( $count === 0 )
                return 0;
            $ok = $db->query( 'UPDATE ' . self::TABLE . ' SET is_pending = 0, read_at = ' . $this->now() . ' WHERE ' . $where );
            if ( $ok === false )
            {
                $this->log( 'markReadForReference', $source, 'query failed' );
                return 0;
            }
            return $count;
        }
        catch ( Throwable $e )
        {
            $this->log( 'markReadForReference', $source, get_class( $e ) );
            return 0;
        }
    }

    /**
     * Removes the notifications of one source and reference of all owners, with their delivery rows, for example when
     * the source deletes the object.
     *
     * @return int number of notifications removed, 0 on error or for an empty source or reference
     */
    public function removeForReferenceFor( $source, $reference )
    {
        list( $source, $reference ) = $this->normalised( $source, $reference, '' );
        if ( $source === '' || $reference === '' )
            return 0;
        try
        {
            $db = eZDB::instance();
            $where = "source = '" . $db->escapeString( $source ) . "' AND reference = '" . $db->escapeString( $reference ) . "'";
            $rows = $db->arrayQuery( 'SELECT COUNT(*) AS cnt FROM ' . self::TABLE . ' WHERE ' . $where );
            if ( $rows === false )
            {
                $this->log( 'removeForReference', $source, 'query failed' );
                return 0;
            }
            $count = isset( $rows[0]['cnt'] ) ? (int)$rows[0]['cnt'] : 0;
            if ( $count === 0 )
                return 0;
            $db->begin();
            try
            {
                $okDelivery = $db->query( 'DELETE FROM ' . self::DELIVERY_TABLE . ' WHERE notification_id IN ( SELECT id FROM ' . self::TABLE . ' WHERE ' . $where . ' )' );
                if ( $okDelivery === false )
                    throw new RuntimeException( 'query failed' );
                $ok = $db->query( 'DELETE FROM ' . self::TABLE . ' WHERE ' . $where );
                if ( $ok === false )
                    throw new RuntimeException( 'query failed' );
                $db->commit();
            }
            catch ( Throwable $e )
            {
                $db->rollback();
                throw $e;
            }
            return $count;
        }
        catch ( Throwable $e )
        {
            $this->log( 'removeForReference', $source, get_class( $e ) );
            return 0;
        }
    }

    /** @return bool whether a notification of the owner was deleted */
    public function deleteFor( $userId, $id )
    {
        try
        {
            // Not filtered by listed: the row is still the owner's own.
            if ( $this->getFor( $userId, $id ) === null )
                return false;
            $db = eZDB::instance();
            $owned = 'SELECT id FROM ' . self::TABLE . ' WHERE id = ' . (int)$id . ' AND owner_id = ' . (int)$userId;
            $db->query( 'DELETE FROM ' . self::DELIVERY_TABLE . ' WHERE notification_id IN ( ' . $owned . ' )' );
            $ok = $db->query( 'DELETE FROM ' . self::TABLE . ' WHERE id = ' . (int)$id . ' AND owner_id = ' . (int)$userId );
            return $ok !== false;
        }
        catch ( Throwable $e )
        {
            $this->log( 'delete', '', get_class( $e ) );
            return false;
        }
    }

    /**
     * @param int $readDays age in days of read notifications to delete, 0 = keep
     * @param int $allDays age in days of any notification to delete, 0 = keep
     * @param bool $dryRun count only
     * @param int $deliveryDays age in days of delivery rows in state sent, skipped or failed to delete, 0 = keep
     * @return array keys notifications and deliveries (int)
     */
    public function cleanupRows( $readDays, $allDays, $dryRun = false, $deliveryDays = 30 )
    {
        $result = array( 'notifications' => 0, 'deliveries' => 0 );
        try
        {
            $db = eZDB::instance();
            $now = $this->now();
            $conditions = array();
            if ( (int)$readDays > 0 )
                $conditions[] = '( is_pending = 0 AND created < ' . ( $now - (int)$readDays * 86400 ) . ' )';
            if ( (int)$allDays > 0 )
                $conditions[] = 'created < ' . ( $now - (int)$allDays * 86400 );
            $deliveryOld = '';
            if ( (int)$deliveryDays > 0 )
                $deliveryOld = "state IN ( 'sent', 'skipped', 'failed' ) AND created < " . ( $now - (int)$deliveryDays * 86400 );

            $db->begin();
            try
            {
                if ( $conditions )
                {
                    $doomed = 'SELECT id FROM ' . self::TABLE . ' WHERE ' . implode( ' OR ', $conditions );
                    $ids = array();
                    foreach ( (array)$db->arrayQuery( $doomed ) as $row )
                        $ids[] = (int)$row['id'];
                    $result['notifications'] = count( $ids );
                    foreach ( array_chunk( $ids, 500 ) as $chunk )
                    {
                        $list = implode( ', ', $chunk );
                        $rows = $db->arrayQuery( 'SELECT COUNT(*) AS cnt FROM ' . self::DELIVERY_TABLE . ' WHERE notification_id IN ( ' . $list . ' )' );
                        $result['deliveries'] += isset( $rows[0]['cnt'] ) ? (int)$rows[0]['cnt'] : 0;
                        if ( !$dryRun )
                        {
                            $db->query( 'DELETE FROM ' . self::DELIVERY_TABLE . ' WHERE notification_id IN ( ' . $list . ' )' );
                            $db->query( 'DELETE FROM ' . self::TABLE . ' WHERE id IN ( ' . $list . ' )' );
                        }
                    }
                }
                if ( $deliveryOld !== '' )
                {
                    // In a dry run the rows of the notifications above are still there and counted once.
                    $extra = $dryRun && $result['notifications'] > 0 && !empty( $doomed ) ? ' AND notification_id NOT IN ( ' . $doomed . ' )' : '';
                    $rows = $db->arrayQuery( 'SELECT COUNT(*) AS cnt FROM ' . self::DELIVERY_TABLE . ' WHERE ' . $deliveryOld . $extra );
                    $result['deliveries'] += isset( $rows[0]['cnt'] ) ? (int)$rows[0]['cnt'] : 0;
                    if ( !$dryRun )
                        $db->query( 'DELETE FROM ' . self::DELIVERY_TABLE . ' WHERE ' . $deliveryOld );
                }
                $db->commit();
            }
            catch ( Throwable $e )
            {
                $db->rollback();
                throw $e;
            }
            return $result;
        }
        catch ( Throwable $e )
        {
            $this->log( 'cleanup', '', get_class( $e ) );
            // 'error' lets the cron part keep its daily stamp unset, so the next run tries again.
            return array( 'notifications' => 0, 'deliveries' => 0, 'error' => true );
        }
    }

    /** @return array source, reference and event key cut to what the columns hold; a long key becomes its md5 */
    protected function normalised( $source, $reference, $eventKey )
    {
        $eventKey = (string)$eventKey;
        if ( strlen( $eventKey ) > 64 )
            $eventKey = md5( $eventKey );
        return array( substr( (string)$source, 0, 50 ), substr( (string)$reference, 0, 100 ), $eventKey );
    }

    protected function now()
    {
        return (int)call_user_func( $this->clock );
    }

    protected function exists( $userId, $type, $eventKey )
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( 'SELECT id FROM ' . self::TABLE . ' WHERE owner_id = ' . (int)$userId
                               . " AND type = '" . $db->escapeString( $type ) . "'"
                               . " AND event_key = '" . $db->escapeString( $eventKey ) . "'", array( 'limit' => 1 ) );
        return !empty( $rows );
    }

    /** @return string the WHERE condition of one owner's notifications */
    protected function where( $db, $userId, array $filter, $listedOnly )
    {
        $where = array( 'owner_id = ' . (int)$userId );
        if ( $listedOnly )
            $where[] = 'listed = 1';
        foreach ( array( 'type', 'source' ) as $key )
        {
            if ( isset( $filter[$key] ) && is_scalar( $filter[$key] ) && $filter[$key] !== '' )
                $where[] = $key . " = '" . $db->escapeString( (string)$filter[$key] ) . "'";
        }
        $state = isset( $filter['state'] ) && is_scalar( $filter['state'] ) ? $filter['state'] : 'all';
        if ( $state === 'unread' )
            $where[] = 'is_pending = 1';
        elseif ( $state === 'read' )
            $where[] = 'is_pending = 0';
        if ( isset( $filter['from'] ) && is_scalar( $filter['from'] ) && $filter['from'] !== '' )
            $where[] = 'created >= ' . (int)$filter['from'];
        if ( isset( $filter['to'] ) && is_scalar( $filter['to'] ) && $filter['to'] !== '' )
            $where[] = 'created <= ' . (int)$filter['to'];
        return implode( ' AND ', $where );
    }

    protected function log( $method, $source, $problem )
    {
        if ( class_exists( 'eZDebug', false ) )
        {
            $source = substr( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string)$source ), 0, 60 );
            eZDebug::writeWarning( "$method failed" . ( $source !== '' ? " (source $source)" : '' ) . ': ' . $problem, __CLASS__ );
        }
    }
}
