<?php
/**
 * The SQL query cache (lib/ezdb/classes/ezdbquerycache.php).
 *
 *  QC-01 — The tables a SELECT reads; not cacheable: not a plain SELECT, volatile, subquery in FROM
 *  QC-02 — The tables a write names, for every verb; unreadable writes are null
 *  QC-03 — A miss, a store, then a hit with the same rows
 *  QC-04 — A write to a table the result read makes it stale; a write elsewhere does not
 *  QC-05 — An unreadable write and a clear make everything stale
 *  QC-06 — In a transaction: reads are not cached, writes count at COMMIT and are dropped on ROLLBACK
 *  QC-07 — Temporary tables are never cached and never reach the state
 *  QC-08 — ExcludeTables, MaxRows and MaxAge
 *  QC-09 — Keys differ by statement, parameters, database and server
 *  QC-10 — A stored result is a copy: changing what a caller got changes nothing
 *  QC-11 — Mode=off stores and invalidates nothing
 *  QC-12 — A write by another process, seen through the state file, makes a result stale
 *  QC-13 — A stored result is answered without reading its tables again, but not once a table it read is excluded
 *  QC-14 — The database's own catalogue (sqlite_master, sqlite_stat1, pg_*, information_schema) is never cached
 *  QC-15 — Oracle: sequences, the clock, the SCN and the catalogue are never cached; PL/SQL blocks write
 *  QC-16 — Oracle: an ALTER SESSION SET of NLS_*, CURSOR_SHARING, TIME_ZONE writes nothing; any other makes everything stale
 *  QC-17 — The debug report: accumulators, one timing point, the bottom report as text and HTML
 *  QC-18 — No debug report without the debug output or with Report=disabled
 *  QC-19 — Oracle: connections with the same session settings share results, also with NLS_COMP/NLS_SORT
 *  QC-20 — Oracle: a result is never answered to a session with other settings
 *  QC-21 — Literals are masked under SQL-standard and MySQL backslash quoting
 *  QC-22 — The debug report starts again after eZDebug::reset() and per request
 *  QC-23 — debugSnapshot(): the report's figures for the Exp Debug bar, null without the debug output
 *  QC-24 — inventory(): the APCu entries by table and the largest ones, without statement text
 *  QC-25 — storage(): Storage=file, auto (APCu, else files; none on the command line), apcu
 *  QC-26 — The file storage: one file per result, a hit in the next request, stale after a write
 *  QC-27 — A result file never makes objects; a broken file is a miss
 *  QC-28 — cleanupFiles(), status() and inventory() with the files; a clear removes them
 *  QC-29 — A result file is only ever named by a key (hex digits): no path leaves the directory
 *  QC-30 — The requests sweep the result files at most once per interval, one at a time, within a time budget
 *  QC-31 — Storage=auto uses the files in every web process, a Velocity worker (cli SAPI) included
 *  QC-32 — apcuRoom(): room only with more than ApcuReserve percent of APCu free
 *  QC-33 — Below the reserve a result stays in the request and is counted; files have no reserve
 *  QC-34 — purgeExpired() frees the memory of the expired entries, once a minute for the pool
 *  QC-35 — In a web request (a Velocity worker too) the purge runs at the end of the request, registered once
 *  QC-36 — One time base for the saved share: the script start (REQUEST_TIME_FLOAT without it) to the end the bar sets
 *  QC-37 — The report row says how many times as long the page would have taken without the cache
 *  QC-38 — Statements whose tables cannot all be told are not cached: a derived table, an index hint, PARTITION,
 *           LATERAL, ONLY or TABLE() in FROM, a parenthesised join, a comma list after ON, a quoted name with a
 *           space, a comment, q'' and E'' literals, a backslash that ends a literal differently per database;
 *           each SELECT of MINUS/INTERSECT/EXCEPT and STRAIGHT_JOIN are read
 *  QC-39 — Results kept under a state file that is gone are not answered again (the file deleted with the cache
 *           directory, APCu or the result files still there)
 *  QC-40 — A write that cannot take the state lock makes everything stale
 *  QC-41 — The memo keeps at most MEMO_MAX results, the least recently used goes first
 *  QC-42 — The key carries the database user, port and socket: two sites on one server do not share results
 *  QC-43 — PostgreSQL and SQLite: a backslash does not escape (standard_conforming_strings off: it does), quoted
 *           names with an apostrophe, unterminated literals, E'' and dollar quoting, # is no comment, their volatile
 *           functions
 *  QC-44 — PostgreSQL and SQLite writes: ONLY, TRUNCATE and DROP TABLE lists, CASCADE, INSERT OR REPLACE, RENAME TO;
 *           a name that cannot be read makes the write unreadable
 *  QC-45 — A lock taken on a state.lock that was deleted meanwhile is taken again on the new file
 *  QC-46 — A persistent worker (Velocity) starts every request from the state on disk: another process's write and a
 *           replaced state file count at once, the memo is empty, a lock failure is logged once per request
 *  QC-47 — A lock failure is shown to the admin: Setup > System information (any process), the debug output; a clear
 *           forgets it
 *  QC-48 — A cluster in shared mode: a write on one server makes the results another server kept stale at once
 *  QC-49 — A cluster: the results stay each server's own; only the state is in the shared directory
 *  QC-50 — One server (no shared directory), or request mode: the state stays in the server's own directory
 *  QC-51 — A clear on one server of a cluster makes every server's results stale
 *  QC-52 — A catalogue table named with its schema (information_schema.columns, pg_catalog.pg_attribute, mysql.user,
 *           sys.tables, SYS.ALL_TAB_COLUMNS, temp.x ...) is never cached on any engine: a schema check after an
 *           ALTER TABLE reads the new column types
 *  QC-53 — A change to the schema (CREATE, ALTER, DROP, RENAME, COMMENT ON, GRANT, REVOKE) makes everything stale,
 *           inside a transaction at COMMIT; TRUNCATE stays a write of its tables
 *
 * No database: the driver is a stand-in object with the properties the cache
 * reads, and the state lives in a directory of its own under var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file.
 * @package tests
 * @group querycache
 */

require_once __DIR__ . '/../../../../lib/ezdb/classes/ezdbquerycache.php';

