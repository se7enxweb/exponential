<?php
/**
 * File containing the eZMutexMetaTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

/**
 * Stream wrapper double: a path listed in $vanished passes the quiet existence
 * check but cannot be opened for reading, as a file deleted between the two calls.
 */
class eZMutexMetaTestVanishingWrapper
{
    public static $vanished = array();

    public $context;

    private $handle;

    private static function real( $url )
    {
        return substr( $url, strlen( 'ezmutexmetatest://' ) );
    }

    public function url_stat( $path, $flags )
    {
        $real = self::real( $path );
        if ( isset( self::$vanished[$real] ) )
        {
            return array( 'mode' => 0100644, 'size' => 1, 'mtime' => time() );
        }
        return @stat( $real );
    }

    public function stream_open( $path, $mode, $options, &$openedPath )
    {
        $real = self::real( $path );
        if ( $mode[0] === 'r' && isset( self::$vanished[$real] ) )
        {
            return false;
        }
        $this->handle = @fopen( $real, $mode );
        return $this->handle !== false;
    }

    public function stream_read( $count )
    {
        return fread( $this->handle, $count );
    }

    public function stream_write( $data )
    {
        return fwrite( $this->handle, $data );
    }

    public function stream_eof()
    {
        return feof( $this->handle );
    }

    public function stream_close()
    {
        fclose( $this->handle );
    }

    public function stream_stat()
    {
        return fstat( $this->handle );
    }

    public function rename( $from, $to )
    {
        unset( self::$vanished[self::real( $to )] );
        return rename( self::real( $from ), self::real( $to ) );
    }

    public function unlink( $path )
    {
        return unlink( self::real( $path ) );
    }
}

class eZMutexMetaTestProbe
{
    public static $woken = false;

    public function __wakeup()
    {
        self::$woken = true;
    }

    public function __destruct()
    {
        self::$woken = true;
    }
}

class eZMutexMetaTest extends ezpTestCase
{
    private $dir;

    private $errorReporting;

    protected function setUp(): void
    {
        parent::setUp();
        // The test bootstrap masks warnings; the checks below need them reported.
        $this->errorReporting = error_reporting( E_ALL );
        if ( !in_array( 'ezmutexmetatest', stream_get_wrappers(), true ) )
        {
            stream_wrapper_register( 'ezmutexmetatest', 'eZMutexMetaTestVanishingWrapper' );
        }
        $this->dir = sys_get_temp_dir() . '/ezmutexmetatest-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir );
        eZMutexMetaTestVanishingWrapper::$vanished = array();
        clearstatcache();
        eZMutexMetaTestProbe::$woken = false;
    }

    protected function tearDown(): void
    {
        foreach ( glob( $this->dir . '/*' ) as $file )
        {
            unlink( $file );
        }
        rmdir( $this->dir );
        eZMutexMetaTestVanishingWrapper::$vanished = array();
        error_reporting( $this->errorReporting );
        parent::tearDown();
    }

    private function mutex( $metaFile )
    {
        $mutex = ( new ReflectionClass( 'eZMutex' ) )->newInstanceWithoutConstructor();
        $mutex->MetaFileName = $metaFile;
        return $mutex;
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

    public function testAVanishedMetaFileReadsAsNoValue()
    {
        $path = $this->dir . '/meta';
        eZMutexMetaTestVanishingWrapper::$vanished[$path] = true;
        $mutex = $this->mutex( 'ezmutexmetatest://' . $path );
        $value = 'unset';
        $errors = $this->errorsDuring( function () use ( $mutex, &$value )
        {
            $value = $mutex->meta( 'pid' );
        } );
        $this->assertNull( $value );
        $this->assertSame( array(), $errors );
    }

    public function testSetMetaAfterTheFileVanishedWritesOnlyItsValue()
    {
        $path = $this->dir . '/meta';
        eZMutexMetaTestVanishingWrapper::$vanished[$path] = true;
        $mutex = $this->mutex( 'ezmutexmetatest://' . $path );
        $errors = $this->errorsDuring( function () use ( $mutex )
        {
            $mutex->setMeta( 'pid', 4711 );
        } );
        $this->assertSame( array(), $errors );
        $this->assertSame( array( 'pid' => 4711 ), unserialize( file_get_contents( $path ) ) );
    }

    public function testACorruptMetaFileReadsAsNoValue()
    {
        $path = $this->dir . '/meta';
        $contents = array( 'garbage', 'b:0;', 's:3:"abc";', serialize( new eZMutexMetaTestProbe() ) );
        eZMutexMetaTestProbe::$woken = false;
        foreach ( $contents as $content )
        {
            file_put_contents( $path, $content );
            clearstatcache();
            $mutex = $this->mutex( $path );
            $value = 'unset';
            $errors = $this->errorsDuring( function () use ( $mutex, &$value )
            {
                $value = $mutex->meta( 'pid' );
            } );
            $this->assertNull( $value, $content );
            $this->assertSame( array(), $errors, $content );
            $this->assertFalse( eZMutexMetaTestProbe::$woken, $content );
        }

        file_put_contents( $path, 'b:0;' );
        $mutex = $this->mutex( $path );
        $errors = $this->errorsDuring( function () use ( $mutex )
        {
            $mutex->setMeta( 'pid', 1 );
        } );
        $this->assertSame( array(), $errors );
        $this->assertSame( array( 'pid' => 1 ), unserialize( file_get_contents( $path ) ) );
    }

    public function testAnObjectInsideTheMetadataIsNotRestored()
    {
        $path = $this->dir . '/meta';
        file_put_contents( $path, serialize( array( 'pid' => 42, 'x' => new eZMutexMetaTestProbe() ) ) );
        eZMutexMetaTestProbe::$woken = false;
        $mutex = $this->mutex( $path );
        $this->assertSame( 42, $mutex->meta( 'pid' ) );
        $this->assertFalse( eZMutexMetaTestProbe::$woken );
    }

    public function testMetadataRoundTrip()
    {
        $path = $this->dir . '/meta';
        $mutex = $this->mutex( $path );
        $mutex->setMeta( 'pid', 42 );
        $mutex->setMeta( 'timestamp', 1700000000 );
        $this->assertSame( 42, $mutex->meta( 'pid' ) );
        $this->assertSame( 1700000000, $mutex->meta( 'timestamp' ) );

        unlink( $path );
        clearstatcache();
        $value = 'unset';
        $errors = $this->errorsDuring( function () use ( $mutex, &$value )
        {
            $value = $mutex->meta( 'pid' );
        } );
        $this->assertNull( $value );
        $this->assertSame( array(), $errors );
    }
}
