<?php
/**
 * The kernel schema files that are generated from share/db_schema.dba are what the generator writes from it now: a
 * table, column or index that is added there and not in these files is missing in a new installation on that engine.
 *
 *  GF-01 - every generated file, below its leading comment, equals the output of its schema handler
 *  GF-02 - every engine with a kernel_schema.sql is compared here, or its file is written by hand
 *
 * After a change of share/db_schema.dba: bin/php/ezsqldumpschema.php --type=<engine> share/db_schema.dba <file>, and
 * keep the leading comment of the file. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expGeneratedSchemaFilesTest extends PHPUnit\Framework\TestCase
{
    /** engine => schema handler */
    const GENERATED = array( 'ase' => 'expASESchema', 'db2' => 'expDb2Schema', 'duckdb' => 'expDuckDBSchema', 'firebird' => 'expFirebirdSchema',
                             'hana' => 'expHANASchema', 'informix' => 'expInformixSchema', 'monetdb' => 'expMonetDBSchema', 'sqlserver' => 'expSQLServerSchema' );

    /** Their files are written by hand (SQLite: kernel/sql/sqlite/schema.sql) */
    const BY_HAND = array( 'mysql', 'postgresql' );

    /** GF-01 */
    public function testTheFilesAreAsGenerated()
    {
        $root = dirname( __DIR__, 4 );
        foreach ( self::GENERATED as $engine => $class )
        {
            $schema = eZDbSchema::read( $root . '/share/db_schema.dba', true );
            $handler = new $class( $schema + array( 'instance' => expKernelTableSchema::nullDB() ) );
            // MonetDB takes the tables in its own form, the others convert them while writing
            $tables = $engine === 'monetdb' ? $handler->schema( array( 'format' => 'local' ) ) : $schema['schema'];
            $generated = $handler->generateSchemaFile( $tables );
            $file = (string)file_get_contents( "$root/kernel/sql/$engine/kernel_schema.sql" );
            // some handlers write the leading comment themselves
            if ( strpos( $generated, '--' ) !== 0 )
                $file = preg_replace( '/\A(?:--[^\n]*\n)+\n/', '', $file );
            $this->assertSame( '', self::firstDifference( $generated, $file ), "kernel/sql/$engine/kernel_schema.sql is not what $class writes from share/db_schema.dba" );
        }
    }

    /** GF-02 */
    public function testEveryEngineIsKnownHere()
    {
        $engines = array_map( function ( $file ) { return basename( dirname( $file ) ); }, glob( dirname( __DIR__, 4 ) . '/kernel/sql/*/kernel_schema.sql' ) );
        $known = array_merge( array_keys( self::GENERATED ), self::BY_HAND );
        sort( $engines );
        sort( $known );
        $this->assertSame( $known, $engines );
    }

    /** The first line that differs, instead of two files of 100 KB; '' when they are equal */
    private static function firstDifference( $generated, $file )
    {
        if ( $generated === $file )
            return '';
        $a = explode( "\n", $generated );
        $b = explode( "\n", $file );
        for ( $i = 0; ( $a[$i] ?? null ) === ( $b[$i] ?? null ); $i++ );
        return 'line ' . ( $i + 1 ) . ', generated: ' . ( $a[$i] ?? '(end)' ) . ', file: ' . ( $b[$i] ?? '(end)' );
    }
}
