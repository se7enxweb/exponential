<?php
/**
 * The language columns of 32 bits of a PostgreSQL database, without a server: what narrow() makes of the catalog, the
 * message, the statement, the step and the note in the database check. With a server: expContentLanguageColumnsLiveTest.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expContentLanguageColumnsTestDB
{
    public $asked = 0;
    private $name;
    private $rows;

    public function __construct( $name, $rows )
    {
        $this->name = $name;
        $this->rows = $rows;
    }

    public function databaseName()
    {
        return $this->name;
    }

    public function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->asked++;
        return $this->rows;
    }

    public function __call( $name, $arguments )
    {
        return null;
    }
}

class expContentLanguageColumnsTest extends PHPUnit\Framework\TestCase
{
    public function testTheColumnsAreThoseTheSchemaHasAsBigint()
    {
        $schema = expKernelTableSchema::read( dirname( __DIR__, 5 ) . '/share/db_schema.dba' );
        $count = 0;
        foreach ( expContentLanguageColumns::columns() as $table => $columns )
            foreach ( isset( $schema[$table] ) ? $columns : array() as $column )
            {
                $this->assertSame( 'bigint', $schema[$table]['fields'][$column]['type'], "$table.$column" );
                $count++;
            }
        $this->assertSame( 18, $count );
        $this->assertArrayNotHasKey( 'ezworkflow_event', expContentLanguageColumns::columns() );
    }

    public function testNarrow()
    {
        $db = new expContentLanguageColumnsTestDB( 'postgresql', array( array( 'tname' => 'ezcontentobject', 'cname' => 'id' ),
            array( 'tname' => 'ezcontentobject', 'cname' => 'language_mask' ), array( 'tname' => 'ezcontentobject_attribute', 'cname' => 'version' ) ) );
        $this->assertSame( array( 'ezcontentobject' => array( 'language_mask' ) ), expContentLanguageColumns::narrow( $db ), 'only the language columns count' );
        foreach ( array( 'mysql', 'sqlite', 'oracle', 'mongo' ) as $engine )
        {
            $db = new expContentLanguageColumnsTestDB( $engine, array() );
            $this->assertSame( array(), expContentLanguageColumns::narrow( $db ) );
            $this->assertSame( 0, $db->asked, "$engine is not asked" );
        }
    }

    public function testAFailedReadIsNotTakenForWideColumns()
    {
        $this->expectException( RuntimeException::class );
        expContentLanguageColumns::narrow( new expContentLanguageColumnsTestDB( 'postgresql', false ) );
    }

    public function testTheRefusalNamesTheCommand()
    {
        $text = expContentLanguageColumns::refusal( array( 'ezcontentobject' => array( 'language_mask', 'initial_language_id' ), 'ezurlalias_ml' => array( 'lang_mask' ) ) );
        $this->assertStringContainsString( '3 columns of 2 tables', $text );
        $this->assertStringContainsString( expContentLanguageColumns::COMMAND, $text );
    }

    public function testOneStatementForATable()
    {
        $this->assertSame( 'ALTER TABLE ezcobj_state ALTER COLUMN language_mask TYPE bigint, ALTER COLUMN default_language_id TYPE bigint',
                           expContentLanguageColumns::statement( 'ezcobj_state', array( 'language_mask', 'default_language_id' ) ) );
    }

    public function testTheStepRunsOnlyWhenItIsNamed()
    {
        $step = new expUpgradeStepLanguageColumns();
        $this->assertTrue( $step->optional() );
        $this->assertSame( array( 'postgresql' ), $step->engines() );
        $this->assertStringEndsWith( '--only=' . $step->id(), expContentLanguageColumns::COMMAND );
        $this->assertStringContainsString( "\nStepList[]=expUpgradeStepLanguageColumns\n", file_get_contents( dirname( __DIR__, 5 ) . '/settings/upgrade.ini' ) );
    }

    /** The line stays in the check; it says what to do */
    public function testTheDatabaseCheckNamesTheCommand()
    {
        $change = array( 'field-def' => array( 'type' => 'bigint', 'length' => 20, 'not_null' => '1', 'default' => 0 ), 'different-options' => array( 'type' ) );
        $now = array( 'type' => 'int', 'length' => 11, 'not_null' => '1', 'default' => 0 );
        $differences = array( 'table_changes' => array( 'ezcontentobject' => array( 'changed_fields' => array( 'language_mask' => $change, 'owner_id' => $change ) ) ) );
        $current = array( 'ezcontentobject' => array( 'fields' => array( 'language_mask' => $now, 'owner_id' => $now ) ) );
        $items = expSchemaConsistencyReport::fromDifferences( $differences, null, 'postgresql', $current )->result()['tables'][0]['items'];
        $this->assertCount( 2, $items );
        $this->assertStringContainsString( expContentLanguageColumns::COMMAND, $items[0]['detail'] );
        $this->assertSame( 'type', $items[1]['detail'], 'a column without languages has no such note' );
        $items = expSchemaConsistencyReport::fromDifferences( $differences, null, 'mysql', $current )->result()['tables'][0]['items'];
        $this->assertSame( 'type', $items[0]['detail'] );
    }
}
?>
