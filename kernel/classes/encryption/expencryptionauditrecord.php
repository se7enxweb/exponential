<?php
/**
 * File containing the expEncryptionAuditRecord class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * One line of the encryption audit in the table exp_encryption_audit (expEncryptionAudit writes it, beside
 * var/log/encryption.log): who, when, what operation, with which driver and key, on what, how many values, the
 * result. Never a value, a key or an envelope.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionAuditRecord extends eZPersistentObject
{
    const TABLE = 'exp_encryption_audit';

    public static function definition()
    {
        static $definition = null;
        if ( $definition === null )
        {
            $definition = array(
                'fields' => array(
                    'id' => array( 'name' => 'ID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'created' => array( 'name' => 'Created', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'user_id' => array( 'name' => 'UserID', 'datatype' => 'integer', 'default' => 0, 'required' => true,
                                        'foreign_class' => 'eZUser', 'foreign_attribute' => 'contentobject_id', 'multiplicity' => '1..*' ),
                    'siteaccess' => array( 'name' => 'SiteAccess', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'operation' => array( 'name' => 'Operation', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'result' => array( 'name' => 'Result', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'driver' => array( 'name' => 'Driver', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'key_id' => array( 'name' => 'KeyID', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'context' => array( 'name' => 'Context', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'object_id' => array( 'name' => 'ObjectID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'item_count' => array( 'name' => 'ItemCount', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'details' => array( 'name' => 'Details', 'datatype' => 'text', 'default' => '', 'required' => true ),
                    'ip_hash' => array( 'name' => 'IPHash', 'datatype' => 'string', 'default' => '', 'required' => true ),
                ),
                'keys' => array( 'id' ),
                'increment_key' => 'id',
                'sort' => array( 'created' => 'desc' ),
                'class_name' => 'expEncryptionAuditRecord',
                'name' => self::TABLE,
            );
        }
        return $definition;
    }

    /**
     * The newest lines first.
     *
     * @param array|null $conditions
     * @param int $offset
     * @param int $limit
     * @return expEncryptionAuditRecord[]
     */
    public static function fetchList( ?array $conditions = null, $offset = 0, $limit = 50 )
    {
        $list = self::fetchObjectList( self::definition(), null, $conditions, array( 'created' => 'desc', 'id' => 'desc' ),
                                       array( 'offset' => (int)$offset, 'limit' => (int)$limit ) );
        return is_array( $list ) ? $list : array();
    }

    /**
     * @param array|null $conditions
     * @return int
     */
    public static function fetchCount( ?array $conditions = null )
    {
        return (int)self::count( self::definition(), $conditions );
    }
}

?>
