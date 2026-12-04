<?php
/**
 * File containing the expUserNotificationSubscriptionsCommandTest class.
 *
 * The exp:usernotification:subscriptions command resolves from the registries with an injected INI: the text, the
 * JSON and the siteaccess line, and it changes nothing.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\Command\Kernel\Usernotificationsubscriptions as Command;

if ( !class_exists( 'expUserNotificationSubscriptionsCommandTestType', false ) )
{
    class expUserNotificationSubscriptionsCommandTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Title"; }
        function text( $n, $view ) { return "Text"; }
        function url( $n, $view ) { return ''; }
        function outwardText( array $event ) { return "Text"; }
    }
}

class expUserNotificationSubscriptionsCommandTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'alpha.one', 'beta.two' ),
            'Types' => array( 'alpha.one' => array( 'Class' => 'expUserNotificationSubscriptionsCommandTestType' ),
                              'beta.two' => array( 'Class' => 'expUserNotificationSubscriptionsCommandTestType' ) ) ) );
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system', 'alpha.one' => 'system;nosuch;chat' ) );
        expUserNotificationOutward::setSettingsForTest( array( 'Delivery' => 'disabled', 'Guards' => array( 'alpha' => 'Foo::bar' ),
                                                               'Transports' => array( 'Chat' => array( 'team' => 'slack://secret-token@default' ) ) ) );
    }

    protected function tearDown(): void
    {
        expUserNotificationTypeRegistry::reset();
        expUserNotificationSubscriptions::setSettingsForTest( null );
        expUserNotificationOutward::setSettingsForTest( null );
    }

    public function testTypesShowTheirOwnLineAndTheDefault()
    {
        $report = Command::report( 'site_a' );
        $this->assertSame( array( 'system' ), $report['types']['alpha.one']['channels'] );
        $this->assertSame( array( 'system', 'nosuch', 'chat' ), $report['types']['alpha.one']['written'] );
        $this->assertArrayHasKey( 'nosuch', $report['types']['alpha.one']['skipped'] );
        $this->assertSame( array( 'system' ), $report['types']['beta.two']['channels'] );
        $this->assertSame( array( 'system' ), $report['default']['channels'] );
    }

    public function testChannelAvailabilityAndTheOutwardSwitchAreListed()
    {
        $report = Command::report( 'site_a' );
        $this->assertTrue( $report['channels']['system']['available'] );
        $this->assertFalse( $report['channels']['sms']['available'] );
        $this->assertTrue( $report['channels']['chat']['outward'] );
        $this->assertFalse( $report['outward']['enabled'] );
        $this->assertSame( array( 'alpha' ), $report['outward']['guards'] );
    }

    public function testTheSiteaccessLineSaysNoOtherSiteaccessWasLookedAt()
    {
        $lines = Command::lines( Command::report( 'site_a' ) );
        $this->assertSame( 'Siteaccess: site_a', $lines[0] );
        $this->assertSame( 'Siteaccess site_a; other siteaccesses were not looked at', end( $lines ) );
    }

    public function testTextNamesEachTypeAndWhatWasSkipped()
    {
        $text = implode( "\n", Command::lines( Command::report( 'site_a' ) ) );
        $this->assertStringContainsString( 'alpha.one: system; skipped: nosuch (unknown), chat', $text );
        $this->assertStringContainsString( 'beta.two: system', $text );
        $this->assertStringContainsString( 'Outward delivery: disabled', $text );
    }

    public function testNeitherFormatShowsATransportAddressOrSecret()
    {
        $report = Command::report( 'site_a' );
        $this->assertStringNotContainsString( 'secret-token', json_encode( $report ) );
        $this->assertStringNotContainsString( 'secret-token', implode( "\n", Command::lines( $report ) ) );
    }

    public function testTheJsonFormIsValidAndComplete()
    {
        $decoded = json_decode( json_encode( Command::report( 'site_a' ) ), true );
        $this->assertSame( 'site_a', $decoded['siteaccess'] );
        foreach ( array( 'types', 'default', 'channels', 'outward', 'note' ) as $key )
            $this->assertArrayHasKey( $key, $decoded );
    }

    public function testNoTypesIsSaidPlainly()
    {
        expUserNotificationTypeRegistry::setSettingsForTest( array( 'List' => array(), 'Types' => array() ) );
        $this->assertContains( '  none registered', Command::lines( Command::report( 'x' ) ) );
    }
}
