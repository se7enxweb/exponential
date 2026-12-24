<?php
/**
 * File containing the expDegradedRender class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * Whether the current request renders from a database that failed it: a statement that failed (a timeout, a lock
 * wait, a lost connection), a connection that could not be opened, or a connection that had to be opened again.
 *
 * A page rendered while this is set may be missing parts: a fetch that failed returns nothing and the template goes
 * on with an empty list (a menu without items, a block without children). The cache code asks isDegraded() before it
 * keeps what was rendered (expCacheStoreGuard), so such output is shown once and never stored for the next visitors.
 *
 * The database drivers set it in their shared error paths (eZDBInterface::reportError(), noteDegraded(): a failed
 * statement, a statement without a connection, a connection lost and opened again; eZDBException and
 * eZDBNoConnectionException); reset() runs at the start of every web request (expKernelServiceScope reset hook
 * 'degradedrender', expCacheStoreGuard::resetRequest()), so a persistent worker (Exponential Velocity) starts each
 * request healthy. A duplicate key (IgnoreErrorCodes[]) does not count: code expects it and handles it.
 *
 * @since 6.0.15
 * @package lib
 */
class expDegradedRender
{
    /** How many reasons are kept for the log; the count goes on. */
    const MAX_REASONS = 10;

    /** @var int how many times the request was marked */
    protected static $count = 0;

    /** @var string[] the first reasons, for the log */
    protected static $reasons = array();

    /**
     * The error numbers that do not count when [DegradedRenderSettings] IgnoreErrorCodes[] is not set: a duplicate
     * key, which code expects and handles (MySQL/MariaDB 1062, PostgreSQL 23505).
     */
    const DEFAULT_IGNORED_CODES = array( '1062', '23505' );

    /**
     * Notes that the database failed the current request.
     *
     * @param string $reason a short text for the log, without the values of a statement
     * @param int|string|null $code the driver's error number, when there is one
     * @return bool whether it counted (an error number of IgnoreErrorCodes[] does not)
     */
    public static function mark( $reason = 'database error', $code = null )
    {
        if ( $code !== null && $code !== '' && $code !== 0 && in_array( (string)$code, self::ignoredCodes(), true ) )
            return false;
        ++self::$count;
        if ( count( self::$reasons ) < self::MAX_REASONS )
            self::$reasons[] = substr( (string)$reason, 0, 200 );
        return true;
    }

    /**
     * The error numbers that do not count: site.ini [DegradedRenderSettings] IgnoreErrorCodes[], else
     * DEFAULT_IGNORED_CODES. Read when an error happens, never on a healthy request.
     *
     * @return string[]
     */
    public static function ignoredCodes()
    {
        try
        {
            if ( class_exists( 'eZINI' ) )
            {
                $ini = eZINI::instance();
                if ( $ini->hasVariable( 'DegradedRenderSettings', 'IgnoreErrorCodes' ) )
                {
                    $codes = $ini->variable( 'DegradedRenderSettings', 'IgnoreErrorCodes' );
                    return array_values( array_map( 'strval', array_filter( (array)$codes, 'strlen' ) ) );
                }
            }
        }
        catch ( Throwable $e )
        {
            // the settings cannot be read (an error during the start of the request): the defaults
        }
        return self::DEFAULT_IGNORED_CODES;
    }

    /**
     * Whether the database failed the current request.
     *
     * @return bool
     */
    public static function isDegraded()
    {
        return self::$count > 0;
    }

    /**
     * How many times the current request was marked.
     *
     * @return int
     */
    public static function count()
    {
        return self::$count;
    }

    /**
     * The first reasons the current request was marked for.
     *
     * @return string[]
     */
    public static function reasons()
    {
        return self::$reasons;
    }

    /**
     * One line for the log: the count and the first reason.
     *
     * @return string
     */
    public static function summary()
    {
        if ( self::$count === 0 )
            return '';
        return self::$count . ' database error(s) in this request, first: ' . self::$reasons[0];
    }

    /**
     * Forgets the state of the request before (reset hook 'degradedrender', and the tests).
     */
    public static function reset()
    {
        self::$count = 0;
        self::$reasons = array();
    }
}
