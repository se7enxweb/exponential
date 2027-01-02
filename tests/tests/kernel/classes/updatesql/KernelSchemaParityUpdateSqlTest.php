<?php
/**
 * The kernel schema is written four times: share/db_schema.dba and the MySQL, PostgreSQL and SQLite files under
 * kernel/sql. Every column the .dba gives a table is in the CREATE TABLE of each engine's file, so a new installation
 * gets the same tables whichever file it is built from, and a column the .dba has as bigint (the language ids and masks,
 * one bit per language) is a 64 bit column in every file. Two 6.0.15 additions are checked by name as well: the footer
 * columns of ezpdf_export, and the index ezcontentobject_modified, which the 6.0.0 to 6.0.15 update file of each
 * engine creates only when it is missing. Reads the files only; needs no database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group updatesql
 */

use PHPUnit\Framework\Attributes\DataProvider;

#[\PHPUnit\Framework\Attributes\Group('updatesql')]
class KernelSchemaParityUpdateSqlTest extends PHPUnit\Framework\TestCase
{
    private static $root;

    public static function setUpBeforeClass(): void
    {
        self::$root = dirname( __DIR__, 5 );
    }

    private static function read( $file )
    {
        return file_get_contents( self::$root . '/' . $file );
    }

    /**
     * The SQL of a file without its comment lines.
     */
    private static function statements( $file )
    {
        return preg_replace( '/^\s*--.*$/m', '', self::read( $file ) );
    }

    private static function dba()
    {
        // the file assigns $schema
        $schema = null;
        include self::$root . '/share/db_schema.dba';
        return $schema;
    }

    /**
     * table => column names of the CREATE TABLE statements of an engine's kernel schema file.
     */
    private static function engineColumns( $file )
    {
        preg_match_all( '/^CREATE TABLE\s+[`"]?([a-z_0-9]+)[`"]?\s*\((.*?)^\)/ms', self::read( $file ), $tables, PREG_SET_ORDER );
        $result = array();
        foreach ( $tables as $table )
        {
            preg_match_all( '/^\s*,?\s*[`"]?([a-z_0-9]+)[`"]?\s+[a-z]/mi', $table[2], $columns );
            $result[$table[1]] = array_map( 'strtolower', $columns[1] );
        }
        return $result;
    }

    public static function engines()
    {
        return array(
            'mysql' => array( 'kernel/sql/mysql/kernel_schema.sql' ),
            'postgresql' => array( 'kernel/sql/postgresql/kernel_schema.sql' ),
            'sqlite' => array( 'kernel/sql/sqlite/schema.sql' ),
        );
    }

    #[DataProvider( 'engines' )]
    public function testEveryColumnOfTheDbaIsInTheEngineSchema( $file )
    {
        $engine = self::engineColumns( $file );
        $missing = array();
        foreach ( self::dba() as $table => $definition )
        {
            if ( !is_array( $definition ) || !isset( $definition['fields'] ) || !isset( $engine[$table] ) )
                continue;
            foreach ( array_keys( $definition['fields'] ) as $field )
            {
                if ( !in_array( strtolower( $field ), $engine[$table], true ) )
                    $missing[] = "$table.$field";
            }
        }
        $this->assertSame( array(), $missing, "columns of share/db_schema.dba missing from $file" );
    }

    public static function engineFiles()
    {
        $files = array();
        foreach ( glob( dirname( __DIR__, 5 ) . '/kernel/sql/*/{kernel_schema,schema}.sql', GLOB_BRACE ) as $path )
        {
            $engine = basename( dirname( $path ) );
            // every integer of SQLite holds 64 bits
            if ( $engine !== 'sqlite' )
                $files[$engine] = array( 'kernel/sql/' . $engine . '/' . basename( $path ) );
        }
        return $files;
    }

