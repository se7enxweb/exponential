<?php
/**
 * File containing the expEncryptionAttributeSettings class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The encryption settings of a class attribute (the "Encrypt" checkbox of the class edit and what goes with it), kept
 * in exp_encryption_setting per class attribute and class version, like the class attribute itself: the class edit
 * writes version 1 (the class being edited), storing the class moves it to the defined version 0.
 *
 *   enabled  bool     new values are stored encrypted
 *   search   none     nothing goes to the search index (default)
 *            blind    an HMAC of the value (exact match only)
 *            plain    the value itself (opt-in: the search index then holds plain text)
 *   cache    ''       the site's encryption.ini [EncryptionSettings] CacheMode
 *            never | private | normal
 *
 * The defined settings of every class attribute are read with one query the first time a request needs them, and only
 * when the table exists; resetRequest() forgets them (expEncryption::resetRequest()).
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionAttributeSettings
{
    const SEARCH_MODES = array( 'none', 'blind', 'plain' );
    const CACHE_MODES = array( '', 'never', 'private', 'normal' );

    /** @var array|null class attribute id => settings of version 0 (enabled ones and the others) */
    protected static $defined = null;

    /** @var array|null settings for tests: class attribute id => settings (no database) */
    public static $definedForTest = null;

    /** @return array the settings of a class attribute without any */
    public static function defaults()
    {
        return array( 'enabled' => false, 'search' => self::defaultSearchMode(), 'cache' => '' );
    }

    /**
     * Settings made valid: unknown keys dropped, unknown values replaced by the defaults.
     *
     * @param array $values
     * @return array
     */
    public static function normalize( array $values )
    {
        $settings = self::defaults();
        if ( isset( $values['enabled'] ) )
            $settings['enabled'] = (bool)$values['enabled'];
        if ( isset( $values['search'] ) && in_array( (string)$values['search'], self::SEARCH_MODES, true ) )
            $settings['search'] = (string)$values['search'];
        if ( isset( $values['cache'] ) && in_array( (string)$values['cache'], self::CACHE_MODES, true ) )
            $settings['cache'] = (string)$values['cache'];
        return $settings;
    }

    /**
     * The settings of a class attribute: of the given class version, else the defined ones, else the defaults.
     *
     * @param int $classAttributeID
     * @param int $version
     * @return array
     */
    public static function forClassAttribute( $classAttributeID, $version = 0 )
    {
        $classAttributeID = (int)$classAttributeID;
        if ( (int)$version !== 0 && self::installed() )
        {
            $row = expEncryptionSetting::fetchFor( expEncryptionSetting::SCOPE_CLASS_ATTRIBUTE, $classAttributeID, (int)$version );
            if ( $row instanceof expEncryptionSetting )
                return self::normalize( $row->values() );
        }
        $defined = self::defined();
        return isset( $defined[$classAttributeID] ) ? $defined[$classAttributeID] : self::defaults();
    }

    /**
     * Whether new values of a class attribute are stored encrypted (defined version).
     *
     * @param int $classAttributeID
     * @return bool
     */
    public static function isEnabled( $classAttributeID )
    {
        $defined = self::defined();
        return isset( $defined[(int)$classAttributeID] ) && $defined[(int)$classAttributeID]['enabled'];
    }

    /** @return bool whether any class attribute stores encrypted values */
    public static function anyEnabled()
    {
        foreach ( self::defined() as $settings )
        {
            if ( $settings['enabled'] )
                return true;
        }
        return false;
    }

    /**
     * Whether Encrypt may be turned on for a class attribute: not for a datatype that was not made for it
     * (expEncryptionContent::UNSUITED_DATATYPES). A class attribute that has it on already in the defined version keeps it.
     *
     * @param int $classAttributeID
     * @param string $dataTypeString
     * @return bool
     * @since 6.0.15
     */
    public static function mayEnable( $classAttributeID, $dataTypeString )
    {
        return !expEncryptionContent::refusesNewEncryption( $dataTypeString ) || self::isEnabled( $classAttributeID );
    }

    /**
     * The datatype of a class attribute in a class version (else in the defined one).
     *
     * @param int $classAttributeID
     * @param int $version
     * @return string '' without one
     */
    protected static function dataTypeString( $classAttributeID, $version )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT version, data_type_string FROM ezcontentclass_attribute WHERE id = ' . (int)$classAttributeID );
        $types = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $types[(int)$row['version']] = (string)$row['data_type_string'];
        return $types[(int)$version] ?? (string)reset( $types );
    }

    /**
     * Writes the settings of a class attribute in a class version. Turning Encrypt on where it cannot be (mayEnable())
     * writes nothing.
     *
     * @param int $classAttributeID
     * @param int $version
     * @param array $values
     * @return bool false: not written
     */
    public static function store( $classAttributeID, $version, array $values )
    {
        if ( !self::installed() )
            return false;
        $settings = self::normalize( $values );
        if ( $settings['enabled'] && !self::isEnabled( $classAttributeID ) && !self::mayEnable( $classAttributeID, self::dataTypeString( $classAttributeID, $version ) ) )
        {
            eZDebug::writeWarning( 'Class attribute ' . (int)$classAttributeID . ': the values of its datatype cannot be encrypted, Encrypt stays off', __METHOD__ );
            return false;
        }
        $row = expEncryptionSetting::fetchFor( expEncryptionSetting::SCOPE_CLASS_ATTRIBUTE, (int)$classAttributeID, (int)$version );
        if ( !$row instanceof expEncryptionSetting )
        {
            // nothing to keep for a class attribute that never had settings; a class being edited keeps even the
            // defaults, so turning Encrypt off reaches the defined version when the class is stored
            if ( $settings == self::defaults() && ( (int)$version === 0 || !isset( self::defined()[(int)$classAttributeID] ) ) )
                return true;
            $row = new expEncryptionSetting( array( 'scope' => expEncryptionSetting::SCOPE_CLASS_ATTRIBUTE, 'ref_id' => (int)$classAttributeID,
                                                    'version' => (int)$version ) );
        }
        $row->setAttribute( 'settings', json_encode( $settings ) );
        $row->setAttribute( 'modified', time() );
        $row->setAttribute( 'modifier_id', class_exists( 'eZUser' ) ? (int)eZUser::currentUserID() : 0 );
        $row->store();
        if ( (int)$version === 0 )
            self::$defined = null;
        return true;
    }

    /**
     * A class attribute was stored in a class version (eZContentClassAttribute::storeVersioned()): the settings of the
     * class being edited (version 1) move to that version.
     *
     * @param int $classAttributeID
     * @param int $version
     * @return array|null the settings before and after when they changed (for the audit), else null
     */
    public static function storeVersioned( $classAttributeID, $version )
    {
        $temporary = eZContentClass::VERSION_STATUS_TEMPORARY;
        if ( (int)$version === $temporary || !self::installed() )
            return null;
        $draft = expEncryptionSetting::fetchFor( expEncryptionSetting::SCOPE_CLASS_ATTRIBUTE, (int)$classAttributeID, $temporary );
        if ( !$draft instanceof expEncryptionSetting )
            return null;
        $before = self::forClassAttribute( $classAttributeID, (int)$version );
        $after = self::normalize( $draft->values() );
        $stored = self::store( $classAttributeID, (int)$version, $after );
        $draft->remove();
        self::$defined = null;
        if ( !$stored )
            return null;
        return $before == $after ? null : array( 'before' => $before, 'after' => $after );
    }

    /**
     * The settings of a class attribute in a class version are gone (the attribute was removed).
     *
     * @param int $classAttributeID
     * @param int|null $version null: every version
     */
    public static function remove( $classAttributeID, $version = null )
    {
        if ( !self::installed() )
            return;
        $conditions = array( 'scope' => expEncryptionSetting::SCOPE_CLASS_ATTRIBUTE, 'ref_id' => (int)$classAttributeID );
        if ( $version !== null )
            $conditions['version'] = (int)$version;
        eZPersistentObject::removeObject( expEncryptionSetting::definition(), $conditions );
        self::$defined = null;
    }

    /**
     * The class edit was discarded: the settings of its draft (version 1) are gone, so the next edit starts from the
     * defined ones.
     *
     * @param int $classID
     */
    public static function discardDraft( $classID )
    {
        if ( !self::installed() )
            return;
        $rows = eZDB::instance()->arrayQuery( 'SELECT DISTINCT id FROM ezcontentclass_attribute WHERE contentclass_id = ' . (int)$classID );
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            self::remove( (int)$row['id'], eZContentClass::VERSION_STATUS_TEMPORARY );
    }

    /** @return array class attribute id => settings, of every class attribute with settings in the defined version */
    public static function defined()
    {
        if ( self::$definedForTest !== null )
        {
            $map = array();
            foreach ( self::$definedForTest as $id => $values )
                $map[(int)$id] = self::normalize( $values );
            return $map;
        }
        if ( self::$defined === null )
        {
            self::$defined = array();
            if ( self::installed() )
            {
                foreach ( expEncryptionSetting::fetchScope( expEncryptionSetting::SCOPE_CLASS_ATTRIBUTE, 0 ) as $row )
                    self::$defined[(int)$row->attribute( 'ref_id' )] = self::normalize( $row->values() );
            }
        }
        return self::$defined;
    }

    /** @return bool whether the settings table exists */
    public static function installed()
    {
        try
        {
            return expKernelTableSchema::exists( expEncryptionSetting::TABLE ) === true;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /** Forgets what was read in this request. */
    public static function reset()
    {
        self::$defined = null;
    }

    /** @return string encryption.ini [ContentSettings] DefaultSearchMode */
    public static function defaultSearchMode()
    {
        $mode = expEncryption::setting( 'ContentSettings', 'DefaultSearchMode', 'none' );
        return in_array( $mode, self::SEARCH_MODES, true ) ? $mode : 'none';
    }
}

?>
