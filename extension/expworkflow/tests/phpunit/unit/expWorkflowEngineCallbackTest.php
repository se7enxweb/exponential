<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Firing a callback transition: entered check, single-use claim, history. D:add-workflow-inbound-callbacks/7
 */

use PHPUnit\Framework\TestCase;

class expWorkflowEngineCallbackTest extends TestCase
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
                array( 'id' => 'agency', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'delivered', 'from' => 'agency', 'to' => 'live', 'by' => 'callback', 'hook' => 'agency', 'expires' => 'P7D' ),
                array( 'id' => 'progress', 'from' => 'agency', 'to' => 'agency', 'by' => 'callback', 'hook' => 'agency' ),
                array( 'id' => 'withdraw', 'from' => 'agency', 'to' => 'draft', 'by' => 'person' ),
            ),
        ) );
    }

    private function make( $stage = 'agency' ): expWorkflowInstance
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

    private function viaCallback( $entered = 1000, array $extra = array() ): array
    {
        return $extra + array( 'callbackEntered' => $entered, 'requestId' => 'req-0001', 'comment' => 'Delivered by the agency',
            'hook' => 'agency', 'now' => 2000 );
    }

    /** Scenario: Agency delivers (engine part). */
    public function testCallbackFiresAndRecordsTheHistory(): void
    {
        $i = $this->make();
        $r = $this->engine->fire( $i, $this->def, 'delivered', 'callback', $this->viaCallback() );
        self::assertTrue( $r->ok, (string) $r->reason );
        self::assertSame( 'live', $this->repo->load( $i->id )->stage );
        $history = $this->repo->history( $i->id );
        self::assertCount( 1, $history );
        $e = $history[0];
        self::assertSame( array( 'callback', 0, 'Delivered by the agency', 'req-0001', 'delivered', 'agency', 'live' ),
            array( $e->firedBy, (int) $e->userId, $e->note, $e->jobUuid, $e->transition, $e->fromStage, $e->toStage ) );
        // Actions of the stage entered run as the system user: the planner sees a non-person trigger.
        self::assertSame( 'callback', $this->fx->contexts[0]['by'] );
        self::assertSame( 0, $this->fx->contexts[0]['userId'] );
        self::assertFalse( $this->repo->claimCallback( $i->id, 'delivered', 1000, 'req-0002', 2001 ), 'the fire claimed the row' );
    }

    /** Scenario: Same request again. A token minted for the stage entry left fires nothing. */
    public function testSecondFireWithTheSameEnteredIsRefused(): void
    {
        $i = $this->make();
        self::assertTrue( $this->engine->fire( $i, $this->def, 'progress', 'callback', $this->viaCallback() )->ok );
        $again = $this->repo->load( $i->id );
        $r = $this->engine->fire( $again, $this->def, 'progress', 'callback', $this->viaCallback() );
        self::assertFalse( $r->ok );
        self::assertSame( 'source', $r->reason, 'the self-loop entered the stage again at 2000' );
        self::assertCount( 1, $this->repo->history( $i->id ) );
    }

    /** A self-loop re-entered in the same second keeps `entered`: the claim refuses the second fire as stale. */
    public function testSelfLoopInTheSameSecondIsRefusedByTheClaim(): void
    {
        $i = $this->make();
        self::assertTrue( $this->engine->fire( $i, $this->def, 'progress', 'callback', $this->viaCallback( 1000, array( 'now' => 1000 ) ) )->ok );
        $again = $this->repo->load( $i->id );
        self::assertSame( 1000, (int) $again->entered );
        $calls = count( $this->fx->calls );
        $seen = (int) $again->modified;
        $r = $this->engine->fire( $again, $this->def, 'progress', 'callback', $this->viaCallback( 1000, array( 'now' => 1000, 'requestId' => 'req-0002' ) ) );
        self::assertFalse( $r->ok );
        self::assertSame( 'stale', $r->reason );
        self::assertCount( 1, $this->repo->history( $i->id ), 'the move was rolled back' );
        self::assertSame( $seen, (int) $this->repo->load( $i->id )->modified );
        self::assertSame( $seen, (int) $again->modified, 'the caller object is put back' );
        self::assertSame( $calls, count( $this->fx->calls ), 'no effects for a refused claim' );
    }

    public function testAnotherEnteredIsRefusedAsSource(): void
    {
        $i = $this->make();
        $r = $this->engine->fire( $i, $this->def, 'delivered', 'callback', $this->viaCallback( 999 ) );
        self::assertFalse( $r->ok );
        self::assertSame( 'source', $r->reason );
        self::assertSame( 'agency', $this->repo->load( $i->id )->stage );
        self::assertTrue( $this->repo->claimCallback( $i->id, 'delivered', 1000, 'req-0003', 2001 ), 'a refusal claims nothing' );
    }

    public function testMissingEnteredIsRefusedAsSource(): void
    {
        $i = $this->make();
        $options = $this->viaCallback();
        unset( $options['callbackEntered'] );
        $r = $this->engine->fire( $i, $this->def, 'delivered', 'callback', $options );
        self::assertSame( 'source', $r->reason );
    }

    /** A callback transition never fires as a person, and a person transition never as a callback. */
    public function testTriggerMustMatch(): void
    {
        $i = $this->make();
        $r = $this->engine->fire( $i, $this->def, 'delivered', 'person', array( 'userId' => 9, 'access' => array( 'accessWord' => 'yes' ),
            'callbackEntered' => 1000, 'requestId' => 'req-0001', 'now' => 2000 ) );
        self::assertFalse( $r->ok );
        self::assertSame( 'source', $r->reason );
        $r = $this->engine->fire( $i, $this->def, 'withdraw', 'callback', $this->viaCallback() );
        self::assertSame( 'source', $r->reason );
        self::assertSame( array(), $this->repo->history( $i->id ) );
    }

    /** Scenario: Two requests at the same time. Only one of two fires from the same loaded state moves. */
    public function testTwoConcurrentRequestsMoveOnce(): void
    {
        $i = $this->make();
        $first = $this->repo->load( $i->id );
        $second = $this->repo->load( $i->id );
        self::assertTrue( $this->engine->fire( $first, $this->def, 'delivered', 'callback', $this->viaCallback() )->ok );
        $r = $this->engine->fire( $second, $this->def, 'delivered', 'callback', $this->viaCallback( 1000, array( 'requestId' => 'req-0002' ) ) );
        self::assertFalse( $r->ok );
        self::assertSame( 'stale', $r->reason );
        self::assertCount( 1, $this->repo->history( $i->id ) );
        self::assertSame( 'req-0001', $this->repo->history( $i->id )[0]->jobUuid );
    }

    /** A claim that loses inside the transaction rolls the move back. */
    public function testLostClaimRollsTheMoveBack(): void
    {
        $repo = new class extends expWorkflowArrayInstanceRepository {
            public function claimCallback( $instanceId, $transition, $entered, $requestId, $now ) { return false; }
        };
        $engine = new expWorkflowEngine( $repo, $this->fx );
        $this->repo = $repo;
        $i = $this->make();
        $r = $engine->fire( $i, $this->def, 'delivered', 'callback', $this->viaCallback() );
        self::assertSame( 'stale', $r->reason );
        self::assertSame( 'agency', $repo->load( $i->id )->stage );
        self::assertSame( 1000, (int) $repo->load( $i->id )->modified );
        self::assertSame( 'agency', $i->stage, 'the caller object is put back' );
        self::assertSame( array(), $repo->history( $i->id ) );
    }

    public function testArrayRepositoryClaimsOncePerInstanceTransitionAndEntered(): void
    {
        self::assertTrue( $this->repo->claimCallback( 1, 'delivered', 1000, 'req-0001', 2000 ) );
        self::assertFalse( $this->repo->claimCallback( 1, 'delivered', 1000, 'req-0002', 2001 ) );
        self::assertTrue( $this->repo->claimCallback( 1, 'progress', 1000, 'req-0001', 2000 ) );
        self::assertTrue( $this->repo->claimCallback( 1, 'delivered', 1001, 'req-0001', 2000 ) );
        self::assertTrue( $this->repo->claimCallback( 2, 'delivered', 1000, 'req-0001', 2000 ) );
    }

    public function testArrayRepositoryTransactionRollsTheClaimBack(): void
    {
        try
        {
            $this->repo->transaction( function () {
                self::assertTrue( $this->repo->claimCallback( 1, 'delivered', 1000, 'req-0001', 2000 ) );
                throw new RuntimeException( 'move failed' );
            } );
            self::fail( 'expected the exception' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'move failed', $e->getMessage() );
        }
        self::assertTrue( $this->repo->claimCallback( 1, 'delivered', 1000, 'req-0002', 2001 ) );
    }
}