    /**
     * A language is one bit of a 64 bit number: in a 32 bit column the 31st language does not fit.
     */
    #[DataProvider( 'engineFiles' )]
    public function testEveryBigintOfTheDbaIsSixtyFourBitsInTheEngineSchema( $file )
    {
        preg_match_all( '/^CREATE (?:[A-Z]+ )?TABLE\s+(?:IF NOT EXISTS\s+)?[`"\[]?([a-z_0-9]+)[`"\]]?\s*\((.*?)^\)/msi', self::statements( $file ), $tables, PREG_SET_ORDER );
        $types = array();
        foreach ( $tables as $table )
        {
            preg_match_all( '/^\s*,?\s*[`"\[]?([a-z_0-9]+)[`"\]]?\s+([a-z]+[0-9]*)/mi', $table[2], $columns, PREG_SET_ORDER );
            foreach ( $columns as $column )
                $types[strtolower( $table[1] )][strtolower( $column[1] )] = strtolower( $column[2] );
        }
        $narrow = array();
        $compared = 0;
        foreach ( self::dba() as $table => $definition )
        {
            foreach ( is_array( $definition ) && isset( $definition['fields'] ) ? $definition['fields'] : array() as $field => $column )
            {
                // a table or column the file does not have is the subject of the tests above
                if ( $column['type'] !== 'bigint' || !isset( $types[$table][strtolower( $field )] ) )
                    continue;
                $compared++;
                if ( !in_array( $types[$table][strtolower( $field )], array( 'bigint', 'bigserial', 'int8' ), true ) )
                    $narrow[] = "$table.$field is " . $types[$table][strtolower( $field )];
            }
        }
        $this->assertGreaterThanOrEqual( 18, $compared, "the language columns were found in $file" );
        $this->assertSame( array(), $narrow, "columns share/db_schema.dba has as bigint, narrower in $file" );
    }

    /**
     * table => list of "col1,col2" of the indexes (not the primary key) of an engine's kernel schema file: the KEY lines
     * of MySQL's CREATE TABLE, the CREATE INDEX statements of PostgreSQL and SQLite and the UNIQUE constraints of
     * SQLite's CREATE TABLE. A prefix length (MySQL's
     * path_identification_string(50)) and quotes are left out.
     */
    private static function engineIndexes( $file )
    {
        $sql = self::statements( $file );
        $result = array();
        if ( strpos( $file, '/mysql/' ) !== false )
        {
            preg_match_all( '/^CREATE TABLE\s+`?([a-z_0-9]+)`?\s*\((.*?)^\)/ms', $sql, $tables, PREG_SET_ORDER );
            foreach ( $tables as $table )
            {
                preg_match_all( '/^\s*(?:UNIQUE\s+)?(?:KEY|INDEX)\s+`?[a-z_0-9]+`?\s*\((.*)\)\s*,?\s*$/mi', $table[2], $keys );
                foreach ( $keys[1] as $columns )
                    $result[$table[1]][] = self::columnList( $columns );
            }
            return $result;
        }
        preg_match_all( '/^CREATE\s+(?:UNIQUE\s+)?INDEX\s+(?:IF NOT EXISTS\s+)?"?[a-z_0-9]+"?\s+ON\s+"?([a-z_0-9]+)"?\s+(?:USING\s+btree\s+)?\((.*)\)\s*;/mi', $sql, $indexes, PREG_SET_ORDER );
        foreach ( $indexes as $index )
            $result[$index[1]][] = self::columnList( $index[2] );
        // SQLite writes a unique index as a UNIQUE ( ... ) constraint of the CREATE TABLE
        preg_match_all( '/^CREATE TABLE\s+[`"]?([a-z_0-9]+)[`"]?\s*\((.*?)^\)/ms', $sql, $tables, PREG_SET_ORDER );
        foreach ( $tables as $table )
        {
            preg_match_all( '/^\s*,?\s*UNIQUE\s*\((.*)\)\s*$/mi', $table[2], $keys );
            foreach ( $keys[1] as $columns )
                $result[$table[1]][] = self::columnList( $columns );
        }
        return $result;
    }

