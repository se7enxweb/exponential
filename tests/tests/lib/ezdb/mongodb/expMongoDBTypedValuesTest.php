<?php
/**
 * The type a value gets on MongoDB follows the declared column, without a server:
 *
 *  - expMongoSchema::typedValue(): the installer's data
 *  - expMongoDB::textValueVariants(), counterName() and textColumnMayHoldNumbers()
 *  - the WHERE translation of a text column compared with a text that looks like a number
 *  - bin/mongodb/mysql2ndjson.py: the _id of an exported row is its whole primary key
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb
 */

require_once __DIR__ . '/stubs.php';

#[\PHPUnit\Framework\Attributes\Group('mongodb')]
class expMongoDBTypedValuesTest extends PHPUnit\Framework\TestCase
{
    public function testTheDeclaredTypeDecides()
    {
        if ( !class_exists( 'expMongoSchema' ) )
            $this->markTestSkipped( 'the autoloads are not generated' );
        foreach ( array( array( '2024', 'varchar', '2024' ), array( '007', 'longtext', '007' ), array( 5, 'varchar', '5' ), array( null, 'varchar', null ),
                         array( '5', 'int', 5 ), array( '5', 'auto_increment', 5 ), array( '', 'int', '' ), array( '1.50', 'decimal', 1.5 ), array( '3', 'float', 3.0 ),
                         array( '5', null, 5 ), array( '007', null, '007' ), array( '1.50', null, '1.50' ), array( '1.5', null, 1.5 ), array( '1e3', null, '1e3' ) ) as $case )
            $this->assertSame( $case[2], expMongoSchema::typedValue( $case[0], $case[1], 'name' ), json_encode( $case ) );
        // a text column that refers to an id is written and searched as a number by its class; a remote id is a text
        $this->assertSame( 14, expMongoSchema::typedValue( '14', 'varchar', 'user_id' ) );
        $this->assertSame( '14', expMongoSchema::typedValue( '14', 'varchar', 'remote_id' ) );
        $this->assertSame( '14', expMongoSchema::typedValue( '14', 'varchar', 'parent_remote_id' ) );
    }

    public function testAUniqueIndexHoldsOnlyRowsWithAValueWhereNullIsAllowed()
    {
        $schema = array();
        include 'share/db_schema.dba';
        $this->assertSame( array( 'remote_id' => array( '$gte' => '' ) ), expMongoDB::uniqueIndexFilter( array( 'remote_id' ), $schema['ezcontentobject']['fields'] ) );
        $this->assertSame( array( 'workflow_process_id' => array( '$gte' => -INF ) ), expMongoDB::uniqueIndexFilter( array( 'workflow_process_id' ), $schema['ezmodule_run']['fields'] ) );
        $this->assertSame( array( 'client_id' => array( '$gte' => '' ) ), expMongoDB::uniqueIndexFilter( array( 'client_id', 'version' ), $schema['ezprest_clients']['fields'] ) );
        $this->assertSame( array(), expMongoDB::uniqueIndexFilter( array( 'login' ), $schema['ezuser']['fields'] ) );
        $this->assertSame( array( 'a' => array( 'type' => 'varchar' ), 'b' => array( 'type' => 'int' ) ),
            expMongoDB::parseCreateTableNullable( "id int NOT NULL, a varchar(9) DEFAULT NULL, b int(11), c varchar(9) DEFAULT '', d datetime, UNIQUE KEY a ( a )" ) );
    }

    public function testOneCounterNamePerTable()
    {
        $this->assertSame( 'ezkeyword', expMongoDB::counterName( 'ezkeyword.id' ) );
        $this->assertSame( 'ezpreferences', expMongoDB::counterName( 'ezpreferences' ) );
        $this->assertSame( 'ezurlalias_ml', expMongoDB::counterName( 'ezurlalias_ml.id' ) );
        $this->assertSame( 'ezcontentobject.id', expMongoDB::counterName( 'ezcontentobject.id' ) );
        $this->assertSame( 'ezkeyword_attribute_link.id', expMongoDB::counterName( 'ezkeyword_attribute_link.id' ) );
    }

