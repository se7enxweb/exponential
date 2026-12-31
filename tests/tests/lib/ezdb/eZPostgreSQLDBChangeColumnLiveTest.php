<?php
/**
 * A column changed by the schema handler (eZPgsqlSchema::generateAlterFieldSql()) in a table that has rows, on a real
 * PostgreSQL server.
 *
 *  PC-01 - integer to bigint, NOT NULL with a default: the statements run, the values stay, NOT NULL and the default are set
 *  PC-02 - a column that had NULLs becomes NOT NULL: those rows get the default
 *  PC-03 - a column that may be NULL keeps its NULLs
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

    /** PC-03 */
    public function testNullsStayWhereTheyAreAllowed()
    {
        $column = $this->change( 'note', array( 'type' => 'bigint', 'length' => 20, 'not_null' => 0, 'default' => null ) );
        $this->assertSame( array( 'bigint', 'YES' ), array( $column['data_type'], $column['is_nullable'] ) );
        $this->assertSame( array( null, '5' ), $this->values( 'note' ) );
    }
}
