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
    /**
     * Datatypes whose values are never newly encrypted, also when a site lists them in [ContentSettings]
     * StringBackedDatatypes[]: Encrypt cannot be turned on for them. A class attribute that has it on already keeps it.
     *
     *   true   the datatype stores something for an empty field too (an XML document, the VAT type of a price), so a form
     *          saved by a user who may not see the value cannot be told from a new value: the stored one stays
     *   false  ezuser: data_text holds the account only while a version is a draft and is '' otherwise; the account itself
     *          is in the table ezuser, and publishing has to read the draft, whoever publishes
     */
    const UNSUITED_DATATYPES = array( 'ezauthor' => true, 'ezmatrix' => true, 'ezoption' => true, 'ezmultioption' => true,
                                      'ezmultioption2' => true, 'ezrangeoption' => true, 'ezobjectrelationlist' => true,
                                      'ezprice' => true, 'ezmultiprice' => true, 'ezuser' => false );

    /** @var array|null datatype string => true, of [ContentSettings] StringBackedDatatypes */
    protected static $stringBacked = null;

    /** @var int depth of outgoing() calls: what is rendered leaves the site (a mail) */
    protected static $outgoing = 0;

    /**
     * Renders something that leaves the site (the mail of a form submission) with encrypted values replaced by a
     * notice and a link to read them after signing in ([MailSettings] MissingKeyFallback=notice, the default), the
     * value itself (plain), or nothing (refuse): the request that collected a value does not hand it out in clear.
     *
     * @param callable $render
     * @return mixed what $render returns
     */
    public static function outgoing( $render )
    {
        self::$outgoing++;
        try
        {
            return $render();
        }
        finally
        {
            self::$outgoing--;
        }
    }

    /**
     * What an outgoing rendering shows for an encrypted collected value.
     *
     * @param int $collectionID
     * @return string|null null: the value itself (MissingKeyFallback=plain)
     */
    public static function outgoingNotice( $collectionID )
    {
        $mode = (string)expEncryption::setting( 'MailSettings', 'MissingKeyFallback', 'notice' );
        if ( $mode === 'plain' )
            return null;
        if ( $mode === 'refuse' )
            return '';
        $url = 'infocollector/view/' . (int)$collectionID;
        try
        {
            eZURI::transformURI( $url, false, 'full' );
        }
        catch ( Throwable $e )
        {
        }
        $text = 'This value is encrypted. Sign in to read it: %url';
        if ( class_exists( 'ezpI18n' ) )
            return ezpI18n::tr( 'kernel/encryption', $text, null, array( '%url' => $url ) );
        return str_replace( '%url', $url, $text );
    }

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
     * Whether Encrypt cannot be turned on for a datatype (UNSUITED_DATATYPES).
     *
     * @param string $dataTypeString
     * @return bool
     * @since 6.0.15
     */
    public static function refusesNewEncryption( $dataTypeString )
    {
        return isset( self::UNSUITED_DATATYPES[(string)$dataTypeString] );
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
        $encrypts = self::isEncrypted( $attribute );
        if ( !$encrypts && !self::isProtected( $attribute ) )
            return;
        $dataType = $attribute->dataType();
        // Encrypt is on and the value is stored encrypted, but the site took the datatype off its list: not decrypted by
        // the way
        if ( !$encrypts && $dataType instanceof eZDataType )
            $encrypts = expEncryption::enabled() && expEncryptionAttributeSettings::isEnabled( (int)$attribute->attribute( 'contentclassattribute_id' ) );
        $settings = self::settings( $attribute );
        $plainForSort = null;
        foreach ( $dataType instanceof eZDataType ? $dataType->encryptedStorageFields( $attribute ) : array() as $field )
        {
            $raw = $attribute->rawAttribute( $field );
            if ( !is_string( $raw ) || expEncryptionEnvelope::looksLike( $raw ) )
                continue;
            // an editor who cannot see the value posted an empty field: the stored value stays. The datatype knows what
            // its empty value is (an XML text without content, an image without a file); where an empty field cannot be
            // told from a new value, the stored one stays in any case. Also while Encrypt is off already
            $stored = $attribute->storedEnvelope( $field );
            if ( $stored !== null && !self::maySee( $attribute, $stored )
                 && ( !empty( self::UNSUITED_DATATYPES[$dataType->isA()] ) || $dataType->isEmptyStoredString( $attribute, $field, $raw ) ) )
            {
                $attribute->setAttribute( $field, $stored );
                continue;
            }
            if ( $raw === '' || !$encrypts )
                continue;
            $attribute->setAttribute( $field, $dataType->encryptStoredString( $attribute, $field, $raw ) );
            if ( $plainForSort === null )
                $plainForSort = $raw;
        }
        // Encrypt was turned off: the sort key of a value still stored encrypted (made by the datatype from the decrypted
        // value) must not keep the value either; a value now stored plain keeps its own
        if ( !$encrypts && !expEncryptionEnvelope::looksLike( $attribute->rawAttribute( 'data_text' ) ) )
            return;
        $sortKey = '';
        if ( $encrypts && $settings['search'] === 'blind' )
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
     * Whether an object attribute holds an encrypted value that the current user may not see (it reads as '').
     *
     * @param eZContentObjectAttribute $attribute
     * @return bool
     * @since 6.0.15
     */
    public static function isHidden( eZContentObjectAttribute $attribute )
    {
        $stored = $attribute->storedEnvelope( 'data_text' );
        return $stored !== null && !self::maySee( $attribute, $stored );
    }

    /**
     * data_text for work of the kernel that has to be done whoever is signed in; never for output.
     *
     * @param eZContentObjectAttribute $attribute
     * @return string
     * @since 6.0.15
     */
    public static function textForKernel( eZContentObjectAttribute $attribute )
    {
        return (string)expEncryptionAccess::asSystem( function () use ( $attribute ) {
            return $attribute->attribute( 'data_text' );
        } );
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

    /**
     * The context of the collected values of a class attribute (form submissions).
     *
     * @param int $classAttributeID
     * @return string
     */
    public static function collectionContext( $classAttributeID )
    {
        return 'ica:' . (int)$classAttributeID;
    }

    /**
     * Whether a collection (form submission) holds a value stored encrypted.
     *
     * @param eZInformationCollection|null $collection
     * @return bool
     */
    public static function collectionHasProtected( $collection )
    {
        if ( !$collection instanceof eZInformationCollection )
            return false;
        foreach ( (array)$collection->informationCollectionAttributes() as $attribute )
        {
            if ( $attribute instanceof eZInformationCollectionAttribute && expEncryptionEnvelope::looksLike( $attribute->rawAttribute( 'data_text' ) ) )
                return true;
        }
        return false;
    }

    /**
     * eZPersistentObject::storeObject() is about to write a collected value (eZInformationCollectionAttribute): the
     * value of a class attribute with "Encrypt" on becomes an envelope of the context ica:<class attribute id>.
     *
     * @param eZInformationCollectionAttribute $attribute
     */
    public static function beforeStoreCollection( eZInformationCollectionAttribute $attribute )
    {
        $classAttributeID = (int)$attribute->rawAttribute( 'contentclass_attribute_id' );
        if ( $classAttributeID <= 0 || !expEncryption::enabled() || !expEncryptionAttributeSettings::isEnabled( $classAttributeID ) )
            return;
        $raw = $attribute->rawAttribute( 'data_text' );
        if ( !is_string( $raw ) || $raw === '' || expEncryptionEnvelope::looksLike( $raw ) )
            return;
        $classAttribute = eZContentClassAttribute::fetch( $classAttributeID );
        $dataType = $classAttribute instanceof eZContentClassAttribute ? $classAttribute->dataType() : null;
        if ( !$dataType instanceof eZDataType || !$dataType->isEncryptionSupported() )
            return;
        $attribute->setAttribute( 'data_text', expEncryption::instance()->encrypt( $raw, array( 'context' => self::collectionContext( $classAttributeID ) ) ) );
    }

    /**
     * A collected value stored encrypted, for the current user: the value with encryption/decrypt on the form's object
     * (or for the request that collected it), else ''.
     *
     * @param eZInformationCollectionAttribute $attribute
     * @param string $stored
     * @return string
     */
    public static function readCollectionField( eZInformationCollectionAttribute $attribute, $stored )
    {
        $encryption = expEncryption::instance();
        $objectID = (int)$attribute->rawAttribute( 'contentobject_id' );
        $context = self::collectionContext( $attribute->rawAttribute( 'contentclass_attribute_id' ) );
        if ( self::$outgoing > 0 )
        {
            $notice = self::outgoingNotice( $attribute->rawAttribute( 'informationcollection_id' ) );
            if ( $notice !== null )
                return $notice;
            return (string)expEncryptionAccess::asSystem( function () use ( $encryption, $stored, $context ) {
                return $encryption->decrypt( $stored, array( 'context' => $context ) );
            } );
        }
        if ( !$encryption->isOwn( $stored ) && !expEncryptionAccess::canDecryptObject( $objectID ) )
        {
            expEncryptionAudit::noteDecrypt( $context, $objectID, true );
            return '';
        }
        $again = $encryption->cached( $stored ) !== null || $encryption->isOwn( $stored );
        $value = $encryption->decrypt( $stored, array( 'context' => $context ) );
        if ( $value === null )
            return '';
        if ( !$again && !expEncryptionAccess::isSystem() )
        {
            expEncryptionAudit::noteDecrypt( $context, $objectID );
            expEncryptionCachePolicy::decryptedShown( expEncryptionAttributeSettings::forClassAttribute( (int)$attribute->rawAttribute( 'contentclass_attribute_id' ) )['cache'] );
        }
        return $value;
    }

    /**
     * Whether the form posted, for an encrypted class attribute, a value encrypted in the browser (exp_encryption.js)
     * that decrypts here: an envelope of the attribute's context (cca:<id> for content, ica:<id> for a form submission)
     * in a field of the attribute (<base>_..._<attribute id>). Its plain value is checked for being empty only; the
     * datatype then stores the envelope as it came.
     *
     * @param string $base
     * @param eZContentObjectAttribute $attribute
     * @param bool $collection
     * @return bool
     */
    public static function acceptsBrowserEnvelope( $base, eZContentObjectAttribute $attribute, $collection )
    {
        $classAttributeID = (int)$attribute->attribute( 'contentclassattribute_id' );
        if ( $classAttributeID <= 0 || empty( $_POST ) || !expEncryptionAttributeSettings::isEnabled( $classAttributeID ) )
            return false;
        $context = $collection ? self::collectionContext( $classAttributeID ) : self::context( $classAttributeID );
        $suffix = '_' . (int)$attribute->attribute( 'id' );
        foreach ( $_POST as $name => $value )
        {
            if ( !is_string( $value ) || strpos( (string)$name, (string)$base . '_' ) !== 0
                 || substr( (string)$name, -strlen( $suffix ) ) !== $suffix || !expEncryptionEnvelope::looksLike( $value ) )
                continue;
            $described = expEncryptionEnvelope::describe( $value );
            if ( $described === null || $described['context'] !== $context )
                return false;
            $plain = expEncryptionAccess::asSystem( function () use ( $value, $context ) {
                return expEncryption::instance()->decrypt( $value, array( 'context' => $context ) );
            } );
            if ( $plain === null || ( trim( $plain ) === '' && $attribute->validateIsRequired() ) )
                return false;
            expEncryptionAudit::record( 'encrypt', array( 'context' => $context, 'driver' => $described['driver'], 'key' => $described['key'],
                                                          'object' => (int)$attribute->attribute( 'contentobject_id' ), 'count' => 1,
                                                          'details' => array( 'via' => 'browser' ) ) );
            return true;
        }
        return false;
    }

    /**
     * What a form needs to encrypt in the browser: the site's key pair for sealed boxes (made on first use) and its
     * public part (exp_encryption_browser_key, exp_encryption.js).
     *
     * @return array driver, key, public_key (base64url), algorithm; empty when there is none
     */
    public static function browserKey()
    {
        try
        {
            $key = expEncryption::instance()->siteKey( expEncryptionKey::KIND_BOX );
        }
        catch ( Throwable $e )
        {
            return array();
        }
        if ( $key === null || $key->publicKey === '' )
            return array();
        return array( 'driver' => $key->driver, 'key' => $key->id, 'algorithm' => expEncryptionSodiumDriver::SEAL,
                      'public_key' => expEncryptionEnvelope::base64UrlEncode( $key->publicKey ) );
    }

    /** Forgets the settings read (tests). */
    public static function reset()
    {
        self::$stringBacked = null;
    }
}

?>
