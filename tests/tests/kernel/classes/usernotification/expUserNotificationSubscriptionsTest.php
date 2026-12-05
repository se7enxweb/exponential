<?php
/**
 * File containing the expUserNotificationSubscriptionsTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUserNotificationSubscriptionsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expUserNotificationSubscriptions::setSettingsForTest( null );
        expUserNotificationChannelRegistry::setChannelsForTest( null );
    }

    public function testOwnLineWinsOverDefault()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( 'a.b' => 'system;log', '*' => 'system' ) );
        $this->assertSame( array( 'system', 'log' ), expUserNotificationSubscriptions::names( 'a.b' ) );
    }

    public function testDefaultForTypeWithoutLine()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( 'a.b' => 'log', '*' => 'system' ) );
        $this->assertSame( array( 'system' ), expUserNotificationSubscriptions::names( 'c.d' ) );
    }

    public function testListIsTrimmedLowerCasedAndDeduplicated()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => ' System ; log;;system ' ) );
        $this->assertSame( array( 'system', 'log' ), expUserNotificationSubscriptions::names( 'a.b' ) );
    }

    public function testNoSettingsGiveNoChannels()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array() );
        $this->assertSame( array(), expUserNotificationSubscriptions::names( 'a.b' ) );
    }

    public function testUnknownChannelIsSkippedAndNamed()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;carrierpigeon;log' ) );
        $resolved = expUserNotificationSubscriptions::resolve( 'a.b', false );
        $this->assertSame( array( 'system', 'log' ), $resolved['channels'] );
        $this->assertSame( array( 'carrierpigeon' => 'unknown' ), $resolved['skipped'] );
    }

    public function testUnavailableChannelIsSkippedWithItsReason()
    {
        expUserNotificationChannelRegistry::setChannelsForTest( array( 'system' => 'expUserNotificationSystemChannel',
                                                                       'chat' => 'expUserNotificationSubscriptionsTestUnavailable' ) );
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'chat;system' ) );
        $resolved = expUserNotificationSubscriptions::resolve( 'a.b', false );
        $this->assertSame( array( 'system' ), $resolved['channels'] );
        $this->assertSame( array( 'chat' => 'no transport' ), $resolved['skipped'] );
    }

    public function testDifferentSettingsGiveDifferentChannels()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( 'task.waiting' => 'system;log' ) );
        $first = expUserNotificationSubscriptions::resolve( 'task.waiting', false );
        expUserNotificationSubscriptions::setSettingsForTest( array( 'task.waiting' => 'system' ) );
        $second = expUserNotificationSubscriptions::resolve( 'task.waiting', false );
        $this->assertSame( array( 'system', 'log' ), $first['channels'] );
        $this->assertSame( array( 'system' ), $second['channels'] );
    }

    public function testRegistryAvailability()
    {
        $this->assertSame( array( 'available' => true, 'reason' => '' ), expUserNotificationChannelRegistry::availability( 'system' ) );
        $this->assertSame( array( 'available' => true, 'reason' => '' ), expUserNotificationChannelRegistry::availability( 'log' ) );
        $this->assertFalse( expUserNotificationChannelRegistry::availability( 'nope' )['available'] );
        $this->assertSame( 'unknown', expUserNotificationChannelRegistry::availability( 'nope' )['reason'] );
    }

    public function testNotifierHoldsOnlyTheNamedChannels()
    {
        $notifier = expUserNotificationChannelRegistry::notifier( array( 'log', 'nope' ) );
        $lines = array();
        expUserNotificationLogChannel::setWriterForTest( function ( $line ) use ( &$lines ) { $lines[] = $line; } );
        $message = new expUserNotificationMessage( 'a.b', array( 1, 2 ), array(), array( 'source' => 's', 'reference' => 'r1' ), array( 'log' ) );
        $notifier->send( $message );
        expUserNotificationLogChannel::setWriterForTest( null );
        $this->assertCount( 1, $lines );
        $this->assertStringContainsString( 'a.b', $lines[0] );
        $this->assertStringContainsString( 'reference=r1', $lines[0] );
        $this->assertStringContainsString( '2 recipients', $lines[0] );
    }
}

class expUserNotificationSubscriptionsTestUnavailable
{
    public static function availability()
    {
        return array( 'available' => false, 'reason' => 'no transport' );
    }
}
