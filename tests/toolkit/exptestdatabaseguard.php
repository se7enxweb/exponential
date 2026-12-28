<?php
/**
 * File containing the expTestDatabaseGuard class.
 *
 * A test run opens no database server it was not given. The kernel's default connection (settings/site.ini) is MySQL on
 * localhost, root without a password: a test that forgets to set its own connection, or code that runs after the test
 * took it away (a shutdown handler), would reach the server of the machine the tests run on.
 *
 * tests/bootstrap.php calls apply(): unless the run names a server, the local MySQL socket every connection to
 * "localhost" uses is a path that does not exist, so the default connection fails at once as on a machine without a
 * server. A run names a server with
 *
 *   tests/runtests.php --dsn <server>          the database jobs
 *   EXP_TEST_DB_HOST, _PORT, _SOCKET, _USER    the server of the throwaway databases (ezpThrowawayDatabase)
 *   EXP_TEST_SITEACCESS                        the siteaccess of the live tests (ezpLiveInstallation)
 *
 * A connection with a host other than "localhost" or a socket of its own is not touched: the live tests of the other
 * databases name theirs. Nor are the settings of an installation that name such a server.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expTestDatabaseGuard
{
    /** The socket that does not exist; the name shows in the error of a refused connection */
    const NO_SOCKET = '/nonexistent/this-test-run-names-no-database-server.sock';

    /** The environment variables that name a server for the default connection */
    const VARIABLES = array( 'EXP_TEST_DB_HOST', 'EXP_TEST_DB_PORT', 'EXP_TEST_DB_SOCKET', 'EXP_TEST_DB_USER', 'EXP_TEST_SITEACCESS' );

    /**
     * Whether the run names a database server.
     *
     * @param string[] $arguments the command line
     * @param array $environment name => value
     * @return bool
     */
    public static function isServerNamed( array $arguments, array $environment )
    {
        foreach ( $arguments as $argument )
            if ( $argument === '--dsn' || strncmp( (string)$argument, '--dsn=', 6 ) === 0 )
                return true;
        foreach ( self::VARIABLES as $name )
            if ( isset( $environment[$name] ) && trim( (string)$environment[$name] ) !== '' )
                return true;
        return false;
    }

    /**
     * Refuses the default connection for this process unless the run names a server.
     *
     * @return bool whether it is refused
     */
    public static function apply()
    {
        if ( self::isServerNamed( isset( $_SERVER['argv'] ) ? (array)$_SERVER['argv'] : array(), getenv() ) )
            return false;
        if ( extension_loaded( 'mysqli' ) )
            ini_set( 'mysqli.default_socket', self::NO_SOCKET );
        return true;
    }
}
