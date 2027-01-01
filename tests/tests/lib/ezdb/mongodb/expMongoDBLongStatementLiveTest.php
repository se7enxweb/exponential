<?php
/**
 * SQL statements with much text in the MongoDB driver, against a real server. PHP stops a pattern after
 * pcre.backtrack_limit steps: an INSERT of more than about 220 kB and an UPDATE of more than about 900 kB matched
 * nothing then, and their content was not written.
 *
 *  LS-01 an INSERT of many rows writes every row, one of a single long text the whole text
 *  LS-02 an UPDATE writes a long text, also one with what looks like an SQL function, and next to a real one
 *  LS-03 the word WHERE in a text is part of the text, in an UPDATE of one table and in one with a join
 *  LS-04 a SELECT, an UPDATE and a DELETE with a long list of ids find their rows
 *  LS-06 a SELECT of any length is read from MongoDB itself, also where a table is too large for the SQL fallback; one
 *        that could not be read gives false and an error message, never an empty list
 *  LS-07 the user group of an account of LDAP or a text file is found where the tables are too large for the fallback
 *  LS-05 a statement the server or the driver refuses gives false and an error message
 *
 * Needs a MongoDB server: EXP_TEST_MONGO_URI (a mongodb:// connection string). Everything is written to a database of
 * its own, exp_test_ls_<pid>, which is dropped afterwards.
 *
 * Run: php vendor/bin/phpunit --testsuite mongodb-live --filter '^expMongoDBLongStatementLiveTest'
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb-live
 */

#[\PHPUnit\Framework\Attributes\Group('mongodb-live')]
class expMongoDBLongStatementLiveTest extends PHPUnit\Framework\TestCase
{
    const TABLE = 'ezcontentobject_attribute';

    /** @var expMongoDB|null */
    private $db = null;