    /**
     * "a, `b`(50), \"c\"" as "a,b,c".
     */
    private static function columnList( $columns )
    {
        $names = array();
        foreach ( explode( ',', $columns ) as $column )
            $names[] = strtolower( trim( preg_replace( '/\(\d+\)/', '', $column ), " \t`\"" ) );
        return implode( ',', $names );
    }

    /**
     * Every index of the .dba is in each engine's file with the same columns, so a new installation has the indexes
     * an upgraded one has: the update files of 5.1 created ezcontentclass_identifier, ezcontentobject_tree_remote_id,
     * ezcontobj_version_obj_status, ezpolicy_role_id and ezpolicy_limit_value_limit_id, which the MySQL and PostgreSQL
     * files lacked until 6.0.15. The name may differ (SQLite prefixes it with idx_<table>_); the columns may not.
     */
    #[DataProvider( 'engines' )]
    public function testEveryIndexOfTheDbaIsInTheEngineSchema( $file )
    {
        $engine = self::engineIndexes( $file );
        $missing = array();
        foreach ( self::dba() as $table => $definition )
        {
            if ( !is_array( $definition ) || empty( $definition['indexes'] ) || !isset( $engine[$table] ) )
                continue;
            foreach ( $definition['indexes'] as $name => $index )
            {
                if ( isset( $index['type'] ) && $index['type'] === 'primary' )
                    continue;
                $columns = array();
                foreach ( $index['fields'] as $field )
                    $columns[] = strtolower( is_array( $field ) ? $field['name'] : $field );
                if ( !in_array( implode( ',', $columns ), $engine[$table], true ) )
                    $missing[] = "$table.$name (" . implode( ', ', $columns ) . ')';
            }
        }
        $this->assertSame( array(), $missing, "indexes of share/db_schema.dba missing from $file" );
    }

    public function testThePdfExportFooterColumns()
    {
        $fields = self::dba()['ezpdf_export']['fields'];
        $this->assertSame( '1', (string) $fields['show_footer']['default'] );
        $this->assertSame( '', (string) $fields['footer_text']['default'] );
        $this->assertMatchesRegularExpression( "/^\s*show_footer int\(11\) NOT NULL default '1',/m", self::read( 'kernel/sql/mysql/kernel_schema.sql' ) );
        $this->assertMatchesRegularExpression( "/^\s*footer_text varchar\(255\) NOT NULL default '',/m", self::read( 'kernel/sql/mysql/kernel_schema.sql' ) );
        $this->assertMatchesRegularExpression( '/^\s*show_footer integer DEFAULT 1 NOT NULL,/m', self::read( 'kernel/sql/postgresql/kernel_schema.sql' ) );
        $this->assertMatchesRegularExpression( "/^\s*footer_text character varying\(255\) DEFAULT ''::character varying NOT NULL,/m", self::read( 'kernel/sql/postgresql/kernel_schema.sql' ) );
    }

    public function testTheContentObjectModifiedIndex()
    {
        $this->assertSame( array( 'modified' ), self::dba()['ezcontentobject']['indexes']['ezcontentobject_modified']['fields'] );
        $this->assertMatchesRegularExpression( '/^\s*KEY ezcontentobject_modified \(modified\)/m', self::read( 'kernel/sql/mysql/kernel_schema.sql' ) );
        $this->assertMatchesRegularExpression( '/^CREATE INDEX ezcontentobject_modified ON ezcontentobject USING btree \(modified\);/m', self::read( 'kernel/sql/postgresql/kernel_schema.sql' ) );
        $this->assertMatchesRegularExpression( '/^CREATE INDEX "idx_ezcontentobject_ezcontentobject_modified" ON "ezcontentobject" \(`modified`\);/m', self::read( 'kernel/sql/sqlite/schema.sql' ) );

        $mysql = self::statements( 'update/database/mysql/6.0/dbupdate-6.0.0-6.0.15.sql' );
        $this->assertMatchesRegularExpression( "/TABLE_NAME = 'ezcontentobject'\s+AND INDEX_NAME = 'ezcontentobject_modified' \) = 0,\s+'CREATE INDEX ezcontentobject_modified ON ezcontentobject \( modified \)'/", $mysql );
        $this->assertMatchesRegularExpression( '/^PREPARE exp_contentobject_modified_index_stmt FROM @exp_contentobject_modified_index_sql;\s*^EXECUTE exp_contentobject_modified_index_stmt;/m', $mysql );
        $this->assertMatchesRegularExpression( '/^CREATE INDEX IF NOT EXISTS ezcontentobject_modified ON ezcontentobject USING btree \( modified \);/m', self::statements( 'update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql' ) );
        $this->assertMatchesRegularExpression( '/^CREATE INDEX IF NOT EXISTS idx_ezcontentobject_ezcontentobject_modified ON ezcontentobject \( modified \);/m', self::statements( 'update/database/sqlite/6.0/dbupdate-6.0.0-6.0.15.sql' ) );
    }

