<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The checks of the reviewer's edit on an array repository. D:add-workflow-review-options/6
 */

use PHPUnit\Framework\TestCase;

class expWorkflowReviewerEditTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repository;

    /** @var array calls of the copy port */
    private $copies = array();

    private function definition( bool $mayEdit = true ): expWorkflowDefinition
    {
        $review = array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person' );
        if ( $mayEdit )
            $review['reviewers_may_edit'] = true;
        return expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'edit_flow', 'name' => 'Edit', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'review', 'assignee' => array( 'users' => array( 7 ), 'groups' => array( 50 ) ) ),
                array( 'id' => 'done', 'name' => 'Done', 'kind' => 'end' ),
            ),
            'transitions' => array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ), $review ),
        ) ) );
    }

    private function logic( bool $mayEdit = true, array $groupMembers = array( 8 ), array $ownDrafts = array() ): expWorkflowReviewerEdit
    {
        $this->repository = new expWorkflowArrayInstanceRepository();
        $definition = $this->definition( $mayEdit );
        return new expWorkflowReviewerEdit( $this->repository,
            static function () use ( $definition ) { return $definition; },
            static function ( array $groups ) use ( $groupMembers ) { return $groups ? $groupMembers : array(); },
            function ( $object, $version, $user ) { $this->copies[] = array( $object, $version, $user ); return 9; },
            static function ( $object, $version, $user ) use ( $ownDrafts ) { return in_array( array( $object, $version, $user ), $ownDrafts, true ); } );
    }

    private function instance( string $stage = 'review', string $status = 'running' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-1';
        $i->definitionId = 1;
        $i->objectId = 801;
        $i->version = 2;
        $i->stage = $stage;
        $i->status = $status;
        $this->repository->insert( $i );
        return $i;
    }

    public function testAssigneeUserGetsACopyAndTheInstanceRemembersIt(): void
    {
        $logic = $this->logic();
        $this->instance();
        $answer = $logic->start( 'u-1', 7, true );
        self::assertSame( array( 'ok' => true, 'version' => 9, 'error' => '' ), $answer );
        self::assertSame( array( array( 801, 2, 7 ) ), $this->copies );
        self::assertSame( 9, $this->repository->loadByUuid( 'u-1' )->editVersion );
    }

    public function testMemberOfAnAssigneeGroupMayEdit(): void
    {
        $logic = $this->logic();
        $this->instance();
        self::assertTrue( $logic->start( 'u-1', 8, true )['ok'] );
    }

    public function testChosenReviewersReplaceTheAssignees(): void
    {
        $logic = $this->logic();
        $i = $this->instance();
        $this->repository->saveReviewers( $i->id, 'review', array( 11 ) );
        self::assertSame( 'not_allowed', $logic->start( 'u-1', 7, true )['error'] );
        self::assertTrue( $logic->start( 'u-1', 11, true )['ok'] );
    }

    public function testRefusals(): void
    {
        $logic = $this->logic();
        $this->instance();
        self::assertSame( 'unknown', $logic->start( 'nope', 7, true )['error'] );
        self::assertSame( 'not_allowed', $logic->start( 'u-1', 99, true )['error'] );
        self::assertSame( 'cannot_edit', $logic->start( 'u-1', 7, false )['error'] );
        self::assertSame( array(), $this->copies );
        self::assertSame( 0, $this->repository->loadByUuid( 'u-1' )->editVersion );
    }

    public function testStageWithoutReviewersMayEditRefuses(): void
    {
        $logic = $this->logic( false );
        $this->instance();
        self::assertSame( 'not_allowed', $logic->start( 'u-1', 7, true )['error'] );
        self::assertSame( array(), $this->copies );
    }

    public function testOnlyARunningInstanceInAStageThatAllowsIt(): void
    {
        $logic = $this->logic();
        $this->instance( 'review', 'done' );
        self::assertSame( 'not_running', $logic->start( 'u-1', 7, true )['error'] );
        $logic = $this->logic();
        $this->instance( 'draft' );
        self::assertSame( 'not_allowed', $logic->start( 'u-1', 7, true )['error'] );
    }

    public function testAnOpenCopyIsReusedByItsCreatorAndBlocksOthers(): void
    {
        $logic = $this->logic( true, array( 8 ), array( array( 801, 5, 7 ) ) );
        $i = $this->instance();
        $i->editVersion = 5;
        $this->repository->save( $i );
        self::assertSame( array( 'ok' => true, 'version' => 5, 'error' => '' ), $logic->start( 'u-1', 7, true ) );
        self::assertSame( 'edit_open', $logic->start( 'u-1', 8, true )['error'] );
        self::assertSame( array(), $this->copies );
    }

    /** Scenario: Copy deleted. D:fix-workflow-runtime-robustness/8 */
    public function testACopyThatIsNoDraftAnyMoreIsReleased(): void
    {
        $this->repository = new expWorkflowArrayInstanceRepository();
        $definition = $this->definition();
        $drafts = array( array( 801, 5 ) );
        $logic = new expWorkflowReviewerEdit( $this->repository, static function () use ( $definition ) { return $definition; },
            static function ( array $groups ) { return $groups ? array( 8 ) : array(); },
            function ( $object, $version, $user ) { $this->copies[] = array( $object, $version, $user ); return 9; },
            static function ( $object, $version, $user ) { return array( $object, $version, $user ) === array( 801, 5, 7 ); },
            static function ( $object, $version ) use ( &$drafts ) { return !in_array( array( $object, $version ), $drafts, true ); } );
        $i = $this->instance();
        $i->editVersion = 5;
        $this->repository->saveFields( $i, array( 'editVersion' ) );
        // Still reviewer 7's draft: reviewer 8 waits.
        self::assertSame( 'edit_open', $logic->start( 'u-1', 8, true )['error'] );
        // Gone (deleted or archived): reviewer 8 gets a new copy.
        $drafts = array();
        self::assertSame( array( 'ok' => true, 'version' => 9, 'error' => '' ), $logic->start( 'u-1', 8, true ) );
        self::assertSame( 9, $this->repository->loadByUuid( 'u-1' )->editVersion );
    }

    public function testFailedCopyStoresNothing(): void
    {
        $this->repository = new expWorkflowArrayInstanceRepository();
        $definition = $this->definition();
        $logic = new expWorkflowReviewerEdit( $this->repository, static function () use ( $definition ) { return $definition; },
            static function () { return array(); }, static function () { return 0; }, static function () { return false; } );
        $this->instance();
        self::assertSame( 'copy_failed', $logic->start( 'u-1', 7, true )['error'] );
        self::assertSame( 0, $this->repository->loadByUuid( 'u-1' )->editVersion );
    }

    /** Scenario: Reviewer corrects a typo (one approval, then the reviewer's edit is sent for publishing) */
    public function testRebaseFollowsTheCopyClearsVotesAndNotesIt(): void
    {
        $this->logic();
        $i = $this->instance();
        $i->editVersion = 9;
        $i->modified = 100;
        $this->repository->save( $i );
        $this->repository->saveVote( $i->id, 'review', 'approve', 7, '', 100 );
        self::assertSame( $i->id, $this->repository->runningForEditVersion( 801, 9 )->id );
        self::assertNull( $this->repository->runningForEditVersion( 801, 2 ) );

        $old = expWorkflowReviewerEdit::rebase( $this->repository, $this->repository->load( $i->id ), 9, 8, 500 );

        self::assertSame( 2, $old );
        $after = $this->repository->load( $i->id );
        self::assertSame( 9, $after->version );
        self::assertSame( 0, $after->editVersion );
        self::assertSame( 500, $after->modified );
        self::assertSame( 500, $after->votesReset );
        self::assertSame( 0, $this->repository->countVotes( $i->id, 'review', 'approve' ) );
        self::assertNull( $this->repository->runningForEditVersion( 801, 9 ) );
        $note = $this->repository->history( $i->id )[0];
        self::assertSame( 'reviewer_edit v2→v9', $note->note );
        self::assertSame( 8, $note->userId );
        self::assertSame( 'rebase', $note->kind );
        self::assertTrue( $this->repository->supersededVersion( 801, 2 ) );
        self::assertFalse( $this->repository->supersededVersion( 801, 9 ) );
        self::assertFalse( $this->repository->supersededVersion( 802, 2 ) );
        // a user's transition comment cannot forge the marker: only rebase() writes kind=rebase
        $forged = new expWorkflowHistoryEntry();
        $forged->instanceId = $i->id;
        $forged->transition = 'approve';
        $forged->note = 'reviewer_edit v5→v6';
        $this->repository->appendHistory( $forged );
        self::assertFalse( $this->repository->supersededVersion( 801, 5 ) );
    }
}
