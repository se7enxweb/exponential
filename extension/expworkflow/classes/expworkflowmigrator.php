<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Moves running instances to a newer version of their workflow definition. An instance whose stage exists in the
 * target version is re-pinned and gets a `migration` history entry; the others stay and are reported with their stage.
 * Each move is the compare-and-set of the engine, so a concurrent fire wins and the move reports `stale`; it runs in one
 * transaction with the target row locked, so a target draft deleted meanwhile is reported `definition_gone`.
 * D:add-workflow-runtime/10
 */
class expWorkflowMigrator
{
    /** @var expWorkflowInstanceRepository */
    protected $repository;

    /** @var expWorkflowMigrationSource */
    protected $source;

    /** @var callable|null */
    protected $prepare;

    /** @var expWorkflowStageEffects|null */
    protected $effects;

    /**
     * @param callable|null $prepare callable( identifier, toVersion ) run before the first write of a real move: the
     *                               state group of the target version. D:add-workflow-runtime/4
     */
    /**
     * @param expWorkflowStageEffects|null $effects with them, a move replaces the stage's timers and refuses a waiting job
     *                                              without both outcomes in the target. D:fix-workflow-runtime-robustness/2
     */
    public function __construct( expWorkflowInstanceRepository $repository, expWorkflowMigrationSource $source, $prepare = null,
                                 ?expWorkflowStageEffects $effects = null )
    {
        $this->repository = $repository;
        $this->source = $source;
        $this->prepare = $prepare;
        $this->effects = $effects;
    }

    /**
     * @param int|null $now the time to use, null for time()
     * @return array( 'moved' => int[] instance ids, 'refused' => array( array( 'id', 'stage', 'reason' ) ), 'dryRun' => bool )
     * @throws InvalidArgumentException when the target version does not exist
     */
    public function move( $identifier, $toVersion, $userID, $dryRun = false, $now = null )
    {
        $toVersion = (int) $toVersion;
        $targetId = $this->source->definitionId( $identifier, $toVersion );
        if ( $targetId === null )
            throw new InvalidArgumentException( "Workflow '$identifier' has no version $toVersion" );
        $stages = $this->source->stageIds( $identifier, $toVersion );
        $target = $this->effects !== null ? $this->source->definitionById( $targetId ) : null;
        $now = $now === null ? time() : (int) $now;

        if ( !$dryRun && $this->prepare !== null )
            call_user_func( $this->prepare, $identifier, $toVersion );

        $result = array( 'moved' => array(), 'refused' => array(), 'dryRun' => (bool) $dryRun );
        foreach ( $this->source->runningInstances( $identifier ) as $instance )
        {
            $from = $this->source->definitionVersion( $instance->definitionId );
            if ( $from === 0 )
            {
                $result['refused'][] = array( 'id' => $instance->id, 'stage' => $instance->stage, 'reason' => 'unknown_definition' );
                continue;
            }
            if ( $from >= $toVersion )
                continue;
            if ( !in_array( $instance->stage, $stages, true ) )
            {
                $result['refused'][] = array( 'id' => $instance->id, 'stage' => $instance->stage, 'reason' => 'stage_removed' );
                continue;
            }
            // A running job needs a way out for both outcomes in the target. D:fix-workflow-runtime-robustness/2
            if ( $target !== null && $instance->waitJob !== '' && !self::coversJobOutcomes( $target, (string) $instance->stage ) )
            {
                $result['refused'][] = array( 'id' => $instance->id, 'stage' => $instance->stage, 'reason' => 'stage_incompatible' );
                continue;
            }
            if ( $dryRun )
            {
                $result['moved'][] = $instance->id;
                continue;
            }
            $reason = $this->repository->transaction( function () use ( $instance, $targetId, $target, $from, $toVersion, $userID, $now ) {
                // The target row stays locked until commit; deleteDraft() takes the same lock before it checks for
                // referencing instances, so it either runs first (the row is gone here) or sees this instance.
                if ( !$this->source->lockDefinition( $targetId ) )
                    return 'definition_gone';
                // Same stage as target: the CAS only checks stage and modified, so a fire since the read makes it lose.
                // keepEntered: a re-pin must not look like a stage change. D:add-workflow-runtime/10
                $token = bin2hex( random_bytes( 16 ) );
                if ( !$this->repository->compareAndSet( $instance, $instance->stage, $token, $now, '', true ) )
                    return 'stale';
                $oldId = (int) $instance->definitionId;
                $instance->definitionId = $targetId;
                $this->repository->saveFields( $instance, array( 'definitionId' ) ); // D:fix-workflow-runtime-robustness/7
                $this->reschedule( $instance, $oldId, $target );

                $entry = new expWorkflowHistoryEntry();
                $entry->instanceId = $instance->id;
                $entry->fromStage = $instance->stage;
                $entry->toStage = $instance->stage;
                $entry->firedBy = 'migration';
                $entry->userId = (int) $userID;
                $entry->note = 'v' . $from . '→v' . $toVersion;
                $entry->created = $now;
                $this->repository->appendHistory( $entry );
                return '';
            } );
            if ( $reason !== '' )
            {
                $result['refused'][] = array( 'id' => $instance->id, 'stage' => $instance->stage, 'reason' => $reason );
                continue;
            }
            $result['moved'][] = $instance->id;
        }
        return $result;
    }

    /**
     * The stage's timers of the old version go, those of the target come, due from `entered` as on entry. cancelTimers()
     * also clears the wait job (a leave-stage hook), but the job keeps running: it is written back. D:fix-workflow-runtime-robustness/2
     */
    protected function reschedule( expWorkflowInstance $instance, $oldId, $target )
    {
        if ( $this->effects === null || $target === null )
            return;
        $old = $this->source->definitionById( $oldId );
        $waitJob = (string) $instance->waitJob;
        if ( $old !== null )
            $this->effects->cancelTimers( $instance, $old, $old->stage( (string) $instance->stage ) ?: array( 'id' => (string) $instance->stage ) );
        if ( $waitJob !== '' && $instance->waitJob !== $waitJob )
        {
            $instance->waitJob = $waitJob;
            $this->repository->saveFields( $instance, array( 'waitJob' ) );
        }
        $this->effects->scheduleTimers( $instance, $target, $target->stage( (string) $instance->stage ) ?: array( 'id' => (string) $instance->stage ) );
    }

    /** @return bool the stage has a job transition for done and one for failed */
    public static function coversJobOutcomes( expWorkflowDefinition $definition, $stageId )
    {
        $on = array();
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['from'] ?? null ) === $stageId && ( $t['by'] ?? null ) === 'job' )
                $on[(string) ( $t['on'] ?? '' )] = true;
        }
        return isset( $on['done'], $on['failed'] );
    }
}
