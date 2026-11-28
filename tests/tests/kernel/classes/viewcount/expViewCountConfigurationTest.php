<?php
/**
 * expViewCountConfiguration reads logfile.ini and site.ini: the single-site mode of the cronjob (the siteaccess of
 * the run, with the old [AccessLogFileSettings] unchanged), a list of siteaccesses, the PathPrefix of site.ini when
 * logfile.ini names none, the state directory, and siteaccesses that cannot be counted. Siteaccesses that share a
 * log are one job, matched per line; a siteaccess with a log of its own is not matched.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expViewCountConfigurationTest extends ezpTestCase
{
    private $access;

    public function setUp(): void
    {
        parent::setUp();
        $this->access = array_key_exists( 'eZCurrentAccess', $GLOBALS ) ? array( $GLOBALS['eZCurrentAccess'] ) : null;
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'site', 'type' => eZSiteAccess::TYPE_DEFAULT, 'uri_part' => array() );
        ezpINIHelper::setINISetting( 'site.ini', 'SiteAccessSettings', 'AvailableSiteAccessList', array( 'site', 'admin' ) );
        ezpINIHelper::setINISetting( 'site.ini', 'SiteAccessSettings', 'PathPrefix', 'Fit-Healthy' );
        ezpINIHelper::setINISetting( 'site.ini', 'SiteSettings', 'IndexPage', '/content/view/full/60' );
        ezpINIHelper::setINISetting( 'site.ini', 'DesignSettings', 'SiteDesign', 'standard' );
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'StorageDir', '/var/log/httpd' );
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'LogFileName', 'access_log' );
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'SitePrefix', array( '', 'mysite' ) );
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'PathPrefix', array( '' ) );
        ezpINIHelper::setINISetting( 'logfile.ini', 'ViewCountSettings', 'StateDir', 'var/viewcount-test' );
    }

    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        if ( $this->access === null )
            unset( $GLOBALS['eZCurrentAccess'] );
        else
            $GLOBALS['eZCurrentAccess'] = $this->access[0];
        parent::tearDown();
    }

    public function testTheSingleSiteModeReadsTheOldSettings()
    {
        $config = expViewCountConfiguration::fromINI();
        $this->assertSame( 'single', $config->source()['mode'] );
        $jobs = $config->jobs();
        $this->assertCount( 1, $jobs );
        $this->assertFalse( $jobs[0]['match'] );
        $site = $jobs[0]['sites']['site'];
        $this->assertSame( '/var/log/httpd/access_log', $site->logFile );
        $this->assertSame( array( 'mysite' ), $site->sitePrefixes );
        $this->assertSame( array( 'Fit-Healthy' ), $site->pathPrefixes, 'the PathPrefix of site.ini, as logfile.ini names none' );
        $this->assertSame( '/content/view/full/60', $site->indexPage );
        $this->assertSame( eZSys::rootDir() . '/var/viewcount-test', $config->settings()['state_dir'] );
        $this->assertSame( 'auto', $config->settings()['match'] );
        $this->assertSame( array( 'GET' ), $config->settings()['filter']['methods'] );
    }

    public function testAListNamesTheSiteaccesses()
    {
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'PathPrefix', array( 'Other' ) );
        $config = expViewCountConfiguration::fromINI( array( 'site', 'nosuch' ) );
        $this->assertSame( 'list', $config->source()['mode'] );
        $this->assertSame( array( 'nosuch' => 'not in AvailableSiteAccessList' ), $config->skipped() );
        $this->assertSame( array( 'Other' ), $config->jobs()[0]['sites']['site']->pathPrefixes );
    }

    public function testNoLogNoJob()
    {
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'StorageDir', '' );
        $config = expViewCountConfiguration::fromINI();
        $this->assertSame( array(), $config->jobs() );
        $this->assertCount( 1, $config->skipped() );
    }

    public function testSiteaccessesSharingALogAreOneMatchedJob()
    {
        $shared = new expViewCountSite( array( 'name' => 'site', 'logFile' => '/logs/access_log' ) );
        $bold = new expViewCountSite( array( 'name' => 'bold', 'logFile' => '/logs/access_log' ) );
        $own = new expViewCountSite( array( 'name' => 'korg', 'logFile' => '/logs/korg/access_log' ) );
        $config = new expViewCountConfiguration( array(), array( $shared, $bold, $own ) );
        $jobs = $config->jobs();
        $this->assertCount( 2, $jobs );
        $this->assertSame( array( 'site', 'bold' ), array_keys( $jobs[0]['sites'] ) );
        $this->assertTrue( $jobs[0]['match'] );
        $this->assertFalse( $jobs[1]['match'] );
        $never = new expViewCountConfiguration( array( 'match' => 'disabled' ), array( $shared, $bold ) );
        $this->assertFalse( $never->jobs()[0]['match'] );
        $always = new expViewCountConfiguration( array( 'match' => 'enabled' ), array( $own ) );
        $this->assertTrue( $always->jobs()[0]['match'] );
    }

    /** The settings before 6.0.15 alone: one log, no notice, and no node settings change anything. */
    public function testOldSettingsOnlyKeepWorkingUnchanged()
    {
        $config = expViewCountConfiguration::fromINI();
        $this->assertSame( array( '/var/log/httpd/access_log' ), $config->collectLogs() );
        $this->assertSame( array(), $config->notices() );
        $this->assertSame( array(), $config->settings()['nodes'] );
        $this->assertSame( eZSys::rootDir() . '/var/viewcount-test/nodes', $config->settings()['mirror_dir'] );
        $this->assertSame( 'ssh -o BatchMode=yes -o ConnectTimeout=10', $config->settings()['remote_shell'] );
        $this->assertTrue( expViewCountCollector::isPrimary( $config->settings() ), 'no PrimaryCommand: this node counts' );
    }

    /** The old form StorageDir empty, LogFileName the whole path: read as before, with a deprecation notice. */
    public function testAWholePathInLogFileNameIsReadWithANotice()
    {
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'StorageDir', '' );
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'LogFileName', '/var/log/nginx/site.log' );
        $config = expViewCountConfiguration::fromINI();
        $this->assertSame( '/var/log/nginx/site.log', $config->jobs()[0]['sites']['site']->logFile );
        $this->assertCount( 1, $config->notices() );
        $this->assertStringContainsString( 'LogFileName', $config->notices()[0] );
    }

    /** The new settings alone: LogFiles[] without StorageDir/LogFileName, each log a job of its own. */
    public function testLogFilesAloneNameTheLogs()
    {
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'StorageDir', '' );
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'LogFileName', '' );
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'LogFiles', array( '/logs/www/access_log', 'var/log/velocity.log', '' ) );
        $config = expViewCountConfiguration::fromINI();
        $this->assertSame( array( '/logs/www/access_log', eZSys::rootDir() . '/var/log/velocity.log' ), $config->collectLogs() );
        $this->assertCount( 2, $config->jobs() );
        $this->assertSame( array(), $config->notices() );
    }

    /** Both: StorageDir/LogFileName stays the first log, LogFiles[] adds to it (a repeat is read once). */
    public function testOldAndNewSettingsTogether()
    {
        ezpINIHelper::setINISetting( 'logfile.ini', 'AccessLogFileSettings', 'LogFiles', array( '/logs/shop/access_log', '/var/log/httpd/access_log' ) );
        $config = expViewCountConfiguration::fromINI();
        $this->assertSame( array( '/var/log/httpd/access_log', '/logs/shop/access_log' ), $config->collectLogs() );
        $this->assertCount( 2, $config->jobs() );
        foreach ( $config->jobs() as $job )
            $this->assertSame( array( 'site' ), array_keys( $job['sites'] ) );
    }

    /** With Nodes[], the siteaccess reads the copies of each node that exp:viewcount:collect made, and only those. */
    public function testWithNodesTheCopiesAreRead()
    {
        $mirrors = eZSys::rootDir() . '/var/tmp/viewcount-nodes-test-' . getmypid();
        ezpINIHelper::setINISetting( 'logfile.ini', 'ViewCountSettings', 'Nodes', array( 'web1', 'web2' ) );
        ezpINIHelper::setINISetting( 'logfile.ini', 'ViewCountSettings', 'NodeName', 'web1' );
        ezpINIHelper::setINISetting( 'logfile.ini', 'ViewCountSettings', 'MirrorDir', $mirrors );
        $config = expViewCountConfiguration::fromINI();
        $this->assertSame( array(), $config->jobs(), 'no copy yet: nothing to read' );
        $this->assertSame( array( '/var/log/httpd/access_log' ), $config->collectLogs(), 'but the logs to collect are known' );
        $copy = expViewCountConfiguration::mirrorPath( $mirrors, 'web2', '/var/log/httpd/access_log' );
        $this->assertSame( "$mirrors/web2/var/log/httpd/access_log", $copy );
        mkdir( dirname( $copy ), 0775, true );
        touch( $copy );
        try
        {
            $config = expViewCountConfiguration::fromINI();
            $this->assertCount( 1, $config->jobs() );
            $this->assertSame( $copy, $config->jobs()[0]['sites']['site']->logFile );
            $this->assertSame( 'web1', $config->settings()['node_name'] );
        }
        finally
        {
            unlink( $copy );
            foreach ( array( dirname( $copy ), dirname( $copy, 2 ), dirname( $copy, 3 ), dirname( $copy, 4 ), dirname( $copy, 5 ), $mirrors ) as $dir )
                @rmdir( $dir );
        }
    }

    public function testAnUnknownPropertyIsRefused()
    {
        $this->expectException( InvalidArgumentException::class );
        new expViewCountSite( array( 'nosuch' => 1 ) );
    }
}
