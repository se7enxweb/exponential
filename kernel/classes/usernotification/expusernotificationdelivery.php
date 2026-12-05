<?php
/**
 * File containing the expUserNotificationDelivery class.
 *
 * One queued delivery of a notification (table expusernotif_delivery): an e-mail of a stored notification, or an
 * outward post to a chat, SMS or push transport. The payload column holds the reduced outward text as JSON.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationDelivery extends eZPersistentObject
{
    static function definition()
    {
        $int = array( 'datatype' => 'integer', 'default' => 0, 'required' => true );
        $str = array( 'datatype' => 'string', 'default' => '', 'required' => true );
        return array( 'fields' => array( 'id' => array( 'name' => 'ID' ) + $int,
                                         'notification_id' => array( 'name' => 'NotificationID' ) + $int,
                                         'channel' => array( 'name' => 'Channel' ) + $str,
                                         'transport' => array( 'name' => 'Transport' ) + $str,
                                         'type' => array( 'name' => 'Type' ) + $str,
                                         'source' => array( 'name' => 'Source' ) + $str,
                                         'reference' => array( 'name' => 'Reference' ) + $str,
                                         'siteaccess' => array( 'name' => 'SiteAccess' ) + $str,
                                         'payload' => array( 'name' => 'Payload' ) + $str,
                                         'state' => array( 'name' => 'State' ) + $str,
                                         'reason' => array( 'name' => 'Reason' ) + $str,
                                         'attempts' => array( 'name' => 'Attempts' ) + $int,
                                         'created' => array( 'name' => 'Created' ) + $int,
                                         'modified' => array( 'name' => 'Modified' ) + $int ),
                      'keys' => array( 'id' ),
                      'increment_key' => 'id',
                      'sort' => array( 'id' => 'asc' ),
                      'class_name' => 'expUserNotificationDelivery',
                      'name' => 'expusernotif_delivery' );
    }

    /** @return expUserNotificationDelivery|null */
    static function fetch( $id )
    {
        return eZPersistentObject::fetchObject( self::definition(), null, array( 'id' => (int)$id ), true );
    }

    /** @return expUserNotificationDelivery[] the deliveries of one stored notification */
    static function fetchListForNotification( $notificationID )
    {
        return (array)eZPersistentObject::fetchObjectList( self::definition(), null, array( 'notification_id' => (int)$notificationID ), null, null, true );
    }

    /** @return array the payload column decoded */
    public function payloadArray()
    {
        $d = json_decode( (string)$this->attribute( 'payload' ), true );
        return is_array( $d ) ? $d : array();
    }
}
