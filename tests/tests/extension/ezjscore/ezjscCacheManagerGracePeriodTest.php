<?php
/**
 * Clearing the packed scripts and style sheets (cache id ezjscore-packer) keeps the files younger than
 * ezjscore.ini [Packer] ClearGracePeriod, so a page cached shortly before the clear -- on this server or on another
 * node of a cluster that shares the storage -- still finds the files it names.
 *
 *  GP-01 - gracePeriod(): the setting in seconds; 1 day when not set or not a number; never below 0
 *  GP-02 - on the local file system only files older than the grace period are deleted
 *  GP-03 - clearCache() through eZFSFileHandler keeps young files and removes old ones
 *  GP-04 - ClearGracePeriod=0 deletes every packed file, as before
 *  GP-05 - through a cluster (DFS-like) handler: listed by path, old files deleted, young, expired and foreign kept
 *  GP-06 - clearCache() through a cluster handler (set in file.ini) applies the grace period
 *  GP-07 - a handler that cannot list its files gets false, and clearCache() falls back to deleting every file
 *  GP-08 - an old file that cannot be deleted is reported: clearCache() returns false
 *
 * No database; the cluster handler is a stand-in that keeps its files in memory. The files written are removed.
 *
 * Run: php vendor/bin/phpunit tests/tests/extension/ezjscore/ezjscCacheManagerGracePeriodTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A cluster file handler that keeps name => mtime in memory, as the database of a DFS cluster does */
class ezjscGracePeriodTestClusterHandler
{
    /** @var array name => mtime; a negative mtime is a file the cluster expired */
    public static $files = array();
    /** @var array what was deleted, by method */
    public static $deleted = array();
    /** @var bool whether getFileList() can list */
    public static $canList = true;

    private $name;

    public function __construct( $filename = false )
    {
        $this->name = $filename;
    }

    public function getFileList( $scopes = false, $excludeScopes = false, $limit = false, $path = false )
    {
        if ( !self::$canList )
            return false;
        $names = array();
        // LIKE 'path%': _ matches any character, which is why the result is checked again by the caller
        $pattern = '#^' . str_replace( '_', '.', preg_quote( (string)$path, '#' ) ) . '#';
        foreach ( self::$files as $name => $mtime )
        {
            if ( preg_match( $pattern, $name ) )
                $names[] = $name;
        }
        // both metadata tables: a name can come twice
        if ( $names )
            $names[] = $names[0];
        return $names;
    }

    public function mtime()
    {
        return isset( self::$files[$this->name] ) ? self::$files[$this->name] : false;
    }

    public function fileDelete( $path, $fnamePart = false )
    {
        self::$deleted[] = array( 'fileDelete', $path );
        if ( isset( self::$files[$path] ) )
            self::$files[$path] = -abs( self::$files[$path] );
    }

    public function fileDeleteByDirList( $dirList, $commonPath, $commonSuffix )
    {
        self::$deleted[] = array( 'fileDeleteByDirList', $commonPath );
        foreach ( self::$files as $name => $mtime )
        {
            foreach ( $dirList as $dir )
            {
                if ( strpos( $name, "$commonPath/$dir/" ) === 0 )
                    self::$files[$name] = -abs( $mtime );
            }
        }
    }
}

class ezjscCacheManagerGracePeriodTest extends PHPUnit\Framework\TestCase
{
    private $cwd;
    /** @var string the cache item's path below the cache directory */
    private $itemPath;
    /** @var string */
    private $dir;

    /** The cluster file handler registers eZExecution's shutdown and exception handlers on first use: once, here */
    public static function setUpBeforeClass(): void
    {
        eZClusterFileHandler::instance( eZSys::cacheDirectory() . '/public/javascript/warm-up.js' );
    }

    protected function setUp(): void
    {
        $this->cwd = getcwd();
        chdir( dirname( __DIR__, 4 ) );
        $this->itemPath = 'ezjsc-grace-test-' . getmypid();
        $this->dir = eZSys::cacheDirectory() . '/' . $this->itemPath;
        ezjscGracePeriodTestClusterHandler::$files = array();
        ezjscGracePeriodTestClusterHandler::$deleted = array();
        ezjscGracePeriodTestClusterHandler::$canList = true;
    }

    protected function tearDown(): void
    {
        if ( is_dir( $this->dir ) )
            eZDir::recursiveDelete( $this->dir );
        ezpINIHelper::restoreINISettings();
        eZClusterFileHandler::$globalHandler = null;
        chdir( $this->cwd );
    }

