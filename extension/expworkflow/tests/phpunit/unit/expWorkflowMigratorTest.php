<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowMigratorTest extends TestCase
{
    private $repo;
    private $source;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->source = new expWorkflowArrayMigrationSource( $this->repo );
        $this->source->addDefinition( 1, 'review', 1, array( 'draft', 'check', 'done' ) );
        $this->source->addDefinition( 2, 'review', 2, array( 'draft', 'done' ) );
        $this->source->addDefinition( 3, 'other', 1, array( 'draft' ) );
    }

    private function add( $definitionId, $stage, $objectId = 1, $status = 'running' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->definitionId = $definitionId;
        $i->objectId = $objectId;
        $i->version = 1;
        $i->stage = $stage;
        $i->modified = 1000;
        $i->entered = 1000;
        $stored = $this->repo->insert( $i );
        if ( $status !== 'running' )
            $this->repo->setStatus( $stored, $status );
        return $stored;
    }

    private function migrator(): expWorkflowMigrator
    {
        return new expWorkflowMigrator( $this->repo, $this->source );
    }

    public function testRemovedStageIsRefusedAndTheOthersMove(): void
    {
        $keep = $this->add( 1, 'draft', 1 );
        $gone = $this->add( 1, 'check', 2 );
        $r = $this->migrator()->move( 'review', 2, 9, false, 5000 );
        self::assertSame( array( $keep->id ), $r['moved'] );
        self::assertSame( array( array( 'id' => $gone->id, 'stage' => 'check', 'reason' => 'stage_removed' ) ), $r['refused'] );
        self::assertFalse( $r['dryRun'] );
        self::assertSame( 2, $this->repo->load( $keep->id )->definitionId );
        self::assertSame( 1, $this->repo->load( $gone->id )->definitionId );
        $h = $this->repo->history( $keep->id );
        self::assertCount( 1, $h );
        self::assertSame( 'migration', $h[0]->firedBy );
        self::assertSame( 9, $h[0]->userId );
        self::assertSame( 'draft', $h[0]->fromStage );
        self::assertSame( 'draft', $h[0]->toStage );
        self::assertSame( 'v1→v2', $h[0]->note );
        self::assertSame( 5000, $h[0]->created );
        self::assertSame( array(), $this->repo->history( $gone->id ) );
    }

    public function testDryRunChangesNothing(): void
    {
        $keep = $this->add( 1, 'draft', 1 );
        $this->add( 1, 'check', 2 );
        $r = $this->migrator()->move( 'review', 2, 9, true );
        self::assertTrue( $r['dryRun'] );
        self::assertSame( array( $keep->id ), $r['moved'] );
        self::assertSame( 'stage_removed', $r['refused'][0]['reason'] );
        self::assertSame( 1, $this->repo->load( $keep->id )->definitionId );
        self::assertSame( 1000, $this->repo->load( $keep->id )->modified );
        self::assertSame( array(), $this->repo->history( $keep->id ) );
    }

    public function testConcurrentFireReportsStale(): void
    {
        $a = $this->add( 1, 'draft', 1 );
        $repo = $this->repo;
        // a source that lets another writer fire right after the migrator has read the instances
        $source = new class( $repo ) extends expWorkflowArrayMigrationSource {
            public function runningInstances( $identifier )
            {
                $seen = parent::runningInstances( $identifier );
                $other = $this->repository->load( $seen[0]->id );
                $this->repository->compareAndSet( $other, 'draft', str_repeat( 'f', 32 ), 3000 );
                return $seen;
            }
        };
        $source->addDefinition( 1, 'review', 1, array( 'draft', 'check', 'done' ) );
        $source->addDefinition( 2, 'review', 2, array( 'draft', 'done' ) );
        $r = ( new expWorkflowMigrator( $repo, $source ) )->move( 'review', 2, 9, false, 5000 );
        self::assertSame( array(), $r['moved'] );
        self::assertSame( array( array( 'id' => $a->id, 'stage' => 'draft', 'reason' => 'stale' ) ), $r['refused'] );
        self::assertSame( 1, $repo->load( $a->id )->definitionId );
        self::assertSame( array(), $repo->history( $a->id ) );
    }

    public function testTargetDeletedAfterTheReadIsRefusedAndMovesNothing(): void
    {
        $a = $this->add( 1, 'draft', 1 );
        $b = $this->add( 1, 'done', 2 );
        $repo = $this->repo;
        // a source whose target version is deleted right after the migrator has read the instances
        $source = new class( $repo ) extends expWorkflowArrayMigrationSource {
            public function runningInstances( $identifier )
            {
                $seen = parent::runningInstances( $identifier );
                $this->removeDefinition( 2 );
                return $seen;
            }
        };
        $source->addDefinition( 1, 'review', 1, array( 'draft', 'check', 'done' ) );
        $source->addDefinition( 2, 'review', 2, array( 'draft', 'done' ) );
        $r = ( new expWorkflowMigrator( $repo, $source ) )->move( 'review', 2, 9, false, 5000 );
        self::assertSame( array(), $r['moved'] );
        self::assertSame( array(
            array( 'id' => $a->id, 'stage' => 'draft', 'reason' => 'definition_gone' ),
            array( 'id' => $b->id, 'stage' => 'done', 'reason' => 'definition_gone' ),
        ), $r['refused'] );
        self::assertSame( 1, $repo->load( $a->id )->definitionId );
        self::assertSame( 1000, $repo->load( $a->id )->modified );
        self::assertSame( array(), $repo->history( $a->id ) );
    }

    public function testEachMoveRunsInATransactionThatLocksTheTarget(): void
    {
        $this->add( 1, 'draft', 1 );
        $log = new ArrayObject();
        $repo = new class( $log ) extends expWorkflowArrayInstanceRepository {
            public $log;
            public function __construct( $log ) { $this->log = $log; }
            public function transaction( callable $work ) { $this->log[] = 'begin'; $r = $work(); $this->log[] = 'commit'; return $r; }
            public function compareAndSet( expWorkflowInstance $instance, $toStage, $token, $now = null, $newStatus = '', $keepEntered = false ) { $this->log[] = 'cas'; return parent::compareAndSet( $instance, $toStage, $token, $now, $newStatus, $keepEntered ); }
        };
        $source = new class( $repo ) extends expWorkflowArrayMigrationSource {
            public function lockDefinition( $definitionId ) { $this->repository->log[] = 'lock ' . $definitionId; return parent::lockDefinition( $definitionId ); }
        };
        $source->addDefinition( 1, 'review', 1, array( 'draft' ) );
        $source->addDefinition( 2, 'review', 2, array( 'draft' ) );
        $i = new expWorkflowInstance();
        $i->uuid = 'u-x';
        $i->definitionId = 1;
        $i->objectId = 1;
        $i->version = 1;
        $i->stage = 'draft';
        $i->modified = 1000;
        $i->entered = 1000;
        $repo->insert( $i );
        $r = ( new expWorkflowMigrator( $repo, $source ) )->move( 'review', 2, 9, false, 5000 );
        self::assertCount( 1, $r['moved'] );
        self::assertSame( array( 'begin', 'lock 2', 'cas', 'commit' ), $log->getArrayCopy() );
    }

    public function testInstancesOnTargetVersionOtherWorkflowsAndFinishedAreIgnored(): void
    {
        $onTarget = $this->add( 2, 'draft', 1 );
        $other = $this->add( 3, 'draft', 2 );
        $finished = $this->add( 1, 'draft', 3, 'finished' );
        $r = $this->migrator()->move( 'review', 2, 9, false, 5000 );
        self::assertSame( array(), $r['moved'] );
        self::assertSame( array(), $r['refused'] );
        self::assertSame( 1000, $this->repo->load( $onTarget->id )->modified );
        self::assertSame( 3, $this->repo->load( $other->id )->definitionId );
        self::assertSame( 1, $this->repo->load( $finished->id )->definitionId );
    }

    public function testUnknownTargetVersionThrows(): void
    {
        $this->expectException( InvalidArgumentException::class );
        $this->migrator()->move( 'review', 7, 9 );
    }

    public function testMigrationKeepsEnteredAndDriftState(): void
    {
        $a = $this->add( 1, 'draft', 1 );
        $a->driftState = 'drifted';
        $this->repo->save( $a );
        $b = $this->add( 1, 'draft', 2 );
        $b->entered = 2000;
        $this->repo->save( $b );
        $this->migrator()->move( 'review', 2, 9, false, 5000 );
        $stored = $this->repo->load( $a->id );
        self::assertSame( 1000, $stored->entered );
        self::assertSame( 'drifted', $stored->driftState );
        self::assertGreaterThan( 1000, $stored->modified );
        // the instance entered last is still the one runningForObject reports
        $x = $this->add( 1, 'draft', 5 );
        $y = new expWorkflowInstance();
        $y->uuid = 'u-y';
        $y->definitionId = 3;
        $y->objectId = 5;
        $y->version = 2; // same object and version as $x would be cancelled
        $y->stage = 'draft';
        $y->modified = 1000;
        $y->entered = 1000;
        $y = $this->repo->insert( $y );
        $this->repo->compareAndSet( $y, 'draft', str_repeat( 'a', 32 ), 1500 );
        $this->migrator()->move( 'review', 2, 9, false, 9000 );
        self::assertSame( $y->id, $this->repo->runningForObject( 5 )->id );
        self::assertSame( 1000, $this->repo->load( $x->id )->entered );
    }

    public function testDowngradeTargetIsIgnored(): void
    {
        $i = $this->add( 2, 'draft', 1 );
        $r = $this->migrator()->move( 'review', 1, 9, false, 5000 );
        self::assertSame( array(), $r['moved'] );
        self::assertSame( array(), $r['refused'] );
        self::assertSame( 2, $this->repo->load( $i->id )->definitionId );
    }

    public function testUnknownDefinitionIsRefused(): void
    {
        $i = $this->add( 99, 'draft', 1 );
        $this->source->addDefinition( 99, 'review', 0, array() );
        $r = $this->migrator()->move( 'review', 2, 9, false, 5000 );
        self::assertSame( array( array( 'id' => $i->id, 'stage' => 'draft', 'reason' => 'unknown_definition' ) ), $r['refused'] );
    }

    public function testRunningForDefinitionsWithNoIdsIsEmpty(): void
    {
        $this->add( 1, 'draft', 1 );
        self::assertSame( array(), $this->repo->runningForDefinitions( array() ) );
    }

    public function testPrepareRunsForTheTargetVersionBeforeAMoveButNotOnDryRun(): void
    {
        $this->add( 1, 'draft', 1 );
        $calls = array();
        $m = new expWorkflowMigrator( $this->repo, $this->source, static function ( $identifier, $version ) use ( &$calls ) { $calls[] = $identifier . '@' . $version; } );
        $m->move( 'review', 2, 9, true, 5000 );
        self::assertSame( array(), $calls );
        $m->move( 'review', 2, 9, false, 5000 );
        self::assertSame( array( 'review@2' ), $calls );
    }

    public function testPrepareFailureMovesNothing(): void
    {
        $i = $this->add( 1, 'draft', 1 );
        $m = new expWorkflowMigrator( $this->repo, $this->source, static function () { throw new RuntimeException( 'group' ); } );
        try { $m->move( 'review', 2, 9, false, 5000 ); self::fail(); } catch ( RuntimeException $e ) {}
        self::assertSame( 1, $this->repo->load( $i->id )->definitionId );
        self::assertSame( array(), $this->repo->history( $i->id ) );
    }
}
