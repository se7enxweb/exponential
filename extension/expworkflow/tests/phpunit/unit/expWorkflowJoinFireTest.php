<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';

/** The join trigger of the engine, `childFinished()` and the job type `expworkflow.join`. D:add-workflow-translation-join/5 */
class expWorkflowJoinFireTest extends TestCase
{
    private $repo;
    private $fx;
    private $engine;
    private $definition;
    private $parent;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->fx = new expWorkflowRecordingStageEffects();
        $this->engine = new expWorkflowEngine( $this->repo, $this->fx );
        $this->definition = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'translations', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
                array( 'id' => 'back', 'kind' => 'draft' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'translations', 'by' => 'person' ),
                array( 'id' => 'publish', 'from' => 'draft', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'joined', 'from' => 'translations', 'to' => 'live', 'by' => 'join', 'languages' => array( 'eng-GB', 'fre-FR' ) ),
                array( 'id' => 'manual', 'from' => 'translations', 'to' => 'back', 'by' => 'person' ),
            ),
        ) );
        $p = new expWorkflowInstance();
        $p->uuid = 'parent';
        $p->objectId = 7;
        $p->version = 1;
        $p->language = 'ger-DE';
        $p->stage = 'translations';
        $p->modified = 1000;
        $p->entered = 1000;
        $this->parent = $this->repo->insert( $p );
    }

    private function child( string $language, int $version, string $stage = 'draft', string $status = 'running', int $entered = 1000 ): expWorkflowInstance
    {
        $c = new expWorkflowInstance();
        $c->uuid = 'c-' . $language . '-' . $version;
        $c->objectId = 7;
        $c->version = $version;
        $c->language = $language;
        $c->stage = $stage;
        $c->status = $status;
        $c->modified = 1000;
        $c->entered = 1000;
        $c->parentId = $this->parent->id;
        $c->parentEntered = $entered;
        return $this->repo->insert( $c );
    }

    private function finish( expWorkflowInstance $child ): void
    {
        $result = $this->engine->fire( $child, $this->definition, 'publish', 'person', array( 'gate' => true, 'userId' => 3 ) );
        self::assertTrue( $result->ok );
    }

    private function fireJoin( array $options = array() ): expWorkflowFireResult
    {
        $parent = $this->repo->load( $this->parent->id );
        return $this->engine->fire( $parent, $this->definition, 'joined', 'join', $options + array( 'joinEntered' => $parent->entered ) );
    }

    private function handler( ?expWorkflowEngine $engine = null ): expWorkflowJoinHandler
    {
        $definition = $this->definition;
        return new expWorkflowJoinHandler( $this->repo, $engine ?? $this->engine, static function () use ( $definition ) { return $definition; } );
    }

    private function payload( ?int $entered = null ): array
    {
        return array( 'parent' => $this->parent->id, 'entered' => $entered ?? 1000 );
    }

    public function testEngineRefusesAnIncompleteRound(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        $result = $this->fireJoin();
        self::assertFalse( $result->ok );
        self::assertSame( 'source', $result->reason );
        self::assertSame( 'translations', $this->repo->load( $this->parent->id )->stage );
    }

    public function testLastLanguageFinishedFiresTheParentByJoin(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        $this->finish( $this->child( 'fre-FR', 3 ) );
        self::assertTrue( $this->fireJoin()->ok );
        self::assertSame( 'live', $this->repo->load( $this->parent->id )->stage );
        $history = $this->repo->history( $this->parent->id );
        self::assertSame( 'join', end( $history )->firedBy );
    }

    public function testEngineRefusesAnOldEntry(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        $this->finish( $this->child( 'fre-FR', 3 ) );
        $result = $this->fireJoin( array( 'joinEntered' => 999 ) );
        self::assertSame( 'source', $result->reason );
        $result = $this->engine->fire( $this->repo->load( $this->parent->id ), $this->definition, 'joined', 'join' );
        self::assertSame( 'source', $result->reason );
        self::assertSame( 'translations', $this->repo->load( $this->parent->id )->stage );
    }

    public function testACancelledChildDoesNotCount(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        $fr = $this->child( 'fre-FR', 3 );
        $this->engine->cancel( $fr, $this->definition, 3, '' );
        self::assertSame( 'source', $this->fireJoin()->reason );
        $this->finish( $this->child( 'fre-FR', 4 ) );
        self::assertTrue( $this->fireJoin()->ok );
    }

    public function testChildrenOfSelectsByEntry(): void
    {
        $a = $this->child( 'eng-GB', 2 );
        $this->child( 'fre-FR', 3, 'draft', 'running', 500 );
        $ids = array_map( static function ( $c ) { return $c->id; }, $this->repo->childrenOf( $this->parent->id, 1000 ) );
        self::assertSame( array( $a->id ), $ids );
        self::assertSame( array(), $this->repo->childrenOf( $this->parent->id, 42 ) );
    }

    public function testChildFinishedOnlyForAFinishedChildWithAParent(): void
    {
        $child = $this->child( 'eng-GB', 2 );
        $this->finish( $child );
        self::assertContains( 'childFinished:' . $child->id, $this->fx->calls );

        $fx = new expWorkflowRecordingStageEffects();
        $engine = new expWorkflowEngine( $this->repo, $fx );
        $solo = new expWorkflowInstance();
        $solo->uuid = 'solo';
        $solo->objectId = 8;
        $solo->version = 1;
        $solo->stage = 'draft';
        $solo->modified = 1000;
        $solo->entered = 1000;
        $solo = $this->repo->insert( $solo );
        self::assertTrue( $engine->fire( $solo, $this->definition, 'publish', 'person', array( 'gate' => true ) )->ok );
        // a child that only moves on (does not finish) reports nothing
        $c2 = $this->child( 'fre-FR', 3 );
        self::assertTrue( $engine->fire( $c2, $this->definition, 'submit', 'person', array( 'gate' => true ) )->ok );
        foreach ( $fx->calls as $call )
            self::assertStringStartsNotWith( 'childFinished', $call );
    }

    public function testHandlerFiresWhenComplete(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        self::assertSame( expQueueResult::DONE, $this->handler()->execute( $this->payload() )->outcome );
        self::assertSame( 'translations', $this->repo->load( $this->parent->id )->stage );
        $this->finish( $this->child( 'fre-FR', 3 ) );
        self::assertSame( expQueueResult::DONE, $this->handler()->execute( $this->payload() )->outcome );
        self::assertSame( 'live', $this->repo->load( $this->parent->id )->stage );
    }

    public function testHandlerEndsOnARoundLeftByHand(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        $this->finish( $this->child( 'fre-FR', 3 ) );
        $moved = $this->engine->fire( $this->repo->load( $this->parent->id ), $this->definition, 'manual', 'person', array( 'gate' => true ) );
        self::assertTrue( $moved->ok );
        $result = $this->handler()->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'round ended', $result->message );
        self::assertSame( 'back', $this->repo->load( $this->parent->id )->stage );
    }

    public function testHandlerEndsOnAFinishedAndAMissingParent(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        $this->finish( $this->child( 'fre-FR', 3 ) );
        self::assertTrue( $this->fireJoin()->ok );
        self::assertSame( 'round ended', $this->handler()->execute( $this->payload() )->message );
        self::assertSame( 'round ended', $this->handler()->execute( array( 'parent' => 999, 'entered' => 1000 ) )->message );
    }

    public function testHandlerRetriesStaleThenGivesUp(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        $this->finish( $this->child( 'fre-FR', 3 ) );
        $stale = new class( $this->repo, $this->fx ) extends expWorkflowEngine
        {
            public $fires = 0;
            public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, $by, array $options = array() )
            {
                $this->fires++;
                return new expWorkflowFireResult( false, 'stale', $instance );
            }
        };
        $result = $this->handler( $stale )->execute( $this->payload() );
        self::assertSame( expQueueResult::RETRY, $result->outcome );
        self::assertSame( 'stale', $result->errorClass );
        self::assertSame( 3, $stale->fires );
    }

    public function testHandlerEndsWhenTheRoundIsIncomplete(): void
    {
        $this->finish( $this->child( 'eng-GB', 2 ) );
        $result = $this->handler()->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'translations', $this->repo->load( $this->parent->id )->stage );
    }
}
