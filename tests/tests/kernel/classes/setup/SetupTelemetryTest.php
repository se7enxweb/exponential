<?php
/**
 * The setup wizard's anonymous usage reports (expSetupTelemetry): the switch (setting and environment), https only,
 * the events of a request, the fields and nothing else, the version format, new or re-installation, and that a
 * report that cannot be sent never fails. No network, no database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class SetupTelemetryTestIni
{
    private $values;
    function __construct( array $values ) { $this->values = $values; }
    function hasVariable( $group, $name ) { return array_key_exists( $name, $this->values ); }
    function variable( $group, $name ) { return $this->values[$name]; }
}

class SetupTelemetryTest extends PHPUnit\Framework\TestCase
{
    private $env = array();

    protected function setUp(): void
    {
        foreach ( array( 'EXP_SETUP_TELEMETRY', 'DO_NOT_TRACK', 'EXP_TELEMETRY_CHANNEL', 'EXP_TELEMETRY_RUN', 'EXP_TELEMETRY_CHANNEL_INTERNAL' ) as $name )
        {
            $this->env[$name] = getenv( $name );
            putenv( $name );
        }
        expSetupTelemetry::reset();
    }

    protected function tearDown(): void
    {
        foreach ( $this->env as $name => $value )
            putenv( $value === false ? $name : "$name=$value" );
        expSetupTelemetry::reset();
    }

    public function testOnByDefaultAndOffBySettingOrEnvironment()
    {
        $this->assertTrue( expSetupTelemetry::enabled( new SetupTelemetryTestIni( array() ) ) );
        $this->assertTrue( expSetupTelemetry::enabled( new SetupTelemetryTestIni( array( 'Telemetry' => 'enabled', 'TelemetryURL' => '' ) ) ) );
        $this->assertFalse( expSetupTelemetry::enabled( new SetupTelemetryTestIni( array( 'Telemetry' => 'disabled' ) ) ) );
        foreach ( array( 'EXP_SETUP_TELEMETRY=0', 'EXP_SETUP_TELEMETRY=off', 'DO_NOT_TRACK=1' ) as $env )
        {
            putenv( $env );
            $this->assertFalse( expSetupTelemetry::enabled( new SetupTelemetryTestIni( array() ) ), $env );
            putenv( strtok( $env, '=' ) );
        }
    }

    public function testHttpsOnly()
    {
        $this->assertSame( expSetupTelemetry::DEFAULT_URL, expSetupTelemetry::url( new SetupTelemetryTestIni( array() ) ) );
        $this->assertSame( 'https://stats.example.org/in', expSetupTelemetry::url( new SetupTelemetryTestIni( array( 'TelemetryURL' => 'https://stats.example.org/in' ) ) ) );
        foreach ( array( 'http://stats.example.org/in', 'ftp://x', 'https://x/?a=b', "https://x/\nHost: y", 'javascript:alert(1)' ) as $url )
            $this->assertSame( '', expSetupTelemetry::url( new SetupTelemetryTestIni( array( 'TelemetryURL' => $url ) ) ), $url );
        $this->assertFalse( expSetupTelemetry::enabled( new SetupTelemetryTestIni( array( 'TelemetryURL' => 'http://stats.example.org/in' ) ) ) );
        $this->assertFalse( expSetupTelemetry::send( array( 'run_id' => str_repeat( 'a', 32 ), 'exponential' => '6.0.15', 'events' => array( 'view.Welcome' ) ), 'http://127.0.0.1/' ) );
    }

    public function testEventsAreCheckedDeduplicatedAndBounded()
    {
        expSetupTelemetry::add( 'done', 'Welcome' );
        expSetupTelemetry::add( 'done', 'Welcome' );
        expSetupTelemetry::add( 'view', 'SystemCheck' );
        expSetupTelemetry::add( 'view', 'Bad Step' );
        expSetupTelemetry::add( 'result', 'maybe' );
        expSetupTelemetry::add( 'result', 'success' );
        $this->assertSame( array( 'done.Welcome', 'view.SystemCheck', 'result.success' ), expSetupTelemetry::events() );
        expSetupTelemetry::add( 'start' );
        expSetupTelemetry::add( 'auto', 'CreateSites' );
        $this->assertSame( array( 'done.Welcome', 'view.SystemCheck', 'result.success', 'start', 'auto.CreateSites' ), expSetupTelemetry::events() );
        foreach ( range( 'A', 'Z' ) as $c )
            expSetupTelemetry::add( 'view', 'Step' . $c . $c );
        $this->assertCount( expSetupTelemetry::MAX_EVENTS, expSetupTelemetry::events() );
    }

    public function testFieldsAreARunOfSchemaTwoAndNothingElse()
    {
        expSetupTelemetry::add( 'start' );
        expSetupTelemetry::add( 'view', 'DatabaseInit' );
        $persistence = array( 'database_info' => array( 'type' => 'mysqli', 'server' => 'db.internal.example', 'user' => 'root', 'password' => 'secret', 'dbname' => 'site' ),
                              'site_info' => array( 'title' => 'My site', 'email' => 'admin@example.org' ) );
        $fields = expSetupTelemetry::fields( str_repeat( 'f', 32 ), $persistence, 'new', 'server', null, 'kickstart' );
        $this->assertSame( array( 'kind', 'schema', 'run_id', 'type', 'channel', 'internal', 'exponential', 'php', 'via', 'events', 'db', 'reinstall' ), array_keys( $fields ) );
        $this->assertSame( 'run', $fields['kind'] );
        $this->assertSame( 2, $fields['schema'] );
        $this->assertSame( 'kickstart', $fields['channel'] );
        $this->assertFalse( $fields['internal'] );
        $this->assertFalse( $fields['reinstall'] );
        $this->assertSame( 'mysqli', $fields['db'] );
        $this->assertSame( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, $fields['php'] );
        $this->assertSame( array( 'start', 'view.DatabaseInit' ), $fields['events'] );
        $body = json_encode( $fields );
        foreach ( array( 'db.internal.example', 'root', 'secret', 'My site', 'admin@example.org' ) as $private )
            $this->assertStringNotContainsString( $private, $body, $private );
        $odd = expSetupTelemetry::fields( str_repeat( 'f', 32 ), array( 'database_info' => array( 'type' => 'somethingnew' ) ), '', 'browser' );
        $this->assertSame( 'other', $odd['db'] );
        $this->assertArrayNotHasKey( 'reinstall', $odd );
    }

    public function testInstallersHandTheirChannelAndRunToTheKernel()
    {
        $this->assertSame( 'cli', expSetupTelemetry::channel( 'cli' ) );
        putenv( 'EXP_TELEMETRY_CHANNEL=installer' );
        $this->assertSame( 'installer', expSetupTelemetry::channel( 'cli' ) );
        putenv( 'EXP_TELEMETRY_CHANNEL=ftp' );
        $this->assertSame( 'cli', expSetupTelemetry::channel( 'cli' ), 'an unknown channel is ignored' );
        $this->assertNull( expSetupTelemetry::inheritedRunId() );
        putenv( 'EXP_TELEMETRY_RUN=' . str_repeat( 'b', 32 ) );
        $this->assertSame( str_repeat( 'b', 32 ), expSetupTelemetry::inheritedRunId() );
        putenv( 'EXP_TELEMETRY_RUN=not-an-id' );
        $this->assertNull( expSetupTelemetry::inheritedRunId() );
        $this->assertFalse( expSetupTelemetry::internal() );
        putenv( 'EXP_TELEMETRY_CHANNEL_INTERNAL=1' );
        $this->assertTrue( expSetupTelemetry::internal() );
        $this->assertTrue( expSetupTelemetry::fields( str_repeat( 'f', 32 ), null, '', 'server', array( 'start' ) )['internal'] );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', expSetupTelemetry::newRunId() );
    }

    public function testAKickstarterRunWithoutResultIsNotLeftPending()
    {
        putenv( 'EXP_SETUP_TELEMETRY=0' );
        $this->assertNull( expSetupTelemetry::cliStart(), 'off: no run, nothing pending' );
        $this->assertFalse( expSetupTelemetry::cliShutdown() );
        putenv( 'EXP_SETUP_TELEMETRY' );
    }

    public function testVersionOnDiskReadsLibVersion()
    {
        $this->assertSame( expSetupTelemetry::version(), expSetupTelemetry::versionOnDisk( getcwd() ) );
        $this->assertSame( '', expSetupTelemetry::versionOnDisk( '/nonexistent' ) );
    }

    public function testVersionComesFromLibVersion()
    {
        $version = expSetupTelemetry::version();
        $this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+([a-z]+\d*)?$/', $version );
        $this->assertStringStartsWith( ExponentialSDK::majorVersion() . '.' . ExponentialSDK::minorVersion() . '.' . ExponentialSDK::release(), $version );
    }

    public function testNewOrReinstall()
    {
        require_once 'kernel/setup/steps/ezstep_installer.php';
        $this->assertSame( 'new', expSetupTelemetry::kind( array() ) );
        $this->assertSame( 'reinstall', expSetupTelemetry::kind( array(), true ) );
        $this->assertSame( 'reinstall', expSetupTelemetry::kind( array( 'site_templates' => array( 0 => array( 'existing_database' => (string)eZStepInstaller::DB_DATA_REMOVE ) ) ) ) );
        $this->assertSame( 'new', expSetupTelemetry::kind( array( 'site_templates' => array( 0 => array( 'existing_database' => eZStepInstaller::DB_DATA_APPEND ) ) ) ) );
    }

    public function testNothingWhenOffOrWithoutRun()
    {
        expSetupTelemetry::add( 'view', 'Welcome' );
        putenv( 'EXP_SETUP_TELEMETRY=0' );
        $this->assertNull( expSetupTelemetry::finishRequest( array(), str_repeat( 'a', 32 ) ) );
        $this->assertSame( array(), expSetupTelemetry::events(), 'the events are forgotten either way' );
        putenv( 'EXP_SETUP_TELEMETRY' );
        expSetupTelemetry::add( 'view', 'Welcome' );
        $this->assertNull( expSetupTelemetry::finishRequest( array(), null ) );
        expSetupTelemetry::add( 'view', 'Welcome' );
        $this->assertNull( expSetupTelemetry::finishRequest( array(), 'not-an-id' ) );
    }
}
