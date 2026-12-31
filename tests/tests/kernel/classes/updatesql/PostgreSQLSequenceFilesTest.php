<?php
/**
 * A database made from the SQL files gets its rows with their ids, so every sequence has to be moved past them
 * afterwards. kernel/sql/postgresql/setval.sql does that. A sequence without a line there starts at 1, and the first new
 * row fails with a duplicate key when the clean data already has that id, as it was with object states. Every column of
 * the kernel schema that takes its value from a sequence has to be in setval.sql and in sequence.sql.template. Reads the
 * files only; needs no database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group updatesql
 */

use PHPUnit\Framework\Attributes\DataProvider;

#[\PHPUnit\Framework\Attributes\Group('updatesql')]
class PostgreSQLSequenceFilesTest extends PHPUnit\Framework\TestCase
{
    private static function read( $file )
    {
        return (string)file_get_contents( dirname( __DIR__, 5 ) . '/kernel/sql/postgresql/' . $file );
    }

    /**
     * array( table, column, sequence ) of every column that takes its value from a sequence.
     */
    private static function sequenceColumns()
    {
        preg_match_all( '/^CREATE TABLE (\w+) \((.*?)^\);/ms', self::read( 'kernel_schema.sql' ), $tables, PREG_SET_ORDER );
        $result = array();
        foreach ( $tables as $table )
        {
            preg_match_all( "/^\s*(\w+) .*nextval\('(\w+)'/m", $table[2], $columns, PREG_SET_ORDER );
            foreach ( $columns as $column )
                $result[] = array( $table[1], $column[1], $column[2] );
        }
        return $result;
    }

    public function testEverySequenceOfTheSchemaBelongsToAColumn()
    {
        preg_match_all( '/^CREATE SEQUENCE (\w+)/m', self::read( 'kernel_schema.sql' ), $sequences );
        $this->assertNotEmpty( $sequences[1] );
        $this->assertEqualsCanonicalizing( $sequences[1], array_column( self::sequenceColumns(), 2 ) );
    }

    public static function files()
    {
        return array(
            'setval.sql' => array( 'setval.sql', "SELECT setval('%3\$s',max(%2\$s)+1) FROM %1\$s;" ),
            'sequence.sql.template' => array( 'sequence.sql.template', "SELECT setval('%3\$s', max(%2\$s)) , '%1\$s' as tablename FROM %1\$s;" ),
        );
    }

    #[DataProvider('files')]
    public function testEverySequenceIsMovedPastTheRows( $file, $line )
    {
        // "setval('x_seq', max(id)+1)" and "setval('x_seq',max(id)+1)" are the same
        $text = str_replace( ' ', '', self::read( $file ) );
        $missing = array();
        foreach ( self::sequenceColumns() as $column )
        {
            if ( !str_contains( $text, str_replace( ' ', '', vsprintf( $line, $column ) ) ) )
                $missing[] = $column[2];
        }
        $this->assertSame( array(), $missing, "$file has no line for these sequences" );
    }
}
