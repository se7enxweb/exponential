<?php
/**
 * share/db_schema.dba for programs that read it themselves and know nothing of settings/dbschema.ini, where the length
 * of an index over a long text stands. The skeleton of Exponential Platform Legacy 2.5 is one
 * (LegacyKernelSchemaSubscriber): it makes each table the Platform does not have, with the names of the columns only.
 * MySQL and MariaDB refuse an index over a LONGTEXT without a length, and one that is too long.
 *
 *  SR-01 - No table such a reader makes has an index over a text, or one of more than 3072 bytes
 *  SR-02 - MySQL and MariaDB make all of these tables (EXP_LANGUAGE_TEST_DSN=mysql://...)
 *  SR-03 - The upgrade step removes the index exp_urlalias_text where it is, once, and keeps the rows
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
require_once dirname( __DIR__, 2 ) . '/kernel/classes/contentmodel/fixtures/language_test_database.php';

class expSchemaReaderWithoutLengthsTestDB extends expLanguageTestDriver
{
    use expLanguageTestLog;
}

class expSchemaReaderWithoutLengthsTest extends PHPUnit\Framework\TestCase
{
    /** Indexes over a text in tables the Platform makes from its own schema, with their lengths. Do not add to it. */
    const OF_THE_PLATFORM = array( 'ezcontentobject_trash', 'ezcontentobject_tree', 'ezimagefile', 'ezurl', 'ezurlalias', 'ezurlalias_ml' );

    /** The largest key of InnoDB, in bytes */
    const MAX_KEY = 3072;

    /** @return array table => definition, as in share/db_schema.dba */
    private static function tables()
    {
        $schema = array();
        include dirname( __DIR__, 4 ) . '/share/db_schema.dba';
        return array_filter( $schema, function ( $table ) { return isset( $table['fields'] ); } );
    }

    private static function names( array $index )
    {
        return array_map( function ( $field ) { return is_array( $field ) ? $field['name'] : $field; }, $index['fields'] );
    }

    /** What LegacyKernelSchemaSubscriber makes of a column */
    private static function column( array $field )
    {
        $types = array( 'auto_increment' => 'INT AUTO_INCREMENT', 'int' => 'INT', 'bigint' => 'BIGINT', 'float' => 'DOUBLE', 'double' => 'DOUBLE' );
        $type = $field['type'];
        if ( isset( $types[$type] ) )
            $sql = $types[$type];
        else if ( $type === 'varchar' || $type === 'char' )
            $sql = strtoupper( $type ) . '(' . ( (int)( $field['length'] ?? 0 ) ?: 255 ) . ')';
        else if ( $type === 'decimal' )
            $sql = 'NUMERIC(' . ( $field['length'] ?? '10,0' ) . ')';
        else
            $sql = 'LONGTEXT';
        return $sql . ( !empty( $field['not_null'] ) || $type === 'auto_increment' ? ' NOT NULL' : ' DEFAULT NULL' );
    }

    /** SR-01 */
    public function testNoIndexNeedsALength()
    {
        $wrong = array();
        foreach ( array_diff_key( self::tables(), array_flip( self::OF_THE_PLATFORM ) ) as $table => $definition )
            foreach ( $definition['indexes'] ?? array() as $name => $index )
            {
                $bytes = 0;
                foreach ( self::names( $index ) as $column )
                {
                    $type = self::column( $definition['fields'][$column] );
                    if ( strpos( $type, 'LONGTEXT' ) === 0 )
                        $wrong[] = "$table.$name: $column is a text";
                    $bytes += preg_match( '/CHAR\((\d+)\)/', $type, $m ) ? 4 * (int)$m[1] : 8;
                }
                if ( $bytes > self::MAX_KEY )
                    $wrong[] = "$table.$name: $bytes bytes";
            }
        $this->assertSame( array(), $wrong, 'A length in settings/dbschema.ini does not reach a program that reads share/db_schema.dba itself; '
                                          . 'index a varchar column, such as an md5 of the text' );
    }

    /** SR-02 */
    public function testMySQLMakesTheTables()
    {
        $server = expLanguageTestDatabase::server();
        if ( !$server || $server['scheme'] !== 'mysql' )
            $this->markTestSkipped( 'EXP_LANGUAGE_TEST_DSN names no MySQL or MariaDB' );
        mysqli_report( MYSQLI_REPORT_OFF );
        $db = mysqli_connect( $server['host'], rawurldecode( $server['user'] ?? '' ), rawurldecode( $server['pass'] ?? '' ), $server['name'],
                              (int)( $server['port'] ?? 3306 ), $server['socket'] ?: null );
        $this->assertNotFalse( $db, (string)mysqli_connect_error() );
        $failed = array();
        $made = 0;
        foreach ( array_diff_key( self::tables(), array_flip( self::OF_THE_PLATFORM ) ) as $table => $definition )
        {
            $parts = array();
            foreach ( $definition['fields'] as $name => $field )
                $parts[] = "`$name` " . self::column( $field );
            foreach ( $definition['indexes'] ?? array() as $name => $index )
                $parts[] = ( array( 'primary' => 'PRIMARY KEY', 'unique' => "UNIQUE INDEX `$name`" )[$index['type']] ?? "INDEX `$name`" )
                         . ' (`' . implode( '`, `', self::names( $index ) ) . '`)';
            $db->query( "DROP TABLE IF EXISTS `$table`" );
            if ( $db->query( "CREATE TABLE `$table` (" . implode( ', ', $parts ) . ') DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci ENGINE = InnoDB' ) )
                $made++;
            else
                $failed[] = "$table: $db->error";
            $db->query( "DROP TABLE IF EXISTS `$table`" );
        }
        $this->assertSame( array(), $failed, 'on ' . $db->server_info );
        $this->assertGreaterThan( 100, $made );
    }

    /** SR-03 */
    public function testTheUpgradeStepRemovesTheFormerIndex()
    {
        if ( $why = expLanguageTestDatabase::missing() )
            $this->markTestSkipped( $why );
        $db = expLanguageTestDatabase::create( 'expSchemaReaderWithoutLengthsTestDB' );
        if ( !in_array( $db->databaseName(), array( 'mysql', 'postgresql', 'sqlite' ), true ) )
            $this->markTestSkipped( 'The former index is made with SQL of MySQL, PostgreSQL and SQLite' );
        $step = new expUpgradeStepExtraLanguageTables();
        $context = new expUpgradeContext( $db, true );
        $this->assertSame( expUpgradeStep::PRESENT, $step->detect( $context )['effect'], 'a new database' );
        $this->assertSame( array(), $step->plan( $context ) );

        $db->query( "INSERT INTO exp_urlalias ( id, parent, language_id, text, text_md5, action ) VALUES ( 5, 0, 1000000001, 'one', 'm1', 'eznode:2' )" );
        $db->query( 'CREATE INDEX exp_urlalias_text ON exp_urlalias ( text' . ( $db->databaseName() === 'mysql' ? '(32)' : '' ) . ', id, link )' );
        $effect = $step->detect( $context );
        $this->assertSame( expUpgradeStep::MISSING, $effect['effect'] );
        $this->assertStringContainsString( 'exp_urlalias_text', $effect['detail'] );
        $this->assertCount( 1, $step->plan( $context ) );
        $this->assertSame( array( 'removed the index exp_urlalias_text of exp_urlalias' ), $step->apply( $context ) );

        $this->assertArrayNotHasKey( 'exp_urlalias_text', expUpgradeCatalog::indexes( $db, 'exp_urlalias' ) );
        $this->assertSame( expUpgradeStep::PRESENT, $step->detect( $context )['effect'] );
        $this->assertSame( array(), $step->apply( $context ) );
        $this->assertSame( 'one', $db->arrayQuery( 'SELECT text FROM exp_urlalias' )[0]['text'] );
    }
}
