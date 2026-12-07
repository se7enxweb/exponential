<?php
/**
 * expUserRemovalCleanup: the rows of a removed account in the tables without a removal of their own, removed with the
 * account and, for removals before it, by exp:user:purge-leftovers. Needs no database: a small in-memory database
 * answers the few statements the class sends.
 *
 *  UR-01 every table and column of tables() is in the kernel schema (share/db_schema.dba) or in that of expservices
 *  UR-02 eZUser::removeUser() removes them with the account
 *  UR-03 removeForUser(): one DELETE per table the database has, nothing for an id of 0, missing tables skipped
 *  UR-04 leftovers(): rows whose id names no content object; user groups and existing accounts are kept
 *  UR-05 purgeLeftovers(): a dry run changes nothing, --apply removes exactly the leftovers
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUserRemovalCleanupTest extends PHPUnit\Framework\TestCase
{
    /**
     * An in-memory database with the tables given (table => rows), answering the statements of expUserRemovalCleanup.
     *
     * @param array $tables
     * @return eZDBInterface
     */
    private static function memoryDb( array $tables )
    {
        return new class( $tables ) extends eZDBInterface
        {
            public $tables;
            public $statements = array();
            public function __construct( $tables ) { $this->tables = $tables; }
            function relationList( $relationType = eZDBInterface::RELATION_TABLE ) { return array_map( 'strtoupper', array_keys( $this->tables ) ); }
            function begin() { return true; }
            function commit() { return true; }
            function rollback() { return true; }
            function errorMessage() { return ''; }
            private static function ids( $list ) { return array_map( 'intval', array_map( 'trim', explode( ',', $list ) ) ); }
            function query( $sql, $server = false )
            {
                $this->statements[] = $sql;
                if ( preg_match( '/^DELETE FROM (\w+) WHERE (\w+) = (\d+)$/', $sql, $m ) )
                    $ids = array( (int)$m[3] );
                elseif ( preg_match( '/^DELETE FROM (\w+) WHERE (\w+) IN \( ([\d, ]+) \)$/', $sql, $m ) )
                    $ids = self::ids( $m[3] );
                else
                    return false;
                $this->tables[$m[1]] = array_values( array_filter( $this->tables[$m[1]], function ( $row ) use ( $m, $ids ) {
                    return !in_array( (int)$row[$m[2]], $ids, true );
                } ) );
                return true;
            }
            function arrayQuery( $sql, $params = array(), $server = false )
            {
                $this->statements[] = $sql;
                if ( preg_match( '/^SELECT DISTINCT (\w+) AS id FROM (\w+) WHERE \1 > 0$/', $sql, $m ) )
                {
                    $ids = array();
                    foreach ( $this->tables[$m[2]] as $row )
                        if ( (int)$row[$m[1]] > 0 )
                            $ids[(int)$row[$m[1]]] = array( 'id' => (int)$row[$m[1]] );
                    return array_values( $ids );
                }
                if ( preg_match( '/^SELECT id FROM ezcontentobject WHERE id IN \( ([\d, ]+) \)$/', $sql, $m ) )
                {
                    $out = array();
                    foreach ( $this->tables['ezcontentobject'] as $row )
                        if ( in_array( (int)$row['id'], self::ids( $m[1] ), true ) )
                            $out[] = array( 'id' => (int)$row['id'] );
                    return $out;
                }
                return false;
            }
        };
    }

    /** Objects 14 (an account), 12 (a user group) and 40 (an account); 77 and 78 were accounts and are gone */
    private static function site()
    {
        return array(
            'ezcontentobject' => array( array( 'id' => 12 ), array( 'id' => 14 ), array( 'id' => 40 ) ),
            'ezuservisit' => array( array( 'user_id' => 14 ), array( 'user_id' => 40 ), array( 'user_id' => 77 ) ),
            'ezuser_role' => array( array( 'contentobject_id' => 12 ), array( 'contentobject_id' => 77 ), array( 'contentobject_id' => 78 ) ),
            'expusernotif' => array( array( 'owner_id' => 40 ), array( 'owner_id' => 78 ), array( 'owner_id' => 78 ), array( 'owner_id' => 0 ) ),
            'ezprest_token' => array( array( 'user_id' => 77 ) ),
        );
    }

    /** UR-01 */
    public function testEveryTableAndColumnIsInASchema()
    {
        $root = __DIR__ . '/../../../../..';
        $columns = array();
        foreach ( array( '/share/db_schema.dba', '/extension/expservices/share/db_schema.dba' ) as $file )
        {
            $schema = null;
            include $root . $file;
            foreach ( (array)$schema as $table => $def )
                if ( is_array( $def ) && isset( $def['fields'] ) )
                    $columns[$table] = array_keys( $def['fields'] );
        }
        foreach ( expUserRemovalCleanup::tables() as $table => $column )
        {
            $this->assertArrayHasKey( $table, $columns, "$table is a table of the kernel or of expservices" );
            $this->assertContains( $column, $columns[$table], "$table.$column" );
        }
    }

    /** UR-02 */
    public function testRemoveUserRemovesThemWithTheAccount()
    {
        $code = file_get_contents( __DIR__ . '/../../../../../kernel/classes/datatypes/ezuser/ezuser.php' );
        $start = strpos( $code, 'static function removeUser(' );
        $this->assertNotFalse( $start );
        $body = substr( $code, $start, strpos( $code, 'eZPersistentObject::removeObject( eZUser::definition()', $start ) - $start );
        $this->assertStringContainsString( 'expUserRemovalCleanup::removeForUser( $userID );', $body, 'before the account row itself' );
    }

    /** UR-03 */
    public function testRemoveForUser()
    {
        $db = self::memoryDb( self::site() );
        $done = expUserRemovalCleanup::removeForUser( 40, $db );
        $this->assertSame( array( 'ezuservisit' => true, 'ezuser_role' => true, 'expusernotif' => true, 'ezprest_token' => true ), $done,
                           'the tables the database has, in the order of tables(); the others are skipped' );
        $this->assertSame( array( array( 'user_id' => 14 ), array( 'user_id' => 77 ) ), $db->tables['ezuservisit'] );
        $this->assertSame( 3, count( $db->tables['expusernotif'] ) );
        foreach ( $db->statements as $sql )
            $this->assertMatchesRegularExpression( '/^DELETE FROM \w+ WHERE \w+ = 40$/', $sql );

        $db = self::memoryDb( self::site() );
        $this->assertSame( array(), expUserRemovalCleanup::removeForUser( 0, $db ) );
        $this->assertSame( array(), $db->statements );
    }

    /** UR-04 */
    public function testLeftovers()
    {
        $db = self::memoryDb( self::site() );
        $this->assertSame( array(
            'ezuservisit' => array( 'column' => 'user_id', 'ids' => array( 77 ) ),
            'ezuser_role' => array( 'column' => 'contentobject_id', 'ids' => array( 77, 78 ) ),
            'expusernotif' => array( 'column' => 'owner_id', 'ids' => array( 78 ) ),
            'ezprest_token' => array( 'column' => 'user_id', 'ids' => array( 77 ) ),
        ), expUserRemovalCleanup::leftovers( $db ), 'the group 12 keeps its role, 14 and 40 their rows, 0 is no account' );
    }

    /** UR-05 */
    public function testPurgeLeftoversDryRunAndApply()
    {
        $db = self::memoryDb( self::site() );
        $before = $db->tables;
        $r = expUserRemovalCleanup::purgeLeftovers( false, $db );
        $this->assertFalse( $r['applied'] );
        $this->assertSame( array( 77, 78 ), $r['accounts'] );
        $this->assertSame( array( 'ezuservisit' => 1, 'ezuser_role' => 2, 'expusernotif' => 1, 'ezprest_token' => 1 ), $r['tables'] );
        $this->assertCount( 4, $r['changes'] );
        $this->assertStringContainsString( 'remove the rows of 2 removed account(s) from ezuser_role (contentobject_id)', $r['changes'][1] );
        $this->assertSame( $before, $db->tables, 'a dry run changes nothing' );

        $r = expUserRemovalCleanup::purgeLeftovers( true, $db );
        $this->assertTrue( $r['applied'] );
        $this->assertSame( array(), $r['errors'] );
        $this->assertSame( array( array( 'user_id' => 14 ), array( 'user_id' => 40 ) ), $db->tables['ezuservisit'] );
        $this->assertSame( array( array( 'contentobject_id' => 12 ) ), $db->tables['ezuser_role'] );
        $this->assertSame( array( array( 'owner_id' => 40 ), array( 'owner_id' => 0 ) ), $db->tables['expusernotif'] );
        $this->assertSame( array(), $db->tables['ezprest_token'] );

        $again = expUserRemovalCleanup::purgeLeftovers( true, $db );
        $this->assertSame( array(), $again['changes'], 'nothing left the second time' );
        $this->assertFalse( $again['applied'] );
    }
}
