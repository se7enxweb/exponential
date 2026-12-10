<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The read-only approval state of a content version. D:add-newsletter-workflow-approval/3
 */

use PHPUnit\Framework\TestCase;

class expWorkflowVersionApprovalTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowVersionApproval */
    private $approval;
    private $loadable = true;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $def = new expWorkflowDefinition( array(
            'identifier' => 'review', 'name' => 'Edition review', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'legal', 'name' => 'Legal check', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published' ),
                array( 'id' => 'done', 'name' => 'Done', 'kind' => 'closed' ),
                array( 'id' => 'gone', 'name' => 'Gone', 'kind' => 'closed' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'legal', 'by' => 'person' ),
                array( 'id' => 'ok', 'from' => 'legal', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'no', 'from' => 'legal', 'to' => 'gone', 'by' => 'person' ),
                array( 'id' => 'close', 'from' => 'live', 'to' => 'done', 'by' => 'person' ),
            ),
        ) );
        $self = $this;
        $this->approval = new expWorkflowVersionApproval( $this->repo,
            static function ( $id ) use ( $def, $self ) { return $self->loadable ? array( 'identifier' => 'review', 'version' => 1, 'definition' => $def ) : null; } );
    }

    private function instance( int $version, string $stage, string $status, string $uuid = 'u1', int $modified = 1000, string $operation = 'publish' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = $uuid;
        $i->definitionId = 1;
        $i->objectId = 7;
        $i->version = $version;
        $i->stage = $stage;
        $i->status = $status;
        $i->operation = $operation;
        $i->entered = $i->created = $i->modified = $modified;
        return $this->repo->insert( $i );
    }

    private function walked( expWorkflowInstance $i, array $stages ): void
    {
        $from = 'draft';
        foreach ( $stages as $to )
        {
            $e = new expWorkflowHistoryEntry();
            $e->instanceId = $i->id;
            $e->fromStage = $from;
            $e->toStage = $to;
            $this->repo->appendHistory( $e );
            $from = $to;
        }
    }

    public function testNoInstanceIsNone()
    {
        $this->assertSame( array( 'state' => 'none', 'workflow' => '', 'stage' => '', 'instance' => '' ), $this->approval->state( 7, 2 ) );
    }

    public function testWaitingStageIsRunningWithNames()
    {
        $this->instance( 2, 'legal', 'running', 'abc' );
        $this->assertSame( array( 'state' => 'running', 'workflow' => 'Edition review', 'stage' => 'Legal check', 'instance' => 'abc' ), $this->approval->state( 7, 2 ) );
    }

    public function testRunningInPublishedStageIsApproved()
    {
        $this->instance( 2, 'live', 'running' );
        $this->assertSame( 'approved', $this->approval->state( 7, 2 )['state'] );
    }

    public function testFinishedInPublishedIsApproved()
    {
        $this->instance( 2, 'live', 'finished' );
        $this->assertSame( 'approved', $this->approval->state( 7, 2 )['state'] );
    }

    public function testClosedAfterPublishedIsApproved()
    {
        $i = $this->instance( 2, 'done', 'finished' );
        $this->walked( $i, array( 'legal', 'live', 'done' ) );
        $this->assertSame( 'approved', $this->approval->state( 7, 2 )['state'] );
    }

    public function testClosedWithoutPublishedIsClosed()
    {
        $i = $this->instance( 2, 'gone', 'finished' );
        $this->walked( $i, array( 'legal', 'gone' ) );
        $this->assertSame( 'closed', $this->approval->state( 7, 2 )['state'] );
    }

    public function testOnlyCancelledIsCancelled()
    {
        $this->instance( 2, 'legal', 'cancelled' );
        $this->assertSame( 'cancelled', $this->approval->state( 7, 2 )['state'] );
    }

    public function testCancelledChangeGateInstanceIsNone()
    {
        $this->instance( 2, 'legal', 'cancelled', 'u1', 1000, 'delete' );
        $this->assertSame( 'none', $this->approval->state( 7, 2 )['state'] );
    }

    public function testFinishedClosedDirectlyFromDraftIsClosed()
    {
        $this->instance( 2, 'gone', 'finished' );
        $this->assertSame( 'closed', $this->approval->state( 7, 2 )['state'] );
    }

    public function testRunningWinsOverCancelled()
    {
        $this->instance( 2, 'legal', 'cancelled', 'old', 1000 );
        $this->instance( 2, 'live', 'running', 'new', 2000 );
        $answer = $this->approval->state( 7, 2 );
        $this->assertSame( 'approved', $answer['state'] );
        $this->assertSame( 'new', $answer['instance'] );
    }

    public function testOtherVersionDoesNotCount()
    {
        $this->instance( 1, 'live', 'finished' );
        $this->assertSame( 'none', $this->approval->state( 7, 2 )['state'] );
    }

    public function testUnloadableDefinitionHolds()
    {
        $this->instance( 2, 'live', 'finished', 'abc' );
        $this->loadable = false;
        $this->assertSame( array( 'state' => 'running', 'workflow' => '', 'stage' => '', 'instance' => 'abc' ), $this->approval->state( 7, 2 ) );
    }
}
