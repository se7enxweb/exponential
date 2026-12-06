<?php
/**
 * eZExpiryHandler writes expiry.php under a lock, reads current values past the request's copy and keeps counters.
 *
 * Two processes that store at the same time must not lose each other's keys, a writer waits for the one before it,
 * and a counter incremented by parallel processes ends at the number of increments. Child processes are real PHP
 * processes working on the same temporary VarDir.
 *
 * Every test works in its own VarDir under the system temp directory and runs in its own process, because it
 * changes the global site.ini and the shared instance.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
class eZExpiryHandlerLockTest extends PHPUnit\Framework\TestCase
{
    private $varDir;

    protected function setUp(): void
    {
        $this->varDir = sys_get_temp_dir() . '/expiry-lock-' . getmypid() . '-' . mt_rand();
        mkdir( $this->varDir . '/cache', 0777, true );
        $this->useVarDir();
    }

    protected function tearDown(): void
    {
        if ( is_file( $this->lockPath() ) )
        {
            chmod( $this->lockPath(), 0666 );
        }
        eZDir::recursiveDelete( $this->varDir );
        parent::tearDown();
    }

    private function useVarDir()
    {
        eZINI::instance()->setVariable( 'FileSettings', 'VarDir', $this->varDir );
        eZINI::instance()->setVariable( 'FileSettings', 'CacheDir', 'cache' );
    }

    private function filePath()
    {
        return $this->varDir . '/cache/expiry.php';
    }

    private function lockPath()
    {
        return $this->filePath() . '.lock';
    }

    private function writeFile( array $timestamps )
    {
        file_put_contents( $this->filePath(), "<?php\n\$Timestamps = " . var_export( $timestamps, true ) . ";\n?>" );
    }

    /**
     * Starts a child process that performs one action on the same VarDir. Actions: "set <key> <value>" stores one
     * stamp, "increment <key> <times>", "keys <prefix> <count>" sets and stores that many keys of its own.
     *
     * @return array process and pipes
     */
    private function startChild( array $action )
    {
        $script = $this->varDir . '/child.php';
        $code = '<?php
chdir( ' . var_export( getcwd(), true ) . ' );
require "autoload.php";
$varDir = $argv[1];
eZINI::instance()->setVariable( "FileSettings", "VarDir", $varDir );
eZINI::instance()->setVariable( "FileSettings", "CacheDir", "cache" );
$action = $argv[2];
if ( $action === "set" )
{
    eZExpiryHandler::instance()->setTimestamp( $argv[3], (int)$argv[4] );
    eZExpiryHandler::instance()->store();
}
elseif ( $action === "increment" )
{
    for ( $i = 0; $i < (int)$argv[4]; $i++ )
        eZExpiryHandler::increment( $argv[3] );
}
elseif ( $action === "keys" )
{
    for ( $i = 0; $i < (int)$argv[4]; $i++ )
    {
        eZExpiryHandler::instance()->setTimestamp( $argv[3] . $i, $i + 1 );
        eZExpiryHandler::instance()->store();
    }
}
';
        file_put_contents( $script, $code );
        $command = array_merge( array( PHP_BINARY, $script, $this->varDir ), $action );
        // The child reads nothing: its stdin is a pipe closed at once, which works on every OS (a "file" descriptor
        // on /dev/null makes proc_open() fail on Windows).
        $process = proc_open( $command, array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
        $this->assertIsResource( $process );
        fclose( $pipes[0] );
        return array( $process, $pipes );
    }

    private function finishChild( array $child )
    {
        list( $process, $pipes ) = $child;
        $output = stream_get_contents( $pipes[1] ) . stream_get_contents( $pipes[2] );
        fclose( $pipes[1] );
        fclose( $pipes[2] );
        $status = proc_close( $process );
        $this->assertSame( 0, $status, 'child failed: ' . $output );
        return $output;
    }

    private function runChildren( array $actions )
    {
        $children = array();
        foreach ( $actions as $action )
        {
            $children[] = $this->startChild( $action );
        }
        $output = '';
        foreach ( $children as $i => $child )
        {
            $output .= "child $i: " . $this->finishChild( $child ) . "\n";
        }
        return $output;
    }

    private function holdLock()
    {
        $handle = fopen( $this->lockPath(), 'c' );
        $this->assertTrue( flock( $handle, LOCK_EX ) );
        return $handle;
    }

    private function waitForChildWhileHeldLock()
    {
        $this->writeFile( array() );
        $handle = $this->holdLock();
        $child = $this->startChild( array( 'set', 'a', '5' ) );
        usleep( 500000 );
        $this->assertSame( array( 'a' => null ), eZExpiryHandler::currentValues( array( 'a' ) ) );
        flock( $handle, LOCK_UN );
        fclose( $handle );
        $deadline = microtime( true ) + 6;
        $value = null;
        while ( microtime( true ) < $deadline )
        {
            $value = eZExpiryHandler::currentValues( array( 'a' ) )['a'];
            if ( $value !== null )
                break;
            usleep( 50000 );
        }
        $this->finishChild( $child );
        $this->assertSame( 5, $value );
    }

    public function testWriterWaitsForTheLock()
    {
        $this->waitForChildWhileHeldLock();
    }

    /**
     * A writer that waits longer than five seconds still waits: the old fallback wrote without the lock after five
     * seconds and lost the keys of the writer holding it (testParallelDistinctKeys failed on a busy CI runner).
     */
    public function testWriterStillWaitsAfterFiveSeconds()
    {
        $this->writeFile( array( 'held' => 1 ) );
        $handle = $this->holdLock();
        $child = $this->startChild( array( 'set', 'a', '5' ) );
        usleep( 6000000 );
        $this->assertSame( array( 'a' => null ), eZExpiryHandler::currentValues( array( 'a' ) ), 'the writer wrote without the lock' );
        // what the lock holder writes now must survive the waiting writer
        $this->writeFile( array( 'held' => 2 ) );
        flock( $handle, LOCK_UN );
        fclose( $handle );
        $this->finishChild( $child );
        $this->assertSame( array( 'held' => 2, 'a' => 5 ), eZExpiryHandler::currentValues( array( 'held', 'a' ) ) );
    }

    public function testReadOnlyLockFileStillLocks()
    {
        touch( $this->lockPath() );
        chmod( $this->lockPath(), 0444 );
        $this->writeFile( array() );
        $handle = fopen( $this->lockPath(), 'r' );
        $this->assertTrue( flock( $handle, LOCK_EX ) );
        $child = $this->startChild( array( 'set', 'a', '5' ) );
        usleep( 500000 );
        $this->assertSame( array( 'a' => null ), eZExpiryHandler::currentValues( array( 'a' ) ) );
        flock( $handle, LOCK_UN );
        fclose( $handle );
        $this->finishChild( $child );
        $this->assertSame( array( 'a' => 5 ), eZExpiryHandler::currentValues( array( 'a' ) ) );
    }

    public function testParallelIncrements()
    {
        $this->writeFile( array() );
        $output = $this->runChildren( array_fill( 0, 4, array( 'increment', 'c', '50' ) ) );
        $this->assertSame( 200, eZExpiryHandler::currentValues( array( 'c' ) )['c'], $output );
    }

    public function testParallelDistinctKeys()
    {
        $this->writeFile( array() );
        $actions = array();
        foreach ( array( 'p', 'q', 'r', 's' ) as $prefix )
        {
            $actions[] = array( 'keys', $prefix, '25' );
        }
        $output = $this->runChildren( $actions );

        $names = array();
        foreach ( array( 'p', 'q', 'r', 's' ) as $prefix )
        {
            for ( $i = 0; $i < 25; $i++ )
                $names[] = $prefix . $i;
        }
        $values = eZExpiryHandler::currentValues( $names );
        $this->assertCount( 100, $values );
        $this->assertSame( array(), array_keys( $values, null, true ), "keys lost by a writer\n" . $output );
    }

    /**
     * A read under the lock that fails (the file reads as damaged, or the handler answers as if it were missing while
     * it is there) is read again: the write never builds on it and drops the keys of the other writers.
     */
    public function testAWriteReadsAgainWhenAReadFails()
    {
        foreach ( array( false, null ) as $failure )
        {
            // the instance reads the file before another writer stores 'other': only the read under the lock sees it
            $this->writeFile( array() );
            unset( $GLOBALS['eZExpiryHandlerInstance'] );
            $handler = eZExpiryHandler::instance();
            $this->writeFile( array( 'other' => 7 ) );
            $handler->CacheFile = new class( $this->filePath(), $failure ) extends eZFSFileHandler
            {
                public $failures = 2;
                private $failure;

                public function __construct( $filePath, $failure )
                {
                    parent::__construct( $filePath );
                    $this->failure = $failure;
                }

                public function processFile( $callback, $expiry = false, $extraData = null )
                {
                    if ( $this->failures > 0 )
                    {
                        --$this->failures;
                        return $this->failure;
                    }
                    return parent::processFile( $callback, $expiry, $extraData );
                }
            };
            $handler->setTimestamp( 'a', 3 );
            $handler->store();
            $this->assertSame( 0, $handler->CacheFile->failures, 'read again' );
            $this->assertSame( array( 'other' => 7, 'a' => 3 ), eZExpiryHandler::fetchData( $this->filePath() ),
                               var_export( $failure, true ) . ': the stored key is kept' );
        }
    }

    public function testCurrentValuesBypassesTheInstance()
    {
        $this->writeFile( array( 'a' => 1 ) );
        $this->assertSame( 1, eZExpiryHandler::getTimestamp( 'a' ) );
        $this->runChildren( array( array( 'set', 'a', '9' ) ) );

        $this->assertSame( 1, eZExpiryHandler::getTimestamp( 'a' ) );
        $this->assertSame( array( 'a' => 9, 'zz' => null ), eZExpiryHandler::currentValues( array( 'a', 'zz' ) ) );
        $this->assertSame( 1, eZExpiryHandler::getTimestamp( 'a' ) );
        $this->assertFalse( eZExpiryHandler::instance()->IsModified );
    }

    public function testStoreCreatesMissingDirectory()
    {
        eZDir::recursiveDelete( $this->varDir . '/cache' );
        $this->assertDirectoryDoesNotExist( $this->varDir . '/cache' );

        eZExpiryHandler::instance()->setTimestamp( 'a', 3 );
        eZExpiryHandler::instance()->store();

        $this->assertFileExists( $this->filePath() );
        $this->assertFileExists( $this->lockPath() );
        $this->assertSame( array( 'a' => 3 ), eZExpiryHandler::fetchData( $this->filePath() ) );
    }

    public function testChangedSince()
    {
        $this->writeFile( array( 'c' => 3 ) );
        $this->assertFalse( eZExpiryHandler::changedSince( array( 'c' => 3 ) ) );
        $this->assertTrue( eZExpiryHandler::changedSince( array( 'c' => 2 ) ) );
        $this->assertTrue( eZExpiryHandler::changedSince( array( 'c' => null ) ) );
    }

    public function testChangedSinceSeesADeletedFile()
    {
        $this->writeFile( array( 'c' => 3 ) );
        $before = eZExpiryHandler::currentValues( array( 'c' ) );
        unlink( $this->filePath() );
        $this->assertTrue( eZExpiryHandler::changedSince( $before ) );
    }

    public function testIncrementStoresPendingStamps()
    {
        $this->writeFile( array() );
        eZExpiryHandler::instance()->setTimestamp( 'x', 10 );

        $this->assertSame( 1, eZExpiryHandler::increment( 'c' ) );

        $this->assertSame( array( 'x' => 10, 'c' => 1 ), eZExpiryHandler::fetchData( $this->filePath() ) );
        $this->assertFalse( eZExpiryHandler::instance()->IsModified );
        $this->assertSame( 1, eZExpiryHandler::getTimestamp( 'c' ) );
    }
}
