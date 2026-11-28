<?php
/**
 * The InterBase profile of the Firebird driver (expInterBaseDialect, expInterBaseSchema), without a server.
 *
 *  IB-01 - Paging as ROWS: the kernel's LIMIT, arrayQuery()'s limit and offset, an offset without limit; FOR UPDATE
 *          without WITH LOCK; paging inside a sub-select left alone
 *  IB-02 - What InterBase lacks raises expDBUnsupportedException: upsert, group concat, unix time, MD5, bit masks
 *  IB-03 - Versions: InterBase 2017 and 2020 supported in the profile, older not; Firebird still Firebird
 *  IB-04 - The driver: Profile=auto switches on an InterBase server, Profile=interbase always; statements and
 *          arrayQuery() go out as ROWS; lastSerialID() reads the generator
 *  IB-05 - The schema handler: NUMERIC(18,0), BLOB SUB_TYPE 1/0, CREATE GENERATOR, a trigger with GEN_ID() and no
 *          context variables, descriptions through the system tables instead of COMMENT ON
 *  IB-06 - Data table connections: Engine=interbase is the firebird engine with the profile interbase; the profiles
 *          of the Firebird and ASE engines are kept, an unknown one dropped
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expFirebirdTestKit.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('firebird')]
class expInterBaseTest extends PHPUnit\Framework\TestCase
{
    private $saved;

    protected function setUp(): void
    {
        $this->saved = expFirebirdTestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        expFirebirdTestKit::restoreDebug( $this->saved );
    }

    public function testPaging()
    {
        $this->assertSame( "SELECT id FROM t ORDER BY id\nROWS 10", expInterBaseDialect::rewrite( 'SELECT id FROM t ORDER BY id LIMIT 10' ) );
        $this->assertSame( "SELECT id FROM t ORDER BY id\nROWS 21 TO 30", expInterBaseDialect::rewrite( 'SELECT id FROM t ORDER BY id LIMIT 20, 10' ) );
        $this->assertSame( "SELECT id FROM t ORDER BY id\nROWS 21 TO 30", expInterBaseDialect::rewrite( 'SELECT id FROM t ORDER BY id LIMIT 10 OFFSET 20' ) );
        $this->assertSame( "SELECT id FROM t\nROWS 6 TO 8", expInterBaseDialect::applyLimit( 'SELECT id FROM t', 3, 5 ) );
        $this->assertSame( "SELECT id FROM t\nROWS 6 TO " . PHP_INT_MAX, expInterBaseDialect::applyLimit( 'SELECT id FROM t', false, 5 ) );
        $this->assertNull( expInterBaseDialect::applyLimit( 'SELECT id FROM t', 0 ) );
        $this->assertSame( 'SELECT id FROM t WHERE id = 1 FOR UPDATE', expInterBaseDialect::rewrite( 'SELECT id FROM t WHERE id = 1 FOR UPDATE' ) );
        $this->assertSame( 'SELECT id FROM t FOR UPDATE', expInterBaseDialect::forUpdate( 'SELECT id FROM t' ) );
        $this->assertSame( "SELECT id FROM t\nROWS 2 FOR UPDATE", expInterBaseDialect::applyLimit( 'SELECT id FROM t FOR UPDATE', 2 ) );
        // a literal that looks like paging is no paging
        $this->assertSame( "SELECT 'OFFSET 1 ROWS' AS x FROM RDB\$DATABASE", expInterBaseDialect::rewrite( "SELECT 'OFFSET 1 ROWS' AS x" ) );
    }

    public static function unsupported()
    {
        return array(
            'upsert' => array( function () { return expInterBaseDialect::upsert( 't', array( 'id' => 1 ), array( 'id' ) ); } ),
            'group concat' => array( function () { return expInterBaseDialect::groupConcat( 'name' ); } ),
            'unix time' => array( function () { return expInterBaseDialect::unixTimestamp(); } ),
            'from unix time' => array( function () { return expInterBaseDialect::fromUnixTimestamp( '0' ); } ),
            'md5' => array( function () { return expInterBaseDialect::md5( 'x' ); } ),
            'bit and' => array( function () { return expInterBaseDialect::bitAnd( 'a', '1' ); } ),
            'bit or' => array( function () { return expInterBaseDialect::bitOr( 'a', '1' ); } ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unsupported')]
    public function testUnsupported( callable $call )
    {
        $this->expectException( expDBUnsupportedException::class );
        $call();
    }

    public function testVersions()
    {
        $ib2020 = expInterBaseDialect::describeVersion( 'WI-V14.1.0.319 InterBase 2020' );
        $this->assertSame( array( 'InterBase 14.1.0.319', true ), array( $ib2020['name'], $ib2020['supported'] ) );
        $this->assertTrue( expInterBaseDialect::describeVersion( 'LI-V13.0.0.129' )['supported'] );
        $this->assertFalse( expInterBaseDialect::describeVersion( 'WI-V12.0.1.0 InterBase XE7' )['supported'] );
        $fb = expInterBaseDialect::describeVersion( 'LI-V5.0.4.1812 Firebird 5.0' );
        $this->assertSame( array( 'Firebird 5.0', true ), array( $fb['name'], $fb['supported'] ) );
        // the Firebird profile still refuses InterBase
        $this->assertFalse( expFirebirdDialect::describeVersion( 'WI-V14.1.0.319 InterBase 2020' )['supported'] );
    }

    public function testDriverProfile()
    {
        $t = new expFirebirdFakeTransport();
        $t->version = 'LI-V14.1.0.319 InterBase 2020';
        $db = expFirebirdTestKit::driver( $t );
        $this->assertTrue( $db->isInterBase() );
        $this->assertTrue( $db->ServerInfo['supported'] );
        $db->query( 'SELECT id FROM t LIMIT 5' );
        $this->assertSame( array( "SELECT id FROM t\nROWS 5" ), $t->sent( '/ROWS/' ) );
        $t->on( '/ROWS 3 TO 4/', array( array( 'id' => 3 ), array( 'id' => 4 ) ) );
        $this->assertSame( array( 2 => array( 'id' => 3 ), 3 => array( 'id' => 4 ) ), $db->arrayQuery( 'SELECT id FROM t ORDER BY id', array( 'limit' => 2, 'offset' => 2 ) ) );
        $t->on( '/GEN_ID\(S_EZX, 0\)/', array( array( 'id' => '42' ) ) );
        $this->assertSame( 42, $db->lastSerialID( 'ezx', 'id' ) );
        $this->assertFalse( $db->lastSerialID() );
        $this->assertSame( "SELECT id FROM t\nROWS 2", $db->sqlLimit( 'SELECT id FROM t', 2 ) );
        $this->expectException( expDBUnsupportedException::class );
        $db->sqlUpsert( 't', array( 'id' => 1 ), array( 'id' ) );
    }

    public function testFirebirdStaysFirebird()
    {
        $t = new expFirebirdFakeTransport();
        $db = expFirebirdTestKit::driver( $t );
        $this->assertFalse( $db->isInterBase() );
        $forced = expFirebirdTestKit::driver( new expFirebirdFakeTransport(), array( 'Profile' => 'interbase' ) );
        $this->assertTrue( $forced->isInterBase() );
        $pinned = new expFirebirdFakeTransport();
        $pinned->version = 'WI-V14.1.0.319 InterBase 2020';
        $this->assertFalse( expFirebirdTestKit::driver( $pinned, array( 'Profile' => 'firebird' ) )->isInterBase() );
    }

    public function testSchema()
    {
        $handler = new expInterBaseSchema( array( 'instance' => null ) );
        $this->assertSame( 'NUMERIC(18,0)', $handler->convertFromStandardType( 'bigint' ) );
        $this->assertSame( 'BLOB SUB_TYPE 1', $handler->convertFromStandardType( 'longtext' ) );
        $this->assertSame( 'BLOB SUB_TYPE 0', $handler->convertFromStandardType( 'blob' ) );
        $this->assertSame( 'VARCHAR(100)', $handler->convertFromStandardType( 'varchar', 100 ) );
        $sql = $handler->generateTableSQLList( 'ezx', array( 'fields' => array( 'id' => array( 'type' => 'auto_increment', 'default' => false ),
                                                                                  'name' => array( 'type' => 'varchar', 'length' => 50, 'not_null' => '1', 'default' => '' ) ),
                                                     'indexes' => array( 'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'id' ) ) ) ), array(), false );
        $all = implode( "\n", $sql );
        $this->assertStringContainsString( 'CREATE GENERATOR S_EZX', $all );
        $this->assertStringContainsString( 'GEN_ID(S_EZX, 1)', $all );
        $this->assertStringNotContainsString( 'RDB$SET_CONTEXT', $all );
        $this->assertStringNotContainsString( 'NEXT VALUE FOR', $all );
        $this->assertStringNotContainsString( 'COMMENT ON', $all );
        $this->assertStringContainsString( "UPDATE RDB\$TRIGGERS SET RDB\$DESCRIPTION = 'id' WHERE RDB\$TRIGGER_NAME = 'T_EZX_BI'", $all );
        $this->assertSame( "UPDATE RDB\$RELATION_FIELDS SET RDB\$DESCRIPTION = 'exp:longtext' WHERE RDB\$RELATION_NAME = 'EZX' AND RDB\$FIELD_NAME = 'NAME';",
                           expInterBaseSchema::interBaseStatement( "COMMENT ON COLUMN ezx.name IS 'exp:longtext';" ) );
        $this->assertSame( "UPDATE RDB\$INDICES SET RDB\$DESCRIPTION = 'exp:index:a' WHERE RDB\$INDEX_NAME = 'EZX_A'",
                           expInterBaseSchema::interBaseStatement( "COMMENT ON INDEX EZX_A IS 'exp:index:a'" ) );
    }

    public function testConnectionProfiles()
    {
        $c = expDataConnections::normalize( array( 'identifier' => 'ib', 'engine' => 'interbase' ) );
        $this->assertSame( array( 'firebird', 'interbase' ), array( $c['engine'], $c['options']['profile'] ) );
        $c = expDataConnections::normalize( array( 'identifier' => 'syb', 'engine' => 'sybase', 'options' => array( 'profile' => 'Sybase' ) ) );
        $this->assertSame( array( 'ase', 'sybase' ), array( $c['engine'], $c['options']['profile'] ) );
        $c = expDataConnections::normalize( array( 'identifier' => 'fb', 'engine' => 'firebird', 'options' => array( 'profile' => 'tidb' ) ) );
        $this->assertSame( 'firebird', $c['engine'] );
        $this->assertArrayNotHasKey( 'profile', $c['options'] );
    }
}
