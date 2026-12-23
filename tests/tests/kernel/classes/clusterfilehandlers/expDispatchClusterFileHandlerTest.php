<?php
/**
 * expDispatchClusterFileHandler: which paths are cache paths, and that every operation reaches the handler of its
 * side, with two file handlers (subclasses of eZFSFileHandler that note the paths they were given) as cache and
 * storage handler. No database.
 *
 *   php vendor/bin/phpunit tests/tests/kernel/classes/clusterfilehandlers/expDispatchClusterFileHandlerTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expDispatchTestCacheHandler extends eZFSFileHandler
{
    public static $calls = array();

    public function fileStoreContents( $filePath, $contents, $scope = false, $datatype = false )
    {
        self::$calls[] = "storeContents $filePath";
        return parent::fileStoreContents( $filePath, $contents, $scope, $datatype );
    }

    public function fileDeleteByWildcard( $wildcard )
    {
        self::$calls[] = "deleteByWildcard $wildcard";
        return parent::fileDeleteByWildcard( $wildcard );
    }

    public function fileDeleteByDirList( $dirList, $commonPath, $commonSuffix )
    {
        self::$calls[] = 'deleteByDirList ' . implode( ',', $dirList );
        return parent::fileDeleteByDirList( $dirList, $commonPath, $commonSuffix );
    }

    public function fileDelete( $path, $fnamePart = false )
    {
        self::$calls[] = "delete $path";
        return parent::fileDelete( $path, $fnamePart );
    }
}

class expDispatchTestStorageHandler extends expDispatchTestCacheHandler
{
    public static $calls = array();

    public function fileStoreContents( $filePath, $contents, $scope = false, $datatype = false )
    {
        self::$calls[] = "storeContents $filePath";
        return eZFSFileHandler::fileStoreContents( $filePath, $contents, $scope, $datatype );
    }

    public function fileDeleteByWildcard( $wildcard )
    {
        self::$calls[] = "deleteByWildcard $wildcard";
        return eZFSFileHandler::fileDeleteByWildcard( $wildcard );
    }

    public function fileDeleteByDirList( $dirList, $commonPath, $commonSuffix )
    {
        self::$calls[] = 'deleteByDirList ' . implode( ',', $dirList );
        return eZFSFileHandler::fileDeleteByDirList( $dirList, $commonPath, $commonSuffix );
    }

    public function fileDelete( $path, $fnamePart = false )
    {
        self::$calls[] = "delete $path";
        return eZFSFileHandler::fileDelete( $path, $fnamePart );
    }

    public function applyServerUri( $filePath )
    {
        return 'https://cdn.example.com/' . $filePath;
    }
}

class expDispatchClusterFileHandlerTest extends ezpTestCase
{
    /** @var string */
    private $varDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->varDir = 'var/tmp/dispatch-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        ezpINIHelper::setINISetting( 'file.ini', 'ClusteringSettings', 'FileHandler', 'expDispatchClusterFileHandler' );
        ezpINIHelper::setINISetting( 'file.ini', 'DispatchClusteringSettings', 'CacheHandler', 'expDispatchTestCacheHandler' );
        ezpINIHelper::setINISetting( 'file.ini', 'DispatchClusteringSettings', 'StorageHandler', 'expDispatchTestStorageHandler' );
        ezpINIHelper::setINISetting( 'file.ini', 'DispatchClusteringSettings', 'PublicCacheDirectories', array( 'public', 'texttoimage' ) );
        expDispatchClusterFileHandler::reset();
        eZClusterFileHandler::resetHandler();
        expDispatchTestCacheHandler::$calls = array();
        expDispatchTestStorageHandler::$calls = array();
    }

    protected function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        expDispatchClusterFileHandler::reset();
        eZClusterFileHandler::resetHandler();
        if ( is_dir( $this->varDir ) )
            eZDir::recursiveDelete( $this->varDir );
        parent::tearDown();
    }

    public static function paths()
    {
        return array(
            'view cache' => array( 'var/site/cache/content/site/full/1-2-3.cache', true ),
            'template block' => array( 'var/site/cache/template-block/1/2/3/x.cache', true ),
            'global cache' => array( 'var/cache/ini/site.ini-123.php', true ),
            'expiry' => array( 'var/site/cache/expiry.php', true ),
            'leading ./' => array( './var/site/cache/user-info-cache/1.php', true ),
            'other site cache' => array( 'var/other/cache/content/x.cache', true ),
            'image' => array( 'var/site/storage/images/a/b.png', false ),
            'original' => array( 'var/site/storage/original/application/x.pdf', false ),
            'packed js' => array( 'var/site/cache/public/javascript/abc.js', false ),
            'text to image' => array( 'var/site/cache/texttoimage/x.png', false ),
            'cache-like name' => array( 'var/site/storage/cache/x', false ),
            'empty' => array( '', false ),
        );
    }

    /**
     * @dataProvider paths
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('paths')]
    public function testIsCachePath( $path, $expected )
    {
        $this->assertSame( $expected, expDispatchClusterFileHandler::isCachePath( $path, 'var/site/cache', array( 'public', 'texttoimage' ) ), $path );
    }

    public function testACacheDirectoryOutsideVarIsACachePathToo()
    {
        $this->assertTrue( expDispatchClusterFileHandler::isCachePath( 'var_cache/site/cache/x.php', 'var_cache/site/cache', array() ) );
        $this->assertFalse( expDispatchClusterFileHandler::isCachePath( 'var_cache/site/cache/public/x.js', 'var_cache/site/cache', array( 'public' ) ) );
    }

    public function testInstancesGetTheHandlerOfTheirSide()
    {
        $cache = eZClusterFileHandler::instance( $this->varDir . '/cache/content/x.cache' );
        $this->assertInstanceOf( 'expDispatchClusterFileHandler', $cache );
        $this->assertFalse( expDispatchClusterFileHandler::isCachePath( $this->varDir . '/cache/content/x.cache', 'var/site/cache' ) );

        $cacheDir = eZSys::cacheDirectory();
        $inCache = eZClusterFileHandler::instance( $cacheDir . '/content/x.cache' );
        $this->assertSame( 'expDispatchTestCacheHandler', get_class( $inCache->innerHandler() ) );
        $this->assertSame( $cacheDir . '/content/x.cache', $inCache->filePath );

        $stored = eZClusterFileHandler::instance( 'var/site/storage/images/a.png' );
        $this->assertSame( 'expDispatchTestStorageHandler', get_class( $stored->innerHandler() ) );

        $global = eZClusterFileHandler::instance();
        $this->assertFalse( $global->filePath, 'the instance without a path has none' );
    }

    public function testRoundTripsGoToTheirSide()
    {
        $cachePath = eZSys::cacheDirectory() . '/dispatch-test-' . getmypid() . '/a.cache';
        $storagePath = $this->varDir . '/storage/images/a.png';
        $handler = eZClusterFileHandler::instance();
        $handler->fileStoreContents( $cachePath, 'cached' );
        $handler->fileStoreContents( $storagePath, 'image' );
        $this->assertSame( array( "storeContents $cachePath" ), expDispatchTestCacheHandler::$calls );
        $this->assertSame( array( "storeContents $storagePath" ), expDispatchTestStorageHandler::$calls );

        $this->assertSame( 'cached', eZClusterFileHandler::instance( $cachePath )->fetchContents() );
        $this->assertTrue( $handler->fileExists( $storagePath ) );
        $this->assertSame( 'https://cdn.example.com/' . $storagePath, $handler->applyServerUri( $storagePath ) );

        $generated = eZClusterFileHandler::instance( eZSys::cacheDirectory() . '/dispatch-test-' . getmypid() . '/b.cache' )->processCache(
            array( $this, 'retrieveNothing' ),
            array( $this, 'generateMade' )
        );
        $this->assertSame( 'made', $generated );

        eZDir::recursiveDelete( eZSys::cacheDirectory() . '/dispatch-test-' . getmypid() );
    }

    /** processCache() retrieve callback: no usable file yet */
    public function retrieveNothing( $path )
    {
        return new eZClusterFileFailure( 1, 'none yet' );
    }

    /** processCache() generate callback */
    public function generateMade( $path )
    {
        return array( 'content' => 'made', 'scope' => 'test', 'binarydata' => 'made' );
    }

    public function testCopyAndMoveAcrossTheBoundary()
    {
        $handler = eZClusterFileHandler::instance();
        $cachePath = eZSys::cacheDirectory() . '/dispatch-test-' . getmypid() . '/c.cache';
        $storagePath = $this->varDir . '/storage/c.bin';
        $handler->fileStoreContents( $storagePath, 'payload' );
        expDispatchTestCacheHandler::$calls = array();

        $this->assertNotFalse( $handler->fileCopy( $storagePath, $cachePath ) );
        $this->assertSame( array( "storeContents $cachePath" ), expDispatchTestCacheHandler::$calls, 'written by the cache side' );
        $this->assertSame( 'payload', $handler->fileFetchContents( $cachePath ) );

        $moved = $this->varDir . '/storage/moved.bin';
        $handler->fileMove( $cachePath, $moved );
        $this->assertFalse( $handler->fileExists( $cachePath ) );
        $this->assertSame( 'payload', $handler->fileFetchContents( $moved ) );
        eZDir::recursiveDelete( eZSys::cacheDirectory() . '/dispatch-test-' . getmypid() );
    }

    public function testDeletesByPatternReachTheRightSides()
    {
        $handler = eZClusterFileHandler::instance();
        $cacheDir = eZSys::cacheDirectory();
        $handler->fileDeleteByWildcard( $cacheDir . '/template-block/*' );
        $handler->fileDeleteByWildcard( 'var/site/storage/images/a/*' );
        $this->assertSame( array( "deleteByWildcard $cacheDir/template-block/*" ), expDispatchTestCacheHandler::$calls );
        $this->assertSame( array( 'deleteByWildcard var/site/storage/images/a/*' ), expDispatchTestStorageHandler::$calls );

        expDispatchTestCacheHandler::$calls = expDispatchTestStorageHandler::$calls = array();
        $handler->fileDeleteByWildcard( 'var/*/x*' );
        $this->assertCount( 1, expDispatchTestCacheHandler::$calls, 'a pattern above the cache reaches both sides' );
        $this->assertCount( 1, expDispatchTestStorageHandler::$calls );

        expDispatchTestCacheHandler::$calls = expDispatchTestStorageHandler::$calls = array();
        $handler->fileDeleteByDirList( array( 'full', 'line' ), $cacheDir . '/content/site', '1-' );
        $this->assertSame( array( 'deleteByDirList full,line' ), expDispatchTestCacheHandler::$calls );
        $this->assertSame( array(), expDispatchTestStorageHandler::$calls );

        $handler->fileDelete( 'var/site/storage/images/a', 'b' );
        $this->assertSame( array( 'delete var/site/storage/images/a' ), expDispatchTestStorageHandler::$calls );
    }

    public function testSubtreeCacheBlocksExpireByTheSubtreeModification()
    {
        // eZSubtreeCache deletes subtree caches only through an eZFSFileHandler, so with the dispatcher (whatever
        // its cache side) a subtree_expiry block has only modified_subnode to expire by, as on the DFS handler
        $handler = eZClusterFileHandler::instance( eZSys::cacheDirectory() . '/template-block/subtree/2/x.cache' );
        $this->assertInstanceOf( 'expDispatchClusterFileHandler', $handler );
        $this->assertTrue( eZTemplateCacheBlock::expiresBySubtreeModification( $handler ) );
        $this->assertFalse( eZTemplateCacheBlock::expiresBySubtreeModification( new eZFSFileHandler( 'var/x.cache' ) ) );
    }

    public function testTheStorageHandlerDecidesWhereThePublicCachesAre()
    {
        $this->assertSame( 'expDispatchTestStorageHandler', expVelocity::storageHandler( eZINI::instance( 'file.ini' ) ) );
        ezpINIHelper::setINISetting( 'file.ini', 'DispatchClusteringSettings', 'StorageHandler', 'eZDFSFileHandler' );
        $this->assertSame( 'eZDFSFileHandler', expVelocity::storageHandler( eZINI::instance( 'file.ini' ) ) );
        ezpINIHelper::setINISetting( 'file.ini', 'ClusteringSettings', 'FileHandler', 'eZDFSFileHandler' );
        $this->assertSame( 'eZDFSFileHandler', expVelocity::storageHandler( eZINI::instance( 'file.ini' ) ) );
        ezpINIHelper::setINISetting( 'file.ini', 'ClusteringSettings', 'FileHandler', 'eZFSFileHandler' );
        $this->assertSame( 'eZFSFileHandler', expVelocity::storageHandler( eZINI::instance( 'file.ini' ) ) );
    }

    public function testVelocityServesThePublicCachesFromTheMountBehindTheDispatcher()
    {
        $mount = getcwd() . '/' . $this->varDir . '/mount';
        eZDir::mkdir( $mount, false, true );
        ezpINIHelper::setINISetting( 'file.ini', 'DispatchClusteringSettings', 'StorageHandler', 'eZDFSFileHandler' );
        ezpINIHelper::setINISetting( 'file.ini', 'eZDFSClusteringSettings', 'MountPointPath', $mount );
        $dirs = array_column( ( new expVelocity() )->staticRoots(), 'dir' );
        $this->assertContains( $mount, $dirs );
    }

    public function testAHandlerNamingItselfIsRefused()
    {
        ezpINIHelper::setINISetting( 'file.ini', 'DispatchClusteringSettings', 'CacheHandler', 'expDispatchClusterFileHandler' );
        expDispatchClusterFileHandler::reset();
        $this->expectException( RuntimeException::class );
        expDispatchClusterFileHandler::settings();
    }
}
