<?php
/**
 * File containing the eZFSFileHandlerPurgeTest class.
 *
 * The file system cluster purge is quiet on a missing or empty path, pauses once per batch and reports files it
 * could not delete.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class eZFSFileHandlerPurgeTest extends ezpTestCase
{
    /**
     * The first clear registers the kernel's shutdown and exception handlers (eZExecution);
     * done once here so no test is reported for adding them.
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        eZCache::clearByID( array( 'none' ), array( array( 'id' => 'none', 'name' => 'None', 'tag' => array(), 'path' => 'none',
                                                             'function' => array( __CLASS__, 'returnNothing' ) ) ) );
    }

    public static function returnNothing( $item )
    {
    }

    private $baseDir;
    private $cacheDir;
    private $cacheName;
    private $recorded;
    private $errorReporting;

    public function setUp(): void
    {
        parent::setUp();
        $suffix = getmypid() . '-' . mt_rand();
        $this->baseDir = eZSys::rootDir() . '/var/tests/fs-purge-' . $suffix;
        mkdir( $this->baseDir, 0777, true );
        $this->cacheName = 'fs-purge-' . $suffix;
        $this->cacheDir = eZSys::cacheDirectory() . '/' . $this->cacheName;
        $this->recorded = array();
        // The test bootstrap masks warnings; the recorder needs them reported, and skips those an @ suppressed.
        $this->errorReporting = error_reporting( E_ALL );
    }

    public function tearDown(): void
    {
        error_reporting( $this->errorReporting );
        foreach ( array( $this->baseDir, $this->cacheDir ) as $dir )
        {
            if ( is_dir( $dir ) )
            {
                $this->makeWritable( $dir );
                eZDir::recursiveDelete( $dir );
            }
        }
        parent::tearDown();
    }

    private function makeWritable( $dir )
    {
        @chmod( $dir, 0777 );
        foreach ( (array) glob( $dir . '/*', GLOB_ONLYDIR ) as $sub )
            $this->makeWritable( $sub );
    }

    private function recordErrors()
    {
        $recorded = &$this->recorded;
        set_error_handler( function ( $errno, $errstr ) use ( &$recorded ) {
            if ( $errno & error_reporting() )
                $recorded[] = $errstr;
            return true;
        }, E_DEPRECATED | E_WARNING | E_NOTICE );
    }

    private function isRoot()
    {
        return function_exists( 'posix_geteuid' ) && posix_geteuid() === 0;
    }

    public function testMissingPathIsQuiet()
    {
        $args = array();
        $this->recordErrors();
        $handler = new eZFSFileHandler( $this->baseDir . '/does-not-exist' );
        $result = $handler->purge( function ( $file ) use ( &$args ) { $args[] = $file; } );
        restore_error_handler();

        $this->assertTrue( $result );
        $this->assertSame( array(), $this->recorded );
        $this->assertSame( array(), $args );
    }

    public function testEmptyDirectoryIsQuiet()
    {
        $args = array();
        $this->recordErrors();
        $handler = new eZFSFileHandler( $this->baseDir );
        $result = $handler->purge( function ( $file ) use ( &$args ) { $args[] = $file; } );
        restore_error_handler();

        $this->assertTrue( $result );
        $this->assertSame( array(), $this->recorded );
        $this->assertSame( array(), $args );
    }

    public function testPurgeSingleFile()
    {
        $file = $this->baseDir . '/single.cache';
        file_put_contents( $file, 'x' );
        $handler = new eZFSFileHandler( $file );

        $this->assertTrue( $handler->purge() );
        $this->assertFileDoesNotExist( $file );
    }

    public function testPurgeRemovesNestedFilesAndPassesOnlyStringsToTheCallback()
    {
        mkdir( $this->baseDir . '/a/b', 0777, true );
        file_put_contents( $this->baseDir . '/a/one.cache', 'x' );
        file_put_contents( $this->baseDir . '/a/b/two.cache', 'x' );
        $args = array();
        $handler = new eZFSFileHandler( $this->baseDir );

        $this->assertTrue( $handler->purge( function ( $file ) use ( &$args ) { $args[] = $file; } ) );
        $this->assertFileDoesNotExist( $this->baseDir . '/a/one.cache' );
        $this->assertFileDoesNotExist( $this->baseDir . '/a/b/two.cache' );
        foreach ( $args as $arg )
            $this->assertIsString( $arg );
    }

    public function testPacesPerBatch()
    {
        for ( $i = 0; $i < 20; ++$i )
            file_put_contents( $this->baseDir . '/f' . $i . '.cache', 'x' );
        $handler = new eZFSFileHandler( $this->baseDir );

        $start = microtime( true );
        $result = $handler->purge( false, 100000, 10 );
        $elapsed = microtime( true ) - $start;

        $this->assertTrue( $result );
        // 20 files in batches of 10 pause twice (0.2 s); pausing after every file would take about 2 s.
        $this->assertLessThan( 0.8, $elapsed );
    }

    public function testUndeletableFileIsReported()
    {
        if ( $this->isRoot() )
            $this->markTestSkipped( 'The superuser can delete from a read-only directory.' );
        if ( PHP_OS_FAMILY === 'Windows' )
            $this->markTestSkipped( 'A read-only directory does not stop a delete on Windows.' );
        $dir = $this->baseDir . '/locked';
        mkdir( $dir );
        $file = $dir . '/stays.cache';
        file_put_contents( $file, 'x' );
        chmod( $dir, 0555 );
        try
        {
            $this->recordErrors();
            $handler = new eZFSFileHandler( $file );
            $result = $handler->purge();
            restore_error_handler();
            $this->assertFalse( $result );
            $this->assertFileExists( $file );
        }
        finally
        {
            chmod( $dir, 0777 );
        }
    }

    public function testClearItemReportsAFailedPurge()
    {
        if ( $this->isRoot() )
            $this->markTestSkipped( 'The superuser can delete from a read-only directory.' );
        if ( PHP_OS_FAMILY === 'Windows' )
            $this->markTestSkipped( 'A read-only directory does not stop a delete on Windows.' );
        mkdir( $this->cacheDir, 0777, true );
        file_put_contents( $this->cacheDir . '/stays.cache', 'x' );
        chmod( $this->cacheDir, 0555 );
        $item = array( 'id' => 'test-purge', 'name' => 'Test', 'tag' => array(),
                       'path' => $this->cacheName, 'is-clustered' => true );
        try
        {
            if ( !( eZClusterFileHandler::instance( $this->cacheDir ) instanceof eZFSFileHandler ) )
                $this->markTestSkipped( 'The cluster handler of this installation is not the file system one.' );
            $this->recordErrors();
            $result = eZCache::clearItem( $item, true );
            restore_error_handler();
            $this->assertFalse( $result );
            $this->assertFileExists( $this->cacheDir . '/stays.cache' );
        }
        finally
        {
            chmod( $this->cacheDir, 0777 );
        }
    }
}
