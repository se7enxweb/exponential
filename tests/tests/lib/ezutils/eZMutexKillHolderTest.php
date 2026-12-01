<?php
/**
 * File containing the eZMutexKillHolderTest class.
 *
 * A forced lock steal signals only a process that provably holds the lock, never one named by stale holder data,
 * never the own process or its parent, and never when the lock file cannot be opened.
 *
 * Signals go only to child processes started here; their command line carries "kill-holder-" so leftovers can be
 * found with `pgrep -f kill-holder-`.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class eZMutexKillHolderTest extends ezpTestCase
{
    /** @var array of [process resource, pipes] */
    private $children = array();
    /** @var eZMutex[] */
    private $mutexes = array();

    public function setUp(): void
    {
        parent::setUp();
        if ( !function_exists( 'posix_kill' ) || !function_exists( 'proc_open' ) )
            $this->markTestSkipped( 'Needs the posix extension and proc_open().' );
    }

    public function tearDown(): void
    {
        foreach ( $this->children as $child )
        {
            list( $process, $pipes ) = $child;
            $status = proc_get_status( $process );
            if ( $status['running'] )
                proc_terminate( $process, 9 );
            foreach ( $pipes as $pipe )
                @fclose( $pipe );
            proc_close( $process );
        }
        $this->children = array();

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
            }
        }
        $this->mutexes = array();
        parent::tearDown();
    }

    public static function providerPidValues()
    {
        $values = array(
            'zero' => array( 0, null ),
            'init' => array( 1, null ),
            'negative string' => array( '-5', null ),
            'negative int' => array( -5, null ),
            'word' => array( 'abc', null ),
            'digits and letter' => array( '12a', null ),
            'above 32 bit' => array( 2147483648, null ),
            'above 32 bit string' => array( '2147483648', null ),
            'digits and newline' => array( "4242\n", null ),
            'float' => array( 4242.0, null ),
            'null' => array( null, null ),
            'array' => array( array( 4242 ), null ),
            'own process' => array( getmypid(), null ),
            'own process as string' => array( (string) getmypid(), null ),
            'digit string' => array( '4242', 4242 ),
            'int' => array( 4242, 4242 ),
            'largest 32 bit' => array( 2147483647, 2147483647 ),
        );
        if ( function_exists( 'posix_getppid' ) )
        {
            $values['parent process'] = array( posix_getppid(), null );
            $values['parent process as string'] = array( (string) posix_getppid(), null );
        }
        return $values;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'providerPidValues' )]
    public function testSignallablePid( $value, $expected )
    {
        $this->assertSame( $expected, eZMutex::signallablePid( $value ) );
    }

    public function testStalledHolderIsEnded()
    {
        $mutex = $this->newMutex();
        list( $process, $pid ) = $this->startChild( 'hold', $mutex->FileName );
        $mutex->setMeta( 'pid', $pid );

        $this->assertTrue( $mutex->killHolder() );
        $status = $this->waitForEnd( $process );
        $this->assertFalse( $status['running'], 'The holder must have ended.' );
        $this->assertTrue( $status['signaled'] );
        $this->assertSame( 9, $status['termsig'] );
    }

    public function testStaleHolderDataNextToAFreeLock()
    {
        $mutex = $this->newMutex();
        list( $process, $pid ) = $this->startChild( 'sleep' );
        $mutex->setMeta( 'pid', $pid );

        $this->assertFalse( $mutex->killHolder() );
        $this->assertTrue( $mutex->steal( true ), 'The stealing process takes the free lock.' );
        usleep( 200000 );
        $this->assertChildAlive( $process );
    }

    public function testLockFileThatCannotBeOpened()
    {
        if ( function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 )
            $this->markTestSkipped( 'The superuser can open a read-only file for writing.' );
        $mutex = $this->newMutex();
        list( $process, $pid ) = $this->startChild( 'sleep' );
        touch( $mutex->FileName );
        chmod( $mutex->FileName, 0444 );
        $mutex->setMeta( 'pid', $pid );

        $this->assertFalse( $mutex->killHolder() );
        usleep( 200000 );
        $this->assertChildAlive( $process );
    }

    public function testHolderDataNamingTheOwnProcess()
    {
        // Guard first: the own id goes into the holder data only once it is known to be refused.
        $this->assertNull( eZMutex::signallablePid( getmypid() ) );

        $mutex = $this->newMutex();
        list( $process ) = $this->startChild( 'hold', $mutex->FileName );
        $mutex->setMeta( 'pid', getmypid() );

        $this->assertFalse( $mutex->killHolder() );
        usleep( 200000 );
        $this->assertChildAlive( $process );
    }

    private function newMutex()
    {
        $mutex = new eZMutex( 'kill-holder-test-' . getmypid() . '-' . mt_rand() );
        $this->mutexes[] = $mutex;
        return $mutex;
    }

    /**
     * Starts a child that holds a lock on $lockFile ('hold') or just sleeps ('sleep'), and waits until it is ready.
     *
     * @return array [process resource, pid]
     */
    private function startChild( $mode, $lockFile = '' )
    {
        $code = 'if ( $argv[1] === "hold" ) { $f = fopen( $argv[2], "c" ); flock( $f, LOCK_EX ); }'
              . ' echo "ready\n"; sleep( 60 );';
        $process = proc_open( array( PHP_BINARY, '-r', $code, '--', $mode, $lockFile, 'kill-holder-' . getmypid() ),
                              array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ),
                              $pipes );
        $this->assertIsResource( $process );
        $this->children[] = array( $process, $pipes );
        $this->assertSame( "ready\n", fgets( $pipes[1] ), 'The child must report ready.' );
        $status = proc_get_status( $process );
        return array( $process, $status['pid'] );
    }

    private function waitForEnd( $process )
    {
        for ( $i = 0; $i < 50; ++$i )
        {
            $status = proc_get_status( $process );
            if ( !$status['running'] )
                return $status;
            usleep( 100000 );
        }
        return proc_get_status( $process );
    }

    private function assertChildAlive( $process )
    {
        $status = proc_get_status( $process );
        $this->assertTrue( $status['running'], 'The child must still be running.' );
    }
}
