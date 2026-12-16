<?php
/**
 * File containing the expEncryptionContent class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Encrypted content attributes: the bridge between the datatypes and expEncryption, behind the generic hooks of
 * eZDataType (isEncryptionSupported(), encryptedStorageFields(), encryptStoredString(), decryptStoredString(),
 * encryptionSortKey()).
 *
 * A class attribute with "Encrypt" on (expEncryptionAttributeSettings) stores its values as envelopes with the
 * context cca:<class attribute id>:
 *
 *   - beforeStore(): eZPersistentObject::storeObject() is about to write an eZContentObjectAttribute (it implements
 *     expPersistentStoreHooks): a plain value of an encrypted field becomes an envelope; the sort key becomes '' or
 *     the blind index, never the value;
 *   - readField(): eZContentObjectAttribute::attribute() met a stored envelope: the decrypted value for a user with
 *     encryption/decrypt on the object (or the writer of this request), else '' — and the page is kept out of the
 *     caches (expEncryptionCachePolicy);
 *   - metaData(), title(): the search index and the object name never get a value (search modes none, blind, plain).
 *
 * Nothing of this runs for a site without encrypted attributes: the read path looks at values that start with
 * $expenc$ only, the store path asks the settings (one query per request) only when the table exists.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionContent
{
    /** @var array|null datatype string => true, of [ContentSettings] StringBackedDatatypes */
    protected static $stringBacked = null;

    /**
     * The context of the values of a class attribute.
     *
     * @param int $classAttributeID
     * @return string
     */
    public static function context( $classAttributeID )
    {
        return 'cca:' . (int)$classAttributeID;
    }

    /**
     * Whether a datatype stores a plain string the base class can encrypt without datatype code.
     *
     * @param string $dataTypeString
     * @return bool
     */
    public static function stringBackedDatatype( $dataTypeString )
    {
        if ( self::$stringBacked === null )
        {
            $list = expEncryption::setting( 'ContentSettings', 'StringBackedDatatypes',
                                            array( 'ezstring', 'eztext', 'ezemail', 'ezisbn', 'ezxmltext' ) );
            self::$stringBacked = array_fill_keys( array_map( 'strval', (array)$list ), true );
        }
        return isset( self::$stringBacked[(string)$dataTypeString] );
    }

    /**
     * Whether new values of an object attribute are stored encrypted.
     *
     * @param eZContentObjectAttribute $attribute
     * @return bool
     */
    public static function isEncrypted( eZContentObjectAttribute $attribute )
    {
        $classAttributeID = (int)$attribute->attribute( 'contentclassattribute_id' );
        if ( $classAttributeID <= 0 || !expEncryption::enabled() || !expEncryptionAttributeSettings::isEnabled( $classAttributeID ) )
            return false;
        $dataType = $attribute->dataType();
        return $dataType instanceof eZDataType && $dataType->isEncryptionSupported();
    }

    /**
     * The settings of the class attribute of an object attribute.
     *
     * @param eZContentObjectAttribute $attribute
     * @return array
     */
    public static function settings( eZContentObjectAttribute $attribute )
    {
        return expEncryptionAttributeSettings::forClassAttribute( (int)$attribute->attribute( 'contentclassattribute_id' ) );
    }

    /**
     * eZPersistentObject::storeObject() is about to write the row of an object attribute (raw values are read now).
     *
     * @param eZContentObjectAttribute $attribute
     */
    public static function beforeStore( eZContentObjectAttribute $attribute )
    {
        $dataType = $attribute->dataType();
        if ( !self::isEncrypted( $attribute ) )
        {
            // Encrypt was turned off and the value is still stored encrypted: the sort key (made by the datatype from
            // the decrypted value) must not keep the value either
            if ( expEncryptionEnvelope::looksLike( $attribute->rawAttribute( 'data_text' ) ) )
            {
                $attribute->setAttribute( 'sort_key_string', '' );
                $attribute->setAttribute( 'sort_key_int', 0 );
            }
            return;
        }
        $settings = self::settings( $attribute );
        $plainForSort = null;
        foreach ( $dataType->encryptedStorageFields( $attribute ) as $field )
        {
            $raw = $attribute->rawAttribute( $field );
            if ( !is_string( $raw ) || expEncryptionEnvelope::looksLike( $raw ) )
                continue;
            // an editor who cannot see the value posted an empty field: the stored value stays
            $stored = $attribute->storedEnvelope( $field );
            if ( $raw === '' && $stored !== null && !self::maySee( $attribute, $stored ) )
            {
                $attribute->setAttribute( $field, $stored );
                continue;
            }
            if ( $raw === '' )
                continue;
            $attribute->setAttribute( $field, $dataType->encryptStoredString( $attribute, $field, $raw ) );
            if ( $plainForSort === null )
                $plainForSort = $raw;
        }
        $sortKey = '';
        if ( $settings['search'] === 'blind' )
        {
            if ( $plainForSort === null && expEncryptionEnvelope::looksLike( $attribute->rawAttribute( 'data_text' ) ) )
            {
                $stored = (string)$attribute->rawAttribute( 'data_text' );
                $context = self::context( $attribute->attribute( 'contentclassattribute_id' ) );
                $plainForSort = expEncryptionAccess::asSystem( function () use ( $stored, $context ) {
                    return expEncryption::instance()->decrypt( $stored, array( 'context' => $context ) );
                } );
            }
            if ( $plainForSort !== null && $plainForSort !== '' )
                $sortKey = (string)$dataType->encryptionSortKey( $attribute, $plainForSort );
        }
        $attribute->setAttribute( 'sort_key_string', $sortKey );
        $attribute->setAttribute( 'sort_key_int', 0 );
    }

    /**
     * eZContentObjectAttribute::attribute() met a stored envelope in a field.
     *
     * @param eZContentObjectAttribute $attribute
     * @param string $field
     * @param string $stored
     * @return string the value, or '' when the user may not see it or it cannot be decrypted
     */
    public static function readField( eZContentObjectAttribute $attribute, $field, $stored )
    {
        $dataType = $attribute->dataType();
        if ( $dataType instanceof eZDataType )
            $value = $dataType->decryptStoredString( $attribute, $field, $stored );
        else
            $value = self::decryptValue( $attribute, $field, $stored );
        return $value === null ? '' : $value;
    }

    /**
     * Encrypts a value of an object attribute (eZDataType::encryptStoredString()'s default).
     *
     * @param eZContentObjectAttribute $attribute
     * @param string $field
     * @param string $plain
     * @return string
     */
    public static function encryptValue( eZContentObjectAttribute $attribute, $field, $plain )
    {
        return expEncryption::instance()->encrypt( (string)$plain, array( 'context' => self::context( $attribute->attribute( 'contentclassattribute_id' ) ) ) );
    }

    /**
     * Decrypts a value of an object attribute for the current user (eZDataType::decryptStoredString()'s default).
     *
     * @param eZContentObjectAttribute $attribute
     * @param string $field
     * @param string $stored
     * @return string|null null when the user may not see it or it cannot be decrypted
     */
    public static function decryptValue( eZContentObjectAttribute $attribute, $field, $stored )
    {
        $encryption = expEncryption::instance();
        $objectID = (int)$attribute->attribute( 'contentobject_id' );
        $context = self::context( $attribute->attribute( 'contentclassattribute_id' ) );
        if ( !self::maySee( $attribute, $stored ) )
        {
            expEncryptionAudit::noteDecrypt( $context, $objectID, true );
            return null;
        }
        $own = $encryption->isOwn( $stored );
        // a value decrypted before in this request was audited and marked then
        $again = $encryption->cached( $stored ) !== null;
        $value = $encryption->decrypt( $stored, array( 'context' => $context ) );
        if ( $value === null )
        {
            expEncryptionAudit::record( 'decrypt', array( 'result' => 'failed', 'context' => $context, 'object' => $objectID,
                                                          'key' => (string)( expEncryptionEnvelope::describe( $stored )['key'] ?? '' ) ) );
            return null;
        }
        if ( !$own && !$again && !expEncryptionAccess::isSystem() )
        {
            expEncryptionAudit::noteDecrypt( $context, $objectID );
            expEncryptionCachePolicy::decryptedShown( self::settings( $attribute )['cache'] );
        }
        return $value;
    }

    /**
     * Whether the current user may see the value of a stored envelope of an object attribute: encryption/decrypt on
     * the object, trusted kernel work, or the request that wrote it.
     *
     * @param eZContentObjectAttribute $attribute
     * @param string $stored
     * @return bool
     */
    public static function maySee( eZContentObjectAttribute $attribute, $stored )
    {
        return expEncryption::instance()->isOwn( $stored ) || expEncryptionAccess::canDecryptObject( (int)$attribute->attribute( 'contentobject_id' ) );
    }

    /**
     * The sort key of an encrypted value (eZDataType::encryptionSortKey()'s default): the blind index in search mode
     * blind, else ''.
     *
     * @param eZContentObjectAttribute $attribute
     * @param string $plain
     * @return string
     */
    public static function sortKey( eZContentObjectAttribute $attribute, $plain )
    {
        if ( self::settings( $attribute )['search'] !== 'blind' || (string)$plain === '' )
            return '';
        return expEncryption::instance()->blindIndex( $plain, self::context( $attribute->attribute( 'contentclassattribute_id' ) ) );
    }

    /**
     * What an encrypted attribute gives the search index: nothing (none), its blind index (blind) or its value
     * (plain, decrypted as trusted kernel work).
     *
     * @param eZContentObjectAttribute $attribute
     * @return string|array|false
     */
    public static function metaData( eZContentObjectAttribute $attribute )
    {
        $mode = self::settings( $attribute )['search'];
        if ( $mode === 'plain' )
        {
            return expEncryptionAccess::asSystem( function () use ( $attribute ) {
                $dataType = $attribute->dataType();
                return $dataType ? $dataType->metaData( $attribute ) : false;
            } );
        }
        if ( $mode === 'blind' )
        {
            $token = (string)$attribute->rawAttribute( 'sort_key_string' );
            return self::isBlindToken( $token ) ? $token : '';
        }
        return '';
    }

    /**
     * Whether a stored value of an object attribute is encrypted, without decrypting it (templates, the edit form).
     *
     * @param eZContentObjectAttribute $attribute
     * @return bool
     */
    public static function isProtected( eZContentObjectAttribute $attribute )
    {
        return $attribute->storedEnvelope( 'data_text' ) !== null || expEncryptionEnvelope::looksLike( $attribute->rawAttribute( 'data_text' ) );
    }

    /**
     * @param string $value
     * @return bool
     */
    public static function isBlindToken( $value )
    {
        return is_string( $value ) && preg_match( '/^b[0-9a-f]{8,64}$/', $value ) === 1;
    }

    /** Forgets the settings read (tests). */
    public static function reset()
    {
        self::$stringBacked = null;
    }
}

?>
