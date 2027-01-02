<?php
/**
 * Passkeys, API keys, security activity and the audit on a real SQL Server: their tables are made and found, and rows are
 * written and read (expFunctionTablesChecks, FT-1 to FT-6). Skipped without one, as expSQLServerLiveTest is.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/expSQLServerTestKit.php';
require_once dirname( __DIR__, 4 ) . '/kernel/classes/datatable/expFunctionTablesChecks.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('sqlserver')]
#[\PHPUnit\Framework\Attributes\Group('sqlserver-live')]
class expSQLServerFunctionTablesLiveTest extends PHPUnit\Framework\TestCase
{
    use expFunctionTablesChecks;

    const DATABASE = 'exp_function_tables';

    public function testFunctionTablesOnSqlServer()
    {
        $saved = expSQLServerTestKit::quietDebug();
        $master = expSQLServerTestKit::liveDriver( array(), array( 'database' => 'master' ) );
        if ( !$master instanceof expSQLServerDB )
        {
            expSQLServerTestKit::restoreDebug( $saved );
            $this->markTestSkipped( $master );
        }
        $name = self::DATABASE;
        $drop = "IF DB_ID(N'$name') IS NOT NULL BEGIN ALTER DATABASE [$name] SET SINGLE_USER WITH ROLLBACK IMMEDIATE; DROP DATABASE [$name] END";
        $master->query( $drop );
        $this->assertTrue( $master->query( "CREATE DATABASE [$name]" ), (string)$master->errorMessage() );
        $db = null;
        try
        {
            $db = expSQLServerTestKit::liveDriver( array(), array( 'database' => $name ) );
            $this->assertInstanceOf( 'expSQLServerDB', $db, is_string( $db ) ? $db : '' );
            $this->checkFunctionTables( $db );
        }
        finally
        {
            if ( $db instanceof expSQLServerDB )
                $db->close();
            $master->query( $drop );
            $master->close();
            expSQLServerTestKit::restoreDebug( $saved );
        }
    }
}