#[\PHPUnit\Framework\Attributes\Group('querycache')]
class eZDBQueryCacheTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $db;

    protected function setUp(): void
    {
        $this->dir = dirname( __DIR__, 4 ) . '/var/tmp/querycache-test-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir, 0770, true );
        eZDBQueryCache::setStateDir( $this->dir );
        $this->newRequest();
        $this->db = $this->driver();
    }

    protected function tearDown(): void
    {
        eZDBQueryCache::resetRequest();
        eZDBQueryCache::setStateDir( null );
        eZDBQueryCache::setLocalDir( null );
        eZDBQueryCache::setSettings( null );
        eZDBQueryCache::setApcuFree( null );
        $this->removeDir( $this->dir );
    }

    private function removeDir( $dir )
    {
        foreach ( array_merge( glob( $dir . '/*' ), glob( $dir . '/.[!.]*' ) ) as $f )
            is_dir( $f ) ? $this->removeDir( $f ) : unlink( $f );
        rmdir( $dir );
    }

    private function newRequest( array $settings = array() )
    {
        eZDBQueryCache::resetRequest();
        eZDBQueryCache::setSettings( $settings + array( 'mode' => 'request', 'maxAge' => 300, 'maxRows' => 5000, 'exclude' => array() ) );
    }

    private function driver( $database = 'site', $server = 'localhost' )
    {
        $db = new stdClass();
        $db->TransactionCounter = 0;
        $db->DB = $database;
        $db->Server = $server;
        return $db;
    }

    /** What arrayQuery() does: the cached rows, or null after storing $rows as the database's answer. */
    private function select( $sql, array $rows = array( array( 'id' => 1 ) ), $params = array(), $db = null )
    {
        $ticket = eZDBQueryCache::lookup( $db ?: $this->db, $sql, $params, $hit );
        if ( $hit !== null )
            return $hit;
        eZDBQueryCache::store( $ticket, $rows );
        return null;
    }

    /**
     * An installation that has run before: its state file exists. The first file written gets an id of its own, and
     * results kept before it (under no file) are not answered under it.
     */
    private function existingState()
    {
        eZDBQueryCache::clearAll();
        usleep( 5 );
    }

    private function write( $sql )
    {
        // Entries and writes carry microtime(): keep them from sharing one.
        usleep( 5 );
        eZDBQueryCache::noteWrite( $this->db, $sql );
        usleep( 5 );
    }

    /** QC-01 */
    public function testReadTables()
    {
        $cases = array(
            'SELECT * FROM ezcontentobject WHERE id = 1' => array( 'ezcontentobject' ),
            'SELECT a.id FROM ezcontentobject a, ezcontentobject_tree t WHERE a.id = t.contentobject_id' => array( 'ezcontentobject', 'ezcontentobject_tree' ),
            'SELECT * FROM `ezuser` u LEFT JOIN ezuser_setting s ON s.user_id = u.contentobject_id' => array( 'ezuser', 'ezuser_setting' ),
            'SELECT count(*) FROM db.ezcontentclass AS c' => array( 'ezcontentclass' ),
            "SELECT id FROM ezurlalias_ml WHERE text = 'from ezfake where'" => array( 'ezurlalias_ml' ),
        );
        foreach ( $cases as $sql => $want )
        {
            $got = eZDBQueryCache::readTables( $sql );
            $this->assertIsArray( $got, $sql );
            sort( $got );
            sort( $want );
            $this->assertSame( $want, $got, $sql );
        }
        foreach ( array(
            'UPDATE ezcontentobject SET name = 1',
            'SELECT * FROM ezsession WHERE expiration_time > UNIX_TIMESTAMP()',
            'SELECT NOW() FROM ezcontentobject',
            'SELECT * FROM ezcontentobject ORDER BY RAND()',
            'SELECT * FROM ezcontentobject WHERE id = 1 FOR UPDATE',
            'SELECT SQL_CALC_FOUND_ROWS * FROM ezcontentobject',
            'SELECT * FROM ( SELECT id FROM ezcontentobject ) x',
            'SELECT @@version',
        ) as $sql )
            $this->assertNull( eZDBQueryCache::readTables( $sql ), $sql );
    }

    /** QC-38 */
    public function testReadTablesNotFooled()
    {
        // each SELECT of a set operation is read
        foreach ( array( 'MINUS', 'INTERSECT', 'EXCEPT', 'UNION' ) as $op )
        {
            $got = eZDBQueryCache::readTables( "SELECT id FROM a $op SELECT id, name FROM b" );
            sort( $got );
            $this->assertSame( array( 'a', 'b' ), $got, $op );
        }
        // a derived table hid its own FROM and everything after it: before, only c was found
        foreach ( array(
            'SELECT * FROM ( SELECT id FROM a ) x, b JOIN c ON c.id = x.id',
            'SELECT * FROM b, ( SELECT id FROM a ) x JOIN c ON c.id = x.id',
            'SELECT * FROM TABLE( f() ) t JOIN c ON c.id = t.id',
            // a comment, with and without an apostrophe that pairs with the next literal
            "SELECT * FROM a -- it's\n JOIN b ON b.id = a.id WHERE a.x = 'y'",
            'SELECT * FROM a /* JOIN b */ WHERE 1 = 1',
        ) as $sql )
            $this->assertNull( eZDBQueryCache::readTables( $sql ), $sql );
        // forms that hid tables before, on MySQL (true) and Oracle (false)
        foreach ( array(
            array( 'SELECT * FROM a FORCE INDEX (i), b WHERE a.i = b.i', true ),
            array( 'SELECT * FROM a PARTITION (p), b WHERE a.i = b.i', true ),
            array( 'SELECT * FROM a LEFT JOIN ( b JOIN c ON b.i = c.i ) ON a.i = b.i', true ),
            array( 'SELECT * FROM a JOIN b ON a.i = b.i, c WHERE 1 = 1', true ),
            array( 'SELECT * FROM a JOIN b ON a.i IN ( 1, 2 ), c WHERE 1 = 1', true ),
            array( 'SELECT * FROM a JOIN b USING ( i ), c WHERE c.x = 1', true ),
            array( 'SELECT * FROM a JOIN b x, c WHERE 1 = 1', true ),
            array( 'SELECT * FROM a CROSS JOIN b , c', true ),
            array( 'SELECT * FROM a NATURAL JOIN b , c', false ),
            array( 'SELECT * FROM t, LATERAL ( SELECT 1 FROM u ) x', false ),
            array( 'SELECT * FROM ONLY a', false ),
            array( 'SELECT * FROM `my table` x', true ),
            array( 'SELECT * FROM "My Table" x', false ),
            array( "SELECT * FROM a WHERE x = q'[it's]' AND y IN ( SELECT id FROM b WHERE z = '1' )", false ),
            array( "SELECT * FROM a WHERE x = E'it\\'s' AND y IN ( SELECT id FROM b WHERE z = '1' )", false ),
            array( "SELECT * FROM a # it's\n JOIN b ON 1 WHERE x = 'y'", true ),
        ) as $case )
            $this->assertNull( eZDBQueryCache::readTables( $case[0], $case[1] ), $case[0] );
        $got = eZDBQueryCache::readTables( 'SELECT * FROM a STRAIGHT_JOIN b ON a.i = b.i', true );
        sort( $got );
        $this->assertSame( array( 'a', 'b' ), $got, 'STRAIGHT_JOIN' );
        // a literal that ends in a lone e or q is a value, not an E'' or q'' literal
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE n = 'Plan e' AND m = 'x'", false ) );
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE n = 'Tom e''s'", false ) );
        $this->assertSame( array( 'a' ), eZDBQueryCache::writtenTables( "UPDATE a SET n = 'Plan e' WHERE id = 1", true ) );
        $this->assertSame( array( 'a' ), eZDBQueryCache::writtenTables( "INSERT INTO a (n) VALUES ('Nr. q')", false ) );
        // MySQL's double-quoted string with an apostrophe
        $got = eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = \"it's\" AND y IN ( SELECT id FROM b WHERE z = '1' )", true );
        sort( $got );
        $this->assertSame( array( 'a', 'b' ), $got, 'double-quoted string' );
        // what the kernel sends stays cacheable: lists in IN (), a join with a subquery in WHERE
        $got = eZDBQueryCache::readTables( 'SELECT * FROM ezcontentobject o LEFT JOIN ezcontentobject_name n ON o.id = n.contentobject_id AND n.content_version IN ( 1, 2 ) WHERE o.id IN ( SELECT contentobject_id FROM ezcontentobject_tree WHERE parent_node_id = 2 ) ORDER BY o.id, n.name', false );
        sort( $got );
        $this->assertSame( array( 'ezcontentobject', 'ezcontentobject_name', 'ezcontentobject_tree' ), $got );
        // 'C:\' is a whole literal in Oracle, not in MySQL: the table in between depends on the database
        $sql = "SELECT * FROM a WHERE x = 'C:\\' AND y IN ( SELECT id FROM b WHERE z = '1' )";
        $this->assertNull( eZDBQueryCache::readTables( $sql ), 'unknown database' );
        $got = eZDBQueryCache::readTables( $sql, false );
        sort( $got );
        $this->assertSame( array( 'a', 'b' ), $got, 'Oracle' );
        $this->assertNull( eZDBQueryCache::writtenTables( "UPDATE a SET x = 'C:\\' WHERE y = '1'" ), 'write, unknown database' );
        $this->assertSame( array( 'a' ), eZDBQueryCache::writtenTables( "UPDATE a SET x = 'C:\\' WHERE y = '1'", false ), 'write, Oracle' );
        // MySQL's escaped quote stays one literal
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = 'it\\'s'", true ) );
        $this->assertSame( array( 'a' ), eZDBQueryCache::writtenTables( "INSERT INTO a (x) VALUES ('it\\'s')", true ) );
        // a backslash that ends no literal differently changes nothing
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = 'a\\nb'" ) );
        // the database says how its literals end
        $mysql = new class { function databaseName() { return 'mysql'; } };
        $oracle = new class { function databaseName() { return 'oracle'; } };
        $this->assertTrue( eZDBQueryCache::backslashEscapes( $mysql ) );
        $this->assertFalse( eZDBQueryCache::backslashEscapes( $oracle ) );
        $this->assertNull( eZDBQueryCache::backslashEscapes( $this->db ) );
        // SAMPLE reads a random share
        $this->assertNull( eZDBQueryCache::readTables( 'SELECT * FROM a SAMPLE (10)' ) );
    }

    /** QC-02 */
    public function testWrittenTables()
    {
        $cases = array(
            'INSERT INTO ezcontentobject (id) VALUES (1)' => array( 'ezcontentobject' ),
            'INSERT IGNORE INTO `ezurl` (id) VALUES (1)' => array( 'ezurl' ),
            'REPLACE INTO ezpreferences (a) VALUES (1)' => array( 'ezpreferences' ),
            'UPDATE ezcontentobject_tree SET is_hidden = 1 WHERE node_id = 2' => array( 'ezcontentobject_tree' ),
            'UPDATE a, b SET a.x = b.x WHERE a.id = b.id' => array( 'a', 'b' ),
            'DELETE FROM ezcontentobject_link WHERE id = 1' => array( 'ezcontentobject_link' ),
            'DELETE a FROM a JOIN b ON a.x = b.x WHERE 1' => array( 'a', 'b' ),
            'TRUNCATE TABLE ezsearch_word' => array( 'ezsearch_word' ),
            'CREATE TABLE foo (id int)' => array( 'foo' ),
            'ALTER TABLE ezcontentobject ADD x int' => array( 'ezcontentobject' ),
            'DROP TABLE IF EXISTS foo' => array( 'foo' ),
            'CREATE INDEX i ON ezcontentobject (x)' => array( 'ezcontentobject' ),
            'RENAME TABLE a TO b' => array( 'a', 'b' ),
        );
        foreach ( $cases as $sql => $want )
        {
            $got = eZDBQueryCache::writtenTables( $sql );
            $this->assertIsArray( $got, $sql );
            sort( $got );
            sort( $want );
            $this->assertSame( $want, $got, $sql );
        }
        $this->assertNull( eZDBQueryCache::writtenTables( 'CALL some_procedure()' ) );
    }

    /** QC-03 */
    public function testMissStoreHit()
    {
        $rows = array( array( 'id' => 1, 'name' => 'Home' ), array( 'id' => 2, 'name' => 'Media' ) );
        $this->assertNull( $this->select( 'SELECT id, name FROM ezcontentobject', $rows ) );
        $this->assertSame( $rows, $this->select( 'SELECT id, name FROM ezcontentobject' ) );
        $this->assertSame( 1, eZDBQueryCache::$stats['hits'] );
        $this->assertSame( 1, eZDBQueryCache::$stats['misses'] );
        $this->assertSame( 1, eZDBQueryCache::$stats['stores'] );
    }

    /** QC-04 */
    public function testWriteToAReadTableMakesItStale()
    {
        $sql = 'SELECT * FROM ezcontentobject o, ezcontentobject_name n WHERE o.id = n.contentobject_id';
        $this->existingState();
        $this->select( $sql );
        $this->write( 'UPDATE ezsection SET name = 1' );
        $this->assertNotNull( $this->select( $sql ), 'a write to another table leaves it current' );
        $this->write( "UPDATE ezcontentobject_name SET name = 'x'" );
        $this->assertNull( $this->select( $sql ), 'a write to a table it read makes it stale' );
        $this->assertNotNull( $this->select( $sql ), 'stored again after the write, and current' );
        $this->assertLessThanOrEqual( microtime( true ), eZDBQueryCache::freshState()['tables']['ezcontentobject_name'] );
    }

    /** QC-05 */
    public function testUnreadableWriteAndClearMakeEverythingStale()
    {
        $this->select( 'SELECT * FROM ezcontentobject' );
        $this->write( 'CALL some_procedure()' );
        $this->assertNull( $this->select( 'SELECT * FROM ezcontentobject' ), 'unreadable write' );

        $generation = eZDBQueryCache::freshState()['generation'];
        usleep( 5 );
        eZDBQueryCache::clearAll();
        usleep( 5 );
        $this->assertNull( $this->select( 'SELECT * FROM ezcontentobject' ), 'clear' );
        $this->assertGreaterThan( $generation, eZDBQueryCache::freshState()['generation'] );
    }

    /** QC-06 */
    public function testTransactions()
    {
        $sql = 'SELECT * FROM ezcontentobject';
        $this->select( $sql );

        $this->db->TransactionCounter = 1;
        $ticket = eZDBQueryCache::lookup( $this->db, $sql, array(), $hit );
        $this->assertNull( $hit, 'no answer inside a transaction' );
        $this->assertNull( $ticket, 'nothing stored inside a transaction' );
        $this->write( 'UPDATE ezcontentobject SET name = 1' );
        $this->db->TransactionCounter = 0;
        $this->assertNotNull( $this->select( $sql ), 'the write does not count before COMMIT' );
        eZDBQueryCache::afterCommit();
        usleep( 5 );
        $this->assertNull( $this->select( $sql ), 'it counts at COMMIT' );

        $this->select( $sql );
        $this->db->TransactionCounter = 1;
        $this->write( 'UPDATE ezcontentobject SET name = 2' );
        $this->db->TransactionCounter = 0;
        eZDBQueryCache::afterRollback();
        eZDBQueryCache::afterCommit();
        $this->assertNotNull( $this->select( $sql ), 'a rolled back write is forgotten' );
    }

    /** QC-07 */
    public function testTemporaryTables()
    {
        $this->assertTrue( eZDBQueryCache::isTemporary( 'ezproductcoll_tmp_972' ) );
        $this->assertTrue( eZDBQueryCache::isTemporary( 'ezsearch_tmp_0' ) );
        $this->assertTrue( eZDBQueryCache::isTemporary( 'eznode_count_12' ) );
        $this->assertFalse( eZDBQueryCache::isTemporary( 'ezcontentobject' ) );

        $this->write( 'CREATE TEMPORARY TABLE scratch_list ( id int )' );
        $this->assertTrue( eZDBQueryCache::isTemporary( 'scratch_list' ) );
        $this->write( 'INSERT INTO scratch_list VALUES (1)' );
        $this->write( 'INSERT INTO ezsearch_tmp_3 VALUES (1)' );
        $tables = eZDBQueryCache::freshState()['tables'];
        $this->assertArrayNotHasKey( 'scratch_list', $tables );
        $this->assertArrayNotHasKey( 'ezsearch_tmp_3', $tables );

        foreach ( array( 'SELECT id FROM scratch_list', 'SELECT i.x FROM ezproductcollection_item i, ezproductcoll_tmp_5 t WHERE i.id = t.id' ) as $sql )
        {
            $this->assertNull( $this->select( $sql ) );
            $this->assertNull( $this->select( $sql ), 'not cached: ' . $sql );
        }
        $this->assertSame( 0, eZDBQueryCache::$stats['hits'] );
        $this->assertSame( 4, eZDBQueryCache::$stats['uncacheable'] );
    }

    /** QC-08 */
    public function testExcludeTablesMaxRowsMaxAge()
    {
        $this->newRequest( array( 'exclude' => array( 'ezsession' => true ), 'maxRows' => 2 ) );
        $this->select( 'SELECT * FROM ezsession' );
        $this->assertNull( $this->select( 'SELECT * FROM ezsession' ), 'excluded table' );

        $three = array( array( 'id' => 1 ), array( 'id' => 2 ), array( 'id' => 3 ) );
        $this->select( 'SELECT * FROM ezcontentobject', $three );
        $this->assertNull( $this->select( 'SELECT * FROM ezcontentobject' ), 'more rows than MaxRows' );

        $this->newRequest( array( 'maxAge' => 1 ) );
        $this->select( 'SELECT * FROM ezsection' );
        $this->assertNotNull( $this->select( 'SELECT * FROM ezsection' ) );
        usleep( 1100000 );
        $this->assertNull( $this->select( 'SELECT * FROM ezsection' ), 'older than MaxAge' );
    }

    /** QC-09 */
    public function testKeys()
    {
        $sql = 'SELECT * FROM ezcontentobject';
        $this->select( $sql, array( array( 'id' => 1 ) ) );
        $this->assertNull( $this->select( $sql . ' WHERE id = 2' ), 'another statement' );
        $this->assertNull( $this->select( $sql, array(), array( 'limit' => 10 ) ), 'other parameters' );
        $this->assertNull( $this->select( $sql, array(), array(), $this->driver( 'other' ) ), 'another database' );
        $this->assertNull( $this->select( $sql, array(), array(), $this->driver( 'site', 'replica' ) ), 'another server' );
        $this->assertSame( array( array( 'id' => 1 ) ), $this->select( $sql ) );
    }

    /** QC-10 */
    public function testStoredResultIsACopy()
    {
        $rows = array( array( 'id' => 1 ) );
        $this->select( 'SELECT * FROM ezcontentobject', $rows );
        $rows[0]['id'] = 99;
        $got = $this->select( 'SELECT * FROM ezcontentobject' );
        $got[0]['id'] = 42;
        $this->assertSame( array( array( 'id' => 1 ) ), $this->select( 'SELECT * FROM ezcontentobject' ) );
    }

    /** QC-11 */
    public function testModeOff()
    {
        $this->newRequest( array( 'mode' => 'off' ) );
        $this->assertFalse( eZDBQueryCache::enabled() );
        $this->select( 'SELECT * FROM ezcontentobject' );
        $this->assertNull( $this->select( 'SELECT * FROM ezcontentobject' ) );
        $this->write( 'UPDATE ezcontentobject SET x = 1' );
        $this->assertFileDoesNotExist( $this->dir . '/state.ser' );
        $this->assertSame( 0, array_sum( eZDBQueryCache::$stats ) );
    }

    /** QC-12 */
    public function testWriteByAnotherProcess()
    {
        $read = 'SELECT * FROM ezcontentobject';
        $control = 'SELECT * FROM ezsection';
        $this->select( $read );
        $this->select( $control );
        usleep( 5 );
        // What another process's updateState() leaves on disk. This process
        // keeps its copy of the state for up to a second, then reads it again;
        // the result is still in this request's memo, so only the state can
        // make it stale.
        $state = eZDBQueryCache::freshState();
        $state['tables']['ezcontentobject'] = microtime( true );
        file_put_contents( $this->dir . '/state.ser', serialize( $state ) );
        usleep( 1100000 );
        $this->assertNotNull( $this->select( $control ), 'a table the other process did not write is still current' );
        $this->assertNull( $this->select( $read ), 'the table it wrote is stale' );
    }

    /** QC-14 */
    public function testCatalogueTablesAreNeverCached()
    {
        foreach ( array( "SELECT name FROM sqlite_master WHERE type='table'", 'SELECT * FROM sqlite_stat1', 'SELECT relname FROM pg_class' ) as $sql )
        {
            $this->select( $sql );
            $this->assertNull( $this->select( $sql ), 'not cached: ' . $sql );
        }
        $this->assertTrue( eZDBQueryCache::isSystemTable( 'information_schema.tables' ) || eZDBQueryCache::isSystemTable( 'information_schema' ) );
        $this->assertFalse( eZDBQueryCache::isSystemTable( 'ezcontentobject' ) );
        // Keys differ by parameters and stay stable.
        $this->assertSame( eZDBQueryCache::key( $this->db, 'SELECT 1 FROM a', array( 'limit' => 5 ) ), eZDBQueryCache::key( $this->db, 'SELECT 1 FROM a', array( 'limit' => 5 ) ) );
        $this->assertNotSame( eZDBQueryCache::key( $this->db, 'SELECT 1 FROM a', array( 'limit' => 5 ) ), eZDBQueryCache::key( $this->db, 'SELECT 1 FROM a', array( 'limit' => 6 ) ) );
    }

    /** QC-13 */
    public function testHitWithoutParsingButNotForAnExcludedTable()
    {
        $sql = 'SELECT * FROM ezcontentobject o, ezsection s WHERE o.section_id = s.id';
        $this->select( $sql );
        $this->assertNotNull( $this->select( $sql ), 'answered from the entry' );
        // Excluding a table after the result was stored: the entry must not answer.
        eZDBQueryCache::setSettings( array( 'mode' => 'request', 'maxAge' => 300, 'maxRows' => 5000, 'exclude' => array( 'ezsection' => true ) ) );
        $this->assertNull( $this->select( $sql ), 'a table it read is now excluded' );
        $this->assertNull( $this->select( $sql ), 'and it is not stored again' );
    }

    /** QC-15 */
    public function testOracleFormsAreNeverCachedAndPlsqlBlocksWrite()
    {
        // The Oracle driver reads every new row's id with "SELECT <sequence>.currval FROM DUAL":
        // an answer from the cache would hand out an id twice.
        foreach ( array( 'SELECT s_contentobject.currval from DUAL', 'SELECT S_NODE.NEXTVAL FROM dual',
                         'SELECT SYSDATE FROM dual', 'SELECT id FROM ezorder WHERE created > SYSTIMESTAMP',
                         'SELECT SYS_GUID() FROM dual', "SELECT SYS_CONTEXT( 'USERENV', 'SID' ) FROM dual",
                         'SELECT DBMS_RANDOM.VALUE FROM dual', 'SELECT table_name FROM user_tables',
                         'SELECT column_name FROM ALL_TAB_COLUMNS WHERE table_name = 1', 'SELECT sid FROM v$session' ) as $sql )
        {
            $this->select( $sql );
            $this->assertNull( $this->select( $sql ), 'not cached: ' . $sql );
        }
        $this->assertTrue( eZDBQueryCache::isSystemTable( 'user_sequences' ) );
        $this->assertTrue( eZDBQueryCache::isSystemTable( 'gv$instance' ) );
        $this->assertFalse( eZDBQueryCache::isSystemTable( 'ezuser' ) );

        $sql = 'SELECT * FROM ezcontentobject';
        $this->select( $sql );
        $this->write( 'BEGIN' );
        $this->assertNotNull( $this->select( $sql ), 'a bare BEGIN (a transaction) writes nothing' );
        $this->write( 'BEGIN UPDATE ezcontentobject SET status = 1; END;' );
        $this->assertNull( $this->select( $sql ), 'a PL/SQL block makes everything stale' );
        $this->select( 'SELECT * FROM ezsection' );
        $this->write( 'DECLARE n NUMBER; BEGIN n := 1; END;' );
        $this->assertNull( $this->select( 'SELECT * FROM ezsection' ), 'so does a DECLARE block' );
    }

    /** QC-16 */
    public function testOracleAlterSessionOfTheDriverWritesNothing()
    {
        // ezoracle sets these with one ALTER SESSION on every connect
        $sql = 'SELECT * FROM ezcontentobject';
        $this->select( $sql );
        $generation = eZDBQueryCache::freshState()['generation'];
        foreach ( array( "ALTER SESSION SET NLS_NUMERIC_CHARACTERS='. ' NLS_LENGTH_SEMANTICS=CHAR CURSOR_SHARING=FORCE",
                         "  alter session set cursor_sharing = EXACT;",
                         "ALTER SESSION\n\tSET NLS_LENGTH_SEMANTICS=CHAR\tNLS_NUMERIC_CHARACTERS = '.'''",
                         "ALTER SESSION SET NLS_NUMERIC_CHARACTERS='. ' NLS_COMP=LINGUISTIC NLS_SORT=BINARY_CI",
                         "ALTER SESSION SET NLS_DATE_FORMAT='YYYY-MM-DD'",
                         "ALTER SESSION SET TIME_ZONE='+02:00'",
                         "ALTER SESSION SET CURSOR_SHARING=FORCE NLS_SORT=GERMAN",
                         "ALTER SESSION SET NLS_NUMERIC_CHARACTERS='.''' NLS_SORT='x'" ) as $alter )
        {
            $this->assertTrue( eZDBQueryCache::isNeutralAlterSession( $alter ), $alter );
            $this->write( $alter );
        }
        $this->assertSame( $generation, eZDBQueryCache::freshState()['generation'], 'session settings are no write' );

        // settings that can change results in other ways stay unreadable writes
        foreach ( array( 'ALTER SESSION SET CURRENT_SCHEMA = other',
                         'ALTER SESSION SET CONTAINER = pdb2',
                         'ALTER SESSION SET',
                         'ALTER SESSION ENABLE PARALLEL DML',
                         "ALTER SESSION SET CURSOR_SHARING=FORCE; DROP TABLE ezcontentobject",
                         "/* x */ ALTER SESSION SET CURSOR_SHARING=FORCE",
                         'ALTER SESSION SET CURSOR_SHARING=',
                         "ALTER SESSION SET NLS_SORT=GERMAN CURRENT_SCHEMA=other",
                         "ALTER SESSION SET EVENTS '10046 trace name context forever'" ) as $alter )
        {
            $this->assertFalse( eZDBQueryCache::isNeutralAlterSession( $alter ), $alter );
            $this->select( $sql );
            $this->write( $alter );
            $this->assertNull( $this->select( $sql ), 'stale after: ' . $alter );
        }

        $this->select( $sql );
        $this->write( 'ALTER TABLE ezcontentobject ADD foo INTEGER' );
        $this->assertNull( $this->select( $sql ), 'ALTER TABLE still makes its table stale' );
    }

    /** A new connection of ezoracle: a new driver object and its ALTER SESSION, as initializeSession() runs it. */
    private function oracleConnection( $caseInsensitive = false, $sort = 'BINARY_CI' )
    {
        $db = $this->driver();
        $alter = "ALTER SESSION SET NLS_NUMERIC_CHARACTERS='. ' NLS_LENGTH_SEMANTICS=CHAR CURSOR_SHARING=EXACT";
        if ( $caseInsensitive )
            $alter .= ' NLS_COMP=LINGUISTIC NLS_SORT=' . $sort;
        eZDBQueryCache::noteWrite( $db, $alter );
        return $db;
    }

    /** QC-19 */
    public function testOracleConnectionsHitAcrossRequestsAlsoCaseInsensitive()
    {
        $sql = 'SELECT * FROM ezcontentobject';
        foreach ( array( false, true ) as $caseInsensitive )
        {
            $this->newRequest();
            $this->select( $sql, array( array( 'id' => 1 ) ), array(), $this->oracleConnection( $caseInsensitive ) );
            $generation = eZDBQueryCache::freshState()['generation'];
            // the next connections (the next requests) with the same settings
            for ( $connection = 0; $connection < 2; $connection++ )
            {
                $db = $this->oracleConnection( $caseInsensitive );
                $this->assertSame( $generation, eZDBQueryCache::freshState()['generation'], 'connecting writes nothing' );
                $this->assertSame( array( array( 'id' => 1 ) ), $this->select( $sql, array(), array(), $db ),
                                   'answered to another connection with the same settings' . ( $caseInsensitive ? ' (OracleCaseInsensitive)' : '' ) );
            }
        }
        // a connection that set nothing keys as before
        $this->assertSame( '', eZDBQueryCache::sessionKey( $this->driver() ) );
        $this->assertSame( "CURSOR_SHARING=EXACT NLS_COMP=LINGUISTIC NLS_LENGTH_SEMANTICS=CHAR NLS_NUMERIC_CHARACTERS='. ' NLS_SORT=BINARY_CI ",
                           eZDBQueryCache::sessionKey( $this->oracleConnection( true ) ) );
    }

    /** QC-20 */
    public function testAResultIsAnsweredOnlyToASessionWithTheSameSettings()
    {
        $sql = "SELECT name FROM ezcontentobject ORDER BY name";
        $binary = $this->oracleConnection();
        $german = $this->oracleConnection( true, 'GERMAN' );
        $this->select( $sql, array( array( 'name' => 'B' ), array( 'name' => 'a' ) ), array(), $binary );
        $this->assertNull( $this->select( $sql, array( array( 'name' => 'a' ), array( 'name' => 'B' ) ), array(), $german ),
                           'a sort of another session is not answered' );
        $this->assertSame( array( array( 'name' => 'B' ), array( 'name' => 'a' ) ), $this->select( $sql, array(), array(), $binary ) );
        $this->assertSame( array( array( 'name' => 'a' ), array( 'name' => 'B' ) ), $this->select( $sql, array(), array(), $german ) );
        $this->assertSame( array( array( 'name' => 'a' ), array( 'name' => 'B' ) ), $this->select( $sql, array(), array(), $this->oracleConnection( true, 'german' ) ),
                           'names and unquoted values are compared in upper case' );

        // a later ALTER SESSION on the same connection: from then on its own key, the last value of a parameter wins
        eZDBQueryCache::noteWrite( $binary, 'ALTER SESSION SET NLS_SORT=GERMAN NLS_COMP=LINGUISTIC' );
        $this->assertSame( eZDBQueryCache::sessionKey( $german ), eZDBQueryCache::sessionKey( $binary ) );
        $this->assertSame( array( array( 'name' => 'a' ), array( 'name' => 'B' ) ), $this->select( $sql, array(), array(), $binary ) );
        eZDBQueryCache::noteWrite( $binary, 'ALTER SESSION SET NLS_SORT=BINARY_CI' );
        $this->assertNull( $this->select( $sql, array( array( 'name' => 'x' ) ), array(), $binary ) );

        // with the cache off nothing is noted
        eZDBQueryCache::setSettings( array( 'mode' => 'off' ) + eZDBQueryCache::settings() );
        $off = $this->driver();
        eZDBQueryCache::noteWrite( $off, 'ALTER SESSION SET NLS_SORT=GERMAN' );
        $this->assertSame( '', eZDBQueryCache::sessionKey( $off ) );
    }

    /** Runs $test with a fresh eZDebug (debug output on or off, logs in the test directory), and puts the old one back. */
    private function withDebug( $on, callable $test )
    {
        if ( !class_exists( 'eZDebug' ) )
            $this->markTestSkipped( 'needs eZDebug' );
        $keys = array( 'eZDebugGlobalInstance', 'eZDebugEnabled', 'eZDebugLogOnly' );
        $saved = array();
        foreach ( $keys as $key )
            $saved[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
        $debug = new eZDebug();
        foreach ( $debug->LogFiles as $level => $file )
            $debug->LogFiles[$level] = array( $this->dir . '/', $file[1] );
        $GLOBALS['eZDebugGlobalInstance'] = $debug;
        $GLOBALS['eZDebugEnabled'] = $on;
        $GLOBALS['eZDebugLogOnly'] = false;
        try
        {
            $test( $debug );
        }
        finally
        {
            foreach ( $saved as $key => $value )
            {
                if ( $value === null )
                    unset( $GLOBALS[$key] );
                else
                    $GLOBALS[$key] = $value[0];
            }
        }
    }

    /** QC-17 */
    public function testDebugReport()
    {
        $this->withDebug( true, function ( $debug )
        {
            $this->newRequest();
            $sql = 'SELECT * FROM ezcontentobject';
            $this->select( $sql );
            $this->assertNotNull( $this->select( $sql ), 'hit' );
            $this->select( 'SELECT NOW() FROM ezsection' );
            $this->write( 'CALL some_procedure( \'secret\' ) /* <b> */' );

            foreach ( array( 'querycache_hit' => 1, 'querycache_miss' => 1, 'querycache_store' => 1, 'querycache_skip' => 1 ) as $key => $count )
            {
                $this->assertSame( $count, $debug->TimeAccumulatorList[$key]['count'], $key );
                $this->assertSame( 'querycache_total', $debug->TimeAccumulatorList[$key]['in_group'], $key );
            }
            $this->assertSame( array( 'eZDBQueryCache', 'debugReport' ), $debug->bottomReportsList['Query cache'] );
            $points = array_column( $debug->TimePoints, 'Description' );
            $this->assertCount( 1, preg_grep( '/^Query cache: state read \(generation \d+\)$/', $points ), 'one timing point per request' );

            $text = eZDBQueryCache::debugReport( false );
            $this->assertMatchesRegularExpression( '/^Hits +1$/m', $text );
            $this->assertMatchesRegularExpression( '/^Misses +1$/m', $text );
            $this->assertMatchesRegularExpression( '/^Hit rate +50 %$/m', $text );
            $this->assertMatchesRegularExpression( '/^Not cached: statement \(volatile or tables not readable\) +1$/m', $text );
            $this->assertMatchesRegularExpression( '/^Database time saved \(estimated\) +[0-9.]+ ms( = \d+ % of the page so far \(\d+ ms; without the cache about \d+ ms(, \d+ times as long)?\))?$/m', $text );
            $this->assertStringContainsString( "Made everything stale: CALL some_procedure( '?' ) /* <b> */", $text, 'literals masked' );
            $this->assertStringNotContainsString( 'secret', $text );

            $html = eZDBQueryCache::debugReport( true );
            $this->assertStringContainsString( '<table id="querycache"', $html );
            $this->assertStringContainsString( 'CALL some_procedure( &#039;?&#039; ) /* &lt;b&gt; */', $html );
            $this->assertStringNotContainsString( '<b>', $html );
        } );
    }

    /** QC-18 */
    public function testDebugReportStaysOffWithoutDebugOutputOrWhenDisabled()
    {
        $this->withDebug( false, function ( $debug )
        {
            $this->newRequest();
            $this->select( 'SELECT * FROM ezcontentobject' );
            $this->select( 'SELECT * FROM ezcontentobject' );
            $this->assertSame( array(), $debug->TimeAccumulatorList );
            $this->assertSame( array(), $debug->bottomReportsList );
            $this->assertSame( '', eZDBQueryCache::debugReport( true ) );
        } );
        $this->withDebug( true, function ( $debug )
        {
            // eZDebug::reset() between two jobs of a worker: the report comes back with the next statement
            $this->newRequest();
            $this->select( 'SELECT * FROM ezcontentobject' );
            $debug->bottomReportsList = array();
            $debug->TimeAccumulatorList = array();
            $this->select( 'SELECT * FROM ezcontentobject' );
            $this->assertArrayHasKey( 'Query cache', $debug->bottomReportsList );
            $this->assertSame( 1, $debug->TimeAccumulatorList['querycache_hit']['count'] );
        } );
        $this->withDebug( true, function ( $debug )
        {
            $this->newRequest( array( 'report' => false ) );
            $this->select( 'SELECT * FROM ezcontentobject' );
            $this->assertSame( array(), $debug->TimeAccumulatorList, 'querycache.ini [DebugSettings] Report=disabled' );
            $this->assertSame( '', eZDBQueryCache::debugReport( true ) );
        } );
    }

    /** QC-21 */
    public function testLiteralsAreMaskedUnderBothQuotingRules()
    {
        foreach ( array(
            "SELECT 1" => "SELECT 1",
            'CALL p( "ident" )' => 'CALL p( "ident" )',
            "UPDATE t SET a = 'x''y' WHERE b = 'z'" => "UPDATE t SET a = '?' WHERE b = '?'",
            "CALL p( 'it\\'s secret' )" => "CALL p( '?'", // the standard reading ends the literal at \', the rest is masked to the end
            "CALL p( 'a\\\\' , 'b' )" => "CALL p( '?' , '?' )",
            "CALL p( 'C:\\', 'hidden' )" => "CALL p( '?'",
            "CALL p( 'open" => "CALL p( '?'",
            "CALL p( 'ends in a backslash\\" => "CALL p( '?'",
            "CALL p( 'two\nlines' ), q( 'x' )" => "CALL p( '?' ), q( '?' )",
        ) as $sql => $want )
            $this->assertSame( $want, eZDBQueryCache::maskLiterals( $sql ), $sql );

        $this->withDebug( true, function ( $debug )
        {
            $this->newRequest();
            $this->select( 'SELECT * FROM ezcontentobject' );
            // as MySQL escapes (\' and \\), and as Oracle, PostgreSQL and SQLite quote ('' and a plain \)
            $this->write( "CALL some_procedure( 'it\\'s secret', 'C:\\\\', 'hidden' )" );
            $this->write( "CALL ora_procedure( 'it''s secret', 'C:\\', 'hidden' )" );
            $this->write( 'CALL other( \'' . str_repeat( 'x', 5000 ) . 'tail\' )' );
            $text = eZDBQueryCache::debugReport( false );
            foreach ( array( 'secret', 's secret', 'hidden', 'tail', 'xxx' ) as $part )
                $this->assertStringNotContainsString( $part, $text, 'no part of a literal: ' . $part );
            $this->assertStringContainsString( "Made everything stale: CALL some_procedure( '?'", $text );
            $this->assertStringContainsString( "Made everything stale: CALL ora_procedure( '?', '?'\n", $text, 'from C:\\ on both readings disagree: masked to the end' );
            $this->assertStringContainsString( "Made everything stale: CALL other( '?'", $text );
        } );
    }

    /** QC-22 */
    public function testDebugReportStartsAgainAfterAResetAndPerRequest()
    {
        $this->withDebug( true, function ( $debug )
        {
            $points = function () use ( $debug )
            {
                return count( preg_grep( '/^Query cache: state read \(generation \d+\)$/', array_column( $debug->TimePoints, 'Description' ) ) );
            };
            $sql = 'SELECT * FROM ezcontentobject';
            $this->existingState();
            $this->newRequest();
            $this->select( $sql );
            $this->assertNotNull( $this->select( $sql ) );
            $this->write( 'UPDATE ezsection SET name = 1' );
            $text = eZDBQueryCache::debugReport( false );
            $this->assertMatchesRegularExpression( '/^Hits +1$/m', $text );
            $this->assertMatchesRegularExpression( '/^Writes +1$/m', $text );
            $this->assertStringNotContainsString( 'Made everything stale', $text, 'a write of known tables is only counted' );
            $this->assertSame( 1, $points() );

            // eZDBQueryCache::flushStats() mid-request (Setup > System information) leaves the report as it is
            eZDBQueryCache::flushStats();
            $this->assertMatchesRegularExpression( '/^Hits +1$/m', eZDBQueryCache::debugReport( false ) );

            // eZDebug::reset() in the same process (a worker between two jobs), the state still current
            $debug->reset();
            $this->assertNotNull( $this->select( $sql ) );
            $this->assertArrayHasKey( 'Query cache', $debug->bottomReportsList );
            $this->assertSame( 2, $points(), 'the timing point comes again after a reset' );
            $text = eZDBQueryCache::debugReport( false );
            $this->assertMatchesRegularExpression( '/^Hits +1$/m', $text, 'the job counts its own statements' );
            $this->assertMatchesRegularExpression( '/^Misses +0$/m', $text );
            $this->assertMatchesRegularExpression( '/^Writes +0$/m', $text );
            $this->assertSame( 1, $debug->TimeAccumulatorList['querycache_hit']['count'] );

            // a reset after a write that made everything stale: the next statement is a miss that reads no state,
            // and the timing point still comes, with the generation this process holds
            $this->write( 'DECLARE n NUMBER; BEGIN n := 1; END;' );
            $debug->reset();
            $this->assertNull( $this->select( $sql ) );
            $this->assertSame( 3, $points() );

            // the next request of a persistent worker: nothing carried over; the report reads no state itself
            $this->newRequest();
            eZDBQueryCache::debugReport( false );
            $this->assertSame( 3, $points(), 'no state read yet, no timing point, also not from the report' );
            // a miss reads the state: the result it stores belongs to that state file
            $this->select( $sql );
            $text = eZDBQueryCache::debugReport( false );
            $this->assertMatchesRegularExpression( '/^Hits +0$/m', $text );
            $this->assertMatchesRegularExpression( '/^Misses +1$/m', $text );
            $this->assertMatchesRegularExpression( '/^Generation +\\d+$/m', $text );
            $this->assertSame( 4, $points(), 'the first look at the state' );
            $this->assertNotNull( $this->select( $sql ) );
            $this->assertSame( 4, $points(), 'once per report' );

            // the debug output switched off, then a reset: nothing registered, no accumulator half made
            $GLOBALS['eZDebugEnabled'] = false;
            $debug->reset();
            $this->select( $sql );
            $this->write( 'DECLARE n NUMBER; BEGIN n := 1; END;' );
            $this->assertSame( array(), $debug->TimeAccumulatorList );
            $this->assertSame( array(), $debug->bottomReportsList );
        } );
    }

    /** QC-23 */
    public function testDebugSnapshot()
    {
        $this->withDebug( true, function ( $debug )
        {
            $this->newRequest();
            $this->assertNull( eZDBQueryCache::debugSnapshot(), 'nothing measured yet' );
            $sql = 'SELECT * FROM ezcontentobject';
            $this->select( $sql );
            $this->select( $sql );
            $this->select( 'SELECT NOW() FROM ezsection' );
            $this->write( 'CALL some_procedure()' );
            $snap = eZDBQueryCache::debugSnapshot();
            $this->assertSame( 'request', $snap['mode'] );
            $this->assertSame( 1, $snap['hits'] );
            $this->assertSame( 1, $snap['misses'] );
            $this->assertSame( 1, $snap['stores'] );
            $this->assertSame( 1, $snap['not_cached'] );
            $this->assertSame( 1, $snap['writes'] );
            $this->assertSame( 50.0, $snap['hit_rate'] );
            $this->assertSame( array( 'CALL some_procedure()' ), $snap['stale'] );
            $this->assertIsFloat( $snap['saved_ms'] );
            $this->assertIsInt( $snap['generation'] );
            // the report's own counters: Setup > System information flushing the request's counters changes nothing
            eZDBQueryCache::flushStats();
            $moving = array( 'request_ms' => true, 'saved_share' => true ); // to now: they move between two calls
            $this->assertSame( array_diff_key( $snap, $moving ), array_diff_key( eZDBQueryCache::debugSnapshot(), $moving ) );

            $this->assertGreaterThan( 0, $snap['request_ms'], 'the request so far (REQUEST_TIME_FLOAT)' );
            $this->assertSame( eZDBQueryCache::savedShare( $snap['saved_ms'], $snap['request_ms'] ), $snap['saved_share'] );
        } );
        $this->withDebug( false, function ( $debug )
        {
            $this->newRequest();
            $this->select( 'SELECT * FROM ezcontentobject' );
            $this->assertNull( eZDBQueryCache::debugSnapshot(), 'without the debug output' );
        } );
    }

    /** QC-24 */
    public function testInventoryGroupsTheApcuEntriesByTable()
    {
        if ( !function_exists( 'apcu_enabled' ) || !apcu_enabled() || !class_exists( 'APCUIterator' ) )
            $this->markTestSkipped( 'needs APCu (apc.enable_cli=1)' );
        apcu_delete( new APCUIterator( '/^ezqc/' ) );
        try
        {
            $this->newRequest( array( 'mode' => 'shared', 'storage' => 'apcu' ) );
            $this->select( 'SELECT * FROM ezcontentobject a, ezcontentobject_tree t WHERE a.id = t.contentobject_id',
                           array( array( 'id' => 1 ), array( 'id' => 2 ), array( 'id' => 3 ) ) );
            $this->select( 'SELECT * FROM ezcontentobject WHERE id = 1' );
            $this->newRequest( array( 'mode' => 'shared', 'storage' => 'apcu' ) );
            $this->assertNotNull( $this->select( 'SELECT * FROM ezcontentobject WHERE id = 1' ), 'a hit from APCu' );

            $inv = eZDBQueryCache::inventory( 10 );
            $this->assertTrue( $inv['apcu'] );
            $this->assertSame( 2, $inv['entries_read'] );
            $this->assertFalse( $inv['truncated'] );
            $byTable = array_column( $inv['tables'], null, 'table' );
            $this->assertSame( 2, $byTable['ezcontentobject']['entries'], 'an entry that read two tables counts for each' );
            $this->assertSame( 4, $byTable['ezcontentobject']['rows'] );
            $this->assertSame( 1, $byTable['ezcontentobject_tree']['entries'] );
            $this->assertSame( 1, $byTable['ezcontentobject']['hits'] );
            $this->assertCount( 2, $inv['largest'] );
            $this->assertGreaterThanOrEqual( $inv['largest'][1]['bytes'], $inv['largest'][0]['bytes'], 'largest first' );
            $this->assertSame( 12, strlen( $inv['largest'][0]['key'] ) );
            $this->assertArrayNotHasKey( 'sql', $inv['largest'][0], 'no statement text' );
            $this->assertNotNull( $inv['sma'] );
            $this->assertArrayNotHasKey( 'state_file', $inv, 'the state file path does not reach the browser' );
        }
        finally
        {
            apcu_delete( new APCUIterator( '/^ezqc/' ) );
        }
    }

    /** QC-25 */
    public function testStorageFollowsTheSettingAndApcu()
    {
        $apcu = function_exists( 'apcu_enabled' ) && apcu_enabled();
        $this->newRequest( array( 'mode' => 'request' ) );
        $this->assertNull( eZDBQueryCache::storage(), 'request mode keeps nothing across requests' );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertSame( 'file', eZDBQueryCache::storage(), 'Storage=file even with APCu' );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'auto' ) );
        $this->assertSame( $apcu ? 'apcu' : null, eZDBQueryCache::storage(), 'auto on the command line: no files without APCu' );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'apcu' ) );
        $this->assertSame( $apcu ? 'apcu' : null, eZDBQueryCache::storage() );
        $this->newRequest( array( 'mode' => 'shared' ) );
        $this->assertSame( $apcu ? 'apcu' : null, eZDBQueryCache::storage(), 'without the setting: auto' );
    }

    /** QC-26 */
    public function testFileStorageAnswersTheNextRequestUntilAWrite()
    {
        $sql = 'SELECT * FROM ezcontentobject WHERE id = 1';
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertNull( $this->select( $sql, array( array( 'id' => 1, 'name' => 'a' ) ) ) );
        $files = glob( eZDBQueryCache::entriesDir() . '/*/*' );
        $this->assertCount( 1, $files, 'one file per result' );
        $this->assertSame( substr( basename( $files[0] ), 0, 2 ), basename( dirname( $files[0] ) ) );

        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertSame( array( array( 'id' => 1, 'name' => 'a' ) ), $this->select( $sql ), 'a hit from the file' );

        $this->write( 'UPDATE ezcontentobject SET name = \'b\' WHERE id = 1' );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertNull( $this->select( $sql, array( array( 'id' => 1, 'name' => 'b' ) ) ), 'stale after the write' );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertSame( array( array( 'id' => 1, 'name' => 'b' ) ), $this->select( $sql ), 'the new rows' );
    }

    /** QC-27 */
    public function testFileStorageNeverMakesObjectsAndSkipsBrokenFiles()
    {
        $sql = 'SELECT * FROM ezsection';
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->select( $sql );
        $file = glob( eZDBQueryCache::entriesDir() . '/*/*' )[0];

        $entry = unserialize( file_get_contents( $file ) );
        $entry['rows'] = array( new ArrayObject( array( 1 ) ) );
        file_put_contents( $file, serialize( $entry ) );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $hit = $this->select( $sql );
        $this->assertNotNull( $hit );
        $this->assertInstanceOf( '__PHP_Incomplete_Class', $hit[0], 'no object of a real class' );

        file_put_contents( $file, 'not serialized' );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertNull( $this->select( $sql ), 'a broken file is a miss' );
    }

    /** QC-28 */
    public function testCleanupFilesRemovesExpiredClearedAndLeftOverFiles()
    {
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file', 'maxAge' => 300 ) );
        $this->select( 'SELECT * FROM ezsection' );
        $this->select( 'SELECT * FROM ezcontentobject' );
        $files = glob( eZDBQueryCache::entriesDir() . '/*/*' );
        $this->assertCount( 2, $files );
        touch( $files[0], time() - 400 );
        $tmp = dirname( $files[1] ) . '/' . basename( $files[1] ) . '.1.2.tmp';
        file_put_contents( $tmp, 'x' );
        touch( $tmp, time() - 120 );

        $out = eZDBQueryCache::cleanupFiles();
        $this->assertSame( 1, $out['removed'], 'older than MaxAge' );
        $this->assertSame( 1, $out['tmp'], 'left over by an aborted write' );
        $this->assertSame( 1, $out['kept'] );
        $this->assertFileDoesNotExist( $files[0] );
        $this->assertFileExists( $files[1] );

        $status = eZDBQueryCache::status();
        $this->assertSame( 'file', $status['storage'] );
        $this->assertSame( 'file', $status['storage_setting'], 'the setting next to what it gives' );
        $this->assertSame( 25, $status['apcu_reserve'] );
        $this->assertSame( 1, $status['entries'] );
        $this->assertGreaterThan( 0, $status['memory'] );

        $inv = eZDBQueryCache::inventory( 10 );
        $this->assertArrayNotHasKey( 'entries_dir', $inv, 'the path of the result files does not reach the browser' );
        $this->assertArrayNotHasKey( 'state_file', $inv );
        $this->assertSame( 1, $inv['entries_read'] );
        $this->assertNull( $inv['largest'][0]['hits'], 'files count no hits' );
        $this->assertSame( 12, strlen( $inv['largest'][0]['key'] ) );

        sleep( 1 );
        eZDBQueryCache::clearAll();
        $this->assertSame( array(), glob( eZDBQueryCache::entriesDir() . '/*/*' ), 'clearing removes the files' );
    }

    /** QC-29 */
    public function testAnEntryFileIsOnlyEverNamedByAKey()
    {
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $store = new ReflectionMethod( 'eZDBQueryCache', 'storeShared' );
        $fetch = new ReflectionMethod( 'eZDBQueryCache', 'fetchShared' );
        $file = new ReflectionMethod( 'eZDBQueryCache', 'entryFile' );
        if ( PHP_VERSION_ID < 80100 )
        {
            $store->setAccessible( true );
            $fetch->setAccessible( true );
            $file->setAccessible( true );
        }
        $entry = array( 'created' => microtime( true ), 'tables' => array( 'ezsection' ), 'rows' => array( array( 'id' => 1 ) ) );
        foreach ( array( '../../../escaped', '../x', 'ab/../../cd', '', 'ABCDEF0123456789', "0123456789abcdef\0" ) as $bad )
        {
            $this->assertNull( $file->invoke( null, $bad ), 'no file for ' . json_encode( $bad ) );
            $store->invoke( null, 'file', $bad, $entry );
            $this->assertNull( $fetch->invoke( null, 'file', $bad ) );
        }
        $this->assertSame( array(), glob( $this->dir . '/*/*/*' ), 'nothing written' );
        $this->assertFileDoesNotExist( dirname( $this->dir ) . '/escaped' );
        $key = eZDBQueryCache::key( $this->db, 'SELECT * FROM ezsection', array() );
        $this->assertSame( eZDBQueryCache::entriesDir() . '/' . substr( $key, 0, 2 ) . '/' . $key, $file->invoke( null, $key ) );
    }

    /** QC-30 */
    public function testRequestsSweepTheFilesWithoutTheCronjobAtMostOncePerInterval()
    {
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file', 'maxAge' => 300 ) );
        $this->select( 'SELECT * FROM ezsection' );
        $this->select( 'SELECT * FROM ezcontentobject' );
        $files = glob( eZDBQueryCache::entriesDir() . '/*/*' );
        $this->assertCount( 2, $files );
        touch( $files[0], time() - 400 );
        $out = eZDBQueryCache::sweepFiles();
        $this->assertSame( 1, $out['removed'], 'the expired file' );
        $this->assertSame( 1, $out['kept'] );
        $this->assertFalse( $out['truncated'] );
        $this->assertFileExists( eZDBQueryCache::entriesDir() . '/.swept' );
        touch( $files[1], time() - 400 );
        $this->assertNull( eZDBQueryCache::sweepFiles(), 'not again within the interval' );
        $this->assertFileExists( $files[1] );
        touch( eZDBQueryCache::entriesDir() . '/.swept', time() - 3600 );
        $this->assertSame( 1, eZDBQueryCache::sweepFiles()['removed'], 'due again after the interval' );

        // one sweeper at a time
        touch( eZDBQueryCache::entriesDir() . '/.swept', time() - 3600 );
        $lock = fopen( eZDBQueryCache::entriesDir() . '/.sweep.lock', 'c' );
        flock( $lock, LOCK_EX );
        $this->assertNull( eZDBQueryCache::sweepFiles(), 'another process sweeps' );
        flock( $lock, LOCK_UN );
        fclose( $lock );

        // a time budget stops it early
        $this->select( 'SELECT * FROM ezuser' );
        $this->assertTrue( eZDBQueryCache::cleanupFiles( null, -1.0 )['truncated'] );
    }

    /** QC-31 */
    public function testAutoUsesFilesInEveryWebProcessVelocityIncluded()
    {
        $apcu = function_exists( 'apcu_enabled' ) && apcu_enabled();
        try
        {
            $this->newRequest( array( 'mode' => 'shared', 'storage' => 'auto' ) );
            eZDBQueryCache::setWebProcess( true );
            $this->assertSame( $apcu ? 'apcu' : 'file', eZDBQueryCache::storage(), 'a web process (FPM, a Velocity worker with the cli SAPI)' );
            eZDBQueryCache::setWebProcess( false );
            $this->assertSame( $apcu ? 'apcu' : null, eZDBQueryCache::storage(), 'a script' );
            eZDBQueryCache::setWebProcess( null );
            $this->assertSame( PHP_SAPI !== 'cli' || class_exists( 'Q_WebServer', false ), eZDBQueryCache::webProcess() );
        }
        finally
        {
            eZDBQueryCache::setWebProcess( null );
        }
    }

    /** QC-32 */
    public function testApcuRoomFollowsTheReserve()
    {
        $this->newRequest( array( 'mode' => 'shared', 'apcuReserve' => 25 ) );
        eZDBQueryCache::setApcuFree( 10 );
        $this->assertFalse( eZDBQueryCache::apcuRoom(), '10 % free, 25 % reserve' );
        eZDBQueryCache::setApcuFree( 25 );
        $this->assertFalse( eZDBQueryCache::apcuRoom(), 'exactly the reserve is not more' );
        eZDBQueryCache::setApcuFree( 30 );
        $this->assertTrue( eZDBQueryCache::apcuRoom() );
        eZDBQueryCache::setApcuFree( 1 );
        $this->newRequest( array( 'mode' => 'shared', 'apcuReserve' => 0 ) );
        $this->assertTrue( eZDBQueryCache::apcuRoom(), 'ApcuReserve=0 never stops' );
        $this->newRequest( array( 'mode' => 'shared' ) );
        $this->assertFalse( eZDBQueryCache::apcuRoom(), 'without the setting: 25 %' );
    }

    /** QC-33 */
    public function testBelowTheReserveResultsStayInTheRequest()
    {
        $sql = 'SELECT * FROM ezsection WHERE id = 1';
        // the file storage has no reserve
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        eZDBQueryCache::setApcuFree( 1 );
        $this->select( $sql );
        $this->assertCount( 1, glob( eZDBQueryCache::entriesDir() . '/*/*' ) );

        if ( !function_exists( 'apcu_enabled' ) || !apcu_enabled() || !class_exists( 'APCUIterator' ) )
            $this->markTestSkipped( 'the rest needs APCu (apc.enable_cli=1)' );
        apcu_delete( new APCUIterator( '/^ezqc:/' ) );
        try
        {
            $this->newRequest( array( 'mode' => 'shared', 'storage' => 'apcu', 'apcuReserve' => 25 ) );
            eZDBQueryCache::setApcuFree( 10 );
            $this->assertNull( $this->select( $sql ) );
            $this->assertSame( 1, eZDBQueryCache::$stats['reserve'] );
            $this->assertSame( 0, eZDBQueryCache::$stats['stores'] );
            $this->assertNotNull( $this->select( $sql ), 'the request still has it' );
            $this->assertSame( 0, iterator_count( new APCUIterator( '/^ezqc:/' ) ), 'nothing in APCu' );

            $this->newRequest( array( 'mode' => 'shared', 'storage' => 'apcu', 'apcuReserve' => 25 ) );
            $this->assertNull( $this->select( $sql ), 'the next request misses' );
            eZDBQueryCache::setApcuFree( 60 );
            $this->newRequest( array( 'mode' => 'shared', 'storage' => 'apcu', 'apcuReserve' => 25 ) );
            $this->select( $sql );
            $this->newRequest( array( 'mode' => 'shared', 'storage' => 'apcu', 'apcuReserve' => 25 ) );
            $this->assertNotNull( $this->select( $sql ), 'with room again: a hit from APCu' );
        }
        finally
        {
            apcu_delete( new APCUIterator( '/^ezqc:/' ) );
        }
    }

    /** QC-34 */
    public function testPurgeExpiredFreesTheMemoryOfExpiredEntries()
    {
        if ( !function_exists( 'apcu_enabled' ) || !apcu_enabled() || !class_exists( 'APCUIterator' ) )
            $this->markTestSkipped( 'needs APCu (apc.enable_cli=1)' );
        // the pool's purge lock (ezqcpurge) is matched too: no earlier test or run holds it
        apcu_delete( new APCUIterator( '/^ezqc/' ) );
        try
        {
            $free = function () { return apcu_sma_info( true )['avail_mem']; };
            $before = $free();
            for ( $i = 0; $i < 20; $i++ )
                apcu_store( 'ezqc:expired' . $i, str_repeat( 'x', 20000 ), 1 );
            apcu_store( 'ezqc:live', 'x', 300 );
            apcu_store( 'other:expired', 'x', 1 );
            sleep( 2 );
            $this->assertLessThan( $before - 300000, $free(), 'expired entries still take their memory' );

            $this->assertSame( 20, eZDBQueryCache::purgeExpired() );
            $this->assertGreaterThan( $before - 100000, $free(), 'their memory is free again' );
            $this->assertTrue( apcu_exists( 'ezqc:live' ), 'a live entry stays' );
            $this->assertNull( eZDBQueryCache::purgeExpired(), 'once a minute for the pool' );

            // below the reserve apcuRoom() starts it
            apcu_delete( 'ezqcpurge' );
            apcu_store( 'ezqc:expired', 'x', 1 );
            sleep( 2 );
            $this->newRequest( array( 'mode' => 'shared', 'apcuReserve' => 25 ) );
            eZDBQueryCache::setApcuFree( 10 );
            $this->assertFalse( eZDBQueryCache::apcuRoom() );
            $this->assertTrue( apcu_exists( 'ezqcpurge' ), 'the purge ran (at once on the command line)' );
            $this->assertFalse( apcu_exists( 'ezqc:expired' ) );
        }
        finally
        {
            apcu_delete( new APCUIterator( '/^ezqc/' ) );
            apcu_delete( 'other:expired' );
        }
    }

    /** QC-35 */
    public function testAWebRequestPurgesAtItsEndOncePerRequest()
    {
        if ( !function_exists( 'apcu_enabled' ) || !apcu_enabled() || !class_exists( 'APCUIterator' ) )
            $this->markTestSkipped( 'needs APCu (apc.enable_cli=1)' );
        apcu_delete( new APCUIterator( '/^ezqc/' ) );
        $scheduled = new ReflectionProperty( 'eZDBQueryCache', 'purgeScheduled' );
        if ( PHP_VERSION_ID < 80100 )
            $scheduled->setAccessible( true );
        try
        {
            eZDBQueryCache::setWebProcess( true );
            $this->newRequest( array( 'mode' => 'shared', 'apcuReserve' => 25 ) );
            eZDBQueryCache::setApcuFree( 10 );
            $this->assertFalse( eZDBQueryCache::apcuRoom() );
            $this->assertFalse( eZDBQueryCache::apcuRoom() );
            $this->assertFalse( apcu_exists( 'ezqcpurge' ), 'not while the visitor waits: at the end of the request' );
            $this->assertSame( eZExecution::requestKey(), $scheduled->getValue(), 'registered for this request' );
        }
        finally
        {
            eZDBQueryCache::setWebProcess( null );
            $scheduled->setValue( null, false );
            apcu_delete( new APCUIterator( '/^ezqc/' ) );
        }
    }

    /** QC-36 */
    public function testOneTimeBaseForTheSavedShare()
    {
        $this->withDebug( true, function ( $debug )
        {
            $saved = $_SERVER['REQUEST_TIME_FLOAT'] ?? null;
            try
            {
                // the bar's base first: eZDebug's script start, which the web kernel sets for every request
                $debug->ScriptStart = 1000.0;
                $_SERVER['REQUEST_TIME_FLOAT'] = 999.0;
                eZDBQueryCache::setRequestEnd( 1000.25 );
                $this->assertSame( 250.0, eZDBQueryCache::requestMs(), 'from the script start to where the bar ended the page' );
                // REQUEST_TIME_FLOAT only without a script start
                $debug->ScriptStart = null;
                $this->assertSame( 1250.0, eZDBQueryCache::requestMs() );
                // a start left from an earlier request, or one after the end: no share at all
                $_SERVER['REQUEST_TIME_FLOAT'] = 1000.25 - 2 * 86400;
                $this->assertNull( eZDBQueryCache::requestMs(), 'a stale start' );
                $_SERVER['REQUEST_TIME_FLOAT'] = 1001.0;
                $this->assertNull( eZDBQueryCache::requestMs(), 'a start after the end' );
                unset( $_SERVER['REQUEST_TIME_FLOAT'] );
                $this->assertNull( eZDBQueryCache::requestMs(), 'no start known' );
                // a new request measures to now again
                $debug->ScriptStart = microtime( true ) - 0.05;
                eZDBQueryCache::resetRequest();
                $this->assertGreaterThanOrEqual( 50.0, eZDBQueryCache::requestMs() );
                $this->assertLessThan( 5000.0, eZDBQueryCache::requestMs() );
            }
            finally
            {
                eZDBQueryCache::setRequestEnd( null );
                if ( $saved === null )
                    unset( $_SERVER['REQUEST_TIME_FLOAT'] );
                else
                    $_SERVER['REQUEST_TIME_FLOAT'] = $saved;
            }
        } );
    }

    /** QC-37 */
    public function testTheReportRowSaysHowManyTimesAsLong()
    {
        $this->assertNull( eZDBQueryCache::savedFactor( 50, 100 ), 'below the page\'s own time: the share says it' );
        $this->assertSame( 2, eZDBQueryCache::savedFactor( 100, 100 ) );
        $this->assertSame( 3, eZDBQueryCache::savedFactor( 186, 100 ), '286 ms instead of 100 ms' );
        $this->assertNull( eZDBQueryCache::savedFactor( 186, null ) );
        $this->withDebug( true, function ( $debug )
        {
            $this->newRequest();
            $sql = 'SELECT * FROM ezcontentobject';
            // a hit that saves about 20 ms: the statement took that long when it was stored
            $ticket = eZDBQueryCache::lookup( $this->db, $sql, array(), $hit );
            usleep( 20000 );
            eZDBQueryCache::store( $ticket, array( array( 'id' => 1 ) ) );
            $this->assertNotNull( $this->select( $sql ) );
            $saved = eZDBQueryCache::debugSnapshot()['saved_ms'];
            try
            {
                // a page much shorter than the saved time: many times as long without the cache
                $debug->ScriptStart = 1000.0;
                eZDBQueryCache::setRequestEnd( 1000.0 + max( $saved, 10 ) / 10000 );
                $this->assertGreaterThanOrEqual( 15, $saved );
                $this->select( $sql );
                $text = eZDBQueryCache::debugReport( false );
                $this->assertMatchesRegularExpression( '/ = \d+ % of the page so far \(\d+ ms; without the cache about \d+ ms, \d+ times as long\)/', $text );
                eZDBQueryCache::setRequestEnd( 1000.0 + 1000 );
                $this->assertDoesNotMatchRegularExpression( '/times as long/', eZDBQueryCache::debugReport( false ), 'a small share: no factor' );
                $this->assertStringNotContainsString( 'style=', eZDBQueryCache::debugReport( true ), 'no inline CSS in the report' );
            }
            finally
            {
                eZDBQueryCache::setRequestEnd( null );
            }
        } );
    }

    /** QC-39 */
    public function testResultsUnderAStateFileThatIsGoneAreNotAnswered()
    {
        $sql = 'SELECT * FROM ezcontentobject';
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->existingState();
        $this->select( $sql );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertNotNull( $this->select( $sql ), 'kept across requests' );
        // the cache directory's state file is deleted (rm -r of the cache), the result files are not
        unlink( $this->dir . '/state.ser' );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertNull( $this->select( $sql ), 'the writes the deleted file knew are gone: not answered' );
        $this->newRequest( array( 'mode' => 'shared', 'storage' => 'file' ) );
        $this->assertNotNull( $this->select( $sql ), 'what was stored after it is' );
    }

    /** QC-40 */
    public function testAWriteWithoutTheLockMakesEverythingStale()
    {
        $this->existingState();
        $read = 'SELECT * FROM ezcontentobject';
        $other = 'SELECT * FROM ezsection';
        $this->select( $read );
        $this->select( $other );
        // the lock cannot be opened (here: a directory in its place)
        unlink( $this->dir . '/state.lock' );
        mkdir( $this->dir . '/state.lock' );
        $log = ini_set( 'error_log', $this->dir . '/error.log' );
        try
        {
            $this->write( 'UPDATE ezcontentobject SET x = 1' );
        }
        finally
        {
            ini_set( 'error_log', $log );
        }
        $this->assertNull( $this->select( $other ), 'another process\'s write could have been lost: stale too' );
        $this->assertStringContainsString( 'could not lock', file_get_contents( $this->dir . '/error.log' ) );
    }

    /** QC-41 */
    public function testTheMemoKeepsAtMostMemoMaxResults()
    {
        for ( $i = 0; $i <= eZDBQueryCache::MEMO_MAX; $i++ )
            $this->select( 'SELECT * FROM ezcontentobject WHERE id = ' . $i );
        $this->assertNotNull( $this->select( 'SELECT * FROM ezcontentobject WHERE id = ' . eZDBQueryCache::MEMO_MAX ), 'the newest is kept' );
        $this->assertNull( $this->select( 'SELECT * FROM ezcontentobject WHERE id = 0' ), 'the oldest went first' );
        // a hit makes a result the newest: it outlives the ones read after it
        $this->assertNotNull( $this->select( 'SELECT * FROM ezcontentobject WHERE id = 2' ) );
        for ( $i = 0; $i < eZDBQueryCache::MEMO_MAX - 1; $i++ )
            $this->select( 'SELECT * FROM ezsection WHERE id = ' . $i );
        $this->assertNotNull( $this->select( 'SELECT * FROM ezcontentobject WHERE id = 2' ), 'used recently: kept' );
        $this->assertNull( $this->select( 'SELECT * FROM ezcontentobject WHERE id = 3' ), 'not used since: dropped' );
    }

    /** QC-42 */
    public function testTheKeyCarriesTheDatabaseUserAndPort()
    {
        $a = $this->driver();
        $a->User = 'site_a';
        $a->Port = 1521;
        $b = clone $a;
        $b->User = 'site_b';
        $c = clone $a;
        $c->Port = 1522;
        $d = clone $a;
        $d->SocketPath = '/run/mysqld/other.sock';
        $this->assertNotSame( eZDBQueryCache::key( $a, 'SELECT 1 FROM x', array() ), eZDBQueryCache::key( $d, 'SELECT 1 FROM x', array() ) );
        $sql = 'SELECT * FROM ezcontentobject';
        $this->assertNotSame( eZDBQueryCache::key( $a, $sql, array() ), eZDBQueryCache::key( $b, $sql, array() ) );
        $this->assertNotSame( eZDBQueryCache::key( $a, $sql, array() ), eZDBQueryCache::key( $c, $sql, array() ) );
        $this->assertSame( eZDBQueryCache::key( $a, $sql, array() ), eZDBQueryCache::key( clone $a, $sql, array() ) );
        $this->select( $sql, array( array( 'id' => 1 ) ), array(), $a );
        $this->assertNull( $this->select( $sql, array( array( 'id' => 2 ) ), array(), $b ), 'another user\'s rows are not answered' );
    }

    /** A sorted readTables() or writtenTables() result, or null. */
    private function sortedTables( $tables )
    {
        if ( is_array( $tables ) )
            sort( $tables );
        return $tables;
    }

    /** QC-43 */
    public function testReadTablesOnPostgreSQLAndSQLite()
    {
        $postgresql = new class { function databaseName() { return 'postgresql'; } };
        $sqlite = new class { function databaseName() { return 'sqlite'; } };
        $this->assertFalse( eZDBQueryCache::backslashEscapes( $postgresql ), 'PostgreSQL: standard_conforming_strings on' );
        $this->assertFalse( eZDBQueryCache::backslashEscapes( $sqlite ) );
        // a server or session with standard_conforming_strings off escapes with a backslash, as MySQL does
        $legacy = new class { function databaseName() { return 'postgresql'; } function standardConformingStrings() { return false; } };
        $this->assertTrue( eZDBQueryCache::backslashEscapes( $legacy ), 'PostgreSQL: standard_conforming_strings off' );
        $modern = new class { function databaseName() { return 'postgresql'; } function standardConformingStrings() { return true; } };
        $this->assertFalse( eZDBQueryCache::backslashEscapes( $modern ) );

        foreach ( array( 'PostgreSQL' => false, 'SQLite' => false ) as $engine => $bs )
        {
            // a backslash does not escape: 'C:\' is a whole literal, the table after it is read
            $this->assertSame( array( 'a', 'b' ), $this->sortedTables( eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = 'C:\\' AND y IN ( SELECT id FROM b WHERE z = '1' )", $bs ) ), $engine . ": 'C:\\'" );
            // a doubled quote stays in the literal
            $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = 'it''s' AND y = 'z'", $bs ), $engine . ': doubled quote' );
            // quoted identifiers, with a doubled quote, with a schema
            $this->assertSame( array( 'ezcontentobject', 'ezuser' ), $this->sortedTables( eZDBQueryCache::readTables( 'SELECT * FROM "ezcontentobject" o JOIN "public"."ezuser" u ON u.contentobject_id = o.id', $bs ) ), $engine . ': quoted identifiers' );
            // an apostrophe in a quoted identifier is not a literal: it would pair with the next quote and hide b
            $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM \"it's\" x, b WHERE b.y = 'z'", $bs ), $engine . ': apostrophe in an identifier' );
            $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM a WHERE \"it's\" = 1 UNION SELECT * FROM b WHERE y = 'z'", $bs ), $engine . ': apostrophe in a column' );
            // an unterminated literal leaves the end unread
            $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = 'y", $bs ), $engine . ': unterminated literal' );
            // # is no comment here (PostgreSQL: XOR): the statement stays readable
            $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( 'SELECT x # 3 FROM a', $bs ), $engine . ': # is an operator' );
            // comments still hide tables
            $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM a -- it's\n JOIN b ON b.id = a.id WHERE a.x = 'y'", $bs ), $engine . ': -- comment' );
            $this->assertNull( eZDBQueryCache::readTables( 'SELECT * FROM a /* JOIN b */', $bs ), $engine . ': /* */ comment' );
        }
        // SQLite: brackets and backticks around a name with an apostrophe
        $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM [it's] x, b WHERE b.y = 'z'", false ), 'SQLite: [name]' );
        $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM `it's` x, b WHERE b.y = 'z'", false ), 'SQLite: `name`' );
        $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM `it's` x, b WHERE b.y = 'z'", true ), 'MySQL: `name`' );
        // PostgreSQL: E'' strings, where a backslash escapes, are not read; neither are dollar-quoted strings
        $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = E'it\\'s' UNION SELECT * FROM b WHERE y = 'z'", false ), "E''" );
        $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = e'C:\\\\' UNION SELECT * FROM b WHERE y = 'z'", false ), "e''" );
        $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = \$\$O'Brien\$\$ UNION SELECT * FROM b WHERE y = 'z'", false ), '$$' );
        $this->assertNull( eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = \$q\$O'Brien\$q\$ UNION SELECT * FROM b WHERE y = 'z'", false ), '$tag$' );
        // ... but a positional parameter, a dollar in a literal or in a name is no dollar quote
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( 'SELECT * FROM a WHERE x = $1 AND y = $2', false ), '$1' );
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = 'costs \$\$'", false ), 'dollar in a literal' );
        $this->assertSame( array( 'ab' ), eZDBQueryCache::readTables( 'SELECT * FROM ab WHERE x$y$z = 1', false ), 'dollar in a name' );
        // U&'' and B'' / X'' literals end like plain ones
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = U&'d\\0061t' AND y = B'101' AND z = X'1F'", false ), "U&''" );
        // standard_conforming_strings off: a backslash escapes as in MySQL, and a name in double quotes is not read
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE x = 'it\\'s'", true ), 'backslash escapes' );
        $this->assertNull( eZDBQueryCache::readTables( 'SELECT * FROM "a"', true ), 'quoted name with escaping on' );
        // PostgreSQL forms: TABLESAMPLE, a column alias list and ONLY are not readable; FETCH FIRST and OFFSET are
        $this->assertNull( eZDBQueryCache::readTables( 'SELECT * FROM a TABLESAMPLE BERNOULLI (10)', false ), 'TABLESAMPLE' );
        $this->assertNull( eZDBQueryCache::readTables( 'SELECT * FROM a x (c1, c2), b', false ), 'column alias list' );
        $this->assertNull( eZDBQueryCache::readTables( 'SELECT * FROM b, ONLY a', false ), 'ONLY in a list' );
        $this->assertSame( array( 'a', 'b' ), $this->sortedTables( eZDBQueryCache::readTables( 'SELECT * FROM a, b WHERE a.i = b.i ORDER BY a.i OFFSET 5 ROWS FETCH FIRST 10 ROWS ONLY', false ) ), 'FETCH FIRST' );
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( "SELECT * FROM a WHERE x::text ILIKE 'y%'", false ), 'cast and ILIKE' );
        // SQLite: INDEXED BY names an index, not a table
        $this->assertSame( array( 'a' ), eZDBQueryCache::readTables( 'SELECT * FROM a INDEXED BY i WHERE x = 1', false ), 'INDEXED BY' );
        // functions that are not the same every time
        foreach ( array( 'SELECT nextval(\'s\') FROM a', 'SELECT * FROM a WHERE t > now()', 'SELECT random() FROM a', 'SELECT * FROM a WHERE d = CURRENT_DATE',
                         "SELECT * FROM a WHERE t > datetime('now')", "SELECT * FROM a WHERE t > strftime('%s','now')", 'SELECT * FROM a ORDER BY random()',
                         'SELECT changes() FROM a', 'SELECT last_insert_rowid() FROM a', 'SELECT * FROM a WHERE t > clock_timestamp()', 'SELECT txid_current() FROM a',
                         'SELECT gen_random_uuid() FROM a', 'SELECT pg_try_advisory_lock(1) FROM a', 'SELECT * FROM a FOR NO KEY UPDATE', 'SELECT * FROM a FOR KEY SHARE' ) as $sql )
            $this->assertNull( eZDBQueryCache::readTables( $sql, false ), 'volatile: ' . $sql );
    }

    /** QC-44 */
    public function testWrittenTablesOnPostgreSQLAndSQLite()
    {
        $cases = array(
            'INSERT OR REPLACE INTO ezpreferences (a) VALUES (1)' => array( 'ezpreferences' ),
            'INSERT OR IGNORE INTO "ezurl" (id) VALUES (1)' => array( 'ezurl' ),
            'INSERT INTO a (x) VALUES (1) ON CONFLICT (x) DO UPDATE SET y = 2' => array( 'a' ),
            'INSERT INTO a (x) SELECT x FROM b' => array( 'a' ),
            'UPDATE ONLY a SET x = 1' => array( 'a' ),
            'UPDATE a AS t SET x = b.x FROM b WHERE b.id = t.id' => array( 'a' ),
            'DELETE FROM ONLY a WHERE x = 1' => array( 'a' ),
            'DELETE FROM a USING b WHERE a.id = b.id' => array( 'a' ),
            'TRUNCATE a' => array( 'a' ),
            'TRUNCATE TABLE ONLY a' => array( 'a' ),
            'TRUNCATE a, b' => array( 'a', 'b' ),
            'TRUNCATE TABLE a, ONLY b RESTART IDENTITY' => array( 'a', 'b' ),
            'TRUNCATE "public"."a" CONTINUE IDENTITY RESTRICT' => array( 'a' ),
            'DROP TABLE a, b' => array( 'a', 'b' ),
            'DROP TABLE IF EXISTS a, "b" RESTRICT' => array( 'a', 'b' ),
            'ALTER TABLE ONLY a ADD COLUMN x int' => array( 'a' ),
            'ALTER TABLE IF EXISTS ONLY a ADD COLUMN x int' => array( 'a' ),
            'ALTER TABLE a RENAME TO b' => array( 'a', 'b' ),
            "UPDATE a SET x = 'C:\\' WHERE y = '1'" => array( 'a' ),
        );
        foreach ( $cases as $sql => $want )
            $this->assertSame( $want, $this->sortedTables( eZDBQueryCache::writtenTables( $sql, false ) ), $sql );
        // what cannot be told makes everything stale
        foreach ( array(
            'TRUNCATE a, b CASCADE',
            'TRUNCATE TABLE a CASCADE',
            'DROP TABLE a CASCADE',
            'WITH x AS ( DELETE FROM a RETURNING * ) INSERT INTO b SELECT * FROM x',
            'COPY a FROM STDIN',
            'CREATE INDEX ON a (x)',
            "UPDATE \"it's\" SET x = 1 WHERE y = 'z'",
            'UPDATE "My Table" x, b SET b.y = 1',
            "UPDATE a SET x = \$\$it's\$\$, y = 'z'",
            "UPDATE a SET x = E'it\\'s', y = 'z'",
        ) as $sql )
            $this->assertNull( eZDBQueryCache::writtenTables( $sql, false ), $sql );
    }

    /** The state file as on disk, without this process's copy. */
    private function stateOnDisk()
    {
        clearstatcache();
        $raw = @file_get_contents( $this->dir . '/state.ser' );
        return $raw === false ? null : unserialize( $raw, array( 'allowed_classes' => false ) );
    }

    /**
     * Waits until a process has this file open $times times, or has ended. Without /proc it waits a
     * moment only: a test may then prove less, and never fails because the other process is slow.
     */
    private function waitUntilOpen( $pid, $file, $times )
    {
        $wanted = fstat( $file );
        if ( !is_dir( '/proc/' . getmypid() . '/fd' ) )
        {
            usleep( 200000 );
            return true;
        }
        for ( $end = microtime( true ) + 30; microtime( true ) < $end; usleep( 1000 ) )
        {
            $open = 0;
            foreach ( (array)@scandir( "/proc/$pid/fd" ) as $fd )
            {
                clearstatcache();
                if ( is_numeric( $fd ) && ( $stat = @stat( "/proc/$pid/fd/$fd" ) ) && $stat['ino'] === $wanted['ino'] && $stat['dev'] === $wanted['dev'] )
                    $open++;
            }
            if ( $open >= $times || pcntl_waitpid( $pid, $status, WNOHANG ) !== 0 )
                return true;
        }
        return false;
    }

    /** QC-45 */
    public function testALockOnAReplacedLockFileIsTakenAgain()
    {
        if ( !function_exists( 'pcntl_fork' ) || !function_exists( 'posix_kill' ) )
            $this->markTestSkipped( 'needs pcntl and posix' );
        $this->existingState();
        $path = $this->dir . '/state.lock';
        $old = fopen( $path, 'c' );
        $this->assertTrue( flock( $old, LOCK_EX ) );
        // The next writer's lock file, locked before it is at the path: between a deletion and the lock on a new
        // file the other process could take the new one first, and write rightly.
        $new = fopen( $path . '.new', 'c' );
        $this->assertTrue( flock( $new, LOCK_EX ) );
        $pid = pcntl_fork();
        if ( $pid === 0 )
        {
            // only this process's own locks count
            fclose( $new );
            // the other process: waits for the lock, then notes its write; never back into PHPUnit
            eZDBQueryCache::noteWrite( $this->db, 'UPDATE ezsection SET x = 1' );
            posix_kill( getmypid(), SIGKILL );
        }
        $this->assertGreaterThan( 0, $pid );
        try
        {
            // twice: the handle it has from this process, and its own
            $this->assertTrue( $this->waitUntilOpen( $pid, $old, 2 ), 'the other process opens the lock file' );
            // the lock file is replaced while the other process waits for it
            $this->assertTrue( rename( $path . '.new', $path ) );
            flock( $old, LOCK_UN );
            $this->assertTrue( $this->waitUntilOpen( $pid, $new, 1 ), 'it opens the new lock file, or has written' );
            $this->assertArrayNotHasKey( 'ezsection', $this->stateOnDisk()['tables'], 'the lock on the deleted file is not taken as the lock: it waits for the new one' );
        }
        finally
        {
            // also after a failure: the other process must not wait for ever
            flock( $old, LOCK_UN );
            flock( $new, LOCK_UN );
            fclose( $old );
            fclose( $new );
            pcntl_waitpid( $pid, $status );
        }
        $this->assertArrayHasKey( 'ezsection', $this->stateOnDisk()['tables'], 'then it writes' );
        $this->assertArrayNotHasKey( 'lockFailed', $this->stateOnDisk(), 'under the lock' );
    }

    /** QC-46 */
    public function testAPersistentWorkerStartsEveryRequestFromTheStateOnDisk()
    {
        $shared = array( 'mode' => 'shared', 'storage' => 'file' );
        $sql = 'SELECT * FROM ezcontentobject';
        $this->newRequest( $shared );
        $this->existingState();
        $this->select( $sql );
        // another process writes the table; this worker's next request sees it at once, not a second later
        $state = $this->stateOnDisk();
        $state['tables']['ezcontentobject'] = microtime( true );
        file_put_contents( $this->dir . '/state.ser', serialize( $state ) );
        usleep( 5 );
        $this->newRequest( $shared );
        $this->assertNull( $this->select( $sql ), 'the state is read again at the start of the request' );
        $this->newRequest( $shared );
        $this->assertNotNull( $this->select( $sql ), 'stored again' );

        // another process deletes the state file and writes a new one while this request still holds the old state
        $other = 'SELECT * FROM ezsection';
        $this->newRequest( $shared );
        $this->assertNotNull( $this->select( $sql ) );
        unlink( $this->dir . '/state.ser' );
        file_put_contents( $this->dir . '/state.ser', serialize( array( 'generation' => 1, 'genTime' => 0, 'tables' => array(), 'id' => 'another' ) ) );
        $this->select( $other );
        $this->newRequest( $shared );
        $this->assertNull( $this->select( $sql ), 'kept under the old file: not answered' );
        $this->assertNull( $this->select( $other ), 'stored under the old file in the second the request still held it: not answered either' );
        $this->newRequest( $shared );
        $this->assertNotNull( $this->select( $other ), 'what is stored under the new file is' );

        // the memo starts empty in every request
        $this->newRequest();
        $this->select( $sql );
        $this->assertNotNull( $this->select( $sql ) );
        $this->newRequest();
        $this->assertNull( $this->select( $sql ), 'no result from the request before' );

        // a lock failure is logged once per request, and again in the next
        unlink( $this->dir . '/state.lock' );
        mkdir( $this->dir . '/state.lock' );
        $log = ini_set( 'error_log', $this->dir . '/error.log' );
        try
        {
            $this->write( 'UPDATE ezcontentobject SET x = 1' );
            $this->write( 'UPDATE ezsection SET x = 1' );
            $this->assertSame( 1, substr_count( file_get_contents( $this->dir . '/error.log' ), 'could not lock' ), 'once in a request' );
            $this->newRequest();
            $this->write( 'UPDATE ezsection SET x = 2' );
            $this->assertSame( 2, substr_count( file_get_contents( $this->dir . '/error.log' ), 'could not lock' ), 'and once in the next' );
        }
        finally
        {
            ini_set( 'error_log', $log );
        }
    }

    /** QC-47 */
    public function testALockFailureIsShownToTheAdmin()
    {
        $this->existingState();
        $this->assertSame( 0, eZDBQueryCache::status( false )['lock_failed'] );
        $this->assertSame( $this->dir . '/state.lock', eZDBQueryCache::status( false )['lock_file'] );
        unlink( $this->dir . '/state.lock' );
        mkdir( $this->dir . '/state.lock' );
        $log = ini_set( 'error_log', $this->dir . '/error.log' );
        try
        {
            $this->withDebug( true, function ( $debug )
            {
                $this->newRequest();
                $this->select( 'SELECT * FROM ezcontentobject' );
                $this->assertFalse( eZDBQueryCache::debugSnapshot()['lock_failed'] );
                $this->write( 'UPDATE ezcontentobject SET x = 1' );
                $this->assertTrue( eZDBQueryCache::debugSnapshot()['lock_failed'], 'the debug bar' );
                $this->assertStringContainsString( 'State lock', eZDBQueryCache::debugReport( false ) );
                $this->assertStringContainsString( 'could not be taken', eZDBQueryCache::debugReport( true ) );
            } );
        }
        finally
        {
            ini_set( 'error_log', $log );
        }
        // Setup > System information, for every process: the time is in the shared state
        $this->newRequest();
        $failed = eZDBQueryCache::status( false )['lock_failed'];
        $this->assertGreaterThan( time() - 60, $failed );
        // a later write under the lock keeps it; a clear under the lock forgets it
        rmdir( $this->dir . '/state.lock' );
        $this->write( 'UPDATE ezsection SET x = 1' );
        $this->assertSame( $failed, eZDBQueryCache::status( false )['lock_failed'] );
        eZDBQueryCache::clearAll();
        $this->assertSame( 0, eZDBQueryCache::status( false )['lock_failed'] );
    }

    /**
     * One server of a cluster in this process, for the next request: its own directory, the shared state directory
     * (or none), shared mode with result files (APCu is one memory for the whole test process).
     */
    private function onServer( $name, $shared = true, $mode = 'shared' )
    {
        eZDBQueryCache::setStateDir( null );
        foreach ( array( $name, 'shared' ) as $d )
        {
            if ( !is_dir( $this->dir . '/' . $d ) )
                mkdir( $this->dir . '/' . $d, 0770, true );
        }
        eZDBQueryCache::setLocalDir( $this->dir . '/' . $name );
        $this->newRequest( array( 'mode' => $mode, 'storage' => 'file', 'sharedStateDir' => $shared ? $this->dir . '/shared' : '' ) );
    }

    /** QC-48 */
    public function testAWriteOnOneServerOfAClusterMakesTheResultsOfEveryServerStale()
    {
        $read = 'SELECT * FROM ezcontentobject';
        $control = 'SELECT * FROM ezsection';
        $this->onServer( 'a' );
        $this->existingState();
        $this->onServer( 'b' );
        $this->assertNull( $this->select( $read ) );
        $this->assertNull( $this->select( $control ) );
        $this->onServer( 'b' );
        $this->assertNotNull( $this->select( $read ), 'server b keeps its results across requests' );
        $this->onServer( 'a' );
        $this->write( 'UPDATE ezcontentobject SET x = 1' );
        $this->onServer( 'b' );
        $this->assertNull( $this->select( $read ), 'the write on server a is seen by server b at once' );
        $this->assertNotNull( $this->select( $control ), 'a table server a did not write stays current on b' );
    }

    /** QC-49 */
    public function testTheResultsStayEachServersOwn()
    {
        $this->onServer( 'a' );
        $this->existingState();
        $this->onServer( 'b' );
        $this->select( 'SELECT * FROM ezcontentobject' );
        $this->assertFileExists( $this->dir . '/shared/state.ser' );
        $this->assertDirectoryExists( $this->dir . '/b/entries' );
        $this->assertDirectoryDoesNotExist( $this->dir . '/shared/entries' );
        $this->assertFileDoesNotExist( $this->dir . '/b/state.ser' );
        $this->assertSame( $this->dir . '/shared', eZDBQueryCache::stateDir() );
        $this->assertSame( $this->dir . '/b/entries', eZDBQueryCache::entriesDir() );
        // server a never sees server b's results
        $this->onServer( 'a' );
        $this->assertNull( $this->select( 'SELECT * FROM ezcontentobject' ) );
    }

    /** QC-50 */
    public function testOneServerOrRequestModeKeepsTheStateInItsOwnDirectory()
    {
        $this->onServer( 'a', false );
        $this->write( 'UPDATE ezcontentobject SET x = 1' );
        $this->assertSame( $this->dir . '/a', eZDBQueryCache::stateDir() );
        $this->assertFileExists( $this->dir . '/a/state.ser' );
        $this->assertFileDoesNotExist( $this->dir . '/shared/state.ser' );
        $this->onServer( 'b', true, 'request' );
        $this->write( 'UPDATE ezsection SET x = 1' );
        $this->assertSame( $this->dir . '/b', eZDBQueryCache::stateDir(), 'request mode has no results to share' );
        $this->assertFileDoesNotExist( $this->dir . '/shared/state.ser' );
    }

    /** QC-51 */
    public function testAClearOnOneServerMakesEveryServersResultsStale()
    {
        $read = 'SELECT * FROM ezcontentobject';
        $this->onServer( 'a' );
        $this->existingState();
        $this->onServer( 'b' );
        $this->select( $read );
        $this->onServer( 'b' );
        $this->assertNotNull( $this->select( $read ) );
        $this->onServer( 'a' );
        usleep( 5 );
        eZDBQueryCache::clearAll();
        $this->onServer( 'b' );
        $this->assertNull( $this->select( $read ) );
    }

    /** QC-52 */
    public function testCatalogueTablesNamedWithTheirSchemaAreNeverCached()
    {
        $cases = array(
            // PostgreSQL
            "SELECT column_name, data_type FROM information_schema.columns WHERE table_name = 'ezsso_x'" => 'information_schema.columns',
            'SELECT c.column_name FROM "information_schema"."columns" c WHERE c.table_schema = current_schema()' => 'information_schema.columns',
            "SELECT attname FROM pg_catalog.pg_attribute a JOIN pg_catalog.pg_class c ON c.oid = a.attrelid WHERE c.relname = 'x'" => 'pg_catalog.pg_attribute',
            // MySQL / MariaDB
            "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'ezuser'" => 'information_schema.columns',
            'SELECT `DATA_TYPE` FROM `information_schema`.`COLUMNS` WHERE 1' => 'information_schema.columns',
            'SELECT user FROM mysql.user' => 'mysql.user',
            'SELECT * FROM performance_schema.threads' => 'performance_schema.threads',
            'SELECT * FROM sys.schema_table_statistics' => 'sys.schema_table_statistics',
            // SQL Server: database.schema.table
            'SELECT name FROM site.sys.tables' => 'sys.tables',
            'SELECT COLUMN_NAME FROM site.INFORMATION_SCHEMA.COLUMNS' => 'information_schema.columns',
            // Oracle
            "SELECT data_type FROM SYS.ALL_TAB_COLUMNS WHERE table_name = 'EZUSER'" => 'sys.all_tab_columns',
            "SELECT column_name FROM user_tab_columns WHERE table_name = 'EZUSER'" => 'user_tab_columns',
            // SQLite: the connection's own temporary schema
            'SELECT * FROM temp.scratch' => 'temp.scratch',
            "SELECT sql FROM main.sqlite_master WHERE name = 'ezuser'" => 'sqlite_master',
        );
        foreach ( $cases as $sql => $catalogue )
        {
            $tables = eZDBQueryCache::readTables( $sql, false );
            $this->assertContains( $catalogue, (array)$tables, $sql );
            $this->select( $sql );
            $this->assertNull( $this->select( $sql ), 'not cached: ' . $sql );
        }
        // A catalogue read in a subquery or after JOIN keeps the whole statement out
        $sql = "SELECT * FROM ezcontentobject WHERE id IN ( SELECT 1 FROM information_schema.tables WHERE table_name = 'x' )";
        $this->assertContains( 'information_schema.tables', eZDBQueryCache::readTables( $sql, false ) );
        $this->select( $sql );
        $this->assertNull( $this->select( $sql ), 'not cached: ' . $sql );
        $sql = 'SELECT * FROM ezcontentobject o JOIN information_schema.columns c ON c.table_name = o.remote_id';
        $this->assertContains( 'information_schema.columns', eZDBQueryCache::readTables( $sql, false ) );
        $this->select( $sql );
        $this->assertNull( $this->select( $sql ), 'not cached: ' . $sql );

        // The schema of an ordinary table still falls away, and it is still cached
        $this->assertSame( array( 'ezcontentobject' ), eZDBQueryCache::readTables( 'SELECT * FROM public.ezcontentobject', false ) );
        $this->assertSame( array( 'ezuser' ), eZDBQueryCache::readTables( 'SELECT * FROM "site"."ezuser"', false ) );
        $this->select( 'SELECT * FROM public.ezcontentobject' );
        $this->assertNotNull( $this->select( 'SELECT * FROM public.ezcontentobject' ) );

        foreach ( array( 'information_schema', 'INFORMATION_SCHEMA', 'pg_catalog', 'pg_toast', 'pg_temp_3', 'mysql', 'performance_schema', 'sys', 'SYS', 'system', 'syscat', 'sysibm', 'temp' ) as $schema )
            $this->assertTrue( eZDBQueryCache::isSystemSchema( $schema ), $schema );
        foreach ( array( 'public', 'site', 'ezpublish', 'dbo', 'mysql_site', 'system_x', '' ) as $schema )
            $this->assertFalse( eZDBQueryCache::isSystemSchema( $schema ), $schema );
        $this->assertTrue( eZDBQueryCache::isSystemTable( 'information_schema.columns' ) );
        $this->assertTrue( eZDBQueryCache::isSystemTable( 'mysql.user' ) );
        $this->assertTrue( eZDBQueryCache::isSystemTable( 'sys.tables' ) );
        $this->assertFalse( eZDBQueryCache::isSystemTable( 'columns' ) );
        $this->assertFalse( eZDBQueryCache::isSystemTable( 'tables' ) );

        // The case that was found: a schema check, an ALTER TABLE, the schema check again
        $check = "SELECT column_name, data_type FROM information_schema.columns WHERE table_name = 'exp_sso_identity'";
        $this->existingState();
        $this->assertNull( $this->select( $check, array( array( 'column_name' => 'subject', 'data_type' => 'character varying' ) ) ) );
        $this->write( 'ALTER TABLE exp_sso_identity ALTER COLUMN subject TYPE text' );
        $this->assertNull( $this->select( $check, array( array( 'column_name' => 'subject', 'data_type' => 'text' ) ) ), 'the check reads the new type' );
    }

    /** QC-53 */
    public function testASchemaChangeMakesEverythingStale()
    {
        $read = 'SELECT * FROM ezcontentobject';
        foreach ( array(
            'CREATE TABLE exp_new ( id int )',
            'CREATE INDEX exp_new_i ON exp_new ( id )',
            'CREATE VIEW exp_v AS SELECT * FROM ezcontentobject',
            'ALTER TABLE exp_other ADD COLUMN x int',
            'ALTER TABLE exp_other ALTER COLUMN x TYPE text',
            'DROP TABLE IF EXISTS exp_other',
            'DROP VIEW exp_v',
            'DROP INDEX exp_new_i',
            'RENAME TABLE exp_a TO exp_b',
            "COMMENT ON COLUMN exp_new.id IS 'x'",
            'GRANT SELECT ON exp_new TO someone',
            'REVOKE SELECT ON exp_new FROM someone',
            "  create global temporary table exp_g ( id int ) ON COMMIT PRESERVE ROWS",
        ) as $ddl )
        {
            $this->assertTrue( eZDBQueryCache::isSchemaChange( $ddl ), $ddl );
            $this->existingState();
            $this->select( $read );
            $this->assertNotNull( $this->select( $read ), 'cached before: ' . $ddl );
            $this->write( $ddl );
            $this->assertNull( $this->select( $read ), 'stale after: ' . $ddl );
        }
        foreach ( array( 'TRUNCATE TABLE exp_other', 'INSERT INTO exp_other (id) VALUES (1)', 'UPDATE exp_other SET x = 1', 'DELETE FROM exp_other', 'SELECT 1 FROM exp_other' ) as $sql )
            $this->assertFalse( eZDBQueryCache::isSchemaChange( $sql ), $sql );

        // TRUNCATE stays a write of its own tables
        $this->existingState();
        $this->select( $read );
        $this->write( 'TRUNCATE TABLE exp_other' );
        $this->assertNotNull( $this->select( $read ), 'TRUNCATE of another table leaves it current' );

        // Temporary tables still write nothing
        $this->write( 'CREATE TEMPORARY TABLE ezsearch_tmp_9 ( id int )' );
        $this->write( 'DROP TEMPORARY TABLE IF EXISTS ezsearch_tmp_9' );
        $this->assertNotNull( $this->select( $read ), 'a temporary table leaves it current' );

        // In a transaction the change counts at COMMIT
        $this->db->TransactionCounter = 1;
        $this->write( 'ALTER TABLE exp_other ADD COLUMN y int' );
        $this->db->TransactionCounter = 0;
        $this->assertNotNull( $this->select( $read ), 'not before COMMIT' );
        eZDBQueryCache::afterCommit();
        usleep( 5 );
        $this->assertNull( $this->select( $read ), 'at COMMIT' );
    }
}
