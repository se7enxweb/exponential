<?php
/**
 * File containing the expEncryptionSetting class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The encryption settings of one thing (table exp_encryption_setting): a class attribute (scope class_attribute,
 * ref_id = its id, version = the class version: 1 while the class is edited, 0 defined), later a form or a mail
 * rule. The settings are JSON (enabled, search, cache ...; expEncryptionAttributeSettings). Nothing secret.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionSetting extends eZPersistentObject
{
    const TABLE = 'exp_encryption_setting';
    const SCOPE_CLASS_ATTRIBUTE = 'class_attribute';

    public static function definition()
    {
        static $definition = null;
        if ( $definition === null )
        {
            $definition = array(
                'fields' => array(
                    'id' => array( 'name' => 'ID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'scope' => array( 'name' => 'Scope', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'ref_id' => array( 'name' => 'RefID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'version' => array( 'name' => 'Version', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'settings' => array( 'name' => 'Settings', 'datatype' => 'text', 'default' => '', 'required' => true ),
                    'modified' => array( 'name' => 'Modified', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'modifier_id' => array( 'name' => 'ModifierID', 'datatype' => 'integer', 'default' => 0, 'required' => true,
                                            'foreign_class' => 'eZUser', 'foreign_attribute' => 'contentobject_id', 'multiplicity' => '1..*' ),
                ),
                'keys' => array( 'id' ),
                'increment_key' => 'id',
                'sort' => array( 'id' => 'asc' ),
                'class_name' => 'expEncryptionSetting',
                'name' => self::TABLE,
            );
        }
        return $definition;
    }

    /**
     * @param string $scope
     * @param int $refID
     * @param int $version
     * @return expEncryptionSetting|null
     */
    public static function fetchFor( $scope, $refID, $version )
    {
        return self::fetchObject( self::definition(), null, array( 'scope' => (string)$scope, 'ref_id' => (int)$refID, 'version' => (int)$version ) );
    }

    /**
     * @param string $scope
     * @param int $version
     * @return expEncryptionSetting[]
     */
    public static function fetchScope( $scope, $version = 0 )
    {
        $list = self::fetchObjectList( self::definition(), null, array( 'scope' => (string)$scope, 'version' => (int)$version ) );
        return is_array( $list ) ? $list : array();
    }

    /** @return array the settings */
    public function values()
    {
        $values = json_decode( (string)$this->attribute( 'settings' ), true );
        return is_array( $values ) ? $values : array();
    }
}

?>
