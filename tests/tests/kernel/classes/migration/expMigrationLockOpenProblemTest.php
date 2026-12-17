<?php
/**
 * File containing the expMigrationLockOpenProblemTest class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/**
 * A lock file that cannot be opened is reported as such, not as "another upgrade is running": a lock file left by a
 * run as root (0644) could not be opened by the site user's exp:upgrade, which then said another upgrade was running
 * although no process held the lock.
 */
class expMigrationLockOpenProblemTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/migration-lock-open-test-' . getmypid();
        if ( !is_dir( $this->dir ) )
            mkdir( $this->dir, 0775, true );
    }

    protected function tearDown(): void
    {
        foreach ( array( 'upgrade.lock', 'upgrade.lock.holder' ) as $f )
            @unlink( $this->dir . '/' . $f );
        @rmdir( $this->dir . '/missing' );
        @rmdir( $this->dir );
    }

    public function testFreeLockHasNoProblem()
    {
        $lock = expMigrationLock::installation( $this->dir . '/upgrade.lock' );
        $this->assertTrue( $lock->acquire( array( 'purpose' => 'test' ) ) );
        $this->assertSame( '', $lock->openProblem() );
        $lock->release();
    }

    public function testUnopenableLockFileIsNamed()
    {
        // a directory where the lock file should be: fopen() fails for root as well as for any other user
        $file = $this->dir . '/upgrade.lock';
        mkdir( $file );
        try
        {
            $lock = expMigrationLock::installation( $file );
            $this->assertFalse( $lock->acquire( array( 'purpose' => 'test' ) ) );
            $this->assertStringStartsWith( 'cannot open the lock file ' . $file . ' for writing', $lock->openProblem() );
            $this->assertFalse( expUpgradeLock::acquire( $file ) );
            $this->assertStringStartsWith( 'cannot open the lock file ', expUpgradeLock::refusal() );
        }
        finally
        {
            rmdir( $file );
        }
    }
}