    protected function setUp(): void
    {
        $uri = trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) );
        if ( !extension_loaded( 'mongodb' ) || $uri === '' )
            $this->markTestSkipped( 'needs the PHP extension mongodb and EXP_TEST_MONGO_URI (a mongodb:// connection string)' );
        $parts = parse_url( $uri );
        $this->db = new expMongoDB( array( 'server' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017,
                                           'user' => isset( $parts['user'] ) ? rawurldecode( $parts['user'] ) : '',
                                           'password' => isset( $parts['pass'] ) ? rawurldecode( $parts['pass'] ) : '',
                                           'database' => 'exp_test_ls_' . getmypid(),
                                           'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                           'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                           'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                           'use_persistent_connection' => false, 'show_errors' => false ) );
        if ( !$this->db->IsConnected )
            $this->markTestSkipped( 'Cannot connect to MongoDB' );
        $this->db->getClient()->dropDatabase( $this->db->DB );
    }

    protected function tearDown(): void
    {
        if ( $this->db !== null && $this->db->IsConnected )
            $this->db->getClient()->dropDatabase( $this->db->DB );
        $this->db = null;
    }

    /** A text of $bytes bytes with quotes, backslashes, brackets and line breaks */
    private static function text( $bytes )
    {
        return substr( str_repeat( "It's a \\ text, with ( brackets ) and\nlines; ", (int)( $bytes / 40 ) + 1 ), 0, $bytes - 1 ) . '.';
    }

    private function insertSQL( array $texts )
    {
        $rows = array();
        foreach ( $texts as $id => $text )
            $rows[] = "( $id, 1, 'ezstring', '" . $this->db->escapeString( $text ) . "' )";
        return 'INSERT INTO ' . self::TABLE . ' ( id, version, data_type_string, data_text ) VALUES ' . implode( ', ', $rows );
    }

    private function storedText( $id )
    {
        $row = $this->db->findOne( self::TABLE, array( 'id' => $id ) );
        return $row ? $row['data_text'] : null;
    }

    private function assertStored( $text, $id )
    {
        $stored = $this->storedText( $id );
        $this->assertSame( strlen( $text ), strlen( (string)$stored ) );
        $this->assertTrue( $text === $stored, 'the text is the same' );
    }

    /** LS-01 */
    public function testAnInsertWritesEveryRow()
    {
        $texts = array();
        for ( $id = 1; $id <= 2000; ++$id )
            $texts[$id] = $id . ' ' . self::text( 450 );
        $this->assertTrue( $this->db->query( $this->insertSQL( $texts ) ) );
        $this->assertSame( 2000, (int)$this->db->count( self::TABLE ) );
        $this->assertStored( $texts[1], 1 );
        $this->assertStored( $texts[2000], 2000 );

        foreach ( array( 3001 => 250000, 3002 => 3000000 ) as $id => $bytes )
        {
            $this->assertTrue( $this->db->query( $this->insertSQL( array( $id => self::text( $bytes ) ) ) . ";\n" ), "$bytes bytes" );
            $this->assertStored( self::text( $bytes ), $id );
        }
    }

    /** LS-02 */
    public function testAnUpdateWritesALongText()
    {
        $this->db->query( $this->insertSQL( array( 1 => 'before', 2 => 'other' ) ) );
        foreach ( array( self::text( 1500000 ), 'replace( a ) ' . self::text( 1500000 ) ) as $text )
        {
            $this->assertTrue( $this->db->query( 'UPDATE ' . self::TABLE . " SET data_text='" . $this->db->escapeString( $text ) . "', data_int = 7\n WHERE id=1 AND version=1" ) );
            $this->assertStored( $text, 1 );
            $this->assertSame( 'other', $this->storedText( 2 ) );
        }
        $text = self::text( 1500000 );
        $this->assertTrue( $this->db->query( 'UPDATE ' . self::TABLE . " SET data_text='" . $this->db->escapeString( $text ) . "', language_code = CONCAT( 'eng', '-US' ) WHERE id=1" ) );
        $this->assertStored( $text, 1 );
        $this->assertSame( 'eng-US', $this->db->findOne( self::TABLE, array( 'id' => 1 ) )['language_code'] );
    }

    /** LS-03 */
    public function testTheWordWhereInAText()
    {
        $this->db->query( $this->insertSQL( array( 1 => 'before', 2 => 'other' ) ) );
        foreach ( array( 'The place where we work', "Where's the key?\nAsk where \\' or where id=2", "it''s where 'x' WHERE version=1", '\\ where \\' ) as $text )
        {
            $this->assertTrue( $this->db->query( 'UPDATE ' . self::TABLE . " SET data_text='" . $this->db->escapeString( $text ) . "' WHERE id=1 AND version=1" ), $text );
            $this->assertSame( $text, $this->storedText( 1 ) );
            $this->assertSame( 'other', $this->storedText( 2 ), $text );
        }

        $this->db->query( "INSERT INTO ezcontentobject ( id, name ) VALUES ( 1, 'one' ), ( 2, 'two' )" );
        $this->assertTrue( $this->db->query( 'UPDATE ' . self::TABLE . " a INNER JOIN ezcontentobject o ON a.id = o.id SET a.data_text = 'here, or where you are' WHERE o.name = 'one'" ) );
        $this->assertSame( 'here, or where you are', $this->storedText( 1 ) );
        $this->assertSame( 'other', $this->storedText( 2 ) );

        $this->assertFalse( $this->db->query( 'UPDATE ' . self::TABLE . " SET data_text='no condition where id=1'" ), 'as before: an UPDATE of every row is refused' );
        $this->assertSame( 'other', $this->storedText( 2 ) );
    }

    /** LS-04 */
    public function testALongListOfIDs()
    {
        $this->db->query( $this->insertSQL( array( 1 => 'one', 2 => 'two', 3 => 'three' ) ) );
        $list = implode( ', ', array_merge( array( 1, 3 ), range( 1000000, 1100000 ) ) );
        $rows = $this->db->arrayQuery( 'SELECT id, data_text FROM ' . self::TABLE . " WHERE id IN ( $list ) ORDER BY id" );
        $this->assertSame( array( 'one', 'three' ), array_column( $rows, 'data_text' ) );
        $this->assertTrue( $this->db->query( 'UPDATE ' . self::TABLE . " SET data_int=5 WHERE id IN ( $list )" ) );
        $this->assertSame( 2, (int)$this->db->count( self::TABLE, array( 'data_int' => 5 ) ) );
        $this->assertTrue( $this->db->query( 'DELETE FROM ' . self::TABLE . " WHERE id IN ( $list )" ) );
        $this->assertSame( 1, (int)$this->db->count( self::TABLE ) );
    }

    /** LS-06 */
    public function testALongSelectNeedsNoCopyOfTheTable()
    {
        $long = self::text( 400000 );
        $this->db->query( $this->insertSQL( array( 1 => 'one', 2 => 'or ( where', 3 => 'three', 4 => $long ) ) );
        $settings = new ReflectionProperty( 'expMongoDB', 'FallbackSettings' );
        if ( PHP_VERSION_ID < 80100 )
            $settings->setAccessible( true );
        $saved = $settings->getValue();
        $settings->setValue( null, array( true, 2, 2.0 ) ); // a table of more than two rows is not copied
        try
        {
            $ids = implode( ', ', array_merge( range( 1000000, 1040000 ), array( 1, 3 ) ) );
            $mark = "\x010"; // looks like the mark the driver puts in place of a long value
            $texts = implode( ',', array_map( function( $id ) { return "'it''s $id'"; }, range( 1, 30000 ) ) ) . ", 'or ( where'";
            $table = self::TABLE;
            foreach ( array(
                "SELECT id FROM $table WHERE id IN ( $ids ) ORDER BY id" => array( 1, 3 ),
                "SELECT id FROM $table WHERE id IN ( $ids ) ORDER BY id DESC LIMIT 1" => array( 3 ),
                "SELECT a.id FROM $table a WHERE a.version = 1 AND ( a.id IN ( $ids ) OR a.data_text IN ($texts) ) ORDER BY a.id" => array( 1, 2, 3 ),
                "SELECT id FROM $table WHERE id IN ( $ids ) AND data_text <> '$mark' ORDER BY id" => array( 1, 3 ),
                "SELECT id FROM $table WHERE id NOT IN ( $ids ) AND data_type_string = 'ezstring' ORDER BY id" => array( 2, 4 ),
                "SELECT id FROM $table WHERE data_text = '" . $this->db->escapeString( $long ) . "'" => array( 4 ),
            ) as $sql => $expected )
            {
                $rows = $this->db->arrayQuery( $sql );
                $this->assertSame( $expected, array_map( 'intval', array_column( (array)$rows, 'id' ) ), substr( $sql, 0, 90 ) );
                $this->assertSame( '', (string)$this->db->errorMessage() );
            }
            $rows = $this->db->arrayQuery( "SELECT COUNT(*) AS count FROM $table WHERE id IN ( $ids )" );
            $this->assertSame( 2, (int)$rows[0]['count'] );

            // what only the SQL fallback can read is refused for this table, and the caller can see it
            $this->assertFalse( $this->db->arrayQuery( "SELECT version FROM $table GROUP BY version" ) );
            $this->assertStringContainsString( 'MongoSQLFallbackMaxRows', $this->db->errorMessage() );
        }
        finally
        {
            $settings->setValue( null, $saved );
        }

        // more than a statement to the server may hold
        $this->assertFalse( $this->db->arrayQuery( "SELECT id FROM $table WHERE data_text = '" . str_repeat( 'a', 17 * 1024 * 1024 ) . "'" ) );
        $this->assertNotSame( '', (string)$this->db->errorMessage() );
        $this->assertCount( 4, $this->db->arrayQuery( "SELECT id FROM $table" ) );
        $this->assertSame( '', (string)$this->db->errorMessage() );
    }

    /** LS-05 */
    public function testAStatementTheServerRefuses()
    {
        // a document holds 16 MB at most
        $this->assertFalse( $this->db->query( $this->insertSQL( array( 1 => str_repeat( 'a', 17 * 1024 * 1024 ) ) ) ) );
        $this->assertNotSame( '', $this->db->errorMessage() );
        $this->assertSame( 0, (int)$this->db->count( self::TABLE ) );
        foreach ( array( 'INSERT INTO ' . self::TABLE . ' ( id, version ) VALUES ( 1 )', 'REPLACE INTO ' . self::TABLE . ' ( id ) VALUES ( 1 )' ) as $sql )
        {
            $this->assertFalse( $this->db->query( $sql ) );
            $this->assertStringContainsString( 'INTO ' . self::TABLE, $this->db->errorMessage() );
            $this->assertSame( 0, (int)$this->db->errorNumber() );
        }
        $this->assertTrue( $this->db->query( $this->insertSQL( array( 1 => 'a' ) ) ) );
        $this->assertSame( '', (string)$this->db->errorMessage(), 'the next statement starts without it' );
    }

    /** LS-07 */
    public function testTheUserGroupOfAnAccountInLargeTables()
    {
        foreach ( array( array( 12, 'Administrator users', 3 ), array( 13, 'Editors', 3 ), array( 14, 'Editors', 1 ), array( 15, "It's a group", 3 ), array( 16, 'In no place', 3 ) ) as $o )
            $this->assertTrue( $this->db->query( "INSERT INTO ezcontentobject ( id, name, contentclass_id ) VALUES ( $o[0], '" . $this->db->escapeString( $o[1] ) . "', $o[2] )" ) );
        foreach ( array( 12 => 13, 13 => 25, 14 => 20, 15 => 16 ) as $object => $node )
            $this->assertTrue( $this->db->query( "INSERT INTO ezcontentobject_tree ( node_id, contentobject_id ) VALUES ( $node, $object )" ) );

        $find = new ReflectionMethod( 'eZUser', 'groupLocations' );
        $name = new ReflectionMethod( 'eZLDAPUser', 'groupNameCondition' );
        $settings = new ReflectionProperty( 'expMongoDB', 'FallbackSettings' );
        if ( PHP_VERSION_ID < 80100 )
        {
            $find->setAccessible( true );
            $name->setAccessible( true );
            $settings->setAccessible( true );
        }
        $saved = $settings->getValue();
        $before = isset( $GLOBALS['eZDBGlobalInstance'] ) ? $GLOBALS['eZDBGlobalInstance'] : null;
        eZDB::setInstance( $this->db );
        try
        {
            foreach ( array( 200000, 2 ) as $maxRows ) // the joined statement as the measure, then tables too large for it
            {
                $settings->setValue( null, array( true, $maxRows, 2.0 ) );
                // a write: the fallback makes its copy of the tables anew
                $this->assertTrue( $this->db->query( "INSERT INTO ezcontentobject ( id, name, contentclass_id ) VALUES ( 9$maxRows, 'Other', 1 )" ) );
                foreach ( array( array( 'Editors', 3, array( 25 ) ), array( 'editors', 3, array( 25 ) ), array( "name='Editors'", false, array( 25, 20 ) ),
                                 array( 'id=12', 3, array( 13 ) ), array( 'id=14', 3, array() ), array( "It's a group", 3, array( 16 ) ), array( 'Edit%', 3, array( 25 ) ),
                                 array( 'In no place', 3, array() ), array( 'Nobody', 3, array() ) ) as $case )
                {
                    list( $condition, $class, $expected ) = $case;
                    // a name as eZLDAPUser looks for it; before, it was the LIKE of the joined statement
                    $like = strpos( $condition, '=' ) === false ? "name LIKE '" . $this->db->escapeString( $condition ) . "'" : $condition;
                    $rows = $find->invoke( null, $like === $condition ? $condition : $name->invoke( null, $condition ), $class );
                    $this->assertSame( $expected, is_array( $rows ) ? array_map( 'intval', array_column( $rows, 'node_id' ) ) : $rows, "$condition, $maxRows rows" );
                    $joined = $this->db->arrayQuery( 'SELECT ezcontentobject_tree.node_id FROM ezcontentobject, ezcontentobject_tree WHERE ezcontentobject.' . $like
                                                     . ' AND ezcontentobject.id=ezcontentobject_tree.contentobject_id' . ( $class ? " AND ezcontentobject.contentclass_id=$class" : '' )
                                                     . ' ORDER BY ezcontentobject.id' );
                    if ( $maxRows === 2 )
                        $this->assertFalse( $joined );
                    else
                        $this->assertSame( $expected, array_map( 'intval', array_column( $joined, 'node_id' ) ), $condition );
                }
            }
        }
        finally
        {
            $settings->setValue( null, $saved );
            if ( $before === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                $GLOBALS['eZDBGlobalInstance'] = $before;
        }
    }
}
