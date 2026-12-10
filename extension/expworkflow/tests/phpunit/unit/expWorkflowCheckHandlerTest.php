<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';

/** The per-instance check job. D:add-workflow-object-state-trigger/3 */
class expWorkflowCheckHandlerTest extends TestCase
{
    private $repo;
    private $facts;
    private $instance;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->facts = new expWorkflowArrayContentFacts();
        $this->instance = $this->insert( $this->repo );
    }

    private function insert( $repo ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u1';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'check';
        $i->modified = 1000;
        $i->entered = 1000;
        return $repo->insert( $i );
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array( 'identifier' => 'facts', 'name' => 'Facts', 'start' => 'check',
            'stages' => array(
                array( 'id' => 'check', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
                array( 'id' => 'back', 'kind' => 'draft' ),
            ),
            'transitions' => array(
                array( 'id' => 'first', 'from' => 'check', 'to' => 'live', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ),
                array( 'id' => 'second', 'from' => 'check', 'to' => 'back', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'denied' ) ),
            ) ) );
    }

    private function handler( $repo = null ): expWorkflowCheckHandler
    {
        $repo = $repo ?? $this->repo;
        $def = $this->definition();
        return new expWorkflowCheckHandler( $repo, new expWorkflowEngine( $repo, new expWorkflowRecordingStageEffects() ),
            static function () use ( $def ) { return $def; }, 14, $this->facts );
    }

    private function payload(): array
    {
        return array( 'instance' => 'u1', 'stage' => 'check', 'entered' => 1000 );
    }

    public function testStateSetWhileWaitingMovesTheInstance(): void
    {
        $this->facts->setStates( 7, array( 'rights/cleared' ) );
        $result = $this->handler()->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u1' )->stage );
        $history = $this->repo->history( $this->instance->id );
        self::assertSame( 'state', end( $history )->firedBy );
        self::assertSame( 14, (int) end( $history )->userId );
        self::assertContains( $this->instance->id, $this->repo->locked );
    }

    public function testNothingHoldingLeavesTheInstance(): void
    {
        $this->facts->setStates( 7, array( 'rights/pending' ) );
        $result = $this->handler()->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'check', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testMovedOnInstanceIsSkipped(): void
    {
        $this->facts->setStates( 7, array( 'rights/cleared' ) );
        foreach ( array( array( 'stage' => 'live' ), array( 'entered' => 999 ) ) as $override )
        {
            $result = $this->handler()->execute( $override + $this->payload() );
            self::assertSame( expQueueResult::DONE, $result->outcome );
            self::assertSame( 'check', $this->repo->loadByUuid( 'u1' )->stage );
        }
    }

    public function testUnknownInstanceIsSkipped(): void
    {
        $result = $this->handler()->execute( array( 'instance' => 'nope', 'stage' => 'check', 'entered' => 1000 ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
    }

    public function testDefinitionOrderWins(): void
    {
        $this->facts->setStates( 7, array( 'rights/denied', 'rights/cleared' ) );
        $this->handler()->execute( $this->payload() );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testStaleFireIsANoOp(): void
    {
        $repo = new class extends expWorkflowArrayInstanceRepository
        {
            public function compareAndSet( expWorkflowInstance $instance, $toStage, $token, $now = null, $newStatus = '', $keepEntered = false )
            {
                return false;
            }
        };
        $this->insert( $repo );
        $this->facts->setStates( 7, array( 'rights/cleared' ) );
        $result = $this->handler( $repo )->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'check', $repo->loadByUuid( 'u1' )->stage );
    }

    private function objectHandler( &$started, $returnInstance = true ): expWorkflowCheckHandler
    {
        $repo = $this->repo;
        $def = $this->definition();
        return new expWorkflowCheckHandler( $repo, new expWorkflowEngine( $repo, new expWorkflowRecordingStageEffects() ),
            static function () use ( $def ) { return $def; }, 14, $this->facts,
            static function ( $objectId, $state, $userId ) use ( &$started, $returnInstance )
            {
                $started[] = array( $objectId, $state, $userId );
                return $returnInstance ? new expWorkflowInstance() : null;
            } );
    }

    /** Scenario: Legal team clears rights / Several running versions */
    public function testObjectPayloadStartsThenChecksEveryRunningInstance(): void
    {
        $second = new expWorkflowInstance();
        $second->uuid = 'u2';
        $second->objectId = 7;
        $second->version = 2;
        $second->stage = 'check';
        $second->modified = $second->entered = 1000;
        $this->repo->insert( $second );
        $this->facts->setStates( 7, array( 'rights/cleared', 'rights/other' ) );

        $started = array();
        $result = $this->objectHandler( $started )->execute( array( 'object' => 7, 'states' => array( 'rights/cleared', 'rights/other' ), 'user' => 5 ) );

        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array( array( 7, 'rights/cleared', 5 ), array( 7, 'rights/other', 5 ) ), $started, 'in the order given' );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u1' )->stage );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u2' )->stage );
        self::assertSame( 2, $result->data['fired'] );
        self::assertSame( 2, $result->data['started'] );
    }

    /** Scenario: Already running (the starter reports nothing started) */
    public function testNothingStartedIsNotAnError(): void
    {
        $this->facts->setStates( 99, array( 'rights/cleared' ) );
        $started = array();
        $result = $this->objectHandler( $started, false )->execute( array( 'object' => 99, 'states' => array( 'rights/cleared' ), 'user' => 5 ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 0, $result->data['started'] );
    }

    /** The object payload checks an instance in whatever stage it is in now. */
    public function testObjectPayloadIgnoresStageAndEntered(): void
    {
        $this->facts->setStates( 7, array( 'rights/denied' ) );
        $started = array();
        $this->objectHandler( $started )->execute( array( 'object' => 7, 'states' => array( 'rights/denied' ), 'user' => 5 ) );
        self::assertSame( 'back', $this->repo->loadByUuid( 'u1' )->stage );
    }

    /** A stale assignment or late retry: the object no longer holds the state. */
    public function testStaleStateStartsNothing(): void
    {
        $this->facts->setStates( 7, array( 'rights/pending' ) );
        $started = array();
        $result = $this->objectHandler( $started )->execute( array( 'object' => 7, 'states' => array( 'rights/cleared' ), 'user' => 5 ) );
        self::assertSame( array(), $started );
        self::assertSame( 0, $result->data['started'] );
    }

    public function testMalformedStatesAreDropped(): void
    {
        $this->facts->setStates( 7, array( 'nope', 'a/b' ) );
        $started = array();
        $this->objectHandler( $started )->execute( array( 'object' => 7, 'states' => array( 'nope', 5, "a/b\n" ), 'user' => 5 ) );
        self::assertSame( array(), $started );
    }

    public function testAFailingStartRetriesButTheChecksStillRun(): void
    {
        $this->facts->setStates( 7, array( 'rights/cleared' ) );
        $repo = $this->repo;
        $def = $this->definition();
        $handler = new expWorkflowCheckHandler( $repo, new expWorkflowEngine( $repo, new expWorkflowRecordingStageEffects() ),
            static function () use ( $def ) { return $def; }, 14, $this->facts,
            static function () { throw new RuntimeException( 'boom' ); } );
        $result = $handler->execute( array( 'object' => 7, 'states' => array( 'rights/cleared' ), 'user' => 5 ) );
        self::assertSame( expQueueResult::RETRY, $result->outcome );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u1' )->stage );
    }

    private function conditionHandler( array $transitions, $facts ): expWorkflowCheckHandler
    {
        $def = new expWorkflowDefinition( array( 'identifier' => 'cond', 'name' => 'Cond', 'start' => 'check',
            'stages' => array(
                array( 'id' => 'check', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
                array( 'id' => 'back', 'kind' => 'draft' ),
            ),
            'transitions' => $transitions ) );
        return new expWorkflowCheckHandler( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function () use ( $def ) { return $def; }, 14, $facts );
    }

    private function countingFacts(): expWorkflowArrayContentFacts
    {
        return new class extends expWorkflowArrayContentFacts
        {
            public $versionReads = 0;
            public $stateReads = 0;
            public $lastRead = null;

            public function versionFacts( $objectId, $version )
            {
                $this->versionReads++;
                $this->lastRead = array( $objectId, $version );
                return parent::versionFacts( $objectId, $version );
            }

            public function objectStates( $objectId )
            {
                $this->stateReads++;
                return parent::objectStates( $objectId );
            }
        };
    }

    private function altCondition( $attribute = 'image' ): array
    {
        return array( 'all' => array( array( 'test' => 'alt_text', 'attribute' => $attribute ) ) );
    }

    /** Scenario: Author completes the article (handler part) */
    public function testHoldingConditionFiresAsCondition(): void
    {
        $facts = $this->countingFacts();
        $facts->setVersionFacts( 7, 1, array( 'attributes' => array( 'image' => array( 'alt_text' => true ) ), 'related' => array() ) );
        $handler = $this->conditionHandler( array(
            array( 'id' => 'done', 'from' => 'check', 'to' => 'live', 'by' => 'condition', 'when' => $this->altCondition() ),
        ), $facts );
        $result = $handler->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u1' )->stage );
        $history = $this->repo->history( $this->instance->id );
        self::assertSame( 'condition', end( $history )->firedBy );
        self::assertSame( array( 7, 1 ), $facts->lastRead, 'the instance version' );
    }

    /** Scenario: Incomplete save */
    public function testIncompleteConditionStays(): void
    {
        $facts = $this->countingFacts();
        $facts->setVersionFacts( 7, 1, array( 'attributes' => array( 'image' => array( 'alt_text' => false ) ), 'related' => array() ) );
        $handler = $this->conditionHandler( array(
            array( 'id' => 'done', 'from' => 'check', 'to' => 'live', 'by' => 'condition', 'when' => $this->altCondition() ),
        ), $facts );
        $result = $handler->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'check', $this->repo->loadByUuid( 'u1' )->stage );
    }

    /** Scenario: Either of two conditions */
    public function testOnlyTheSecondOfTwoConditionsHolds(): void
    {
        $facts = $this->countingFacts();
        $facts->setVersionFacts( 7, 1, array( 'attributes' => array( 'teaser' => array( 'alt_text' => true ) ), 'related' => array() ) );
        $handler = $this->conditionHandler( array(
            array( 'id' => 'a', 'from' => 'check', 'to' => 'live', 'by' => 'condition', 'when' => $this->altCondition( 'image' ) ),
            array( 'id' => 'b', 'from' => 'check', 'to' => 'live', 'by' => 'condition', 'when' => $this->altCondition( 'teaser' ) ),
        ), $facts );
        $handler->execute( $this->payload() );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u1' )->stage );
        $history = $this->repo->history( $this->instance->id );
        self::assertSame( 'b', end( $history )->transition );
        self::assertSame( 1, $facts->versionReads, 'read once for both transitions' );
    }

    /** Scenario: Already complete on entry (the entry check carries instance, stage, entered) */
    public function testAlreadyCompleteOnEntryFires(): void
    {
        $facts = $this->countingFacts();
        $facts->setVersionFacts( 7, 1, array( 'attributes' => array( 'image' => array( 'alt_text' => true ) ), 'related' => array() ) );
        $handler = $this->conditionHandler( array(
            array( 'id' => 'done', 'from' => 'check', 'to' => 'live', 'by' => 'condition', 'when' => $this->altCondition() ),
        ), $facts );
        $result = $handler->execute( array( 'instance' => 'u1', 'stage' => 'check', 'entered' => 1000 ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertTrue( $result->data['fired'] );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testStateAndConditionKeepDefinitionOrder(): void
    {
        $facts = $this->countingFacts();
        $facts->setStates( 7, array( 'rights/cleared' ) );
        $facts->setVersionFacts( 7, 1, array( 'attributes' => array( 'image' => array( 'alt_text' => true ) ), 'related' => array() ) );
        $conditionFirst = array(
            array( 'id' => 'c', 'from' => 'check', 'to' => 'back', 'by' => 'condition', 'when' => $this->altCondition() ),
            array( 'id' => 's', 'from' => 'check', 'to' => 'live', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ),
        );
        $this->conditionHandler( $conditionFirst, $facts )->execute( $this->payload() );
        self::assertSame( 'back', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testStateFirstWinsOverCondition(): void
    {
        $facts = $this->countingFacts();
        $facts->setStates( 7, array( 'rights/cleared' ) );
        $facts->setVersionFacts( 7, 1, array( 'attributes' => array( 'image' => array( 'alt_text' => true ) ), 'related' => array() ) );
        $stateFirst = array(
            array( 'id' => 's', 'from' => 'check', 'to' => 'live', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ),
            array( 'id' => 'c', 'from' => 'check', 'to' => 'back', 'by' => 'condition', 'when' => $this->altCondition() ),
        );
        $this->conditionHandler( $stateFirst, $facts )->execute( $this->payload() );
        self::assertSame( 'live', $this->repo->loadByUuid( 'u1' )->stage );
        self::assertSame( 0, $facts->versionReads, 'no version read when a state already won' );
    }

    public function testFactsAreReadOnlyWhenNeeded(): void
    {
        $facts = $this->countingFacts();
        $this->conditionHandler( array(
            array( 'id' => 'c', 'from' => 'check', 'to' => 'live', 'by' => 'condition', 'when' => $this->altCondition() ),
        ), $facts )->execute( $this->payload() );
        self::assertSame( 0, $facts->stateReads, 'no state transition examined' );
        self::assertSame( 1, $facts->versionReads );

        $facts = $this->countingFacts();
        $def = $this->definition();
        $handler = new expWorkflowCheckHandler( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function () use ( $def ) { return $def; }, 14, $facts );
        $handler->execute( $this->payload() );
        self::assertSame( 0, $facts->versionReads, 'no condition transition examined' );
        self::assertSame( 1, $facts->stateReads );
    }

    public function testUnsupportedPayload(): void
    {
        $result = $this->handler()->execute( array( 'something' => 7 ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
    }
}
