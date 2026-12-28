<?php
/**
 * The guard of the test bootstrap (tests/toolkit/exptestdatabaseguard.php): a run that names no database server does
 * not reach the one of the machine through the kernel's default connection.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expTestDatabaseGuardTest extends PHPUnit\Framework\TestCase
{
    public function testARunNamesItsServerOnTheCommandLineOrInTheEnvironment()
    {
        $this->assertFalse( expTestDatabaseGuard::isServerNamed( array( 'vendor/bin/phpunit', '--testsuite', 'lib' ), array( 'PATH' => '/bin' ) ) );
        $this->assertTrue( expTestDatabaseGuard::isServerNamed( array( 'tests/runtests.php', '--dsn', 'mysql://root@127.0.0.1/testdb' ), array() ) );
        $this->assertTrue( expTestDatabaseGuard::isServerNamed( array( 'tests/runtests.php', '--dsn=mysql://root@127.0.0.1/testdb' ), array() ) );
        foreach ( expTestDatabaseGuard::VARIABLES as $name )
        {
            $this->assertTrue( expTestDatabaseGuard::isServerNamed( array(), array( $name => 'x' ) ), $name );
            $this->assertFalse( expTestDatabaseGuard::isServerNamed( array(), array( $name => '' ) ), "$name is empty" );
        }
        // a job for another database names no server for the default connection
        $this->assertFalse( expTestDatabaseGuard::isServerNamed( array(), array( 'EXP_TEST_MONGO_URI' => 'mongodb://127.0.0.1:27017' ) ) );
    }

    public function testTheDefaultConnectionIsRefused()
    {
        if ( !extension_loaded( 'mysqli' ) )
            $this->markTestSkipped( 'The mysqli extension is not loaded' );
        $before = ini_get( 'mysqli.default_socket' );
        ini_set( 'mysqli.default_socket', expTestDatabaseGuard::NO_SOCKET );
        try
        {
            // as eZMySQLiDB connects with the settings of settings/site.ini: port and socket not set
            $refused = '';
            try
            {
                if ( !@mysqli_connect( 'localhost', 'root', '', null, 0, false ) )
                    $refused = mysqli_connect_error();
            }
            catch ( mysqli_sql_exception $e )
            {
                $refused = $e->getMessage();
            }
            $this->assertNotSame( '', $refused, 'no connection to the server of this machine' );
        }
        finally
        {
            ini_set( 'mysqli.default_socket', (string)$before );
        }
    }

    public function testTheBootstrapAppliesTheGuard()
    {
        if ( !extension_loaded( 'mysqli' ) )
            $this->markTestSkipped( 'The mysqli extension is not loaded' );
        if ( expTestDatabaseGuard::isServerNamed( (array)$_SERVER['argv'], getenv() ) )
            $this->markTestSkipped( 'This run names a database server' );
        $source = (string)file_get_contents( dirname( __DIR__, 3 ) . '/bootstrap.php' );
        $this->assertStringContainsString( 'expTestDatabaseGuard::apply();', $source );
    }
}
