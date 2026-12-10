<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Deciding from a mail link: fire() and vote() with `via` mail. D:add-workflow-mail-approval-links/9
 */

use PHPUnit\Framework\TestCase;

class expWorkflowEngineMailLinkTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowRecordingStageEffects */
    private $fx;
    /** @var expWorkflowEngine */
    private $engine;
    /** @var expWorkflowDefinition */
    private $def;
    /** @var expWorkflowDefinition */
    private $quorum;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->fx = new expWorkflowRecordingStageEffects();
        $this->engine = new expWorkflowEngine( $this->repo, $this->fx );
        $stages = array(
            array( 'id' => 'draft', 'kind' => 'draft' ),
            array( 'id' => 'review', 'kind' => 'waiting' ),
            array( 'id' => 'live', 'kind' => 'published' ),
            array( 'id' => 'expired', 'kind' => 'closed' ),
        );
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft', 'stages' => $stages,
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'roles' => array( 4 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'comment' => 'required' ),
                array( 'id' => 'remind', 'from' => 'review', 'to' => 'review', 'by' => 'timer' ),
                array( 'id' => 'expire', 'from' => 'live', 'to' => 'expired', 'by' => 'timer' ),
            ),
        ) );
        $this->quorum = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft', 'stages' => $stages,
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
                array( 'id' => 'expire', 'from' => 'live', 'to' => 'expired', 'by' => 'timer' ),
            ),
        ) );
    }

    private function make( $stage = 'review', $objectId = 7 ): expWorkflowInstance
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

    private function mail( $userId = 9, array $extra = array() ): array
    {
        return $extra + array( 'userId' => $userId, 'access' => array( 'accessWord' => 'yes' ),
            'facts' => array( 'workflow' => 'news' ), 'userRoleIds' => array( 4 ), 'now' => 2000,
            'via' => 'mail', 'linkEntered' => 1000 );
    }

    /** @return array[] kind, user, firedBy of each history entry */
    private function history( expWorkflowInstance $i ): array
    {
        $out = array();
        foreach ( $this->repo->history( $i->id ) as $e )
            $out[] = array( $e->kind, $e->userId, $e->firedBy );
        return $out;
    }

    public function testFireViaMailRecordsMailAndClaimsTheLink(): void
    {
        $i = $this->make();
        $r = $this->engine->fire( $i, $this->def, 'approve', 'person', $this->mail() );
        self::assertTrue( $r->ok );
        self::assertSame( 'live', $this->repo->load( $i->id )->stage );
        self::assertSame( array( array( 'fire', 9, 'mail' ) ), $this->history( $i ) );
        self::assertFalse( $this->repo->claimMailLink( $i->id, 1000, 9, 'approve', 2001 ), 'the link is claimed' );
    }

    public function testFireWithoutViaRecordsPersonAndClaimsNothing(): void
    {
        $i = $this->make();
        $r = $this->engine->fire( $i, $this->def, 'approve', 'person', array_diff_key( $this->mail(), array( 'via' => 1, 'linkEntered' => 1 ) ) );
        self::assertTrue( $r->ok );
        self::assertSame( array( array( 'fire', 9, 'person' ) ), $this->history( $i ) );
        self::assertTrue( $this->repo->claimMailLink( $i->id, 1000, 9, 'approve', 2001 ) );
    }

    public function testSecondLinkOfTheSameEntryIsRefusedAlreadyUsed(): void
    {
        $i = $this->make();
        $this->repo->claimMailLink( $i->id, 1000, 9, 'approve', 1500 );
        $r = $this->engine->fire( $i, $this->def, 'send_back', 'person', $this->mail( 9, array( 'comment' => 'Fix it' ) ) );
        self::assertFalse( $r->ok );
        self::assertSame( 'already_used', $r->reason );
        // nothing recorded, the object put back
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( 1000, $this->repo->load( $i->id )->modified );
        self::assertSame( 'review', $i->stage );
        self::assertSame( 1000, $i->modified );
        self::assertSame( array(), $this->history( $i ) );
        self::assertSame( array(), $this->fx->calls );
        self::assertSame( 'This link has already been used.', expWorkflowRuntimeActions::errorKey( 'already_used' ) );
    }

    public function testAnotherEntryIsRefusedAsSource(): void
    {
        $i = $this->make();
        $r = $this->engine->fire( $i, $this->def, 'approve', 'person', $this->mail( 9, array( 'linkEntered' => 999 ) ) );
        self::assertSame( 'source', $r->reason );
        $r = $this->engine->fire( $i, $this->def, 'approve', 'person', array_diff_key( $this->mail(), array( 'linkEntered' => 1 ) ) );
        self::assertSame( 'source', $r->reason );
        self::assertSame( array(), $this->history( $i ) );
        self::assertTrue( $this->repo->claimMailLink( $i->id, 1000, 9, 'approve', 2001 ), 'no claim on a refusal' );
    }

    public function testViaMailNeedsAPersonWithoutTheGate(): void
    {
        $i = $this->make();
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'remind', 'timer', $this->mail() )->reason );
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'approve', 'system', $this->mail() )->reason );
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'approve', 'person', $this->mail( 9, array( 'gate' => true ) ) )->reason );
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'approve', 'person', $this->mail( 9, array( 'via' => 'fax' ) ) )->reason );
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'approve', 'person', $this->mail( 0 ) )->reason );
        self::assertSame( array(), $this->history( $i ) );
    }

    public function testPermissionAndCommentRulesAreThoseOfAPerson(): void
    {
        $i = $this->make();
        $r = $this->engine->fire( $i, $this->def, 'approve', 'person', $this->mail( 9, array( 'userRoleIds' => array() ) ) );
        self::assertSame( 'permission', $r->reason );
        $r = $this->engine->fire( $i, $this->def, 'send_back', 'person', $this->mail( 9, array( 'comment' => ' ' ) ) );
        self::assertSame( 'comment_required', $r->reason );
        self::assertSame( array(), $this->history( $i ) );
        self::assertTrue( $this->repo->claimMailLink( $i->id, 1000, 9, 'approve', 2001 ), 'no claim on a refusal' );
    }

    public function testClaimIsRolledBackWhenTheMoveFails(): void
    {
        $fx = new class extends expWorkflowRecordingStageEffects {
            public function openTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage ) { throw new RuntimeException( 'effect' ); }
        };
        $engine = new expWorkflowEngine( $this->repo, $fx );
        $i = $this->make();
        try
        {
            $engine->fire( $i, $this->def, 'send_back', 'person', $this->mail( 9, array( 'comment' => 'Fix it' ) ) );
            self::fail( 'expected the effect exception' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'effect', $e->getMessage() );
        }
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( array(), $this->history( $i ) );
        self::assertTrue( $this->repo->claimMailLink( $i->id, 1000, 9, 'send_back', 2001 ), 'the claim was rolled back' );
    }

    /** A storage failure of the claim is not a queue failure: it reaches the caller, nothing is recorded. */
    public function testFailingClaimOfAVoteIsNotReportedAsQueueUnavailable(): void
    {
        $repo = new class extends expWorkflowArrayInstanceRepository {
            public function claimMailLink( $instanceId, $entered, $userId, $transition, $now, $historyId = 0 ) { throw new RuntimeException( 'claim storage' ); }
        };
        $this->repo = $repo;
        $engine = new expWorkflowEngine( $repo, $this->fx );
        $i = $this->make();
        try
        {
            $r = $engine->fire( $i, $this->quorum, 'approve', 'person', $this->mail( 5 ) );
            self::fail( 'expected the claim exception, got ' . ( $r->reason ?? $r->outcome ?? '?' ) );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'claim storage', $e->getMessage() );
        }
        self::assertSame( array(), $this->history( $i ), 'the vote is rolled back' );
        self::assertSame( '', $repo->voteOf( $i->id, 'review', 5 ) );
    }

    public function testOneVoteOfAQuorumViaMail(): void
    {
        $i = $this->make();
        $r = $this->engine->fire( $i, $this->quorum, 'approve', 'person', $this->mail( 5 ) );
        self::assertSame( 'voted', $r->outcome );
        self::assertSame( array( 1, 2 ), array( $r->votes, $r->needed ) );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( array( array( 'vote', 5, 'mail' ) ), $this->history( $i ) );
        self::assertFalse( $this->repo->claimMailLink( $i->id, 1000, 5, 'approve', 2001 ), 'the vote claimed the link' );
    }

    public function testSecondLinkAfterAVoteIsRefusedAndNothingRecorded(): void
    {
        $i = $this->make();
        $this->engine->fire( $i, $this->quorum, 'approve', 'person', $this->mail( 5 ) );
        $current = $this->repo->load( $i->id );
        $r = $this->engine->fire( $current, $this->quorum, 'send_back', 'person', $this->mail( 5, array( 'now' => 2100 ) ) );
        self::assertSame( 'already_used', $r->reason );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( array( array( 'vote', 5, 'mail' ) ), $this->history( $i ) );
        self::assertSame( 'approve', $this->repo->voteOf( $i->id, 'review', 5 ) );
    }

    public function testAnotherVoteTransitionOfTheSameEntryIsRolledBackAsAlreadyUsed(): void
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'review', 'kind' => 'waiting' ), array( 'id' => 'live', 'kind' => 'published' ) ),
            'transitions' => array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
                array( 'id' => 'reject', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
            ),
        ) );
        $i = $this->make();
        $this->engine->fire( $i, $def, 'approve', 'person', $this->mail( 5 ) );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $def, 'reject', 'person', $this->mail( 5, array( 'now' => 2100 ) ) );
        self::assertSame( 'already_used', $r->reason );
        // the replacing vote is rolled back with its history entry
        self::assertSame( 'approve', $this->repo->voteOf( $i->id, 'review', 5 ) );
        self::assertSame( array( array( 'vote', 5, 'mail' ) ), $this->history( $i ) );
    }

    public function testTheLastVoteViaMailFiresWithMail(): void
    {
        $i = $this->make();
        $this->engine->fire( $i, $this->quorum, 'approve', 'person', array_diff_key( $this->mail( 5 ), array( 'via' => 1, 'linkEntered' => 1 ) ) );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->quorum, 'approve', 'person', $this->mail( 6, array( 'now' => 2100 ) ) );
        self::assertSame( 'fired', $r->outcome );
        self::assertSame( 'live', $this->repo->load( $i->id )->stage );
        self::assertSame( array( array( 'vote', 5, 'person' ), array( 'vote', 6, 'mail' ), array( 'fire', 6, 'mail' ) ), $this->history( $i ) );
    }

    /** Quorum reached but the move did not complete. D:fix-workflow-runtime-robustness/3 */
    public function testStuckQuorumIsNotCompletedByALinkAlreadyUsed(): void
    {
        $i = $this->make();
        $this->repo->saveVote( $i->id, 'review', 'approve', 5, '', 1500 );
        $this->repo->saveVote( $i->id, 'review', 'approve', 6, '', 1500 );
        // 5 voted from the mail: the link is used
        $this->repo->claimMailLink( $i->id, 1000, 5, 'approve', 1500 );
        $r = $this->engine->fire( $i, $this->quorum, 'approve', 'person', $this->mail( 5 ) );
        self::assertSame( 'already_used', $r->reason );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( array(), $this->history( $i ) );
        // 6 voted in the inbox: its link completes the move once
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->quorum, 'approve', 'person', $this->mail( 6 ) );
        self::assertSame( 'fired', $r->outcome );
        self::assertSame( array( array( 'fire', 6, 'mail' ) ), $this->history( $i ) );
        self::assertFalse( $this->repo->claimMailLink( $i->id, 1000, 6, 'approve', 2001 ) );
    }

    public function testArrayRepositoryClaimsOncePerInstanceEntryAndUser(): void
    {
        self::assertTrue( $this->repo->claimMailLink( 1, 1000, 9, 'approve', 2000 ) );
        self::assertFalse( $this->repo->claimMailLink( 1, 1000, 9, 'send_back', 2001 ) );
        self::assertTrue( $this->repo->claimMailLink( 1, 1000, 10, 'approve', 2000 ) );
        self::assertTrue( $this->repo->claimMailLink( 1, 1001, 9, 'approve', 2000 ) );
        self::assertTrue( $this->repo->claimMailLink( 2, 1000, 9, 'approve', 2000 ) );
    }
}
