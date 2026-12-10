<?php
/**
 * File containing the eZFileHandlerCopyTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

/**
 * Stream wrapper that can run out of space, fail writes and fail reads.
 */
class eZFileHandlerCopyTestStream
{
    public static $writeLimit = null;
    public static $writeFails = false;
    public static $readFailsAfter = null;
    public static $written = 0;
    public static $opened = array();
    public static $unlinked = array();
    public static $chmodded = array();

    public $context;
    private $path;
    private $writing = false;
    private $position = 0;

    public static function reset()
    {
        self::$writeLimit = null;
        self::$writeFails = false;
        self::$readFailsAfter = null;
        self::$written = 0;
        self::$opened = array();
        self::$unlinked = array();
        self::$chmodded = array();
    }

    public function stream_open( $path, $mode, $options, &$openedPath )
    {
        $this->path = $path;
        $this->writing = strpbrk( $mode, 'wax+' ) !== false;
        if ( $this->writing )
            self::$opened[$path] = true;
        return true;
    }

    public function stream_read( $count )
    {
        if ( self::$readFailsAfter !== null && $this->position >= self::$readFailsAfter )
            return false;
        if ( $this->position >= 10000 )
            return '';
        $count = min( $count, 10000 - $this->position );
        $this->position += $count;
        return str_repeat( 'x', $count );
    }

    public function stream_write( $data )
    {
        if ( self::$writeFails )
            return false;
        $length = strlen( $data );
        if ( self::$writeLimit !== null )
        {
            $length = min( $length, max( 0, self::$writeLimit - self::$written ) );
        }
        self::$written += $length;
        return $length;
    }

    public function stream_eof()
    {
        return $this->position >= 10000;
    }

    public function stream_close()
    {
    }

    public function stream_stat()
    {
        return array();
    }

    public function url_stat( $path, $flags )
    {
        if ( !isset( self::$opened[$path] ) )
            return false;
        return array( 'dev' => 0, 'ino' => 0, 'mode' => 0100644, 'size' => 0 );
    }

    public function unlink( $path )
    {
        self::$unlinked[] = $path;
        return true;
    }

    public function stream_metadata( $path, $option, $value )
    {
        self::$chmodded[] = $path;
        return true;
    }
}

class eZFileHandlerCopyTest extends ezpTestCase
{
    private $debug;
    private $dir;

    public static function setUpBeforeClass(): void
    {
        stream_wrapper_register( 'ezfhcopytest', 'eZFileHandlerCopyTestStream' );
    }

    public static function tearDownAfterClass(): void
    {
        stream_wrapper_unregister( 'ezfhcopytest' );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->debug = new eZDebug();
        $this->debug->ShowTypes = eZDebug::SHOW_ALL;
        $GLOBALS['eZDebugGlobalInstance'] = $this->debug;
        $GLOBALS['eZDebugEnabled'] = true;
        $GLOBALS['eZDebugLogOnly'] = false;
        eZDebug::setLogFileEnabled( false );

        eZFileHandlerCopyTestStream::reset();
        $this->dir = sys_get_temp_dir() . '/ezfhcopytest-' . uniqid();
        mkdir( $this->dir, 0777, true );
    }

    protected function tearDown(): void
    {
        $this->removeTree( $this->dir );
        parent::tearDown();
    }

    private function removeTree( $dir )
    {
        if ( !is_dir( $dir ) )
            return;
        foreach ( scandir( $dir ) as $entry )
        {
            if ( $entry === '.' || $entry === '..' )
                continue;
            $path = "$dir/$entry";
            if ( is_dir( $path ) && !is_link( $path ) )
                $this->removeTree( $path );
            else
                unlink( $path );
        }
        rmdir( $dir );
    }

    private function errors(): array
    {
        $errors = array();
        foreach ( $this->debug->DebugStrings as $entry )
        {
            if ( $entry['Level'] == eZDebug::LEVEL_ERROR )
                $errors[] = (string)$entry['String'];
        }
        return $errors;
    }

    private function sourceFile( $name = 'a' ): string
    {
        $path = "{$this->dir}/$name";
        file_put_contents( $path, random_bytes( 10000 ) );
        return $path;
    }

    public function testAShortWriteFailsAndRemovesTheCopy()
    {
        $source = $this->sourceFile();
        eZFileHandlerCopyTestStream::$writeLimit = 4096;

        $this->assertFalse( eZFileHandler::copy( $source, 'ezfhcopytest://d' ) );
        $this->assertCount( 1, $this->errors() );
        $this->assertSame( array( 'ezfhcopytest://d' ), eZFileHandlerCopyTestStream::$unlinked );
    }

    public function testAFailedWriteFails()
    {
        $source = $this->sourceFile();
        eZFileHandlerCopyTestStream::$writeFails = true;

        $this->assertFalse( eZFileHandler::copy( $source, 'ezfhcopytest://d' ) );
        $this->assertSame( array( 'ezfhcopytest://d' ), eZFileHandlerCopyTestStream::$unlinked );
    }

    public function testAReadErrorFails()
    {
        $destination = "{$this->dir}/out";
        eZFileHandlerCopyTestStream::$readFailsAfter = 4096;

        $this->assertFalse( eZFileHandler::copy( 'ezfhcopytest://s', $destination ) );
        $this->assertFileDoesNotExist( $destination );
    }

    public function testAnUnopenableDestinationGivesOneError()
    {
        $source = $this->sourceFile();
        $warnings = array();
        set_error_handler( function ( $no, $message ) use ( &$warnings )
        {
            // Suppressed (@) diagnostics do not count
            if ( error_reporting() & $no )
                $warnings[] = $message;
            return true;
        } );
        try
        {
            $result = eZFileHandler::copy( $source, "{$this->dir}/missing/x" );
        }
        finally
        {
            restore_error_handler();
        }

        $this->assertFalse( $result );
        $this->assertSame( array(), $warnings );
        $this->assertCount( 1, $this->errors() );
    }

    public function testCopyOntoAHardLinkKeepsTheFile()
    {
        $source = $this->sourceFile();
        $original = file_get_contents( $source );
        if ( !@link( $source, "{$this->dir}/b" ) )
            $this->markTestSkipped( 'hard links are not available here' );

        $this->assertTrue( eZFileHandler::copy( $source, "{$this->dir}/b" ) );
        $this->assertSame( $original, file_get_contents( $source ) );
        $this->assertSame( $original, file_get_contents( "{$this->dir}/b" ) );
    }

    public function testCopyOntoTheSameFileUnderAnotherSpellingKeepsIt()
    {
        $source = $this->sourceFile();
        $original = file_get_contents( $source );

        $this->assertTrue( eZFileHandler::copy( $source, "{$this->dir}/./a" ) );
        $this->assertSame( $original, file_get_contents( $source ) );
    }

    public function testANormalCopyIsIdentical()
    {
        $source = $this->sourceFile();

        $this->assertTrue( eZFileHandler::copy( $source, "{$this->dir}/c" ) );
        $this->assertSame( file_get_contents( $source ), file_get_contents( "{$this->dir}/c" ) );
        $this->assertSame( array(), $this->errors() );
    }
}
