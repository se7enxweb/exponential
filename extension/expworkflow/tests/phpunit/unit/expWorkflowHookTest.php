<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowHook::events()/matches() and expWorkflowDelivery, plus the unique hook name. D:add-workflow-webhooks-and-importers/6
 */
use PHPUnit\Framework\TestCase;

class expWorkflowHookTest extends TestCase
{
    private function hook( $events ): expWorkflowHook
    {
        return new expWorkflowHook( array( 'id' => 1, 'name' => 'h', 'events' => $events ) );
    }

    public function testEventsReturnsTheDecodedListAndDropsNonObjects(): void
    {
        $h = $this->hook( '[{"definition":"news","transition":"approve"},1,"x"]' );
        self::assertSame( array( array( 'definition' => 'news', 'transition' => 'approve' ) ), $h->events() );
        self::assertSame( array(), $this->hook( 'not json' )->events() );
    }

    public function testTransitionEntry(): void
    {
        $h = $this->hook( '[{"definition":"news","transition":"approve"}]' );
        self::assertTrue( $h->matches( 'news', 'approve', 'published' ) );
        self::assertFalse( $h->matches( 'news', 'send_back', 'published' ) );
    }

    public function testStageEntry(): void
    {
        $h = $this->hook( '[{"definition":"news","stage":"published"}]' );
        self::assertTrue( $h->matches( 'news', 'anything', 'published' ) );
        self::assertFalse( $h->matches( 'news', 'anything', 'draft' ) );
    }

    public function testWholeDefinitionEntry(): void
    {
        $h = $this->hook( '[{"definition":"news"}]' );
        self::assertTrue( $h->matches( 'news', 'a', 'b' ) );
        self::assertFalse( $h->matches( 'blog', 'a', 'b' ) );
    }

    public function testStarEntry(): void
    {
        self::assertTrue( $this->hook( '[{"definition":"*"}]' )->matches( 'any', 'a', 'b' ) );
    }

    public function testTransitionIdEqualToStageIdIsMatchedOnlyByItsOwnKey(): void
    {
        $byTransition = $this->hook( '[{"definition":"news","transition":"review"}]' );
        self::assertTrue( $byTransition->matches( 'news', 'review', 'x' ) );
        self::assertFalse( $byTransition->matches( 'news', 'x', 'review' ) );
        $byStage = $this->hook( '[{"definition":"news","stage":"review"}]' );
        self::assertTrue( $byStage->matches( 'news', 'x', 'review' ) );
        self::assertFalse( $byStage->matches( 'news', 'review', 'x' ) );
    }

    public function testHookNameIsAUniqueIndex(): void
    {
        $index = expWorkflowSchema::definition()['expwf_hook']['indexes']['expwf_hook_name'];
        self::assertSame( array( 'type' => 'unique', 'fields' => array( 'name' ) ), $index );
    }

    public function testDeliveryRowAndSuccess(): void
    {
        $d = new expWorkflowDelivery( array( 'hook_id' => '3', 'instance_id' => '4', 'job_uuid' => 'u', 'status_code' => '204',
            'attempt' => '2', 'response_excerpt' => 'ok', 'created' => '10' ) );
        self::assertTrue( $d->succeeded() );
        self::assertSame( array( 'hook_id' => 3, 'instance_id' => 4, 'job_uuid' => 'u', 'status_code' => 204, 'attempt' => 2,
            'response_excerpt' => 'ok', 'created' => 10, 'outcome' => 'sent', 'event' => '' ), $d->row() );
        self::assertFalse( ( new expWorkflowDelivery( array( 'status_code' => 0 ) ) )->succeeded() );
        self::assertFalse( ( new expWorkflowDelivery( array( 'status_code' => 503 ) ) )->succeeded() );
    }
}
