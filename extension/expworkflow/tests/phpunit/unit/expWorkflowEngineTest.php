<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowEngineTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowRecordingStageEffects */
    private $fx;
    /** @var expWorkflowEngine */
    private $engine;
    /** @var expWorkflowDefinition */
    private $def;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->fx = new expWorkflowRecordingStageEffects();
        $this->engine = new expWorkflowEngine( $this->repo, $this->fx );
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'scan', 'kind' => 'waiting' ),
                array( 'id' => 'review', 'kind' => 'review' ),
                array( 'id' => 'live', 'kind' => 'published' ),
                array( 'id' => 'expired', 'kind' => 'closed' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'scan', 'by' => 'person' ),
                array( 'id' => 'scan_done', 'from' => 'scan', 'to' => 'review', 'by' => 'job' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'roles' => array( 4 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'comment' => 'required' ),
                array( 'id' => 'remind', 'from' => 'review', 'to' => 'review', 'by' => 'timer' ),
                array( 'id' => 'expire', 'from' => 'live', 'to' => 'expired', 'by' => 'timer' ),
                array( 'id' => 'by_state', 'from' => 'scan', 'to' => 'draft', 'by' => 'state', 'state' => 'ready' ),
            ),
        ) );
    }

    private function make( $stage, $objectId = 7 ): expWorkflowInstance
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

    private function person( array $extra = array() ): array
    {
        return $extra + array( 'userId' => 9, 'access' => array( 'accessWord' => 'yes' ),
            'facts' => array( 'workflow' => 'news' ), 'userRoleIds' => array( 4 ), 'now' => 2000 );
    }

    public function testSendBackRecorded(): void
    {
        $i = $this->make( 'review' );
        $r = $this->engine->fire( $i, $this->def, 'send_back', 'person', $this->person( array( 'comment' => 'Add sources' ) ) );
        self::assertTrue( $r->ok );
        self::assertSame( 'draft', $this->repo->load( $i->id )->stage );
        $h = $this->repo->history( $i->id );
        self::assertCount( 1, $h );
        self::assertSame( array( 9, 'review', 'draft', 'send_back', 'Add sources', 'person' ),
            array( $h[0]->userId, $h[0]->fromStage, $h[0]->toStage, $h[0]->transition, $h[0]->note, $h[0]->firedBy ) );
    }

    public function testGateOptionSkipsPermissionAndRequiredComment(): void
    {
        $i = $this->make( 'review' );
        $denied = array( 'access' => array( 'accessWord' => 'no' ) ) + $this->person();
        self::assertSame( 'permission', $this->engine->fire( $i, $this->def, 'send_back', 'person', $denied )->reason );
        $r = $this->engine->fire( $i, $this->def, 'send_back', 'person', array( 'gate' => true ) + $denied );
        self::assertTrue( $r->ok );
        self::assertSame( 'draft', $this->repo->load( $i->id )->stage );
        self::assertSame( 'person', $this->repo->history( $i->id )[0]->firedBy );
    }

    public function testSendBackWithoutCommentChangesNothing(): void
    {
        $i = $this->make( 'review' );
        foreach ( array( '', "  \n " ) as $c )
        {
            $r = $this->engine->fire( $i, $this->def, 'send_back', 'person', $this->person( array( 'comment' => $c ) ) );
            self::assertFalse( $r->ok );
            self::assertSame( 'comment_required', $r->reason );
        }
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( array(), $this->repo->history( $i->id ) );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testRoleMissingRefused(): void
    {
        $i = $this->make( 'review' );
        $r = $this->engine->fire( $i, $this->def, 'approve', 'person', $this->person( array( 'userRoleIds' => array( 5 ) ) ) );
        self::assertSame( 'permission', $r->reason );
        $r = $this->engine->fire( $i, $this->def, 'approve', 'person', $this->person( array( 'access' => array( 'accessWord' => 'no' ) ) ) );
        self::assertSame( 'permission', $r->reason );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testTwoReviewersAtOnce(): void
    {
        $i = $this->make( 'review' );
        $a = clone $i;
        $b = clone $i;
        $ra = $this->engine->fire( $a, $this->def, 'approve', 'person', $this->person() );
        $rb = $this->engine->fire( $b, $this->def, 'send_back', 'person', $this->person( array( 'comment' => 'x' ) ) );
        self::assertTrue( $ra->ok );
        self::assertFalse( $rb->ok );
        self::assertSame( 'stale', $rb->reason );
        self::assertCount( 1, $this->repo->history( $i->id ) );
        self::assertSame( 'live', $this->repo->load( $i->id )->stage );
    }

    public function testStaleInstanceObjectRefusedWithoutEffects(): void
    {
        $i = $this->make( 'review' );
        $old = clone $i;
        $this->engine->fire( $i, $this->def, 'send_back', 'person', $this->person( array( 'comment' => 'x' ) ) );
        $this->fx->calls = array();
        $r = $this->engine->fire( $old, $this->def, 'approve', 'person', $this->person() );
        self::assertSame( 'stale', $r->reason );
        self::assertSame( array(), $this->fx->calls );
        self::assertCount( 1, $this->repo->history( $i->id ) );
    }

    public function testOldJobResult(): void
    {
        $i = $this->make( 'scan' );
        $i->waitJob = 'job-1';
        $this->repo->save( $i );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'scan_done', 'job', array( 'jobUuid' => 'job-0' ) );
        self::assertSame( 'source', $r->reason );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'scan_done', 'job', array( 'jobUuid' => 'job-1' ) );
        self::assertTrue( $r->ok );
        self::assertSame( 'job-1', $this->repo->history( $i->id )[0]->jobUuid );
        // after the instance left the stage the same result is refused
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'scan_done', 'job', array( 'jobUuid' => 'job-1' ) );
        self::assertSame( 'wrong_stage', $r->reason );
    }

    public function testTimerNeedsPendingTimerAndPersonCannotFireIt(): void
    {
        $i = $this->make( 'live' );
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'expire', 'timer' )->reason );
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'expire', 'person', $this->person() )->reason );
        $this->repo->addTimer( $i->id, 'expire' );
        self::assertTrue( $this->engine->fire( $i, $this->def, 'expire', 'timer' )->ok );
    }

    /** D:add-workflow-object-state-trigger/8 */
    public function testStateTransitionFiresAsStateAndIsRefusedForOtherSources(): void
    {
        $i = $this->make( 'scan' );
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'by_state', 'person', $this->person() )->reason );
        self::assertSame( 'source', $this->engine->fire( $i, $this->def, 'by_state', 'timer' )->reason );
        $r = $this->engine->fire( $i, $this->def, 'by_state', 'state' );
        self::assertTrue( $r->ok );
        self::assertSame( 'draft', $r->instance->stage );
        $h = $this->repo->history( $i->id );
        self::assertSame( 'state', $h[count( $h ) - 1]->firedBy );
    }

    public function testTimerAndPersonTakeTheSamePath(): void
    {
        $a = $this->make( 'review' );
        $this->repo->addTimer( $a->id, 'remind' );
        $this->engine->fire( $a, $this->def, 'remind', 'timer' );
        $timerCalls = $this->fx->calls;
        $this->fx->calls = array();
        $b = $this->make( 'review', 8 );
        $this->engine->fire( $b, $this->def, 'send_back', 'person', $this->person( array( 'comment' => 'c' ) ) );
        self::assertSame( array( 'closeTask', 'cancelTimers', 'setState', 'openTask', 'scheduleTimers', 'scheduleChecks', 'runActions' ),
            array_map( function ( $c ) { return explode( ':', $c )[0]; }, $timerCalls ) );
        self::assertSame( array_map( function ( $c ) { return explode( ':', $c )[0]; }, $timerCalls ),
            array_map( function ( $c ) { return explode( ':', $c )[0]; }, $this->fx->calls ) );
        self::assertCount( 1, $this->repo->history( $a->id ) );
        self::assertCount( 1, $this->repo->history( $b->id ) );
    }

    public function testEffectOrderAndOldStageTimersCancelled(): void
    {
        $i = $this->make( 'review' );
        $this->engine->fire( $i, $this->def, 'approve', 'person', $this->person() );
        self::assertSame( array( 'closeTask:review', 'cancelTimers:review', 'setState:live', 'openTask:live',
            'scheduleTimers:live', 'scheduleChecks:live', 'runActions:live' ), $this->fx->calls );
    }

    /** Scenario: State already set on entry (the engine asks for the check after the timers, before the actions). */
    public function testEntryAsksForTheCheckAfterTheTimers(): void
    {
        $i = $this->make( 'draft' );
        $this->engine->fire( $i, $this->def, 'submit', 'person', $this->person() );
        $calls = $this->fx->calls;
        self::assertSame( array_search( 'scheduleTimers:scan', $calls ) + 1, array_search( 'scheduleChecks:scan', $calls ) );
        self::assertSame( array_search( 'scheduleChecks:scan', $calls ) + 1, array_search( 'runActions:scan', $calls ) );
    }

    public function testLastStageFinishesAtomicallyAndKeepsHistory(): void
    {
        $i = $this->make( 'live' );
        $this->repo->addTimer( $i->id, 'expire' );
        $r = $this->engine->fire( $i, $this->def, 'expire', 'timer' );
        self::assertTrue( $r->ok );
        self::assertSame( 'finished', $this->repo->load( $i->id )->status );
        self::assertSame( 'finished', $r->instance->status );
        self::assertCount( 1, $this->repo->history( $i->id ) );
        self::assertSame( 'not_running', $this->engine->fire( $r->instance, $this->def, 'expire', 'timer' )->reason );
    }

    public function testNormalStageStaysRunningAndDriftIsCleared(): void
    {
        $i = $this->make( 'review' );
        $i->driftState = 'drifted';
        $this->repo->save( $i );
        $r = $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'send_back', 'person', $this->person( array( 'comment' => 'c' ) ) );
        self::assertTrue( $r->ok );
        $stored = $this->repo->load( $i->id );
        self::assertSame( 'running', $stored->status );
        self::assertSame( '', $stored->driftState );
    }

    public function testUnknownTransitionAndSystemNote(): void
    {
        $i = $this->make( 'review' );
        self::assertSame( 'unknown_transition', $this->engine->fire( $i, $this->def, 'nope', 'person' )->reason );
        self::assertSame( 'wrong_stage', $this->engine->fire( $i, $this->def, 'submit', 'system' )->reason );
        self::assertTrue( $this->engine->fire( $i, $this->def, 'send_back', 'system', array( 'now' => 2000 ) )->ok );
        self::assertSame( 'system', $this->repo->history( $i->id )[0]->firedBy );
    }

    private function rules(): array
    {
        return array( new expWorkflowBinding( array( 'id' => 1, 'definition' => 'news', 'class' => 'article' ) ) );
    }

    private function lookup( $id = 1 ): callable
    {
        $def = $this->def;
        return static function ( $identifier ) use ( $def, $id ) {
            return $identifier === 'news' ? array( 'id' => $id, 'definition' => $def ) : null;
        };
    }

    private function startOptions( array $extra = array() ): array
    {
        return $extra + array( 'objectId' => 7, 'version' => 1, 'language' => 'ger-DE', 'userId' => 9,
            'access' => array( 'accessWord' => 'yes' ), 'now' => 2000 );
    }

    private function facts(): array
    {
        return array( 'class' => 'article', 'paths' => array( '/1/2/' ), 'section' => 1, 'language' => 'ger-DE' );
    }

    public function testStartEntersStartStageWithEffectsBeforeWriting(): void
    {
        $r = $this->engine->start( $this->rules(), $this->facts(), $this->lookup( 5 ), $this->startOptions() );
        self::assertTrue( $r->ok );
        self::assertSame( 'draft', $r->instance->stage );
        self::assertSame( 5, $r->instance->definitionId );
        self::assertSame( 'running', $this->repo->runningForVersion( 7, 1 )->status );
        self::assertSame( array( 'prepare:news', 'setState:draft', 'openTask:draft', 'scheduleTimers:draft', 'scheduleChecks:draft', 'runActions:draft' ), $this->fx->calls );
        self::assertSame( array(), $this->repo->history( $r->instance->id ) );
    }

    public function testStartLinksTheChildToTheWaitingSource(): void
    {
        $join = new expWorkflowDefinition( array( 'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'wait', 'kind' => 'waiting' ), array( 'id' => 'live', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'joined', 'from' => 'wait', 'to' => 'live', 'by' => 'join', 'languages' => array( 'eng-GB' ) ) ) ) );
        $byId = static function ( $id ) use ( $join ) { return $join; };
        $source = $this->make( 'wait' );
        $source->language = 'ger-DE';
        $this->repo->save( $source );
        $linked = $this->engine->start( $this->rules(), $this->facts(), $this->lookup( 5 ),
            $this->startOptions( array( 'version' => 2, 'language' => 'eng-GB', 'definitionById' => $byId ) ) );
        self::assertTrue( $linked->ok, $linked->reason );
        $stored = $this->repo->load( $linked->instance->id );
        self::assertSame( array( $source->id, 1000 ), array( $stored->parentId, $stored->parentEntered ) );
    }

    public function testStartWithoutDefinitionByIdOrExpectedLanguageLinksNothing(): void
    {
        $join = new expWorkflowDefinition( array( 'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'wait', 'kind' => 'waiting' ), array( 'id' => 'live', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'joined', 'from' => 'wait', 'to' => 'live', 'by' => 'join', 'languages' => array( 'eng-GB' ) ) ) ) );
        $byId = static function ( $id ) use ( $join ) { return $join; };
        $source = $this->make( 'wait' );
        $source->language = 'ger-DE';
        $this->repo->save( $source );
        $plain = $this->engine->start( $this->rules(), $this->facts(), $this->lookup( 5 ),
            $this->startOptions( array( 'version' => 2, 'language' => 'eng-GB' ) ) );
        self::assertSame( 0, $this->repo->load( $plain->instance->id )->parentId );
        $spanish = $this->engine->start( $this->rules(), $this->facts(), $this->lookup( 5 ),
            $this->startOptions( array( 'version' => 3, 'language' => 'esl-ES', 'definitionById' => $byId ) ) );
        self::assertSame( 0, $this->repo->load( $spanish->instance->id )->parentId );
    }

    public function testStartWithOperationUsesRulesOfThatOperation(): void
    {
        $rules = array( new expWorkflowBinding( array( 'id' => 1, 'definition' => 'news', 'class' => 'article', 'operation' => 'delete' ) ) );
        $facts = $this->facts();
        $none = $this->engine->start( $rules, $facts, $this->lookup(), $this->startOptions() );
        self::assertFalse( $none->ok );
        self::assertSame( 'no_binding', $none->reason );
        $r = $this->engine->start( $rules, $facts, $this->lookup(), $this->startOptions( array( 'operation' => 'delete', 'operationArgs' => array( 'node_id' => 55 ) ) ) );
        self::assertTrue( $r->ok, $r->reason );
        $stored = $this->repo->load( $r->instance->id );
        self::assertSame( 'delete', $stored->operation );
        self::assertSame( array( 'node_id' => 55 ), $stored->operationArgs );
        self::assertNull( $this->repo->runningForVersion( 7, 1 ) );
    }

    public function testSecondStartOfTheSameOperationIsAlreadyRunning(): void
    {
        $rules = array( new expWorkflowBinding( array( 'id' => 1, 'definition' => 'news', 'class' => 'article', 'operation' => 'delete' ) ) );
        $options = $this->startOptions( array( 'operation' => 'delete' ) );
        self::assertTrue( $this->engine->start( $rules, $this->facts(), $this->lookup(), $options )->ok );
        $this->fx->calls = array();
        $r = $this->engine->start( $rules, $this->facts(), $this->lookup(), $options );
        self::assertFalse( $r->ok );
        self::assertSame( 'already_running', $r->reason );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testCancelOfAChangeInstanceKeepsTheVersion(): void
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'review';
        $i->operation = 'delete';
        $i->modified = 1000;
        $i->entered = 1000;
        $i = $this->repo->insert( $i );
        $this->engine->cancel( $i, $this->def, 9, 'x', array( 'now' => 3000 ) );
        self::assertSame( 'cancelled', $this->repo->load( $i->id )->status );
        self::assertNotContains( 'versionToDraft:1', $this->fx->calls );
        $p = $this->make( 'review', 8 );
        $this->engine->cancel( $p, $this->def, 9, 'x', array( 'now' => 3000 ) );
        self::assertContains( 'versionToDraft:1', $this->fx->calls );
    }

    public function testSecondStartRefused(): void
    {
        $first = $this->engine->start( $this->rules(), $this->facts(), $this->lookup(), $this->startOptions() );
        $this->fx->calls = array();
        $r = $this->engine->start( $this->rules(), $this->facts(), $this->lookup(), $this->startOptions() );
        self::assertFalse( $r->ok );
        self::assertSame( 'already_running', $r->reason );
        self::assertSame( array(), $this->fx->calls );
        self::assertSame( $first->instance->id, $this->repo->runningForVersion( 7, 1 )->id );
    }

    public function testLosingTheInsertRaceIsRefusedWithoutEffects(): void
    {
        // D13: a rival row with the lower id appears between the pre-check and the insert.
        $repo = new class() extends expWorkflowArrayInstanceRepository {
            public $rival = false;
            public function runningForVersion( $objectId, $version )
            {
                $found = parent::runningForVersion( $objectId, $version );
                if ( !$found && $this->rival )
                {
                    $this->rival = false;
                    $i = new expWorkflowInstance();
                    $i->uuid = 'rival';
                    $i->objectId = (int) $objectId;
                    $i->version = (int) $version;
                    $i->stage = 'draft';
                    parent::insert( $i );
                }
                return $found;
            }
        };
        $repo->rival = true;
        $engine = new expWorkflowEngine( $repo, $this->fx );
        $r = $engine->start( $this->rules(), $this->facts(), $this->lookup(), $this->startOptions() );
        self::assertSame( 'already_running', $r->reason );
        self::assertSame( array( 'prepare:news' ), $this->fx->calls );
        self::assertSame( 'rival', $repo->runningForVersion( 7, 1 )->uuid );
    }

    public function testStartWithoutPermissionOrBindingIsRefused(): void
    {
        $r = $this->engine->start( $this->rules(), $this->facts(), $this->lookup(), $this->startOptions( array( 'access' => array( 'accessWord' => 'no' ) ) ) );
        self::assertSame( 'permission', $r->reason );
        $r = $this->engine->start( $this->rules(), array( 'class' => 'folder' ) + $this->facts(), $this->lookup(), $this->startOptions() );
        self::assertSame( 'no_binding', $r->reason );
        self::assertNull( $this->repo->runningForVersion( 7, 1 ) );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testNoStartOfferedWithoutPermission(): void
    {
        $facts = $this->facts() + array( 'objectId' => 7, 'version' => 1 );
        self::assertTrue( $this->engine->canStart( $this->rules(), $facts, $this->lookup(), array( 'access' => array( 'accessWord' => 'yes' ) ) ) );
        self::assertFalse( $this->engine->canStart( $this->rules(), $facts, $this->lookup(), array( 'access' => array( 'accessWord' => 'no' ) ) ) );
        $this->engine->start( $this->rules(), $this->facts(), $this->lookup(), $this->startOptions() );
        self::assertFalse( $this->engine->canStart( $this->rules(), $facts, $this->lookup(), array( 'access' => array( 'accessWord' => 'yes' ) ) ) );
    }

    public function testNewDefinitionVersionDoesNotChangeRunningInstance(): void
    {
        $a = $this->engine->start( $this->rules(), $this->facts(), $this->lookup( 1 ), $this->startOptions() );
        $b = $this->engine->start( $this->rules(), $this->facts(), $this->lookup( 2 ), $this->startOptions( array( 'objectId' => 8 ) ) );
        self::assertSame( 1, $this->repo->load( $a->instance->id )->definitionId );
        self::assertSame( 2, $this->repo->load( $b->instance->id )->definitionId );
    }

    public function testAuthorSeesNoApprovalButReviewerDoes(): void
    {
        $i = $this->make( 'review' );
        $author = $this->engine->availableTransitions( $i, $this->def, array( 'access' => array( 'accessWord' => 'no' ), 'userRoleIds' => array( 5 ) ) );
        self::assertSame( array(), $author );
        $reviewer = $this->engine->availableTransitions( $i, $this->def, array( 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array( 4 ) ) );
        // only person transitions: the timer 'remind' is never offered
        self::assertSame( array( 'approve', 'send_back' ), array_column( $reviewer, 'id' ) );
        $noRole = $this->engine->availableTransitions( $i, $this->def, array( 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array( 5 ) ) );
        self::assertSame( array( 'send_back' ), array_column( $noRole, 'id' ) );
        $this->repo->setStatus( $i, 'cancelled' );
        self::assertSame( array(), $this->engine->availableTransitions( $this->repo->load( $i->id ), $this->def, array( 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array( 4 ) ) ) );
    }

    public function testStartPreparesBeforeAnyWrite(): void
    {
        $order = array();
        $repo = new class extends expWorkflowArrayInstanceRepository {
            public $order;
            public function insert( expWorkflowInstance $instance ) { $this->order[] = 'insert'; return parent::insert( $instance ); }
            public function transaction( callable $work ) { $this->order[] = 'transaction'; return parent::transaction( $work ); }
        };
        $repo->order = &$order;
        $fx = new class extends expWorkflowRecordingStageEffects {
            public $order;
            public function prepare( expWorkflowDefinition $definition ) { $this->order[] = 'prepare'; parent::prepare( $definition ); }
            public function setState( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage ) { $this->order[] = 'setState'; parent::setState( $instance, $definition, $stage ); }
        };
        $fx->order = &$order;
        $r = ( new expWorkflowEngine( $repo, $fx ) )->start( $this->rules(), $this->facts(), $this->lookup(), $this->startOptions() );
        self::assertTrue( $r->ok );
        self::assertSame( array( 'prepare', 'insert', 'transaction', 'setState' ), $order );
    }

    public function testStartRefusedBeforePrepareWhenNotBound(): void
    {
        $this->engine->start( $this->rules(), array( 'class' => 'folder' ) + $this->facts(), $this->lookup(), $this->startOptions() );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testFireRunsInATransactionAndAnEffectFailurePropagatesThroughIt(): void
    {
        $log = array();
        $repo = new class extends expWorkflowArrayInstanceRepository {
            public $log;
            public function transaction( callable $work )
            {
                $this->log[] = 'begin';
                try { $r = $work(); }
                catch ( Throwable $e ) { $this->log[] = 'rollback'; throw $e; }
                $this->log[] = 'commit';
                return $r;
            }
        };
        $repo->log = &$log;
        $fx = new class extends expWorkflowRecordingStageEffects {
            public $fail = false;
            public function openTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage ) { if ( $this->fail ) throw new RuntimeException( 'effect' ); }
        };
        $engine = new expWorkflowEngine( $repo, $fx );
        $i = new expWorkflowInstance();
        $i->uuid = 'u'; $i->objectId = 7; $i->version = 1; $i->stage = 'draft'; $i->modified = 1000; $i->entered = 1000;
        $i = $repo->insert( $i );
        $fx->fail = true;
        try
        {
            $engine->fire( $i, $this->def, 'submit', 'person', $this->person() );
            self::fail( 'expected the effect exception' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'effect', $e->getMessage() );
        }
        self::assertSame( array( 'begin', 'rollback' ), $log );
        // the object is put back: stage, modified, token, drift as before the failed fire
        self::assertSame( 'draft', $i->stage );
        self::assertSame( 1000, (int) $i->modified );
        self::assertSame( '', $i->fireToken );
        self::assertSame( 'running', $i->status );
    }

    public function testStartEffectFailureCancelsTheInsertedInstance(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $fx = new class extends expWorkflowRecordingStageEffects {
            public function setState( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage ) { throw new RuntimeException( 'effect' ); }
        };
        try
        {
            ( new expWorkflowEngine( $repo, $fx ) )->start( $this->rules(), $this->facts(), $this->lookup(), $this->startOptions() );
            self::fail( 'expected the effect exception' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'effect', $e->getMessage() );
        }
        $o = $this->startOptions();
        self::assertNull( $repo->runningForVersion( $o['objectId'], $o['version'] ) );
    }

    public function testStaleFireCommitsNothingToRollBack(): void
    {
        $i = $this->make( 'review' );
        $old = clone $i;
        $this->engine->fire( $i, $this->def, 'send_back', 'person', $this->person( array( 'comment' => 'x' ) ) );
        self::assertSame( 'stale', $this->engine->fire( $old, $this->def, 'approve', 'person', $this->person() )->reason );
    }

    public function testGateFireWithRequiredCommentWritesSkippedNote(): void
    {
        $i = $this->make( 'review' );
        $r = $this->engine->fire( $i, $this->def, 'send_back', 'person', array( 'gate' => true, 'userId' => 9 ) );
        self::assertTrue( $r->ok );
        self::assertSame( 'gate:comment_skipped', $this->repo->history( $i->id )[0]->note );
    }

    public function testGateFireWithGivenCommentKeepsIt(): void
    {
        $i = $this->make( 'review' );
        $this->engine->fire( $i, $this->def, 'send_back', 'person', array( 'gate' => true, 'comment' => 'ok' ) );
        self::assertSame( 'ok', $this->repo->history( $i->id )[0]->note );
    }

    public function testAvailableTransitionsCarryVoteCountsAndOwnVote(): void
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'review',
            'stages' => array( array( 'id' => 'review', 'kind' => 'review' ), array( 'id' => 'live', 'kind' => 'published' ), array( 'id' => 'draft', 'kind' => 'draft' ) ),
            'transitions' => array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
            ),
        ) );
        $i = new expWorkflowInstance();
        $i->uuid = 'v1'; $i->objectId = 7; $i->version = 1; $i->stage = 'review'; $i->modified = 1000; $i->entered = 1000;
        $i = $this->repo->insert( $i );
        $user = array( 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array(), 'facts' => array(), 'userId' => 5 );
        $this->engine->fire( $i, $def, 'approve', 'person', $user + array( 'userId' => 5, 'now' => 2000 ) );

        $byId = static function ( array $list ) { $o = array(); foreach ( $list as $t ) $o[$t['id']] = $t; return $o; };
        $mine = $byId( $this->engine->availableTransitions( $this->repo->load( $i->id ), $def, $user ) );
        self::assertSame( array( 1, 2, true ), array( $mine['approve']['votes'], $mine['approve']['needed'], $mine['approve']['ownVote'] ) );
        self::assertArrayNotHasKey( 'needed', $mine['send_back'] );

        $other = $byId( $this->engine->availableTransitions( $this->repo->load( $i->id ), $def, array( 'userId' => 6 ) + $user ) );
        self::assertSame( array( 1, false ), array( $other['approve']['votes'], $other['approve']['ownVote'] ) );
    }

    public function testCancelEndsTheInstanceWithEffectsAndHistory(): void
    {
        $i = $this->make( 'review' );
        $i->waitJob = 'job-1';
        $this->repo->save( $i );
        $r = $this->engine->cancel( $i, $this->def, 9, 'No longer needed', array( 'now' => 3000 ) );
        self::assertTrue( $r->ok );
        self::assertSame( '', $r->reason );
        self::assertSame( 'cancelled', $r->outcome );
        self::assertSame( 'cancelled', $this->repo->load( $i->id )->status );
        self::assertSame( 'cancelled', $i->status );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( array( 'cancelTimers:review', 'cancelJob:job-1', 'closeTask:review', 'versionToDraft:1' ), $this->fx->calls );
        $h = $this->repo->history( $i->id );
        self::assertCount( 1, $h );
        self::assertSame( array( 'cancel', 9, 'No longer needed', 'person', 'review', 'review', '', 3000 ),
            array( $h[0]->kind, $h[0]->userId, $h[0]->note, $h[0]->firedBy, $h[0]->fromStage, $h[0]->toStage, $h[0]->transition, $h[0]->created ) );
        // the stage's timers were cancelled through the effects port, and the wait job was read before that call cleared it
        self::assertContains( 'cancelTimers:review', $this->fx->calls );
        self::assertSame( '', $i->waitJob );
        // a timer job that still arrives is refused: the instance no longer runs
        self::assertSame( 'not_running', $this->engine->fire( $i, $this->def, 'remind', 'timer' )->reason );
    }

    public function testSecondCancelWithTheSameStaleObjectIsRefused(): void
    {
        $i = $this->make( 'review' );
        $a = clone $i;
        $b = clone $i;
        $now = array( 'now' => 3000 );
        self::assertTrue( $this->engine->cancel( $a, $this->def, 9, 'first', $now )->ok );
        $this->fx->calls = array();
        $r = $this->engine->cancel( $b, $this->def, 10, 'second', $now );
        self::assertFalse( $r->ok );
        self::assertSame( 'not_running', $r->reason );
        self::assertCount( 1, $this->repo->history( $i->id ) );
        self::assertSame( 'first', $this->repo->history( $i->id )[0]->note );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testCancelWithoutWaitJobCancelsNoJob(): void
    {
        $i = $this->make( 'review' );
        self::assertTrue( $this->engine->cancel( $i, $this->def, 9, '' )->ok );
        self::assertSame( array( 'cancelTimers:review', 'closeTask:review', 'versionToDraft:1' ), $this->fx->calls );
    }

    public function testCancelOfAFinishedInstanceIsRefused(): void
    {
        $i = $this->make( 'live' );
        self::assertTrue( $this->repo->setStatus( $i, 'finished' ) );
        $r = $this->engine->cancel( $i, $this->def, 9, 'x' );
        self::assertFalse( $r->ok );
        self::assertSame( 'not_running', $r->reason );
        self::assertSame( '', $r->outcome );
        self::assertSame( 'finished', $this->repo->load( $i->id )->status );
        self::assertSame( array(), $this->repo->history( $i->id ) );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testCancelOfAnInstanceFinishedMeanwhileIsRefusedAsNotRunning(): void
    {
        $i = $this->make( 'live' );
        $old = clone $i;
        self::assertTrue( $this->repo->setStatus( $i, 'finished' ) );
        self::assertSame( 'not_running', $this->engine->cancel( $old, $this->def, 9, 'x' )->reason );
        self::assertSame( 'finished', $this->repo->load( $i->id )->status );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testCancelLosingTheCompareAndSetIsRefusedAsChanged(): void
    {
        $i = $this->make( 'review' );
        $old = clone $i;
        // a worker moves the instance first: the object the canceller holds is stale
        $this->engine->fire( $i, $this->def, 'send_back', 'person', $this->person( array( 'comment' => 'x' ) ) );
        $this->fx->calls = array();
        $r = $this->engine->cancel( $old, $this->def, 9, 'x' );
        self::assertFalse( $r->ok );
        self::assertSame( 'changed', $r->reason );
        self::assertSame( 'running', $this->repo->load( $i->id )->status );
        self::assertSame( 'draft', $this->repo->load( $i->id )->stage );
        self::assertCount( 1, $this->repo->history( $i->id ) );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testCancelEffectFailurePutsTheInstanceObjectBack(): void
    {
        $fx = new class extends expWorkflowRecordingStageEffects {
            public function versionToDraft( expWorkflowInstance $instance ) { throw new RuntimeException( 'effect' ); }
        };
        $engine = new expWorkflowEngine( $this->repo, $fx );
        $i = $this->make( 'review' );
        try
        {
            $engine->cancel( $i, $this->def, 9, 'x' );
            self::fail( 'expected the effect exception' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'effect', $e->getMessage() );
        }
        self::assertSame( 'running', $i->status );
        self::assertSame( 1000, (int) $i->modified );
    }

    public function testCancelQueuedJobCancelsOnlyAJobThatHasNotStarted(): void
    {
        $queue = new expWorkflowArrayQueue();
        $queued = $queue->enqueue( 'expworkflow.action' );
        $running = $queue->enqueue( 'expworkflow.action' );
        $done = $queue->enqueue( 'expworkflow.action' );
        $queue->setState( $running, 'running' );
        $queue->setState( $done, 'done' );
        foreach ( array( $queued, $running, $done, 'unknown' ) as $uuid )
            expWorkflowKernelStageEffects::cancelQueuedJob( $queue, $uuid );
        self::assertSame( array( 'cancelled', 'running', 'done' ),
            array( $queue->state( $queued ), $queue->state( $running ), $queue->state( $done ) ) );
        $queue->available = false;
        $other = $queue->enqueue( 'expworkflow.action' );
        expWorkflowKernelStageEffects::cancelQueuedJob( $queue, $other );
        self::assertSame( 'queued', $queue->state( $other ) );
    }
}
