<?php
/**
 * File containing the expUserNotificationWithoutNotifierTest class.
 *
 * symfony/notifier is optional: without it no channel is available, nothing is stored or delivered, every recipient is
 * reported as skipped, and no class that needs Notifier is loaded.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationWithoutNotifierTestType', false ) )
{
    class expUserNotificationWithoutNotifierTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Title"; }
        function text( $n, $view ) { return "Text"; }
        function url( $n, $view ) { return null; }
        function outwardText( array $event ) { return "Event"; }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationWithoutNotifierTest extends ezpDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.nonotifier' ),
            'Types' => array( 'test.nonotifier' => array( 'Class' => 'expUserNotificationWithoutNotifierTestType' ) ) ) );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
        expUserNotificationChannelRegistry::setNotifierInstalledForTest( false );
    }

    protected function tearDown(): void
    {
        expUserNotificationChannelRegistry::setNotifierInstalledForTest( null );
        expUserNotificationSubscriptions::setSettingsForTest( null );
        expUserNotificationService::resetInstance();
        expUserNotificationTypeRegistry::reset();
        parent::tearDown();
    }

    public function testEveryChannelIsUnavailableWithItsReason()
    {
        foreach ( expUserNotificationChannelRegistry::names() as $name )
        {
            $this->assertSame( array( 'available' => false, 'reason' => 'notifier missing' ),
                               expUserNotificationChannelRegistry::availability( $name ), $name );
            $this->assertFalse( expUserNotificationChannelRegistry::isOutward( $name ), $name );
        }
        $this->assertSame( array( 'available' => false, 'reason' => 'unknown' ),
                           expUserNotificationChannelRegistry::availability( 'nowhere' ) );
    }

    public function testNoNotifierIsBuilt()
    {
        $this->expectException( RuntimeException::class );
        expUserNotificationChannelRegistry::notifier( array( 'system' ) );
    }

    public function testNotifyStoresNothingAndSkipsEveryRecipient()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;log' ) );
        $result = expUserNotificationService::notify( 'test.nonotifier', array( 801, 802 ), array(),
                                                      array( 'actorId' => 0, 'source' => 'test', 'reference' => 'ref-nn' ) );
        $this->assertTrue( $result->isEmpty() );
        $this->assertSame( array( array( 'userId' => 801, 'reason' => 'notifier_missing' ),
                                  array( 'userId' => 802, 'reason' => 'notifier_missing' ) ), $result->skipped() );
    }

    public function testTheRealCheckFollowsTheInstalledPackage()
    {
        expUserNotificationChannelRegistry::setNotifierInstalledForTest( null );
        $this->assertSame( interface_exists( 'Symfony\\Component\\Notifier\\Channel\\ChannelInterface' ),
                           expUserNotificationChannelRegistry::notifierInstalled() );
    }
}
