<?php
/**
 * ezcontentclass_attribute.data_text1, which holds the default value of a text line, takes 255 characters on every
 * database, as it does in an Exponential Platform on the same database. Reads the shipped files only.
 *
 *  TL-01 - share/db_schema.dba, which the schema check compares with, has 255
 *  TL-02 - Every kernel/sql/<database>/kernel_schema.sql has the same type for it as for data_text4, which always had 255
 *  TL-03 - The MySQL and PostgreSQL update files widen it on existing databases
 *  TL-04 - The form of the class editor does not stop earlier, and no form offers more for data_text1 than fits
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expClassAttributeTextLengthTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 4 );
    }

    public function testReferenceOfTheSchemaCheck()
    {
        $schema = array();
        include self::root() . '/share/db_schema.dba';
        $fields = $schema['ezcontentclass_attribute']['fields'];
        $this->assertSame( 255, $fields['data_text1']['length'] );
        $this->assertSame( $fields['data_text4'], $fields['data_text1'] );
    }

    public function testEveryDatabase()
    {
        $files = glob( self::root() . '/kernel/sql/*/kernel_schema.sql' );
        $this->assertGreaterThanOrEqual( 10, count( $files ) );
        foreach ( $files as $file )
        {
            $sql = file_get_contents( $file );
            $this->assertSame( 1, preg_match( '/CREATE (?:COLUMN )?TABLE (?:IF NOT EXISTS )?ezcontentclass_attribute \((.*?)\n\)/s', $sql, $table ), $file );
            $types = array();
            foreach ( array( 'data_text1', 'data_text4' ) as $column )
            {
                $this->assertSame( 1, preg_match( "/^\s*$column (.*)$/m", $table[1], $found ), "$file $column" );
                $types[] = str_replace( $column, '', $found[1] );
            }
            $this->assertSame( $types[1], $types[0], $file );
        }
    }

    public function testUpdateFiles()
    {
        $directory = self::root() . '/update/database';
        $this->assertStringContainsString(
            'ALTER TABLE ezcontentclass_attribute CHANGE data_text1 data_text1 VARCHAR(255) default NULL;',
            file_get_contents( "$directory/mysql/6.0/dbupdate-6.0.0-6.0.15.sql" ) );
        $this->assertStringContainsString(
            'ALTER TABLE ezcontentclass_attribute ALTER COLUMN data_text1 TYPE VARCHAR(255);',
            file_get_contents( "$directory/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql" ) );
    }

    public function testForm()
    {
        $form = file_get_contents( self::root() . '/design/standard/templates/class/datatype/edit/ezstring.tpl' );
        $this->assertSame( 1, preg_match( '/name="ContentClass_ezstring_default_value_[^>]*maxlength="(\d+)"/', $form, $found ) );
        $this->assertSame( '255', $found[1] );

        $limits = 0;
        foreach ( glob( self::root() . '/design/*/templates/class/datatype/edit/*.tpl' ) as $file )
        {
            preg_match_all( '/<input[^>]*\.data_text1[^>]*maxlength="(\d+)"/', file_get_contents( $file ), $found );
            foreach ( $found[1] as $limit )
            {
                $limits++;
                $this->assertLessThanOrEqual( 255, (int)$limit, $file );
            }
        }
        $this->assertGreaterThan( 1, $limits );
    }
}
