<?php
/**
 * File containing the expContentJobEvents class.
 *
 * The progress of content jobs as events of the event journal (doc/eng-us/headless/bulk-and-jobs.md, "Job events"):
 * job.started, job.progress, job.finished (done or cancelled) and job.failed, noted by the worker. The kinds are
 * declared by the set bulk of the API contract (expApiBulkOperations::eventKinds()), so they exist only where that set
 * is switched on, and an event is noted only where somebody listens (expGraphQLEventListener::active()): with the set
 * off nothing is noted and nothing is logged. A long job writes its events at once (flush()), not at the end of the
 * worker's process, so a client following the feed sees the progress while the job runs.
 *
 * The fields are ids, states and counts only: jobId, type, state, done, total, percent, source (content). Who hears
 * them: the policy content/jobs (everybody's jobs), as the declaration says.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentJobEvents
{
    const STARTED = 'job.started';
    const PROGRESS = 'job.progress';
    const FINISHED = 'job.finished';
    const FAILED = 'job.failed';

    /** A progress event at most every this many percent (and never for 100: job.finished says it) */
    const PROGRESS_STEP = 5;

    /** @var array job id => the percent of its last progress event */
    protected static $lastPercent = array();

    /**
     * The declarations of the kinds (expGraphQLEventExtension::eventKinds()).
     *
     * @return array
     */
    public static function kinds()
    {
        $fields = array( 'jobId' => 'string', 'type' => 'string', 'state' => 'string', 'done' => 'int', 'total' => 'int', 'percent' => 'int',
                         'source' => 'string' );
        $kind = function ( $description ) use ( $fields ) {
            return array( 'description' => $description, 'object' => false, 'policy' => array( 'content', 'jobs' ), 'fields' => $fields );
        };
        return array(
            self::STARTED => $kind( 'A background job started (or resumed).' ),
            self::PROGRESS => $kind( 'A background job made progress (at most every ' . self::PROGRESS_STEP . ' percent).' ),
            self::FINISHED => $kind( 'A background job ended: done, or cancelled (state).' ),
            self::FAILED => $kind( 'A background job failed; it may be resumed.' ),
        );
    }

    /**
     * The fields of an event of a job (pure).
     *
     * @param string $id
     * @param string $type
     * @param string $state
     * @param array $progress done, total, percent
     * @return array
     */
    public static function fields( $id, $type, $state, array $progress )
    {
        return array( 'jobId' => (string)$id, 'type' => (string)$type, 'state' => (string)$state, 'done' => (int)( $progress['done'] ?? 0 ),
                      'total' => (int)( $progress['total'] ?? 0 ), 'percent' => (int)( $progress['percent'] ?? 0 ), 'source' => 'content' );
    }

    /**
     * Whether a progress event is due (pure): the percent moved PROGRESS_STEP since the last one, and is below 100.
     *
     * @param int|null $last the percent of the last progress event (null: none yet)
     * @param int $percent
     * @return bool
     */
    public static function progressDue( $last, $percent )
    {
        $percent = (int)$percent;
        if ( $percent >= 100 )
            return false;
        return $last === null ? $percent > 0 : $percent - (int)$last >= self::PROGRESS_STEP;
    }

    /**
     * Notes an event of a job and writes it at once. Quiet where the kind is not registered or nobody listens.
     *
     * @param expContentJob $job
     * @param string $kind one of the constants
     * @return bool it was written
     */
    public static function note( expContentJob $job, $kind )
    {
        try
        {
            if ( !class_exists( 'expGraphQLEventListener' ) || !expGraphQLEventListener::active() )
                return false;
            if ( expGraphQLEventKinds::forSiteAccess()->definition( $kind ) === null )
                return false;
            $progress = $job->progress();
            if ( $kind === self::PROGRESS )
            {
                $last = isset( self::$lastPercent[$job->id()] ) ? self::$lastPercent[$job->id()] : null;
                if ( !self::progressDue( $last, (int)$progress['percent'] ) )
                    return false;
                self::$lastPercent[$job->id()] = (int)$progress['percent'];
            }
            else if ( $kind !== self::STARTED )
                unset( self::$lastPercent[$job->id()] );
            if ( !expGraphQLEventListener::packageEvent( $kind, self::fields( $job->id(), $job->type(), $job->state(), $progress ) ) )
                return false;
            return expGraphQLEventListener::flush() > 0;
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'The event ' . $kind . ' of job ' . $job->id() . ' was not written: ' . $e->getMessage(), __METHOD__ );
            return false;
        }
    }
}

?>
