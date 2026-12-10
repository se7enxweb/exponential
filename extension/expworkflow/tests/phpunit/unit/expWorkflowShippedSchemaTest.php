<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowShippedSchemaTest extends TestCase
{
    const FILES = array( 'share/db_schema.dba', 'sql/mysql/schema.sql', 'sql/postgresql/schema.sql',
                         'sql/sqlite/schema.sql', 'sql/oracle/schema.sql', 'sql/mongodb/schema.json' );

    public function testShippedFilesAreCurrent()
    {
        $dir = sys_get_temp_dir() . '/expwf-schema-' . bin2hex( random_bytes( 4 ) );
        try
        {
            $written = expWorkflowCommand::writeSchemaFilesTo( $dir );
            $this->assertEqualsCanonicalizing( self::FILES, $written );
            $extension = dirname( __DIR__, 3 );
            foreach ( self::FILES as $file )
            {
                $this->assertFileExists( "$extension/$file", "$file is not shipped: regenerate with expWorkflowCommand::writeSchemaFilesTo()" );
                $this->assertSame( file_get_contents( "$dir/$file" ), file_get_contents( "$extension/$file" ), "$file is out of date" );
            }
        }
        finally
        {
            foreach ( self::FILES as $file )
                @unlink( "$dir/$file" );
            foreach ( array( 'share', 'sql/mysql', 'sql/postgresql', 'sql/sqlite', 'sql/oracle', 'sql/mongodb', 'sql' ) as $sub )
                @rmdir( "$dir/$sub" );
            @rmdir( $dir );
        }
    }

    public function testEveryDefinedTableIsInEveryFile()
    {
        foreach ( expWorkflowCommand::schemaFiles() as $file => $text )
            foreach ( expWorkflowSchema::tables() as $table )
                $this->assertStringContainsString( $table, $text, "$file lacks $table" );
    }

    public function testDeliveryEventColumnIsShipped()
    {
        foreach ( expWorkflowCommand::schemaFiles() as $file => $text )
        {
            if ( strpos( $file, 'mongodb' ) !== false )
                continue;
            // only the block of expwf_delivery: the .dba array entry, or the CREATE TABLE up to its closing parenthesis
            $pattern = strpos( $file, '.dba' ) !== false
                ? "/'expwf_delivery' => \\s*array \\((.*?)\n  \\),\n/s"
                : '/CREATE TABLE (?:IF NOT EXISTS )?expwf_delivery \\((.*?)\n\\)/s';
            $this->assertSame( 1, preg_match( $pattern, $text, $m ), "$file has no expwf_delivery block" );
            $this->assertMatchesRegularExpression( '/\\bevent\\b/', $m[1], "$file lacks expwf_delivery.event" );
        }
    }
}
