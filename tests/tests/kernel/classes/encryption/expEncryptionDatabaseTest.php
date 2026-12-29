<?php
/**
 * Encrypted content attributes on the database of the run: the kernel schema of its engine (kernel/sql/<engine>, with
 * the tables of the encryption system) and the clean data, through tests/runtests.php --dsn (the database legs of CI:
 * MySQL, MariaDB, PostgreSQL and the engines of the wire protocols) or a throwaway database; skipped without one.
 *
 *  ED-01 - The three tables of the encryption system exist in the schema of the engine
 *  ED-02 - The name attribute of the folder class with Encrypt on: the stored row is an envelope of its context, read
 *          back decrypted in a new request, with an empty sort key; exact match by the blind index
 *  ED-03 - The audit rows and the key rows of the run hold no value and no secret part
 *  ED-04 - A matrix field with Encrypt on from before it was refused for its datatype: Encrypt cannot be turned on for it
 *          anew, its stored value stays for a user who may not see it, and stays readable
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionDatabaseTest extends ezpDatabaseTestCase
{
    /** @var string */
    private $keyDir;

    protected function setUp(): void
    {
        if ( !function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) )
            $this->markTestSkipped( 'The sodium extension is not loaded' );
        parent::setUp();
        putenv( 'EXP_SECRET_KEY' );
        $this->keyDir = dirname( __DIR__, 5 ) . '/var/tmp/expencryption-db-' . getmypid();
        expSecretKey::setFile( $this->keyDir . '/exp_secret.key' );
        expSecrets::reset();
        expKernelTableSchema::reset();
        expEncryption::setInstance( null );
        expEncryption::$settingsForTest = null;
        expEncryption::resetRequest();
        expEncryptionCachePolicy::$recordOnlyForTest = true;
        expEncryptionAccess::$deciderForTest = function () { return true; };
        // no install here: the tables come from the engine's kernel schema file, which is what ED-01 checks
    }

    protected function tearDown(): void
    {
        expEncryptionAccess::$deciderForTest = null;
        expEncryptionCachePolicy::$recordOnlyForTest = false;
        expEncryption::resetRequest();
        expEncryption::setInstance( null );
        expSecretKey::setFile( null );
        expSecrets::reset();
        foreach ( (array)glob( $this->keyDir . '/{,.}[!.]*', GLOB_BRACE ) as $file )
            @unlink( $file );
        @rmdir( $this->keyDir );
        parent::tearDown();
    }

    /** The name attribute of the folder class (clean data) */
    private function folderName()
    {
        $class = eZContentClass::fetchByIdentifier( 'folder' );
        if ( !$class instanceof eZContentClass )
            $this->markTestSkipped( 'The clean data has no folder class' );
        foreach ( $class->fetchAttributes() as $attribute )
            if ( $attribute->attribute( 'identifier' ) === 'name' )
                return $attribute;
        $this->markTestSkipped( 'The folder class has no name attribute' );
    }

    /** ED-01 */
    public function testTablesExist()
    {
        foreach ( array( 'exp_secret', 'exp_encryption_key', 'exp_encryption_setting', 'exp_encryption_audit' ) as $table )
            $this->assertTrue( expKernelTableSchema::exists( $table, null, true ), $table );
    }

    /** ED-02, ED-03 */
    public function testEncryptedAttributeRoundTrip()
    {
        $classAttribute = $this->folderName();
        $id = (int)$classAttribute->attribute( 'id' );
        $this->assertTrue( expEncryptionAttributeSettings::store( $id, 0, array( 'enabled' => true, 'search' => 'blind' ) ) );
        $attribute = new eZContentObjectAttribute( array( 'id' => null, 'contentobject_id' => 990001, 'version' => 1, 'language_code' => 'eng-GB',
                                                          'language_id' => 2, 'contentclassattribute_id' => $id, 'data_type_string' => 'ezstring',
                                                          'data_text' => '', 'data_int' => null, 'data_float' => 0.0, 'sort_key_string' => '',
                                                          'sort_key_int' => 0, 'attribute_original_id' => 0 ) );
        $attribute->setAttribute( 'data_text', 'Kundenakte 4711 äöü' );
        $attribute->storeData();
        $rows = eZDB::instance()->arrayQuery( 'SELECT data_text, sort_key_string FROM ezcontentobject_attribute WHERE id = ' . (int)$attribute->attribute( 'id' ) . ' AND version = 1' );
        $this->assertCount( 1, $rows );
        $this->assertStringStartsWith( '$expenc$1$sodium$xchacha20poly1305$', $rows[0]['data_text'] );
        $this->assertStringContainsString( '$cca:' . $id . '$', $rows[0]['data_text'] );
        $this->assertStringNotContainsString( 'akte 4711', $rows[0]['data_text'] . $rows[0]['sort_key_string'] );
        $this->assertMatchesRegularExpression( '/^b[0-9a-f]{32}$/', (string)$rows[0]['sort_key_string'] );

        expEncryption::resetRequest();
        expEncryption::setInstance( null );
        $read = eZContentObjectAttribute::fetch( (int)$attribute->attribute( 'id' ), 1 );
        $this->assertSame( 'Kundenakte 4711 äöü', $read->attribute( 'data_text' ) );
        $this->assertSame( (string)$rows[0]['sort_key_string'], expEncryption::instance()->blindIndex( 'kundenakte 4711 ÄÖÜ', 'cca:' . $id ) );

        expEncryptionAudit::flush();
        $all = json_encode( eZDB::instance()->arrayQuery( 'SELECT * FROM exp_encryption_audit' ) ) . json_encode( eZDB::instance()->arrayQuery( 'SELECT * FROM exp_encryption_key' ) );
        $this->assertStringNotContainsString( 'akte 4711', $all );
        $key = expEncryption::instance()->keyStore()->get( expEncryptionEnvelope::describe( $rows[0]['data_text'] )['key'] );
        $this->assertStringNotContainsString( base64_encode( (string)$key->secret() ), $all );
    }

    /** ED-04 */
    public function testDatatypeNotMadeForEncryption()
    {
        $id = (int)$this->folderName()->attribute( 'id' );
        $db = eZDB::instance();
        $db->query( "UPDATE ezcontentclass_attribute SET data_type_string = 'ezmatrix' WHERE id = $id" );
        unset( $GLOBALS['eZContentClassAttributeCache'] );
        expEncryption::$settingsForTest = array( 'ContentSettings' => array( 'StringBackedDatatypes' => array( 'ezstring', 'ezmatrix' ) ) );
        expEncryptionContent::reset();
        try
        {
            $this->assertFalse( expEncryptionAttributeSettings::store( $id, 0, array( 'enabled' => true ) ) );
            $this->assertFalse( expEncryptionAttributeSettings::isEnabled( $id ) );
            $row = new expEncryptionSetting( array( 'scope' => expEncryptionSetting::SCOPE_CLASS_ATTRIBUTE, 'ref_id' => $id, 'version' => 0 ) );
            $row->setAttribute( 'settings', json_encode( array( 'enabled' => true, 'search' => 'none', 'cache' => '' ) ) );
            $row->setAttribute( 'modified', 1 );
            $row->setAttribute( 'modifier_id', 14 );
            $row->store();
            expEncryptionAttributeSettings::reset();
            $value = '<?xml version="1.0" encoding="utf-8"?>' . "\n<ezmatrix><name>Akte 4711 äöü</name></ezmatrix>\n";
            $attribute = new eZContentObjectAttribute( array( 'id' => null, 'contentobject_id' => 990002, 'version' => 1, 'language_code' => 'eng-GB',
                                                              'language_id' => 2, 'contentclassattribute_id' => $id, 'data_type_string' => 'ezmatrix',
                                                              'data_text' => '', 'data_int' => null, 'data_float' => 0.0, 'sort_key_string' => '',
                                                              'sort_key_int' => 0, 'attribute_original_id' => 0 ) );
            $attribute->setAttribute( 'data_text', $value );
            $attribute->storeData();
            $attributeID = (int)$attribute->attribute( 'id' );
            $query = "SELECT data_text FROM ezcontentobject_attribute WHERE id = $attributeID AND version = 1";
            $stored = $db->arrayQuery( $query )[0]['data_text'];
            $this->assertStringStartsWith( '$expenc$', $stored );
            expEncryption::resetRequest();
            expEncryptionAccess::$deciderForTest = function () { return false; };
            $read = eZContentObjectAttribute::fetch( $attributeID, 1 );
            $this->assertSame( '', $read->attribute( 'data_text' ) );
            $read->setAttribute( 'data_text', '<?xml version="1.0" encoding="utf-8"?>' . "\n<ezmatrix><name/></ezmatrix>\n" );
            $read->storeData();
            $this->assertSame( $stored, $db->arrayQuery( $query )[0]['data_text'] );
            expEncryption::resetRequest();
            expEncryptionAccess::$deciderForTest = function () { return true; };
            $this->assertSame( $value, eZContentObjectAttribute::fetch( $attributeID, 1 )->attribute( 'data_text' ) );
        }
        finally
        {
            expEncryption::$settingsForTest = null;
            expEncryptionContent::reset();
            unset( $GLOBALS['eZContentClassAttributeCache'] );
        }
    }
}

?>
