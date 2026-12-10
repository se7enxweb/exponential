<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/**
 * Repository port writes by field, quorum completion and the outdated page (D:fix-workflow-runtime-robustness/3, /4, /7).
 */
class expWorkflowEngineRobustnessTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowEngine */
    private $engine;
    /** @var expWorkflowDefinition */
    private $def;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->engine = new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() );
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
                array( 'id' => 'publish_now', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'nowhere', 'from' => 'review', 'to' => 'gone', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
            ),
        ) );
    }

    private function instance( $stage = 'review' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = $stage;
        $i->modified = 1000;
        $i->entered = 1000;
        return $this->repo->insert( $i );
    }

    private function opts( $user, $now, array $extra = array() ): array
    {
        return $extra + array( 'userId' => $user, 'access' => array( 'accessWord' => 'yes' ),
            'facts' => array( 'workflow' => 'news' ), 'userRoleIds' => array(), 'now' => $now );
    }

    public function testSaveFieldsWritesOnlyTheNamedFields(): void
    {
        $i = $this->instance();
        $stale = $this->repo->load( $i->id );
        $other = $this->repo->load( $i->id );
        $other->processId = 77;
        $this->repo->saveFields( $other, array( 'processId' ) );
        $stale->collabId = 5;
        $this->repo->saveFields( $stale, array( 'collabId' ) );
        $stored = $this->repo->load( $i->id );
        self::assertSame( 77, $stored->processId );
        self::assertSame( 5, $stored->collabId );
    }

    public function testSaveFieldsRefusesAnUnknownOrStageMachineField(): void
    {
        $i = $this->instance();
        $this->expectException( InvalidArgumentException::class );
        $this->repo->saveFields( $i, array( 'stage' ) );
    }

    public function testClearWaitJobIsACompareAndSet(): void
    {
        $i = $this->instance();
        $i->waitJob = 'job-a';
        $this->repo->saveFields( $i, array( 'waitJob' ) );
        self::assertFalse( $this->repo->clearWaitJob( $i->id, 'job-b' ) );
        self::assertSame( 'job-a', $this->repo->load( $i->id )->waitJob );
        self::assertTrue( $this->repo->clearWaitJob( $i->id, 'job-a' ) );
        self::assertSame( '', $this->repo->load( $i->id )->waitJob );
    }

    public function testClearEditVersionIsACompareAndSet(): void
    {
        $i = $this->instance();
        $i->editVersion = 4;
        $this->repo->saveFields( $i, array( 'editVersion' ) );
        self::assertFalse( $this->repo->clearEditVersion( $i->id, 5 ) );
        self::assertTrue( $this->repo->clearEditVersion( $i->id, 4 ) );
        self::assertSame( 0, $this->repo->load( $i->id )->editVersion );
    }

    /** Scenario: Publish process deferred, then a transition. */
    public function testAFireKeepsAProcessIdStoredMeanwhile(): void
    {
        $i = $this->instance();
        $page = $this->repo->load( $i->id );
        $gate = $this->repo->load( $i->id );
        $gate->processId = 42;
        $this->repo->saveFields( $gate, array( 'processId' ) );
        $r = $this->engine->fire( $page, $this->def, 'send_back', 'person', $this->opts( 5, 2000 ) );
        self::assertTrue( $r->ok, $r->reason );
        self::assertSame( 42, $this->repo->load( $i->id )->processId );
    }

    /** Scenario: Transition fails after the last vote. */
    public function testRepeatingTheVoteThatReachedTheQuorumFires(): void
    {
        // The move after the last vote loses its compare-and-set once (as a rolled-back move would leave it).
        $this->repo = new class extends expWorkflowArrayInstanceRepository {
            public $moveLosses = 1;
            public function compareAndSet( expWorkflowInstance $instance, $toStage, $token, $now = null, $newStatus = '', $keepEntered = false )
            {
                if ( !$keepEntered && $this->moveLosses > 0 )
                {
                    $this->moveLosses--;
                    return false;
                }
                return parent::compareAndSet( $instance, $toStage, $token, $now, $newStatus, $keepEntered );
            }
        };
        $this->engine = new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() );
        $i = $this->instance();
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 5, 2000 ) );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 6, 2001 ) );
        self::assertSame( 'stale', $r->reason );
        self::assertSame( 2, $this->repo->countVotes( $i->id, 'review', 'approve' ) );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );

        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 6, 2002 ) );
        self::assertTrue( $r->ok, $r->reason );
        self::assertSame( 'fired', $r->outcome );
        self::assertSame( 'live', $this->repo->load( $i->id )->stage );
    }

    /** Scenario: Vote repeated before the quorum is reached. */
    public function testRepeatingAVoteBelowTheQuorumIsAlreadyVoted(): void
    {
        $i = $this->instance();
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 5, 2000 ) );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 5, 2001 ) );
        self::assertFalse( $r->ok );
        self::assertSame( 'already_voted', $r->reason );
    }

    public function testAVoteForATransitionWithoutTargetStageIsNotRecorded(): void
    {
        $i = $this->instance();
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'nowhere', 'person', $this->opts( 5, 2000 ) );
        self::assertFalse( $r->ok );
        self::assertSame( 'unknown_transition', $r->reason );
        self::assertSame( 0, $this->repo->countVotes( $i->id, 'review', 'nowhere' ) );
        self::assertSame( array(), $this->repo->history( $i->id ) );
    }

    /** Scenario: Stage left and entered again. */
    public function testAPageShownBeforeTheStageWasEnteredAgainIsOutdated(): void
    {
        $i = $this->instance( 'draft' );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'submit', 'person', $this->opts( 4, 1500 ) );
        $seen = $this->repo->load( $i->id )->modified;
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'send_back', 'person', $this->opts( 4, 1500 ) );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'submit', 'person', $this->opts( 4, 1500 ) );

        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'publish_now', 'person', $this->opts( 5, 1500, array( 'seenModified' => $seen ) ) );
        self::assertFalse( $r->ok );
        self::assertSame( 'outdated', $r->reason );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );

        $fresh = $this->repo->load( $i->id );
        $r = $this->engine->fire( $fresh, $this->def, 'publish_now', 'person', $this->opts( 5, 1500, array( 'seenModified' => $fresh->modified ) ) );
        self::assertTrue( $r->ok, $r->reason );
    }

    public function testWithoutASeenTimeThePageIsNotChecked(): void
    {
        $i = $this->instance( 'draft' );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'submit', 'person', $this->opts( 4, 1500 ) );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'publish_now', 'person', $this->opts( 5, 1600 ) );
        self::assertTrue( $r->ok, $r->reason );
    }

    public function testRuntimeActionsPassTheSeenTimeAndRefuseAnOldPage(): void
    {
        $i = $this->instance( 'draft' );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'submit', 'person', $this->opts( 4, 1500 ) );
        $seen = $this->repo->load( $i->id )->modified;
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'send_back', 'person', $this->opts( 4, 1600 ) );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'submit', 'person', $this->opts( 4, 1700 ) );
        $actions = new expWorkflowRuntimeActions( $this->engine, $this->repo, function () { return $this->def; }, function ( $k ) { return $k; } );
        $answer = $actions->fire( $i->uuid, 'publish_now', '', 'review', array( 'userId' => 5, 'access' => array( 'accessWord' => 'yes' ),
            'facts' => array( 'workflow' => 'news' ), 'userRoleIds' => array() ), $seen );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'The workflow has moved on; reload the tab.', $answer['error'] );
    }
}
