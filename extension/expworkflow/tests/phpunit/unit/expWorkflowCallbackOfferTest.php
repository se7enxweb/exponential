<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The callbacks list of a delivery, without kernel. D:add-workflow-inbound-callbacks/4
 */
use PHPUnit\Framework\TestCase;

class expWorkflowCallbackOfferTest extends TestCase
{
    const KEY = 'k-0123456789abcdef0123456789abcdef';

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array( 'identifier' => 'news', 'transitions' => array(
            array( 'id' => 'delivered', 'from' => 'agency', 'to' => 'done', 'by' => 'callback', 'hook' => 'agency' ),
            array( 'id' => 'failed', 'from' => 'agency', 'to' => 'draft', 'by' => 'callback', 'hook' => 'agency', 'expires' => 'PT1H' ),
            array( 'id' => 'other_hook', 'from' => 'agency', 'to' => 'done', 'by' => 'callback', 'hook' => 'someone' ),
            array( 'id' => 'other_stage', 'from' => 'review', 'to' => 'done', 'by' => 'callback', 'hook' => 'agency' ),
            array( 'id' => 'person', 'from' => 'agency', 'to' => 'done', 'by' => 'person' ),
            array( 'id' => 'bad_expiry', 'from' => 'agency', 'to' => 'done', 'by' => 'callback', 'hook' => 'agency', 'expires' => 'soon' ),
        ) ) );
    }

    private function instance(): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-1';
        $i->stage = 'agency';
        $i->entered = 1000;
        return $i;
    }

    private function hook(): expWorkflowHook
    {
        return new expWorkflowHook( array( 'id' => 4, 'name' => 'agency', 'url' => 'https://h.example/in', 'secret_ref' => 'main',
            'enabled' => true, 'events' => array( array( 'definition' => '*' ) ) ) );
    }

    public function testEntriesOnlyForCallbackTransitionsOfTheStageNamingTheHook(): void
    {
        $offers = expWorkflowCallbackOffer::forDelivery( $this->definition(), $this->instance(), $this->hook(), self::KEY, 'https://admin.example/' );
        self::assertSame( array( 'delivered', 'failed' ), array_column( $offers, 'transition' ) );
        self::assertSame( 'https://admin.example/expworkflow/callback/u-1', $offers[0]['url'] );
        self::assertSame( 1000 + 7 * 86400, $offers[0]['expires_at'] );
        self::assertSame( 1000 + 3600, $offers[1]['expires_at'] );
        self::assertTrue( expWorkflowCallbackToken::matches( self::KEY, 'u-1', 'delivered', 1000, $offers[0]['expires_at'], $offers[0]['token'] ) );
    }

    public function testRetryGivesTheSameToken(): void
    {
        $a = expWorkflowCallbackOffer::forDelivery( $this->definition(), $this->instance(), $this->hook(), self::KEY, 'https://admin.example' );
        $b = expWorkflowCallbackOffer::forDelivery( $this->definition(), $this->instance(), $this->hook(), self::KEY, 'https://admin.example' );
        self::assertSame( $a, $b );
    }

    public function testNewEntryChangesTheToken(): void
    {
        $a = expWorkflowCallbackOffer::forDelivery( $this->definition(), $this->instance(), $this->hook(), self::KEY, 'https://admin.example' );
        $instance = $this->instance();
        $instance->entered = 2000;
        $b = expWorkflowCallbackOffer::forDelivery( $this->definition(), $instance, $this->hook(), self::KEY, 'https://admin.example' );
        self::assertNotSame( $a[0]['token'], $b[0]['token'] );
    }

    public function testNothingWithoutBaseUrlOrShortKey(): void
    {
        self::assertSame( array(), expWorkflowCallbackOffer::forDelivery( $this->definition(), $this->instance(), $this->hook(), self::KEY, '' ) );
        self::assertSame( array(), expWorkflowCallbackOffer::forDelivery( $this->definition(), $this->instance(), $this->hook(), 'short', 'https://a.example' ) );
    }
}
