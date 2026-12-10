<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowDriftListenerLogicTest extends TestCase
{
    private $repo;
    private $def;
    private $instance;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft' ), array( 'id' => 'review' ) ),
        ) );
        $i = new expWorkflowInstance();
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'draft';
        $i->status = 'running';
        $this->instance = $this->repo->insert( $i );
    }

    public function testStateOtherThanStageIsDrift(): void
    {
        self::assertTrue( expWorkflowDriftListener::record( $this->repo, $this->instance, $this->def, 'wf_news', 'review', 42, 100 ) );
        $stored = $this->repo->load( $this->instance->id );
        self::assertSame( 'review', $stored->driftState );
        self::assertSame( 'draft', $stored->stage );
        $h = $this->repo->history( $this->instance->id );
        self::assertCount( 1, $h );
        self::assertSame( array( 'system', '', 'draft', 'draft', 'drift:review', 42, 100 ),
            array( $h[0]->firedBy, $h[0]->transition, $h[0]->fromStage, $h[0]->toStage, $h[0]->note, $h[0]->userId, $h[0]->created ) );
    }

    public function testCurrentStageIsNoDrift(): void
    {
        self::assertFalse( expWorkflowDriftListener::record( $this->repo, $this->instance, $this->def, 'wf_news', 'draft', 14 ) );
        self::assertSame( '', $this->repo->load( $this->instance->id )->driftState );
        self::assertSame( array(), $this->repo->history( $this->instance->id ) );
    }

    public function testOtherGroupAndMissingOrEndedInstanceAreNoDrift(): void
    {
        self::assertFalse( expWorkflowDriftListener::record( $this->repo, $this->instance, $this->def, 'other_group', 'review', 1 ) );
        self::assertFalse( expWorkflowDriftListener::record( $this->repo, null, $this->def, 'wf_news', 'review', 1 ) );
        $this->instance->status = 'finished';
        self::assertFalse( expWorkflowDriftListener::record( $this->repo, $this->instance, $this->def, 'wf_news', 'review', 1 ) );
        self::assertSame( array(), $this->repo->history( $this->instance->id ) );
    }

    public function testNamedGroupIsMatched(): void
    {
        $def = new expWorkflowDefinition( array( 'identifier' => 'x', 'name' => 'X', 'start' => 'draft', 'state_group' => 'mygroup',
            'stages' => array( array( 'id' => 'draft' ), array( 'id' => 'review' ) ) ) );
        self::assertFalse( expWorkflowDriftListener::record( $this->repo, $this->instance, $def, 'wf_x', 'review', 1 ) );
        self::assertTrue( expWorkflowDriftListener::record( $this->repo, $this->instance, $def, 'mygroup', 'review', 1 ) );
    }

    public function testCompareAndSetClearsDriftAndRunningForObjectFindsNewest(): void
    {
        expWorkflowDriftListener::record( $this->repo, $this->instance, $this->def, 'wf_news', 'review', 1 );
        $seen = $this->repo->runningForObject( 7 );
        self::assertSame( 'review', $seen->driftState );
        self::assertTrue( $this->repo->compareAndSet( $seen, 'review', str_repeat( 'a', 32 ), 5000 ) );
        self::assertSame( '', $seen->driftState );
        self::assertSame( '', $this->repo->load( $seen->id )->driftState );
        self::assertNull( $this->repo->runningForObject( 8 ) );
    }

    public function testSettingsRegisterTheListener(): void
    {
        $ini = file_get_contents( dirname( __DIR__, 3 ) . '/settings/site.ini.append.php' );
        self::assertStringContainsString( "[Event]\nListeners[]=content/state/assign@expWorkflowDriftListener::onStateAssign", $ini );
        self::assertStringStartsWith( '<?php /* #?ini charset="utf-8"?', $ini );
        self::assertStringEndsWith( "*/ ?>\n", $ini );
    }
}
