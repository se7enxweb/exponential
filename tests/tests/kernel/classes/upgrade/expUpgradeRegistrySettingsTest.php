<?php
/**
 * The upgrade reads its step lists from the files, never from the INI cache. An upgrade runs right after the code
 * changed; where config.php turns the INI cache's file time check off (EZP_INI_FILEMTIME_CHECK false, the
 * production setting) the cached upgrade.ini is the one of the code before, and the steps the new code added were
 * never run (6.0.15-user-notification-tables stayed pending on an SQLite site after exp:upgrade).
 *
 *  US-01 settings() reads past the cache: a list changed on disk is seen while the cached instance still has the old
 *  US-02 fromSettings() and exp:upgrade:steps use settings()
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUpgradeRegistrySettingsTest extends PHPUnit\Framework\TestCase
{
    /** @var string a settings directory below the installation (eZINI reads its directories from there) */
    private $dir;

    /** @var string */
    private $path;

    /** @var mixed */
    private $savedCheck;

    protected function setUp(): void
    {
        $this->dir = 'var/tmp/exp-upgrade-settings-' . getmypid() . '-' . mt_rand();
        $this->path = dirname( __DIR__, 5 ) . '/' . $this->dir;
        mkdir( $this->path, 0777, true );
        $check = new ReflectionProperty( 'eZINI', 'checkFileMtime' );
        $this->savedCheck = $check->getValue();
        // as config.php of a production installation: the cache does not look at the files' times
        $check->setValue( null, false );
    }

    protected function tearDown(): void
    {
        ( new ReflectionProperty( 'eZINI', 'checkFileMtime' ) )->setValue( null, $this->savedCheck );
        eZINI::resetInstance( 'upgrade.ini', $this->dir );
        foreach ( (array)glob( $this->path . '/*' ) as $file )
            unlink( $file );
        rmdir( $this->path );
    }

    private function write( array $classes )
    {
        $text = "[UpgradeSettings]\nStepList[]\n";
        foreach ( $classes as $class )
            $text .= "StepList[]=$class\n";
        file_put_contents( $this->path . '/upgrade.ini', $text );
    }

    /** US-01 */
    public function testTheListsAreReadFromTheFiles()
    {
        $this->write( array( 'expUpgradeStepOld' ) );
        $cached = eZINI::instance( 'upgrade.ini', $this->dir );
        $this->assertContains( 'expUpgradeStepOld', (array)$cached->variable( 'UpgradeSettings', 'StepList' ) );

        // the code is updated: its upgrade.ini names a new step
        $this->write( array( 'expUpgradeStepOld', 'expUpgradeStepNew' ) );
        eZINI::resetInstance( 'upgrade.ini', $this->dir );
        $again = eZINI::instance( 'upgrade.ini', $this->dir );
        if ( $again->UseCache )
            $this->assertNotContains( 'expUpgradeStepNew', (array)$again->variable( 'UpgradeSettings', 'StepList' ),
                                      'the cached settings are the ones of the code before (what the upgrade must not read)' );

        $fresh = expUpgradeRegistry::settings( $this->dir );
        $this->assertFalse( $fresh->UseCache );
        $list = (array)$fresh->variable( 'UpgradeSettings', 'StepList' );
        $this->assertContains( 'expUpgradeStepOld', $list );
        $this->assertContains( 'expUpgradeStepNew', $list, 'the step the new code added is seen' );
    }

    /** US-02 */
    public function testTheRegistryAndTheStepListUseIt()
    {
        $root = dirname( __DIR__, 5 );
        $registry = (string)file_get_contents( "$root/kernel/classes/upgrade/expupgraderegistry.php" );
        $this->assertStringContainsString( '$ini = $ini ?: self::settings();', $registry );
        $this->assertStringNotContainsString( "eZINI::instance( 'upgrade.ini' )", $registry );
        $this->assertStringContainsString( '\expUpgradeRegistry::settings()->variable', (string)file_get_contents( "$root/kernel/private/classes/commands/upgradesteps.php" ) );

        // the kernel's own list is complete through it
        $list = (array)expUpgradeRegistry::settings()->variable( 'UpgradeSettings', 'StepList' );
        $this->assertContains( 'expUpgradeStepUserNotificationTables', $list );
        $this->assertContains( 'expUpgradeStepKernelTables', $list );
        $this->assertSame( array(), expUpgradeRegistry::fromSettings()->errors() );
    }
}

?>
