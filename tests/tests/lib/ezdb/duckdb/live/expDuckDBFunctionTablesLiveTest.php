<?php
/**
 * Passkeys, API keys, security activity and the audit on a real DuckDB: their tables are made and found, and rows are
 * written and read (expFunctionTablesChecks, FT-1 to FT-6). Skipped without one, as expDuckDBLiveTest is.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/expDuckDBTestKit.php';
require_once dirname( __DIR__, 4 ) . '/kernel/classes/datatable/expFunctionTablesChecks.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('duckdb')]
#[\PHPUnit\Framework\Attributes\Group('duckdb-live')]
class expDuckDBFunctionTablesLiveTest extends PHPUnit\Framework\TestCase
{
    use expFunctionTablesChecks;

    public function testFunctionTablesOnDuckDB()
    {
        $library = expDuckDBTestKit::liveLibrary();
        if ( $library === null )
            $this->markTestSkipped( 'No DuckDB to test against: set EXP_TEST_DUCKDB_LIBRARY to libduckdb (PHP needs the FFI extension)' );
        $saved = expDuckDBTestKit::quietDebug();
        $db = new expDuckDBDB( array( 'database' => expDuckDBTestKit::tempFile( 'functions' ),
                                      'duckdb' => array( 'Library' => $library, 'LockWait' => 5, 'Threads' => 2 ) ) );
        try
        {
            $this->checkFunctionTables( $db );
        }
        finally
        {
            $db->close();
            expDuckDBTestKit::removeTempFiles();
            expDuckDBTestKit::restoreDebug( $saved );
        }
    }
}
