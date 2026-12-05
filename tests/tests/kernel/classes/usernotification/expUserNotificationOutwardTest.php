<?php
/**
 * File containing the expUserNotificationOutwardTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationOutwardTestType', false ) )
{
    class expUserNotificationOutwardTestType extends expUserNotificationBaseType
    {
        public static $events = array();

        function label() { return "Task waiting"; }
        function title( $n, $view ) { return "Task waiting"; }
        function text( $n, $view ) { return "A task is waiting for you."; }
        function url( $n, $view ) { return null; }
        function outwardText( array $event )
        {
            self::$events[] = $event;
            $instance = isset( $event['data']['instance'] ) ? (int)$event['data']['instance'] : 0;
            return 'Task waiting for ' . (int)$event['recipientCount'] . ' people, workflow instance ' . $instance . ': '
                   . $event['adminUrl'] . '/workflow/instance/' . $instance;
        }
    }
}

if ( !class_exists( 'expUserNotificationOutwardTestEmptyType', false ) )
{
    class expUserNotificationOutwardTestEmptyType extends expUserNotificationOutwardTestType
    {
        function outwardText( array $event ) { return '  '; }
    }

    class expUserNotificationOutwardTestThrowingType extends expUserNotificationOutwardTestType
    {
        function outwardText( array $event ) { throw new RuntimeException( 'broken for outward.person.a@example.org' ); }
    }
}

if ( !class_exists( 'expUserNotificationOutwardTestTransport', false ) )
{
    class expUserNotificationOutwardTestTransport implements Symfony\Component\Notifier\Transport\TransportInterface
    {
        public static $sent = array();
        public static $fail = false;
        /** @var callable|null runs while a message is posted */
        public static $during = null;

        public function send( Symfony\Component\Notifier\Message\MessageInterface $message ): ?Symfony\Component\Notifier\Message\SentMessage
        {
            if ( self::$during !== null )
                call_user_func( self::$during );
            if ( self::$fail )
                throw new RuntimeException( 'cannot reach chat://secret-token@chat.example.org for +19998887777' );
            self::$sent[] = $message->getSubject();
            return null;
        }

        public function supports( Symfony\Component\Notifier\Message\MessageInterface $message ): bool
        {
            return true;
        }

        public function __toString(): string
        {
            return 'test';
        }
    }
}

