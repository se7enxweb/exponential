<?php
/**
 * Storing images from a file and moving them between versions, on a database.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZImageStorageFileHandlingTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var eZDebug */
    private $debug;

    /** @var int node id of the folder the test objects live under */
    private $parentNodeID;

    /** @var string[] directories made unwritable by the test */
    private $lockedDirs = array();

    /** @var eZContentObject[] */
    private $objects = array();

    protected function setUp(): void
    {
        parent::setUp();
        $this->debug = new eZDebug();
        $this->debug->ShowTypes = eZDebug::SHOW_ALL;
        $GLOBALS['eZDebugGlobalInstance'] = $this->debug;
        $GLOBALS['eZDebugEnabled'] = true;
        $GLOBALS['eZDebugLogOnly'] = false;
        eZDebug::setLogFileEnabled( false );

        eZContentLanguage::setCronjobMode( true );
        $admin = eZUser::fetch( 14 );
        eZUser::setCurrentlyLoggedInUser( $admin, 14 );

        $folder = new ezpObject( 'folder', 2 );
        $folder->name = 'eZImageStorageFileHandlingTest';
        $folder->publish();
        $this->parentNodeID = (int)$folder->mainNode->attribute( 'node_id' );
    }

    protected function tearDown(): void
    {
        foreach ( $this->lockedDirs as $dir )
        {
            if ( is_dir( $dir ) )
                chmod( $dir, 0700 );
        }
        // purge() removes the stored image files of every version
        foreach ( $this->objects as $object )
        {
            $fresh = eZContentObject::fetch( $object->attribute( 'id' ) );
            if ( $fresh )
                $fresh->purge();
        }
        $this->objects = array();
        $this->lockedDirs = array();
        unset( $GLOBALS['eZDebugGlobalInstance'] );
        parent::tearDown();
    }

    protected function fixturePath()
    {
        return __DIR__ . '/ezimagetype_regression_issue14983.png';
    }

    /**
     * A published image object named $name, its image attribute set from the fixture.
     */
    protected function publishImage( string $name ): eZContentObject
    {
        $object = $this->draftWithImage( $name );
        $this->publishDraft( $object );
        return eZContentObject::fetch( $object->attribute( 'id' ) );
    }

    /**
     * An image object whose first version is a draft: the image files sit in the versioned storage.
     */
    protected function draftWithImage( string $name ): eZContentObject
    {
        $class = eZContentClass::fetchByIdentifier( 'image' );
        $object = eZContentObject::createWithNodeAssignment(
            eZContentObjectTreeNode::fetch( $this->parentNodeID ),
            $class->attribute( 'id' ),
            eZContentObject::defaultLanguage()
        );
        $this->objects[] = $object;
        $version = $object->currentVersion();
        foreach ( $version->contentObjectAttributes() as $attribute )
        {
            if ( $attribute->attribute( 'contentclass_attribute_identifier' ) === 'name' )
            {
                $attribute->fromString( $name );
                $attribute->store();
            }
            elseif ( $attribute->attribute( 'contentclass_attribute_identifier' ) === 'image' )
            {
                $attribute->fromString( $this->fixturePath() );
                $attribute->store();
            }
        }
        return $object;
    }

    protected function publishDraft( eZContentObject $object ): void
    {
        $result = eZOperationHandler::execute(
            'content',
            'publish',
            array(
                'object_id' => $object->attribute( 'id' ),
                'version' => $object->attribute( 'current_version' ),
            )
        );
        $this->assertEquals( 1, $result['status'] );
    }

    protected function imageHandler( eZContentObject $object, int $version = 0 ): eZImageAliasHandler
    {
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $dataMap = $version > 0 ? $object->version( $version )->dataMap() : $object->fetchDataMap();
        return $dataMap['image']->attribute( 'content' );
    }

    /**
     * Publishes a new version with another name; its image attribute shares the image of the first
     * version and does not own the files.
     */
    protected function rename( eZContentObject $object, string $name ): void
    {
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $version = $object->createNewVersion( false, true, false, false, eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
        foreach ( $version->contentObjectAttributes() as $attribute )
        {
            if ( $attribute->attribute( 'contentclass_attribute_identifier' ) === 'name' )
            {
                $attribute->setAttribute( 'data_text', $name );
                $attribute->store();
            }
        }
        $result = eZOperationHandler::execute(
            'content',
            'publish',
            array(
                'object_id' => $object->attribute( 'id' ),
                'version' => $version->attribute( 'version' ),
            )
        );
        $this->assertEquals( 1, $result['status'] );
    }

    /**
     * @return string[] the error entries of the debug collection
     */
    protected function errors(): array
    {
        $errors = array();
        foreach ( $this->debug->DebugStrings as $entry )
        {
            if ( $entry['Level'] == eZDebug::LEVEL_ERROR )
                $errors[] = (string)$entry['String'];
        }
        return $errors;
    }

    public function testAFailedCopyIsReported()
    {
        if ( function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 )
            $this->markTestSkipped( 'a directory cannot be made unwritable for root' );

        $object = $this->publishImage( 'copytarget' );
        $draft = $object->createNewVersion( false, true, false, false, eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
        $attribute = null;
        foreach ( $draft->contentObjectAttributes() as $candidate )
        {
            if ( $candidate->attribute( 'contentclass_attribute_identifier' ) === 'image' )
                $attribute = $candidate;
        }
        $this->assertNotNull( $attribute );
        $handler = $attribute->attribute( 'content' );

        $dir = $handler->imagePath( $attribute, $draft->attribute( 'version' ), true );
        eZDir::mkdir( $dir, false, true );
        $this->lockedDirs[] = $dir;
        chmod( $dir, 0500 );

        $this->assertFalse( $handler->initializeFromFile( $this->fixturePath(), '', 'photo.png' ) );

        $found = array_filter( $this->errors(), function ( $message ) {
            return strpos( $message, 'could not be copied' ) !== false;
        } );
        $this->assertNotEmpty( $found );
    }

    /**
     * Makes the alias $alias of the object's image (version 0 = current) and stores the attribute.
     */
    protected function makeAlias( eZContentObject $object, string $alias, int $version = 0 ): array
    {
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $dataMap = $version > 0 ? $object->version( $version )->dataMap() : $object->fetchDataMap();
        $handler = $dataMap['image']->attribute( 'content' );
        $entry = $handler->imageAlias( $alias );
        $handler->setStorageRequired();
        $dataMap['image']->store();
        $this->assertNotEmpty( $entry['url'] );
        $this->assertTrue( eZClusterFileHandler::instance( $entry['url'] )->exists() );
        return $entry;
    }

    /**
     * @return string[] the paths of the image rows of the attribute of the object's current version
     */
    protected function imageRows( eZContentObject $object, int $version = 0 ): array
    {
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $dataMap = $version > 0 ? $object->version( $version )->dataMap() : $object->fetchDataMap();
        $rows = eZDB::instance()->arrayQuery(
            'SELECT filepath FROM ezimagefile WHERE contentobject_attribute_id = '
            . (int)$dataMap['image']->attribute( 'id' ) . ' ORDER BY filepath'
        );
        return array_column( $rows, 'filepath' );
    }

    protected function assertExists( string $path ): void
    {
        $this->assertTrue( eZClusterFileHandler::instance( $path )->exists(), "$path should exist" );
    }

    protected function assertGone( string $path ): void
    {
        $this->assertFalse( eZClusterFileHandler::instance( $path )->exists(), "$path should be gone" );
    }

    public function testScriptNamedObjectStoresDotFreeFiles()
    {
        $object = $this->publishImage( 'shell.php' );
        $handler = $this->imageHandler( $object );
        $original = $handler->attribute( 'original' )['url'];
        $small = $handler->imageAlias( 'small' )['url'];
        $this->assertMatchesRegularExpression( '/^shell-php\d*\.png$/', basename( $original ) );
        $this->assertMatchesRegularExpression( '/^shell-php\d*_small\.png$/', basename( $small ) );
        $this->assertExists( $original );
        $this->assertExists( $small );
    }

    public function testRefusedImportsStoreNothing()
    {
        $object = $this->publishImage( 'refuse' );
        $draft = $object->createNewVersion( false, true, false, false, eZContentObjectVersion::STATUS_INTERNAL_DRAFT );
        $attribute = null;
        foreach ( $draft->contentObjectAttributes() as $candidate )
        {
            if ( $candidate->attribute( 'contentclass_attribute_identifier' ) === 'image' )
                $attribute = $candidate;
        }
        $this->assertNotNull( $attribute );
        $handler = $attribute->attribute( 'content' );
        $before = $this->imageRows( $object, $draft->attribute( 'version' ) );

        $workDir = sys_get_temp_dir() . '/' . uniqid( 'imgrefuse', true );
        mkdir( $workDir );
        $htmlFile = $workDir . '/page.html';
        file_put_contents( $htmlFile, '<html><body>hello</body></html>' );
        $pngAsHtml = $workDir . '/png-page.html';
        copy( $this->fixturePath(), $pngAsHtml );
        $filesBefore = $this->storedFilesNamed( 'refuse' );
        try
        {
            $this->assertFalse( $handler->initializeFromFile( $htmlFile, '', 'page.html' ) );
            $this->assertFalse( $handler->initializeFromFile( $pngAsHtml, '', 'page.html' ) );
        }
        finally
        {
            @unlink( $htmlFile );
            @unlink( $pngAsHtml );
            @rmdir( $workDir );
        }

        $this->assertSame( $filesBefore, $this->storedFilesNamed( 'refuse' ) );
        $this->assertSame( $before, $this->imageRows( $object, $draft->attribute( 'version' ) ) );
    }

    /**
     * @return string[] sorted paths of the files in the storage of this run whose name contains $part
     */
    protected function storedFilesNamed( string $part ): array
    {
        $storage = eZSys::storageDirectory();
        $found = array();
        if ( is_dir( $storage ) )
        {
            $iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $storage, FilesystemIterator::SKIP_DOTS ) );
            foreach ( $iterator as $file )
            {
                if ( strpos( $file->getFilename(), $part ) !== false )
                    $found[] = $file->getPathname();
            }
        }
        sort( $found );
        return $found;
    }

    public function testFirstPublishMovesAllFiles()
    {
        $object = $this->draftWithImage( 'alpha' );
        $old = $this->makeAlias( $object, 'small' )['url'];
        $oldOriginal = $this->imageHandler( $object )->attribute( 'original' )['url'];
        $this->publishDraft( $object );

        $handler = $this->imageHandler( $object );
        $original = $handler->attribute( 'original' )['url'];
        $small = $handler->aliasList()['small']['url'];
        $this->assertStringStartsWith( 'alpha', basename( $original ) );
        $this->assertStringStartsWith( 'alpha', basename( $small ) );
        $this->assertExists( $original );
        $this->assertExists( $small );
        $this->assertGone( $oldOriginal );
        $this->assertGone( $old );
        $rows = $this->imageRows( $object );
        $this->assertContains( $original, $rows );
        $this->assertContains( $small, $rows );
        $this->assertNotContains( $old, $rows );
        $this->assertSame( array(), $this->errors() );
    }

    public function testFirstPublishForgetsAMissingAlias()
    {
        $object = $this->draftWithImage( 'gamma' );
        $old = $this->makeAlias( $object, 'small' )['url'];
        eZClusterFileHandler::instance( $old )->delete();
        $this->publishDraft( $object );

        foreach ( $this->errors() as $message )
            $this->assertStringNotContainsString( '_small', $message );
        $handler = $this->imageHandler( $object );
        $this->assertArrayNotHasKey( 'small', $handler->aliasList() );
        $this->assertNotContains( $old, $this->imageRows( $object ) );

        $entry = $handler->imageAlias( 'small' );
        $this->assertExists( $entry['url'] );
        $this->assertStringStartsWith( 'gamma', basename( $entry['url'] ) );
    }

    public function testFirstPublishLogsAMissingOriginal()
    {
        $object = $this->draftWithImage( 'epsilon' );
        $oldOriginal = $this->imageHandler( $object )->attribute( 'original' )['url'];
        eZClusterFileHandler::instance( $oldOriginal )->delete();
        $this->publishDraft( $object );

        $found = array_filter( $this->errors(), function ( $message ) use ( $oldOriginal ) {
            return strpos( $message, $oldOriginal ) !== false;
        } );
        $this->assertCount( 1, $found );
        $this->assertSame( $oldOriginal, $this->imageHandler( $object )->aliasList()['original']['url'] );
    }

    public function testRenameLinksAllFiles()
    {
        $object = $this->publishImage( 'beta' );
        $this->makeAlias( $object, 'small' );
        $first = $this->imageHandler( $object );
        $firstOriginal = $first->attribute( 'original' )['url'];
        $firstSmall = $first->aliasList()['small']['url'];
        $this->rename( $object, 'delta' );

        $handler = $this->imageHandler( $object );
        $original = $handler->attribute( 'original' )['url'];
        $small = $handler->aliasList()['small']['url'];
        $this->assertStringStartsWith( 'delta', basename( $original ) );
        $this->assertStringStartsWith( 'delta', basename( $small ) );
        $this->assertExists( $original );
        $this->assertExists( $small );
        $this->assertExists( $firstOriginal );
        $this->assertExists( $firstSmall );
        $this->assertSame( array(), $this->errors() );
    }

    public function testRenameForgetsAMissingAlias()
    {
        $object = $this->publishImage( 'zeta' );
        $small = $this->makeAlias( $object, 'small' )['url'];
        $rowsBefore = $this->imageRows( $object );
        eZClusterFileHandler::instance( $small )->delete();
        $this->rename( $object, 'eta' );

        foreach ( $this->errors() as $message )
            $this->assertStringNotContainsString( '_small', $message );
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $handler = $this->imageHandler( $object );
        $this->assertArrayNotHasKey( 'small', $handler->aliasList() );
        $this->assertStringStartsWith( 'eta', basename( $handler->attribute( 'original' )['url'] ) );
        $rows = $this->imageRows( $object );
        foreach ( $rowsBefore as $row )
            $this->assertContains( $row, $rows );
        foreach ( $rows as $row )
        {
            if ( !in_array( $row, $rowsBefore, true ) )
                $this->assertStringNotContainsString( '_small', $row );
        }
    }

    public function testRenameLogsAMissingOriginal()
    {
        $object = $this->publishImage( 'theta' );
        $oldOriginal = $this->imageHandler( $object )->attribute( 'original' )['url'];
        eZClusterFileHandler::instance( $oldOriginal )->delete();
        $this->rename( $object, 'iota' );

        $found = array_filter( $this->errors(), function ( $message ) use ( $oldOriginal ) {
            return strpos( $message, $oldOriginal ) !== false;
        } );
        $this->assertCount( 1, $found );
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $this->assertSame( $oldOriginal, $this->imageHandler( $object )->attribute( 'original' )['url'] );
    }
}
