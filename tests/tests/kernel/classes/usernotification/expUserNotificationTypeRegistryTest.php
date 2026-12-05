<?php
/**
 * The type registry and the type contract: identifier convention, refused classes, the unknown type, base type defaults.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUserNotificationTypeRegistryTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        $dir = dirname( __DIR__, 5 ) . '/kernel/classes/usernotification/';
        foreach ( array( 'expusernotificationtype', 'expusernotificationbasetype', 'expusernotificationunknowntype',
                         'expusernotificationview', 'expusernotificationtyperegistry' ) as $f )
            require_once $dir . $f . '.php';
        if ( !class_exists( 'expUserNotificationRegistryFixtureType', false ) )
        {
            eval( 'class expUserNotificationRegistryFixtureType extends expUserNotificationBaseType {
                function label() { return "Fixture"; }
                function title( $n, $view ) { return "Title"; }
                function text( $n, $view ) { return "Text"; }
                function url( $n, $view ) { return "/fixture"; }
                function outwardText( array $event ) { return "Fixture event"; }
            }
            class expUserNotificationRegistryNotAType {}' );
        }
    }

    protected function tearDown(): void
    {
        expUserNotificationTypeRegistry::reset();
    }

    private function registry( array $settings )
    {
        expUserNotificationTypeRegistry::setSettingsForTest( $settings );
    }

    private function fixture( $category = null )
    {
        $s = array( 'Class' => 'expUserNotificationRegistryFixtureType' );
        if ( $category !== null )
            $s['MailCategory'] = $category;
        return $s;
    }

    public static function validIdentifiers()
    {
        return array( array( 'workflow.stage_entered' ), array( 'a.b' ), array( 'newsletter.sent.ok' ), array( 'x1_y.z2' ) );
    }

    public static function invalidIdentifiers()
    {
        return array( array( 'workflow' ), array( 'Workflow.entered' ), array( '1a.b' ), array( 'a.' ), array( '.a' ),
                      array( 'a..b' ), array( "a.b\n" ), array( 'a.B' ), array( 'a-b.c' ), array( 'a.b c' ), array( '' ),
                      array( 'a.' . str_repeat( 'x', 99 ) ) );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'validIdentifiers' )]
    public function testValidIdentifierIsAccepted( $id )
    {
        $this->assertTrue( expUserNotificationTypeRegistry::isValidIdentifier( $id ) );
        $this->registry( array( 'List' => array( $id ), 'Types' => array( $id => $this->fixture() ) ) );
        $this->assertTrue( expUserNotificationTypeRegistry::has( $id ) );
        $this->assertSame( array( $id ), expUserNotificationTypeRegistry::identifiers() );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'invalidIdentifiers' )]
    public function testInvalidIdentifierIsRefusedWithoutException( $id )
    {
        $this->assertFalse( expUserNotificationTypeRegistry::isValidIdentifier( $id ) );
        $this->registry( array( 'List' => array( $id ), 'Types' => array( $id => $this->fixture() ) ) );
        $this->assertFalse( expUserNotificationTypeRegistry::has( $id ) );
        $this->assertSame( array(), expUserNotificationTypeRegistry::identifiers() );
    }

    public function testHundredCharactersAreStillValid()
    {
        $id = 'a.' . str_repeat( 'x', 98 );
        $this->assertSame( 100, strlen( $id ) );
        $this->assertTrue( expUserNotificationTypeRegistry::isValidIdentifier( $id ) );
    }

    public function testUnknownClassIsIgnored()
    {
        $this->registry( array( 'List' => array( 'a.missing', 'a.nottype', 'a.ok' ),
                                'Types' => array( 'a.missing' => array( 'Class' => 'NoSuchClassAnywhere' ),
                                                  'a.nottype' => array( 'Class' => 'expUserNotificationRegistryNotAType' ),
                                                  'a.ok' => $this->fixture() ) ) );
        $this->assertSame( array( 'a.ok' ), expUserNotificationTypeRegistry::identifiers() );
        $this->assertFalse( expUserNotificationTypeRegistry::has( 'a.missing' ) );
        $this->assertFalse( expUserNotificationTypeRegistry::has( 'a.nottype' ) );
    }

    public function testRegisteredTypeIsReturnedWithItsLabelAndMailCategory()
    {
        $this->registry( array( 'List' => array( 'a.ok', 'a.mail' ),
                                'Types' => array( 'a.ok' => $this->fixture(), 'a.mail' => $this->fixture( 'collaboration' ) ) ) );
        $this->assertInstanceOf( 'expUserNotificationRegistryFixtureType', expUserNotificationTypeRegistry::get( 'a.ok' ) );
        $this->assertSame( array( 'a.ok' => 'Fixture', 'a.mail' => 'Fixture' ), expUserNotificationTypeRegistry::labels() );
        $this->assertSame( 'system', expUserNotificationTypeRegistry::mailCategory( 'a.ok' ) );
        $this->assertSame( 'collaboration', expUserNotificationTypeRegistry::mailCategory( 'a.mail' ) );
    }

    public function testUnregisteredTypeRendersAsUnknown()
    {
        $this->registry( array( 'List' => array(), 'Types' => array() ) );
        $type = expUserNotificationTypeRegistry::get( 'gone.extension_type' );
        $this->assertInstanceOf( 'expUserNotificationUnknownType', $type );
        $view = new expUserNotificationView( 1, function () { return 'readable'; }, function () { return 'Name'; } );
        $this->assertSame( 'Notification of an unknown type', $type->text( null, $view ) );
        $this->assertNull( $type->url( null, $view ) );
        $this->assertSame( 'system', expUserNotificationTypeRegistry::mailCategory( 'gone.extension_type' ) );
    }

    public function testAThrowingTypeFallsBackToTheUnknownType()
    {
        eval( 'class expUserNotificationRegistryThrowingType extends expUserNotificationRegistryFixtureType {
            function label() { throw new RuntimeException( "x" ); }
            function text( $n, $view ) { throw new RuntimeException( "x" ); }
            function url( $n, $view ) { throw new RuntimeException( "x" ); }
        }' );
        $this->registry( array( 'List' => array( 'a.bad' ), 'Types' => array( 'a.bad' => array( 'Class' => 'expUserNotificationRegistryThrowingType' ) ) ) );
        $view = new expUserNotificationView( 1, function () { return 'none'; }, function () { return null; } );
        $this->assertSame( 'Notification of an unknown type', expUserNotificationTypeRegistry::call( 'a.bad', 'text', array( null, $view ) ) );
        $this->assertNull( expUserNotificationTypeRegistry::call( 'a.bad', 'url', array( null, $view ) ) );
        $this->assertSame( array( 'a.bad' => 'Unknown notification' ), expUserNotificationTypeRegistry::labels() );
        $this->assertSame( 'Title', expUserNotificationTypeRegistry::call( 'a.bad', 'title', array( null, $view ) ) );
    }

    public function testBaseTypeMailDefaultsToTitleAndText()
    {
        $type = new expUserNotificationRegistryFixtureType();
        $view = new expUserNotificationView( 1, function () { return 'none'; }, function () { return null; } );
        $this->assertSame( 'Title', $type->mailSubject( null, $view ) );
        $this->assertSame( 'Text', $type->mailText( null, $view ) );
        $this->assertInstanceOf( 'expUserNotificationType', $type );
    }

    public function testSettingsFileShipsTheDocumentedDefaults()
    {
        $file = dirname( __DIR__, 5 ) . '/settings/usernotification.ini';
        $this->assertFileExists( $file );
        $text = file_get_contents( $file );
        $this->assertStringContainsString( "[Subscriptions]\nChannels[]\nChannels[*]=system", $text );
        $this->assertMatchesRegularExpression( '/^\[Outward\]\nDelivery=disabled$/m', $text );
        $this->assertDoesNotMatchRegularExpression( '/^(Chat|Sms|Push)\[[^\]]*\]=./m', $text, 'no DSN in a versioned INI' );
        $this->assertDoesNotMatchRegularExpression( '/^To=./m', $text );
    }
}
