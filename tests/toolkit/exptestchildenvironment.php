<?php
/**
 * The environment of a child process a test starts with only the variables it names (PATH, HOME, ...).
 *
 * On Windows a process without SystemRoot cannot start Winsock, and PHP stops with "Unable to start curl module";
 * without TEMP and TMP it has no temporary directory. Those variables of Windows are kept; elsewhere the named
 * variables are the whole environment, and the ones that say that the process belongs to a test run and which database
 * servers the run handed over (expTestRunDatabase): without them the child would open the database of the installation.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */
class expTestChildEnvironment
{
    /** The variables Windows needs in every process */
    const WINDOWS = array( 'SystemRoot', 'SystemDrive', 'windir', 'TEMP', 'TMP', 'COMSPEC', 'PATHEXT' );

    /** The variables of a test run: expTestRunDatabase::VARIABLE, SERVERS, NAMES and FILES */
    const TEST_RUN = array( 'EXP_TEST_RUN', 'EXP_TEST_RUN_SERVERS', 'EXP_TEST_RUN_NAMES', 'EXP_TEST_RUN_FILES' );

    /**
     * @param array $variables name => value
     * @return array
     */
    public static function with( array $variables )
    {
        foreach ( array_merge( self::TEST_RUN, PHP_OS_FAMILY === 'Windows' ? self::WINDOWS : array() ) as $name )
        {
            $value = getenv( $name );
            if ( $value !== false && !array_key_exists( $name, $variables ) )
                $variables[$name] = $value;
        }
        return $variables;
    }
}
