<?php
/**
 * The set notifications (doc/eng-us/headless/notifications.md): the user notifications of the kernel (the admin4 bell,
 * usernotification/list) for front ends and apps, the requester's own only:
 *
 *   GET    /api/content/v1/notifications/notifications              notificationsList         newest first, filters, paged
 *   GET    /api/content/v1/notifications/notifications/{id}         notificationsGet          one notification
 *   GET    /api/content/v1/notifications/unread-count               notificationsUnreadCount  the bell's number
 *   POST   /api/content/v1/notifications/notifications/{id}/read    notificationsMarkRead     read: true or false
 *   POST   /api/content/v1/notifications/read-all                   notificationsMarkAllRead  every unread one (type, source)
 *   DELETE /api/content/v1/notifications/notifications/{id}         notificationsDismiss      removes one
 *   GET    /api/content/v1/notifications/types                      notificationsTypes        the types and their channels here
 *   GET    /api/content/v1/notifications/preferences                notificationsPreferences     the requester's channels per type
 *   PUT    /api/content/v1/notifications/preferences                notificationsPreferencesSet  a channel of a type on or off
 *
 * A row is built by expUserNotificationFeed::row(), as the bell and the list page build it: the type's texts, no link
 * for content that is gone or that the requester may not read. Policy usernotification/use, signed-in users only;
 * another user's notification answers 404 like an unknown one. The channel preferences are the requester's own
 * (expUserNotificationPreferences): a channel the site sends a type to can be switched off, the system channel never,
 * and no channel the site does not send the type to can be added.
 *
 * The live stream per recipient: the event notification.created is declared for one recipient (only the user the
 * notification is for hears it, never a webhook), noted when a notification is stored, so a client follows its own
 * bell live over the GraphQL subscription stream (contentEvents(events: [notification_created]) at /api/graphql/subscribe,
 * SSE or WebSocket) or polls events.feed. The event carries the id, type, source and reference; the row itself comes
 * from notificationsGet with the type's texts.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiNotificationOperations implements expApiOperationEventProvider
{
    const CREATED = 'notification.created';

    /** A notification type in an input: the registry's IDENTIFIER_PATTERN, as JSON Schema */
    const TYPE_PATTERN = '^[a-z][a-z0-9_]*(\\.[a-z0-9_]+)+$';

    public function set()
    {
        return 'notifications';
    }

    public function description()
    {
        return 'The requester\'s user notifications: list, unread count, read and unread, dismiss, the types.';
    }

    public function version()
    {
        return '2';
    }

    public function eventKinds()
    {
        return array( self::CREATED => array( 'description' => 'A notification was stored for its recipient (only that user hears it).', 'recipient' => true,
                                              'policy' => array( 'usernotification', 'use' ),
                                              'fields' => array( 'id' => 'int', 'type' => 'string', 'source' => 'string', 'reference' => 'string' ) ) );
    }

    /**
     * The fields of notification.created (pure): never the texts or the data of the notification.
     *
     * @return array
     */
    public static function createdFields( $id, $type, $source, $reference )
    {
        return array( 'id' => (int)$id, 'type' => (string)$type, 'source' => (string)$source, 'reference' => (string)$reference );
    }

    /**
     * expUserNotificationService stored a notification: the event notification.created for its owner, where the set is
     * served and somebody listens. Never throws.
     *
     * @return bool it was noted
     */
    public static function noteCreated( $id, $userId, $type, $source, $reference, $objectId = 0 )
    {
        try
        {
            if ( (int)$userId <= 0 || !class_exists( 'expGraphQLEventListener' ) || !class_exists( 'expGraphQLEventKinds' ) || !expGraphQLEventListener::active() )
                return false;
            if ( expGraphQLEventKinds::forSiteAccess()->definition( self::CREATED ) === null )
                return false;
            return expGraphQLEventListener::packageEvent( self::CREATED, self::createdFields( $id, $type, $source, $reference ), 0, array(), (int)$userId );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    public function isAvailable()
    {
        return class_exists( 'expUserNotificationService' ) && class_exists( 'expUserNotificationFeed' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $int = array( 'type' => 'integer' );
        return array(
            'NotificationsNotification' => array(
                'type' => 'object', 'required' => array( 'id', 'type', 'label', 'source', 'reference', 'created', 'read', 'title', 'text', 'url' ),
                'properties' => array( 'id' => $int, 'type' => $string, 'label' => array( 'type' => 'string', 'description' => 'The name of the type.' ),
                                       'source' => $string, 'reference' => $string, 'created' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                       'read' => array( 'type' => 'boolean' ), 'title' => $string, 'text' => $string,
                                       'url' => array( 'type' => 'string', 'description' => 'A path of this site; empty for content that is gone or hidden from the requester.' ) ),
            ),
            'NotificationsPage' => array( 'type' => 'object', 'required' => array( 'items', 'total', 'unread', 'offset', 'limit' ),
                                          'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/NotificationsNotification' ) ),
                                                                 'total' => $int, 'unread' => $int, 'offset' => $int, 'limit' => $int ) ),
            'NotificationsCount' => array( 'type' => 'object', 'required' => array( 'unread' ), 'properties' => array( 'unread' => $int ) ),
            'NotificationsChanged' => array( 'type' => 'object', 'required' => array( 'changed', 'unread' ),
                                             'properties' => array( 'changed' => array( 'type' => 'integer', 'description' => 'How many notifications changed.' ), 'unread' => $int ) ),
            'NotificationsType' => array( 'type' => 'object', 'required' => array( 'type', 'label', 'channels' ),
                                          'properties' => array( 'type' => $string, 'label' => $string,
                                                                 'channels' => array( 'type' => 'array', 'items' => $string, 'description' => 'Where a notification of the type goes here (usernotification.ini [Subscriptions]).' ) ) ),
            'NotificationsTypes' => array( 'type' => 'object', 'required' => array( 'items' ),
                                           'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/NotificationsType' ) ) ) ),
            'NotificationsChannelPreference' => array( 'type' => 'object', 'required' => array( 'channel', 'enabled', 'required', 'available' ),
                'properties' => array( 'channel' => $string,
                                       'enabled' => array( 'type' => 'boolean', 'description' => 'The requester gets notifications of the type on this channel.' ),
                                       'required' => array( 'type' => 'boolean', 'description' => 'Cannot be switched off (the system channel: the list and the bell).' ),
                                       'available' => array( 'type' => 'boolean', 'description' => 'The channel works on this installation now (an e-mail transport is set up ...).' ) ) ),
            'NotificationsTypePreference' => array( 'type' => 'object', 'required' => array( 'type', 'label', 'channels' ),
                'properties' => array( 'type' => $string, 'label' => $string,
                                       'channels' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/NotificationsChannelPreference' ),
                                                            'description' => 'The channels the site sends the type to; only these can be switched.' ) ) ),
            'NotificationsPreferences' => array( 'type' => 'object', 'required' => array( 'items' ),
                'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/NotificationsTypePreference' ) ) ) ),
        );
    }

    public function operations()
    {
        $id = array( 'type' => 'integer', 'minimum' => 1 );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $object = function ( array $properties, array $required = array() ) {
            return array( 'type' => 'object', 'additionalProperties' => false, 'required' => $required, 'properties' => $properties );
        };
        // a type as the registry names it (expUserNotificationTypeRegistry::IDENTIFIER_PATTERN): <source>.<event>
        $filters = array( 'type' => array( 'type' => 'string', 'maxLength' => 100, 'pattern' => self::TYPE_PATTERN,
                                           'description' => 'A notification type, <source>.<event> (search.saved_matched ...).' ),
                          'source' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9_.\-]{1,50}$' ) );
        $common = array( 'policy' => array( 'usernotification', 'use' ), 'internal' => true );
        return array(
            array( 'id' => 'notifications.list', 'http' => array( 'GET', '/notifications' ), 'summary' => 'The requester\'s notifications, newest first.',
                   'input' => $object( $filters + array( 'state' => array( 'type' => 'string', 'enum' => array( 'all', 'unread', 'read' ), 'default' => 'all' ),
                                                         'from' => array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'A day (YYYY-MM-DD), inclusive.' ),
                                                         'to' => array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'A day (YYYY-MM-DD), inclusive.' ),
                                                         'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 ),
                                                         'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => $ref( 'NotificationsPage' ), 'handler' => array( __CLASS__, 'listNotifications' ) ) + $common,
            array( 'id' => 'notifications.get', 'http' => array( 'GET', '/notifications/{id}' ), 'summary' => 'One notification of the requester.',
                   'input' => $object( array( 'id' => $id ), array( 'id' ) ), 'output' => $ref( 'NotificationsNotification' ),
                   'handler' => array( __CLASS__, 'get' ) ) + $common,
            array( 'id' => 'notifications.unreadCount', 'http' => array( 'GET', '/unread-count' ), 'summary' => 'How many notifications of the requester are unread.',
                   'output' => $ref( 'NotificationsCount' ), 'handler' => array( __CLASS__, 'unreadCount' ) ) + $common,
            array( 'id' => 'notifications.markRead', 'kind' => 'mutation', 'http' => array( 'POST', '/notifications/{id}/read' ),
                   'summary' => 'Marks a notification read (or, with read false, unread again).',
                   'input' => $object( array( 'id' => $id, 'read' => array( 'type' => 'boolean', 'default' => true ) ), array( 'id' ) ),
                   'output' => $ref( 'NotificationsNotification' ), 'scope' => 'read', 'handler' => array( __CLASS__, 'markRead' ) ) + $common,
            array( 'id' => 'notifications.markAllRead', 'kind' => 'mutation', 'http' => array( 'POST', '/read-all' ),
                   'summary' => 'Marks every unread notification of the requester read, optionally of one type or source.',
                   'input' => $object( $filters ), 'output' => $ref( 'NotificationsChanged' ), 'scope' => 'read', 'handler' => array( __CLASS__, 'markAllRead' ) ) + $common,
            array( 'id' => 'notifications.dismiss', 'kind' => 'mutation', 'http' => array( 'DELETE', '/notifications/{id}' ),
                   'summary' => 'Removes a notification of the requester.',
                   'input' => $object( array( 'id' => $id ), array( 'id' ) ), 'output' => $ref( 'NotificationsChanged' ), 'scope' => 'read',
                   'handler' => array( __CLASS__, 'dismiss' ) ) + $common,
            array( 'id' => 'notifications.types', 'http' => array( 'GET', '/types' ), 'summary' => 'The notification types of the installation and the channels each goes to here.',
                   'output' => $ref( 'NotificationsTypes' ), 'handler' => array( __CLASS__, 'types' ) ) + $common,
            array( 'id' => 'notifications.preferences', 'http' => array( 'GET', '/preferences' ),
                   'summary' => 'The requester\'s own channels per notification type: which channels the site sends each type to and which are on.',
                   'output' => $ref( 'NotificationsPreferences' ), 'problems' => array( 401 => array( 'unauthorized' ), 403 => array( 'forbidden' ) ),
                   'handler' => array( __CLASS__, 'preferences' ) ) + $common,
            array( 'id' => 'notifications.preferences.set', 'kind' => 'mutation', 'http' => array( 'PUT', '/preferences' ),
                   'summary' => 'Switches a channel of a notification type on or off for the requester\'s own account; never the system channel, never a channel the site does not send the type to.',
                   'input' => $object( array( 'type' => array( 'type' => 'string', 'maxLength' => 100, 'pattern' => self::TYPE_PATTERN ),
                                              'channel' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_]{0,49}$' ),
                                              'enabled' => array( 'type' => 'boolean' ) ), array( 'type', 'channel', 'enabled' ) ),
                   'output' => $ref( 'NotificationsTypePreference' ), 'scope' => 'read',
                   'problems' => array( 401 => array( 'unauthorized' ), 403 => array( 'forbidden' ), 404 => array( 'unknown_type' ),
                                        409 => array( 'required_channel' ), 422 => array( 'not_a_channel' ), 500 => array( 'not_stored' ) ),
                   'handler' => array( __CLASS__, 'setPreference' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * A row of expUserNotificationFeed::row() as the contract shows it (pure).
     *
     * @param array $row
     * @param array $labels type => label
     * @return array
     */
    public static function shape( array $row, array $labels = array() )
    {
        $type = (string)$row['type'];
        $label = isset( $row['label'] ) && $row['label'] !== '' ? (string)$row['label'] : ( isset( $labels[$type] ) ? (string)$labels[$type] : $type );
        return array( 'id' => (int)$row['id'], 'type' => $type, 'label' => $label, 'source' => (string)$row['source'], 'reference' => (string)$row['reference'],
                      'created' => gmdate( 'Y-m-d\TH:i:s\Z', (int)$row['created'] ), 'read' => (bool)$row['read'], 'title' => (string)$row['title'],
                      'text' => (string)$row['text'], 'url' => (string)$row['url'] );
    }

    // ------------------------------------------------------------------ handlers

    protected static function userId( expApiOperationCall $call )
    {
        return (int)$call->user->attribute( 'contentobject_id' );
    }

    /**
     * @return array one notification of the requester as answered; 404 otherwise
     */
    protected static function one( $id, expApiOperationCall $call )
    {
        $userId = self::userId( $call );
        $notification = expUserNotificationService::get( $userId, (int)$id );
        if ( !$notification instanceof expUserNotification )
            throw new expApiProblem( 404, 'There is no notification ' . (int)$id . ' of yours.' );
        return self::shape( expUserNotificationFeed::row( $notification, new expUserNotificationView( $userId ) ) );
    }

    public static function listNotifications( array $input, expApiOperationCall $call )
    {
        $userId = self::userId( $call );
        $filter = array();
        foreach ( array( 'type', 'source', 'state', 'from', 'to' ) as $key )
            if ( isset( $input[$key] ) )
                $filter[$key] = (string)$input[$key];
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 20;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $items = array();
        foreach ( expUserNotificationFeed::rows( $userId, $filter, $offset, $limit ) as $row )
            $items[] = self::shape( $row );
        return array( 'items' => $items, 'total' => (int)expUserNotificationService::count( $userId, expUserNotificationFeed::serviceFilter( $filter ) ),
                      'unread' => (int)expUserNotificationService::pendingCount( $userId ), 'offset' => $offset, 'limit' => $limit );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        return self::one( $input['id'], $call );
    }

    public static function unreadCount( array $input, expApiOperationCall $call )
    {
        return array( 'unread' => (int)expUserNotificationService::pendingCount( self::userId( $call ) ) );
    }

    public static function markRead( array $input, expApiOperationCall $call )
    {
        self::one( $input['id'], $call );
        expUserNotificationService::instance()->setRead( self::userId( $call ), (int)$input['id'], !isset( $input['read'] ) || (bool)$input['read'] );
        return self::one( $input['id'], $call );
    }

    public static function markAllRead( array $input, expApiOperationCall $call )
    {
        $filter = array();
        foreach ( array( 'type', 'source' ) as $key )
            if ( isset( $input[$key] ) )
                $filter[$key] = (string)$input[$key];
        $changed = (int)expUserNotificationService::markAllRead( self::userId( $call ), $filter );
        return array( 'changed' => $changed, 'unread' => (int)expUserNotificationService::pendingCount( self::userId( $call ) ) );
    }

    public static function dismiss( array $input, expApiOperationCall $call )
    {
        self::one( $input['id'], $call );
        $removed = expUserNotificationService::delete( self::userId( $call ), (int)$input['id'] );
        return array( 'changed' => $removed ? 1 : 0, 'unread' => (int)expUserNotificationService::pendingCount( self::userId( $call ) ) );
    }

    public static function types( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( expUserNotificationTypeRegistry::labels() as $type => $label )
            $items[] = array( 'type' => (string)$type, 'label' => (string)$label, 'channels' => expUserNotificationSubscriptions::names( $type ) );
        return array( 'items' => $items );
    }

    public static function preferences( array $input, expApiOperationCall $call )
    {
        return array( 'items' => expUserNotificationPreferences::overview( self::userId( $call ) ) );
    }

    public static function setPreference( array $input, expApiOperationCall $call )
    {
        // the requester's own account only: there is no user id in the input
        $refusal = expUserNotificationPreferences::set( self::userId( $call ), (string)$input['type'], (string)$input['channel'], !empty( $input['enabled'] ) );
        $problems = array( 'unknown_type' => array( 404, 'There is no notification type ' . $input['type'] . '.' ),
                           'not_a_channel' => array( 422, 'Notifications of ' . $input['type'] . ' do not go to the channel ' . $input['channel'] . ' on this site.' ),
                           'required_channel' => array( 409, 'The channel ' . $input['channel'] . ' cannot be switched off: the list of notifications is kept there.' ),
                           'not_stored' => array( 500, 'The preference could not be stored.' ) );
        if ( $refusal !== null )
            throw new expApiProblem( $problems[$refusal][0], $problems[$refusal][1], $refusal );
        foreach ( expUserNotificationPreferences::overview( self::userId( $call ) ) as $item )
            if ( $item['type'] === (string)$input['type'] )
                return $item;
        throw new expApiProblem( 404, 'There is no notification type ' . $input['type'] . '.', 'unknown_type' );
    }
}

?>
