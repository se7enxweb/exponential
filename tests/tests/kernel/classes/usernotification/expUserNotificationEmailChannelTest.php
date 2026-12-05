<?php
/**
 * File containing the expUserNotificationEmailChannelTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationEmailChannelTestType', false ) )
{
    class expUserNotificationEmailChannelTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Task waiting"; }
        function text( $n, $view ) { return "A task is waiting for you."; }
        function url( $n, $view ) { return '/admin/task/7'; }
        function outwardText( array $event ) { return "Event"; }
    }
}

if ( !class_exists( 'expUserNotificationEmailChannelThrowingChannel', false ) )
{
    class expUserNotificationEmailChannelThrowingChannel extends expUserNotificationEmailChannel
    {
        protected function buildMail( expUserNotificationMessage $message, $userId, $address )
        {
            if ( $userId === expUserNotificationEmailChannelTest::USER_ID )
                throw new RuntimeException( 'cannot build ' . $address );
            return parent::buildMail( $message, $userId, $address );
        }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationEmailChannelTest extends ezpDatabaseTestCase
{
    const USER_ID = 880001;

    private $mailDir;
    private $iniBackup = array();
    private $logFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mailDir = eZSys::rootDir() . '/' . eZSys::varDirectory() . '/usernotif-mail-' . getmypid();
        eZDir::mkdir( $this->mailDir, false, true );
        $this->setIni( 'site.ini', 'MailSettings', 'Transport', 'file' );
        $this->setIni( 'site.ini', 'MailSettings', 'FileTransportDirectory', $this->mailDir );
        $this->setIni( 'site.ini', 'MailSettings', 'DebugSending', 'disabled' );
        $this->setIni( 'site.ini', 'MailSettings', 'EmailSender', 'sender@example.org' );
        $this->logFile = $this->mailDir . '/gate.jsonl';
        expMailGate::setLogFileForTest( $this->logFile );
        expMailCategoryRegistry::reset();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.mail', 'test.mailcontent' ),
            'Types' => array( 'test.mail' => array( 'Class' => 'expUserNotificationEmailChannelTestType', 'MailCategory' => 'system' ),
                              'test.mailcontent' => array( 'Class' => 'expUserNotificationEmailChannelTestType', 'MailCategory' => 'security' ) ) ) );
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;email' ) );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
        $db = eZDB::instance();
        foreach ( array( 'expusernotif', 'expusernotif_delivery', 'expmail_preference', 'expmail_pending', 'expmail_consent_log' ) as $table )
            $db->query( 'DELETE FROM ' . $table );
        $this->makeUser( self::USER_ID, 'notify-a@example.org', true );
    }

    protected function tearDown(): void
    {
        foreach ( $this->iniBackup as $key => $value )
        {
            list( $file, $block, $var ) = explode( '/', $key );
            eZINI::instance( $file )->setVariable( $block, $var, $value );
        }
        expMailGate::setLogFileForTest( null );
        expMailCategoryRegistry::reset();
        expUserNotificationEmailChannel::setSkipDomainsForTest( null );
        expUserNotificationSubscriptions::setSettingsForTest( null );
        expUserNotificationService::resetInstance();
        expUserNotificationTypeRegistry::reset();
        eZDir::recursiveDelete( $this->mailDir );
        parent::tearDown();
    }

    private function setIni( $file, $block, $var, $value )
    {
        $ini = eZINI::instance( $file );
        $key = "$file/$block/$var";
        if ( !array_key_exists( $key, $this->iniBackup ) )
            $this->iniBackup[$key] = $ini->hasVariable( $block, $var ) ? $ini->variable( $block, $var ) : '';
        $ini->setVariable( $block, $var, $value );
    }

    private function makeUser( $id, $email, $enabled )
    {
        $db = eZDB::instance();
        $db->query( 'DELETE FROM ezuser WHERE contentobject_id = ' . (int)$id );
        $db->query( 'DELETE FROM ezuser_setting WHERE user_id = ' . (int)$id );
        $db->query( 'INSERT INTO ezuser ( contentobject_id, login, email, password_hash, password_hash_type ) VALUES ( '
                    . (int)$id . ", 'notif-test-" . (int)$id . "', '" . $db->escapeString( $email ) . "', 'x', 1 )" );
        $db->query( 'INSERT INTO ezuser_setting ( user_id, is_enabled, max_login ) VALUES ( ' . (int)$id . ', ' . ( $enabled ? 1 : 0 ) . ', 10 )' );
        eZUser::purgeUserCacheByUserId( $id );
    }

    private function optIn( $category = 'system' )
    {
        $user = eZUser::fetch( self::USER_ID );
        expMailPreferences::forRecipient( expMailRecipient::fromUser( $user ) )
            ->set( $category, true, new expConsentContext( 'page', 'test wording', '192.0.2.20', 0, 'notif' ) );
    }

    private function notify( $type = 'test.mail' )
    {
        return expUserNotificationService::notify( $type, array( self::USER_ID ), array(), array( 'actorId' => 0, 'source' => 'test', 'reference' => 'ref-1' ) );
    }

    private function mails()
    {
        $out = array();
        $files = glob( $this->mailDir . '/*.mail' ) ?: array();
        sort( $files );
        foreach ( $files as $f )
            $out[] = (string)file_get_contents( $f );
        return $out;
    }

    private function deliveries()
    {
        return (array)eZPersistentObject::fetchObjectList( expUserNotificationDelivery::definition(), null, array( 'channel' => 'email' ), array( 'id' => 'asc' ), null, true );
    }

    public function testChannelIsRegisteredAndAvailable()
    {
        $this->assertContains( 'email', expUserNotificationChannelRegistry::names() );
        $this->assertTrue( expUserNotificationChannelRegistry::availability( 'email' )['available'] );
    }

    public function testMailGoesToTheAccountWithSubjectLinkAndCategory()
    {
        $this->optIn();
        $result = $this->notify();
        $this->assertCount( 1, $result->storedIds() );
        $mails = $this->mails();
        $this->assertCount( 1, $mails );
        $this->assertStringContainsString( 'notify-a@example.org', $mails[0] );
        $this->assertStringContainsString( 'Task waiting', $mails[0] );
        $this->assertStringContainsString( '/admin/task/7', $mails[0] );
        $this->assertMatchesRegularExpression( '/X-Exp-Mail-Category:\s*system/i', $mails[0] );
        $this->assertStringContainsString( 'List-Unsubscribe', $mails[0] );
        $rows = $this->deliveries();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'sent', $rows[0]->attribute( 'state' ) );
        $this->assertSame( (int)$result->storedIds()[0], (int)$rows[0]->attribute( 'notification_id' ) );
        $this->assertSame( 'test.mail', $rows[0]->attribute( 'type' ) );
    }

    public function testCategoryRefusedSendsNothingAndKeepsTheStoredNotification()
    {
        // no opt in: the category "system" is off for this account
        $result = $this->notify();
        $this->assertCount( 1, $result->storedIds() );
        $this->assertSame( array(), $this->mails() );
        $rows = $this->deliveries();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'skipped', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 'preference', $rows[0]->attribute( 'reason' ) );
        $this->assertCount( 1, expUserNotification::fetchListForOwner( self::USER_ID ) );
    }

    public function testEssentialCategoryIsSentWithoutOptIn()
    {
        $this->notify( 'test.mailcontent' );
        $this->assertCount( 1, $this->mails() );
    }

    public function testReservedTestDomainsAreSkipped()
    {
        $this->optIn();
        foreach ( array( 'a@mail.invalid', 'a@mail.test', 'a@mail.example', 'a@mail.localhost', 'a@localhost' ) as $address )
        {
            $this->makeUser( self::USER_ID, $address, true );
            $this->notify();
        }
        $this->assertSame( array(), $this->mails() );
        $rows = $this->deliveries();
        $this->assertCount( 5, $rows );
        foreach ( $rows as $row )
        {
            $this->assertSame( 'skipped', $row->attribute( 'state' ) );
            $this->assertSame( 'reserved_domain', $row->attribute( 'reason' ) );
        }
    }

    public function testSkipDomainsComeFromTheIni()
    {
        $this->optIn();
        expUserNotificationEmailChannel::setSkipDomainsForTest( array( '.org' ) );
        $this->notify();
        $this->assertSame( array(), $this->mails() );
        expUserNotificationEmailChannel::setSkipDomainsForTest( array( '.net' ) );
        $this->notify();
        $this->assertCount( 1, $this->mails() );
    }

    public function testDisabledAccountGetsNoMail()
    {
        $this->optIn();
        $this->makeUser( self::USER_ID, 'notify-a@example.org', false );
        $this->notify();
        $this->assertSame( array(), $this->mails() );
        $rows = $this->deliveries();
        $this->assertSame( 'skipped', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 'disabled', $rows[0]->attribute( 'reason' ) );
    }

    public function testAccountWithoutAddressGetsNoMail()
    {
        $this->makeUser( self::USER_ID, '', true );
        $this->notify();
        $this->assertSame( array(), $this->mails() );
        $rows = $this->deliveries();
        $this->assertSame( 'skipped', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 'no_address', $rows[0]->attribute( 'reason' ) );
    }

    public function testTransportFailureLeavesAPendingRowWithoutAddress()
    {
        $this->optIn();
        $blocker = $this->mailDir . '/blocker';
        file_put_contents( $blocker, 'x' );
        $this->setIni( 'site.ini', 'MailSettings', 'FileTransportDirectory', $blocker . '/sub' );
        // the file transport warns when it cannot write; that is the failure under test
        set_error_handler( function () { return true; } );
        try
        {
            $result = $this->notify();
        }
        finally
        {
            restore_error_handler();
        }
        $this->assertCount( 1, $result->storedIds() );
        $rows = $this->deliveries();
        $this->assertCount( 1, $rows );
        $this->assertSame( 'pending', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 1, (int)$rows[0]->attribute( 'attempts' ) );
        $this->assertSame( array( 'userId' => self::USER_ID ), $rows[0]->payloadArray() );
        $this->assertStringNotContainsString( 'example.org', (string)$rows[0]->attribute( 'payload' ) );
    }

    public function testMissingTransportAfterARefusedRecipientIsPendingNotSkipped()
    {
        $this->makeUser( self::USER_ID + 1, 'notify-b@example.org', true );
        $b = eZUser::fetch( self::USER_ID + 1 );
        expMailPreferences::forRecipient( expMailRecipient::fromUser( $b ) )
            ->set( 'system', true, new expConsentContext( 'page', 'test wording', '192.0.2.21', 0, 'notif' ) );
        // A has not opted in: refused by preference, which leaves a "blocked" decision in the gate
        $this->notify();
        $this->setIni( 'site.ini', 'MailSettings', 'Transport', 'no-such-transport' );
        set_error_handler( function () { return true; } );
        try
        {
            expUserNotificationService::notify( 'test.mail', array( self::USER_ID + 1 ), array(), array( 'actorId' => 0, 'source' => 'test', 'reference' => 'ref-2' ) );
        }
        finally
        {
            restore_error_handler();
        }
        $rows = $this->deliveries();
        $this->assertCount( 2, $rows );
        $this->assertSame( 'skipped', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 'preference', $rows[0]->attribute( 'reason' ) );
        $this->assertSame( 'pending', $rows[1]->attribute( 'state' ) );
        $this->assertSame( 'transport', $rows[1]->attribute( 'reason' ) );
    }

    public function testRecipientWhoseMailCannotBeBuiltGetsAFailedRowAndTheNextOneStillGetsItsMail()
    {
        $this->makeUser( self::USER_ID + 1, 'notify-b@example.org', true );
        $message = new expUserNotificationMessage( 'test.mailcontent', array( self::USER_ID, self::USER_ID + 1 ), array(),
                                                   array( 'actorId' => 0, 'source' => 'test', 'reference' => 'ref-3' ), array( 'email' ) );
        $channel = new expUserNotificationEmailChannelThrowingChannel();
        $channel->notify( $message, new \Symfony\Component\Notifier\Recipient\NoRecipient() );
        $mails = $this->mails();
        $this->assertCount( 1, $mails );
        $this->assertStringContainsString( 'notify-b@example.org', $mails[0] );
        $rows = $this->deliveries();
        $this->assertCount( 2, $rows );
        $this->assertSame( 'failed', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 'error', $rows[0]->attribute( 'reason' ) );
        $this->assertStringNotContainsString( 'example.org', (string)$rows[0]->attribute( 'payload' ) );
        $this->assertSame( 'sent', $rows[1]->attribute( 'state' ) );
    }
}
