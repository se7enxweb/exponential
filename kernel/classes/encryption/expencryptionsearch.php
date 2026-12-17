<?php
/**
 * File containing the expEncryptionSearch class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Exact-match search on encrypted attributes whose search mode is blind: the value searched for becomes the same keyed
 * hash (expEncryption::blindIndex()) the attribute's sort key holds, and the objects whose published version has it are
 * found through the persistent object layer, on every engine and without the search engine. The value itself is never stored or
 * compared.
 *
 *   {def $objects = fetch( 'encryption', 'exact_match', hash( 'value', $email, 'class_attribute', 123 ) )}
 *
 * Results are filtered by content/read like every list; the values found stay encrypted (they are shown to users with
 * encryption/decrypt only).
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionSearch
{
    /**
     * The ids of the objects whose current version holds the value in a blind-searchable attribute, in ascending order.
     *
     * @param string $value
     * @param int|null $classAttributeID null: every attribute in search mode blind
     * @param int $limit
     * @return int[]
     */
    public static function objectIDs( $value, $classAttributeID = null, $limit = 100 )
    {
        $value = trim( (string)$value );
        if ( $value === '' )
            return array();
        $targets = array();
        foreach ( expEncryptionAttributeSettings::defined() as $id => $settings )
        {
            if ( $settings['enabled'] && $settings['search'] === 'blind' && ( $classAttributeID === null || (int)$classAttributeID === (int)$id ) )
                $targets[] = (int)$id;
        }
        if ( !$targets )
            return array();
        $encryption = expEncryption::instance();
        $versions = array();
        foreach ( $targets as $id )
        {
            // through the persistent object layer, so every engine (MongoDB too) answers the same
            $rows = eZPersistentObject::fetchObjectList( eZContentObjectAttribute::definition(), array( 'contentobject_id', 'version' ),
                                                         array( 'contentclassattribute_id' => (int)$id,
                                                                'sort_key_string' => $encryption->blindIndex( $value, expEncryptionContent::context( $id ) ) ),
                                                         null, null, false );
            foreach ( is_array( $rows ) ? $rows : array() as $row )
                $versions[(int)$row['contentobject_id']][(int)$row['version']] = true;
        }
        $ids = array();
        foreach ( $versions as $objectID => $list )
        {
            $object = eZContentObject::fetch( $objectID );
            if ( $object instanceof eZContentObject && isset( $list[(int)$object->attribute( 'current_version' )] ) )
                $ids[] = $objectID;
        }
        sort( $ids );
        $ids = array_slice( $ids, 0, max( 1, (int)$limit ) );
        return $ids;
    }

    /**
     * fetch( 'encryption', 'exact_match', hash( 'value', ..., 'class_attribute', ..., 'limit', ... ) ): the objects the
     * current user may read.
     *
     * @param string $value
     * @param int|false $classAttributeID
     * @param int $limit
     * @return array result => eZContentObject[]
     */
    public static function fetchExactMatch( $value, $classAttributeID = false, $limit = 100 )
    {
        $objects = array();
        foreach ( self::objectIDs( $value, $classAttributeID === false ? null : (int)$classAttributeID, $limit ) as $id )
        {
            $object = eZContentObject::fetch( $id );
            if ( $object instanceof eZContentObject && $object->canRead() )
                $objects[] = $object;
        }
        return array( 'result' => $objects );
    }
}

?>
