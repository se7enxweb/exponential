<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowQuorumTest extends TestCase
{
    private $repo;
    private $engine;
    private $def;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->engine = new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() );
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'review' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
            ),
        ) );
    }

    private function instance( $stage = 'review', $objectId = 7 ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->objectId = $objectId;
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

    private function vote( expWorkflowInstance $i, $user, $now, array $extra = array() ): expWorkflowFireResult
    {
        return $this->engine->fire( $i, $this->def, 'approve', 'person', $this->opts( $user, $now, $extra ) );
    }

    public function testOneOfTwoVotes(): void
    {
        $i = $this->instance();
        $r = $this->vote( $i, 5, 2000 );
        $this->assertTrue( $r->ok );
        $this->assertSame( 'voted', $r->outcome );
        $this->assertSame( array( 1, 2 ), array( $r->votes, $r->needed ) );
        $this->assertSame( 'review', $this->repo->load( $i->id )->stage );
    }

    public function testSecondVoteFires(): void
    {
        $i = $this->instance();
        $this->vote( $i, 5, 2000 );
        $r = $this->vote( $this->repo->load( $i->id ), 6, 2001 );
        $this->assertSame( 'fired', $r->outcome );
        $this->assertSame( 'live', $this->repo->load( $i->id )->stage );
        $kinds = array();
        foreach ( $this->repo->history( $i->id ) as $e )
            $kinds[] = array( $e->kind, $e->userId );
        $this->assertSame( array( array( 'vote', 5 ), array( 'vote', 6 ), array( 'fire', 6 ) ), $kinds );
    }

    public function testSecondVoteOfTheSameUserIsRefusedAndNotRecorded(): void
    {
        $j = $this->instance( 'review', 8 );
        $this->vote( $j, 5, 2000 );
        $before = count( $this->repo->history( $j->id ) );
        $r = $this->vote( $this->repo->load( $j->id ), 5, 2001 );
        $this->assertFalse( $r->ok );
        $this->assertSame( 'already_voted', $r->reason );
        $this->assertSame( $before, count( $this->repo->history( $j->id ) ) );
        $this->assertSame( 1, $this->repo->countVotes( $j->id, 'review', 'approve' ) );
        $this->assertSame( 'You have already voted for this transition.', expWorkflowRuntimeActions::errorKey( 'already_voted' ) );
    }

    public function testSecondRoundStartsWithNoVotes(): void
    {
        $i = $this->instance( 'draft' );
        $this->engine->fire( $i, $this->def, 'submit', 'person', $this->opts( 4, 1500 ) );
        $this->vote( $this->repo->load( $i->id ), 5, 2000 );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'send_back', 'person', $this->opts( 4, 2100 ) );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'submit', 'person', $this->opts( 4, 2200 ) );
        $r = $this->vote( $this->repo->load( $i->id ), 6, 2300 );
        $this->assertSame( 'voted', $r->outcome );
        $this->assertSame( 1, $r->votes );
    }

    public function testVoteOnPageLoadedBeforeReentryIsOutdated(): void
    {
        $i = $this->instance( 'draft' );
        $this->engine->fire( $i, $this->def, 'submit', 'person', $this->opts( 4, 1500 ) );
        $page = $this->repo->load( $i->id );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'send_back', 'person', $this->opts( 4, 2100 ) );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'submit', 'person', $this->opts( 4, 2200 ) );
        $r = $this->vote( $page, 5, 2300 );
        $this->assertFalse( $r->ok );
        $this->assertSame( 'outdated', $r->reason );
    }

    public function testVoteRetriesWhenCompareAndSetLosesOnce(): void
    {
        $repo = new class extends expWorkflowArrayInstanceRepository {
            public $losses = 1;
            public function compareAndSet( expWorkflowInstance $instance, $toStage, $token, $now = null, $newStatus = '', $keepEntered = false )
            {
                if ( $this->losses > 0 && $keepEntered )
                {
                    $this->losses--;
                    return false;
                }
                return parent::compareAndSet( $instance, $toStage, $token, $now, $newStatus, $keepEntered );
            }
        };
        $this->repo = $repo;
        $this->engine = new expWorkflowEngine( $repo, new expWorkflowRecordingStageEffects() );
        $i = $this->instance();
        $this->assertSame( 'voted', $this->vote( $repo->load( $i->id ), 5, 2000 )->outcome );
        $this->assertSame( 0, $repo->losses );
        $this->assertSame( 1, $repo->countVotes( $i->id, 'review', 'approve' ) );
        $repo->losses = 5;
        $r = $this->vote( $repo->load( $i->id ), 6, 2001 );
        $this->assertFalse( $r->ok );
        $this->assertSame( 'outdated', $r->reason );
    }

    public function testVoteAndCommentRefuseWhenTheQueueIsMissing(): void
    {
        $effects = new class extends expWorkflowRecordingStageEffects {
            public function raiseEvent( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, $event, array $context )
            {
                throw new RuntimeException( 'expqueue is not available' );
            }
        };
        $engine = new expWorkflowEngine( $this->repo, $effects );
        $i = $this->instance();
        $r = $engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 5, 2000 ) );
        $this->assertFalse( $r->ok );
        $this->assertSame( 'queue_unavailable', $r->reason );
        $def = new expWorkflowDefinition( array(
            'identifier' => 'w', 'name' => 'W', 'start' => 'wait',
            'stages' => array( array( 'id' => 'wait', 'kind' => 'waiting' ), array( 'id' => 'end', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'go', 'from' => 'wait', 'to' => 'end', 'by' => 'person' ) ),
        ) );
        $w = $this->instance( 'wait', 8 );
        $c = $engine->comment( $this->repo->load( $w->id ), $def, 5, 'text', array( 'participants' => array( 5 ), 'now' => 2000 ) );
        $this->assertFalse( $c->ok );
        $this->assertSame( 'queue_unavailable', $c->reason );
    }

    public function testInterleavedVotesBothCount(): void
    {
        $i = $this->instance();
        $pageA = $this->repo->load( $i->id );
        $pageB = $this->repo->load( $i->id );
        $this->assertSame( 'voted', $this->vote( $pageA, 5, 2000 )->outcome );
        $r = $this->vote( $pageB, 6, 2001 );
        $this->assertSame( 'fired', $r->outcome );
        $this->assertSame( 2, $r->votes );
        $this->assertSame( 'live', $this->repo->load( $i->id )->stage );
    }

    public function testSendBackWithVetoFiresAtOnce(): void
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'review' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'veto' => true ),
            ),
        ) );
        $i = $this->instance( 'draft' );
        $this->engine->fire( $i, $def, 'submit', 'person', $this->opts( 4, 1500 ) );
        $this->assertSame( 'voted', $this->engine->fire( $this->repo->load( $i->id ), $def, 'approve', 'person', $this->opts( 5, 2000 ) )->outcome );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $def, 'send_back', 'person', $this->opts( 6, 2100 ) );
        $this->assertTrue( $r->ok );
        $this->assertSame( 'draft', $this->repo->load( $i->id )->stage );
        // the approval does not survive the next entry
        $this->engine->fire( $this->repo->load( $i->id ), $def, 'submit', 'person', $this->opts( 4, 2200 ) );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $def, 'approve', 'person', $this->opts( 7, 2300 ) );
        $this->assertSame( 'voted', $r->outcome );
        $this->assertSame( 1, $r->votes );
    }

    public function testSeenModifiedZeroCountsAsUnknownNotAsOutdated(): void
    {
        $i = $this->instance();
        $i->votesReset = 500;
        $this->repo->save( $i );
        $r = $this->vote( $this->repo->load( $i->id ), 5, 2000, array( 'seenModified' => 0 ) );
        $this->assertTrue( $r->ok );
        $this->assertSame( 'voted', $r->outcome );
    }

    /** After a reviewer's edit (gate rebase) a fresh page can vote and a page from before is refused. D:add-workflow-review-options/6 */
    public function testVotingAfterARebaseNeedsAFreshPage(): void
    {
        $i = $this->instance();
        $this->vote( $i, 5, 2000 );
        expWorkflowReviewerEdit::rebase( $this->repo, $this->repo->load( $i->id ), 9, 6, 3000 );
        $fresh = $this->repo->load( $i->id );
        $stale = $this->vote( $fresh, 7, 3001, array( 'seenModified' => 1999 ) );
        $this->assertFalse( $stale->ok );
        $this->assertSame( 'outdated', $stale->reason );
        $this->assertSame( 'voted', $this->vote( $this->repo->load( $i->id ), 7, 3002 )->outcome );
        $this->assertSame( 1, $this->repo->countVotes( $i->id, 'review', 'approve' ) );
    }
}
