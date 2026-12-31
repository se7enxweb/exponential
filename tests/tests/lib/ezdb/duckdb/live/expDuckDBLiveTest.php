<?php
/**
 * The DuckDB driver against DuckDB itself (libduckdb through FFI). Skipped without FFI or without EXP_TEST_DUCKDB_LIBRARY
 * (the path of libduckdb.so); every test works in its own file in the temporary directory.
 *
 *  DL-01 - The binding: version, types read back (integers, decimals, floats, text inline and longer, BLOB, BOOLEAN,
 *          DATE, TIMESTAMP, HUGEINT, NULL), several chunks, changed rows, an error with its class
 *  DL-02 - The kernel schema (kernel/sql/duckdb/kernel_schema.sql) and the clean data load; sequences corrected after
 *  DL-03 - The schema handler: share/db_schema.dba inserted with its data, read back with the same tables and keys
 *  DL-04 - Transactions: commit, rollback, a failed statement inside one; nested begin/commit of eZDB
 *  DL-05 - Serial ids: nextval through the column default, lastSerialID(), correctSequenceValues()
 *  DL-06 - Errors: duplicate key 23505, missing table 42P01, exceptions mode
 *  DL-07 - The portable helpers run: LIMIT/OFFSET, ON CONFLICT upsert, STRING_AGG, UNIX timestamps, FOR UPDATE left out
 *  DL-08 - AccessMode=auto: read-only first, read-write at the first write; two processes read at once
 *  DL-09 - Another process writing: the open waits for the lock (LockWait) or fails with 55P03
 *  DL-10 - Integer division as in PostgreSQL; removeDatabase() empties the open database
 *  DL-12 - Columns added, changed and dropped by the schema handler in a table with rows and indexes: values, indexes and
 *          every other column stay
 *  DL-13 - A change DuckDB refuses for another reason: the error is that one, the indexes are back; in a transaction
 *          nothing is changed
 *  DL-14 - Killed before each statement of a change in turn: what is missing is known, and made again
 *  DL-15 - Killed after a change of a table with a serial id: the driver opens the file again, with the change and all
 *          rows (DuckDB 1.5 alone does not); a connection that may only read leaves the file alone
 *  DL-16 - That repair killed before each of its statements: the log is kept until the CHECKPOINT has succeeded; eight
 *          processes that open the file at once: all read every row, one of them repairs, one line in the log
 *  DL-17 - An index on an expression whose column is dropped, and the indexes of a table that was dropped after a killed
 *          change: left out and named in the log, and later changes of this and of other tables go on
 *  DL-18 - The library under a second path works; another version in the same process is refused with a message
 *  DL-11 - A data table connection (engine duckdb): problems(), test(), open(), a table made, planned again: nothing
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/expDuckDBTestKit.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('duckdb')]
#[\PHPUnit\Framework\Attributes\Group('duckdb-live')]
class expDuckDBLiveTest extends PHPUnit\Framework\TestCase
{
    private $saved;
    private $library;
    private $open = array();

    protected function setUp(): void
    {
        $this->library = expDuckDBTestKit::liveLibrary();
        if ( $this->library === null )
            $this->markTestSkipped( 'No DuckDB to test against: set EXP_TEST_DUCKDB_LIBRARY to libduckdb (PHP needs the FFI extension)' );
        $this->saved = expDuckDBTestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        foreach ( $this->open as $db )
            $db->close();
        $this->open = array();
        if ( $this->library !== null )
        {
            expDuckDBTestKit::removeTempFiles();
            expDuckDBTestKit::restoreDebug( $this->saved );
        }
    }

    private function db( $file = null, array $settings = array() )
    {
        $db = new expDuckDBDB( array( 'database' => $file !== null ? $file : expDuckDBTestKit::tempFile( 'live' ),
                                      'duckdb' => $settings + array( 'Library' => $this->library, 'LockWait' => 5, 'Threads' => 2 ) ) );
        $this->open[] = $db;
        return $db;
    }

    private static function root()
    {
        return dirname( __DIR__, 6 );
    }

    /** DL-01 */
    public function testBinding()
    {
        $duck = new expDuckDBFFI( $this->library );
        $this->assertMatchesRegularExpression( '/^v\d+\.\d+/', $duck->libraryVersion() );
        $this->assertTrue( $duck->open( expDuckDBTestKit::tempFile( 'binding' ), array( 'threads' => '1' ) ), $duck->Error );
        $this->assertNotFalse( $duck->query( "CREATE TABLE t (i INTEGER, b BIGINT, s SMALLINT, d DECIMAL(10,2), d2 DECIMAL(30,4), f DOUBLE, r REAL,
                                             v VARCHAR, bl BLOB, o BOOLEAN, dt DATE, ts TIMESTAMP, h HUGEINT, u UBIGINT)" ) );
        $result = $duck->query( "INSERT INTO t VALUES (1, 9007199254740993, -3, 12.34, -123456789012345678901.5, 1.5, 0.25, 'short', 'a\\x00b'::BLOB, true,
                                 DATE '2026-11-26', TIMESTAMP '2026-01-02 03:04:05.25', 170141183460469231731687303715884105727, 18446744073709551615),
                                 (NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'a text longer than twelve bytes, with ünïcödé', NULL, false, NULL, NULL, -2, 0)" );
        $this->assertSame( 2, $result['changed'] );
        $rows = $duck->query( 'SELECT * FROM t ORDER BY i NULLS LAST' )['rows'];
        $this->assertSame( array( 'i' => '1', 'b' => '9007199254740993', 's' => '-3', 'd' => '12.34', 'd2' => '-123456789012345678901.5000', 'f' => '1.5',
                                  'r' => '0.25', 'v' => 'short', 'bl' => "a\0b", 'o' => '1', 'dt' => '2026-11-26', 'ts' => '2026-01-02 03:04:05.250000',
                                  'h' => '170141183460469231731687303715884105727', 'u' => '18446744073709551615' ), $rows[0] );
        $this->assertNull( $rows[1]['i'] );
        $this->assertSame( 'a text longer than twelve bytes, with ünïcödé', $rows[1]['v'] );
        $this->assertSame( '0', $rows[1]['o'] );
        $this->assertSame( '-2', $rows[1]['h'] );

        $many = $duck->query( "SELECT range AS n, 'row ' || range AS label FROM range(5000)" )['rows'];
        $this->assertCount( 5000, $many, 'rows of several chunks' );
        $this->assertSame( array( 'n' => '4999', 'label' => 'row 4999' ), $many[4999] );

        $this->assertFalse( $duck->query( 'SELECT nope FROM t' ) );
        $this->assertSame( expDuckDBFFI::ERROR_BINDER, $duck->ErrorType );
        $this->assertFalse( $duck->query( 'SELECT [1, 2] AS list' ), 'a LIST is refused with a message' );
        $this->assertStringContainsString( 'CAST it to VARCHAR', $duck->Error );
        $duck->close();
        $this->assertFalse( $duck->isOpen() );
    }

    /** DL-02 */
    public function testKernelSchemaAndCleanData()
    {
        $db = $this->db();
        $db->insertFile( self::root() . '/kernel/sql/duckdb', 'kernel_schema.sql', false );
        $this->assertSame( '', (string)$db->errorMessage(), 'the kernel schema loads' );
        $db->insertFile( self::root() . '/kernel/sql/common', 'cleandata.sql', false );
        $this->assertSame( '', (string)$db->errorMessage(), 'the clean data loads' );
        $this->assertTrue( $db->correctSequenceValues() );
        $this->assertGreaterThan( 100, count( $db->relationList() ) );
        $count = $db->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcontentobject' );
        $this->assertGreaterThan( 0, (int)$count[0]['c'] );

        // the next section gets an id past the clean data's
        $max = (int)$db->arrayQuery( 'SELECT MAX(id) AS m FROM ezsection' )[0]['m'];
        $db->query( "INSERT INTO ezsection (name, identifier) VALUES ('Duck', 'duck')" );
        $this->assertSame( '', (string)$db->errorMessage() );
        $this->assertGreaterThan( $max, $db->lastSerialID( 'ezsection', 'id' ) );
    }

    /** DL-03 */
    public function testSchemaHandlerRoundTrip()
    {
        $db = $this->db();
        // as the setup does it (eZStepCreateSites)
        $both = array_merge( eZDbSchema::read( self::root() . '/share/db_schema.dba', true ),
                             eZDbSchema::read( self::root() . '/share/db_data.dba', true ) );
        $handler = new expDuckDBSchema( $both + array( 'instance' => $db, 'type' => 'duckdb' ) );
        $this->assertTrue( $handler->insertSchema( array( 'schema' => true, 'data' => true ) ), (string)$db->errorMessage() );
        $this->assertGreaterThan( 0, (int)$db->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcontentobject_tree' )[0]['c'] );

        $schema = eZDbSchema::read( self::root() . '/share/db_schema.dba' );
        $back = ( new expDuckDBSchema( array( 'instance' => $db ) ) )->schema( array( 'format' => 'generic' ) );
        foreach ( $schema as $table => $definition )
        {
            if ( $table === '_info' )
                continue;
            $this->assertArrayHasKey( $table, $back, "table $table" );
            $expected = array_keys( $definition['fields'] );
            sort( $expected );
            $this->assertSame( $expected, array_keys( $back[$table]['fields'] ), "columns of $table" );
            foreach ( $definition['indexes'] as $name => $index )
                if ( $index['type'] === 'primary' )
                    $this->assertSame( $index['fields'], $back[$table]['indexes']['PRIMARY']['fields'], "primary key of $table" );
        }
        $this->assertSame( 'auto_increment', $back['ezcontentobject']['fields']['id']['type'] );
        $this->assertSame( 'varchar', $back['ezcontentobject']['fields']['remote_id']['type'] );
    }

    /** DL-04 */
    public function testTransactions()
    {
        $db = $this->db();
        $db->query( 'CREATE TABLE t (id INTEGER PRIMARY KEY, name VARCHAR)' );
        $db->begin();
        $db->query( "INSERT INTO t VALUES (1, 'a')" );
        $db->begin();
        $db->query( "INSERT INTO t VALUES (2, 'b')" );
        $db->commit();
        $db->commit();
        $this->assertSame( array( '1', '2' ), $db->arrayQuery( 'SELECT id FROM t ORDER BY id', array( 'column' => 'id' ) ) );

        $db->begin();
        $db->query( "INSERT INTO t VALUES (3, 'c')" );
        $db->rollback();
        $this->assertSame( 2, count( $db->arrayQuery( 'SELECT id FROM t' ) ) );

        // a failed statement inside a transaction (eZDB's exception mode, as the kernel's callers that catch it use)
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        $db->begin();
        try
        {
            $db->query( "INSERT INTO t VALUES (1, 'duplicate')" );
            $this->fail( 'no exception' );
        }
        catch ( eZDBException $e )
        {
            $db->rollback();
        }
        $db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
        $this->assertTrue( $db->query( "INSERT INTO t VALUES (4, 'after')" ), 'the connection works after a failed transaction' );
        $this->assertSame( 0, $db->transactionCounter() );
    }

    /** DL-05 */
    public function testSerialIds()
    {
        $db = $this->db();
        $db->query( 'CREATE SEQUENCE ezx_id_seq START 1' );
        $db->query( "CREATE TABLE ezx (id INTEGER DEFAULT nextval('ezx_id_seq') NOT NULL PRIMARY KEY, name VARCHAR DEFAULT '' NOT NULL)" );
        $db->query( "INSERT INTO ezx (name) VALUES ('a')" );
        $this->assertSame( 1, $db->lastSerialID( 'ezx', 'id' ) );
        $db->query( "INSERT INTO ezx (id, name) VALUES (40, 'given')" );
        $this->assertTrue( $db->correctSequenceValues() );
        $db->query( "INSERT INTO ezx (name) VALUES ('b')" );
        $this->assertGreaterThan( 40, $db->lastSerialID( 'ezx', 'id' ) );
    }

    /** DL-06 */
    public function testErrors()
    {
        $db = $this->db();
        $db->query( 'CREATE TABLE t (id INTEGER PRIMARY KEY)' );
        $db->query( 'INSERT INTO t VALUES (1)' );
        $this->assertFalse( $db->query( 'INSERT INTO t VALUES (1)' ) );
        $this->assertSame( '23505', $db->errorNumber() );
        $this->assertFalse( $db->arrayQuery( 'SELECT * FROM missing_table' ) );
        $this->assertSame( '42P01', $db->errorNumber() );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            $db->query( 'INSERT INTO t VALUES (1)' );
            $this->fail( 'no exception' );
        }
        catch ( eZDBException $e )
        {
            $this->assertSame( '23505', $e->getCode() );
        }
    }

    /** DL-07 */
    public function testPortableHelpers()
    {
        $db = $this->db();
        $db->query( 'CREATE TABLE t (id INTEGER PRIMARY KEY, name VARCHAR, created INTEGER)' );
        $db->query( "INSERT INTO t VALUES (1, 'b', 86400), (2, 'a', 0), (3, 'c', 0)" );
        $this->assertSame( array( '2', '3' ), array_values( $db->arrayQuery( $db->sqlLimit( 'SELECT id FROM t ORDER BY id', 2, 1 ), array( 'column' => 'id' ) ) ) );
        $this->assertSame( array( '3' ), array_values( $db->arrayQuery( $db->sqlLimit( 'SELECT id FROM t ORDER BY id', false, 2 ), array( 'column' => 'id' ) ) ) );
        $this->assertTrue( $db->query( $db->sqlUpsert( 't', array( 'id' => 1, 'name' => "it's", 'created' => 5 ), array( 'id' ) ) ) );
        $this->assertTrue( $db->query( $db->sqlUpsert( 't', array( 'id' => 9, 'name' => 'new', 'created' => 5 ), array( 'id' ) ) ) );
        $this->assertSame( "it's", $db->arrayQuery( 'SELECT name FROM t WHERE id = 1', array( 'column' => 'name' ) )[0] );
        $this->assertSame( 4, count( $db->arrayQuery( 'SELECT id FROM t' ) ) );
        $rows = $db->arrayQuery( 'SELECT ' . $db->sqlGroupConcat( 'name', '|', 'name' ) . ' AS g FROM t WHERE id IN (2, 3)' );
        $this->assertSame( 'a|c', $rows[0]['g'] );
        $now = (int)$db->arrayQuery( 'SELECT ' . $db->sqlUnixTimestamp() . ' AS n' )[0]['n'];
        $this->assertEqualsWithDelta( time(), $now, 5 );
        $this->assertSame( '1970-01-02 00:00:00', $db->arrayQuery( 'SELECT ' . $db->sqlFromUnixTimestamp( '86400' ) . ' AS d' )[0]['d'] );
        $this->assertSame( 1, count( $db->arrayQuery( $db->sqlForUpdate( 'SELECT id FROM t WHERE id = 2' ) ) ) );
        $this->assertSame( 1, count( $db->arrayQuery( 'SELECT id FROM t WHERE id = 2 FOR UPDATE' ) ) );
    }

    /** DL-08 */
    public function testReadOnlyFirstAndSharedReaders()
    {
        $file = expDuckDBTestKit::tempFile( 'shared' );
        $writer = $this->db( $file );
        $writer->query( 'CREATE TABLE t (id INTEGER)' );
        $writer->query( 'INSERT INTO t VALUES (1)' );
        $writer->close();

        $db = $this->db( $file );
        $this->assertSame( 'READ_ONLY', $db->openMode() );
        $this->assertSame( 1, count( $db->arrayQuery( 'SELECT id FROM t' ) ) );
        // another process reads at the same time
        $this->assertSame( "1\n", $this->child( $file, 'read', 0 ) );
        $db->query( 'INSERT INTO t VALUES (2)' );
        $this->assertSame( 'READ_WRITE', $db->openMode() );
        $this->assertSame( 2, count( $db->arrayQuery( 'SELECT id FROM t' ) ) );
    }

    /** DL-09 */
    public function testLockWait()
    {
        $file = expDuckDBTestKit::tempFile( 'locked' );
        $db = $this->db( $file );
        $db->query( 'CREATE TABLE t (id INTEGER)' );
        $db->close();

        // a process that holds the file to write for 1.5 seconds
        $holder = $this->startChild( $file, 'hold', 1.5 );
        usleep( 500000 );
        $started = microtime( true );
        try
        {
            $this->db( $file, array( 'AccessMode' => 'read_write', 'LockWait' => 0.2 ) );
            $this->fail( 'the open did not wait for the lock' );
        }
        catch ( eZDBNoConnectionException $e )
        {
            $this->assertStringContainsString( '55P03', $e->getMessage() );
        }
        $waited = $this->db( $file, array( 'AccessMode' => 'read_write', 'LockWait' => 10 ) );
        $this->assertTrue( $waited->isConnected() );
        $this->assertGreaterThan( 0.5, microtime( true ) - $started );
        $this->assertSame( 1, count( $waited->arrayQuery( 'SELECT id FROM t' ) ), 'the holder\'s row is there' );
        proc_close( $holder );
    }

    /** DL-10 */
    public function testIntegerDivisionAndRemoveDatabase()
    {
        $file = expDuckDBTestKit::tempFile( 'misc' );
        $db = $this->db( $file );
        $this->assertSame( '3', $db->arrayQuery( 'SELECT 7 / 2 AS q' )[0]['q'] );
        $db->query( 'CREATE SEQUENCE s1' );
        $db->query( "CREATE TABLE t (id INTEGER DEFAULT nextval('s1'), name VARCHAR)" );
        $db->query( 'CREATE INDEX t_name ON t (name)' );
        $db->query( 'CREATE VIEW v AS SELECT * FROM t' );
        $this->assertTrue( $db->removeDatabase( $file ) );
        $this->assertSame( array(), $db->relationList() );
        $this->assertSame( array(), $db->relationList( eZDBInterface::RELATION_SEQUENCE ) );
        $this->assertSame( array(), $db->relationList( eZDBInterface::RELATION_VIEW ) );
    }


    /** DL-11 */
    public function testDataTableConnection()
    {
        $dir = eZSys::rootDir() . '/var/datatable';
        if ( !is_dir( $dir ) )
            mkdir( $dir, 0775, true );
        $file = 'var/datatable/test-exp-duckdb-live-' . bin2hex( random_bytes( 4 ) ) . '.duckdb';
        $engines = expDataConnections::engines();
        $this->assertTrue( $engines['duckdb']['available'], $engines['duckdb']['why'] );
        $descriptor = array( 'identifier' => 'duckdb_live', 'engine' => 'duckdb', 'database' => $file );
        $this->assertSame( array(), expDataConnections::problems( $descriptor ) );
        try
        {
            $test = expDataConnections::test( $descriptor );
            $this->assertTrue( $test['ok'], $test['error'] );
            $this->assertSame( 'ez', $test['via'] );
            $db = expDataConnections::open( $descriptor );
            $this->open[] = $db;
            $this->assertInstanceOf( 'expDuckDBDB', $db );
            $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
            $schema = expDataTableSchema::fromDefinition( array( 'name' => 'exp_duck_dt', 'increment_key' => 'id',
                'fields' => array( 'id' => array( 'datatype' => 'integer' ), 'title' => array( 'datatype' => 'string' ), 'score' => array( 'datatype' => 'float' ) ),
                'keys' => array( 'id' ) ) );
            $result = expDataTableSchema::apply( $schema, $db );
            $this->assertTrue( $result['ok'], json_encode( $result['tables'] ) );
            $db->query( "INSERT INTO exp_duck_dt ( title, score ) VALUES ( 'Täst', 1.5 )" );
            $this->assertSame( 1, $db->lastSerialID( 'exp_duck_dt', 'id' ) );
            $rows = $db->arrayQuery( 'SELECT title, score FROM exp_duck_dt' );
            $this->assertSame( 'Täst', $rows[0]['title'] );
            $this->assertEqualsWithDelta( 1.5, (float)$rows[0]['score'], 0.0001 );
            $again = expDataTableSchema::plan( $schema, $db );
            $this->assertSame( 'none', $again['tables']['exp_duck_dt']['action'], json_encode( $again['tables']['exp_duck_dt'] ) );
            $columns = expDataTableDescriber::columns( $db, 'exp_duck_dt' );
            $this->assertNotEmpty( $columns );
        }
        finally
        {
            foreach ( $this->open as $db )
                $db->close();
            $this->open = array();
            expDataConnections::closeAll();
            foreach ( array( $file, $file . '.wal' ) as $path )
                if ( is_file( eZSys::rootDir() . '/' . $path ) )
                    unlink( eZSys::rootDir() . '/' . $path );
        }
    }

    /** A table with a primary key, indexes over several columns and rows */
    private static function indexedTable( $db )
    {
        foreach ( array( 'DROP TABLE IF EXISTS t', 'DROP SEQUENCE IF EXISTS t_id_seq', 'CREATE SEQUENCE t_id_seq',
                         "CREATE TABLE t ( id integer DEFAULT nextval('t_id_seq') NOT NULL, a integer DEFAULT 0 NOT NULL, b varchar DEFAULT '' NOT NULL,
                                           c integer DEFAULT 0 NOT NULL, d integer, PRIMARY KEY ( id ) )",
                         'CREATE INDEX t_a ON t ( a )', 'CREATE UNIQUE INDEX "t own" ON t ( c, id )', 'CREATE INDEX t_lower ON t ( lower( b ) )',
                         "INSERT INTO t ( a, b, c, d ) VALUES ( 1, 'one', 10, NULL ), ( 2, 'it''s two', 20, 5 )" ) as $sql )
            $db->query( $sql );
    }

    private static function indexesOf( $db )
    {
        return $db->arrayQuery( "SELECT index_name, is_unique, sql FROM duckdb_indexes() WHERE table_name = 't' ORDER BY index_name" );
    }

    private static function columnsOf( $db )
    {
        $columns = array();
        foreach ( $db->arrayQuery( "SELECT column_name, data_type, is_nullable, column_default FROM duckdb_columns() WHERE table_name = 't' ORDER BY column_index" ) as $row )
            $columns[$row['column_name']] = $row['data_type'] . ( in_array( strtolower( (string)$row['is_nullable'] ), array( '0', 'false' ), true ) ? ' NOT NULL' : '' );
        return $columns;
    }

    /** DL-12 */
    public function testColumnsOfATableWithIndexes()
    {
        $db = $this->db();
        $handler = new expDuckDBSchema( array( 'instance' => $db ) );
        $big = array( 'type' => 'bigint', 'length' => 20, 'not_null' => '1', 'default' => '0' );
        $old = array( 'id' => 'INTEGER NOT NULL', 'a' => 'INTEGER NOT NULL', 'b' => 'VARCHAR NOT NULL', 'c' => 'INTEGER NOT NULL', 'd' => 'INTEGER' );
        $rows = array( array( 'id' => '1', 'a' => '1', 'b' => 'one', 'c' => '10', 'd' => null ), array( 'id' => '2', 'a' => '2', 'b' => "it's two", 'c' => '20', 'd' => '5' ) );
        $filled = $rows;
        $filled[0]['d'] = '0';
        $added = array( $rows[0] + array( 'n' => 'x' ), $rows[1] + array( 'n' => 'x' ) );
        $without = function ( $column ) use ( $rows ) {
            return array_map( function ( $row ) use ( $column ) { unset( $row[$column] ); return $row; }, $rows );
        };
        $cases = array(
            'add a NOT NULL column' => array( $handler->generateAddFieldSql( 't', 'n', array( 'type' => 'varchar', 'length' => 20, 'not_null' => '1', 'default' => 'x' ), array() ),
                                              $old + array( 'n' => 'VARCHAR NOT NULL' ), $added, array() ),
            'change an indexed column' => array( $handler->generateAlterFieldSql( 't', 'a', $big, array() ), array( 'a' => 'BIGINT NOT NULL' ) + $old, $rows, array() ),
            'change a column with a NULL to NOT NULL' => array( $handler->generateAlterFieldSql( 't', 'd', $big, array() ), array( 'd' => 'BIGINT NOT NULL' ) + $old, $filled, array() ),
            'change a NOT NULL column to one that may be NULL' => array( $handler->generateAlterFieldSql( 't', 'c', array( 'type' => 'int', 'length' => 11, 'not_null' => 0, 'default' => null ), array() ),
                                                                         array( 'c' => 'INTEGER' ) + $old, $rows, array() ),
            'change a text column' => array( $handler->generateAlterFieldSql( 't', 'b', array( 'type' => 'longtext', 'not_null' => 0, 'default' => null ), array() ), array( 'b' => 'VARCHAR' ) + $old, $rows, array() ),
            'drop an indexed column' => array( $handler->generateDropFieldSql( 't', 'a', array() ), array_diff_key( $old, array( 'a' => 1 ) ), $without( 'a' ), array( 't_a' ) ),
            'drop a column without an index' => array( $handler->generateDropFieldSql( 't', 'd', array() ), array_diff_key( $old, array( 'd' => 1 ) ), $without( 'd' ), array() ),
        );
        foreach ( $cases as $name => $case )
        {
            self::indexedTable( $db );
            $indexes = self::indexesOf( $db );
            $this->assertCount( 3, $indexes );
            expUpgradeCatalog::execute( $db, $case[0] );
            $columns = self::columnsOf( $db );
            $this->assertSame( array_keys( array_intersect_key( $old, $columns ) + $columns ), array_keys( $columns ), "$name: the order of the columns" );
            $this->assertEquals( $case[1], $columns, "$name: the columns" );
            $this->assertEquals( $case[2], $db->arrayQuery( 'SELECT * FROM t ORDER BY id' ), "$name: the rows" );
            $kept = array_values( array_filter( $indexes, function ( $index ) use ( $case ) { return !in_array( $index['index_name'], $case[3], true ); } ) );
            $this->assertSame( $kept, self::indexesOf( $db ), "$name: the indexes" );
            $this->assertSame( array(), $db->unfinishedIndexes(), $name );
            $this->assertNotContains( expDuckDBIndexKeeper::TABLE, $db->relationList(), $name );
        }
    }

    /** DL-13 */
    public function testAChangeThatFailsKeepsTheIndexes()
    {
        $db = $this->db();
        self::indexedTable( $db );
        $before = array( self::indexesOf( $db ), self::columnsOf( $db ) );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        foreach ( array( 'ALTER TABLE t ALTER b TYPE integer' => 'Conver', 'ALTER TABLE t ALTER d SET NOT NULL' => 'NOT NULL constraint' ) as $sql => $error )
        {
            try
            {
                $db->query( $sql );
                $this->fail( "no error: $sql" );
            }
            catch ( eZDBException $e )
            {
                $this->assertStringContainsString( $error, $e->getMessage() );
            }
            $this->assertSame( $before, array( self::indexesOf( $db ), self::columnsOf( $db ) ), $sql );
            $this->assertNotContains( expDuckDBIndexKeeper::TABLE, $db->relationList(), $sql );
        }
        $db->begin();
        try
        {
            $db->query( 'ALTER TABLE t ALTER a TYPE bigint' );
            $this->fail( 'no error in a transaction' );
        }
        catch ( eZDBException $e )
        {
            $db->rollback();
        }
        $db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
        $this->assertSame( $before, array( self::indexesOf( $db ), self::columnsOf( $db ) ), 'in a transaction' );
        $this->assertNotContains( expDuckDBIndexKeeper::TABLE, $db->relationList() );
    }

    /** DL-14 */
    public function testAKilledChangeIsFinishedLater()
    {
        if ( !function_exists( 'posix_kill' ) )
            $this->markTestSkipped( 'PHP has no posix extension' );
        $file = expDuckDBTestKit::tempFile( 'killed' );
        $db = $this->db( $file );
        self::indexedTable( $db );
        $indexes = self::indexesOf( $db );
        $rows = $db->arrayQuery( 'SELECT * FROM t ORDER BY id' );
        $db->close();
        $script = expDuckDBTestKit::tempFile( 'kill' ) . '.php';
        file_put_contents( $script, '<?php
foreach ( array( "expduckdbffi", "expduckdbindexkeeper" ) as $class )
    require ' . var_export( self::root(), true ) . ' . "/lib/ezdb/classes/$class.php";
class killedEngine extends expDuckDBFFI
{
    public $Left = 0;
    public function query( $sql, $wantRows = true )
    {
        if ( preg_match( "/^(CREATE|INSERT|DROP|ALTER)/", $sql ) && --$this->Left === 0 )
            posix_kill( getmypid(), 9 );
        return parent::query( $sql, $wantRows );
    }
}
$engine = new killedEngine( ' . var_export( $this->library, true ) . ' );
if ( !$engine->open( $argv[1], array( "access_mode" => "READ_WRITE" ) ) ) { echo $engine->Error; exit( 1 ); }
$engine->Left = (int)$argv[2];
$keeper = new expDuckDBIndexKeeper( $engine );
if ( $keeper->change( "ALTER TABLE t ALTER a TYPE " . $argv[3], "t" ) === false ) { echo $keeper->Error; exit( 1 ); }
$engine->close();
' );
        $lost = 0;
        for ( $stop = 1; $stop < 30; $stop++ )
        {
            $output = array();
            exec( escapeshellarg( PHP_BINARY ) . ' -d ffi.enable=true ' . escapeshellarg( $script ) . ' ' . escapeshellarg( $file ) . " $stop " . ( $stop % 2 ? 'bigint' : 'integer' ) . ' 2>&1', $output, $code );
            $this->assertContains( $code, array( 0, 137 ), implode( "\n", $output ) );
            $db = $this->db( $file );
            $missing = count( $indexes ) - count( self::indexesOf( $db ) );
            $lost += $missing > 0 ? 1 : 0;
            if ( $missing )
                $this->assertArrayHasKey( 't', $db->unfinishedIndexes(), "stopped at $stop: $missing indexes are missing and nobody knows" );
            $db->finishIndexes();
            $this->assertSame( $indexes, self::indexesOf( $db ), "stopped at $stop" );
            $this->assertSame( $rows, $db->arrayQuery( 'SELECT * FROM t ORDER BY id' ), "stopped at $stop" );
            $this->assertSame( array(), $db->unfinishedIndexes() );
            $db->close();
            if ( $code === 0 )
                break;
        }
        $this->assertSame( 0, $code, 'the change was never complete' );
        $this->assertGreaterThan( 8, $stop, 'the change was stopped at each of its statements' );
        $this->assertGreaterThan( 3, $lost, 'some of them had left indexes out' );
    }

    /** DL-15 */
    public function testAFileWithAnUnreadLogIsOpened()
    {
        if ( !function_exists( 'posix_kill' ) )
            $this->markTestSkipped( 'PHP has no posix extension' );
        foreach ( array( 'ALTER TABLE s ALTER a TYPE bigint', 'ALTER TABLE s ADD COLUMN n integer DEFAULT 3', 'ALTER TABLE s DROP COLUMN b' ) as $sql )
        {
            $file = $this->killedAfter( $sql );

            $plain = new expDuckDBFFI( $this->library );
            $unread = !$plain->open( $file, array( 'access_mode' => 'READ_ONLY' ) );
            if ( $unread )
            {
                $this->assertTrue( expDuckDBDB::isUnreadLog( $plain->Error ), $plain->Error );
                $log = md5_file( "$file.wal" );
                try
                {
                    $this->db( $file, array( 'AccessMode' => 'read_only' ) );
                    $this->fail( 'opened to read only' );
                }
                catch ( eZDBNoConnectionException $e )
                {
                    $this->assertSame( $log, md5_file( "$file.wal" ), 'the log is untouched' );
                }
            }
            $plain->close();
            if ( strpos( $plain->libraryVersion(), 'v1.5.6' ) === 0 )
                $this->assertTrue( $unread, 'DuckDB 1.5.6 has the fault this test is about' );

            $db = $this->db( $file );
            $columns = array_column( $db->arrayQuery( "SELECT column_name || ' ' || data_type AS c FROM duckdb_columns() WHERE table_name = 's' ORDER BY column_index" ), 'c' );
            $this->assertSame( array( array( 'id INTEGER', 'a BIGINT', 'b VARCHAR' ), array( 'id INTEGER', 'a INTEGER', 'b VARCHAR', 'n INTEGER' ), array( 'id INTEGER', 'a INTEGER' ) )
                               [strpos( $sql, 'TYPE' ) ? 0 : ( strpos( $sql, 'ADD' ) ? 1 : 2 )], $columns );
            $this->assertEquals( array( array( 'c' => 100, 's' => 5050 ) ), $db->arrayQuery( 'SELECT count(*) AS c, sum( a ) AS s FROM s' ) );
            $db->query( 'INSERT INTO s ( a ) VALUES ( 1 )' );
            $this->assertEquals( array( array( 'c' => 101 ) ), $db->arrayQuery( 'SELECT count( DISTINCT id ) AS c FROM s' ), 'the sequence goes on' );
            $db->close();
        }
    }

    /** DL-18 */
    public function testOneVersionInAProcess()
    {
        $first = new expDuckDBFFI( $this->library );
        $links = array();
        foreach ( array( 'same', 'other' ) as $name )
        {
            $links[$name] = expDuckDBTestKit::tempFile( $name ) . '.so';
            $this->assertTrue( symlink( realpath( $this->library ), $links[$name] ) );
        }
        $loaded = new ReflectionProperty( 'expDuckDBFFI', 'Loaded' );
        $before = $loaded->getValue();
        try
        {
            $same = new expDuckDBFFI( $links['same'] );
            $this->assertTrue( $same->open( ':memory:' ), $same->Error );
            $this->assertNotFalse( $same->query( 'SELECT 1' ), $same->Error );
            $same->close();

            $loaded->setValue( null, array( 'v0.9.0', '/first/libduckdb.so' ) );
            try
            {
                new expDuckDBFFI( $links['other'] );
                $this->fail( 'a second version is loaded' );
            }
            catch ( RuntimeException $e )
            {
                $this->assertStringContainsString( $first->libraryVersion() . ', and this PHP process uses v0.9.0 already (/first/libduckdb.so)', $e->getMessage() );
            }
        }
        finally
        {
            $loaded->setValue( null, $before );
            array_map( 'unlink', $links );
        }
    }

    /** The lines of warning.log about indexes that were left out */
    private static function leftOut()
    {
        $lines = array();
        foreach ( (array)glob( self::root() . '/var/{log,*/log}/warning.log', GLOB_BRACE ) as $file )
            $lines = array_merge( $lines, preg_grep( '/indexes not made again/', file( $file ) ) );
        return $lines;
    }

    /** DL-17 */
    public function testIndexesWhoseTableOrColumnIsGone()
    {
        $db = $this->db();
        $logged = count( self::leftOut() );
        self::indexedTable( $db );
        $db->query( 'ALTER TABLE t DROP COLUMN b' );
        $this->assertSame( '', (string)$db->errorMessage(), 'the column of an index on an expression is dropped' );
        $this->assertSame( array( 't own', 't_a' ), array_column( self::indexesOf( $db ), 'index_name' ) );
        $this->assertSame( array(), $db->unfinishedIndexes() );
        $db->query( 'ALTER TABLE t ALTER a TYPE bigint' );
        $this->assertSame( 'BIGINT NOT NULL', self::columnsOf( $db )['a'], 'the next change of the table' );
        $lines = self::leftOut();
        $this->assertCount( $logged + 1, $lines );
        $this->assertStringContainsString( 't_lower of t (gone: b)', end( $lines ) );
        $db->close();

        // stopped after the indexes were dropped, then the table is dropped too
        $file = expDuckDBTestKit::tempFile( 'gone' );
        $db = $this->db( $file );
        self::indexedTable( $db );
        $db->query( 'CREATE TABLE u ( id integer PRIMARY KEY, a integer )' );
        $db->query( 'CREATE INDEX u_a ON u ( a )' );
        $db->close();
        $engine = new class( $this->library ) extends expDuckDBFFI
        {
            public function query( $sql, $wantRows = true )
            {
                if ( strpos( $sql, 'ALTER' ) === 0 )
                    throw new RuntimeException( 'stopped' );
                return parent::query( $sql, $wantRows );
            }
        };
        $this->assertTrue( $engine->open( $file, array( 'access_mode' => 'READ_WRITE' ) ), $engine->Error );
        try
        {
            ( new expDuckDBIndexKeeper( $engine ) )->change( 'ALTER TABLE t ALTER a TYPE bigint', 't' );
            $this->fail( 'not stopped' );
        }
        catch ( RuntimeException $e )
        {
            $engine->close();
        }
        $db = $this->db( $file );
        $this->assertSame( array( 't' ), array_keys( $db->unfinishedIndexes() ) );
        $db->query( 'DROP TABLE t' );
        $db->query( 'ALTER TABLE u ALTER a TYPE bigint' );
        $this->assertSame( '', (string)$db->errorMessage(), 'another table is changed' );
        $this->assertEquals( array( array( 'n' => 'u_a' ) ), $db->arrayQuery( 'SELECT index_name AS n FROM duckdb_indexes()' ) );
        $this->assertSame( array(), $db->unfinishedIndexes() );
        $lines = self::leftOut();
        $this->assertCount( $logged + 2, $lines );
        $this->assertStringContainsString( 't_lower (the table t is gone)', end( $lines ) );
    }

    /** A file whose last process changed the table s, which has a serial id and 100 rows, and was killed after it */
    private function killedAfter( $sql )
    {
        $script = expDuckDBTestKit::tempFile( 'log' ) . '.php';
        file_put_contents( $script, '<?php
require ' . var_export( self::root() . '/lib/ezdb/classes/expduckdbffi.php', true ) . ';
$engine = new expDuckDBFFI( ' . var_export( $this->library, true ) . ' );
if ( !$engine->open( $argv[1], array( "access_mode" => "READ_WRITE" ) ) || $engine->query( $argv[2] ) === false ) { echo $engine->Error; exit( 1 ); }
posix_kill( getmypid(), 9 );
' );
        $file = expDuckDBTestKit::tempFile( "it's" );
        $db = $this->db( $file );
        $db->query( 'CREATE SEQUENCE s_s' );
        $db->query( "CREATE TABLE s ( id integer DEFAULT nextval('s_s') NOT NULL, a integer DEFAULT 0 NOT NULL, b varchar, PRIMARY KEY ( id ) )" );
        $db->query( "INSERT INTO s ( a, b ) SELECT range, 'x' FROM range( 1, 101 )" );
        $db->close();
        $output = array();
        exec( escapeshellarg( PHP_BINARY ) . ' -d ffi.enable=true ' . escapeshellarg( $script ) . ' ' . escapeshellarg( $file ) . ' ' . escapeshellarg( $sql ) . ' 2>&1', $output, $code );
        $this->assertSame( 137, $code, implode( "\n", $output ) );
        return $file;
    }

    /** DL-16 */
    public function testOneProcessRepairsAndKeepsTheLog()
    {
        if ( !function_exists( 'posix_kill' ) )
            $this->markTestSkipped( 'PHP has no posix extension' );
        $file = $this->killedAfter( 'ALTER TABLE s ALTER a TYPE bigint' );
        $plain = new expDuckDBFFI( $this->library );
        if ( $plain->open( $file, array( 'access_mode' => 'READ_ONLY' ) ) )
        {
            $plain->close();
            $this->markTestSkipped( 'DuckDB ' . $plain->libraryVersion() . ' reads its log itself: nothing to repair' );
        }
        // the driver in a process of its own, killed before the statement of the repair that begins with $argv[2]
        $script = expDuckDBTestKit::tempFile( 'open' ) . '.php';
        file_put_contents( $script, '<?php
chdir( ' . var_export( self::root(), true ) . ' );
require "autoload.php";
$GLOBALS["eZDebugEnabled"] = false;
class killedRepair extends expDuckDBFFI
{
    public $Stop = "";
    public function query( $sql, $wantRows = true )
    {
        if ( $this->Stop !== "" && strpos( $sql, $this->Stop ) === 0 )
            posix_kill( getmypid(), 9 );
        return parent::query( $sql, $wantRows );
    }
}
$library = ' . var_export( $this->library, true ) . ';
$engine = new killedRepair( $library );
$engine->Stop = isset( $argv[2] ) ? $argv[2] : "";
try
{
    $db = new expDuckDBDB( array( "database" => $argv[1], "duckdb_engine" => $engine, "duckdb" => array( "Library" => $library, "LockWait" => 30, "Threads" => 1 ) ) );
    $row = $db->arrayQuery( "SELECT count(*) AS c, sum( a ) AS s FROM s" );
    echo "rows ", $row[0]["c"], " sum ", $row[0]["s"], "\n";
    $db->close();
}
catch ( Exception $e )
{
    echo $e->getMessage(), "\n";
}
' );
        $command = array( PHP_BINARY, '-d', 'ffi.enable=true', $script, $file );
        $log = md5_file( "$file.wal" );
        foreach ( array( 'ATTACH', 'CHECKPOINT' ) as $stop )
        {
            $output = array();
            exec( implode( ' ', array_map( 'escapeshellarg', array_merge( $command, array( $stop ) ) ) ) . ' 2>&1', $output, $code );
            $this->assertSame( 137, $code, implode( "\n", $output ) );
            $this->assertSame( $log, md5_file( "$file.wal" ), "killed before $stop: the log is as it was" );
        }

        // more than once: whether two of them meet is a matter of the moment
        for ( $round = 0; $round < 10; $round++ )
        {
            $processes = $pipes = array();
            for ( $i = 0; $i < 8; $i++ )
                $processes[$i] = proc_open( $command, array( 1 => array( 'pipe', 'w' ), 2 => array( 'redirect', 1 ) ), $pipes[$i] );
            $answers = array();
            foreach ( $processes as $i => $process )
            {
                $answers[] = stream_get_contents( $pipes[$i][1] );
                proc_close( $process );
            }
            $this->assertSame( array_fill( 0, 8, "rows 100 sum 5050\n" ), $answers, "round $round" );
            $lines = 0;
            foreach ( (array)glob( self::root() . '/var/{log,*/log}/warning.log', GLOB_BRACE ) as $written )
                $lines += substr_count( file_get_contents( $written ), "DuckDB could not open $file after a killed process" );
            $this->assertSame( 1, $lines, "round $round: one process repaired and wrote one line" );
            $this->assertTrue( $plain->open( $file, array( 'access_mode' => 'READ_ONLY' ) ), $plain->Error );
            $plain->close();
            $file = $this->killedAfter( 'ALTER TABLE s ALTER a TYPE bigint' );
            $command[4] = $file;
        }
    }

    /**
     * Runs a child process with the binding: 'read' prints the rows of t, 'hold' opens the file to write, inserts a
     * row and keeps it open for $seconds.
     */
    private function child( $file, $mode, $seconds )
    {
        $process = $this->startChild( $file, $mode, $seconds );
        $out = stream_get_contents( $this->childOut );
        proc_close( $process );
        return $out;
    }

    private $childOut;

    private function startChild( $file, $mode, $seconds )
    {
        $script = expDuckDBTestKit::tempFile( 'child' ) . '.php';
        file_put_contents( $script, '<?php
require ' . var_export( self::root() . '/lib/ezdb/classes/expduckdbffi.php', true ) . ';
$duck = new expDuckDBFFI( ' . var_export( $this->library, true ) . ' );
if ( ' . var_export( $mode, true ) . ' === "read" ) {
    if ( !$duck->open( ' . var_export( $file, true ) . ', array( "access_mode" => "READ_ONLY" ) ) ) { echo $duck->Error; exit( 1 ); }
    foreach ( $duck->query( "SELECT id FROM t ORDER BY id" )["rows"] as $row ) echo $row["id"], "\n";
} else {
    if ( !$duck->open( ' . var_export( $file, true ) . ', array( "access_mode" => "READ_WRITE" ) ) ) { echo $duck->Error; exit( 1 ); }
    $duck->query( "INSERT INTO t VALUES (1)" );
    usleep( ' . (int)( $seconds * 1000000 ) . ' );
}
$duck->close();
' );
        $process = proc_open( array( PHP_BINARY, '-d', 'ffi.enable=true', $script ), array( 1 => array( 'pipe', 'w' ), 2 => array( 'file', '/dev/null', 'w' ) ), $pipes );
        $this->childOut = $pipes[1];
        return $process;
    }
}
