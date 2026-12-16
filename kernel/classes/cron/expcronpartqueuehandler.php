<?php
/**
 * File containing the expCronPartQueueHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The expqueue job type cronjob_part: with cronjob.ini [CronjobSettings] Runner=expqueue the scheduler (crontab,
 * EventBridge) only queues each part, and the queue's long-running workers run it as a single run with a time budget
 * below the job's timeout. "Work remains" queues the part again; "already running" counts as done; a failure is
 * retried by the queue. Needs the expqueue extension; register the type in expqueue.ini:
 *
 *   [JobType_cronjob_part]
 *   Handler=expCronPartQueueHandler
 *   Timeout=900
 *
 * Redmine #16915 (add-aws-lambda-deployment, D6a).
 *
 * @since 6.0.15
 * @package kernel
 */
class expCronPartQueueHandler extends expQueueHandlerBase
{
    public function validate( array $payload )
    {
        if ( !isset( $payload['part'] ) || !is_string( $payload['part'] ) || !preg_match( '/^[A-Za-z0-9_.-]*$/', $payload['part'] ) )
            return 'part must be a cronjob part name';
        if ( isset( $payload['siteaccess'] ) && !preg_match( '/^[A-Za-z0-9_-]*$/', (string)$payload['siteaccess'] ) )
            return 'siteaccess must be a siteaccess name';
        return null;
    }

    public function run( expQueueJob $job, expQueueContext $context )
    {
        $payload = $job->payloadArray();
        $part = (string)$payload['part'];
        $siteAccess = isset( $payload['siteaccess'] ) ? (string)$payload['siteaccess'] : '';
        $timeout = (int)$job->attribute( 'timeout' ) ?: 900;
        $command = array( PHP_BINARY, 'runcronjobs.php' );
        if ( $part !== '' )
            $command[] = $part;
        if ( $siteAccess !== '' )
            $command[] = '--siteaccess=' . $siteAccess;
        $command[] = '--from-queue';
        $command[] = '--time-budget=' . max( 30, $timeout - 60 );
        $command[] = '-q';
        $line = implode( ' ', array_map( 'escapeshellarg', $command ) );
        $output = array();
        $code = 0;
        exec( 'cd ' . escapeshellarg( eZSys::rootDir() ) . ' && ' . $line . ' 2>&1', $output, $code );
        if ( $code === eZRunCronjobs::EXIT_WORK_REMAINS )
        {
            expQueue::enqueue( 'cronjob_part', $payload );
            return array( 'exit' => $code, 'result' => 'work remains, queued again' );
        }
        if ( $code === eZRunCronjobs::EXIT_DONE || $code === eZRunCronjobs::EXIT_ALREADY_RUNNING )
            return array( 'exit' => $code, 'result' => $code === 0 ? 'done' : 'already running' );
        throw new RuntimeException( "The cronjob part '$part' failed with exit code $code: " . implode( ' ', array_slice( $output, -3 ) ) );
    }
}
