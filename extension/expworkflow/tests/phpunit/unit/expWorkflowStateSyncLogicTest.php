<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Pure parts of expWorkflowStateSync. D:add-workflow-runtime/4
 */

use PHPUnit\Framework\TestCase;

class expWorkflowStateSyncLogicTest extends TestCase
{
    private function definition( array $extra = array() )
    {
        return new expWorkflowDefinition( $extra + array(
            'identifier' => 'review', 'name' => 'Review', 'start' => 'draft',
            'stages' => array( array( 'id' => 'done', 'name' => 'Done' ), array( 'id' => 'draft', 'name' => 'Draft' ) ),
        ) );
    }

    public function testGroupIdentifierDefaultsToPrefixedIdentifier(): void
    {
        self::assertSame( 'wf_review', expWorkflowStateSync::groupIdentifier( $this->definition() ) );
    }

    public function testNamedGroupWins(): void
    {
        self::assertSame( 'mygroup', expWorkflowStateSync::groupIdentifier( $this->definition( array( 'state_group' => 'mygroup' ) ) ) );
    }

    public function testStartStageComesFirst(): void
    {
        self::assertSame( array( 'draft', 'done' ), expWorkflowStateSync::stageIds( $this->definition() ) );
    }

    public function testKernelGroupIsRefusedWithItsName(): void
    {
        $this->expectException( expWorkflowStateSyncException::class );
        $this->expectExceptionMessage( 'ez_section' );
        expWorkflowStateSync::assertUsable( 'ez_section', true );
    }

    public function testTheLockGroupIsRefusedUnderItsOtherName(): void
    {
        expWorkflowStateSync::assertUsable( 'ibexa_review', true );
        $this->expectException( expWorkflowStateSyncException::class );
        $this->expectExceptionMessage( 'ibexa_lock' );
        expWorkflowStateSync::assertUsable( 'ibexa_lock', true );
    }

    public function testOwnGroupIsNeverRefused(): void
    {
        $this->expectNotToPerformAssertions();
        expWorkflowStateSync::assertUsable( 'wf_review', false );
    }

    public function testCacheKeyDiffersByGroup(): void
    {
        self::assertNotSame(
            expWorkflowStateSync::cacheKey( $this->definition( array( 'state_group' => 'a' ) ) ),
            expWorkflowStateSync::cacheKey( $this->definition( array( 'state_group' => 'b' ) ) ) );
    }
}
