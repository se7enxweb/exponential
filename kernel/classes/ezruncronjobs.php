<?php
/**
 * File containing the eZRunCronjobs class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
 Class containing helper functions to execute cronjob parts.
*/
class eZRunCronjobs
{
    /** Exit codes of a single-run part (runcronjobs.php <part> --time-budget=<s>), Redmine #16915 */
    const EXIT_DONE = 0;
    const EXIT_FAILED = 1;
    const EXIT_WORK_REMAINS = 3;
    const EXIT_ALREADY_RUNNING = 4;

    /** @var float|null the time the budget of this run ends (microtime), null without a budget */
    protected static $deadline = null;

    /** @var bool a script of the part stopped before its work was done */
    protected static $workRemains = false;

    /** @var expCronLock|null the part's lock of this run */
    protected static $lock = null;

    /**
     * Starts a time budget for this run (--time-budget).
     *
     * @param int|float|null $seconds null: none
     */
    public static function startBudget( $seconds )
    {
        self::$deadline = $seconds === null ? null : microtime( true ) + (float)$seconds;
        self::$workRemains = false;
    }

    /** @return float|null seconds left of the budget, null without one */
    public static function remainingTime()
    {
        return self::$deadline === null ? null : max( 0.0, self::$deadline - microtime( true ) );
    }

    /**
     * Whether a script should stop before its next item: less than $estimate seconds remain. Always false without a
     * budget (a crontab run goes to the end, as before).
     *
     * @param float $estimate seconds one more item may take
     * @return bool
     */
    public static function budgetExhausted( $estimate = 1.0 )
    {
        $left = self::remainingTime();
        return $left !== null && $left < (float)$estimate;
    }

    /** A script stopped at its budget with work left; the run exits with EXIT_WORK_REMAINS */
    public static function reportWorkRemains()
    {
        self::$workRemains = true;
    }

    /** @return bool */
    public static function workRemains()
    {
        return self::$workRemains;
    }

    /** @param expCronLock|null $lock the part's lock of this run (its cursor is the scripts' cursor) */
    public static function setLock( $lock )
    {
        self::$lock = $lock;
    }

    /** @return string|null the cursor a resumable script stored in an earlier run of the part */
    public static function cursor()
    {
        return self::$lock ? self::$lock->cursor() : null;
    }

    /** Stores the cursor for the next run of the part (and keeps the lock alive) */
    public static function setCursor( $cursor )
    {
        if ( self::$lock )
        {
            self::$lock->setCursor( $cursor );
            self::$lock->refresh();
        }
    }

    /**
     * The part lock of cronjob.ini [CronjobSettings] LockHandler (database: expCronLockDB, or a class implementing
     * expCronLock), null for mutex (the per-script file lock, as before).
     *
     * @param bool $single a single run (--time-budget) always takes a shared lock
     * @return expCronLock|null
     */
    public static function partLock( $single )
    {
        $ini = eZINI::instance( 'cronjob.ini' );
        $handler = $ini->hasVariable( 'CronjobSettings', 'LockHandler' ) ? trim( (string)$ini->variable( 'CronjobSettings', 'LockHandler' ) ) : 'mutex';
        if ( $handler === '' || $handler === 'mutex' )
            $handler = $single ? 'database' : 'mutex';
        if ( $handler === 'mutex' )
            return null;
        if ( $handler === 'database' )
            return new expCronLockDB();
        if ( class_exists( $handler ) && is_subclass_of( $handler, 'expCronLock' ) )
            return new $handler();
        eZDebug::writeError( "cronjob.ini [CronjobSettings] LockHandler=$handler is no expCronLock; using the database", __METHOD__ );
        return new expCronLockDB();
    }

