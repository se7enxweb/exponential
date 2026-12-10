<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** fire and start of the tab through the engine: the answer of an approval, a stale tab, a missing right, a missing comment. */
class expWorkflowRuntimeActionsTest extends TestCase
{
    private $repo;
    private $def;
    private $actions;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'review' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'comment' => 'required' ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
            ),
        ) );
        $def = $this->def;
        $this->actions = new expWorkflowRuntimeActions( new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ), $this->repo,
            static function () use ( $def ) { return $def; }, static function ( $key ) { return 'T:' . $key; } );
    }

    private function instance( $stage = 'review' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = $stage;
        $i->modified = $i->entered = 1000;
        return $this->repo->insert( $i );
    }

    private function user( $word = 'yes' ): array
    {
        return array( 'userId' => 9, 'access' => array( 'accessWord' => $word ), 'userRoleIds' => array(), 'facts' => array() );
    }

    /** Scenario: Reviewer approves */
    public function testApproveMovesTheInstanceAndWritesTheComment(): void
    {
        $i = $this->instance();
        $answer = $this->actions->fire( $i->uuid, 'approve', 'Looks good', 'review', $this->user() );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( 'live', $answer['stage'] );
        self::assertSame( 'live', $this->repo->load( $i->id )->stage );
        $history = $this->repo->history( $i->id );
        self::assertSame( 'Looks good', end( $history )->note );
    }

    public function testStaleTabIsAnsweredWithAnError(): void
    {
        $i = $this->instance( 'live' );
        $answer = $this->actions->fire( $i->uuid, 'approve', 'x', 'review', $this->user() );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'T:' . expWorkflowRuntimeActions::errorKey( 'stale' ), $answer['error'] );
        self::assertSame( 'live', $this->repo->load( $i->id )->stage );
    }

    public function testStaleWithoutTheTabStageIsStillRefusedByTheEngine(): void
    {
        $i = $this->instance( 'live' );
        $answer = $this->actions->fire( $i->uuid, 'approve', 'x', '', $this->user() );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'T:' . expWorkflowRuntimeActions::errorKey( 'wrong_stage' ), $answer['error'] );
    }

    public function testUserWithoutTheTransitionRightIsRefused(): void
    {
        $i = $this->instance();
        $answer = $this->actions->fire( $i->uuid, 'approve', 'x', 'review', $this->user( 'no' ) );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'T:You may not fire this transition.', $answer['error'] );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
    }

    public function testRequiredCommentIsAsked(): void
    {
        $i = $this->instance();
        $answer = $this->actions->fire( $i->uuid, 'approve', '  ', 'review', $this->user() );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'T:This transition needs a comment.', $answer['error'] );
    }

    public function testUnknownInstanceIsAnError(): void
    {
        self::assertFalse( $this->actions->fire( 'nope', 'approve', '', '', $this->user() )['ok'] );
    }

    private function startArgs(): array
    {
        $def = $this->def;
        $rules = array( new expWorkflowBinding( array( 'definition' => 'news', 'class' => '*' ) ) );
        $facts = array( 'class' => 'article', 'paths' => array(), 'section' => 1, 'language' => '', 'objectId' => 7, 'version' => 1 );
        $lookup = static function () use ( $def ) { return array( 'id' => 5, 'definition' => $def ); };
        return array( $rules, $facts, $lookup );
    }

    public function testStartCreatesAnInstanceInTheStartStage(): void
    {
        list( $rules, $facts, $lookup ) = $this->startArgs();
        $answer = $this->actions->start( $rules, $facts, $lookup, array( 'userId' => 9, 'access' => array( 'accessWord' => 'yes' ) ) );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( 'draft', $answer['stage'] );
        self::assertNotNull( $this->repo->loadByUuid( $answer['instance'] ) );
    }

    public function testStartLinksATranslationToTheWaitingSource(): void
    {
        $def = new expWorkflowDefinition( array( 'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'wait', 'kind' => 'waiting' ), array( 'id' => 'live', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'joined', 'from' => 'wait', 'to' => 'live', 'by' => 'join', 'languages' => array( 'eng-GB' ) ) ) ) );
        $actions = new expWorkflowRuntimeActions( new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ), $this->repo,
            static function () use ( $def ) { return $def; }, static function ( $key ) { return 'T:' . $key; } );
        $source = $this->instance( 'wait' );
        $source->language = 'ger-DE';
        $this->repo->save( $source );
        list( $rules, $facts, $lookup ) = $this->startArgs();
        $facts['version'] = 2;
        $facts['language'] = 'eng-GB';
        $answer = $actions->start( $rules, $facts, $lookup, array( 'userId' => 9, 'access' => array( 'accessWord' => 'yes' ) ) );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( $source->id, $this->repo->loadByUuid( $answer['instance'] )->parentId );
    }

    public function testStartIsRefusedWithoutTheStartRight(): void
    {
        list( $rules, $facts, $lookup ) = $this->startArgs();
        $answer = $this->actions->start( $rules, $facts, $lookup, array( 'userId' => 9, 'access' => array( 'accessWord' => 'no' ) ) );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'T:You may not start a workflow here.', $answer['error'] );
        self::assertNull( $this->repo->runningForVersion( 7, 1 ) );
    }

    /** Scenario: Administrator cancels (the instance ends cancelled, the comment is in the history) */
    public function testCancelEndsTheInstanceWithTheComment(): void
    {
        $i = $this->instance();
        $answer = $this->actions->cancel( $i->uuid, 9, 'obsolete' );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( $i->uuid, $answer['instance'] );
        self::assertSame( 'cancelled', $answer['status'] );
        self::assertSame( 'cancelled', $this->repo->load( $i->id )->status );
        $history = $this->repo->history( $i->id );
        $last = end( $history );
        self::assertSame( array( 'cancel', 'obsolete', 9 ), array( $last->kind, $last->note, $last->userId ) );
    }

    public function testCancelOfAnUnknownOrEndedInstanceIsAnError(): void
    {
        foreach ( array( '', 'nope' ) as $uuid )
        {
            $answer = $this->actions->cancel( $uuid, 9, '' );
            self::assertFalse( $answer['ok'] );
            self::assertSame( 'T:The workflow instance was not found.', $answer['error'] );
        }
        $i = $this->instance();
        self::assertTrue( $this->actions->cancel( $i->uuid, 9, '' )['ok'] );
        $again = $this->actions->cancel( $i->uuid, 9, '' );
        self::assertFalse( $again['ok'] );
        self::assertSame( 'T:' . expWorkflowRuntimeActions::errorKey( 'not_running' ), $again['error'] );
        self::assertCount( 1, array_filter( $this->repo->history( $i->id ), static function ( $e ) { return $e->kind === 'cancel'; } ) );
    }
}
