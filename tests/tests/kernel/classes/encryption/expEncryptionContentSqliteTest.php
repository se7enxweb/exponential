<?php
/**
 * Encrypted content attributes end to end on a SQLite database in memory (no installation): the kernel tables the
 * path needs are created from share/db_schema.dba, the secret store's key file is made under var/tmp/ of this checkout,
 * and everything is removed afterwards. The site's own database is never opened.
 *
 *  EC-01 - An ezstring attribute with "Encrypt" on: the row holds an envelope of the context cca:<id>, never the value,
 *          and no sort key; the first encryption made the site key, whose secret part is only in exp_secret (encrypted
 *          there) and whose row in exp_encryption_key holds no secret
 *  EC-02 - Read back in a new request: the value for a user who may decrypt, '' for one who may not; the page is kept out
 *          of the caches for the first; the audit has the decryption and the refusal, never the value
 *  EC-03 - A user who cannot decrypt stores an empty value: the stored envelope stays; a new value replaces it
 *  EC-04 - The search index and the object name never get the value (mode none); mode blind gives the same token in
 *          the sort key and the metadata for the same value; mode plain gives the value
 *  EC-05 - The re-encryption: plain values of every version are encrypted in place (counted first without --apply), and
 *          decrypted back once Encrypt is off; a second run changes nothing
 *  EC-06 - The class edit's settings: version 1 moves to the defined version when the class attribute is stored; the
 *          change is audited; removing the attribute removes its settings
 *  EC-07 - A datatype that is not string-backed (ezinteger) never encrypts; is_encryptable of the datatypes
 *  EC-08 - A form submission: the collected value of an encrypted class attribute is stored as an envelope of the
 *          context ica:<id>; read back by policy; a mail rendered with outgoing() shows the notice, never the value
 *  EC-09 - Turning Encrypt on in the class edit and storing the class encrypts the values stored before (no expqueue:
 *          at once, up to SyncLimit; above it the audit says what to run); turning it off decrypts them
 *  EC-11 - A value encrypted in the browser to the site's key pair is accepted by the validation when it decrypts for its
 *          context, refused for another context; it is stored as it came
 *  EC-12 - A KMS/HSM ([KeySettings] KmsProvider): the secret store keeps only the wrapped secret part; a new request
 *          unwraps it through the provider
 *  EC-13 - Reading an encrypted attribute as a user who may not decrypt writes nothing, for every string-backed datatype
 *          and for an image, when a site lists ezimage
 *  EC-14 - The same user stores the field as the form shows it (an XML text without content, an image without a file, also
 *          with an alternative text), or makes a new version or a translation: the stored envelope stays; a value typed
 *          in replaces it, and a user who may decrypt can empty it
 *  EC-15 - Encrypt cannot be turned on for a datatype that was not made for it, also when a site lists it: not in the
 *          settings, not by the class edit form, not by a class draft from before; the class edit says so
 *  EC-16 - A class attribute of such a datatype that had Encrypt on before keeps it: the values stay readable, a form saved
 *          by a user who may not see them changes nothing, new values are encrypted, a new key reaches them, the command
 *          encrypts no plain value; turned off, it decrypts, and cannot be turned on again
 *          The class edit view does not store a class that asks for Encrypt and says why; the command says how many plain
 *          values it leaves alone and ends with exit code 1
 *  EC-18 - An object relation list that a user may not see: a saved form keeps the relations of the version, also those of
 *          another translation; with the right they follow the list
 *  EC-19 - A draft of an account stored encrypted is applied and cleared by whoever publishes it
 *  EC-17 - A value still stored encrypted is not lost or decrypted by the way when Encrypt was turned off or the site took
 *          the datatype off its list
 *  EC-10 - rotateSiteKey(): a new active site key, the old one retired, every value encrypted again with the new key
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/datatable/expDataTableTestLoader.php';

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionContentSqliteTest extends PHPUnit\Framework\TestCase
{
    const CLASS_ATTRIBUTE = 501;

    /** @var string */
    private $dir;

    /** @var mixed */
    private $savedGlobal;

    /** @var array|null the signed-in user before the test ([ value ]), null: none */
    private $savedUser;

    /** @var callable|null */
    private $exceptionHandler = null;

    /** @var eZSQLite3DB */
    private $db;

    /** @var bool */
    private $allowed = true;

    protected function setUp(): void
    {
        if ( !function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) || !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The sodium and SQLite3 extensions are needed' );
        $this->exceptionHandler = self::exceptionHandler();
        putenv( 'EXP_SECRET_KEY' );
        putenv( 'EXP_SECRET_KEY_PREVIOUS' );
        $this->dir = expDataTableTestLoader::root() . '/var/tmp/expencryption-content-' . getmypid() . '/keys';
        expSecretKey::setFile( $this->dir . '/exp_secret.key' );
        expSecrets::reset();
        $this->savedGlobal = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        // a user signed in by a test before belongs to another database: code acting as the current user (the visit
        // of eZUser) would write to tables this database does not have, inside a transaction. Start as the anonymous
        // user, as a request without a login does
        $this->savedUser = array_key_exists( 'eZUserGlobalInstance_', $GLOBALS ) ? array( $GLOBALS['eZUserGlobalInstance_'] ) : null;
        unset( $GLOBALS['eZUserGlobalInstance_'] );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => ':memory:',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        eZDB::setInstance( $this->db );
        expKernelTableSchema::reset();
        $schema = expKernelTableSchema::read( expDataTableTestLoader::root() . '/share/db_schema.dba' );
        $messages = array();
        $tables = array( 'exp_secret', 'exp_encryption_key', 'exp_encryption_setting', 'exp_encryption_audit', 'ezcontentobject_attribute',
                         'ezcontentclass_attribute', 'ezinfocollection_attribute',
                         // the current user (anonymous) the audit and the key rows name
                         'ezuser', 'ezuser_setting', 'ezuservisit', 'ezbasket', 'ezcontent_language', 'ezcontentobject', 'ezcontentobject_tree', 'ezcontentclass', 'ezcontentclass_name', 'ezuser_role', 'ezrole',
                         'ezpolicy', 'ezpolicy_limitation', 'ezpolicy_limitation_value', 'ezuser_accountkey',
                         // the links of an XML text, the files of an image
                         'ezurl', 'ezurl_object_link', 'ezimagefile', 'ezcontentobject_name',
                         // the relations of an object relation list, the draft of an account
                         'ezcontentobject_link', 'ezcontentobject_version' );
        $this->assertTrue( expKernelTableSchema::install( $tables, $this->db, $schema, $messages ), implode( '; ', $messages ) );
        $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( 2, 'eng-GB', 'English (United Kingdom)', 0 )" );
        // the languages of this database, set as fetchList() sets them but without writing the language cache file:
        // in a shared tree that file is read by the tests that run next (or at the same time) on their own database
        eZContentLanguage::expireCache( false );
        $GLOBALS['eZContentLanguageList'] = array();
        $GLOBALS['eZContentLanguageMask'] = 1;
        foreach ( eZPersistentObject::fetchObjectList( eZContentLanguage::definition() ) as $language )
        {
            $GLOBALS['eZContentLanguageList'][$language->attribute( 'id' )] = $language;
            $GLOBALS['eZContentLanguageMask'] += $language->attribute( 'id' );
        }
        $this->db->query( "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, placement, is_searchable, can_translate, serialized_name_list )
                           VALUES ( " . self::CLASS_ATTRIBUTE . ", 0, 90, 'secret_note', 'ezstring', 1, 1, 1, 'a:2:{s:6:\"eng-GB\";s:4:\"Note\";s:16:\"always-available\";s:6:\"eng-GB\";}' )" );
        $this->db->query( "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, placement, is_searchable, can_translate, serialized_name_list )
                           VALUES ( 502, 0, 90, 'count', 'ezinteger', 2, 1, 1, 'a:1:{s:6:\"eng-GB\";s:5:\"Count\";}' )" );
        expEncryption::setInstance( null );
        expEncryption::$settingsForTest = null;
        expEncryption::resetRequest();
        expEncryptionContent::reset();
        expEncryptionCachePolicy::$recordOnlyForTest = true;
        $this->allowed = true;
        expEncryptionAccess::$deciderForTest = function ( $objectID ) { return $this->allowed; };
        unset( $GLOBALS['eZContentClassAttributeCache'] );
        $this->assertTrue( expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 0, array( 'enabled' => true, 'search' => 'none' ) ) );
    }

    /** @return callable|null */
    private static function exceptionHandler()
    {
        $handler = set_exception_handler( null );
        restore_exception_handler();
        return $handler;
    }

    protected function tearDown(): void
    {
        for ( $i = 0; $i < 5 && self::exceptionHandler() !== $this->exceptionHandler; $i++ )
            restore_exception_handler();
        expEncryptionAccess::$deciderForTest = null;
        expEncryptionCachePolicy::$recordOnlyForTest = false;
        expEncryption::resetRequest();
        expEncryption::setInstance( null );
        expEncryptionContent::reset();
        // the in-memory language list of this database goes with it
        eZContentLanguage::expireCache( false );
        putenv( 'EXP_SECRET_KEY' );
        expSecretKey::setFile( null );
        expSecrets::reset();
        if ( $this->savedGlobal === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $this->savedGlobal[0];
        if ( $this->savedUser === null )
            unset( $GLOBALS['eZUserGlobalInstance_'] );
        else
            $GLOBALS['eZUserGlobalInstance_'] = $this->savedUser[0];
        expKernelTableSchema::reset();
        unset( $GLOBALS['eZContentClassAttributeCache'] );
        if ( $this->dir && is_dir( $this->dir ) )
        {
            foreach ( scandir( $this->dir ) as $file )
                if ( $file !== '.' && $file !== '..' )
                    unlink( $this->dir . '/' . $file );
            rmdir( $this->dir );
            rmdir( dirname( $this->dir ) );
        }
    }

    /** A new attribute of the encrypted class attribute, stored */
    private function attribute( $value, $objectID = 1001, $version = 1, $classAttributeID = self::CLASS_ATTRIBUTE, $type = 'ezstring', $id = null )
    {
        $attribute = new eZContentObjectAttribute( array( 'id' => $id, 'contentobject_id' => $objectID, 'version' => $version, 'language_code' => 'eng-GB',
                                                          'language_id' => 2, 'contentclassattribute_id' => $classAttributeID, 'data_type_string' => $type,
                                                          'data_text' => '', 'data_int' => null, 'data_float' => 0.0, 'sort_key_string' => '',
                                                          'sort_key_int' => 0, 'attribute_original_id' => 0 ) );
        $attribute->setAttribute( 'data_text', $value );
        $attribute->storeData();
        return $attribute;
    }

    /** The row as stored */
    private function row( $id, $version = 1 )
    {
        $rows = $this->db->arrayQuery( 'SELECT * FROM ezcontentobject_attribute WHERE id = ' . (int)$id . ' AND version = ' . (int)$version );
        return $rows[0];
    }

    /** A new request: nothing decrypted, decided or read is kept */
    private function newRequest()
    {
        expEncryption::resetRequest();
        expEncryptionAudit::flush();
    }

    /** EC-01 */
    public function testStoredEncryptedWithAutomaticSiteKey()
    {
        $attribute = $this->attribute( 'Patient record 4711' );
        $row = $this->row( $attribute->attribute( 'id' ) );
        $this->assertStringStartsWith( '$expenc$1$sodium$xchacha20poly1305$sodium-', $row['data_text'] );
        $this->assertStringContainsString( '$cca:' . self::CLASS_ATTRIBUTE . '$', $row['data_text'] );
        $this->assertStringNotContainsString( 'record 4711', $row['data_text'] );
        $this->assertSame( '', (string)$row['sort_key_string'] );
        $this->assertSame( 'Patient record 4711', $attribute->attribute( 'data_text' ), 'the writer reads its own value back' );

        $keys = $this->db->arrayQuery( 'SELECT * FROM exp_encryption_key' );
        $this->assertCount( 1, $keys );
        $this->assertSame( array( 'sodium', 'secret', 'site', 'active' ), array( $keys[0]['driver'], $keys[0]['kind'], $keys[0]['owner'], $keys[0]['status'] ) );
        $this->assertSame( '', (string)$keys[0]['public_key'] );
        $this->assertSame( 'encryption.key.' . $keys[0]['key_id'], $keys[0]['secret_name'] );
        $secretRows = $this->db->arrayQuery( "SELECT * FROM exp_secret WHERE name = '" . $keys[0]['secret_name'] . "'" );
        $this->assertCount( 1, $secretRows );
        $this->assertSame( 'encryption', $secretRows[0]['scope'] );
        $secret = expEncryption::instance()->keyStore()->get( $keys[0]['key_id'] )->secret();
        $this->assertSame( 32, strlen( $secret ) );
        $dump = json_encode( $this->db->arrayQuery( 'SELECT * FROM exp_secret' ) ) . json_encode( $keys );
        $this->assertStringNotContainsString( base64_encode( $secret ), $dump, 'no secret part in the database in plain text' );
        $this->assertNotNull( expEncryption::backupNotice(), 'the notice to back up the store key' );
        $this->assertSame( 'key.generate', $this->db->arrayQuery( "SELECT operation FROM exp_encryption_audit ORDER BY id" )[0]['operation'] );
    }

    /** EC-02 */
    public function testReadBackByPolicy()
    {
        $id = $this->attribute( 'Visible to some' )->attribute( 'id' );
        $this->newRequest();
        $read = eZContentObjectAttribute::fetch( $id, 1 );
        $this->assertSame( 'Visible to some', $read->attribute( 'data_text' ) );
        $this->assertSame( 'Visible to some', $read->content(), 'the datatype reads through attribute()' );
        $this->assertSame( 'never', expEncryptionCachePolicy::applied() );

        $this->newRequest();
        $this->allowed = false;
        $read = eZContentObjectAttribute::fetch( $id, 1 );
        $this->assertSame( '', $read->attribute( 'data_text' ) );
        $this->assertNull( expEncryptionCachePolicy::applied(), 'nothing decrypted, nothing to keep out' );
        $this->assertTrue( expEncryptionContent::isProtected( $read ) );
        $this->newRequest();
        $audit = $this->db->arrayQuery( "SELECT operation, result, item_count, details, context FROM exp_encryption_audit WHERE operation LIKE 'decrypt%' ORDER BY id" );
        $this->assertSame( array( 'decrypt', 'ok', 1 ), array( $audit[0]['operation'], $audit[0]['result'], (int)$audit[0]['item_count'] ) );
        $this->assertSame( array( 'decrypt.refused', 'refused' ), array( $audit[1]['operation'], $audit[1]['result'] ) );
        $this->assertStringNotContainsString( 'Visible', json_encode( $this->db->arrayQuery( 'SELECT * FROM exp_encryption_audit' ) ) );
    }

    /** EC-03 */
    public function testEmptyPostOfAUserWhoCannotDecryptKeepsTheValue()
    {
        $id = $this->attribute( 'Keep me' )->attribute( 'id' );
        $stored = $this->row( $id )['data_text'];
        $this->newRequest();
        $this->allowed = false;
        $read = eZContentObjectAttribute::fetch( $id, 1 );
        $read->setAttribute( 'data_text', $read->attribute( 'data_text' ) );
        $read->storeData();
        $this->assertSame( $stored, $this->row( $id )['data_text'] );
        $read->setAttribute( 'data_text', 'Overwritten on purpose' );
        $read->storeData();
        $this->assertNotSame( $stored, $this->row( $id )['data_text'] );
        $this->newRequest();
        $this->allowed = true;
        $this->assertSame( 'Overwritten on purpose', eZContentObjectAttribute::fetch( $id, 1 )->attribute( 'data_text' ) );
    }

    /** EC-04 */
    public function testSearchAndName()
    {
        $id = $this->attribute( 'alice@example.com' )->attribute( 'id' );
        $this->newRequest();
        $read = eZContentObjectAttribute::fetch( $id, 1 );
        $this->assertSame( '', $read->metaData() );
        $this->assertSame( '', $read->title() );
        $list = array( $read );
        $this->assertSame( array( array( 'id' => '', 'text' => '' ) ), eZContentObjectAttribute::metaDataArray( $list ) );

        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 0, array( 'enabled' => true, 'search' => 'blind' ) );
        expEncryption::instance()->setHmacRoot( str_repeat( "\x01", 32 ) );
        $a = $this->attribute( 'Alice@Example.com ', 1002 );
        $b = $this->attribute( 'alice@example.com', 1003 );
        $tokenA = $this->row( $a->attribute( 'id' ) )['sort_key_string'];
        $this->assertMatchesRegularExpression( '/^b[0-9a-f]{32}$/', $tokenA );
        $this->assertSame( $tokenA, $this->row( $b->attribute( 'id' ) )['sort_key_string'], 'exact match' );
        $this->newRequest();
        expEncryption::instance()->setHmacRoot( str_repeat( "\x01", 32 ) );
        $this->allowed = false;
        $this->assertSame( $tokenA, eZContentObjectAttribute::fetch( $a->attribute( 'id' ), 1 )->metaData(), 'from the stored token, no decryption' );
        $this->assertSame( $tokenA, expEncryption::instance()->blindIndex( 'alice@example.com', 'cca:' . self::CLASS_ATTRIBUTE ) );

        // exact match without the search engine: the same token in the sort key of the current version
        $this->db->query( "INSERT INTO ezcontentclass ( id, version, identifier, serialized_name_list, is_container ) VALUES ( 90, 0, 'note', 'a:1:{s:6:\"eng-GB\";s:4:\"Note\";}', 0 )" );
        foreach ( array( 1002, 1003 ) as $objectID )
            $this->db->query( "INSERT INTO ezcontentobject ( id, current_version, contentclass_id, section_id, owner_id, status, name ) VALUES ( $objectID, 1, 90, 1, 14, 1, 'x' )" );
        $this->assertSame( array( 1002, 1003 ), expEncryptionSearch::objectIDs( ' ALICE@example.com', self::CLASS_ATTRIBUTE ) );
        $this->assertSame( array(), expEncryptionSearch::objectIDs( 'alice@example.org' ) );
        $this->assertSame( array(), expEncryptionSearch::objectIDs( '' ) );

        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 0, array( 'enabled' => true, 'search' => 'plain' ) );
        $this->newRequest();
        $this->assertSame( 'alice@example.com', eZContentObjectAttribute::fetch( $id, 1 )->metaData(), 'plain: indexed as trusted kernel work' );
    }

    const XML = "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<section xmlns:image=\"http://ez.no/namespaces/ezpublish3/image/\" xmlns:xhtml=\"http://ez.no/namespaces/ezpublish3/xhtml/\" xmlns:custom=\"http://ez.no/namespaces/ezpublish3/custom/\"><paragraph>Patient record 4711</paragraph></section>";
    const EMPTY_XML = "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<section xmlns:image=\"http://ez.no/namespaces/ezpublish3/image/\" xmlns:xhtml=\"http://ez.no/namespaces/ezpublish3/xhtml/\" xmlns:custom=\"http://ez.no/namespaces/ezpublish3/custom/\"/>";
    const IMAGE = '<?xml version="1.0" encoding="utf-8"?><ezimage serial_number="1" is_valid="1" filename="a.png" suffix="png" basename="a" dirpath="var/storage/images/a/1-1-eng-GB" url="var/storage/images/a/1-1-eng-GB/a.png" original_filename="a.png" mime_type="image/png" width="1" height="1" alternative_text="Patient record 4711" alias_key="1" timestamp="1"><original attribute_id="1" attribute_version="1" attribute_language="eng-GB"/></ezimage>';

    public static function encryptedValues()
    {
        return array( 'ezstring' => array( 'ezstring', 'Patient record 4711' ), 'eztext' => array( 'eztext', 'Patient record 4711' ),
                      'ezemail' => array( 'ezemail', 'patient@example.com' ), 'ezisbn' => array( 'ezisbn', '978-0-306-40615-7' ),
                      'ezxmltext' => array( 'ezxmltext', self::XML ), 'ezimage, listed by the site' => array( 'ezimage', self::IMAGE ) );
    }

    /** An encrypted value of a datatype, read by a user who may not decrypt it: array( the attribute, the stored envelope ) */
    private function protectedAttribute( $type, $value )
    {
        expEncryption::$settingsForTest = array( 'ContentSettings' => array( 'StringBackedDatatypes' =>
            array( 'ezstring', 'eztext', 'ezemail', 'ezisbn', 'ezxmltext', 'ezimage' ) ) );
        expEncryptionContent::reset();
        $this->db->query( "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, placement, is_searchable, can_translate, serialized_name_list )
                           VALUES ( 504, 0, 90, 'protected', '$type', 4, 1, 1, 'a:1:{s:6:\"eng-GB\";s:9:\"Protected\";}' )" );
        $this->db->query( "INSERT INTO ezcontentclass ( id, version, identifier, serialized_name_list, is_container ) VALUES ( 90, 0, 'note', 'a:1:{s:6:\"eng-GB\";s:4:\"Note\";}', 0 )" );
        $this->db->query( "INSERT INTO ezcontentobject ( id, current_version, contentclass_id, section_id, owner_id, status, name, language_mask, initial_language_id ) VALUES ( 1005, 1, 90, 1, 14, 1, 'x', 2, 2 )" );
        $this->db->query( "INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, language_id, name ) VALUES ( 1005, 1, 'eng-GB', 'eng-GB', 2, 'x' )" );
        $this->assertTrue( expEncryptionAttributeSettings::store( 504, 0, array( 'enabled' => true, 'search' => 'none' ) ) );
        $id = $this->attribute( $value, 1005, 1, 504, $type )->attribute( 'id' );
        $stored = $this->row( $id )['data_text'];
        $this->assertStringStartsWith( '$expenc$', $stored );
        $this->newRequest();
        $this->allowed = false;
        return array( eZContentObjectAttribute::fetch( $id, 1 ), $stored );
    }

    private function assertKept( $id, $stored, $value, $version = 1 )
    {
        $this->assertSame( $stored, $this->row( $id, $version )['data_text'], 'the stored envelope is untouched' );
        $this->newRequest();
        $this->allowed = true;
        $this->assertSame( $value, eZContentObjectAttribute::fetch( $id, $version )->attribute( 'data_text' ) );
    }

    /** EC-13 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'encryptedValues' )]
    public function testReadingWithoutTheRightWritesNothing( $type, $value )
    {
        list( $attribute, $stored ) = $this->protectedAttribute( $type, $value );
        $id = $attribute->attribute( 'id' );
        foreach ( array( 'content', 'has_content', 'title', 'metaData', 'toString' ) as $read )
        {
            $attribute = eZContentObjectAttribute::fetch( $id, 1 );
            $changes = $this->db->arrayQuery( 'SELECT total_changes() AS c' )[0]['c'];
            $result = method_exists( $attribute, $read ) ? $attribute->$read() : $attribute->attribute( $read );
            if ( $read === 'content' && is_object( $result ) )
            {
                foreach ( $type === 'ezimage' ? array( 'original', 'is_valid', 'alternative_text' ) : array( 'is_empty', 'xml_data' ) as $part )
                    $result->attribute( $part );
            }
            $this->assertStringNotContainsString( '4711', is_scalar( $result ) ? (string)$result : '' );
            $this->assertSame( $stored, $this->row( $id )['data_text'], "$read writes nothing" );
            $this->assertSame( $changes, $this->db->arrayQuery( 'SELECT total_changes() AS c' )[0]['c'], "$read changes no row" );
        }
        $this->assertKept( $id, $stored, $value );
    }

    /** EC-14 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'encryptedValues' )]
    public function testNewVersionAndTranslationKeepTheValue( $type, $value )
    {
        list( $attribute, $stored ) = $this->protectedAttribute( $type, $value );
        $id = $attribute->attribute( 'id' );
        $version = $attribute->cloneContentObjectAttribute( 2, 1 );
        $this->assertSame( $stored, $this->row( $id, 2 )['data_text'], 'the new version' );
        $translation = $version->translateTo( 'eng-GB', false );
        $this->assertNotSame( (int)$id, (int)$translation->attribute( 'id' ) );
        $this->assertSame( $stored, $this->row( $translation->attribute( 'id' ), 2 )['data_text'], 'the translation' );
        $this->assertKept( $id, $stored, $value, 2 );
    }

    /** EC-14: ezxmltext, through its input handler as the edit form posts it */
    public function testEmptyXMLTextOfAUserWhoCannotDecryptKeepsTheValue()
    {
        list( $attribute, $stored ) = $this->protectedAttribute( 'ezxmltext', self::XML );
        $id = $attribute->attribute( 'id' );
        $http = eZHTTPTool::instance();
        $name = 'ContentObjectAttribute_data_text_' . $id;
        $input = new eZSimplifiedXMLInput( $attribute->attribute( 'data_text' ), false, $attribute );
        try
        {
            $http->setPostVariable( $name, (string)$input->inputXML() );
            $this->assertSame( eZInputValidator::STATE_ACCEPTED, $input->validateInput( $http, 'ContentObjectAttribute', $attribute ) );
        }
        finally
        {
            unset( $_POST[$name] );
        }
        $attribute->storeData();
        $this->assertSame( $stored, $this->row( $id )['data_text'], 'the empty text of the form replaces nothing' );
        foreach ( array( '<paragraph/>', '<paragraph> </paragraph>', "<paragraph><line>\xC2\xA0</line></paragraph>" ) as $empty )
        {
            $attribute->setAttribute( 'data_text', str_replace( 'custom/"/>', 'custom/">' . $empty . '</section>', self::EMPTY_XML ) );
            $attribute->storeData();
            $this->assertSame( $stored, $this->row( $id )['data_text'], "$empty replaces nothing" );
        }
        foreach ( array( '<paragraph>New</paragraph>', '<paragraph><embed object_id="1"/></paragraph>', '<paragraph><custom name="x"/></paragraph>' ) as $typed )
        {
            $before = $this->row( $id )['data_text'];
            $attribute->setAttribute( 'data_text', str_replace( 'custom/"/>', 'custom/">' . $typed . '</section>', self::EMPTY_XML ) );
            $attribute->storeData();
            $this->assertNotSame( $before, $this->row( $id )['data_text'], "$typed is a new value" );
            $this->assertStringStartsWith( '$expenc$', $this->row( $id )['data_text'] );
        }
    }

    /** What the online editor posts for a field without text */
    public static function emptyEditorPosts()
    {
        return array( 'nothing' => array( '' ), 'an empty paragraph' => array( '<p></p>' ), 'a line break' => array( '<p><br></p>' ),
                      'the line break of the editor' => array( '<p><br data-mce-bogus="1"></p>' ), 'a space' => array( '<p>&nbsp;</p>' ),
                      'two empty paragraphs' => array( "<p>&nbsp;</p>\n<p><br /></p>" ) );
    }

    /** EC-14: ezxmltext, through the input handler of the online editor (ezoe) */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'emptyEditorPosts' )]
    public function testEmptyPostOfTheOnlineEditorKeepsTheValue( $post )
    {
        $dir = expDataTableTestLoader::root() . '/extension/ezoe/ezxmltext/handlers/input/';
        require_once $dir . 'ezoeinputparser.php';
        require_once $dir . 'ezoexmlinput.php';
        list( $attribute, $stored ) = $this->protectedAttribute( 'ezxmltext', self::XML );
        $id = $attribute->attribute( 'id' );
        $http = eZHTTPTool::instance();
        $name = 'ContentObjectAttribute_data_text_' . $id;
        $shown = eZXMLTextType::rawXMLText( $attribute );
        $input = new eZOEXMLInput( $shown, new eZSimplifiedXMLInput( $shown, false, $attribute ), $attribute );
        $this->assertTrue( (bool)$input->isEditorEnabled(), 'the editor is on, not the plain text field' );
        $this->assertSame( '', $input->inputXML(), 'the editor opens empty' );
        try
        {
            $http->setPostVariable( $name, $post );
            $this->assertSame( eZInputValidator::STATE_ACCEPTED, $input->validateInput( $http, 'ContentObjectAttribute', $attribute ) );
            $attribute->storeData();
            $this->assertSame( $stored, $this->row( $id )['data_text'], 'the empty text of the editor replaces nothing' );

            $http->setPostVariable( $name, '<p>Typed in</p>' );
            $this->assertSame( eZInputValidator::STATE_ACCEPTED, $input->validateInput( $http, 'ContentObjectAttribute', $attribute ) );
            $attribute->storeData();
        }
        finally
        {
            unset( $_POST[$name] );
        }
        $this->newRequest();
        $this->allowed = true;
        $this->assertStringContainsString( '<paragraph>Typed in</paragraph>', eZContentObjectAttribute::fetch( $id, 1 )->attribute( 'data_text' ) );
    }

    /** EC-14 */
    public function testAlternativeTextOfAnImageThatCannotBeSeenKeepsTheImage()
    {
        list( $attribute, $stored ) = $this->protectedAttribute( 'ezimage', self::IMAGE );
        $handler = $attribute->attribute( 'content' );
        $handler->setAttribute( 'alternative_text', 'Another text' );
        $handler->store( $attribute );
        $this->assertKept( $attribute->attribute( 'id' ), $stored, self::IMAGE );
    }

    /** EC-14 */
    public function testAUserWhoMayDecryptCanEmptyTheValue()
    {
        list( $attribute, $stored ) = $this->protectedAttribute( 'ezxmltext', self::XML );
        $this->allowed = true;
        $attribute->setAttribute( 'data_text', self::EMPTY_XML );
        $attribute->storeData();
        $this->assertNotSame( $stored, $this->row( $attribute->attribute( 'id' ) )['data_text'] );
        $this->newRequest();
        $this->assertSame( self::EMPTY_XML, eZContentObjectAttribute::fetch( $attribute->attribute( 'id' ), 1 )->attribute( 'data_text' ) );
    }

    /** The datatypes that were not made for encryption: type, a value, the value of an empty field */
    public static function unsuitedValues()
    {
        $x = '<?xml version="1.0" encoding="utf-8"?>' . "\n";
        $option = function ( $root, $value ) use ( $x ) {
            return $x . "<$root><name>Case 4711</name><options>" . ( $value === '' ? '' : "<option id=\"0\" additional_price=\"\">$value</option>" ) . "</options></$root>\n";
        };
        $matrix = function ( $cell ) use ( $x ) {
            return $x . '<ezmatrix><name/><columns number="1"><column num="0" id="a">A</column></columns><rows number="1"/><c>' . $cell . "</c></ezmatrix>\n";
        };
        return array(
            'ezauthor' => array( 'ezauthor', $x . '<ezauthor><authors><author id="0" name="Case 4711" email="case@example.com"/></authors></ezauthor>' . "\n",
                                 $x . "<ezauthor><authors/></ezauthor>\n" ),
            'ezmatrix' => array( 'ezmatrix', $matrix( 'Case 4711' ), $matrix( '' ) ),
            'ezoption' => array( 'ezoption', $option( 'ezoption', 'Case 4711' ), $option( 'ezoption', '' ) ),
            'ezmultioption' => array( 'ezmultioption', $x . "<ezmultioption option_counter=\"0\"><name>Case 4711</name><multioptions/></ezmultioption>\n",
                                      $x . "<ezmultioption option_counter=\"0\"><name/><multioptions/></ezmultioption>\n" ),
            'ezmultioption2' => array( 'ezmultioption2', $x . "<ezmultioption2 option_counter=\"0\"><name>Case 4711</name><optiongroups/></ezmultioption2>\n",
                                       $x . "<ezmultioption2 option_counter=\"0\"><name/><optiongroups/></ezmultioption2>\n" ),
            'ezrangeoption' => array( 'ezrangeoption', $x . "<ezrangeoption start_value=\"1\" stop_value=\"4711\" step_value=\"1\"><name>Case</name></ezrangeoption>\n",
                                      $x . "<ezrangeoption start_value=\"0\" stop_value=\"0\" step_value=\"0\"><name/></ezrangeoption>\n" ),
            'ezobjectrelationlist' => array( 'ezobjectrelationlist',
                                             $x . "<related-objects><relation-list><relation-item priority=\"1\" contentobject-id=\"4711\"/></relation-list></related-objects>\n",
                                             $x . "<related-objects><relation-list/></related-objects>\n" ),
            'ezprice' => array( 'ezprice', '3,1', ',' ),
            'ezmultiprice' => array( 'ezmultiprice', '3,1', ',' ) );
    }

    /** A class attribute of a datatype, which the site lists; with Encrypt on as a site had it before it was refused */
    private function unsuitedClassAttribute( $type, $enabledBefore )
    {
        $list = array_merge( array( 'ezstring', 'ezuser' ), array_keys( self::unsuitedValues() ) );
        expEncryption::$settingsForTest = array( 'ContentSettings' => array( 'StringBackedDatatypes' => $list ) );
        expEncryptionContent::reset();
        foreach ( array( 0, 1 ) as $version )
            $this->db->query( "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, placement, is_searchable, can_translate, serialized_name_list )
                               VALUES ( 505, $version, 90, 'unsuited', '$type', 5, 1, 1, 'a:1:{s:6:\"eng-GB\";s:8:\"Unsuited\";}' )" );
        if ( $enabledBefore )
            $this->settingsRow( 0, true );
        return eZContentClassAttribute::fetch( 505, true, 1 );
    }

    /** The settings of the class attribute 505 as a kernel before this change wrote them */
    private function settingsRow( $version, $enabled )
    {
        $row = new expEncryptionSetting( array( 'scope' => expEncryptionSetting::SCOPE_CLASS_ATTRIBUTE, 'ref_id' => 505, 'version' => $version ) );
        $row->setAttribute( 'settings', json_encode( array( 'enabled' => $enabled, 'search' => 'none', 'cache' => '' ) ) );
        $row->setAttribute( 'modified', 1 );
        $row->setAttribute( 'modifier_id', 14 );
        $row->store();
        expEncryptionAttributeSettings::reset();
    }

    /** The class edit form posted for the class attribute 505: array( whether it was refused, whether settings were stored ) */
    private function postClassEdit( eZContentClassAttribute $classAttribute, $checked )
    {
        $http = eZHTTPTool::instance();
        try
        {
            $http->setPostVariable( 'ContentAttribute_exp_encrypt_exists', array( 505 => 1 ) );
            if ( $checked )
                $http->setPostVariable( 'ContentAttribute_exp_encrypt_checked', array( 505 => 505 ) );
            $dataType = $classAttribute->dataType();
            return array( $dataType->isClassAttributeEncryptionRefused( $http, $classAttribute ),
                          $dataType->fetchClassAttributeEncryptionHTTPInput( $http, 'ContentClass', $classAttribute ) );
        }
        finally
        {
            unset( $_POST['ContentAttribute_exp_encrypt_exists'], $_POST['ContentAttribute_exp_encrypt_checked'] );
        }
    }

    public static function unsuitedDatatypes()
    {
        $types = array( 'ezuser' => array( 'ezuser' ) );
        foreach ( self::unsuitedValues() as $type => $values )
            $types[$type] = array( $type );
        return $types;
    }

    /** EC-15 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'unsuitedDatatypes' )]
    public function testEncryptCannotBeTurnedOnForAnUnsuitedDatatype( $type )
    {
        $classAttribute = $this->unsuitedClassAttribute( $type, false );
        $dataType = $classAttribute->dataType();
        $this->assertFalse( $dataType->attribute( 'is_encryptable' ), 'no checkbox' );
        $this->assertTrue( $dataType->attribute( 'is_encryption_refused' ), 'the class edit says so' );
        foreach ( array( 0, 1 ) as $version )
        {
            $this->assertFalse( expEncryptionAttributeSettings::store( 505, $version, array( 'enabled' => true ) ), "version $version" );
            $this->assertNull( expEncryptionSetting::fetchFor( 'class_attribute', 505, $version ), "nothing written for version $version" );
        }
        $this->assertSame( array( true, false ), $this->postClassEdit( $classAttribute, true ), 'a form opened before' );
        $this->assertSame( array( false, true ), $this->postClassEdit( $classAttribute, false ), 'without Encrypt the form is fine' );
        $this->settingsRow( 1, true );
        eZContentClassAttribute::fetch( 505, true, 1 )->storeVersioned( 0 );
        $this->assertFalse( expEncryptionAttributeSettings::isEnabled( 505 ), 'a class draft from before' );
        $value = 'plain value';
        $this->assertSame( $value, $this->row( $this->attribute( $value, 1006, 1, 505, $type )->attribute( 'id' ) )['data_text'] );
    }

    /** EC-15 */
    public function testEncryptIsNotRefusedForTheOtherDatatypes()
    {
        foreach ( array( 'ezstring', 'eztext', 'ezemail', 'ezisbn', 'ezxmltext' ) as $type )
        {
            $this->assertTrue( eZDataType::create( $type )->attribute( 'is_encryptable' ), $type );
            $this->assertFalse( eZDataType::create( $type )->attribute( 'is_encryption_refused' ), $type );
        }
        $this->assertFalse( eZDataType::create( 'ezinteger' )->attribute( 'is_encryption_refused' ), 'not offered, as before' );
    }

    /** EC-16 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'unsuitedValues' )]
    public function testUnsuitedDatatypeEncryptedBeforeKeepsItsValue( $type, $value, $empty )
    {
        $classAttribute = $this->unsuitedClassAttribute( $type, true );
        $id = $this->attribute( $value, 1006, 1, 505, $type )->attribute( 'id' );
        $stored = $this->row( $id )['data_text'];
        $this->assertStringStartsWith( '$expenc$', $stored, 'the values of the field are still encrypted' );
        $this->newRequest();
        $this->allowed = false;
        foreach ( array( '', $empty, $value ) as $posted )
        {
            $attribute = eZContentObjectAttribute::fetch( $id, 1 );
            $this->assertSame( '', $attribute->attribute( 'data_text' ) );
            $attribute->setAttribute( 'data_text', $posted );
            $attribute->storeData();
            $this->assertSame( $stored, $this->row( $id )['data_text'], 'the stored envelope is untouched' );
        }
        $this->newRequest();
        $this->allowed = true;
        $attribute = eZContentObjectAttribute::fetch( $id, 1 );
        $this->assertSame( $value, $attribute->attribute( 'data_text' ), 'readable with the right' );
        $attribute->setAttribute( 'data_text', $empty );
        $attribute->storeData();
        $this->assertStringStartsWith( '$expenc$', $this->row( $id )['data_text'] );
        $this->assertNotSame( $stored, $this->row( $id )['data_text'], 'who may see the value can empty it' );

        // the class edit: stored again with Encrypt on, turned off, not on again
        $this->assertSame( array( false, true ), $this->postClassEdit( $classAttribute, true ) );
        $classAttribute->storeVersioned( 0 );
        $this->assertTrue( expEncryptionAttributeSettings::isEnabled( 505 ) );
        $this->assertStringStartsWith( '$expenc$', $this->row( $id )['data_text'] );
        $this->assertSame( array( false, true ), $this->postClassEdit( $classAttribute, false ) );
        $classAttribute->storeVersioned( 0 );
        $this->assertSame( $empty, $this->row( $id )['data_text'], 'decrypted, because Encrypt was turned off' );
        $this->assertSame( array( true, false ), $this->postClassEdit( $classAttribute, true ) );
    }

    /** EC-16: through the edit form of the datatype, as the kernel fetches and stores it */
    public function testAuthorsPostedByAUserWhoCannotDecryptReplaceNothing()
    {
        $this->unsuitedClassAttribute( 'ezauthor', true );
        $id = $this->attribute( self::unsuitedValues()['ezauthor'][1], 1006, 1, 505, 'ezauthor' )->attribute( 'id' );
        $stored = $this->row( $id )['data_text'];
        $this->newRequest();
        $this->allowed = false;
        $http = eZHTTPTool::instance();
        $base = 'ContentObjectAttribute';
        $names = array( $base . '_data_author_id_' . $id => array( '0' ), $base . '_data_author_name_' . $id => array( '' ), $base . '_data_author_email_' . $id => array( '' ) );
        $attribute = eZContentObjectAttribute::fetch( $id, 1 );
        try
        {
            foreach ( $names as $name => $posted )
                $http->setPostVariable( $name, $posted );
            $attribute->fetchInput( $http, $base );
            $attribute->store();
        }
        finally
        {
            foreach ( $names as $name => $posted )
                unset( $_POST[$name] );
        }
        $this->assertSame( $stored, $this->row( $id )['data_text'] );
    }

    /** EC-16 */
    public function testReencryptOfAnUnsuitedDatatype()
    {
        $value = self::unsuitedValues()['ezmatrix'][1];
        $this->unsuitedClassAttribute( 'ezmatrix', false );
        $plain = $this->attribute( $value, 1006, 1, 505, 'ezmatrix' )->attribute( 'id' );
        $this->settingsRow( 0, true );
        $id = $this->attribute( $value, 1007, 1, 505, 'ezmatrix' )->attribute( 'id' );
        $stored = $this->row( $id )['data_text'];
        $this->newRequest();
        foreach ( array( false, true ) as $apply )
        {
            $report = expEncryptionReencrypt::classAttribute( 505, $apply );
            $this->assertSame( array( 'encrypt', 1, 0, 0, 1, 0 ),
                               array( $report['target'], $report['refused'], $report['pending'], $report['changed'], $report['current'], $report['failed'] ) );
        }
        $this->assertSame( $value, $this->row( $plain )['data_text'], 'the command encrypts nothing new' );
        $this->assertSame( $stored, $this->row( $id )['data_text'] );
        expEncryptionReencrypt::rotateSiteKey();
        $this->assertStringStartsWith( '$expenc$', $this->row( $id )['data_text'] );
        $this->assertNotSame( $stored, $this->row( $id )['data_text'], 'encrypted again with the new key' );
        $this->newRequest();
        $this->assertSame( $value, eZContentObjectAttribute::fetch( $id, 1 )->attribute( 'data_text' ) );
    }

    /** EC-17 */
    public function testValueStillEncryptedAfterEncryptWasTurnedOffIsNotLost()
    {
        foreach ( array( array( self::CLASS_ATTRIBUTE, 'ezstring', 'Patient record 4711', '' ),
                         array( 505, 'ezmatrix', self::unsuitedValues()['ezmatrix'][1], self::unsuitedValues()['ezmatrix'][2] ) ) as $case )
        {
            list( $classAttributeID, $type, $value, $empty ) = $case;
            if ( $classAttributeID === 505 )
                $this->unsuitedClassAttribute( $type, true );
            $id = $this->attribute( $value, 1006, 1, $classAttributeID, $type )->attribute( 'id' );
            $stored = $this->row( $id )['data_text'];
            // turned off, with more values than the class edit rewrites at once
            $this->assertTrue( expEncryptionAttributeSettings::store( $classAttributeID, 0, array( 'enabled' => false ) ) );
            $this->newRequest();
            $this->allowed = false;
            $attribute = eZContentObjectAttribute::fetch( $id, 1 );
            $attribute->setAttribute( 'data_text', $empty );
            $attribute->setAttribute( 'sort_key_string', 'something' );
            $attribute->storeData();
            $this->assertSame( $stored, $this->row( $id )['data_text'], $type );
            $this->assertSame( '', (string)$this->row( $id )['sort_key_string'], $type );
            $this->newRequest();
            $this->allowed = true;
            $this->assertSame( 1, expEncryptionReencrypt::classAttribute( $classAttributeID, true )['changed'] );
            $this->assertSame( $value, $this->row( $id )['data_text'], 'the command decrypts it' );
        }
    }

    /** EC-17 */
    public function testDatatypeTakenOffTheListDecryptsNothing()
    {
        $value = self::unsuitedValues()['ezmatrix'][1];
        $empty = self::unsuitedValues()['ezmatrix'][2];
        $this->unsuitedClassAttribute( 'ezmatrix', true );
        $id = $this->attribute( $value, 1006, 1, 505, 'ezmatrix' )->attribute( 'id' );
        $stored = $this->row( $id )['data_text'];
        expEncryption::$settingsForTest = array( 'ContentSettings' => array( 'StringBackedDatatypes' => array( 'ezstring' ) ) );
        expEncryptionContent::reset();
        $this->newRequest();
        $this->allowed = false;
        $attribute = eZContentObjectAttribute::fetch( $id, 1 );
        $attribute->setAttribute( 'data_text', $empty );
        $attribute->storeData();
        $this->assertSame( $stored, $this->row( $id )['data_text'], 'without the right' );
        $this->newRequest();
        $this->allowed = true;
        expEncryptionReencrypt::rotateSiteKey();
        $this->assertStringStartsWith( '$expenc$', $this->row( $id )['data_text'], 'a new key' );
        $this->newRequest();
        $attribute = eZContentObjectAttribute::fetch( $id, 1 );
        $this->assertSame( $value, $attribute->attribute( 'data_text' ) );
        $attribute->setAttribute( 'data_text', $empty );
        $attribute->storeData();
        $this->assertStringStartsWith( '$expenc$', $this->row( $id )['data_text'], 'a new value of who may see it' );
    }

    /** EC-15: kernel/class/edit, the part that reads the posted attributes */
    public function testTheClassEditDoesNotStoreAClassThatAsksForEncrypt()
    {
        $classAttribute = $this->unsuitedClassAttribute( 'ezmatrix', false );
        $view = ( new ReflectionClass( 'Exponential\View\Kernel\ContentClass\Edit' ) )->newInstanceWithoutConstructor();
        $method = new ReflectionMethod( $view, 'fetchAttributeInput' );
        $http = eZHTTPTool::instance();
        $has = true;
        $attributes = array( $classAttribute );
        foreach ( array( false, true ) as $asks )
        {
            $attribute = $dataType = $key = null;
            $datatypeValidation = array();
            $validation = array( 'processed' => false, 'attributes' => array() );
            $canStore = true;
            try
            {
                $http->setPostVariable( 'ContentAttribute_exp_encrypt_exists', array( 505 => 1 ) );
                if ( $asks )
                    $http->setPostVariable( 'ContentAttribute_exp_encrypt_checked', array( 505 => 505 ) );
                $method->invokeArgs( $view, array( &$has, &$attributes, &$attribute, &$dataType, &$http, &$datatypeValidation, &$key, &$validation, &$canStore ) );
            }
            finally
            {
                unset( $_POST['ContentAttribute_exp_encrypt_exists'], $_POST['ContentAttribute_exp_encrypt_checked'] );
            }
            $this->assertSame( !$asks, $canStore );
            $this->assertSame( $asks, $validation['processed'] );
            $this->assertCount( $asks ? 1 : 0, $validation['attributes'] );
        }
        $this->assertSame( array( 'unsuited', 505 ), array( $validation['attributes'][0]['identifier'], (int)$validation['attributes'][0]['id'] ) );
        $this->assertStringContainsString( 'cannot be encrypted', $validation['attributes'][0]['reason']['text'] );
        $this->assertFalse( expEncryptionAttributeSettings::forClassAttribute( 505, 1 )['enabled'] );
    }

    /** EC-16: exp:encryption:reencrypt */
    public function testTheCommandSaysWhatItLeavesAlone()
    {
        $this->unsuitedClassAttribute( 'ezmatrix', false );
        $this->attribute( self::unsuitedValues()['ezmatrix'][1], 1006, 1, 505, 'ezmatrix' );
        $command = new class() extends \Exponential\Command\Kernel\Expencryption {
            public $lines = array( 'output' => array(), 'error' => array() );
            public $codes = array();
            public function __construct() {}
            public function output( $text = false, $addEOL = true ) { $this->lines['output'][] = $text; }
            public function error( $text = false, $addEOL = true ) { $this->lines['error'][] = $text; }
            public function shutdown( $exitCode = false, $exitText = false ) { $this->codes[] = $exitCode; }
            public function rewrite( $id ) { return $this->reencrypt( array( 'class-attribute' => $id, 'apply' => true ) ); }
        };
        $this->assertSame( 0, $command->rewrite( self::CLASS_ATTRIBUTE ) );
        $this->assertSame( array(), $command->lines['error'] );
        $this->settingsRow( 0, true );
        $this->assertSame( 1, $command->rewrite( 505 ) );
        $this->assertSame( array( 0, 1 ), $command->codes );
        $this->assertCount( 1, $command->lines['error'] );
        $this->assertStringStartsWith( '1 plain values are not encrypted: the datatype of class attribute 505 ', $command->lines['error'][0] );
    }

    /** The relations of a version of the object 1006 through the class attribute 505 */
    private function relations()
    {
        $rows = $this->db->arrayQuery( 'SELECT to_contentobject_id FROM ezcontentobject_link WHERE from_contentobject_id = 1006 AND from_contentobject_version = 1
                                        AND contentclassattribute_id = 505 ORDER BY to_contentobject_id' );
        return array_map( 'intval', array_column( $rows, 'to_contentobject_id' ) );
    }

    private function relationList( $ids )
    {
        $items = '';
        foreach ( $ids as $n => $id )
            $items .= '<relation-item priority="' . ( $n + 1 ) . '" contentobject-id="' . $id . '" contentobject-version="1" is-modified="0"/>';
        return '<?xml version="1.0" encoding="utf-8"?>' . "\n<related-objects><relation-list>$items</relation-list></related-objects>\n";
    }

    /** An object 1006 with an encrypted relation list to the given objects, and their relations */
    private function relationListAttribute( $ids )
    {
        $this->unsuitedClassAttribute( 'ezobjectrelationlist', true );
        $this->db->query( "INSERT INTO ezcontentclass ( id, version, identifier, serialized_name_list, is_container ) VALUES ( 90, 0, 'note', 'a:1:{s:6:\"eng-GB\";s:4:\"Note\";}', 0 )" );
        foreach ( array( 1006, 4711, 4712, 4713 ) as $id )
        {
            $this->db->query( "INSERT INTO ezcontentobject ( id, current_version, contentclass_id, section_id, owner_id, status, name, language_mask, initial_language_id ) VALUES ( $id, 1, 90, 1, 14, 1, 'x', 2, 2 )" );
            $this->db->query( "INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, language_id, name ) VALUES ( $id, 1, 'eng-GB', 'eng-GB', 2, 'x' )" );
            $this->db->query( "INSERT INTO ezcontentobject_version ( id, contentobject_id, version, status, creator_id, initial_language_id, language_mask ) VALUES ( $id, $id, 1, 1, 14, 2, 2 )" );
        }
        $attribute = $this->attribute( $this->relationList( $ids ), 1006, 1, 505, 'ezobjectrelationlist' );
        foreach ( $ids as $id )
            eZContentObject::fetch( 1006 )->addContentObjectRelation( $id, 1, 505, eZContentObject::RELATION_ATTRIBUTE );
        $this->assertSame( $ids, $this->relations() );
        $this->newRequest();
        return $attribute->attribute( 'id' );
    }

    /** EC-18 */
    public function testRelationsOfAListThatCannotBeSeenStay()
    {
        $id = $this->relationListAttribute( array( 4711, 4712 ) );
        $stored = $this->row( $id )['data_text'];
        $this->allowed = false;
        foreach ( array( array(), array( 4713 ) ) as $posted )
        {
            $attribute = eZContentObjectAttribute::fetch( $id, 1 );
            $content = $attribute->content();
            $this->assertSame( array(), $content['relation_list'], 'the form shows no relation' );
            foreach ( $posted as $objectID )
                $content['relation_list'][] = $attribute->dataType()->appendObject( $objectID, 1, $attribute );
            $attribute->setContent( $content );
            $attribute->store();
            $this->assertSame( array( 4711, 4712 ), $this->relations(), 'the relations of the version stay' );
            $this->assertSame( $stored, $this->row( $id )['data_text'] );
        }

        $this->newRequest();
        $this->allowed = true;
        $attribute = eZContentObjectAttribute::fetch( $id, 1 );
        $content = $attribute->content();
        $this->assertCount( 2, $content['relation_list'] );
        array_shift( $content['relation_list'] );
        $content['relation_list'][] = $attribute->dataType()->appendObject( 4713, 2, $attribute );
        $attribute->setContent( $content );
        $attribute->store();
        $this->assertSame( array( 4712, 4713 ), $this->relations(), 'with the right they follow the list' );
    }

    /** EC-18: a translation from before Encrypt was turned on, next to an encrypted one */
    public function testRelationsOfAnotherTranslationThatCannotBeSeenStay()
    {
        $id = $this->relationListAttribute( array( 4711 ) );
        $this->db->query( "INSERT INTO ezcontentobject_attribute ( id, contentobject_id, version, language_code, language_id, contentclassattribute_id, data_type_string, data_text, sort_key_string, sort_key_int, attribute_original_id )
                           VALUES ( " . ( $id + 1 ) . ", 1006, 1, 'ger-DE', 4, 505, 'ezobjectrelationlist', '" . $this->db->escapeString( $this->relationList( array( 4712 ) ) ) . "', '', 0, 0 )" );
        $this->allowed = false;
        $attribute = eZContentObjectAttribute::fetch( $id + 1, 1 );
        $this->assertCount( 1, $attribute->content()['relation_list'], 'this one can be seen' );
        $attribute->store();
        $this->assertSame( array( 4711, 4712 ), $this->relations() );
    }

    /** EC-19 */
    public function testADraftOfAnAccountIsAppliedByWhoeverPublishesIt()
    {
        foreach ( array( true, false ) as $n => $allowed )
        {
            $user = 1010 + $n;
            if ( $n === 0 )
                $this->unsuitedClassAttribute( 'ezuser', true );
            $this->db->query( "INSERT INTO ezuser ( contentobject_id, login, email, password_hash, password_hash_type ) VALUES ( $user, 'before$n', 'account$n@example.com', 'x', 2 )" );
            $this->db->query( "INSERT INTO ezuser_setting ( user_id, is_enabled, max_login ) VALUES ( $user, 1, 0 )" );
            $draft = json_encode( array( 'login' => "after$n", 'password_hash' => 'x', 'email' => "account$n@example.com", 'password_hash_type' => 2 ) );
            $this->allowed = true;
            $id = $this->attribute( $draft, $user, 1, 505, 'ezuser' )->attribute( 'id' );
            $this->assertStringStartsWith( '$expenc$', $this->row( $id )['data_text'] );
            $this->newRequest();
            unset( $GLOBALS['eZUserObject_' . $user] );
            $this->allowed = $allowed;
            $attribute = eZContentObjectAttribute::fetch( $id, 1 );
            $this->assertSame( $allowed ? $draft : '', $attribute->attribute( 'data_text' ) );
            $attribute->dataType()->onPublish( $attribute, null, array() );
            $what = $allowed ? 'with the right' : 'without the right';
            $this->assertSame( "after$n", $this->db->arrayQuery( "SELECT login FROM ezuser WHERE contentobject_id = $user" )[0]['login'], $what );
            $this->assertSame( '', (string)$this->row( $id )['data_text'], "$what: the draft is cleared" );
        }
    }

    /** EC-05 */
    public function testReencryptExistingValues()
    {
        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 0, array( 'enabled' => false ) );
        $ids = array();
        foreach ( array( 1, 2, 3 ) as $version )
            $ids[] = $this->attribute( "plain v$version", 1004, $version, self::CLASS_ATTRIBUTE, 'ezstring', $version === 1 ? null : $ids[0] )->attribute( 'id' );
        $this->assertSame( 'plain v2', $this->row( $ids[0], 2 )['data_text'] );
        $this->assertSame( 'plain v2', $this->row( $ids[0], 2 )['sort_key_string'] );

        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 0, array( 'enabled' => true ) );
        $count = expEncryptionReencrypt::classAttribute( self::CLASS_ATTRIBUTE, false );
        $this->assertSame( array( 'encrypt', 3, 3, 0 ), array( $count['target'], $count['total'], $count['pending'], $count['changed'] ) );
        $this->assertSame( 'plain v1', $this->row( $ids[0], 1 )['data_text'], 'a dry run writes nothing' );
        $done = expEncryptionReencrypt::classAttribute( self::CLASS_ATTRIBUTE, true, 2 );
        $this->assertSame( array( 3, 0 ), array( $done['changed'], $done['failed'] ) );
        foreach ( array( 1, 2, 3 ) as $version )
        {
            $row = $this->row( $ids[0], $version );
            $this->assertStringStartsWith( '$expenc$', $row['data_text'] );
            $this->assertSame( '', (string)$row['sort_key_string'], "version $version" );
        }
        $this->assertSame( 3, expEncryptionReencrypt::classAttribute( self::CLASS_ATTRIBUTE, true )['current'], 'a second run changes nothing' );

        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 0, array( 'enabled' => false ) );
        $this->newRequest();
        $back = expEncryptionReencrypt::classAttribute( self::CLASS_ATTRIBUTE, true );
        $this->assertSame( array( 'decrypt', 3 ), array( $back['target'], $back['changed'] ) );
        $this->assertSame( 'plain v3', $this->row( $ids[0], 3 )['data_text'] );
    }

    /** EC-06 */
    public function testClassEditSettingsMoveWithTheClassVersion()
    {
        $this->db->query( "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, placement, serialized_name_list )
                           VALUES ( 503, 1, 90, 'draft_note', 'eztext', 3, 'a:1:{s:6:\"eng-GB\";s:4:\"Note\";}' )" );
        $this->assertTrue( expEncryptionAttributeSettings::store( 503, 1, array( 'enabled' => true, 'search' => 'blind' ) ) );
        $this->assertFalse( expEncryptionAttributeSettings::isEnabled( 503 ), 'only the class being edited has it' );
        $this->assertSame( array( 'enabled' => true, 'search' => 'blind', 'cache' => '' ), expEncryptionAttributeSettings::forClassAttribute( 503, 1 ) );
        $classAttribute = eZContentClassAttribute::fetch( 503, true, 1 );
        $this->assertTrue( $classAttribute->attribute( 'encryption' )['enabled'] );
        $this->assertTrue( $classAttribute->dataType()->attribute( 'is_encryptable' ) );
        expEncryptionAudit::$recordsForTest = array();
        $classAttribute->storeVersioned( 0 );
        $this->assertTrue( expEncryptionAttributeSettings::isEnabled( 503 ) );
        $this->assertNull( expEncryptionSetting::fetchFor( 'class_attribute', 503, 1 ), 'the draft settings moved' );
        $this->assertSame( 'attribute.settings', expEncryptionAudit::$recordsForTest[0]['operation'] ?? '' );
        expEncryptionAudit::$recordsForTest = null;
        $this->assertTrue( expEncryptionAttributeSettings::store( 503, 1, array( 'enabled' => false ) ) );
        expEncryptionAttributeSettings::discardDraft( 90 );
        $this->assertNull( expEncryptionSetting::fetchFor( 'class_attribute', 503, 1 ), 'a discarded class edit leaves no draft settings' );
        $this->assertTrue( expEncryptionAttributeSettings::isEnabled( 503 ), 'the defined ones stay' );
        expEncryptionAttributeSettings::remove( 503 );
        $this->assertFalse( expEncryptionAttributeSettings::isEnabled( 503 ) );
    }

    /** EC-07 */
    public function testNotStringBackedNeverEncrypts()
    {
        expEncryptionAttributeSettings::store( 502, 0, array( 'enabled' => true ) );
        $attribute = $this->attribute( 'not a string type', 1005, 1, 502, 'ezinteger' );
        $this->assertSame( 'not a string type', $this->row( $attribute->attribute( 'id' ) )['data_text'] );
        $this->assertFalse( eZDataType::create( 'ezinteger' )->attribute( 'is_encryptable' ) );
        foreach ( array( 'ezstring', 'eztext', 'ezemail', 'ezisbn', 'ezxmltext' ) as $type )
            $this->assertTrue( eZDataType::create( $type )->isEncryptionSupported(), $type );
        $this->assertContains( 'is_encryptable', eZDataType::create( 'ezstring' )->attributes() );
    }

    /** EC-08 */
    public function testFormSubmission()
    {
        $collected = new eZInformationCollectionAttribute( array( 'informationcollection_id' => 77, 'contentclass_attribute_id' => self::CLASS_ATTRIBUTE,
                                                                  'contentobject_attribute_id' => 0, 'contentobject_id' => 1010, 'data_text' => 'Telefon 0151 2345',
                                                                  'data_int' => 0, 'data_float' => 0 ) );
        $collected->store();
        $rows = $this->db->arrayQuery( 'SELECT data_text FROM ezinfocollection_attribute WHERE informationcollection_id = 77' );
        $this->assertStringStartsWith( '$expenc$1$sodium$xchacha20poly1305$', $rows[0]['data_text'] );
        $this->assertStringContainsString( '$ica:' . self::CLASS_ATTRIBUTE . '$', $rows[0]['data_text'] );
        $this->assertStringNotContainsString( '0151 2345', $rows[0]['data_text'] );
        $mail = expEncryptionContent::outgoing( function () use ( $collected ) { return $collected->attribute( 'data_text' ); } );
        $this->assertStringContainsString( 'infocollector/view/77', $mail );
        $this->assertStringNotContainsString( '0151 2345', $mail, 'the request that collected it does not mail it in clear' );
        $this->newRequest();
        $read = eZPersistentObject::fetchObject( eZInformationCollectionAttribute::definition(), null, array( 'informationcollection_id' => 77 ) );
        $this->assertSame( 'Telefon 0151 2345', $read->attribute( 'data_text' ) );
        $this->newRequest();
        $this->allowed = false;
        $read = eZPersistentObject::fetchObject( eZInformationCollectionAttribute::definition(), null, array( 'informationcollection_id' => 77 ) );
        $this->assertSame( '', $read->attribute( 'data_text' ) );
    }

    /** EC-09 */
    public function testStoringTheClassRewritesTheStoredValues()
    {
        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 0, array( 'enabled' => false ) );
        $id = $this->attribute( 'stored before' )->attribute( 'id' );
        $this->assertSame( 'stored before', $this->row( $id )['data_text'] );
        $classAttribute = eZContentClassAttribute::fetch( self::CLASS_ATTRIBUTE );
        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 1, array( 'enabled' => true ) );
        $classAttribute->storeVersioned( 0 );
        $this->assertStringStartsWith( '$expenc$', $this->row( $id )['data_text'], 'encrypted when the class was stored' );
        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 1, array( 'enabled' => false ) );
        $classAttribute->storeVersioned( 0 );
        $this->assertSame( 'stored before', $this->row( $id )['data_text'], 'decrypted when Encrypt was turned off' );

        expEncryption::$settingsForTest = array( 'PerformanceSettings' => array( 'SyncLimit' => 0 ) );
        expEncryptionAudit::$recordsForTest = array();
        expEncryptionAttributeSettings::store( self::CLASS_ATTRIBUTE, 1, array( 'enabled' => true ) );
        $classAttribute->storeVersioned( 0 );
        $this->assertSame( 'stored before', $this->row( $id )['data_text'], 'too many for a request: left for the command' );
        $pending = array_values( array_filter( expEncryptionAudit::$recordsForTest, function ( $r ) { return $r['result'] === 'pending'; } ) );
        $this->assertCount( 1, $pending );
        $this->assertStringContainsString( 'exp:encryption:reencrypt --class-attribute=' . self::CLASS_ATTRIBUTE . ' --apply', $pending[0]['details'] );
        expEncryptionAudit::$recordsForTest = null;
        expEncryption::$settingsForTest = null;
    }

    /** EC-10 */
    public function testKeyRotation()
    {
        $id = $this->attribute( 'rotate me' )->attribute( 'id' );
        $oldKey = expEncryptionEnvelope::describe( $this->row( $id )['data_text'] )['key'];
        $this->newRequest();
        $result = expEncryptionReencrypt::rotateSiteKey();
        $this->assertSame( array( $oldKey ), $result['retired'] );
        $this->assertNotSame( $oldKey, $result['key']['id'] );
        $this->assertSame( 1, $result['attributes'][self::CLASS_ATTRIBUTE]['report']['changed'] );
        $stored = $this->row( $id )['data_text'];
        $this->assertSame( $result['key']['id'], expEncryptionEnvelope::describe( $stored )['key'] );
        $this->assertSame( 'retired', expEncryption::instance()->keyStore()->get( $oldKey )->status );
        $this->newRequest();
        $this->assertSame( 'rotate me', eZContentObjectAttribute::fetch( $id, 1 )->attribute( 'data_text' ) );
    }

    /** EC-11 */
    public function testBrowserEnvelopeIsAccepted()
    {
        $attribute = $this->attribute( '' );
        $id = (int)$attribute->attribute( 'id' );
        $key = expEncryptionContent::browserKey();
        $this->assertSame( 'sealedbox-x25519', $key['algorithm'] );
        $public = new expEncryptionKey( array( 'id' => $key['key'], 'driver' => 'sodium', 'kind' => 'public',
                                               'public_key' => expEncryptionEnvelope::base64UrlDecode( $key['public_key'] ) ) );
        $sealed = expEncryption::instance()->encrypt( 'typed in the browser', array( 'key' => $public, 'purpose' => 'seal', 'context' => 'cca:' . self::CLASS_ATTRIBUTE ) );
        $this->newRequest();
        $_POST = array( 'ContentObjectAttribute_ezstring_data_text_' . $id => $sealed );
        try
        {
            $this->assertTrue( expEncryptionContent::acceptsBrowserEnvelope( 'ContentObjectAttribute', $attribute, false ) );
            $this->assertFalse( expEncryptionContent::acceptsBrowserEnvelope( 'ContentObjectAttribute', $attribute, true ), 'a form submission has another context' );
            $_POST = array( 'ContentObjectAttribute_ezstring_data_text_' . ( $id + 1 ) => $sealed );
            $this->assertFalse( expEncryptionContent::acceptsBrowserEnvelope( 'ContentObjectAttribute', $attribute, false ), 'not a field of this attribute' );
        }
        finally
        {
            $_POST = array();
        }
        $attribute->setAttribute( 'data_text', $sealed );
        $attribute->storeData();
        $this->assertSame( $sealed, $this->row( $id )['data_text'], 'stored as it came' );
        $this->newRequest();
        $this->assertSame( 'typed in the browser', eZContentObjectAttribute::fetch( $id, 1 )->attribute( 'data_text' ) );
    }

    /** EC-12 */
    public function testKmsWrapsSecretParts()
    {
        $cat = expEncryptionProcess::onPath( 'cat' );
        if ( $cat === '' )
            $this->markTestSkipped( 'cat is not installed' );
        // a stand-in service: "wrapping" hands the base64 back as it is
        expEncryptionKmsCommandProvider::$commandsForTest = array( 'wrap' => array( $cat ), 'unwrap' => array( $cat ) );
        expEncryptionKeyStore::setKms( new expEncryptionKmsCommandProvider() );
        try
        {
            $key = expEncryption::instance()->generateKey( 'sodium', 'secret', array( 'label' => 'kms' ) );
            $stored = $this->db->arrayQuery( "SELECT name FROM exp_secret WHERE name = 'encryption.key." . $key->id . "'" );
            $this->assertCount( 1, $stored );
            $this->assertStringStartsWith( 'kms:command:', expSecrets::get( 'encryption.key.' . $key->id ) );
            $this->newRequest();
            expSecrets::reset();
            $this->assertSame( 32, strlen( (string)expEncryption::instance()->keyStore()->get( $key->id )->secret() ) );
        }
        finally
        {
            expEncryptionKmsCommandProvider::$commandsForTest = null;
            expEncryptionKeyStore::setKms( null );
        }
    }
}

?>
