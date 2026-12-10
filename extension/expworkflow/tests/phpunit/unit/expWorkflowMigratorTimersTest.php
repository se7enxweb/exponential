<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** Migration reschedules the stage's timers and refuses a running job without both outcomes. D:fix-workflow-runtime-robustness/2 */
class expWorkflowMigratorTimersTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowArrayMigrationSource */
    private $source;
    /** @var expWorkflowRecordingStageEffects */
    private $fx;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->source = new expWorkflowArrayMigrationSource( $this->repo );
        $this->fx = new class extends expWorkflowRecordingStageEffects {
            public $definitions = array();
            public function cancelTimers( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
            {
                parent::cancelTimers( $instance, $definition, $stage );
                $this->definitions[] = 'cancel:' . $definition->name();
            }
            public function scheduleTimers( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
            {
                parent::scheduleTimers( $instance, $definition, $stage );
                $this->definitions[] = 'schedule:' . $definition->name();
            }
        };
        $this->source->addDefinition( 1, 'review', 1, array( 'review', 'translate', 'done' ), $this->definition( 'v1', true ) );
        $this->source->addDefinition( 2, 'review', 2, array( 'review', 'translate', 'done' ), $this->definition( 'v2', false ) );
    }

    /** v1: reminder timer in review, translate has done and failed; v2: escalation instead, failed path removed. */
    private function definition( $name, $v1 ): expWorkflowDefinition
    {
        $transitions = array(
            array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person' ),
            $v1 ? array( 'id' => 'remind', 'from' => 'review', 'to' => 'review', 'by' => 'timer', 'at' => array( 'after' => 'P3D' ) )
                : array( 'id' => 'escalate', 'from' => 'review', 'to' => 'done', 'by' => 'timer', 'at' => array( 'after' => 'P5D' ) ),
            array( 'id' => 'translated', 'from' => 'translate', 'to' => 'review', 'by' => 'job', 'on' => 'done' ),
        );
        if ( $v1 )
            $transitions[] = array( 'id' => 'translate_failed', 'from' => 'translate', 'to' => 'review', 'by' => 'job', 'on' => 'failed' );
        return new expWorkflowDefinition( array( 'identifier' => 'review', 'name' => $name, 'start' => 'review',
            'stages' => array( array( 'id' => 'review', 'kind' => 'waiting' ), array( 'id' => 'translate', 'kind' => 'waiting' ),
                               array( 'id' => 'done', 'kind' => 'published' ) ),
            'transitions' => $transitions ) );
    }

    private function add( $stage, $waitJob = '' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->definitionId = 1;
        $i->objectId = 1;
        $i->version = 1;
        $i->stage = $stage;
        $i->waitJob = $waitJob;
        $i->modified = 1000;
        $i->entered = 1000;
        return $this->repo->insert( $i );
    }

    private function migrator(): expWorkflowMigrator
    {
        return new expWorkflowMigrator( $this->repo, $this->source, null, $this->fx );
    }

    /** Scenario: Timer added in the new version; Scenario: Timer removed in the new version. */
    public function testAMovedInstanceGetsTheTimersOfTheNewVersion(): void
    {
        $i = $this->add( 'review' );
        $r = $this->migrator()->move( 'review', 2, 9, false, 5000 );
        self::assertSame( array( $i->id ), $r['moved'] );
        self::assertSame( array( 'cancel:v1', 'schedule:v2' ), $this->fx->definitions );
        self::assertSame( array( 'cancelTimers:review', 'scheduleTimers:review' ), $this->fx->calls );
        self::assertSame( 1000, $this->repo->load( $i->id )->entered );
    }

    public function testAWaitJobSurvivesTheReschedule(): void
    {
        $this->source->addDefinition( 3, 'review', 3, array( 'review', 'translate', 'done' ), $this->definition( 'v3', true ) );
        $i = $this->add( 'translate', 'job-1' );
        $r = $this->migrator()->move( 'review', 3, 9, false, 5000 );
        self::assertSame( array( $i->id ), $r['moved'] );
        self::assertSame( 'job-1', $this->repo->load( $i->id )->waitJob );
    }

    /** Scenario: Job outcome removed in the new version. */
    public function testAWaitingJobWithoutBothOutcomesInTheNewVersionIsRefused(): void
    {
        $i = $this->add( 'translate', 'job-1' );
        foreach ( array( true, false ) as $dryRun )
        {
            $r = $this->migrator()->move( 'review', 2, 9, $dryRun, 5000 );
            self::assertSame( array(), $r['moved'] );
            self::assertSame( array( array( 'id' => $i->id, 'stage' => 'translate', 'reason' => 'stage_incompatible' ) ), $r['refused'] );
        }
        self::assertSame( 1, $this->repo->load( $i->id )->definitionId );
        self::assertSame( array(), $this->fx->calls );
    }

    public function testWithoutEffectsTheMigratorBehavesAsBefore(): void
    {
        $i = $this->add( 'review' );
        $r = ( new expWorkflowMigrator( $this->repo, $this->source ) )->move( 'review', 2, 9, false, 5000 );
        self::assertSame( array( $i->id ), $r['moved'] );
        self::assertSame( array(), $this->fx->calls );
    }
}
