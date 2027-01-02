<?php
/**
 * Every column share/db_schema.dba has and a released schema did not have is added by an upgrade step. A table that is
 * missing as a whole is created by 6.0.15-kernel-tables (expUpgradeKernelTablesTest); a column added to a table the
 * database already has needs a step that names it in fields(), or exp:upgrade:database leaves it out and only new
 * installations get it.
 *
 * fixtures/schema-columns-<version>.json has the tables and columns of share/db_schema.dba in that release. Reads
 * files only; needs no database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\Attributes\DataProvider;

class expUpgradeSchemaColumnsTest extends PHPUnit\Framework\TestCase
{
    private static $root;

    public static function setUpBeforeClass(): void
    {
        self::$root = dirname( __DIR__, 5 );
        foreach ( array( 'expupgradestep', 'expupgradebasestep', 'expupgradeschemastep', 'expupgradetableinstallerstep', 'expupgradescriptstep', 'expupgraderecord' ) as $f )
            require_once self::$root . "/kernel/classes/upgrade/$f.php";
    }

    /** @return array version => the released schema, table => column names */
    public static function releasedSchemas()
    {
        $schemas = array();
        foreach ( glob( __DIR__ . '/fixtures/schema-columns-*.json' ) as $file )
            $schemas[substr( basename( $file, '.json' ), strlen( 'schema-columns-' ) )] = array( json_decode( file_get_contents( $file ), true ) );
        return $schemas;
    }

    /** @return array table => column names of share/db_schema.dba */
    private static function currentSchema()
    {
        $schema = array();
        include self::$root . '/share/db_schema.dba';
        unset( $schema['_info'] );
        return array_map( function ( $table ) { return array_keys( $table['fields'] ); }, $schema );
    }

    /** @return array table => columns the registered steps add, without the optional ones, which run only when named */
    private static function columnsOfTheSteps()
    {
        preg_match_all( '/^StepList\[\]=(\w+)$/m', file_get_contents( self::$root . '/settings/upgrade.ini' ), $list );
        $columns = array();
        foreach ( $list[1] as $class )
        {
            require_once self::$root . '/kernel/classes/upgrade/steps/' . strtolower( $class ) . '.php';
            $step = new $class();
            if ( !$step instanceof expUpgradeSchemaStep || $step->optional() )
                continue;
            foreach ( $step->fields() as $table => $fields )
                $columns[$table] = array_merge( isset( $columns[$table] ) ? $columns[$table] : array(), $fields );
        }
        return $columns;
    }

    /** @return string[] table.column of the columns neither the released schema nor a step has */
    private static function withoutAStep( array $released, array $current, array $steps )
    {
        $missing = array();
        foreach ( array_intersect_key( $current, $released ) as $table => $columns )
            foreach ( array_diff( $columns, $released[$table], isset( $steps[$table] ) ? $steps[$table] : array() ) as $column )
                $missing[] = "$table.$column";
        return $missing;
    }

    #[DataProvider( 'releasedSchemas' )]
    public function testEveryNewColumnHasAStep( array $released )
    {
        $this->assertGreaterThan( 100, count( array_intersect_key( self::currentSchema(), $released ) ), 'the released schema was read' );
        $this->assertSame( array(), self::withoutAStep( $released, self::currentSchema(), self::columnsOfTheSteps() ),
                           'columns of share/db_schema.dba that no upgrade step adds: name them in fields() of a step' );
    }

    public function testAColumnWithoutAStepIsFound()
    {
        $released = array( 'ezorder' => array( 'id' ) );
        $current = array( 'ezorder' => array( 'id', 'siteaccess', 'forgotten' ), 'expnew' => array( 'id' ) );
        $this->assertSame( array( 'ezorder.forgotten' ), self::withoutAStep( $released, $current, array( 'ezorder' => array( 'siteaccess' ) ) ) );
    }
}
