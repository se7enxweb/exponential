<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowHook::matches(): transition id, stage id, whole definition, '*'. D:add-workflow-integrations/1
 */
use PHPUnit\Framework\TestCase;

class expWorkflowHookMatchTest extends TestCase
{
    private function hook( $events ): expWorkflowHook
    {
        return new expWorkflowHook( array( 'id' => 1, 'name' => 'h', 'events' => $events ) );
    }

    public function testTransitionIdMatchesOnlyThatTransition(): void
    {
        $h = $this->hook( '[{"definition":"news","transition":"approve"}]' );
        self::assertTrue( $h->matches( 'news', 'approve', 'published' ) );
        self::assertFalse( $h->matches( 'news', 'reject', 'published' ) );
        self::assertFalse( $h->matches( 'other', 'approve', 'published' ) );
    }

    public function testStageIdMatchesEnteringThatStageByAnyTransition(): void
    {
        $h = $this->hook( '[{"definition":"news","stage":"published"}]' );
        self::assertTrue( $h->matches( 'news', 'approve', 'published' ) );
        self::assertTrue( $h->matches( 'news', 'skip', 'published' ) );
        self::assertFalse( $h->matches( 'news', 'approve', 'review' ) );
    }

    public function testTransitionAndStageWithEqualIdsAreDistinguishedByKey(): void
    {
        $h = $this->hook( '[{"definition":"news","stage":"approve"}]' );
        self::assertFalse( $h->matches( 'news', 'approve', 'published' ) );
        self::assertTrue( $h->matches( 'news', 'x', 'approve' ) );
    }

    public function testDefinitionOnlyMatchesEveryTransitionOfIt(): void
    {
        $h = $this->hook( array( array( 'definition' => 'news' ) ) );
        self::assertTrue( $h->matches( 'news', 'a', 'b' ) );
        self::assertFalse( $h->matches( 'other', 'a', 'b' ) );
    }

    public function testStarMatchesEveryDefinition(): void
    {
        $h = $this->hook( '[{"definition":"*"}]' );
        self::assertTrue( $h->matches( 'anything', 'a', 'b' ) );
    }

    public function testMalformedOrEmptyEventsMatchNothing(): void
    {
        foreach ( array( '', 'not json', '[]', '{"definition":"news"}', '[1,"x",{"transition":"a"}]' ) as $events )
            self::assertFalse( $this->hook( $events )->matches( 'news', 'a', 'b' ), $events );
    }

    public function testSiteEventWithScopeMatchesOnlyThatScope(): void
    {
        $h = $this->hook( '[{"event":"newsletter.confirmed","scope":"7"}]' );
        self::assertTrue( $h->matchesSiteEvent( 'newsletter.confirmed', '7' ) );
        self::assertFalse( $h->matchesSiteEvent( 'newsletter.confirmed', '8' ) );
        self::assertFalse( $h->matchesSiteEvent( 'newsletter.bounced', '7' ) );
    }

    public function testSiteEventWithoutScopeMatchesEveryScope(): void
    {
        $h = $this->hook( '[{"event":"newsletter.confirmed"}]' );
        self::assertTrue( $h->matchesSiteEvent( 'newsletter.confirmed', '7' ) );
        self::assertTrue( $h->matchesSiteEvent( 'newsletter.confirmed', '' ) );
    }

    public function testTransitionNeverMatchesEventEntry(): void
    {
        $h = $this->hook( '[{"event":"newsletter.confirmed"}]' );
        self::assertFalse( $h->matches( 'news', 'approve', 'published' ) );
        self::assertFalse( $h->matches( 'newsletter.confirmed', 'approve', 'published' ) );
    }

    public function testTransitionEntriesUnaffectedByEventEntries(): void
    {
        $h = $this->hook( '[{"event":"newsletter.confirmed"},{"definition":"news","transition":"approve"}]' );
        self::assertTrue( $h->matches( 'news', 'approve', 'published' ) );
        self::assertFalse( $h->matchesSiteEvent( 'news', '' ) );
    }

    public function testNonStringScopeOrEventNeverMatches(): void
    {
        $h = $this->hook( array( array( 'event' => 'newsletter.confirmed', 'scope' => 7 ), array( 'event' => 5 ) ) );
        self::assertFalse( $h->matchesSiteEvent( 'newsletter.confirmed', '7' ) );
        self::assertFalse( $h->matchesSiteEvent( '5', '' ) );
    }
}
