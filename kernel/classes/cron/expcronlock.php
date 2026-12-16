<?php
/**
 * File containing the expCronLock interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The lock of one cronjob part while it runs as a single invocation (runcronjobs.php <part> --time-budget=<s>, or
 * cronjob.ini [CronjobSettings] LockHandler=database): held by one instance of the installation at a time, with a
 * lifetime after which a dead holder's lock may be taken, and a cursor a resumable script keeps between runs.
 * Redmine #16915 (add-aws-lambda-deployment, D6, D6a).
 *
 * @since 6.0.15
 * @package kernel
 */
interface expCronLock
{
    /**
     * Takes the lock of $part for $ttl seconds.
     *
     * @param string $part
     * @param int $ttl
     * @return bool false when another holder has it and it has not run out
     */
    public function acquire( $part, $ttl );

    /** Extends the lock by its lifetime (a long run calls it between batches) */
    public function refresh();

    /** Gives the lock back */
    public function release();

    /** @return string|null the cursor the part stored in an earlier run */
    public function cursor();

    /** Stores the cursor for the next run */
    public function setCursor( $cursor );
}
