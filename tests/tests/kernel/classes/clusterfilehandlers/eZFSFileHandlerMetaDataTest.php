<?php
/**
 * File containing the eZFSFileHandlerMetaDataTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

/**
 * Stream wrapper double: the quiet existence check (as file_exists() asks) finds
 * a file, every other stat fails, as for a file deleted between the two calls.
 */
class eZFSFileHandlerMetaDataTestVanishingWrapper
{
    public $context;

    public function url_stat( $path, $flags )
    {
        if ( $flags & STREAM_URL_STAT_QUIET )
        {
            return array( 'mode' => 0100644, 'size' => 5, 'mtime' => 1700000000 );
        }
        return false;
    }
}

class eZFSFileHandlerMetaDataTest extends ezpTestCase
{
    private $dir;

    private $errorReporting;

    protected function setUp(): void
    {
        parent::setUp();
        // The test bootstrap masks warnings; the checks below need them reported.
        $this->errorReporting = error_reporting( E_ALL );
        if ( !in_array( 'ezfsmetadatatest', stream_get_wrappers(), true ) )
        {
            stream_wrapper_register( 'ezfsmetadatatest', 'eZFSFileHandlerMetaDataTestVanishingWrapper' );
        }
        $this->dir = sys_get_temp_dir() . '/ezfsmetadatatest-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir );
        clearstatcache();
    }

    protected function tearDown(): void
    {
        foreach ( glob( $this->dir . '/*' ) as $file )
        {
            unlink( $file );
        }
        rmdir( $this->dir );
        clearstatcache();
        error_reporting( $this->errorReporting );
        parent::tearDown();
    }

    private function errorsDuring( $callable )
    {
        $errors = array();
        set_error_handler( function ( $level, $message ) use ( &$errors )
        {
            if ( $level & error_reporting() )
            {
                $errors[] = $message;
            }
            return true;
        } );
        try
        {
            $callable();
        }
        finally
        {
            restore_error_handler();
        }
        return $errors;
    }

    private function assertAbsent( $path )
    {
        $handler = null;
        $errors = $this->errorsDuring( function () use ( $path, &$handler )
        {
            $handler = new eZFSFileHandler( $path );
        } );
        $this->assertFalse( $handler->stat() );
        $this->assertFalse( $handler->exists() );
        $this->assertNull( $handler->size() );
        $this->assertNull( $handler->mtime() );
        $this->assertSame( array(), $errors );
    }

    /**
     * Models the window between an existence check and the read.
     */
    public function testAFileRemovedDuringTheReadIsReportedAbsent()
    {
        $this->assertAbsent( 'ezfsmetadatatest://' . uniqid( 'vanished' ) );
    }

    public function testAMissingFileIsReportedAbsent()
    {
        $this->assertAbsent( $this->dir . '/missing' );
    }

    public function testAnExistingFileReportsSizeAndModificationTime()
    {
        $file = $this->dir . '/present';
        file_put_contents( $file, 'hello' );
        touch( $file, 1700000000 );
        clearstatcache();
        $handler = new eZFSFileHandler( $file );
        $this->assertSame( 5, $handler->size() );
        $this->assertSame( 1700000000, $handler->mtime() );
        $this->assertTrue( $handler->exists() );
    }

    public function testAReloadAfterRemovalReportsAbsent()
    {
        $file = $this->dir . '/removed';
        file_put_contents( $file, 'hello' );
        $handler = new eZFSFileHandler( $file );
        $this->assertTrue( $handler->exists() );
        unlink( $file );
        $errors = $this->errorsDuring( function () use ( $handler )
        {
            $handler->loadMetaData( true );
        } );
        $this->assertFalse( $handler->exists() );
        $this->assertFalse( $handler->stat() );
        $this->assertSame( array(), $errors );
    }
}