    private function setGrace( $value )
    {
        if ( $value === null )
        {
            $ini = eZINI::instance( 'ezjscore.ini' );
            $ini->setReadOnlySettingsCheck( false );
            ezpINIHelper::setINISetting( 'ezjscore.ini', 'Packer', 'ClearGracePeriod', '' );
            $ini->removeSetting( 'Packer', 'ClearGracePeriod' );
            return;
        }
        ezpINIHelper::setINISetting( 'ezjscore.ini', 'Packer', 'ClearGracePeriod', (string)$value );
    }

    /** Writes the packed files: name => age in seconds */
    private function writeFiles( array $files )
    {
        foreach ( $files as $name => $age )
        {
            $file = $this->dir . '/' . $name;
            eZDir::mkdir( dirname( $file ), false, true );
            file_put_contents( $file, '/* packed */' );
            touch( $file, time() - $age );
        }
    }

    private function useClusterHandler()
    {
        ezpINIHelper::setINISetting( 'file.ini', 'ClusteringSettings', 'FileHandler', 'ezjscGracePeriodTestClusterHandler' );
        eZClusterFileHandler::$globalHandler = null;
    }

    /** GP-01 */
    public function testGracePeriodSetting()
    {
        $this->setGrace( 3600 );
        $this->assertSame( 3600, ezjscCacheManager::gracePeriod() );
        $this->setGrace( 0 );
        $this->assertSame( 0, ezjscCacheManager::gracePeriod() );
        $this->setGrace( -5 );
        $this->assertSame( 0, ezjscCacheManager::gracePeriod() );
        $this->setGrace( 'one day' );
        $this->assertSame( 86400, ezjscCacheManager::gracePeriod() );
        $this->setGrace( null );
        $this->assertSame( 86400, ezjscCacheManager::gracePeriod(), 'not set: one day' );
    }

    /** GP-02 */
    public function testLocalClearKeepsYoungFiles()
    {
        $this->writeFiles( array( 'stylesheets/old.css' => 2 * 86400, 'stylesheets/young.css' => 60,
                                  'javascript/old.js' => 90000, 'javascript/young.js' => 0, 'other/old.txt' => 2 * 86400 ) );
        $r = ezjscCacheManager::clearLocalOlderThan( $this->dir, array( 'javascript', 'stylesheets' ), time() - 86400 );
        $this->assertSame( array( 'removed' => 2, 'kept' => 2, 'failed' => array() ), $r );
        $this->assertFileDoesNotExist( $this->dir . '/stylesheets/old.css' );
        $this->assertFileDoesNotExist( $this->dir . '/javascript/old.js' );
        $this->assertFileExists( $this->dir . '/stylesheets/young.css' );
        $this->assertFileExists( $this->dir . '/javascript/young.js' );
        $this->assertFileExists( $this->dir . '/other/old.txt', 'only the packer directories' );
    }

    /** GP-03 */
    public function testClearCacheOnTheLocalFileSystemKeepsYoungFiles()
    {
        $this->setGrace( 86400 );
        $this->assertInstanceOf( 'eZFSFileHandler', eZClusterFileHandler::instance() );
        $this->writeFiles( array( 'stylesheets/old.css' => 2 * 86400, 'stylesheets/young.css' => 3600 ) );
        $this->assertTrue( ezjscCacheManager::clearCache( array( 'path' => $this->itemPath ) ) );
        $this->assertFileDoesNotExist( $this->dir . '/stylesheets/old.css' );
        $this->assertFileExists( $this->dir . '/stylesheets/young.css' );
    }

    /** GP-08 - an old file that cannot be deleted is reported: clearCache() returns false, so the clear fails */
    public function testAFileThatCannotBeDeletedIsReported()
    {
        if ( function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 )
            $this->markTestSkipped( 'root deletes from a read-only directory' );
        $this->setGrace( 86400 );
        $this->writeFiles( array( 'stylesheets/old.css' => 2 * 86400 ) );
        chmod( $this->dir . '/stylesheets', 0555 );
        try
        {
            $r = ezjscCacheManager::clearLocalOlderThan( $this->dir, array( 'stylesheets' ), time() - 86400 );
            $this->assertSame( array( $this->dir . '/stylesheets/old.css' ), $r['failed'] );
            $this->assertFalse( ezjscCacheManager::clearCache( array( 'path' => $this->itemPath ) ) );
        }
        finally
        {
            chmod( $this->dir . '/stylesheets', 0755 );
        }
    }

