<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Reviewers chosen by the author. D:add-workflow-review-options/5
 */

use PHPUnit\Framework\TestCase;

class expWorkflowAuthorSelectsTest extends TestCase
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
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person',
                    'author_selects' => array( 'from_groups' => array( 12 ), 'min' => 2, 'max' => 3 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
            ),
        ) );
    }

    private function instance( $stage = 'draft' ): expWorkflowInstance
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

    private function opts( $user, array $extra = array() ): array
    {
        return $extra + array( 'userId' => $user, 'access' => array( 'accessWord' => 'yes' ),
            'facts' => array( 'workflow' => 'news' ), 'userRoleIds' => array(), 'now' => 2000,
            'groupMembers' => static function ( array $groups ) { return array( 5, 6, 7, 8 ); } );
    }

    private function submit( expWorkflowInstance $i, array $extra ): expWorkflowFireResult
    {
        return $this->engine->fire( $i, $this->def, 'submit', 'person', $this->opts( 1, $extra ) );
    }

    public function testAuthorPicksTwo(): void
    {
        $i = $this->instance();
        $r = $this->submit( $i, array( 'reviewers' => array( 5, 6 ) ) );
        $this->assertTrue( $r->ok );
        $this->assertSame( 'review', $this->repo->load( $i->id )->stage );
        $this->assertSame( array( 5, 6 ), $this->repo->reviewers( $i->id, 'review' ) );

        $live = $this->repo->load( $i->id );
        $this->assertSame( 'permission', $this->engine->fire( $live, $this->def, 'approve', 'person', $this->opts( 7 ) )->reason );
        $this->assertSame( 'review', $this->repo->load( $i->id )->stage );
        $this->assertTrue( $this->engine->fire( $live, $this->def, 'approve', 'person', $this->opts( 6 ) )->ok );
        $this->assertSame( 'live', $this->repo->load( $i->id )->stage );
    }

    public function testGateSubmitKeepsStoredChoice(): void
    {
        $i = $this->instance();
        $this->repo->saveReviewers( $i->id, 'review', array( 5, 6 ) );
        $r = $this->submit( $i, array( 'gate' => true ) );
        $this->assertTrue( $r->ok );
        $this->assertSame( array( 5, 6 ), $this->repo->reviewers( $i->id, 'review' ) );
    }

    public function testRestrictionShowsInAvailableTransitions(): void
    {
        $i = $this->instance();
        $this->submit( $i, array( 'reviewers' => array( 5, 6 ) ) );
        $live = $this->repo->load( $i->id );
        $user = static function ( $id ) { return array( 'userId' => $id, 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array() ); };
        $this->assertCount( 2, $this->engine->availableTransitions( $live, $this->def, $user( 5 ) ) );
        $this->assertSame( array(), $this->engine->availableTransitions( $live, $this->def, $user( 7 ) ) );
    }

    public function testTooFewIsRefusedAndNothingChanges(): void
    {
        $i = $this->instance();
        $r = $this->submit( $i, array( 'reviewers' => array( 5 ) ) );
        $this->assertFalse( $r->ok );
        $this->assertSame( 'reviewers_too_few', $r->reason );
        $this->assertSame( array(), $this->repo->reviewers( $i->id, 'review' ) );
        $this->assertSame( 'draft', $this->repo->load( $i->id )->stage );
        $this->assertSame( array(), $this->repo->history( $i->id ) );
    }

    public function testEmptyChoiceIsTooFew(): void
    {
        $i = $this->instance();
        $this->assertSame( 'reviewers_too_few', $this->submit( $i, array( 'reviewers' => array() ) )->reason );
    }

    public function testTooMany(): void
    {
        $i = $this->instance();
        $r = $this->submit( $i, array( 'reviewers' => array( 5, 6, 7, 8 ) ) );
        $this->assertSame( 'reviewers_too_many', $r->reason );
        $this->assertSame( array(), $this->repo->reviewers( $i->id, 'review' ) );
    }

    public function testNonMemberIsRefused(): void
    {
        $i = $this->instance();
        $r = $this->submit( $i, array( 'reviewers' => array( 5, 99 ) ) );
        $this->assertSame( 'reviewer_not_allowed', $r->reason );
        $this->assertSame( array(), $this->repo->reviewers( $i->id, 'review' ) );
        $this->assertSame( 'draft', $this->repo->load( $i->id )->stage );
    }

    public function testDuplicatesCountOnce(): void
    {
        $i = $this->instance();
        $this->assertSame( 'reviewers_too_few', $this->submit( $i, array( 'reviewers' => array( 5, 5 ) ) )->reason );
    }

    public function testNoReviewersKeyMeansNoChoiceAndNoRestriction(): void
    {
        $i = $this->instance();
        $this->assertTrue( $this->submit( $i, array() )->ok );
        $this->assertSame( array(), $this->repo->reviewers( $i->id, 'review' ) );
        $this->assertTrue( $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 7 ) )->ok );
    }

    public function testOldRowsDoNotRestrictANewRound(): void
    {
        $i = $this->instance();
        $this->assertTrue( $this->submit( $i, array( 'reviewers' => array( 5, 6 ) ) )->ok );
        $this->assertTrue( $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'send_back', 'person', $this->opts( 5 ) )->ok );
        $this->assertTrue( $this->submit( $this->repo->load( $i->id ), array() )->ok );
        $this->assertSame( array(), $this->repo->reviewers( $i->id, 'review' ) );
        $this->assertTrue( $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 7 ) )->ok );
    }

    public function testChoiceAgainReplacesTheRows(): void
    {
        $i = $this->instance();
        $this->repo->saveReviewers( $i->id, 'review', array( 5, 6 ) );
        $this->repo->saveReviewers( $i->id, 'review', array( 7, 8 ) );
        $this->assertSame( array( 7, 8 ), $this->repo->reviewers( $i->id, 'review' ) );
    }

    public function testPermissionFact(): void
    {
        $yes = array( 'accessWord' => 'yes' );
        $facts = array( 'workflow' => 'news', 'transition' => 'approve', 'userId' => 5 );
        $this->assertTrue( expWorkflowPermission::canFire( $yes, $facts + array( 'reviewers' => array( 5, 6 ) ), array(), array() ) );
        $this->assertFalse( expWorkflowPermission::canFire( $yes, array( 'userId' => 9, 'reviewers' => array( 5, 6 ) ) + $facts, array(), array() ) );
        $this->assertTrue( expWorkflowPermission::canFire( $yes, array( 'userId' => 9, 'reviewers' => array() ) + $facts, array(), array() ) );
        $this->assertTrue( expWorkflowPermission::canFire( $yes, array( 'userId' => 9 ) + $facts, array(), array() ) );
    }
}
