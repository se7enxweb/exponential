<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The per-instance failure counters are files named by the client's uuid, so they must be cleaned up.
 * D:add-workflow-inbound-callbacks/6, /9
 */

use PHPUnit\Framework\TestCase;

class expWorkflowCallbackFailureCountersTest extends TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/expwf-cbf-' . bin2hex( random_bytes( 4 ) );
    }

    protected function tearDown(): void
    {
        if ( !is_dir( $this->dir ) )
            return;
        $all = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
        foreach ( $all as $entry )
            $entry->isDir() ? @rmdir( $entry->getPathname() ) : @unlink( $entry->getPathname() );
        @rmdir( $this->dir );
    }

    private function ports( array $extra = array() ): expWorkflowKernelCallbackPorts
    {
        return new expWorkflowKernelCallbackPorts( array( 'rateDirectory' => $this->dir ) + $extra );
    }

    /** @return string[] counter files with the given age in seconds */
    private function make( int $count, int $age, string $prefix = 'u' ): array
    {
        $files = array();
        for ( $i = 0; $i < $count; $i++ )
        {
            $key = sha1( $prefix . $i );
            $sub = $this->dir . '/fail/' . substr( $key, 0, 2 );
            @mkdir( $sub, 0777, true );
            $file = $sub . '/' . $key;
            file_put_contents( $file, '1 1' );
            touch( $file, time() - $age );
            $files[] = $file;
        }
        return $files;
    }

    public function testExpiredCountersAreRemovedAndFreshOnesKept(): void
    {
        $old = $this->make( 5, 2 * expWorkflowKernelCallbackPorts::FAILURE_WINDOW + 60, 'old' );
        $fresh = $this->make( 5, 60, 'new' );
        $removed = $this->ports()->pruneFailureCounters( time(), 1000 );
        $this->assertSame( 5, $removed );
        foreach ( $old as $file )
            $this->assertFileDoesNotExist( $file );
        foreach ( $fresh as $file )
            $this->assertFileExists( $file );
    }

    /** Within two windows a counter may still be needed, so it stays. */
    public function testCounterInsideTwoWindowsStays(): void
    {
        $files = $this->make( 2, 2 * expWorkflowKernelCallbackPorts::FAILURE_WINDOW - 30 );
        $this->assertSame( 0, $this->ports()->pruneFailureCounters( time(), 1000 ) );
        $this->assertFileExists( $files[0] );
    }

    /** The work of one run is bounded: at most $limit files are looked at, and the rest goes on the next run. */
    public function testWorkIsBounded(): void
    {
        $files = $this->make( 40, 100000 );
        $removed = $this->ports()->pruneFailureCounters( time(), 10 );
        $this->assertGreaterThan( 0, $removed );
        $this->assertLessThanOrEqual( 10, $removed );
        $left = count( array_filter( $files, 'file_exists' ) );
        $this->assertSame( 40 - $removed, $left );
        for ( $i = 0; $i < 30 && $left > 0; $i++ )
        {
            $this->ports()->pruneFailureCounters( time(), 10 );
            $left = count( array_filter( $files, 'file_exists' ) );
        }
        $this->assertSame( 0, $left, 'repeated runs clear everything' );
    }

    public function testMissingDirectoryIsNothingToDo(): void
    {
        $this->assertSame( 0, $this->ports()->pruneFailureCounters( time(), 10 ) );
    }

    /** A write may prune a few files itself, so the cleanup does not depend on cron alone. */
    public function testRecordingAFailurePrunesOnTheSideWhenDrawn(): void
    {
        $old = $this->make( 3, 100000 );
        $this->ports( array( 'pruneOneIn' => 1 ) )->recordInstanceFailure( 'a-well-formed-uuid' );
        foreach ( $old as $file )
            $this->assertFileDoesNotExist( $file );
        $this->assertTrue( $this->ports()->instanceFailuresExceeded( 'a-well-formed-uuid' ) === false );
    }

    public function testRecordingCreatesTheCounterWithBoundedModes(): void
    {
        $this->ports( array( 'pruneOneIn' => 0 ) )->recordInstanceFailure( 'uuid-1' );
        $key = sha1( 'cb-fail:uuid-1' );
        $file = $this->dir . '/fail/' . substr( $key, 0, 2 ) . '/' . $key;
        $this->assertFileExists( $file );
        $max = defined( 'EZP_FILE_MODE_MAX' ) ? (int) EZP_FILE_MODE_MAX : 0666;
        $this->assertSame( 0, ( fileperms( $file ) & 0777 ) & ~$max, 'file mode within the kernel limit' );
        $dirMax = defined( 'EZP_DIR_MODE_MAX' ) ? (int) EZP_DIR_MODE_MAX : 0777;
        $this->assertSame( 0, ( fileperms( dirname( $file ) ) & 0777 ) & ~$dirMax, 'directory mode within the kernel limit' );
    }

    /** One IPv6 client usually holds a whole /64: the address limit counts per /64, IPv4 per address. D:add-workflow-inbound-callbacks/6 */
    public function testIpv6AddressesOfOneSlash64ShareABucket(): void
    {
        $ports = $this->ports( array( 'maxRequests' => 1 ) );
        $this->assertTrue( $ports->allowAddress( '2001:db8:1:2::1' ) );
        $this->assertFalse( $ports->allowAddress( '2001:db8:1:2:ffff:ee:dd:5' ), 'same /64, other interface id' );
        $this->assertTrue( $ports->allowAddress( '2001:db8:1:3::1' ), 'next /64' );
        $this->assertTrue( $ports->allowAddress( '198.51.100.1' ) );
        $this->assertTrue( $ports->allowAddress( '198.51.100.2' ), 'IPv4 stays per address' );
        $this->assertFalse( $ports->allowAddress( '::ffff:198.51.100.1' ), 'IPv4-mapped counts as the IPv4 address' );
        $this->assertSame( '2001:db8:1:2::/64', expWorkflowKernelCallbackPorts::addressBucket( '2001:0db8:0001:0002:0:0:0:9' ) );
        $this->assertSame( 'not-an-address', expWorkflowKernelCallbackPorts::addressBucket( 'not-an-address' ) );
    }
}
