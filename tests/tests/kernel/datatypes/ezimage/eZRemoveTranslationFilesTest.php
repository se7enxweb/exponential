<?php
/**
 * Removing a translation of an item removes the files only that translation named, and no other file.
 *
 * These tests run on the content of an installed site, or with a database per test on the server of a DSN
 * (expImageSiteTestCase). Each test makes a class and a folder of its own and removes both.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/datatypes/ezimage/eZRemoveTranslationFilesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expImageSiteTestCase.php';

class eZRemoveTranslationFilesTest extends expImageSiteTestCase
{
    /** @var eZContentClass|null */
    protected $class = null;

    protected $folderNodeID = 0;

    /** @var string the main language and two others */
    protected $main, $second, $third;

    /** @var eZContentLanguage[] made by the test */
    protected $newLanguages = array();

    /** @var string[] sources of the uploads */
    protected $sources = array();

    public function setUp(): void
    {
        parent::setUp();
        $this->newLanguages = $this->sources = array();
        $this->main = eZContentObject::defaultLanguage();
        list( $this->second, $this->third ) = array_values( array_diff( array( 'fre-FR', 'ger-DE', 'ita-IT' ), array( $this->main ) ) );
        foreach ( array( $this->second, $this->third ) as $locale )
        {
            if ( !eZContentLanguage::fetchByLocale( $locale ) )
                $this->newLanguages[] = eZContentLanguage::addLanguage( $locale );
        }
        eZContentLanguage::setPrioritizedLanguages( array( $this->main, $this->second, $this->third ) );
        $this->class = $this->makeClass();
        $folder = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'MediaRootNode' ),
            'class_identifier' => 'folder', 'attributes' => array( 'name' => 'eZRemoveTranslationFilesTest ' . uniqid() ) ) );
        $this->assertInstanceOf( 'eZContentObject', $folder );
        $this->folderNodeID = (int)$folder->attribute( 'main_node_id' );
    }

    public function tearDown(): void
    {
        // PHPUnit also cleans up after a skipped setUp(), and there is no database then
        if ( $this->main === null )
        {
            parent::tearDown();
            return;
        }
        if ( $this->folderNodeID && eZContentObjectTreeNode::fetch( $this->folderNodeID ) )
            eZContentOperationCollection::deleteObject( array( $this->folderNodeID ), false );
        if ( $this->class )
        {
            eZContentClassOperations::remove( $this->class->attribute( 'id' ) );
            $this->class = null;
        }
        eZContentObject::clearCache();
        eZContentLanguage::clearPrioritizedLanguages();
        foreach ( $this->newLanguages as $language )
            $language->removeThis();
        foreach ( $this->sources as $path )
        {
            if ( is_file( $path ) )
                unlink( $path );
        }
        parent::tearDown();
    }

    /** The translation has files of its own, in two versions: they go, and the main language keeps its files */
    public function testOwnFilesGoWithTheTranslation()
    {
        $object = $this->createItem( 'main' );
        $object = $this->translate( $object, $this->second, 'other' );
        $object = $this->translate( $object, $this->second, 'another' );
        $kept = $this->files( $object, $this->main );
        $removed = $this->files( $object, $this->second );
        $this->assertSame( array(), array_intersect( $removed, $kept ), 'files of its own' );
        $this->assertGreaterThanOrEqual( 6, count( $removed ), 'image, file and media in two versions' );
        $this->assertAllThere( array_merge( $kept, $removed ) );
        $ids = $this->attributeIDs( $object, $this->second );

        $object = $this->removeTranslation( $object, $this->second );

        foreach ( $removed as $path )
            $this->assertFalse( $this->exists( $path ), "removed with the translation: $path" );
        foreach ( array( 'ezimagefile', 'ezbinaryfile', 'ezmedia' ) as $table )
            $this->assertSame( 0, $this->countRows( $table, $ids ), "$table has no row of the translation" );
        $this->assertSame( $kept, $this->files( $object, $this->main ) );
        $this->assertAllThere( $kept );
    }

    /** The translation names the files of the main language: they stay, in every version */
    public function testFilesOfTheMainLanguageStay()
    {
        $object = $this->createItem( 'main' );
        $object = $this->translate( $object, $this->second );
        $object = $this->translate( $object, $this->second );
        $kept = $this->files( $object, $this->main );
        $this->assertSame( $kept, $this->files( $object, $this->second ), 'both name the same files' );

        $object = $this->removeTranslation( $object, $this->second );

        $this->assertSame( $kept, $this->files( $object, $this->main ) );
        $this->assertAllThere( $kept );
        $this->assertGreaterThan( 0, $this->countRows( 'ezimagefile', $this->attributeIDs( $object, $this->main ) ) );
    }

    /** Content of earlier releases: the main language names the image, but has no row in ezimagefile */
    public function testImageOfTheMainLanguageStaysWithoutARow()
    {
        $object = $this->createItem( 'main' );
        $object = $this->translate( $object, $this->second );
        $kept = $this->files( $object, $this->main );
        foreach ( $this->attributeIDs( $object, $this->main ) as $id )
            eZImageFile::removeForContentObjectAttribute( $id );

        $object = $this->removeTranslation( $object, $this->second );

        $this->assertSame( $kept, $this->files( $object, $this->main ) );
        $this->assertAllThere( $kept );
    }

    /** Two translations name one set of files: it goes with the last of them */
    public function testFilesOfAnotherTranslationStay()
    {
        $object = $this->createItem( 'main' );
        $object = $this->translate( $object, $this->second, 'shared' );
        $object = $this->translate( $object, $this->third, null, $this->second );
        $main = $this->files( $object, $this->main );
        $shared = $this->files( $object, $this->third );
        $this->assertSame( $shared, $this->files( $object, $this->second ), 'both translations name the same files' );
        $this->assertSame( array(), array_intersect( $shared, $main ) );

        $object = $this->removeTranslation( $object, $this->second );
        $this->assertSame( $shared, $this->files( $object, $this->third ) );
        $this->assertAllThere( array_merge( $main, $shared ) );

        $object = $this->removeTranslation( $object, $this->third );
        foreach ( $shared as $path )
            $this->assertFalse( $this->exists( $path ), "removed with the last translation: $path" );
        $this->assertAllThere( $main );
    }

    /** Another item names the files of the translation too: they stay */
    public function testFilesOfAnotherItemStay()
    {
        $object = $this->createItem( 'main' );
        $object = $this->translate( $object, $this->second, 'other' );
        $shared = $this->files( $object, $this->second );
        $other = $this->createItem( 'item' );
        $this->nameFilesOf( $other, $object, $this->second );
        $this->assertSame( $shared, $this->files( $other, $this->main ), 'the other item names them' );

        $this->removeTranslation( $object, $this->second );

        $this->assertSame( $shared, $this->files( $other, $this->main ) );
        $this->assertAllThere( $shared );
    }

    /** The account, its roles and its settings belong to the item, not to a translation of it */
    public function testAccountOfAUserStays()
    {
        if ( !eZContentClass::fetchByIdentifier( 'user' ) )
            $this->markTestSkipped( 'No "user" class in this database' );
        $login = 'translated-' . uniqid();
        $user = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => $this->folderNodeID, 'class_identifier' => 'user', 'attributes' => array(
                'first_name' => 'A', 'last_name' => 'B', 'user_account' => "$login|$login@example.com|x|md5_password|1" ) ) );
        $this->assertInstanceOf( 'eZContentObject', $user );
        $id = (int)$user->attribute( 'id' );
        $db = eZDB::instance();
        $db->query( "INSERT INTO ezuser_role( contentobject_id, role_id, limit_identifier, limit_value ) VALUES ( $id, 1, '', '' )" );
        $user = $this->translate( $user, $this->second );
        // one version, as after a cleanup of old versions
        foreach ( $user->versions() as $version )
        {
            if ( $version->attribute( 'version' ) != $user->attribute( 'current_version' ) )
                $version->removeThis();
        }
        $this->assertCount( 1, $this->refetch( $user )->versions() );

        $this->removeTranslation( $user, $this->second );

        eZUser::purgeUserCacheByUserId( $id );
        unset( $GLOBALS["eZUserObject_$id"] );
        $account = eZUser::fetch( $id );
        $this->assertInstanceOf( 'eZUser', $account, 'the account is still there' );
        $this->assertSame( $login, $account->attribute( 'login' ) );
        $rows = $db->arrayQuery( "SELECT COUNT(*) AS c FROM ezuser_role WHERE contentobject_id = $id" );
        $this->assertSame( 1, (int)$rows[0]['c'], 'its role is still there' );
    }

    // ---------------------------------------------------------------- helpers

    protected function makeClass()
    {
        $adminID = eZUser::currentUserID();
        $class = eZContentClass::create( $adminID, array( 'identifier' => 'removetranslation' . uniqid(), 'name' => 'Remove translation',
                                                          'contentobject_name' => '<name>', 'version' => eZContentClass::VERSION_STATUS_DEFINED ), $this->main );
        $class->store();
        eZContentClassClassGroup::create( $class->attribute( 'id' ), $class->attribute( 'version' ), 1, 'Content' )->store();
        $position = 0;
        foreach ( array( 'name' => 'ezstring', 'image' => 'ezimage', 'file' => 'ezbinaryfile', 'media' => 'ezmedia' ) as $identifier => $type )
        {
            $attribute = eZContentClassAttribute::create( $class->attribute( 'id' ), $type, array(
                'identifier' => $identifier, 'name' => $identifier, 'version' => eZContentClass::VERSION_STATUS_DEFINED,
                'can_translate' => 1, 'placement' => ++$position ), $this->main );
            $attribute->dataType()->initializeClassAttribute( $attribute );
            $attribute->store();
        }
        return eZContentClass::fetch( $class->attribute( 'id' ) );
    }

    /** Values for the fields, from files with a content of their own */
    protected function values( $name )
    {
        $base = 'var/cache/ezremovetranslationfilestest-' . $name . '-' . getmypid();
        $image = imagecreatetruecolor( 64, 48 );
        imagefill( $image, 0, 0, imagecolorallocate( $image, crc32( $name ) & 255, 30, 30 ) );
        imagepng( $image, "$base.png" );
        file_put_contents( "$base.txt", "text $name" );
        file_put_contents( "$base.mp4", "media $name" );
        array_push( $this->sources, "$base.png", "$base.txt", "$base.mp4" );
        return array( 'name' => $name, 'image' => "$base.png|$name", 'file' => "$base.txt", 'media' => "$base.mp4" );
    }

    protected function createItem( $name )
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => $this->folderNodeID, 'class_identifier' => $this->class->attribute( 'identifier' ),
            'attributes' => array( 'name' => $name ) ) );
        $this->assertInstanceOf( 'eZContentObject', $object );
        $version = $object->createNewVersionIn( $this->main );
        return $this->publish( $object, $version, $this->main, $name );
    }

    /** A new version in $locale, copied from $from, with files of its own when $name is given */
    protected function translate( eZContentObject $object, $locale, $name = null, $from = null )
    {
        $object = $this->refetch( $object );
        $has = in_array( $locale, $object->availableLanguages() );
        $version = $object->createNewVersionIn( $locale, $has ? false : ( $from ?: $this->main ) );
        return $this->publish( $object, $version, $locale, $name );
    }

    protected function publish( eZContentObject $object, eZContentObjectVersion $version, $locale, $name )
    {
        if ( $name !== null )
        {
            $values = $this->values( $name );
            foreach ( $version->contentObjectAttributes( $locale ) as $attribute )
            {
                $identifier = $attribute->attribute( 'contentclass_attribute_identifier' );
                $this->assertNotFalse( $attribute->fromString( $values[$identifier] ), "value of $identifier" );
                $attribute->store();
            }
        }
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
        $version->store();
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $object->attribute( 'id' ), 'version' => $version->attribute( 'version' ) ) );
        return $this->refetch( $object );
    }

    protected function removeTranslation( eZContentObject $object, $locale )
    {
        $object = $this->refetch( $object );
        $this->assertTrue( $object->removeTranslation( eZContentLanguage::idByLocale( $locale ) ) );
        $object = $this->refetch( $object );
        $this->assertSame( array(), $this->attributeIDs( $object, $locale ), "nothing is left in $locale" );
        return $object;
    }

    protected function refetch( eZContentObject $object )
    {
        $id = $object->attribute( 'id' );
        eZContentObject::clearCache( $id );
        return eZContentObject::fetch( $id );
    }

    protected function attributes( eZContentObject $object, $locale )
    {
        $db = eZDB::instance();
        return $db->arrayQuery( 'SELECT id, version, data_type_string, data_text FROM ezcontentobject_attribute WHERE contentobject_id = '
            . (int)$object->attribute( 'id' ) . " AND language_code = '" . $db->escapeString( $locale ) . "' ORDER BY id, version" );
    }

    /** @return int[] */
    protected function attributeIDs( eZContentObject $object, $locale )
    {
        return array_values( array_unique( array_map( 'intval', array_column( $this->attributes( $object, $locale ), 'id' ) ) ) );
    }

    /** @return string[] sorted: every file the fields of $locale name, in all versions */
    protected function files( eZContentObject $object, $locale )
    {
        $files = array();
        foreach ( $this->attributes( $object, $locale ) as $row )
        {
            if ( $row['data_type_string'] === 'ezimage' && $row['data_text'] != '' )
            {
                $doc = simplexml_load_string( $row['data_text'] );
                $files[] = (string)$doc['url'];
                foreach ( $doc->alias as $alias )
                    $files[] = (string)$alias['url'];
            }
            $class = array( 'ezbinaryfile' => 'eZBinaryFile', 'ezmedia' => 'eZMedia' );
            if ( isset( $class[$row['data_type_string']] ) )
            {
                $file = call_user_func( array( $class[$row['data_type_string']], 'fetch' ), $row['id'], $row['version'] );
                if ( $file && $file->attribute( 'filename' ) != '' )
                    $files[] = eZSys::storageDirectory() . '/original/' . eZBinaryFile::mimeGroup( $file->attribute( 'mime_type' ) ) . '/' . $file->attribute( 'filename' );
            }
        }
        $files = array_values( array_unique( array_filter( $files ) ) );
        sort( $files );
        return $files;
    }

    /** The current version of $target names the files of $source in $locale, as copies of earlier releases did */
    protected function nameFilesOf( eZContentObject $target, eZContentObject $source, $locale )
    {
        $db = eZDB::instance();
        $from = array();
        foreach ( $this->attributes( $source, $locale ) as $row )
            $from[$row['data_type_string']] = $row;
        // its own images are replaced
        foreach ( $this->attributeIDs( $target, $this->main ) as $id )
        {
            foreach ( eZImageFile::fetchForContentObjectAttribute( $id ) as $path )
            {
                eZImageFile::removeFilepath( $id, $path );
                eZClusterFileHandler::instance( $path )->delete();
            }
        }
        foreach ( $this->attributes( $target, $this->main ) as $row )
        {
            $type = $row['data_type_string'];
            if ( $type === 'ezimage' )
            {
                $db->query( "UPDATE ezcontentobject_attribute SET data_text = '" . $db->escapeString( $from[$type]['data_text'] )
                    . "' WHERE id = {$row['id']} AND version = {$row['version']}" );
                $doc = simplexml_load_string( $from[$type]['data_text'] );
                eZImageFile::appendFilepath( $row['id'], (string)$doc['url'], true );
                foreach ( $doc->alias as $alias )
                    eZImageFile::appendFilepath( $row['id'], (string)$alias['url'], true );
            }
            elseif ( $type === 'ezbinaryfile' || $type === 'ezmedia' )
            {
                $file = call_user_func( array( $type === 'ezmedia' ? 'eZMedia' : 'eZBinaryFile', 'fetch' ), $from[$type]['id'], $from[$type]['version'] );
                $file->setAttribute( 'contentobject_attribute_id', $row['id'] );
                $file->setAttribute( 'version', $row['version'] );
                $file->store();
            }
        }
        eZContentObject::clearCache( $target->attribute( 'id' ) );
    }

    protected function countRows( $table, array $ids )
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS c FROM $table WHERE contentobject_attribute_id IN ( " . implode( ', ', $ids ) . ' )' );
        return (int)$rows[0]['c'];
    }

    protected function exists( $path )
    {
        clearstatcache();
        return (bool)eZClusterFileHandler::instance( $path )->exists();
    }

    protected function assertAllThere( array $paths )
    {
        $this->assertNotSame( array(), $paths );
        foreach ( $paths as $path )
            $this->assertTrue( $this->exists( $path ), "still there: $path" );
    }
}
