<?php
/**
 * The SQLite driver's rewrite of MySQL's "UPDATE t a INNER JOIN ( ... ) x ON ... SET ..." (rewriteJoinedUpdate()) and
 * the search for SQL outside text values it uses (blankLiterals()): a text value that reads like SQL stays as it is.
 *
 *  SJU-01  blankLiterals(): the same length, text values, names and comments blank, an open quote blanks the rest
 *  SJU-02  a joined UPDATE runs, and its text values hold brackets, SET, WHERE and the table's alias
 *
 * Database: SQLite in memory.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class eZSQLite3JoinedUpdateTest extends PHPUnit\Framework\TestCase
{
    /** SJU-01 */
    public function testBlankLiterals()
    {
        foreach ( array( "SELECT 'a(b' FROM t" => "SELECT '   ' FROM t",
                         "SELECT 'it''s', \"x\"\"(\", `y(` , [z(] FROM t" => "SELECT '     ', \"    \", `  ` ,      FROM t",
                         "a -- it's (\nb /* ' */ c - d / e" => "a          \nb         c - d / e",
                         "a 'open ( b" => "a '        ",
                         "'a\\' ( 'b'" => "'  ' ( ' '",
                         "'' ('')" => "'' ('')",
                         "a = 'x'''" => "a = '   '",
                         '' => '' ) as $sql => $blank )
        {
            $this->assertSame( $blank, eZSQLite3DB::blankLiterals( $sql ), $sql );
            $this->assertSame( strlen( $sql ), strlen( $blank ) );
        }
        // an import's statement can be megabytes long
        $long = "INSERT INTO t VALUES ( '" . str_repeat( "it''s (", 500000 ) . "' )";
        $this->assertSame( "INSERT INTO t VALUES ( '" . str_repeat( ' ', 3500000 ) . "' )", eZSQLite3DB::blankLiterals( $long ) );
    }

    /** SJU-02 */
    public function testTextValuesOfAJoinedUpdateStayAsTheyAre()
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        if ( version_compare( SQLite3::version()['versionString'], '3.33', '<' ) )
            $this->markTestSkipped( 'UPDATE ... FROM needs SQLite 3.33' );
        $db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => ':memory:',
                                      'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false,
                                      'slave_user' => '', 'slave_password' => '', 'slave_database' => '', 'socket' => false,
                                      'charset' => 'utf-8', 'is_internal_charset' => false, 'builtin_encoding' => false,
                                      'connect_retries' => 1, 'use_persistent_connection' => false, 'show_errors' => false ) );
        $db->query( 'CREATE TABLE t ( id INTEGER PRIMARY KEY, mask INTEGER, name TEXT )' );
        $db->query( 'CREATE TABLE u ( id INTEGER, bit INTEGER, note TEXT )' );
        $db->query( "INSERT INTO t VALUES ( 1, 0, 'one' ), ( 2, 0, 'two' )" );
        foreach ( array( 'plain', 'red, a.green, blue', 'sit on a set where (', ') ON x SET y WHERE z', "it's ; WHERE 1" ) as $text )
        {
            $value = "'" . $db->escapeString( $text ) . "'";
            $db->query( 'DELETE FROM u' );
            $db->query( "INSERT INTO u VALUES ( 1, 2, $value ), ( 1, 4, $value ), ( 2, 8, 'other' )" );
            $sql = "UPDATE t a INNER JOIN ( SELECT id, BIT_OR( bit ) AS m FROM u WHERE note = $value GROUP BY id ) x ON a.id = x.id"
                 . " SET a.mask = x.m, a.name = $value WHERE a.name <> 'nobody (' ";
            $this->assertTrue( $db->query( $sql ), $db->rewriteJoinedUpdate( $sql ) . ' -- ' . $db->errorMessage() );
            $this->assertSame( array( array( 'id' => 1, 'mask' => 6, 'name' => $text ), array( 'id' => 2, 'mask' => 0, 'name' => 'two' ) ),
                               $db->arrayQuery( 'SELECT id, mask, name FROM t ORDER BY id' ) );
        }
        $db->close();
    }
}