    /**
     * The five indexes the SQL files of 6.0.0 to 6.0.14 left out: the update files create each with the columns of the
     * .dba, and only when it is missing (a database made by the installer has them).
     */
    public function testTheUpdateFilesCreateTheIndexesTheOldSqlFilesLeftOut()
    {
        $mysql = self::statements( 'update/database/mysql/6.0/dbupdate-6.0.0-6.0.15.sql' );
        $postgresql = self::statements( 'update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql' );
        foreach ( array( 'ezcontentclass' => 'ezcontentclass_identifier', 'ezcontentobject_tree' => 'ezcontentobject_tree_remote_id',
                         'ezcontentobject_version' => 'ezcontobj_version_obj_status', 'ezpolicy' => 'ezpolicy_role_id',
                         'ezpolicy_limitation_value' => 'ezpolicy_limit_value_limit_id' ) as $table => $index )
        {
            $columns = implode( ',', self::dba()[$table]['indexes'][$index]['fields'] );
            $this->assertSame( 1, preg_match( "/TABLE_NAME = '$table'\s+AND INDEX_NAME = '$index' \) = 0,\s+'CREATE INDEX $index ON $table \(([^)]*)\)',\s+'DO 0' \);\s+PREPARE exp_index_stmt FROM @exp_index_sql;\s+EXECUTE exp_index_stmt;/", $mysql, $m ), "MySQL: $index" );
            $this->assertSame( $columns, self::columnList( $m[1] ) );
            $this->assertSame( 1, preg_match( "/^CREATE INDEX IF NOT EXISTS $index ON $table USING btree \(([^)]*)\);/m", $postgresql, $m ), "PostgreSQL: $index" );
            $this->assertSame( $columns, self::columnList( $m[1] ) );
        }
    }

    /**
     * The unique index of ezgeneral_digest_user_settings has the name of the .dba; PostgreSQL's file had another one.
     */
    public function testTheDigestIndexHasOneName()
    {
        $this->assertArrayHasKey( 'ezgeneral_digest_user_id', self::dba()['ezgeneral_digest_user_settings']['indexes'] );
        $this->assertStringContainsString( 'CREATE UNIQUE INDEX ezgeneral_digest_user_id ON ezgeneral_digest_user_settings', self::read( 'kernel/sql/postgresql/kernel_schema.sql' ) );
        $this->assertStringContainsString( 'ALTER INDEX ezgeneral_digest_user_settings_user_id RENAME TO ezgeneral_digest_user_id;', self::statements( 'update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql' ) );
    }

    /**
     * The update files create the same index the upgrade step adds when it is missing.
     */
    public function testTheUpgradeStepNamesTheSameIndex()
    {
        $this->assertStringContainsString( "'ezcontentobject' => array( 'ezcontentobject_modified' )", self::read( 'kernel/classes/upgrade/steps/expupgradestepcontentobjectmodifiedindex.php' ) );
    }
}
