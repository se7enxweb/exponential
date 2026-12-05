<?php
/**
 * File containing the expUserNotificationFunctionCollection class.
 *
 * The fetch functions of the usernotification module (kernel/usernotification/function_definition.php). Both answer
 * for the current user only and are empty without usernotification/use.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationFunctionCollection
{
    const DEFAULT_LIMIT = 10;
    const MAX_LIMIT = 100;

    /**
     * fetch( 'usernotification', 'notices', hash( 'limit', 10, 'state', 'unread', 'type', ..., 'source', ... ) )
     *
     * @return array result: the rows of expUserNotificationFeed, newest first
     */
    public static function fetchNotices( $limit = self::DEFAULT_LIMIT, $offset = 0, $state = 'all', $type = '', $source = '' )
    {
        if ( !expUserNotificationFeed::mayUse() )
            return array( 'result' => array() );
        $limit = (int)$limit > 0 ? min( (int)$limit, self::MAX_LIMIT ) : self::DEFAULT_LIMIT;
        $filter = expUserNotificationFeed::filter( array( 'state' => $state, 'type' => $type, 'source' => $source, 'offset' => $offset ) );
        return array( 'result' => expUserNotificationFeed::rows( eZUser::currentUserID(), $filter, $filter['offset'], $limit ) );
    }

    /**
     * fetch( 'usernotification', 'unread_count' )
     *
     * @return array result: the number of the current user's unread notifications
     */
    public static function fetchUnreadCount()
    {
        if ( !expUserNotificationFeed::mayUse() )
            return array( 'result' => 0 );
        return array( 'result' => expUserNotificationService::pendingCount( eZUser::currentUserID() ) );
    }
}
