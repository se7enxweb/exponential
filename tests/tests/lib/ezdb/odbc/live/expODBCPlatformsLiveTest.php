<?php
/**
 * The ODBC platforms (expODBCPlatforms) against real servers through their vendors' ODBC drivers, skipped without
 * one: EXP_TEST_ODBC_PLATFORM_<NAME> holds the connection keywords (Host=...;Port=... or EXAHOST=...), with _USER,
 * _PASSWORD, _DRIVER (default: the platform's) and _NO_MERGE=1 for a server without MERGE on plain tables (a Spark
 * Thrift server standing in for Databricks). Every layer of EXP_TEST_ODBC_LAYER. Each test makes its own tables
 * through the data table layer and drops them.
 *
 *  PL-01 - Connect: databaseName() is the platform, a version, eZTableList()
 *  PL-02 - Data table connection: expDataConnections opens the platform's engine, test() answers, expDataTableSchema
 *          makes a table, the describer reads its columns, a second plan has nothing to do
 *  PL-03 - Rows: inserted with their ids, read back; paging equals the slice of the ordered rows; limit 0 sends nothing
 *  PL-04 - Text: quotes, backslashes, umlauts and emoji round-trip and match in a WHERE
 *  PL-05 - Helpers: sqlUpsert (insert, then update) where the platform has MERGE
 *  PL-06 - Import: expODBCPlatformReader lists and describes the table, expAccessImport copies it into a new table on
 *          the same connection, row for row
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/expODBCTestKit.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('odbc')]
#[\PHPUnit\Framework\Attributes\Group('odbc-live')]
class expODBCPlatformsLiveTest extends PHPUnit\Framework\TestCase
{
    /** @var expODBCDB|null */
    private $db;

    /** @var string[] */
    private $tables = array();

    private $saved;

    /**
     * The configured platforms: "platform/layer" => array( platform, layer, keywords, user, password, driver, merge ).
     *
     * @return array
     */
    public static function targets()
    {
        $data = array();
        foreach ( expODBCPlatforms::names() as $platform )
        {
            $key = 'EXP_TEST_ODBC_PLATFORM_' . strtoupper( $platform );
            $keywords = (string)getenv( $key );
            if ( $keywords === '' )
                continue;
            $driver = (string)getenv( $key . '_DRIVER' );
            foreach ( expODBCTestKit::layers() as $layer )
                $data["$platform/$layer"] = array( array( $platform, $layer, $keywords, (string)getenv( $key . '_USER' ), (string)getenv( $key . '_PASSWORD' ),
                                                          $driver !== '' ? $driver : expODBCPlatforms::defaultDriver( $platform ),
                                                          (string)getenv( $key . '_NO_MERGE' ) !== '1' ) );
        }
        return $data ?: array( 'none' => array( null ) );
    }

    protected function setUp(): void
    {
        $this->saved = expODBCTestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        if ( $this->db )
        {
            foreach ( $this->tables as $table )
            {
                try
                {
                    $this->db->query( 'DROP TABLE ' . $this->db->sqlQuoteIdentifier( $table ) );
                }
                catch ( Throwable $e )
                {
                }
            }
            $this->db->close();
        }
        $this->db = null;
        $this->tables = array();
        expKernelTableSchema::reset();
        expODBCTestKit::restoreDebug( $this->saved );
    }

    private function open( $target )
    {
        if ( $target === null )
            $this->markTestSkipped( 'No ODBC platform configured (EXP_TEST_ODBC_PLATFORM_<NAME>)' );
        list( $platform, $layer, $keywords, $user, $password, $driver ) = $target;
        $this->db = new expODBCDB( array( 'user' => $user, 'password' => $password, 'connect_retries' => 0,
                                          'odbc' => array( 'Dialect' => $platform, 'Driver' => $driver, 'ConnectionString' => $keywords, 'Layer' => $layer ) ) );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        return $this->db;
    }

    /**
     * The columns of the test table, in the order expDataTableSchema::fromDefinition() gives them: by name.
     */
    private function assertColumns( array $names, $message )
    {
        $this->assertSame( array( 'id', 'score', 'title' ), $names, $message );
    }

    /** A table of the test: id (key), title, score */
    private function makeTable( $prefix = 'exp_pl_' )
    {
        $table = $prefix . substr( md5( uniqid( '', true ) ), 0, 6 );
        $schema = expDataTableSchema::fromDefinition( array( 'name' => $table,
            'fields' => array( 'id' => array( 'datatype' => 'integer' ), 'title' => array( 'datatype' => 'string' ), 'score' => array( 'datatype' => 'float' ) ),
            'keys' => array( 'id' ) ) );
        $result = expDataTableSchema::apply( $schema, $this->db );
        $this->assertTrue( $result['ok'], json_encode( $result['tables'] ) );
        $this->tables[] = $table;
        return array( $table, $schema );
    }

    private function insert( $table, $id, $title, $score )
    {
        $this->db->query( 'INSERT INTO ' . $this->db->sqlQuoteIdentifier( $table ) . ' (' . $this->db->sqlQuoteIdentifier( 'id' ) . ', '
                          . $this->db->sqlQuoteIdentifier( 'title' ) . ', ' . $this->db->sqlQuoteIdentifier( 'score' ) . ') VALUES ('
                          . (int)$id . ', ' . $this->db->sqlLiteral( $title ) . ', ' . $this->db->sqlLiteral( $score ) . ')' );
    }

    /** PL-01 */
    #[\PHPUnit\Framework\Attributes\DataProvider('targets')]
    public function testConnect( $target )
    {
        $db = $this->open( $target );
        $this->assertSame( $target[0], $db->databaseName() );
        $this->assertSame( $target[1], $db->layer() );
        $version = $db->databaseServerVersion();
        $this->assertNotSame( array(), $version['values'], 'version: ' . $version['string'] );
        $this->assertIsArray( $db->eZTableList() );
        fwrite( STDERR, "\n{$target[0]}/{$target[1]}: server " . $version['string'] . "\n" );
    }

    /** PL-02 */
    #[\PHPUnit\Framework\Attributes\DataProvider('targets')]
    public function testDataTableConnection( $target )
    {
        if ( $target === null )
            $this->markTestSkipped( 'No ODBC platform configured' );
        list( $platform, $layer, $keywords, $user, $password, $driver ) = $target;
        $descriptor = array( 'identifier' => 'odbc_platform_live', 'engine' => $platform, 'user' => $user,
                             'options' => array( 'odbc_driver' => $driver, 'connection_string' => $keywords, 'layer' => $layer ) );
        $test = expDataConnections::test( $descriptor, $password );
        $this->assertTrue( $test['ok'], $test['error'] );
        $this->assertSame( 'odbc', $test['via'] );
        $this->db = expDataConnections::open( $descriptor, $password );
        $this->assertInstanceOf( 'expODBCDB', $this->db );
        $this->assertSame( $platform, $this->db->platform() );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        list( $table, $schema ) = $this->makeTable();
        $this->assertContains( $table, array_keys( $this->db->eZTableList() ) );
        $columns = expDataTableDescriber::columns( $this->db, $table );
        $this->assertColumns( array_keys( $columns ), json_encode( $columns ) );
        $again = expDataTableSchema::plan( $schema, $this->db );
        $this->assertSame( 'none', $again['tables'][$table]['action'], json_encode( $again['tables'][$table] ) );
    }

    /** PL-03 */
    #[\PHPUnit\Framework\Attributes\DataProvider('targets')]
    public function testRowsAndPaging( $target )
    {
        $this->open( $target );
        list( $table ) = $this->makeTable();
        for ( $i = 1; $i <= 7; $i++ )
            $this->insert( $table, $i, "row $i", $i / 2 );
        $q = $this->db->sqlQuoteIdentifier( $table );
        $all = $this->db->arrayQuery( "SELECT id, title, score FROM $q ORDER BY id" );
        $this->assertCount( 7, $all );
        $this->assertSame( 'row 3', $all[2]['title'] );
        $this->assertEqualsWithDelta( 1.5, (float)$all[2]['score'], 0.0001 );
        $ids = array_map( 'intval', array_column( $all, 'id' ) );
        foreach ( array( array( 3, 0 ), array( 3, 2 ), array( 10, 5 ), array( 2, 7 ), array( false, 4 ) ) as $page )
        {
            list( $limit, $offset ) = $page;
            $rows = $this->db->arrayQuery( "SELECT id FROM $q ORDER BY id", array( 'limit' => $limit, 'offset' => $offset ) );
            $this->assertSame( array_slice( $ids, $offset, $limit === false ? null : $limit ), array_map( 'intval', array_column( array_values( $rows ), 'id' ) ),
                               "limit $limit offset $offset" );
        }
        $this->assertSame( array(), $this->db->arrayQuery( "SELECT id FROM $q", array( 'limit' => 0 ) ) );
        $count = $this->db->arrayQuery( "SELECT COUNT(*) AS n FROM $q" );
        $this->assertSame( 7, (int)$count[0]['n'] );
    }

    /** PL-04 */
    #[\PHPUnit\Framework\Attributes\DataProvider('targets')]
    public function testText( $target )
    {
        $this->open( $target );
        list( $table ) = $this->makeTable();
        $text = "O'Brien \\ Grüße 😀";
        $this->insert( $table, 1, $text, 0 );
        $this->insert( $table, 2, "it''s", 0 );
        $q = $this->db->sqlQuoteIdentifier( $table );
        $rows = $this->db->arrayQuery( "SELECT title FROM $q WHERE title = " . $this->db->sqlLiteral( $text ) );
        $this->assertCount( 1, $rows );
        $this->assertSame( $text, $rows[0]['title'] );
        $rows = $this->db->arrayQuery( "SELECT title FROM $q WHERE id = 2" );
        $this->assertSame( "it''s", $rows[0]['title'] );
    }

    /** PL-05 */
    #[\PHPUnit\Framework\Attributes\DataProvider('targets')]
    public function testUpsert( $target )
    {
        $this->open( $target );
        if ( !expODBCPlatforms::profile( $target[0] )['merge'] || !$target[6] )
            $this->markTestSkipped( $target[0] . ': no MERGE here' );
        list( $table ) = $this->makeTable();
        $this->db->query( $this->db->sqlUpsert( $table, array( 'id' => 1, 'title' => 'first', 'score' => 1 ), array( 'id' ) ) );
        $this->db->query( $this->db->sqlUpsert( $table, array( 'id' => 1, 'title' => 'second', 'score' => 2 ), array( 'id' ) ) );
        $rows = $this->db->arrayQuery( 'SELECT title FROM ' . $this->db->sqlQuoteIdentifier( $table ) );
        $this->assertCount( 1, $rows );
        $this->assertSame( 'second', $rows[0]['title'] );
    }

    /** PL-06 */
    #[\PHPUnit\Framework\Attributes\DataProvider('targets')]
    public function testImport( $target )
    {
        $this->open( $target );
        list( $table ) = $this->makeTable();
        for ( $i = 1; $i <= 5; $i++ )
            $this->insert( $table, $i, "item $i", $i * 1.25 );
        $reader = new expODBCPlatformReader( $this->db, 'live', array( $table => array( 'id' ) ) );
        $this->assertContains( $table, $reader->tables() );
        $description = $reader->table( $table );
        $this->assertColumns( array_keys( $description['fields'] ), json_encode( $description ) );
        $this->assertSame( array( 'id' ), $description['primary'] );
        $prefix = 'imp' . substr( md5( uniqid( '', true ) ), 0, 4 ) . '_';
        $this->tables[] = $prefix . $table;
        $report = expAccessImport::run( $reader, $this->db, array( 'tables' => array( $table ), 'prefix' => $prefix ) );
        $this->assertTrue( $report['ok'], json_encode( $report ) );
        $this->assertSame( 5, $report['tables'][$table]['written'], json_encode( $report ) );
        $rows = $this->db->arrayQuery( 'SELECT id, title, score FROM ' . $this->db->sqlQuoteIdentifier( $prefix . $table ) . ' ORDER BY id' );
        $this->assertCount( 5, $rows );
        $this->assertSame( 'item 4', $rows[3]['title'] );
        $this->assertEqualsWithDelta( 5.0, (float)$rows[3]['score'], 0.0001 );
    }
}
?>