    /** GP-04 */
    public function testZeroDeletesEverything()
    {
        $this->setGrace( 0 );
        $this->writeFiles( array( 'stylesheets/old.css' => 2 * 86400, 'stylesheets/young.css' => 0, 'javascript/young.js' => 0 ) );
        eZCacheTrash::begin();
        try
        {
            ezjscCacheManager::clearCache( array( 'path' => $this->itemPath ) );
        }
        finally
        {
            eZCacheTrash::end();
        }
        $this->assertFileDoesNotExist( $this->dir . '/stylesheets/young.css' );
        $this->assertFileDoesNotExist( $this->dir . '/stylesheets/old.css' );
        $this->assertFileDoesNotExist( $this->dir . '/javascript/young.js' );
    }

    /** GP-05 */
    public function testClusteredClearKeepsYoungFiles()
    {
        $now = time();
        $base = 'var/site/cache/public';
        ezjscGracePeriodTestClusterHandler::$files = array(
            "$base/stylesheets/old.css" => $now - 2 * 86400,
            "$base/stylesheets/young.css" => $now - 60,
            "$base/javascript/old.js" => $now - 86401,
            "$base/javascript/expired.js" => -( $now - 5 * 86400 ),
            // matched by LIKE 'var/site/cache/public/javascript/%' only because _ matches any character
            'var/siteXcache/public/javascript/foreign.js' => $now - 5 * 86400,
            "$base/other/old.txt" => $now - 5 * 86400,
        );
        $handler = new ezjscGracePeriodTestClusterHandler();
        $open = function ( $name ) {
            return new ezjscGracePeriodTestClusterHandler( $name );
        };
        $r = ezjscCacheManager::clearClusteredOlderThan( $handler, $base, array( 'javascript', 'stylesheets' ), $now - 86400, $open );
        $this->assertSame( array( 'removed' => 2, 'kept' => 1 ), $r );
        $this->assertSame( array( array( 'fileDelete', "$base/javascript/old.js" ), array( 'fileDelete', "$base/stylesheets/old.css" ) ),
                           ezjscGracePeriodTestClusterHandler::$deleted );
        $this->assertGreaterThan( 0, ezjscGracePeriodTestClusterHandler::$files["$base/stylesheets/young.css"] );
        $this->assertGreaterThan( 0, ezjscGracePeriodTestClusterHandler::$files['var/siteXcache/public/javascript/foreign.js'] );
        $this->assertGreaterThan( 0, ezjscGracePeriodTestClusterHandler::$files["$base/other/old.txt"] );
    }

    /** GP-06 */
    public function testClearCacheThroughAClusterHandler()
    {
        $this->setGrace( 86400 );
        $this->useClusterHandler();
        $this->assertInstanceOf( 'ezjscGracePeriodTestClusterHandler', eZClusterFileHandler::instance() );
        $now = time();
        $old = $this->dir . '/stylesheets/old.css';
        $young = $this->dir . '/stylesheets/young.css';
        ezjscGracePeriodTestClusterHandler::$files = array( $old => $now - 2 * 86400, $young => $now - 3600 );
        ezjscCacheManager::clearCache( array( 'path' => $this->itemPath ) );
        $this->assertSame( array( array( 'fileDelete', $old ) ), ezjscGracePeriodTestClusterHandler::$deleted );
        $this->assertGreaterThan( 0, ezjscGracePeriodTestClusterHandler::$files[$young] );

        // 0: one delete of both directories, as before
        $this->setGrace( 0 );
        ezjscGracePeriodTestClusterHandler::$deleted = array();
        ezjscCacheManager::clearCache( array( 'path' => $this->itemPath ) );
        $this->assertSame( array( array( 'fileDeleteByDirList', $this->dir ) ), ezjscGracePeriodTestClusterHandler::$deleted );
        $this->assertLessThan( 0, ezjscGracePeriodTestClusterHandler::$files[$young] );
    }

    /** GP-07 */
    public function testAHandlerThatCannotListFallsBackToDeletingEverything()
    {
        ezjscGracePeriodTestClusterHandler::$canList = false;
        $this->assertFalse( ezjscCacheManager::clearClusteredOlderThan( new ezjscGracePeriodTestClusterHandler(), 'var/x', array( 'javascript' ), time() ) );

        $this->setGrace( 86400 );
        $this->useClusterHandler();
        ezjscGracePeriodTestClusterHandler::$files = array( $this->dir . '/javascript/young.js' => time() );
        ezjscCacheManager::clearCache( array( 'path' => $this->itemPath ) );
        $this->assertSame( array( array( 'fileDeleteByDirList', $this->dir ) ), ezjscGracePeriodTestClusterHandler::$deleted );
    }
}
