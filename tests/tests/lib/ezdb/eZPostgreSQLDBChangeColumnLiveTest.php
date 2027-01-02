<?php
/**
 * A column changed by the schema handler (eZPgsqlSchema::generateAlterFieldSql()) in a table that has rows, on a real
 * PostgreSQL server.
 *
 *  PC-01 - integer to bigint, NOT NULL with a default: the statements run, the values stay, NOT NULL and the default are set
 *  PC-02 - a column that had NULLs becomes NOT NULL: those rows get the default
 *  PC-03 - a column that may be NULL keeps its NULLs
 *  PC-04 - the primary key and the indexes of a changed column stay
 *  PC-05 - a text too long for the new length: an error, and the text stays whole
 *  PC-06 - a column another one is computed from: no statement, and the sentence names the computed column
 *  PC-08 - an index replaced by a unique one: with two equal values the old one stays
 *  PC-07 - the reader names a partial index, an index on an expression and a computed column
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZPostgreSQLDBChangeColumnLiveTest extends ezpDatabaseTestCase
{
    protected $insertDefaultData = false;

    protected function setUp(): void
    {
        if ( ezpTestRunner::dsn()->dbsyntax !== 'postgresql' )
            self::markTestSkipped( 'No PostgreSQL server: start tests/runtests.php with the --dsn of one' );
        parent::setUp();
        $this->sharedFixture->query( 'DROP TABLE IF EXISTS exp_change_column' );
        $this->sharedFixture->query( 'CREATE TABLE exp_change_column ( id integer PRIMARY KEY, number integer DEFAULT 0 NOT NULL, note integer )' );
        $this->sharedFixture->query( 'INSERT INTO exp_change_column VALUES ( 1, 10, NULL ), ( 2, 2147483647, 5 )' );
    }

    protected function tearDown(): void
    {
        $this->sharedFixture->query( 'DROP TABLE IF EXISTS exp_change_column' );
        parent::tearDown();
    }

    private function change( $column, array $def )
    {
        $db = $this->sharedFixture;
        $handler = new eZPgsqlSchema( array( 'instance' => $db, 'schema' => array() ) );
        expUpgradeCatalog::execute( $db, $handler->generateAlterFieldSql( 'exp_change_column', $column, $def, array() ) );
        return $db->arrayQuery( "SELECT data_type, is_nullable, column_default FROM information_schema.columns
                                 WHERE table_name = 'exp_change_column' AND column_name = '$column'" )[0];
    }

    private function values( $column )
    {
        return $this->sharedFixture->arrayQuery( "SELECT $column AS v FROM exp_change_column ORDER BY id", array( 'column' => 'v' ) );
    }

    /** PC-01 */
    public function testNotNullColumnInATableWithRows()
    {
        $column = $this->change( 'number', array( 'type' => 'bigint', 'length' => 20, 'not_null' => '1', 'default' => '0' ) );
        $this->assertSame( array( 'bigint', 'NO' ), array( $column['data_type'], $column['is_nullable'] ) );
        $this->assertStringContainsString( '0', (string)$column['column_default'] );
        $this->assertSame( array( '10', '2147483647' ), $this->values( 'number' ) );
    }

    /** PC-02 */
    public function testNullsGetTheDefaultWhenTheColumnBecomesNotNull()
    {
        $column = $this->change( 'note', array( 'type' => 'bigint', 'length' => 20, 'not_null' => '1', 'default' => '7' ) );
        $this->assertSame( 'NO', $column['is_nullable'] );
        $this->assertSame( array( '7', '5' ), $this->values( 'note' ) );
    }

    /** PC-04 */
    public function testKeysAndIndexesStay()
    {
        $db = $this->sharedFixture;
        $db->query( 'CREATE INDEX exp_change_column_number ON exp_change_column (number, note)' );
        $list = "SELECT indexname, indexdef FROM pg_indexes WHERE tablename = 'exp_change_column' ORDER BY 1";
        $before = $db->arrayQuery( $list );
        $this->assertCount( 2, $before );
        $big = array( 'type' => 'bigint', 'length' => 20, 'not_null' => '1', 'default' => '0' );
        $this->assertSame( 'bigint', $this->change( 'id', $big )['data_type'] );
        $this->assertSame( 'bigint', $this->change( 'number', $big )['data_type'] );
        $this->assertSame( $before, $db->arrayQuery( $list ) );
    }

    /** PC-05 */
    public function testATextThatIsTooLongIsNotCut()
    {
        $db = $this->sharedFixture;
        $db->query( 'ALTER TABLE exp_change_column ADD COLUMN words varchar(20)' );
        $db->query( "UPDATE exp_change_column SET words = 'twelve chars'" );
        try
        {
            $this->change( 'words', array( 'type' => 'varchar', 'length' => 5, 'default' => null ) );
            $this->fail( 'PostgreSQL has to refuse it' );
        }
        catch ( PHPUnit\Framework\AssertionFailedError $e )
        {
            throw $e;
        }
        catch ( Throwable $e )
        {
            $this->assertStringContainsString( 'too long', $e->getMessage() );
        }
        $this->assertSame( array( 'twelve chars', 'twelve chars' ), $this->values( 'words' ) );
    }

    /** PC-08 */
    public function testTheOldIndexStaysWhenTheNewOneCannotBeMade()
    {
        $db = $this->sharedFixture;
        $db->query( 'ALTER TABLE exp_change_column ADD COLUMN login varchar(20) DEFAULT \'same\'' );
        $db->query( 'CREATE INDEX exp_change_column_login ON exp_change_column (login)' );
        $handler = new eZPgsqlSchema( array( 'instance' => $db, 'schema' => array() ) );
        $sql = $handler->generateUpgradeFile( array( 'table_changes' => array( 'exp_change_column' => array(
            'changed_indexes' => array( 'exp_change_column_login' => array( 'type' => 'unique', 'fields' => array( 'login' ) ) ) ) ) ) );
        $refused = false;
        try
        {
            expUpgradeCatalog::execute( $db, $sql );
        }
        catch ( Throwable $e )
        {
            $refused = true;
        }
        $this->assertTrue( $refused, 'two equal values' );
        $type = function () use ( $handler ) { return $handler->fetchTableIndexes( 'exp_change_column', array( 'sort_indexes' => true ) )['exp_change_column_login']['type']; };
        $this->assertSame( 'non-unique', $type() );
        $db->query( "UPDATE exp_change_column SET login = 'other' WHERE id = 1" );
        expUpgradeCatalog::execute( $db, $sql );
        $this->assertSame( 'unique', $type() );
    }

    /** PC-06, PC-07 */
    public function testComputedColumnsAndOtherIndexes()
    {
        $db = $this->sharedFixture;
        if ( (int)$db->arrayQuery( 'SHOW server_version_num' )[0]['server_version_num'] < 120000 )
            $this->markTestSkipped( 'Computed columns came with PostgreSQL 12' );
        $db->query( 'ALTER TABLE exp_change_column ADD COLUMN twice integer GENERATED ALWAYS AS (note * 2) STORED' );
        $db->query( 'CREATE INDEX exp_change_column_part ON exp_change_column (note) WHERE note > 3' );
        $db->query( 'CREATE INDEX exp_change_column_abs ON exp_change_column (abs(note))' );
        $handler = new eZPgsqlSchema( array( 'instance' => $db, 'schema' => array() ) );
        $sql = $handler->generateAlterFieldSql( 'exp_change_column', 'note', array( 'type' => 'bigint', 'length' => 20, 'default' => null ), array() );
        $this->assertSame( array(), expUpgradeCatalog::statements( $sql ) );
        $this->assertStringContainsString( '(twice)', $sql );
        $this->assertNotSame( array(), expUpgradeCatalog::statements( $handler->generateAlterFieldSql( 'exp_change_column', 'number', array( 'type' => 'bigint', 'length' => 20, 'default' => null ), array() ) ) );

        $kind = eZDBSchemaInterface::ENGINE_KIND;
        $indexes = $handler->fetchTableIndexes( 'exp_change_column', array( 'sort_indexes' => true, 'engine_kind' => true ) );
        $this->assertSame( 'partial', $indexes['exp_change_column_part'][$kind] );
        $this->assertSame( 'expression', $indexes['exp_change_column_abs'][$kind] );
        $this->assertArrayNotHasKey( $kind, $indexes['PRIMARY'] );
        $fields = $handler->fetchTableFields( 'exp_change_column', array( 'sort_columns' => true, 'engine_kind' => true ) );
        $this->assertSame( 'computed', $fields['twice'][$kind] );
        $this->assertArrayNotHasKey( $kind, $fields['note'] );
    }

    /** PC-03 */
    public function testNullsStayWhereTheyAreAllowed()
    {
        $column = $this->change( 'note', array( 'type' => 'bigint', 'length' => 20, 'not_null' => 0, 'default' => null ) );
        $this->assertSame( array( 'bigint', 'YES' ), array( $column['data_type'], $column['is_nullable'] ) );
        $this->assertSame( array( null, '5' ), $this->values( 'note' ) );
    }
}
