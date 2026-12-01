<?php
/**
 * File containing the eZLockStealSignalTest class.
 *
 * The two kernel places that steal a lock from a holder that has run too long (the file system cluster handler and
 * the cronjob runner) signal no process when the lock file cannot be opened, even with old holder data naming a
 * running process.
 *
 * Signals could only reach the sleeping child started here; its command line carries "kill-holder-" so leftovers can
 * be found with `pgrep -f kill-holder-`.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class eZLockStealSignalTest extends ezpTestCase
{
    private $process;
    private $pipes = array();
    private $childPid;
    /** @var eZMutex[] */
    private $mutexes = array();
    private $recorded = array();

    public function setUp(): void
    {
        parent::setUp();
        if ( !function_exists( 'posix_kill' ) || !function_exists( 'proc_open' ) )
            $this->markTestSkipped( 'Needs the posix extension and proc_open().' );
        if ( function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 )
            $this->markTestSkipped( 'The superuser can open a read-only lock file for writing.' );

        $code = 'echo "ready\n"; sleep( 60 );';
        $this->process = proc_open( array( PHP_BINARY, '-r', $code, '--', 'kill-holder-' . getmypid() ),
                                    array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ),
                                    $this->pipes );
        $this->assertIsResource( $this->process );
        $this->assertSame( "ready\n", fgets( $this->pipes[1] ), 'The child must report ready.' );
        $status = proc_get_status( $this->process );
        $this->childPid = $status['pid'];
    }

    public function tearDown(): void
    {
        if ( is_resource( $this->process ) )
        {
            $status = proc_get_status( $this->process );
            if ( $status['running'] )
                proc_terminate( $this->process, 9 );
            foreach ( $this->pipes as $pipe )
                @fclose( $pipe );
            proc_close( $this->process );
        }
        $this->process = null;

        foreach ( $this->mutexes as $mutex )
        {
            foreach ( array( $mutex, new eZMutex( $mutex->Name . eZMutex::STEAL_STRING ) ) as $each )
            {
                if ( file_exists( $each->FileName ) )
                    @chmod( $each->FileName, 0666 );
                if ( isset( $GLOBALS['eZMutex_FP_' . $each->FileName] ) && $GLOBALS['eZMutex_FP_' . $each->FileName] !== false )
                    $each->unlock();
                foreach ( array( $each->FileName, $each->MetaFileName ) as $file )
                {
                    if ( file_exists( $file ) )
                        @unlink( $file );
                }
                unset( $GLOBALS['eZMutex_FP_' . $each->FileName] );
            }
        }
        $this->mutexes = array();
        parent::tearDown();
    }

    /**
     * Makes $mutex look stalled: its lock file is read-only and its holder data, an hour old, names the child.
     */
    private function prepareUnopenableLock( eZMutex $mutex )
    {
        $this->mutexes[] = $mutex;
        $steal = new eZMutex( $mutex->Name . eZMutex::STEAL_STRING );
        $this->assertFileDoesNotExist( $steal->MetaFileName, 'The steal mutex must start without holder data.' );
        touch( $mutex->FileName );
        chmod( $mutex->FileName, 0444 );
        $mutex->setMeta( 'timestamp', time() - 3600 );
        $mutex->setMeta( 'pid', $this->childPid );
    }

    private function recordErrors()
    {
        $recorded = &$this->recorded;
        set_error_handler( function ( $errno, $errstr ) use ( &$recorded ) {
            $recorded[] = $errstr;
            return true;
        }, E_WARNING | E_NOTICE );
    }

    private function assertChildAlive()
    {
        usleep( 200000 );
        $status = proc_get_status( $this->process );
        $this->assertTrue( $status['running'], 'The child named in the holder data must still be running.' );
    }

    public function testExclusiveLockSignalsNoProcessWhenTheLockFileCannotBeOpened()
    {
        $path = eZSys::rootDir() . '/var/tests/kill-holder-' . getmypid() . '-' . mt_rand() . '.cache';
        $handler = new eZFSFileHandler( $path );
        $mutex = $handler->_mutex();
        $this->prepareUnopenableLock( $mutex );

        $this->recordErrors();
        try
        {
            $result = $handler->_exclusiveLock( 'test' );
        }
        finally
        {
            restore_error_handler();
        }

        $this->assertFalse( $result );
        $this->assertChildAlive();
    }

    public function testCronjobStealSignalsNoProcessWhenTheLockFileCannotBeOpened()
    {
        $mutex = new eZMutex( 'kill-holder-cronjob-' . getmypid() . '-' . mt_rand() );
        $this->prepareUnopenableLock( $mutex );
        $cli = new class {
            public $lines = array();
            public function output( $string = false, $addEOL = true ) { $this->lines[] = $string; }
            public function error( $string = false, $addEOL = true ) { $this->lines[] = $string; }
        };

        $this->recordErrors();
        try
        {
            $result = eZRunCronjobs::stealMutex( $cli, $mutex, true );
        }
        finally
        {
            restore_error_handler();
        }

        $this->assertFalse( $result );
        $this->assertChildAlive();
        foreach ( $cli->lines as $line )
            $this->assertStringNotContainsString( 'Killing process', (string) $line );
    }
}
