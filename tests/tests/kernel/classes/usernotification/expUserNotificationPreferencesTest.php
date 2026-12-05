<?php
/**
 * The per-user channel preferences of user notifications (expUserNotificationPreferences) without a database: the
 * stored map cleaned, the channels a user gets, what cannot be switched, the operations of the set notifications.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expUserNotificationPreferencesTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expUserNotificationPreferences::$reader = null;
        expUserNotificationPreferences::$writer = null;
        expUserNotificationSubscriptions::setSettingsForTest( null );
        expUserNotificationTypeRegistry::reset();
        expApiOperationCatalogue::reset();
    }

    public function testTheStoredMapIsCleaned()
    {
        $this->assertSame( array( 'a.b' => array( 'email' ) ),
                           expUserNotificationPreferences::clean( array( 'a.b' => array( 'email', 'email', 'Bad Name', 3 ), 'c' => 'email', 7 => array( 'log' ), 'd' => array() ) ) );
    }

    public function testEffectiveChannelsKeepTheSystemChannel()
    {
        $off = array( 't' => array( 'email', 'system' ) );
        $this->assertSame( array( 'system', 'log' ), expUserNotificationPreferences::effective( array( 'system', 'email', 'log' ), $off, 't' ) );
        $this->assertSame( array( 'system', 'email' ), expUserNotificationPreferences::effective( array( 'system', 'email' ), $off, 'other' ) );
        $this->assertFalse( expUserNotificationPreferences::anyOptional( array( 'system' ) ), 'a site sending to the system channel only reads no preference' );
        $this->assertTrue( expUserNotificationPreferences::anyOptional( array( 'system', 'email' ) ) );
    }

    /** The administration's channel page: a posted form changes only the optional switches it carried */
    public function testAPostedFormChangesOnlyTheOptionalSwitchesItShowed()
    {
        $overview = array(
            array( 'type' => 'a.one', 'label' => 'One', 'channels' => array(
                array( 'channel' => 'system', 'enabled' => true, 'required' => true, 'available' => true ),
                array( 'channel' => 'email', 'enabled' => true, 'required' => false, 'available' => true ),
                array( 'channel' => 'log', 'enabled' => false, 'required' => false, 'available' => true ) ) ),
            array( 'type' => 'b.two', 'label' => 'Two', 'channels' => array(
                array( 'channel' => 'system', 'enabled' => true, 'required' => true, 'available' => true ),
                array( 'channel' => 'email', 'enabled' => true, 'required' => false, 'available' => false ) ) ),
        );
        // email of a.one unchecked, log of a.one checked, b.two untouched, the system box and an unknown type posted
        $posted = array( 'a.one' => array( 'log' => '1', 'system' => '1' ), 'b.two' => array( 'email' => '1' ), 'x.y' => array( 'email' => '1' ) );
        $this->assertSame( array( array( 'type' => 'a.one', 'channel' => 'email', 'enabled' => false ),
                                  array( 'type' => 'a.one', 'channel' => 'log', 'enabled' => true ) ),
                           expUserNotificationPreferences::changes( $overview, $posted ) );
        // nothing checked: every optional channel goes off, the system channel never appears
        $this->assertSame( array( array( 'type' => 'a.one', 'channel' => 'email', 'enabled' => false ),
                                  array( 'type' => 'b.two', 'channel' => 'email', 'enabled' => false ) ),
                           expUserNotificationPreferences::changes( $overview, array() ) );
        // with Shown, a switch the form did not carry keeps its state
        $this->assertSame( array( array( 'type' => 'a.one', 'channel' => 'email', 'enabled' => false ) ),
                           expUserNotificationPreferences::changes( $overview, array(), array( 'a.one' => array( 'email' => '1' ) ) ) );
        $this->assertSame( array(), expUserNotificationPreferences::changes( $overview, array(), array() ) );
    }

    public function testWhatCannotBeSwitched()
    {
        $this->assertSame( 'unknown_type', expUserNotificationPreferences::refusal( 'x', 'email', false, array( 'email' ) ) );
        $this->assertSame( 'not_a_channel', expUserNotificationPreferences::refusal( 't', 'email', true, array( 'system' ) ), 'never a channel the site does not send to' );
        $this->assertSame( 'required_channel', expUserNotificationPreferences::refusal( 't', 'system', true, array( 'system', 'email' ) ) );
        $this->assertNull( expUserNotificationPreferences::refusal( 't', 'email', true, array( 'system', 'email' ) ) );
    }

    public function testSetStoresTheUsersOwnMap()
    {
        expUserNotificationTypeRegistry::setSettingsForTest( array( 'List' => array( 'search.saved_matched' ),
                                                                   'Types' => array( 'search.saved_matched' => array( 'Class' => 'expSearchAlertNotificationType' ) ) ) );
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;email' ) );
        $stored = array( 14 => array( 'gone.type' => array( 'email' ) ) );
        expUserNotificationPreferences::$reader = function ( $userId ) use ( &$stored ) { return isset( $stored[$userId] ) ? $stored[$userId] : array(); };
        expUserNotificationPreferences::$writer = function ( $userId, array $map ) use ( &$stored ) { $stored[$userId] = $map; return true; };
        $this->assertNull( expUserNotificationPreferences::set( 14, 'search.saved_matched', 'email', false ) );
        $this->assertSame( array( 'search.saved_matched' => array( 'email' ) ), $stored[14], 'a type the site no longer has is dropped' );
        $this->assertSame( 'required_channel', expUserNotificationPreferences::set( 14, 'search.saved_matched', 'system', false ) );
        $this->assertNull( expUserNotificationPreferences::set( 14, 'search.saved_matched', 'email', true ) );
        $this->assertSame( array(), $stored[14] );
        $this->assertArrayNotHasKey( 15, $stored, 'only the user named' );
    }

    public function testTheOperations()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiNotificationOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        foreach ( array( 'notifications.preferences', 'notifications.preferences.set' ) as $id )
        {
            $operation = $catalogue->operation( $id );
            $this->assertSame( array( 'usernotification', 'use' ), $operation['policy'], $id );
            $this->assertTrue( $operation['internal'], $id );
            $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
        }
        $set = $catalogue->operation( 'notifications.preferences.set' );
        $this->assertSame( 'PUT', $set['method'] );
        $this->assertSame( array( 'type', 'channel', 'enabled' ), array_keys( $set['input']['properties'] ) );
        $this->assertArrayNotHasKey( 'userId', $set['input']['properties'], 'one\'s own account only' );
        $this->assertFalse( $set['input']['additionalProperties'] );
    }
}

?>
