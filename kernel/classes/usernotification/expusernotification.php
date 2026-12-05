<?php
/**
 * File containing the expUserNotification class.
 *
 * One stored notification for one user (table expusernotif). The data column holds a JSON object with the ids and
 * numbers of the notification type, never a rendered text.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotification extends eZPersistentObject
{
    static function definition()
    {
        $int = array( 'datatype' => 'integer', 'default' => 0, 'required' => true );
        $str = array( 'datatype' => 'string', 'default' => '', 'required' => true );
        return array( 'fields' => array( 'id' => array( 'name' => 'ID' ) + $int,
                                         'owner_id' => array( 'name' => 'OwnerID' ) + $int,
                                         'type' => array( 'name' => 'Type' ) + $str,
                                         'source' => array( 'name' => 'Source' ) + $str,
                                         'reference' => array( 'name' => 'Reference' ) + $str,
                                         'event_key' => array( 'name' => 'EventKey' ) + $str,
                                         'contentobject_id' => array( 'name' => 'ContentObjectID' ) + $int,
                                         'listed' => array( 'name' => 'Listed' ) + $int,
                                         'is_pending' => array( 'name' => 'IsPending' ) + $int,
                                         'browser_pending' => array( 'name' => 'BrowserPending' ) + $int,
                                         'created' => array( 'name' => 'Created' ) + $int,
                                         'read_at' => array( 'name' => 'ReadAt' ) + $int,
                                         'data' => array( 'name' => 'Data' ) + $str ),
                      'keys' => array( 'id' ),
                      'increment_key' => 'id',
                      'sort' => array( 'id' => 'asc' ),
                      'class_name' => 'expUserNotification',
                      'name' => 'expusernotif' );
    }

    /** @return expUserNotification|null */
    static function fetch( $id )
    {
        return eZPersistentObject::fetchObject( self::definition(), null, array( 'id' => (int)$id ), true );
    }

    /** @return expUserNotification[] the notifications of one owner, oldest first */
    static function fetchListForOwner( $ownerID )
    {
        return (array)eZPersistentObject::fetchObjectList( self::definition(), null, array( 'owner_id' => (int)$ownerID ), null, null, true );
    }

    /** @return array the data column decoded */
    public function dataArray()
    {
        $d = json_decode( (string)$this->attribute( 'data' ), true );
        return is_array( $d ) ? $d : array();
    }
}
