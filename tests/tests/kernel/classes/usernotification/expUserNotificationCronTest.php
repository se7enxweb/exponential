<?php
/**
 * File containing the expUserNotificationCronTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationCronTestType', false ) )
{
    class expUserNotificationCronTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Task waiting"; }
        function text( $n, $view ) { return "A task is waiting for you."; }
        function url( $n, $view ) { return 'https://notify.example.org/admin/task/7'; }
        function outwardText( array $event ) { return "Task waiting " . $event['adminUrl']; }
    }
}

if ( !class_exists( 'expUserNotificationCronTestCli', false ) )
{
    class expUserNotificationCronTestCli
    {
        public $lines = array();
        public function output( $text = false, $addEOL = true ) { $this->lines[] = (string)$text; }
    }
}

if ( !class_exists( 'expUserNotificationCronDataType', false ) )
{
    class expUserNotificationCronDataType extends expUserNotificationCronTestType
    {
        function mailSubject( $n, $view ) { $d = json_decode( (string)$n->attribute( 'data' ), true ); return 'Topic ' . ( $d['topic'] ?? '-' ); }
        function mailText( $n, $view ) { $d = json_decode( (string)$n->attribute( 'data' ), true ); return 'About ' . ( $d['topic'] ?? '-' ); }
    }
}

if ( !class_exists( 'expUserNotificationCronThrowingPart', false ) )
{
    class expUserNotificationCronThrowingChannel extends expUserNotificationEmailChannel
    {
        public function retry( expUserNotificationDelivery $row, $maxAttempts = null ) { throw new RuntimeException( 'boom' ); }
    }

    class expUserNotificationCronThrowingPart extends Exponential\Cronjob\Kernel\Usernotification
    {
        protected function emailChannel() { return new expUserNotificationCronThrowingChannel(); }
    }
}

if ( !class_exists( 'expUserNotificationCronFailingService', false ) )
{
    class expUserNotificationCronFailingService extends expUserNotificationService
    {
        protected function now() { throw new RuntimeException( 'clock failed' ); }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationCronTest extends ezpDatabaseTestCase
{
    const USER_ID = 880201;
    const SA = 'cron_test_a';
    const OTHER = 'cron_test_b';

    private $mailDir;
    private $iniBackup = array();
    private $stamp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mailDir = eZSys::rootDir() . '/' . eZSys::varDirectory() . '/usernotif-cron-' . getmypid();
        eZDir::mkdir( $this->mailDir, false, true );
        $this->stamp = $this->mailDir . '/state/cleanup.stamp';
        $this->setIni( 'site.ini', 'MailSettings', 'Transport', 'file' );
        $this->setIni( 'site.ini', 'MailSettings', 'FileTransportDirectory', $this->mailDir );
        $this->setIni( 'site.ini', 'MailSettings', 'DebugSending', 'disabled' );
        $this->setIni( 'site.ini', 'MailSettings', 'EmailSender', 'sender@example.org' );
        expMailGate::setLogFileForTest( $this->mailDir . '/gate.jsonl' );
        expMailCategoryRegistry::reset();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.cron' ),
            'Types' => array( 'test.cron' => array( 'Class' => 'expUserNotificationCronTestType', 'MailCategory' => 'system' ) ) ) );
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;email' ) );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
        expUserNotificationOutward::setSettingsForTest( array( 'Delivery' => 'enabled', 'Guards' => array(),
                                                               'Transports' => array( 'Chat' => array( 'team' => 'null://null' ), 'Sms' => array(), 'Push' => array() ),
                                                               'SmsTo' => '', 'MaxAttempts' => 5 ) );
        $db = eZDB::instance();
        foreach ( array( 'expusernotif', 'expusernotif_delivery', 'expmail_preference', 'expmail_pending', 'expmail_consent_log' ) as $table )
            $db->query( 'DELETE FROM ' . $table );
        $db->query( 'DELETE FROM ezuser WHERE contentobject_id = ' . self::USER_ID );
        $db->query( 'DELETE FROM ezuser_setting WHERE user_id = ' . self::USER_ID );
        $db->query( 'INSERT INTO ezuser ( contentobject_id, login, email, password_hash, password_hash_type ) VALUES ( '
                    . self::USER_ID . ", 'notif-cron-" . self::USER_ID . "', 'notify-cron@example.org', 'x', 1 )" );
        $db->query( 'INSERT INTO ezuser_setting ( user_id, is_enabled, max_login ) VALUES ( ' . self::USER_ID . ', 1, 10 )' );
        eZUser::purgeUserCacheByUserId( self::USER_ID );
        expMailPreferences::forRecipient( expMailRecipient::fromUser( eZUser::fetch( self::USER_ID ) ) )
            ->set( 'system', true, new expConsentContext( 'page', 'test wording', '192.0.2.20', 0, 'notif' ) );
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
        expUserNotificationOutward::setSettingsForTest( null );
        expUserNotificationOutward::setTransportFactoryForTest( null );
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

    /** @return string[] the output lines */
    private function runCron( array $settings = array(), $siteAccess = self::SA )
    {
        $cli = new expUserNotificationCronTestCli();
        $part = new Exponential\Cronjob\Kernel\Usernotification();
        $this->assertTrue( $part->run( array( 'cli' => $cli, 'siteaccess' => $siteAccess, 'stampFile' => $this->stamp,
                                              'settings' => $settings + array( 'ReadDays' => 0, 'AllDays' => 0, 'DeliveryDays' => 30 ) ) ) );
        return $cli->lines;
    }

    /** Queues an e-mail whose transport fails once, for siteaccess self::SA. */
    private function failingMail()
    {
        $blocker = $this->mailDir . '/blocker';
        file_put_contents( $blocker, 'x' );
        $this->setIni( 'site.ini', 'MailSettings', 'FileTransportDirectory', $blocker . '/sub' );
        set_error_handler( function () { return true; } );
        try
        {
            expUserNotificationService::notify( 'test.cron', array( self::USER_ID ), array(), array( 'actorId' => 0, 'source' => 'test', 'reference' => 'r1' ) );
        }
        finally
        {
            restore_error_handler();
        }
        eZDB::instance()->query( "UPDATE expusernotif_delivery SET siteaccess = '" . self::SA . "'" );
        $this->setIni( 'site.ini', 'MailSettings', 'FileTransportDirectory', $this->mailDir );
    }

    private function deliveries( $channel = null )
    {
        $cond = $channel === null ? null : array( 'channel' => $channel );
        return (array)eZPersistentObject::fetchObjectList( expUserNotificationDelivery::definition(), null, $cond, array( 'id' => 'asc' ), null, true );
    }

    private function addRow( $siteAccess, $channel = 'chat', $state = 'pending', $attempts = 0 )
    {
        $row = new expUserNotificationDelivery( array( 'notification_id' => 0, 'channel' => $channel, 'transport' => 'team',
                                                       'type' => 'test.cron', 'source' => 'test', 'reference' => 'r',
                                                       'siteaccess' => $siteAccess, 'payload' => json_encode( array( 'text' => 'Hello' ) ),
                                                       'state' => $state, 'reason' => '', 'attempts' => $attempts,
                                                       'created' => time(), 'modified' => time() ) );
        $row->store();
        return $row;
    }

    private function mails()
    {
        return glob( $this->mailDir . '/*.mail' ) ?: array();
    }

    public function testMailThatFailsOnceIsSentOnTheNextRun()
    {
        $this->failingMail();
        $rows = $this->deliveries( 'email' );
        $this->assertCount( 1, $rows );
        $this->assertSame( 'pending', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 1, (int)$rows[0]->attribute( 'attempts' ) );
        $this->assertSame( array(), $this->mails() );
        $stored = eZPersistentObject::fetchObjectList( expUserNotification::definition(), null, null, null, null, false );
        $this->assertCount( 1, $stored );

        $lines = $this->runCron();
        $this->assertStringContainsString( '1 sent', $lines[0] );
        $rows = $this->deliveries( 'email' );
        $this->assertCount( 1, $rows );
        $this->assertSame( 'sent', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 2, (int)$rows[0]->attribute( 'attempts' ) );
        $this->assertCount( 1, $this->mails() );
        $this->assertStringContainsString( 'notify-cron@example.org', (string)file_get_contents( $this->mails()[0] ) );
        $this->assertStringNotContainsString( 'example.org', (string)$rows[0]->attribute( 'payload' ) );
        $this->assertCount( 1, eZPersistentObject::fetchObjectList( expUserNotification::definition(), null, null, null, null, false ) );

        $this->runCron();
        $this->assertCount( 1, $this->mails(), 'a sent row is not sent again' );
    }

    public function testMailBecomesFailedAfterMaxAttempts()
    {
        $this->failingMail();
        $this->setIni( 'site.ini', 'MailSettings', 'FileTransportDirectory', $this->mailDir . '/blocker/sub' );
        set_error_handler( function () { return true; } );
        try
        {
            $this->runCron( array( 'MaxAttempts' => 3 ) );
            $this->assertSame( 'pending', $this->deliveries( 'email' )[0]->attribute( 'state' ) );
            $this->assertSame( 2, (int)$this->deliveries( 'email' )[0]->attribute( 'attempts' ) );
            $lines = $this->runCron( array( 'MaxAttempts' => 3 ) );
        }
        finally
        {
            restore_error_handler();
        }
        $row = $this->deliveries( 'email' )[0];
        $this->assertSame( 'failed', $row->attribute( 'state' ) );
        $this->assertSame( 3, (int)$row->attribute( 'attempts' ) );
        $this->assertSame( 'transport', $row->attribute( 'reason' ) );
        $this->assertStringContainsString( '1 failed', $lines[0] );
    }

    public function testDisabledRecipientIsSkippedNotRetriedForever()
    {
        $this->failingMail();
        eZDB::instance()->query( 'UPDATE ezuser_setting SET is_enabled = 0 WHERE user_id = ' . self::USER_ID );
        eZUser::purgeUserCacheByUserId( self::USER_ID );
        $this->runCron();
        $row = $this->deliveries( 'email' )[0];
        $this->assertSame( 'skipped', $row->attribute( 'state' ) );
        $this->assertSame( 'disabled', $row->attribute( 'reason' ) );
        $this->assertSame( array(), $this->mails() );
    }

    public function testRowsOfAnotherSiteaccessAreLeftAloneAndCounted()
    {
        $mine = $this->addRow( self::SA );
        $other = $this->addRow( self::OTHER );
        $this->addRow( self::OTHER );
        $lines = $this->runCron();
        $this->assertSame( 'sent', expUserNotificationDelivery::fetch( $mine->attribute( 'id' ) )->attribute( 'state' ) );
        $this->assertSame( 'pending', expUserNotificationDelivery::fetch( $other->attribute( 'id' ) )->attribute( 'state' ) );
        $this->assertStringContainsString( self::SA, $lines[0] );
        $this->assertStringContainsString( '2 pending rows of other siteaccesses', $lines[0] );
        // the other siteaccess' own run sends them
        $this->runCron( array(), self::OTHER );
        $this->assertSame( 'sent', expUserNotificationDelivery::fetch( $other->attribute( 'id' ) )->attribute( 'state' ) );
    }

    public function testBatchSizeLimitsTheRowsOfOneRun()
    {
        for ( $i = 0; $i < 3; $i++ )
            $this->addRow( self::SA );
        $this->runCron( array( 'BatchSize' => 2 ) );
        $states = array_map( function ( $r ) { return $r->attribute( 'state' ); }, $this->deliveries( 'chat' ) );
        $this->assertSame( array( 'sent', 'sent', 'pending' ), $states );
        $this->runCron( array( 'BatchSize' => 2 ) );
        $this->assertSame( 'sent', $this->deliveries( 'chat' )[2]->attribute( 'state' ) );
    }

    public function testStaleSendingRowsAreReleasedAndSent()
    {
        $row = $this->addRow( self::SA, 'chat', 'sending' );
        eZDB::instance()->query( 'UPDATE expusernotif_delivery SET modified = ' . ( time() - 3600 ) . ' WHERE id = ' . (int)$row->attribute( 'id' ) );
        $this->runCron();
        $this->assertSame( 'sent', expUserNotificationDelivery::fetch( $row->attribute( 'id' ) )->attribute( 'state' ) );
    }

    public function testCleanupRunsOncePerDay()
    {
        $old = $this->addRow( self::SA, 'chat', 'sent' );
        eZDB::instance()->query( 'UPDATE expusernotif_delivery SET created = ' . ( time() - 90 * 86400 ) . ' WHERE id = ' . (int)$old->attribute( 'id' ) );
        $lines = $this->runCron();
        $this->assertNull( expUserNotificationDelivery::fetch( $old->attribute( 'id' ) ) );
        $this->assertStringContainsString( 'retention: 0 notifications, 1 delivery rows', implode( "\n", $lines ) );
        $this->assertFileExists( $this->stamp );

        $old2 = $this->addRow( self::SA, 'chat', 'sent' );
        eZDB::instance()->query( 'UPDATE expusernotif_delivery SET created = ' . ( time() - 90 * 86400 ) . ' WHERE id = ' . (int)$old2->attribute( 'id' ) );
        $lines = $this->runCron();
        $this->assertNotNull( expUserNotificationDelivery::fetch( $old2->attribute( 'id' ) ), 'not twice on one day' );
        $this->assertCount( 1, $lines );

        file_put_contents( $this->stamp, (string)( time() - 90000 ) );
        $this->runCron();
        $this->assertNull( expUserNotificationDelivery::fetch( $old2->attribute( 'id' ) ) );
    }

    public function testEmailOnlyMailKeepsItsEventDataForTheRetry()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'email' ) );
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.cron' ),
            'Types' => array( 'test.cron' => array( 'Class' => 'expUserNotificationCronDataType', 'MailCategory' => 'system' ) ) ) );
        $blocker = $this->mailDir . '/blocker';
        file_put_contents( $blocker, 'x' );
        $this->setIni( 'site.ini', 'MailSettings', 'FileTransportDirectory', $blocker . '/sub' );
        set_error_handler( function () { return true; } );
        try
        {
            expUserNotificationService::notify( 'test.cron', array( self::USER_ID ), array( 'topic' => 'Budget' ),
                                                array( 'actorId' => 0, 'source' => 'test', 'reference' => 'r1' ) );
        }
        finally
        {
            restore_error_handler();
        }
        $this->setIni( 'site.ini', 'MailSettings', 'FileTransportDirectory', $this->mailDir );
        eZDB::instance()->query( "UPDATE expusernotif_delivery SET siteaccess = '" . self::SA . "'" );
        $rows = $this->deliveries( 'email' );
        $this->assertCount( 1, $rows );
        $this->assertSame( 'pending', $rows[0]->attribute( 'state' ) );
        $this->assertSame( 0, (int)$rows[0]->attribute( 'notification_id' ) );

        $this->runCron();
        $this->assertSame( 'sent', $this->deliveries( 'email' )[0]->attribute( 'state' ) );
        $this->assertCount( 1, $this->mails() );
        $mail = (string)file_get_contents( $this->mails()[0] );
        $this->assertStringContainsString( 'Budget', $mail );
    }

    public function testPendingEmailRowWithoutDataIsSkippedAsNoData()
    {
        $row = $this->addRow( self::SA, 'email', 'pending' );
        eZDB::instance()->query( "UPDATE expusernotif_delivery SET payload = '" . json_encode( array( 'userId' => self::USER_ID ) ) . "' WHERE id = " . (int)$row->attribute( 'id' ) );
        $this->runCron();
        $fresh = expUserNotificationDelivery::fetch( $row->attribute( 'id' ) );
        $this->assertSame( 'skipped', $fresh->attribute( 'state' ) );
        $this->assertSame( 'no_data', $fresh->attribute( 'reason' ) );
        $this->assertSame( array(), $this->mails() );
    }

    public function testStaleSendingEmailRowIsReleasedAndSent()
    {
        $row = $this->addRow( self::SA, 'email', 'sending' );
        eZDB::instance()->query( "UPDATE expusernotif_delivery SET modified = " . ( time() - 3600 ) . ", payload = '"
                                 . json_encode( array( 'userId' => self::USER_ID, 'data' => '{}', 'eventKey' => '', 'contentObjectId' => 0 ) )
                                 . "' WHERE id = " . (int)$row->attribute( 'id' ) );
        $this->runCron();
        $this->assertSame( 'sent', expUserNotificationDelivery::fetch( $row->attribute( 'id' ) )->attribute( 'state' ) );
        $this->assertCount( 1, $this->mails() );
    }

    public function testOneRowThatThrowsDoesNotStopTheNext()
    {
        $first = $this->addRow( self::SA, 'email' );
        $second = $this->addRow( self::SA );
        $part = new expUserNotificationCronThrowingPart();
        $cli = new expUserNotificationCronTestCli();
        $this->assertTrue( $part->run( array( 'cli' => $cli, 'siteaccess' => self::SA, 'stampFile' => $this->stamp,
                                              'settings' => array( 'ReadDays' => 0, 'AllDays' => 0, 'DeliveryDays' => 30 ) ) ) );
        $this->assertSame( 'sent', expUserNotificationDelivery::fetch( $second->attribute( 'id' ) )->attribute( 'state' ) );
        $this->assertSame( 'pending', expUserNotificationDelivery::fetch( $first->attribute( 'id' ) )->attribute( 'state' ) );
    }

    public function testFailedCleanupLeavesNoStamp()
    {
        expUserNotificationService::setInstanceForTest( new expUserNotificationCronFailingService() );
        $lines = $this->runCron();
        $this->assertFileDoesNotExist( $this->stamp );
        $this->assertStringContainsString( 'cleanup failed', implode( "\n", $lines ) );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
        $this->runCron();
        $this->assertFileExists( $this->stamp );
    }
}
