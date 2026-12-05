<?php
/**
 * File containing the expUserNotificationServerFunctions class.
 *
 * The ezjscore feed of the notification bell, registered as [ezjscServer_usernotification] in
 * extension/ezjscore/settings/ezjscore.ini:
 *
 *   usernotification::notices[::<limit>]
 *       { count, label, items: [ { text, url, meta } ], notices: [ { text, url } ] } for the current user: the number
 *       of unread notifications, the bell's name, the latest unread (limit 1...20, default 8) linking to the open view,
 *       and the one-time notices of the browser channel (taken, so each is returned once)
 *
 * It checks usernotification/use itself and answers an empty feed without it. A GET without a form token: it reads
 * the user's own rows, and taking a notice only hides it from the next page, the notification stays in the list.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationServerFunctions extends ezjscServerFunctions
{
    const DEFAULT_LIMIT = 8;
    const MAX_LIMIT = 20;

    /** Never cached by the packer: the answer is per user and changes with every notification. */
    public static function getCacheTime( $functionName )
    {
        return -1;
    }

    /**
     * usernotification::notices[::<limit>]
     *
     * @param array $args the call's arguments; the first is the number of entries
     * @return array count, label, items and notices
     */
    public static function notices( $args )
    {
        $limit = self::DEFAULT_LIMIT;
        if ( is_array( $args ) && isset( $args[0] ) && is_scalar( $args[0] ) && is_numeric( $args[0] ) )
            $limit = max( 1, min( self::MAX_LIMIT, (int)$args[0] ) );
        return expUserNotificationFeed::header( $limit );
    }
}
