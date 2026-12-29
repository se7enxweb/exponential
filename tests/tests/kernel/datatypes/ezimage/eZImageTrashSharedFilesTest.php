<?php
/**
 * Versions that name the same image file stay together when their object goes to the trash and comes back.
 *
 * A new version names the image file of the version before it. The file was moved to the trash for the first
 * version only: the others kept the old address, and after a restore the current version had no image.
 *
 * These tests run on the content of an installed site, or with a database per test on the server of a DSN
 * (expImageSiteTestCase). Each test makes a folder of its own and removes it with everything in it.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/datatypes/ezimage/eZImageTrashSharedFilesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expImageSiteTestCase.php';

class eZImageTrashSharedFilesTest extends expImageSiteTestCase
{
    const IMAGE_FILE_PATH = 'tests/tests/kernel/datatypes/ezimage/ezimagetype_regression_issue14983.png';

    /** @var int the test's own folder node */
    protected $folderNodeID = 0;

    /** @var int rows of ezimagefile before the test */
    protected $rowsBefore = 0;

    /** @var string[] files the test made itself */
    protected $ownFiles = array();

    public function setUp(): void
    {
        parent::setUp();
        $folder = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'MediaRootNode' ),
            'class_identifier' => 'folder',
            'attributes' => array( 'name' => 'eZImageTrashSharedFilesTest ' . uniqid() ) ) );
        $this->assertInstanceOf( 'eZContentObject', $folder, 'test folder created' );
        $this->folderNodeID = (int)$folder->attribute( 'main_node_id' );
        $this->ownFiles = array();
        $this->rowsBefore = $this->countRows();
    }

    protected function countRows()
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS c FROM ezimagefile' );
        return (int)$rows[0]['c'];
    }

    public function tearDown(): void
    {
        foreach ( $this->ownFiles as $path )
        {
            $file = eZClusterFileHandler::instance( $path );
            if ( $file->exists() )
                $file->delete();
        }
        if ( $this->folderNodeID && eZContentObjectTreeNode::fetch( $this->folderNodeID ) )
        {
            eZContentOperationCollection::deleteObject( array( $this->folderNodeID ), false );
            eZContentObject::clearCache();
        }
        $rowsAfter = $this->folderNodeID ? $this->countRows() : $this->rowsBefore;
        parent::tearDown();
        $this->assertSame( $this->rowsBefore, $rowsAfter, 'no ezimagefile row of the test is left' );
    }

    /**
     * Who the image XML of a later version names as the owner of the shared file: the first version (the classic
     * administration) or every version itself (Exponential Platform).
     */
    public static function owners()
    {
        return array(
            'two versions, the first owns the file' => array( 2, false ),
            'two versions, each named as owner' => array( 2, true ),
            'three versions, the first owns the file' => array( 3, false ),
            'three versions, each named as owner' => array( 3, true ),
        );
    }

    /**
     * @dataProvider owners
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('owners')]
    public function testSharedFileFollowsIntoTheTrashAndBack( $versions, $eachOwns )
    {
        $object = $this->createImage( 'Shared', $versions );
        $this->generateAlias( $object, 'medium' );
        if ( $eachOwns )
            $this->nameEachVersionAsOwner( $object );
        $before = $this->images( $object );
        $this->assertCount( $versions, $before );
        $this->assertCount( 1, array_unique( array_column( $before, 'url' ) ), 'all versions name one file' );
        $hash = $this->hash( $before[1]['url'] );

        $object = $this->trash( $object );
        $trashed = $this->images( $object );
        foreach ( $trashed as $version => $image )
        {
            $this->assertStringContainsString( '/trashed/', $image['url'], "version $version names the file in the trash" );
            $this->assertSame( $hash, $this->hash( $image['url'] ), "version $version still has its image" );
        }
        $this->assertCount( 1, array_unique( array_column( $trashed, 'url' ) ), 'still one file' );
        $this->assertAliasesExist( $trashed );
        $this->assertGone( $before );
        $this->assertRowsMatch( $object );

        $object = $this->restore( $object );
        $restored = $this->images( $object );
        foreach ( $restored as $version => $image )
        {
            $this->assertStringNotContainsString( '/trashed', $image['url'], "version $version has left the trash" );
            $this->assertSame( $hash, $this->hash( $image['url'] ), "version $version has its image again" );
        }
        $this->assertCount( 1, array_unique( array_column( $restored, 'url' ) ), 'still one file' );
        $this->assertAliasesExist( $restored );
        $this->assertGone( $trashed );
        $this->assertRowsMatch( $object );
        // a resized image of the current version can be shown again
        $this->generateAlias( $object, 'medium' );
        $this->generateAlias( $object, 'small' );
    }

    /**
     * Publishing a version that names itself as the owner moves the file into the directory of that version. The
     * other versions keep the image.
     */
    public function testPublishingMovesTheFileForAllVersions()
    {
        $object = $this->createImage( 'Published', 2 );
        $this->nameEachVersionAsOwner( $object );
        $before = $this->images( $object );
        $hash = $this->hash( $before[1]['url'] );
        $object = $this->refetch( $object );
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $object->attribute( 'id' ), 'version' => 2 ) );
        $after = $this->images( $object );
        $this->assertNotSame( $before[2]['url'], $after[2]['url'], 'the file has moved' );
        foreach ( $after as $version => $image )
            $this->assertSame( $hash, $this->hash( $image['url'] ), "version $version still has its image" );
        $this->assertRowsMatch( $object );
    }

    /**
     * A translation has an attribute id, and a row in ezimagefile, of its own, and names the same file. Whichever is
     * removed after the trash, the file stays for the other, also when a row was missing before.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'translationCases' )]
    public function testTranslationsSharingAFileStayTogether( $removeMain, $withRow )
    {
        $object = $this->createImage( 'Translated', 2 );
        $main = $object->attribute( 'initial_language_code' );
        $other = $main === 'fre-FR' ? 'ger-DE' : 'fre-FR';
        $language = eZContentLanguage::fetchByLocale( $other );
        $isNew = !$language;
        if ( $isNew )
            $language = eZContentLanguage::addLanguage( $other );
        $this->assertInstanceOf( 'eZContentLanguage', $language );
        eZContentLanguage::setPrioritizedLanguages( array( $main, $other ) );
        try
        {
            $version = $object->createNewVersionIn( $other, $main );
            $version->setAttribute( 'status', eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
            $version->store();
            eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $object->attribute( 'id' ), 'version' => $version->attribute( 'version' ) ) );
            $object = $this->refetch( $object );
            $rows = $this->attributeRows( $object );
            $this->assertCount( 2, array_unique( array_column( $rows, 'id' ) ), 'an attribute id per translation' );
            $hash = $this->hash( $this->url( $rows[0] ) );
            $this->assertNotFalse( $hash );
            $this->assertCount( 1, array_unique( array_map( array( $this, 'url' ), $rows ) ), 'all of them name one file' );
            $this->assertTranslationsComplete( $object, $hash, 'published' );
            if ( !$withRow )
                eZImageFile::removeForContentObjectAttribute( max( array_column( $rows, 'id' ) ) );

            $object = $this->trash( $object );
            $this->assertTranslationsComplete( $object, $hash, 'trashed' );
            $object = $this->restore( $object );
            $this->assertTranslationsComplete( $object, $hash, 'restored' );

            // what is left still names the file, in every version
            foreach ( $object->versions() as $version )
                $version->removeTranslation( $removeMain ? $main : $other );
            $object = $this->refetch( $object );
            $this->assertCount( 1, array_unique( array_column( $this->attributeRows( $object ), 'id' ) ), 'one is gone' );
            $this->assertTranslationsComplete( $object, $hash, 'one removed' );
        }
        finally
        {
            eZContentLanguage::clearPrioritizedLanguages();
        }
        if ( $isNew )
        {
            $object->purge();
            $language->removeThis();
        }
    }

    public static function translationCases()
    {
        return array( 'the translation is removed' => array( false, true ), 'the main language is removed' => array( true, true ),
                      'the main language is removed, the translation had no row' => array( true, false ) );
    }

    /** Every version of every translation names an existing file, and ezimagefile names it for its attribute id */
    protected function assertTranslationsComplete( eZContentObject $object, $hash, $when )
    {
        foreach ( $this->attributeRows( $object ) as $row )
        {
            $what = "$when: attribute {$row['id']} ({$row['language_code']}), version {$row['version']}";
            $this->assertSame( $hash, $this->hash( $this->url( $row ) ), "$what has its image" );
            $this->assertContains( $this->url( $row ), eZImageFile::fetchForContentObjectAttribute( $row['id'] ), "$what has its row" );
        }
        foreach ( array_unique( array_column( $this->attributeRows( $object ), 'id' ) ) as $id )
            foreach ( eZImageFile::fetchForContentObjectAttribute( $id ) as $path )
                $this->assertNotFalse( $this->hash( $path ), "$when: the row of attribute $id names an existing file: $path" );
    }

    /** @return array[] id, version, language_code, data_text of every stored image attribute */
    protected function attributeRows( eZContentObject $object )
    {
        return eZDB::instance()->arrayQuery( 'SELECT id, version, language_code, data_text FROM ezcontentobject_attribute WHERE contentobject_id = '
            . (int)$object->attribute( 'id' ) . " AND data_type_string = 'ezimage' ORDER BY id, version" );
    }

    protected function url( array $row )
    {
        $doc = simplexml_load_string( $row['data_text'] );
        return (string)$doc['url'];
    }

    /**
     * The file at the computed address in the trash belongs to another object: it is not taken.
     */
    public function testRestoreNeverTakesTheFileOfAnotherObject()
    {
        $object = $this->createImage( 'Mine', 1 );
        $stranger = $this->createImage( 'Stranger', 1 );
        $before = $this->images( $object );
        $xml = $this->xml( $object );
        $object = $this->trash( $object );
        $trashed = $this->images( $object );
        // the state before the trash in the XML, and the file in the trash belongs to the other object
        $this->setXML( $object, 1, $xml[1] );
        eZImageFile::removeFilepath( $this->attributeID( $object ), $trashed[1]['url'] );
        eZImageFile::appendFilepath( $this->attributeID( $stranger ), $trashed[1]['url'], true );
        $hash = $this->hash( $trashed[1]['url'] );

        $object = $this->restore( $object );
        $restored = $this->images( $object );
        $this->assertFalse( $this->hash( $restored[1]['url'] ), 'the picture of the other object is not shown' );
        $this->assertSame( $hash, $this->hash( $trashed[1]['url'] ), 'the file of the other object stays' );
        $this->assertContains( $trashed[1]['url'], $this->rows( $stranger ) );

        eZImageFile::removeFilepath( $this->attributeID( $stranger ), $trashed[1]['url'] );
        eZClusterFileHandler::instance( $trashed[1]['url'] )->delete();
        $this->assertNotSame( $before, $trashed );
    }

    /**
     * Content restored by an earlier release: the current version names an address without a file, an older one has it.
     * The restore of the missing files (exp:content-check --fix=restore) takes it only when it can be no other.
     */
    public function testMissingFileIsTakenFromTheSamePictureOnly()
    {
        $object = $this->createImage( 'Missing', 3 );
        $good = $this->images( $object );
        $lost = $this->loseFile( $object, 3 );
        $key = $this->attributeID( $object ) . '-3';
        $keys = expContentCheckFiles::keyList( $key );
        expContentCheck::setTestSecret( 'image test' );
        try
        {
            // another picture: nothing is taken unasked
            $this->setXML( $object, 3, str_replace( 'original_filename="', 'original_filename="other-', $this->xml( $object )[3] ) );
            $plan = expContentCheckFileFix::plan( 'restore', $keys, true );
            $this->assertSame( 'no_exact_source', $plan['items'][0]['reason'] );
            $this->assertSame( array(), $plan['allowed'] );
            $this->assertSame( array( $key ), expContentCheckFileFix::plan( 'restore', $keys )['allowed'], 'as before when it was chosen by hand' );

            $this->setXML( $object, 3, str_replace( 'original_filename="other-', 'original_filename="', $this->xml( $object )[3] ) );
            $plan = expContentCheckFileFix::plan( 'restore', $keys, true );
            $this->assertSame( array( $key ), $plan['allowed'] );
            $this->assertSame( $good[1]['url'], $plan['items'][0]['source_path'] );
            $this->assertFalse( $this->hash( $lost ), 'the plan changes nothing' );
            $outcome = expContentCheckFileFix::execute( 'restore', $keys, expContentCheck::confirmToken( $plan['fingerprint'] ), array(), false, true );
            $this->assertSame( array( $key ), $outcome['fixed'] );
        }
        finally
        {
            expContentCheck::setTestSecret( null );
        }
        $this->assertSame( $this->hash( $good[1]['url'] ), $this->hash( $lost ) );
        $this->assertNotFalse( $this->hash( $lost ) );
    }

    /**
     * The version removed has the only file with the picture another version names without a file.
     */
    public function testRemovingAVersionKeepsThePictureAnotherVersionMisses()
    {
        $object = $this->createImage( 'Needed', 2 );
        $good = $this->images( $object )[1]['url'];
        $hash = $this->hash( $good );
        $lost = $this->loseFile( $object, 2 );
        $this->assertFalse( $this->hash( $lost ) );

        $object->version( 1 )->removeThis();
        $object = $this->refetch( $object );
        $this->assertSame( array( 2 ), array_keys( $this->images( $object ) ) );
        $this->assertSame( $hash, $this->hash( $lost ), 'the version that is left has its picture' );
        $this->assertFalse( $this->hash( $good ), 'the file of the removed version is gone' );
        $this->assertSame( array( $lost ), array_values( $this->rows( $object ) ) );
    }

    /**
     * Another picture is not taken for the missing one, and is removed with its version.
     */
    public function testRemovingAVersionWithAnotherPictureRemovesIt()
    {
        $object = $this->createImage( 'Other', 2 );
        $good = $this->images( $object )[1]['url'];
        $lost = $this->loseFile( $object, 2 );
        $this->setXML( $object, 2, str_replace( 'original_filename="', 'original_filename="other-', $this->xml( $object )[2] ) );

        $object->version( 1 )->removeThis();
        $this->assertFalse( $this->hash( $lost ) );
        $this->assertFalse( $this->hash( $good ) );
    }

    /** Lets $version name an address without a file. Returns it. */
    protected function loseFile( eZContentObject $object, $version )
    {
        $xml = $this->xml( $object )[$version];
        $doc = simplexml_load_string( $xml );
        $this->setXML( $object, $version, str_replace( (string)$doc['basename'], 'lost', $xml ) );
        return $this->images( $object )[$version]['url'];
    }

    /**
     * The transaction around a trash is rolled back after the files were moved: the item is where it was, its files are
     * in the trash. Trashing and restoring it again finds them.
     */
    public function testFilesMovedByATrashThatWasRolledBackAreFoundAgain()
    {
        $object = $this->createImage( 'Halfway', 2 );
        $this->generateAlias( $object, 'medium' );
        $before = $this->images( $object );
        $hash = $this->hash( $before[1]['url'] );
        $db = eZDB::instance();
        $db->begin();
        $object = $this->trash( $object );
        $trashed = $this->images( $object );
        $db->rollback();
        $object = $this->refetch( $object );
        $this->assertEquals( eZContentObject::STATUS_PUBLISHED, $object->attribute( 'status' ) );
        $this->assertSame( $before, $this->images( $object ), 'the addresses are the old ones' );
        $this->assertFalse( $this->hash( $before[1]['url'] ) );
        $this->assertSame( $hash, $this->hash( $trashed[1]['url'] ), 'the file is in the trash' );

        $object = $this->restore( $this->trash( $object ) );
        foreach ( $this->images( $object ) as $version => $image )
            $this->assertSame( $hash, $this->hash( $image['url'] ), "version $version" );
        $this->assertFalse( $this->hash( $trashed[1]['url'] ) );
        $this->assertSame( array( 'reference', 'medium' ), array_keys( $this->images( $object )[2]['aliases'] ) );
        $this->assertAliasesExist( $this->images( $object ) );
        $this->assertRowsMatch( $object );
    }

    /**
     * A version whose image XML is stored encrypted (a site can add ezimage to the datatypes that may be) gets the new
     * address, and its row never holds the plain XML, also when the user may not decrypt it.
     */
    public function testEncryptedVersionGetsTheAddressAndStaysEncrypted()
    {
        if ( !function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) )
            $this->markTestSkipped( 'The sodium extension is needed' );
        $object = $this->createImage( 'Secret', 2 );
        $hash = $this->hash( $this->images( $object )[1]['url'] );
        $id = $this->attributeID( $object );
        $classAttributeID = (int)eZContentObjectAttribute::fetch( $id, 1 )->attribute( 'contentclassattribute_id' );
        $keyFile = 'var/tmp/ezimagetrashsharedfilestest-' . getmypid() . '/exp_secret.key';
        expSecretKey::setFile( getcwd() . '/' . $keyFile );
        expSecrets::reset();
        expEncryption::setInstance( null );
        expEncryption::$settingsForTest = array( 'ContentSettings' => array( 'StringBackedDatatypes' => array( 'ezimage' ) ) );
        expEncryptionContent::reset();
        expEncryptionCachePolicy::$recordOnlyForTest = true;
        expEncryptionAccess::$deciderForTest = function () { return false; };
        $db = eZDB::instance();
        // the key and the settings made here go with the transaction
        $db->begin();
        try
        {
            $this->assertTrue( expEncryptionAttributeSettings::store( $classAttributeID, 0, array( 'enabled' => true, 'search' => 'none' ) ) );
            eZContentObjectAttribute::fetch( $id, 2 )->storeData();
            $stored = $this->xml( $object )[2];
            $this->assertStringStartsWith( '$expenc$', $stored );
            // a new request, whose user may not decrypt
            expEncryption::resetRequest();
            $this->assertSame( '', eZContentObjectAttribute::fetch( $id, 2 )->attribute( 'data_text' ) );

            $handler = eZContentObjectAttribute::fetch( $id, 1 )->attribute( 'content' );
            $handler->moveStoredFiles( $handler->directoryPath() . '/trashed', md5( 'secret' ) );

            $after = $this->xml( $object )[2];
            $this->assertStringStartsWith( '$expenc$', $after, 'never the plain XML' );
            $this->assertStringNotContainsString( '<ezimage', $after );
            $this->assertNotSame( $stored, $after );
            expEncryption::resetRequest();
            $text = expEncryptionAccess::asSystem( function () use ( $id ) {
                return eZContentObjectAttribute::fetch( $id, 2 )->attribute( 'data_text' );
            } );
            $url = (string)simplexml_load_string( $text )['url'];
            $this->assertStringContainsString( '/trashed/', $url );
            $this->assertSame( $hash, $this->hash( $url ) );
            $this->ownFiles[] = $url;
        }
        finally
        {
            $db->rollback();
            expEncryptionAccess::$deciderForTest = null;
            expEncryptionCachePolicy::$recordOnlyForTest = false;
            expEncryption::$settingsForTest = null;
            expEncryption::resetRequest();
            expEncryption::setInstance( null );
            expEncryptionAttributeSettings::reset();
            expEncryptionContent::reset();
            expSecretKey::setFile( null );
            expSecrets::reset();
            foreach ( is_dir( dirname( $keyFile ) ) ? array_diff( scandir( dirname( $keyFile ) ), array( '.', '..' ) ) : array() as $file )
                unlink( dirname( $keyFile ) . '/' . $file );
            if ( is_dir( dirname( $keyFile ) ) )
                rmdir( dirname( $keyFile ) );
        }
    }

    public function testVersionsWithDifferentImagesKeepTheirOwn()
    {
        $object = $this->createImage( 'Different', 1 );
        $second = $this->makeImage( 'second' );
        $this->generateAlias( $object, 'medium' );
        $object = $this->addVersion( $object, array( 'image' => $second . '|Second' ) );
        $this->generateAlias( $object, 'medium' );
        $before = $this->images( $object );
        $hashes = array_map( function ( $image ) { return $this->hash( $image['url'] ); }, $before );
        $this->assertNotEquals( $hashes[1], $hashes[2] );

        $object = $this->trash( $object );
        $trashed = $this->images( $object );
        $this->assertGone( $before );
        foreach ( $trashed as $version => $image )
            $this->assertSame( $hashes[$version], $this->hash( $image['url'] ), "version $version keeps its image in the trash" );
        $this->assertAliasesExist( $trashed );

        $object = $this->restore( $object );
        $restored = $this->images( $object );
        foreach ( $restored as $version => $image )
            $this->assertSame( $hashes[$version], $this->hash( $image['url'] ), "version $version keeps its image" );
        $this->assertAliasesExist( $restored );
        $this->assertGone( $trashed );
        $this->assertRowsMatch( $object );
    }

    /**
     * Objects trashed before: only the first version names the file in the trash, the others its old address.
     */
    public function testRestoreFindsTheFileOfAVersionThatKeptTheOldAddress()
    {
        foreach ( array( false, true ) as $eachOwns )
        {
            $object = $this->createImage( 'Split', 3 );
            if ( $eachOwns )
                $this->nameEachVersionAsOwner( $object );
            $before = $this->images( $object );
            $xml = $this->xml( $object );
            $hash = $this->hash( $before[1]['url'] );
            $object = $this->trash( $object );
            foreach ( array( 2, 3 ) as $version )
                $this->setXML( $object, $version, $xml[$version] );

            $object = $this->restore( $object );
            $restored = $this->images( $object );
            foreach ( $restored as $version => $image )
                $this->assertSame( $hash, $this->hash( $image['url'] ), "version $version has its image again" );
            $this->assertCount( 1, array_unique( array_column( $restored, 'url' ) ) );
            $this->assertRowsMatch( $object );
        }
    }

    /**
     * The file cannot be moved: every version keeps its address, and the file stays there.
     */
    public function testFailedMoveChangesNothing()
    {
        $handler = eZClusterFileHandler::instance();
        if ( $handler instanceof eZDFSFileHandler )
            $root = eZINI::instance( 'file.ini' )->variable( 'eZDFSClusteringSettings', 'MountPointPath' ) . '/';
        elseif ( $handler instanceof eZFSFileHandler )
            $root = '';
        else
            $this->markTestSkipped( 'No directory to block with the file handler ' . get_class( $handler ) );
        $object = $this->createImage( 'Blocked', 2 );
        $this->nameEachVersionAsOwner( $object );
        $before = $this->images( $object );
        $hash = $this->hash( $before[1]['url'] );
        // a file where the directory "trashed" would be made
        $block = $root . dirname( $before[1]['url'] ) . '/trashed';
        file_put_contents( $block, 'x' );

        set_error_handler( static function () { return true; } );
        try
        {
            $object = $this->trash( $object );
        }
        finally
        {
            restore_error_handler();
            unlink( $block );
        }
        $after = $this->images( $object );
        foreach ( $after as $version => $image )
        {
            $this->assertSame( $before[$version]['url'], $image['url'], "version $version keeps its address" );
            $this->assertSame( $hash, $this->hash( $image['url'] ) );
        }
        $this->assertRowsMatch( $object );
        $object->purge();
    }

    /**
     * The database refuses the new address of another version: no file is moved, no address changes.
     */
    public function testFailedDatabaseWriteMovesNoFile()
    {
        $db = eZDB::instance();
        $object = $this->createImage( 'Refused', 3 );
        $this->generateAlias( $object, 'medium' );
        $this->nameEachVersionAsOwner( $object );
        $before = $this->images( $object );
        $hash = $this->hash( $before[1]['url'] );
        $attribute = eZContentObjectAttribute::fetch( $this->attributeID( $object ), 1 );
        $condition = 'NEW.version = 3 AND NEW.contentobject_id = ' . (int)$object->attribute( 'id' );
        $trigger = 'CREATE TRIGGER exp_test_refuse BEFORE UPDATE ON ezcontentobject_attribute ';
        $drop = array( 'DROP TRIGGER exp_test_refuse' );
        switch ( $db->databaseName() )
        {
            case 'sqlite':
                $create = array( $trigger . "WHEN $condition BEGIN SELECT RAISE( ABORT, 'refused by the test' ); END" );
                break;
            case 'mysql':
                $create = array( $trigger . "FOR EACH ROW BEGIN IF $condition THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'refused by the test'; END IF; END" );
                break;
            case 'postgresql':
                $create = array( "CREATE FUNCTION exp_test_refuse() RETURNS trigger AS 'BEGIN RAISE EXCEPTION ''refused by the test''; END' LANGUAGE plpgsql",
                                 $trigger . "FOR EACH ROW WHEN ( $condition ) EXECUTE FUNCTION exp_test_refuse()" );
                $drop = array( 'DROP TRIGGER exp_test_refuse ON ezcontentobject_attribute', 'DROP FUNCTION exp_test_refuse()' );
                break;
            default:
                $this->markTestSkipped( 'No refusing trigger is written for ' . $db->databaseName() );
        }
        foreach ( $create as $sql )
            $db->query( $sql );
        $thrown = false;
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            $attribute->attribute( 'content' )->moveStoredFiles( dirname( $before[1]['url'] ) . '/trashed', md5( 'refused' ) );
        }
        catch ( Throwable $e )
        {
            $thrown = true;
        }
        finally
        {
            $db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
            foreach ( $drop as $sql )
                $db->query( $sql );
        }
        $this->assertTrue( $thrown, 'the refusal reaches the caller' );
        $this->assertSame( 0, (int)$db->transactionCounter() );
        $this->assertSame( $before, $this->images( $object ) );
        $this->assertSame( $hash, $this->hash( $before[1]['url'] ) );
        $this->assertAliasesExist( $before );
        $this->assertRowsMatch( $object );
    }

    /**
     * A file at the new address belongs to somebody else: it stays, and the image takes a free name.
     */
    public function testNoFileIsOverwritten()
    {
        $object = $this->createImage( 'Occupied', 2 );
        $before = $this->images( $object );
        $hash = $this->hash( $before[1]['url'] );
        $trashAddress = dirname( $before[1]['url'] ) . '/trashed/' . md5( pathinfo( $before[1]['url'], PATHINFO_FILENAME ) ) . '.png';
        $this->storeFile( $trashAddress, 'other file' );

        $object = $this->trash( $object );
        $this->assertSame( md5( 'other file' ), $this->hash( $trashAddress ), 'the other file is unchanged' );
        foreach ( $this->images( $object ) as $image )
        {
            $this->assertNotSame( $trashAddress, $image['url'] );
            $this->assertSame( $hash, $this->hash( $image['url'] ) );
        }

        $restoreAddress = dirname( $before[1]['url'] ) . '/occupied1.png';
        $this->storeFile( $restoreAddress, 'other file 2' );
        $object = $this->restore( $object );
        $this->assertSame( md5( 'other file 2' ), $this->hash( $restoreAddress ), 'the other file is unchanged' );
        foreach ( $this->images( $object ) as $image )
            $this->assertSame( $hash, $this->hash( $image['url'] ) );
    }

    /**
     * A file another object names too (copies made before copies owned their files) stays where it is.
     */
    public function testFileOfAnotherObjectStays()
    {
        $source = $this->createImage( 'Source', 1 );
        $sourceImages = $this->images( $source );
        $hash = $this->hash( $sourceImages[1]['url'] );
        $other = $this->createImage( 'Other', 1 );
        $xml = $this->xml( $source );
        $otherImages = $this->images( $other );
        $this->setXML( $other, 1, $xml[1] );
        eZImageFile::removeFilepath( $this->attributeID( $other ), $otherImages[1]['url'] );
        eZClusterFileHandler::instance( $otherImages[1]['url'] )->delete();
        eZImageFile::appendFilepath( $this->attributeID( $other ), $sourceImages[1]['url'], true );

        $other = $this->trash( $other );
        $this->assertSame( $hash, $this->hash( $sourceImages[1]['url'] ), 'the source keeps its file' );
        $this->assertContains( $sourceImages[1]['url'], $this->rows( $source ) );
        foreach ( $this->images( $other ) as $image )
            $this->assertSame( $hash, $this->hash( $image['url'] ) );
        $other = $this->restore( $other );
        $this->assertSame( $hash, $this->hash( $sourceImages[1]['url'] ) );
        foreach ( $this->images( $other ) as $image )
            $this->assertSame( $hash, $this->hash( $image['url'] ) );
    }

    /**
     * Purging a trashed object removes the shared file and its rows.
     */
    public function testPurgeRemovesTheSharedFile()
    {
        $object = $this->createImage( 'Purged', 3 );
        $this->generateAlias( $object, 'medium' );
        $this->nameEachVersionAsOwner( $object );
        $object = $this->trash( $object );
        $trashed = $this->images( $object );
        $attributeID = $this->attributeID( $object );
        $object->purge();
        $this->assertGone( $trashed );
        $this->assertSame( array(), eZImageFile::fetchForContentObjectAttribute( $attributeID ) );
    }

    protected function createImage( $name, $versions )
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => $this->folderNodeID, 'class_identifier' => 'image',
            'attributes' => array( 'name' => $name, 'image' => self::IMAGE_FILE_PATH . '|' . $name ) ) );
        $this->assertInstanceOf( 'eZContentObject', $object );
        for ( $i = 2; $i <= $versions; ++$i )
            $object = $this->addVersion( $object, array( 'name' => $name ) );
        return $this->refetch( $object );
    }

    protected function addVersion( eZContentObject $object, array $attributes )
    {
        $object = $this->refetch( $object );
        $this->assertTrue( eZContentFunctions::updateAndPublishObject( $object, array( 'attributes' => $attributes ) ) );
        return $this->refetch( $object );
    }

    protected function refetch( eZContentObject $object )
    {
        $id = $object->attribute( 'id' );
        eZContentObject::clearCache( $id );
        return eZContentObject::fetch( $id );
    }

    protected function trash( eZContentObject $object )
    {
        eZContentObjectTreeNode::removeSubtrees( array( $object->attribute( 'main_node_id' ) ), true );
        $object = $this->refetch( $object );
        $this->assertEquals( eZContentObject::STATUS_ARCHIVED, $object->attribute( 'status' ) );
        return $object;
    }

    /** As content/restore does it */
    protected function restore( eZContentObject $object )
    {
        $version = $object->attribute( 'current' );
        foreach ( $version->attribute( 'node_assignments' ) as $assignment )
            $assignment->purge();
        $version->assignToNode( $this->folderNodeID, true );
        $object->setAttribute( 'status', eZContentObject::STATUS_DRAFT );
        $object->store();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT );
        $version->store();
        $object->restoreObjectAttributes();
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $object->attribute( 'id' ), 'version' => $version->attribute( 'version' ) ) );
        eZContentObjectTrashNode::purgeForObject( $object->attribute( 'id' ) );
        $object = $this->refetch( $object );
        $this->assertEquals( eZContentObject::STATUS_PUBLISHED, $object->attribute( 'status' ) );
        return $object;
    }

    /** @return string[] version => the stored image XML */
    protected function xml( eZContentObject $object )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT version, data_text FROM ezcontentobject_attribute WHERE contentobject_id = '
            . (int)$object->attribute( 'id' ) . " AND data_type_string = 'ezimage' ORDER BY version" );
        return array_column( $rows, 'data_text', 'version' );
    }

    protected function setXML( eZContentObject $object, $version, $xml )
    {
        $db = eZDB::instance();
        $db->query( "UPDATE ezcontentobject_attribute SET data_text = '" . $db->escapeString( $xml ) . "' WHERE contentobject_id = "
            . (int)$object->attribute( 'id' ) . " AND data_type_string = 'ezimage' AND version = " . (int)$version );
        eZContentObject::clearCache( $object->attribute( 'id' ) );
    }

    protected function nameEachVersionAsOwner( eZContentObject $object )
    {
        foreach ( $this->xml( $object ) as $version => $xml )
        {
            $doc = simplexml_load_string( $xml );
            $doc->original['attribute_version'] = (string)$version;
            $this->setXML( $object, $version, $doc->asXML() );
        }
    }

    /** @return array[] version => array( url, aliases => name => url ), as stored */
    protected function images( eZContentObject $object )
    {
        $images = array();
        foreach ( $this->xml( $object ) as $version => $xml )
        {
            $doc = simplexml_load_string( $xml );
            $aliases = array();
            foreach ( $doc->alias as $alias )
                $aliases[(string)$alias['name']] = (string)$alias['url'];
            $this->assertSame( (string)$doc['url'], $doc['dirpath'] . '/' . $doc['filename'] );
            $this->assertSame( (string)$doc['filename'], $doc['basename'] . '.' . $doc['suffix'] );
            $images[(int)$version] = array( 'url' => (string)$doc['url'], 'aliases' => $aliases );
        }
        return $images;
    }

    protected function attributeID( eZContentObject $object )
    {
        $dataMap = $object->fetchDataMap();
        return (int)$dataMap['image']->attribute( 'id' );
    }

    protected function rows( eZContentObject $object )
    {
        return eZImageFile::fetchForContentObjectAttribute( $this->attributeID( $object ) );
    }

    /** @return string|false the checksum of a stored file, false without one */
    protected function hash( $path )
    {
        clearstatcache();
        $file = eZClusterFileHandler::instance( $path );
        return $file->exists() ? md5( $file->fetchContents() ) : false;
    }

    protected function storeFile( $path, $contents )
    {
        eZClusterFileHandler::instance()->fileStoreContents( $path, $contents, 'image', 'image/png' );
        $this->ownFiles[] = $path;
    }

    protected function makeImage( $name )
    {
        $path = 'var/cache/ezimagetrashsharedfilestest-' . $name . '-' . getmypid() . '.png';
        $image = imagecreatetruecolor( 320, 240 );
        imagefill( $image, 0, 0, imagecolorallocate( $image, 200, 30, 30 ) );
        imagepng( $image, $path );
        $this->ownFiles[] = $path;
        return $path;
    }

    protected function generateAlias( eZContentObject $object, $aliasName )
    {
        $object = $this->refetch( $object );
        $dataMap = $object->fetchDataMap();
        $alias = $dataMap['image']->attribute( 'content' )->imageAlias( $aliasName );
        $this->assertIsArray( $alias, "resized image $aliasName" );
        $this->assertNotFalse( $this->hash( $alias['url'] ), "resized image $aliasName is there" );
    }

    protected function assertAliasesExist( array $images )
    {
        foreach ( $images as $version => $image )
            foreach ( $image['aliases'] as $name => $url )
                $this->assertNotFalse( $this->hash( $url ), "version $version names an existing resized image $name: $url" );
    }

    protected function assertGone( array $images )
    {
        foreach ( $images as $version => $image )
            foreach ( array_merge( array( $image['url'] ), array_values( $image['aliases'] ) ) as $url )
                $this->assertFalse( $this->hash( $url ), "nothing is left at the old address of version $version: $url" );
    }

    /** ezimagefile names exactly files that exist, and every address of the stored XML */
    protected function assertRowsMatch( eZContentObject $object )
    {
        $rows = $this->rows( $object );
        foreach ( $rows as $path )
            $this->assertNotFalse( $this->hash( $path ), "ezimagefile names an existing file: $path" );
        foreach ( $this->images( $object ) as $version => $image )
            $this->assertContains( $image['url'], $rows, "ezimagefile names the image of version $version" );
    }
}