if ( !class_exists( 'expUserNotificationOutwardTestGuard', false ) )
{
    class expUserNotificationOutwardTestGuard
    {
        public static $allow = true;

        public static function allow() { return self::$allow; }
        public static function throws() { throw new RuntimeException( 'guard broken' ); }
        public static function returnsOne() { return 1; }
        public function notStatic() { return true; }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationOutwardTest extends ezpDatabaseTestCase
{
    const USER_A = 880101;
    const USER_B = 880102;
    const LOGIN_A = 'outward-person-a';
    const LOGIN_B = 'outward-person-b';
    const ADDRESS_A = 'outward.person.a@example.org';
    const ADDRESS_B = 'outward.person.b@example.org';

    private $siteURLBackup;
    private $logLines = array();

    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.outward', 'test.empty', 'test.throwing' ),
            'Types' => array( 'test.outward' => array( 'Class' => 'expUserNotificationOutwardTestType' ),
                              'test.empty' => array( 'Class' => 'expUserNotificationOutwardTestEmptyType' ),
                              'test.throwing' => array( 'Class' => 'expUserNotificationOutwardTestThrowingType' ) ) ) );
        $lines = &$this->logLines;
        expUserNotificationOutward::setLogWriterForTest( function ( $line ) use ( &$lines ) { $lines[] = $line; } );
        expUserNotificationOutwardTestTransport::$sent = array();
        expUserNotificationOutwardTestTransport::$fail = false;
        expUserNotificationOutwardTestTransport::$during = null;
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;chat' ) );
        $this->outwardSettings( array() );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
        expUserNotificationOutwardTestType::$events = array();
        expUserNotificationOutwardTestGuard::$allow = true;
        $ini = eZINI::instance();
        $this->siteURLBackup = $ini->variable( 'SiteSettings', 'SiteURL' );
        $ini->setVariable( 'SiteSettings', 'SiteURL', 'admin.example.org/site_admin' );
        $db = eZDB::instance();
        foreach ( array( 'expusernotif', 'expusernotif_delivery' ) as $table )
            $db->query( 'DELETE FROM ' . $table );
        $this->makeUser( self::USER_A, self::LOGIN_A, self::ADDRESS_A );
        $this->makeUser( self::USER_B, self::LOGIN_B, self::ADDRESS_B );
    }

    protected function tearDown(): void
    {
        eZINI::instance()->setVariable( 'SiteSettings', 'SiteURL', $this->siteURLBackup );
        expUserNotificationOutward::setSettingsForTest( null );
        expUserNotificationOutward::setTransportFactoryForTest( null );
        expUserNotificationOutward::setLogWriterForTest( null );
        expUserNotificationOutwardTestTransport::$during = null;
        expUserNotificationSubscriptions::setSettingsForTest( null );
        expUserNotificationService::resetInstance();
        expUserNotificationTypeRegistry::reset();
        parent::tearDown();
    }

    private function outwardSettings( array $overrides )
    {
        expUserNotificationOutward::setSettingsForTest( $overrides + array(
            'Delivery' => 'enabled',
            'Guards' => array(),
            'Transports' => array( 'Chat' => array( 'team' => 'null://null' ), 'Sms' => array(), 'Push' => array() ),
            'SmsTo' => '',
            'MaxAttempts' => 5 ) );
    }

    private function makeUser( $id, $login, $email )
    {
        $db = eZDB::instance();
        $db->query( 'DELETE FROM ezuser WHERE contentobject_id = ' . (int)$id );
        $db->query( 'DELETE FROM ezuser_setting WHERE user_id = ' . (int)$id );
        $db->query( 'INSERT INTO ezuser ( contentobject_id, login, email, password_hash, password_hash_type ) VALUES ( '
                    . (int)$id . ", '" . $db->escapeString( $login ) . "', '" . $db->escapeString( $email ) . "', 'x', 1 )" );
        $db->query( 'INSERT INTO ezuser_setting ( user_id, is_enabled, max_login ) VALUES ( ' . (int)$id . ', 1, 10 )' );
        eZUser::purgeUserCacheByUserId( $id );
    }

    private function notify( array $options = array(), $type = 'test.outward' )
    {
        return expUserNotificationService::notify( $type, array( self::USER_A, self::USER_B ), array( 'instance' => 4711 ),
                                                   $options + array( 'actorId' => 0, 'source' => 'test', 'reference' => 'instance:4711',
                                                                     'contentObjectId' => 1, 'outward' => true ) );
    }

    private function useTestTransport()
    {
        expUserNotificationOutward::setTransportFactoryForTest( function ( $dsn ) { return new expUserNotificationOutwardTestTransport(); } );
        $this->outwardSettings( array( 'Transports' => array( 'Chat' => array( 'team' => 'chat://secret-token@chat.example.org' ) ),
                                       'SmsTo' => '+19998887777', 'MaxAttempts' => 2 ) );
    }

    private function pendingRow( $payload )
    {
        $row = new expUserNotificationDelivery( array( 'notification_id' => 0, 'channel' => 'chat', 'transport' => 'team',
                                                       'type' => 'test.outward', 'source' => 'test', 'reference' => 'r',
                                                       'siteaccess' => '', 'payload' => $payload, 'state' => 'pending',
                                                       'reason' => '', 'attempts' => 0, 'created' => time(), 'modified' => time() ) );
        $row->store();
        return expUserNotificationDelivery::fetch( $row->attribute( 'id' ) );
    }

    /** @return expUserNotificationDelivery[] */
    private function rows( $channel = 'chat' )
    {
        return (array)eZPersistentObject::fetchObjectList( expUserNotificationDelivery::definition(), null, array( 'channel' => $channel ), array( 'id' => 'asc' ), null, true );
    }

    public function testRegistryKnowsTheOutwardChannels()
    {
        foreach ( array( 'chat', 'sms', 'push' ) as $name )
        {
            $this->assertContains( $name, expUserNotificationChannelRegistry::names() );
            $this->assertTrue( expUserNotificationChannelRegistry::isOutward( $name ), $name );
        }
        foreach ( array( 'system', 'email', 'browser', 'log', 'nope' ) as $name )
            $this->assertFalse( expUserNotificationChannelRegistry::isOutward( $name ), $name );
        $this->assertTrue( expUserNotificationChannelRegistry::availability( 'chat' )['available'] );
    }

    /** Scenario: No bridge package installed */
    public function testMissingBridgeMakesTheChannelUnavailableAndTheDeliverySkipped()
    {
        if ( class_exists( 'Symfony\Component\Notifier\Bridge\Slack\SlackTransportFactory' ) )
            $this->markTestSkipped( 'the Slack bridge is installed' );
        $this->outwardSettings( array( 'Transports' => array( 'Chat' => array( 'team' => 'slack://placeholder@default?channel=ops' ) ) ) );
        $this->assertSame( array( 'available' => false, 'reason' => 'unsupported scheme' ), expUserNotificationChannelRegistry::availability( 'chat' ) );

        $result = $this->notify();
        $this->assertCount( 2, $result->storedIds(), 'the internal channel still delivers' );
        $this->assertSame( 0, $result->queued() );
        $this->assertContains( 'unavailable', array_column( $result->skipped(), 'reason' ) );
        $rows = $this->rows();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'skipped', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 'unavailable', $rows[0]->attribute( 'reason' ) );
    }

    public function testEmptyDsnAndMissingSmsDestinationAreUnavailable()
    {
        $this->outwardSettings( array( 'Transports' => array( 'Chat' => array( 'team' => '' ), 'Sms' => array( 'team' => 'null://null' ) ) ) );
        $this->assertSame( array( 'available' => false, 'reason' => 'no transport' ), expUserNotificationOutward::availability( 'chat' ) );
        $this->assertSame( array( 'available' => false, 'reason' => 'no destination' ), expUserNotificationOutward::availability( 'sms' ) );
        $this->assertSame( array( 'available' => false, 'reason' => 'no transport' ), expUserNotificationOutward::availability( 'push' ) );
    }

    /** Scenario: Chat post of a waiting task (payload part) */
    public function testChatPostCarriesCountIdAndLinkButNoPersonalData()
    {
        $result = $this->notify();
        $this->assertCount( 2, $result->storedIds() );
        $this->assertSame( 1, $result->queued() );
        $rows = $this->rows();
        $this->assertCount( 1, $rows, 'one row per event, not per recipient' );
        $this->assertSame( 'pending', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 'team', $rows[0]->attribute( 'transport' ) );
        $this->assertSame( 0, (int)$rows[0]->attribute( 'notification_id' ) );

        $payload = $rows[0]->payloadArray();
        $this->assertSame( array( 'text' ), array_keys( $payload ) );
        $text = $payload['text'];
        $this->assertStringContainsString( 'for 2 people', $text );
        $this->assertStringContainsString( '4711', $text );
        $this->assertStringContainsString( 'https://admin.example.org/site_admin/workflow/instance/4711', $text );

        $this->assertCount( 1, expUserNotificationOutwardTestType::$events );
        $event = expUserNotificationOutwardTestType::$events[0];
        $this->assertSame( array( 'type', 'source', 'reference', 'recipientCount', 'data', 'adminUrl' ), array_keys( $event ) );
        $this->assertSame( 2, $event['recipientCount'] );
        $forbidden = array( self::LOGIN_A, self::LOGIN_B, self::ADDRESS_A, self::ADDRESS_B, 'A task is waiting for you.' );
        $object = eZContentObject::fetch( 1 );
        if ( $object instanceof eZContentObject && (string)$object->name() !== '' )
            $forbidden[] = (string)$object->name();
        $seen = json_encode( $event ) . "\n" . $rows[0]->attribute( 'payload' ) . "\n" . $rows[0]->attribute( 'reason' );
        foreach ( $forbidden as $needle )
            $this->assertStringNotContainsString( $needle, $seen );
    }

    /** Scenario: Switch off */
    public function testSwitchOffQueuesNothingAndTheInternalChannelsDeliver()
    {
        $this->outwardSettings( array( 'Delivery' => 'disabled' ) );
        $result = $this->notify();
        $this->assertCount( 2, $result->storedIds() );
        $this->assertSame( 0, $result->queued() );
        $rows = $this->rows();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'skipped', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 'outward_off', $rows[0]->attribute( 'reason' ) );
        $this->assertSame( '{}', $rows[0]->attribute( 'payload' ) );
        $this->assertSame( array(), expUserNotificationOutwardTestType::$events, 'no outward text is even built' );
    }

    public function testSwitchTurnedOffAfterQueueingSendsNothing()
    {
        $this->notify();
        $this->outwardSettings( array( 'Delivery' => 'disabled' ) );
        $row = $this->rows()[0];
        $this->assertSame( 'skipped', expUserNotificationOutward::send( $row ) );
        $stored = expUserNotificationDelivery::fetch( $row->attribute( 'id' ) );
        $this->assertSame( 'outward_off', $stored->attribute( 'reason' ) );
        $this->assertSame( 0, (int)$stored->attribute( 'attempts' ) );
    }

    public function testOutwardOptionFailsClosed()
    {
        foreach ( array( false, 0, '0', '', null ) as $value )
        {
            $result = $this->notify( array( 'outward' => $value ) );
            $this->assertCount( 2, $result->storedIds(), var_export( $value, true ) );
            $this->assertSame( 0, $result->queued(), var_export( $value, true ) );
        }
        // Without the key at all.
        expUserNotificationService::notify( 'test.outward', array( self::USER_A ), array( 'instance' => 1 ), array( 'actorId' => 0, 'source' => 'test' ) );
        $rows = $this->rows();
        $this->assertCount( 6, $rows );
        foreach ( $rows as $row )
        {
            $this->assertSame( 'skipped', $row->attribute( 'state' ) );
            $this->assertSame( 'source_refused', $row->attribute( 'reason' ) );
        }
    }

    public function testSwitchOffWinsOverAnUnavailableChannel()
    {
        $this->outwardSettings( array( 'Delivery' => 'disabled', 'Transports' => array( 'Chat' => array() ) ) );
        $result = $this->notify();
        $this->assertContains( 'outward_off', array_column( $result->skipped(), 'reason' ) );
        $rows = $this->rows();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'outward_off', $rows[0]->attribute( 'reason' ) );
    }

    public function testEmptyOrFailingOutwardTextIsNotQueued()
    {
        $this->notify( array(), 'test.empty' );
        $this->notify( array(), 'test.throwing' );
        $rows = $this->rows();
        $this->assertCount( 2, $rows );
        foreach ( $rows as $row )
        {
            $this->assertSame( 'skipped', $row->attribute( 'state' ) );
            $this->assertSame( 'no_text', $row->attribute( 'reason' ) );
        }
        $this->assertNotEmpty( $this->logLines );
        foreach ( $this->logLines as $line )
            $this->assertStringNotContainsString( 'example.org', $line );
    }

    public function testRowWithoutTextIsNotSent()
    {
        $this->useTestTransport();
        foreach ( array( '{}', '{"text":""}', '{"text":"  "}', 'not json' ) as $payload )
        {
            $row = $this->pendingRow( $payload );
            $this->assertSame( 'skipped', expUserNotificationOutward::send( $row ), $payload );
            $this->assertSame( 'no_text', expUserNotificationDelivery::fetch( $row->attribute( 'id' ) )->attribute( 'reason' ) );
        }
        $this->assertSame( array(), expUserNotificationOutwardTestTransport::$sent );
    }

    public function testFailingTransportRetriesThenFailsWithoutLeakingTheDestination()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;chat;sms' ) );
        $this->useTestTransport();
        $this->outwardSettings( array( 'Transports' => array( 'Chat' => array( 'team' => 'chat://secret-token@chat.example.org' ),
                                                              'Sms' => array( 'team' => 'sms://secret-token@sms.example.org' ) ),
                                       'SmsTo' => '+19998887777', 'MaxAttempts' => 2 ) );
        $this->notify();
        expUserNotificationOutwardTestTransport::$fail = true;
        foreach ( array( 'chat', 'sms' ) as $channel )
        {
            $row = $this->rows( $channel )[0];
            $this->assertSame( 'pending', expUserNotificationOutward::send( $row ), $channel );
            $stored = expUserNotificationDelivery::fetch( $row->attribute( 'id' ) );
            $this->assertSame( 'pending', $stored->attribute( 'state' ) );
            $this->assertSame( 'transport', $stored->attribute( 'reason' ) );
            $this->assertSame( 1, (int)$stored->attribute( 'attempts' ) );

            $this->assertSame( 'failed', expUserNotificationOutward::send( $stored ), $channel );
            $stored = expUserNotificationDelivery::fetch( $row->attribute( 'id' ) );
            $this->assertSame( 'failed', $stored->attribute( 'state' ) );
            $this->assertSame( 'transport', $stored->attribute( 'reason' ) );
            $this->assertSame( 2, (int)$stored->attribute( 'attempts' ) );
        }
        $this->assertCount( 4, $this->logLines );
        foreach ( $this->logLines as $line )
        {
            $this->assertStringContainsString( 'RuntimeException', $line );
            foreach ( array( 'secret-token', 'example.org', '+19998887777', 'chat://', 'sms://' ) as $needle )
                $this->assertStringNotContainsString( $needle, $line );
        }
    }

    public function testAClaimedRowIsNotPostedTwice()
    {
        $this->useTestTransport();
        $this->notify();
        $first = $this->rows()[0];
        $second = expUserNotificationDelivery::fetch( $first->attribute( 'id' ) );
        $nested = array();
        expUserNotificationOutwardTestTransport::$during = function () use ( $second, &$nested ) {
            expUserNotificationOutwardTestTransport::$during = null;
            $nested[] = expUserNotificationOutward::send( $second );
            $nested[] = expUserNotificationDelivery::fetch( $second->attribute( 'id' ) )->attribute( 'state' );
        };
        $this->assertSame( 'sent', expUserNotificationOutward::send( $first ) );
        $this->assertSame( array( '', 'sending' ), $nested, 'the row is claimed while it is posted' );
        $this->assertCount( 1, expUserNotificationOutwardTestTransport::$sent );
        $this->assertSame( '', expUserNotificationOutward::send( $second ), 'a stale copy is not posted afterwards' );
        $this->assertCount( 1, expUserNotificationOutwardTestTransport::$sent );
    }

    public function testStaleSendingRowsAreReleased()
    {
        $this->notify();
        $row = $this->rows()[0];
        $db = eZDB::instance();
        $db->query( "UPDATE expusernotif_delivery SET state = 'sending', modified = " . ( time() - 3600 ) . ' WHERE id = ' . (int)$row->attribute( 'id' ) );
        $fresh = $this->pendingRow( '{"text":"x"}' );
        $db->query( "UPDATE expusernotif_delivery SET state = 'sending', modified = " . time() . ' WHERE id = ' . (int)$fresh->attribute( 'id' ) );
        $this->assertSame( 1, expUserNotificationOutward::releaseStale( 600 ) );
        $this->assertSame( 'pending', expUserNotificationDelivery::fetch( $row->attribute( 'id' ) )->attribute( 'state' ) );
        $this->assertSame( 'sending', expUserNotificationDelivery::fetch( $fresh->attribute( 'id' ) )->attribute( 'state' ) );
    }

    /** Scenario: Source switch turned off after queueing */
    public function testGuardTurnedOffAfterQueueingRefusesAtSend()
    {
        $this->outwardSettings( array( 'Guards' => array( 'test' => 'expUserNotificationOutwardTestGuard::allow' ) ) );
        $this->notify();
        $rows = $this->rows();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'pending', $rows[0]->attribute( 'state' ) );

        expUserNotificationOutwardTestGuard::$allow = false;
        $this->assertSame( 'skipped', expUserNotificationOutward::send( $rows[0] ) );
        $stored = expUserNotificationDelivery::fetch( $rows[0]->attribute( 'id' ) );
        $this->assertSame( 'skipped', $stored->attribute( 'state' ) );
        $this->assertSame( 'guard_refused', $stored->attribute( 'reason' ) );
        $this->assertSame( 0, (int)$stored->attribute( 'attempts' ) );
    }

    public function testGuardThatRefusesAtEnqueueQueuesNothing()
    {
        expUserNotificationOutwardTestGuard::$allow = false;
        $this->outwardSettings( array( 'Guards' => array( 'test' => 'expUserNotificationOutwardTestGuard::allow' ) ) );
        $result = $this->notify();
        $this->assertCount( 2, $result->storedIds() );
        $rows = $this->rows();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'guard_refused', $rows[0]->attribute( 'reason' ) );
    }

    public function testGuardMissingThrowingOrNotTrueRefuses()
    {
        $refusing = array( '', 'garbage', 'NoSuchClassAnywhere::allow', 'expUserNotificationOutwardTestGuard::nope',
                           'expUserNotificationOutwardTestGuard::throws', 'expUserNotificationOutwardTestGuard::returnsOne',
                           'expUserNotificationOutwardTestGuard::notStatic' );
        foreach ( $refusing as $guard )
        {
            $this->outwardSettings( array( 'Guards' => array( 'test' => $guard ) ) );
            $this->assertFalse( expUserNotificationOutward::guardAllows( 'test' ), "guard '$guard'" );
            $this->assertSame( 'guard_refused', expUserNotificationOutward::refusal( 'test' ), "guard '$guard'" );
        }
        $this->outwardSettings( array( 'Guards' => array( 'test' => 'expUserNotificationOutwardTestGuard::allow' ) ) );
        $this->assertTrue( expUserNotificationOutward::guardAllows( 'test' ) );
        $this->assertTrue( expUserNotificationOutward::guardAllows( 'other' ), 'a source without a guard is allowed' );
        $this->assertSame( '', expUserNotificationOutward::refusal( 'other' ) );
    }

    public function testNullTransportSendsChatSmsAndPush()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;chat;sms;push' ) );
        $this->outwardSettings( array( 'Transports' => array( 'Chat' => array( 'team' => 'null://null' ),
                                                              'Sms' => array( 'team' => 'null://null' ),
                                                              'Push' => array( 'team' => 'null://null' ) ),
                                       'SmsTo' => '+10000000000' ) );
        $result = $this->notify();
        $this->assertSame( 3, $result->queued() );
        foreach ( array( 'chat', 'sms', 'push' ) as $channel )
        {
            $rows = $this->rows( $channel );
            $this->assertCount( 1, $rows, $channel );
            $this->assertStringNotContainsString( '+10000000000', $rows[0]->attribute( 'payload' ), 'the destination is not stored' );
            $this->assertSame( 'sent', expUserNotificationOutward::send( $rows[0] ), $channel );
            $stored = expUserNotificationDelivery::fetch( $rows[0]->attribute( 'id' ) );
            $this->assertSame( 'sent', $stored->attribute( 'state' ), $channel );
            $this->assertSame( 1, (int)$stored->attribute( 'attempts' ), $channel );
            $this->assertSame( '', expUserNotificationOutward::send( $stored ), 'a sent row is not sent again' );
        }
    }

    public function testTransportRemovedBeforeSendIsSkipped()
    {
        $this->notify();
        $this->outwardSettings( array( 'Transports' => array( 'Chat' => array() ) ) );
        $row = $this->rows()[0];
        $this->assertSame( 'skipped', expUserNotificationOutward::send( $row ) );
        $this->assertSame( 'unavailable', expUserNotificationDelivery::fetch( $row->attribute( 'id' ) )->attribute( 'reason' ) );
    }

    public function testRetriedEventIsNotPostedTwice()
    {
        $this->notify( array( 'eventKey' => 'waiting:4711' ) );
        $this->notify( array( 'eventKey' => 'waiting:4711' ) );
        $rows = $this->rows();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'pending', $rows[0]->attribute( 'state' ) );
    }

    public function testMessageBuildsTheReducedMessages()
    {
        $message = new expUserNotificationMessage( 'test.outward', array(), array(), array( 'outwardText' => 'Task waiting for 2 people' ), array( 'chat' ) );
        $recipient = new Symfony\Component\Notifier\Recipient\Recipient( '', '+10000000000' );
        $this->assertSame( 'Task waiting for 2 people', $message->asChatMessage( $recipient )->getSubject() );
        $sms = $message->asSmsMessage( $recipient );
        $this->assertSame( 'Task waiting for 2 people', $sms->getSubject() );
        $this->assertSame( '+10000000000', $sms->getPhone() );
        $push = $message->asPushMessage( $recipient );
        $this->assertSame( 'Task waiting', $push->getSubject() );
        $this->assertSame( 'Task waiting for 2 people', $push->getContent() );
    }
}