    /*!
     \static
     Function for running a cronjob script.
    */
    static function runScript( $cli, $scriptFile )
    {
        $scriptMutex = new eZMutex( $scriptFile );
        $lockTS = $scriptMutex->lockTS();
        $runScript = false;
        $maxTime = self::maxScriptExecutionTime();
        if ( $lockTS === false )
        {
            if ( $scriptMutex->lock() )
            {
                $scriptMutex->setMeta( 'pid', getmypid() );
                $runScript = true;
            }
            else
            {
                $cli->error( 'Failed to aquire cronjob part lock: ' . $scriptFile );
            }
        }
        // If the cronjob part has been blocked for  2 * self::maxScriptExecutionTime(),
        // force stealing of the cronjob part
        else if ( $lockTS < time() - 2 * $maxTime )
        {
            $cli->output( 'Forcing to steal the mutex lock: ' . $scriptFile );
            $runScript = eZRunCronjobs::stealMutex( $cli, $scriptMutex, true );
        }
        else if ( $lockTS < time() - $maxTime )
        {
            $cli->output( 'Trying to steal the mutex lock: ' . $scriptFile );
            $runScript = eZRunCronjobs::stealMutex( $cli, $scriptMutex );
        }
        else
        {
            $cli->output( 'Cronjob part locked by other process: ' . $scriptMutex->meta( 'pid' ) );
        }
        if ( $runScript )
        {
            global $script;
            global $isQuiet;
            global $cronPart;
            // Audit (doc/eng-us/bc/6.0/audit.md, system.cronjob.run / system.cronjob.fail): every event of the part
            // carries the run (this invocation's request id)
            $auditStart = microtime( true );
            if ( class_exists( 'expAudit' ) )
                expAudit::setRun( expAudit::requestId() );
            try
            {
                include( $scriptFile );
            }
            catch ( Throwable $e )
            {
                $scriptMutex->unlock();
                self::auditPart( $scriptFile, $cronPart, $auditStart, $e );
                throw $e;
            }
            $scriptMutex->unlock();
            self::auditPart( $scriptFile, $cronPart, $auditStart, null );
        }
    }

    /**
     * Records a cronjob part that ran (system.cronjob.run) or threw (system.cronjob.fail). Never throws.
     *
     * @param string $scriptFile
     * @param string|false $cronPart the [CronjobPart-*] group, false for the default
     * @param float $start
     * @param Throwable|null $error
     */
    protected static function auditPart( $scriptFile, $cronPart, $start, $error )
    {
        if ( !class_exists( 'expAuditHook' ) )
            return;
        $name = $error ? 'system.cronjob.fail' : 'system.cronjob.run';
        expAuditHook::emit( $name, function () use ( $scriptFile, $cronPart, $start, $error ) {
            $data = array( 'object' => array( 'type' => 'cronjob', 'id' => basename( (string)$scriptFile, '.php' ),
                                              'file' => class_exists( 'expAudit' ) ? expAudit::relativePath( $scriptFile ) : basename( $scriptFile ) ),
                           'target' => array( 'type' => 'cronjob_part', 'id' => $cronPart ? (string)$cronPart : 'default' ),
                           'verb' => 'run',
                           'after' => array( 'ms' => (int)round( ( microtime( true ) - $start ) * 1000 ), 'result' => $error ? 'failed' : 'success' ) );
            if ( $error )
            {
                $data['result'] = 'failed';
                $data['reason'] = 'error';
                $data['error'] = array( 'message' => get_class( $error ),
                                        'where' => ( class_exists( 'expAudit' ) ? expAudit::relativePath( $error->getFile() ) : basename( $error->getFile() ) ) . ':' . $error->getLine() );
            }
            return $data;
        } );
    }

    /**
     * \static
     * Returns the maximum permitted execution time for cronjobs.
     * This may be different per cronjob part (see cronjob.ini).
     * @return execution time in seconds
     */
    static function maxScriptExecutionTime()
    {
        global $cronPart;
        $cronjobIni = eZINI::instance( 'cronjob.ini' );

        $scriptGroup = "CronjobPart-$cronPart";
        if ( $cronPart !== false and $cronjobIni->hasVariable( $scriptGroup, 'MaxScriptExecutionTime' ) )
            return $cronjobIni->variable( $scriptGroup, 'MaxScriptExecutionTime' );
        else
            return $cronjobIni->variable( 'CronjobSettings', 'MaxScriptExecutionTime' );
    }

    /*!
     \static
     \private

     Steal a script mutex

     \param cli
     \param script mutex to steal
     \param force stealing of mutex ( optional, false by default )

     \return true if mutex is stole successfully
    */
    static function stealMutex( $cli, $scriptMutex, $force = false )
    {
        $cli->output( 'Stealing mutex. Old process has run too long.' );
        $oldPid = $scriptMutex->meta( 'pid' );
        if ( $force && $scriptMutex->killHolder() )
        {
            $cli->output( 'Killing process: ' . $oldPid );
        }
        if ( $scriptMutex->steal( $force ) )
        {
            $scriptMutex->setMeta( 'pid', getmypid() );
            return true;
        }
        else
        {
            $cli->error( 'Failed to steal cronjob part lock.' );
        }
        return false;
    }
}

?>
