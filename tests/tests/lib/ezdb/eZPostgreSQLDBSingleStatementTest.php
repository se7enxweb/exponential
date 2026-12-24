<?php
/**
 * eZPostgreSQLDB runs one statement per call, without a server: the choice of the protocol and where it is used.
 *
 *  SS-01 - a statement goes through the extended protocol (pg_query_params() without parameters), which refuses a
 *          text of several statements; also with ";" inside a string or a dollar-quoted body
 *  SS-02 - only a text without ";" (one statement in any case) that holds a placeholder ($1) goes through the simple
 *          protocol; with a ";" it never does, so a placeholder cannot open the way for a second statement
 *  SS-03 - query(), the second attempt after a lost connection, the read replica and lastSerialID() send through
 *          sendStatement(); pg_query() is left for fixed statements and queryScript()
 *
 * The refusal itself is checked against a server in eZPostgreSQLDBSingleStatementLiveTest.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZPostgreSQLDBSingleStatementTest extends PHPUnit\Framework\TestCase
{
    public static function extendedStatements()
    {
        return array(
            'select' => array( 'SELECT id FROM ezcontentobject WHERE id = 1' ),
            'trailing semicolon' => array( "SELECT 1;\n" ),
            'two statements' => array( 'SELECT 1; SELECT 2' ),
            'stacked write' => array( "SELECT id FROM ezuser ORDER BY id; UPDATE ezuser SET password_hash = 'x' --" ),
            'placeholder and a second statement' => array( 'SELECT 1; UPDATE ezuser SET login = $1' ),
            'semicolon in a string' => array( "UPDATE ezsite_data SET value = 'a;b' WHERE name = 'x'" ),
            'dollar-quoted body' => array( 'CREATE FUNCTION f() RETURNS int AS $$ BEGIN RETURN 1; END; $$ LANGUAGE plpgsql' ),
            'begin' => array( 'BEGIN WORK' ),
            'lock' => array( 'LOCK TABLE ezcontentobject' ),
        );
    }

    /**
     * SS-01
     * @dataProvider extendedStatements
     */
    #[PHPUnit\Framework\Attributes\DataProvider( 'extendedStatements' )]
    public function testStatementsUseTheExtendedProtocol( $sql )
    {
        $this->assertFalse( eZPostgreSQLDB::needsSimpleProtocol( $sql ) );
    }

    /** SS-02 */
    public function testOnlyASingleStatementWithAPlaceholderUsesTheSimpleProtocol()
    {
        $this->assertTrue( eZPostgreSQLDB::needsSimpleProtocol( 'PREPARE p( int ) AS SELECT $1' ) );
        $this->assertTrue( eZPostgreSQLDB::needsSimpleProtocol( "SELECT '\$1' AS price;" ), 'a trailing ";" is not a second statement' );
        $this->assertFalse( eZPostgreSQLDB::needsSimpleProtocol( 'PREPARE p( int ) AS SELECT $1; DELETE FROM ezuser' ) );
        $this->assertFalse( eZPostgreSQLDB::needsSimpleProtocol( "SELECT '\$1;'" ), 'any ";" keeps the extended protocol' );
        $this->assertFalse( eZPostgreSQLDB::needsSimpleProtocol( 'SELECT $a$text$a$' ), 'a dollar quote is not a placeholder' );
        $this->assertFalse( eZPostgreSQLDB::needsSimpleProtocol( '' ) );
    }

    /** SS-03 */
    public function testEveryStatementOfARequestGoesThroughSendStatement()
    {
        $code = (string)file_get_contents( dirname( __DIR__, 4 ) . '/lib/ezdb/classes/ezpostgresqldb.php' );
        preg_match_all( '/pg_query\(\s*(\$[A-Za-z>-]+),\s*(.+?)\s*\);/', $code, $m, PREG_SET_ORDER );
        $calls = array();
        foreach ( $m as $call )
            $calls[] = trim( $call[1] ) . ', ' . trim( $call[2] );
        // the fallback of sendStatement(), queryScript(), and fixed statements only
        $this->assertSame( array( '$connection, $sql', '$this->DBConnection, $sql', '$this->DBConnection, "ROLLBACK WORK"',
                                  "\$this->DBConnection, 'SELECT pg_current_wal_lsn()'", '$this->DBConnection, $sql' ), $calls );
        $this->assertStringContainsString( 'return pg_query_params( $connection, $sql, array() );', $code );
        foreach ( array( 'function query(', 'function sendAgain(', 'function replicaQuery(', 'function lastSerialID(' ) as $function )
        {
            $start = strpos( $code, $function );
            $this->assertNotFalse( $start, $function );
            $body = substr( $code, $start, strpos( $code, "\n    }\n", $start ) - $start );
            $this->assertStringContainsString( '$this->sendStatement(', $body, $function );
            $this->assertStringNotContainsString( 'pg_query(', $body, $function );
        }
        // the last one: databaseServerVersion()'s fixed SELECT version()
        $start = strpos( $code, 'function databaseServerVersion(' );
        $this->assertStringContainsString( '$sql = "SELECT version()";', substr( $code, $start, 200 ) );
        // queryScript() is the one path for a script of several statements
        $start = strpos( $code, 'function queryScript(' );
        $this->assertStringContainsString( '@pg_query( $this->DBConnection, $sql )', substr( $code, $start, 800 ) );
    }
}
