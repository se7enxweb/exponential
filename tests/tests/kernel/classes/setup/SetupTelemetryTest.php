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
        foreach ( array( 'EXP_SETUP_TELEMETRY', 'DO_NOT_TRACK' ) as $name )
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
        $this->assertFalse( expSetupTelemetry::send( array( 'r' => str_repeat( 'a', 32 ), 'v' => '6.0.15', 'e' => 'view.Welcome' ), 'http://127.0.0.1/' ) );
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
        foreach ( range( 'A', 'Z' ) as $c )
            expSetupTelemetry::add( 'view', 'Step' . $c );
        $this->assertCount( expSetupTelemetry::MAX_EVENTS, expSetupTelemetry::events() );
    }

    public function testFieldsCarryNothingElse()
    {
        expSetupTelemetry::add( 'view', 'DatabaseInit' );
        $persistence = array( 'database_info' => array( 'type' => 'mysqli', 'server' => 'db.internal.example', 'user' => 'root', 'password' => 'secret', 'dbname' => 'site' ),
                              'site_info' => array( 'title' => 'My site', 'email' => 'admin@example.org' ) );
        $fields = expSetupTelemetry::fields( str_repeat( 'f', 32 ), $persistence, 'new', 'server' );
        $this->assertSame( array( 'r', 'v', 'php', 'db', 'k', 'via', 'e' ), array_keys( $fields ) );
        $this->assertSame( 'mysqli', $fields['db'] );
        $this->assertSame( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, $fields['php'] );
        $this->assertSame( 'view.DatabaseInit', $fields['e'] );
        $body = http_build_query( $fields );
        foreach ( array( 'db.internal.example', 'root', 'secret', 'My site', 'admin@example.org', 'site' . '&' ) as $private )
            $this->assertStringNotContainsString( urlencode( $private ), $body, $private );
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
