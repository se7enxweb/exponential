<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenario: Test button. The sample send writes a delivery row with instance_id=0 into the throwaway database.
 * D:add-workflow-webhooks-and-importers/8
 *
 * @group database
 */
class expWorkflowHookTestButtonTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZDB::instance()->query( 'DELETE FROM expwf_hook' );
        eZDB::instance()->query( 'DELETE FROM expwf_delivery' );
    }

    public function testTestButtonStoresOneDeliveryRowWithoutInstance(): void
    {
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_hook (name, url, secret_ref, events, payload_tpl, enabled, created, modified) VALUES "
            . "('tb', 'https://hooks.example/in', 'main', '[{\"definition\":\"*\"}]', '', 1, 0, 0)" );
        $hook = expWorkflowHook::fetchByName( 'tb' );
        $transport = static function () { return array( 202, '<b>accepted</b>', '' ); };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        $tester = new expWorkflowHookTester( $sender, new expWorkflowWebhookSecret( array( 'main' => 'topsecret-value' ) ) );

        $result = $tester->test( $hook );

        self::assertSame( 202, $result['status_code'] );
        self::assertSame( '<b>accepted</b>', $result['excerpt'] ); // the template washes it
        $rows = expWorkflowDelivery::fetchByHook( $hook->id );
        self::assertCount( 1, $rows );
        self::assertSame( 0, $rows[0]->instanceId );
        self::assertSame( 202, $rows[0]->statusCode );
        self::assertSame( '<b>accepted</b>', $rows[0]->responseExcerpt );
    }

    public function testSiteEventHookLogsRowWithEvent(): void
    {
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_hook (name, url, secret_ref, events, payload_tpl, enabled, created, modified) VALUES "
            . "('tbe', 'https://hooks.example/in', 'main', '[{\"event\":\"crm.subscribed\"}]', '', 1, 0, 0)" );
        $hook = expWorkflowHook::fetchByName( 'tbe' );
        $transport = static function () { return array( 202, 'accepted', '' ); };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        $tester = new expWorkflowHookTester( $sender, new expWorkflowWebhookSecret( array( 'main' => 'topsecret-value' ) ), null, null,
            new expWorkflowSiteEvents( array( 'List' => array( 'crm.subscribed' ), 'blocks' => array() ) ) );

        $tester->test( $hook );

        $rows = expWorkflowDelivery::fetchByHook( $hook->id );
        self::assertCount( 1, $rows );
        self::assertSame( 'crm.subscribed', $rows[0]->event );
    }
}