    public function testATextColumnIsComparedWithTheTextAndTheNumberAnInstallerMadeOfIt()
    {
        $values = array( 'DeclaredColumns' => array( 'ezuser' => array( 'login' => array( 'type' => 'varchar', 'not_null' => true, 'default' => '' ),
                                                                        'contentobject_id' => array( 'type' => 'int', 'not_null' => true, 'default' => 0 ) ) ),
                         'NumericColumns' => array( 'ezuser' => array( 'contentobject_id' => 'int' ) ) );
        $saved = array();
        foreach ( $values as $name => $value )
        {
            $property = new ReflectionProperty( 'expMongoDB', $name );
            if ( PHP_VERSION_ID < 80100 )
                $property->setAccessible( true );
            $saved[$name] = $property->getValue();
            $property->setValue( null, $value );
        }
        try
        {
            $method = new ReflectionMethod( 'expMongoDB', 'parseWhereClause' );
            if ( PHP_VERSION_ID < 80100 )
                $method->setAccessible( true );
            $where = function ( $sql ) use ( $method ) { return $method->invoke( new expMongoDBTestable(), $sql, 'ezuser' ); };
            $this->assertSame( array( 'login' => array( '$in' => array( '2024', 2024 ) ) ), $where( "login = '2024'" ) );
            $this->assertSame( array( 'login' => '007' ), $where( "login = '007'" ) );
            $this->assertSame( array( 'login' => array( '$in' => array( 'a', '5', 5 ) ) ), $where( "login IN ( 'a', '5' )" ) );
            $this->assertSame( array( 'contentobject_id' => 14 ), $where( "contentobject_id = '14'" ) );
        }
        finally
        {
            foreach ( $saved as $name => $value )
            {
                $property = new ReflectionProperty( 'expMongoDB', $name );
                if ( PHP_VERSION_ID < 80100 )
                    $property->setAccessible( true );
                $property->setValue( null, $value );
            }
        }
    }

    public function testAnExportedRowIsKeyedByItsWholePrimaryKey()
    {
        exec( 'python3 --version 2>&1', $output, $status );
        if ( $status !== 0 )
            $this->markTestSkipped( 'needs python3' );
        $code = 'import sys, json; sys.dont_write_bytecode = True; sys.path.insert(0, "bin/mongodb"); import mysql2ndjson as m; '
              . 'print(json.dumps([m.cast_row({"id": 5, "version": 2}, ["id", "version"])["_id"], m.cast_row({"id": 5, "version": 3}, ["id", "version"])["_id"], '
              . 'm.cast_row({"id": 5, "name": "2024"}, ["id"]), "_id" in m.cast_row({"name": "x"}, [])]))';
        $output = array();
        exec( 'python3 -c ' . escapeshellarg( $code ) . ' 2>&1', $output, $status );
        $this->assertSame( 0, $status, implode( "\n", $output ) );
        $this->assertSame( array( '5-2', '5-3', array( 'id' => 5, 'name' => '2024', '_id' => 5 ), false ), json_decode( $output[0], true ) );
    }

    /** A price is a number, a text column with the name of an integer field (the version "1.10" of a package) stays a text */
    public function testAnExportedValueKeepsItsType()
    {
        exec( 'python3 --version 2>&1', $output, $status );
        if ( $status !== 0 )
            $this->markTestSkipped( 'needs python3' );
        $code = 'import sys, json, decimal, datetime; sys.dont_write_bytecode = True; sys.path.insert(0, "bin/mongodb"); import mysql2ndjson as m, fixup_ndjson as f; '
              . 'print(json.dumps([m.cast_row({"value": decimal.Decimal("12.50"), "day": datetime.date(2026, 1, 2)}, []), f.fixup({"version": "1.10"}, "ezpackage"), '
              . 'f.fixup({"version": "2"}, "ezpackage"), f.fixup({"version": "2", "status": 1}, "ezcontentobject_version"), f.fixup({"version": "1.10"}, "of_an_extension"), '
              . 'f.fixup({"keyword": "NULL", "class_id": None, "status": "NULL"}, "ezkeyword"), '
              . '{t: sorted(c) for t, c in f.TEXT_FIELDS.items()}, sorted(f.INT_FIELDS)]))';
        $output = array();
        exec( 'python3 -c ' . escapeshellarg( $code ) . ' 2>&1', $output, $status );
        $this->assertSame( 0, $status, implode( "\n", $output ) );
        $answer = json_decode( $output[0], true );
        $this->assertSame( array( array( 'value' => 12.5, 'day' => '2026-01-02' ), array( 'version' => '1.10' ), array( 'version' => '2' ),
                                  array( 'version' => 2, 'status' => 1 ), array( 'version' => '1.10' ), array( 'keyword' => 'NULL' ) ), array_slice( $answer, 0, 6 ) );

        // the list of the script is the one of the kernel schema
        $schema = array();
        include 'share/db_schema.dba';
        $texts = array();
        foreach ( $schema as $table => $definition )
            foreach ( isset( $definition['fields'] ) ? $definition['fields'] : array() as $column => $field )
                if ( in_array( $column, $answer[7], true ) && in_array( $field['type'], array( 'char', 'varchar', 'longtext' ), true ) )
                    $texts[$table][] = $column;
        ksort( $texts );
        ksort( $answer[6] );
        $this->assertSame( $texts, $answer[6] );
    }
}
