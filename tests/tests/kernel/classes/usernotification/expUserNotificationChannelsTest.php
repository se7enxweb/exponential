<?php
/**
 * File containing the expUserNotificationChannelsTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationChannelsTestType', false ) )
{
    class expUserNotificationChannelsTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Title"; }
        function text( $n, $view ) { return "Text"; }
        function url( $n, $view ) { return null; }
        function outwardText( array $event ) { return "Event"; }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationChannelsTest extends ezpDatabaseTestCase
{
    private $lines = array();

    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.chan' ),
            'Types' => array( 'test.chan' => array( 'Class' => 'expUserNotificationChannelsTestType' ) ) ) );
        $lines = &$this->lines;
        expUserNotificationLogChannel::setWriterForTest( function ( $line ) use ( &$lines ) { $lines[] = $line; } );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
    }

    protected function tearDown(): void
    {
        expUserNotificationLogChannel::setWriterForTest( null );
        expUserNotificationSubscriptions::setSettingsForTest( null );
        expUserNotificationService::resetInstance();
        expUserNotificationTypeRegistry::reset();
        parent::tearDown();
    }

    private function notify( array $users )
    {
        return expUserNotificationService::notify( 'test.chan', $users, array(), array( 'actorId' => 0, 'source' => 'test', 'reference' => 'ref-9' ) );
    }

    public function testSystemOnlyStoresForEachUser()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system' ) );
        $result = $this->notify( array( 801, 802 ) );
        $this->assertCount( 2, $result->storedIds() );
        $this->assertSame( array(), $this->lines );
    }

    public function testLogOnlyWritesOneLineAndStoresNothing()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( 'test.chan' => 'log' ) );
        $result = $this->notify( array( 801, 802, 803 ) );
        $this->assertSame( array(), $result->storedIds() );
        $this->assertCount( 1, $this->lines );
        $this->assertStringContainsString( 'test.chan', $this->lines[0] );
        $this->assertStringContainsString( 'reference=ref-9', $this->lines[0] );
        $this->assertStringContainsString( '3 recipients', $this->lines[0] );
    }

    public function testAUserWhoSwitchedOffAChannelGetsTheOthers()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;log' ) );
        expUserNotificationPreferences::$reader = function ( $userId ) {
            return $userId === 802 ? array( 'test.chan' => array( 'log', 'system' ) ) : array();
        };
        try
        {
            $result = $this->notify( array( 801, 802 ) );
        }
        finally
        {
            expUserNotificationPreferences::$reader = null;
        }
        $this->assertCount( 2, $result->storedIds(), 'the system channel cannot be switched off' );
        $this->assertCount( 1, $this->lines );
        $this->assertStringContainsString( '1 recipient', $this->lines[0], 'only 801 is written to the log channel' );
    }

    public function testUnknownChannelDoesNotStopTheOthers()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'nowhere;system;log' ) );
        $result = $this->notify( array( 801 ) );
        $this->assertCount( 1, $result->storedIds() );
        $this->assertCount( 1, $this->lines );
    }

    public function testOtherSettingsMeanOtherChannels()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;log' ) );
        $this->assertCount( 1, $this->notify( array( 801 ) )->storedIds() );
        $this->assertCount( 1, $this->lines );
        $this->lines = array();
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system' ) );
        $this->assertCount( 1, $this->notify( array( 801 ) )->storedIds() );
        $this->assertSame( array(), $this->lines );
    }

    public function testNoUsableChannelStoresNothingAndDoesNotThrow()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'nowhere' ) );
        $result = $this->notify( array( 801 ) );
        $this->assertTrue( $result->isEmpty() );
    }

    public function testActorIsNotCountedInTheLogLine()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'log' ) );
        expUserNotificationService::notify( 'test.chan', array( 801, 802 ), array(), array( 'actorId' => 801, 'source' => 'test' ) );
        $this->assertStringContainsString( '1 recipients', $this->lines[0] );
    }
}
