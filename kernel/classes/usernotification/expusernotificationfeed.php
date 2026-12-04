<?php
/**
 * File containing the expUserNotificationFeed class.
 *
 * The rows of a user's notifications as the template fetch, the header feed and the list page show them, built in one
 * place so the three cannot drift: id, type, source, reference, created, read, title, text, url and label. Every text
 * comes from the type through expUserNotificationTypeRegistry::call(), so a broken type never breaks a page. A
 * notification about content that is gone or that the viewer may not read has no link, and its text says so.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationFeed
{
    /** The list page, the fallback target of an entry without a link */
    const LIST_URI = '/usernotification/list';

    const SOURCE_PATTERN = '/^[A-Za-z0-9_.\-]{1,50}$/D';
    const DATE_PATTERN = '/^\d{4}-\d{2}-\d{2}$/D';

    /** @return bool whether the user (default the current one) holds usernotification/use */
    public static function mayUse( $user = null )
    {
        if ( !$user instanceof eZUser )
            $user = eZUser::currentUser();
        if ( !$user instanceof eZUser )
            return false;
        $access = $user->hasAccessTo( 'usernotification', 'use' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    /**
     * Cleans filter values from a request or a template: anything not valid is dropped.
     *
     * @param array $raw keys type, source, state, from, to (dates as YYYY-MM-DD) and offset
     * @return array the same keys; type, source, from and to '' when not given, state 'all', offset 0
     */
    public static function filter( array $raw )
    {
        $value = function ( $key ) use ( $raw ) {
            return isset( $raw[$key] ) && is_scalar( $raw[$key] ) ? trim( (string)$raw[$key] ) : '';
        };
        $filter = array( 'type' => $value( 'type' ), 'source' => $value( 'source' ), 'state' => $value( 'state' ),
                         'from' => $value( 'from' ), 'to' => $value( 'to' ), 'offset' => $value( 'offset' ) );
        if ( !expUserNotificationTypeRegistry::isValidIdentifier( $filter['type'] ) )
            $filter['type'] = '';
        if ( preg_match( self::SOURCE_PATTERN, $filter['source'] ) !== 1 )
            $filter['source'] = '';
        if ( !in_array( $filter['state'], array( 'unread', 'read' ), true ) )
            $filter['state'] = 'all';
        foreach ( array( 'from', 'to' ) as $key )
        {
            if ( self::dayStart( $filter[$key] ) === null )
                $filter[$key] = '';
        }
        $filter['offset'] = ctype_digit( $filter['offset'] ) ? min( (int)$filter['offset'], 1000000 ) : 0;
        return $filter;
    }

    /** @return array the filter of expUserNotificationService (dates as timestamps, the whole "to" day included) */
    public static function serviceFilter( array $filter )
    {
        $filter = self::filter( $filter );
        $service = array( 'state' => $filter['state'] );
        foreach ( array( 'type', 'source' ) as $key )
        {
            if ( $filter[$key] !== '' )
                $service[$key] = $filter[$key];
        }
        if ( $filter['from'] !== '' )
            $service['from'] = self::dayStart( $filter['from'] );
        if ( $filter['to'] !== '' )
            $service['to'] = self::dayStart( $filter['to'] ) + 86399;
        return $service;
    }

    /** @return string the list page with the filter as view parameters, for a redirect back */
    public static function listURI( array $filter )
    {
        $filter = self::filter( $filter );
        $uri = self::LIST_URI;
        foreach ( array( 'type', 'source', 'state', 'from', 'to' ) as $key )
        {
            if ( $filter[$key] !== '' && !( $key === 'state' && $filter[$key] === 'all' ) )
                $uri .= '/(' . $key . ')/' . rawurlencode( $filter[$key] );
        }
        if ( $filter['offset'] > 0 )
            $uri .= '/(offset)/' . $filter['offset'];
        return $uri;
    }

    /**
     * @param int $userId the owner and viewer
     * @param array $filter see filter(); the offset key is not used, pass $offset
     * @return array[] the rows, newest first
     */
    public static function rows( $userId, array $filter = array(), $offset = 0, $limit = 0, $view = null )
    {
        if ( !$view instanceof expUserNotificationView )
            $view = new expUserNotificationView( $userId );
        $rows = array();
        foreach ( expUserNotificationService::find( $userId, self::serviceFilter( $filter ), $offset, $limit ) as $notification )
            $rows[] = self::row( $notification, $view );
        return $rows;
    }

    /** @return array one row, see the class description */
    public static function row( expUserNotification $notification, expUserNotificationView $view )
    {
        $type = (string)$notification->attribute( 'type' );
        $objectId = (int)$notification->attribute( 'contentobject_id' );
        $arguments = array( $notification, $view );

        $text = self::text( expUserNotificationTypeRegistry::call( $type, 'text', $arguments ) );
        $note = $view->stateNote( $objectId );
        if ( $note !== '' && strpos( $text, $note ) === false )
            $text = trim( $text . ' ' . $note );
        $state = $view->state( $objectId );
        $url = $state === expUserNotificationView::STATE_GONE || $state === expUserNotificationView::STATE_HIDDEN
             ? '' : self::localURL( expUserNotificationTypeRegistry::call( $type, 'url', $arguments ) );

        return array( 'id' => (int)$notification->attribute( 'id' ),
                      'type' => $type,
                      'source' => (string)$notification->attribute( 'source' ),
                      'reference' => (string)$notification->attribute( 'reference' ),
                      'created' => (int)$notification->attribute( 'created' ),
                      'read' => (int)$notification->attribute( 'is_pending' ) === 0,
                      'title' => self::text( expUserNotificationTypeRegistry::call( $type, 'title', $arguments ) ),
                      'text' => $text,
                      'url' => $url,
                      'label' => self::text( expUserNotificationTypeRegistry::call( $type, 'label' ) ) );
    }

    /**
     * The feed of the header item (the bell) for the current user, in the shape admin4.js reads: count (unread), label
     * (the item's name with the count), items (the latest unread, newest first, each linking to the open view, which
     * marks it read) and notices (the one-time notices of the browser channel, taken by this call). Without
     * usernotification/use: count 0, no items and no notices, and nothing is taken.
     *
     * @param int $limit the most items
     * @return array keys count, label, items (text, url, meta) and notices (text, url)
     */
    public static function header( $limit )
    {
        $label = ezpI18n::tr( 'kernel/usernotification', 'Notifications' );
        if ( !self::mayUse() )
            return array( 'count' => 0, 'label' => $label, 'items' => array(), 'notices' => array() );

        $userId = (int)eZUser::currentUserID();
        $count = (int)expUserNotificationService::pendingCount( $userId );
        if ( $count > 0 )
            $label = ezpI18n::tr( 'kernel/usernotification', 'Notifications: %count new', null, array( '%count' => $count ) );

        $view = new expUserNotificationView( $userId );
        $locale = eZLocale::instance();
        $items = array();
        foreach ( expUserNotificationService::find( $userId, array( 'state' => 'unread' ), 0, max( 1, (int)$limit ) ) as $notification )
        {
            $row = self::row( $notification, $view );
            // A title that only repeats the type (as the workflow types do) gives way to the text, or the panel says it twice.
            $text = $row['title'] !== '' && $row['title'] !== $row['label'] ? $row['title'] : ( $row['text'] !== '' ? $row['text'] : $row['label'] );
            $note = $view->stateNote( (int)$notification->attribute( 'contentobject_id' ) );
            if ( $note !== '' && strpos( $text, $note ) === false )
                $text = trim( $text . ' ' . $note );
            $url = '/usernotification/open/' . $row['id'];
            eZURI::transformURI( $url );
            $items[] = array( 'text' => $text,
                              'url' => $url,
                              'meta' => implode( ' · ', array_filter( array( $row['label'], $locale->formatShortDate( $row['created'] ) ), 'strlen' ) ) );
        }

        $notices = array();
        foreach ( expUserNotificationService::takeBrowserNotices( $userId ) as $notice )
        {
            $url = self::localURL( $notice['url'] );
            if ( $url !== '' )
                eZURI::transformURI( $url );
            $notices[] = array( 'text' => (string)$notice['text'], 'url' => $url );
        }

        return array( 'count' => $count, 'label' => $label, 'items' => $items, 'notices' => $notices );
    }

    /** @return string the path when it is a path of this site, '' otherwise (another host, a scheme, a backslash) */
    public static function localURL( $url )
    {
        if ( !is_string( $url ) || $url === '' || $url[0] !== '/' || strncmp( $url, '//', 2 ) === 0
             || strpos( $url, '\\' ) !== false || preg_match( '/[\x00-\x1F\x7F]/', $url ) === 1 )
            return '';
        return $url;
    }

    protected static function text( $value )
    {
        return is_scalar( $value ) ? (string)$value : '';
    }

    /** @return int|null the start of the day in the default time zone, null for no valid YYYY-MM-DD date */
    protected static function dayStart( $date )
    {
        if ( !is_string( $date ) || preg_match( self::DATE_PATTERN, $date ) !== 1 )
            return null;
        $day = DateTime::createFromFormat( '!Y-m-d', $date );
        return $day instanceof DateTime && $day->format( 'Y-m-d' ) === $date ? $day->getTimestamp() : null;
    }
}
