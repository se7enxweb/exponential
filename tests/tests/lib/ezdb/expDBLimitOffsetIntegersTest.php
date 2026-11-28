<?php
/**
 * The limit and the offset of eZDBInterface::arrayQuery() reach the SQL text as integers in the MySQL, PostgreSQL and
 * SQLite drivers, as they do in the other drivers: is_numeric() let '2.5', '1e1' and '-3' through as written. A
 * negative limit means no limit, a negative offset none.
 *
 * MySQL and PostgreSQL through doubles that keep the statement instead of sending it (no database); SQLite on an
 * in-memory database, where the rows show it.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezdb
 */

class expDBLimitOffsetMySQLiDouble extends eZMySQLiDB
{
    public $statements = array();

    public function __construct()
    {
        $this->IsConnected = true;
    }

    function query( $sql, $server = false )
    {
        $this->statements[] = $sql;
        return false;
    }

    function reportQuery( $class, $sql, $numRows, $timeTaken, $asDebug = false )
    {
    }
}

class expDBLimitOffsetPostgreSQLDouble extends eZPostgreSQLDB
{
    public $statements = array();

    public function __construct()
    {
        $this->IsConnected = true;
    }

    function isConnected()
    {
        return true;
    }

    function query( $sql, $server = false )
    {
        $this->statements[] = $sql;
        return false;
    }

    function reportQuery( $class, $sql, $numRows, $timeTaken, $asDebug = false )
    {
    }
}

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
class expDBLimitOffsetIntegersTest extends PHPUnit\Framework\TestCase
{
    public static function mysqlProvider()
    {
        return array(
            'integers' => array( array( 'limit' => 2, 'offset' => 1 ), "\nLIMIT 1, 2 " ),
            'digit strings' => array( array( 'limit' => '2', 'offset' => '1' ), "\nLIMIT 1, 2 " ),
            'fraction' => array( array( 'limit' => '2.5', 'offset' => '1.9' ), "\nLIMIT 1, 2 " ),
            'exponent' => array( array( 'limit' => '1e1' ), "\nLIMIT 0, 10 " ),
            'negative offset' => array( array( 'limit' => 3, 'offset' => '-4' ), "\nLIMIT 0, 3 " ),
            'negative limit' => array( array( 'limit' => -1, 'offset' => 5 ), "\nLIMIT 5, 18446744073709551615" ),
            'not a number' => array( array( 'limit' => '2 OR 1', 'offset' => 'x' ), '' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mysqlProvider')]
    public function testMySQLiWritesIntegers( array $params, $suffix )
    {
        $db = new expDBLimitOffsetMySQLiDouble();
        $db->arrayQuery( 'SELECT id FROM k1_rows ORDER BY id', $params );
        $this->assertSame( array( 'SELECT id FROM k1_rows ORDER BY id' . $suffix ), $db->statements );
    }

    public static function postgresqlProvider()
    {
        return array(
            'integers' => array( array( 'limit' => 2, 'offset' => 1 ), "\nLIMIT 2 OFFSET 1" ),
            'digit strings' => array( array( 'limit' => '2', 'offset' => '1' ), "\nLIMIT 2 OFFSET 1" ),
            'fraction' => array( array( 'limit' => '2.5', 'offset' => '1.9' ), "\nLIMIT 2 OFFSET 1" ),
            'exponent' => array( array( 'limit' => '1e1' ), "\nLIMIT 10" ),
            'negative offset' => array( array( 'limit' => 3, 'offset' => '-4' ), "\nLIMIT 3" ),
            'negative limit' => array( array( 'limit' => '-7', 'offset' => 5 ), "\nOFFSET 5" ),
            'not a number' => array( array( 'limit' => '2 OR 1', 'offset' => 'x' ), '' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('postgresqlProvider')]
    public function testPostgreSQLWritesIntegers( array $params, $suffix )
    {
        $db = new expDBLimitOffsetPostgreSQLDouble();
        $db->arrayQuery( 'SELECT id FROM k1_rows ORDER BY id', $params );
        $this->assertSame( array( 'SELECT id FROM k1_rows ORDER BY id' . $suffix ), $db->statements );
    }

    public function testSQLiteReturnsTheRowsOfTheIntegers()
    {
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $db = new eZSQLite3DB( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => ':memory:',
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        $db->query( 'CREATE TABLE k1_rows ( id integer NOT NULL PRIMARY KEY )' );
        for ( $id = 1; $id <= 5; ++$id )
            $db->query( "INSERT INTO k1_rows ( id ) VALUES ( $id )" );

        $ids = function ( array $params ) use ( $db )
        {
            // array_values(): the driver keys a page of rows from its offset
            return array_values( array_map( 'intval', $db->arrayQuery( 'SELECT id FROM k1_rows ORDER BY id', $params + array( 'column' => 'id' ) ) ) );
        };
        $this->assertSame( array( 2, 3 ), $ids( array( 'limit' => '2', 'offset' => '1' ) ) );
        // SQLite refuses a fraction in LIMIT ("datatype mismatch"); written as an integer it is 2
        $this->assertSame( array( 2, 3 ), $ids( array( 'limit' => '2.5', 'offset' => '1.9' ) ) );
        $this->assertSame( array( 1, 2, 3, 4, 5 ), $ids( array( 'limit' => '1e1' ) ) );
        $this->assertSame( array( 1, 2, 3 ), $ids( array( 'limit' => 3, 'offset' => '-4' ) ) );
        $this->assertSame( array( 4, 5 ), $ids( array( 'limit' => -1, 'offset' => 3 ) ) );
    }
}
