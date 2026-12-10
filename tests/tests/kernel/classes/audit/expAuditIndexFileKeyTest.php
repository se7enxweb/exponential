<?php
/**
 * The audit index's file keys on a cluster (doc/eng-us/bc/6.0/audit.md, "Incremental indexing"): every node writes
 * its own live files under the same names, each with a chain and line numbers of its own, into one shared database.
 *
 *  FK-01 — a live file is keyed "<node>/<file>": two nodes' files of the same name and the same line numbers never
 *          claim the same (channel, file_name, seq), the unique index expaudit_event_file_seq
 *  FK-02 — a cursor of an older release (the file name alone) is taken over when the record before its offset is
 *          its last record; the file of another node with the same name does not take it (read from the start)
 *  FK-03 — a cursor under the node key wins over an older one; the 4.x import's files keep their names
 *  FK-04 — cursorFitsFile(): offset 0, beyond the end, not at a line end, a long last line
 *  FK-05 — node names: the short host name, cleaned, at most 24 characters, "node" when nothing is left
 *  FK-06 — the records not indexed yet (unindexedRows(), merged into the console's first page) carry the node key
 *          of their file, also when only the tail of the file is read
 *
 * No database: the key and cursor decisions are static (expAuditIndexer::startFor(), cursorFitsFile()); FK-06 gives
 * the indexer a connection that has no audit tables, so it reads every live file from the start. The files are
 * written into var/tmp/audit-filekey-tests/.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group audit
 */

#[\PHPUnit\Framework\Attributes\Group('audit')]
class expAuditIndexFileKeyTest extends PHPUnit\Framework\TestCase
{
    const FILE = 'access-2026-11-23.jsonl';

    protected $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/audit-filekey-tests/run-' . getmypid() . '-' . substr( md5( $this->name() . microtime() ), 0, 8 ) . '/';
        mkdir( $this->dir . 'web', 0750, true );
        mkdir( $this->dir . 'cluster', 0750, true );
    }

    protected function tearDown(): void
    {
        foreach ( array( 'web', 'cluster' ) as $node )
        {
            foreach ( (array)glob( $this->dir . $node . '/*' ) as $f )
                @unlink( $f );
            @rmdir( $this->dir . $node );
        }
        @rmdir( $this->dir );
        parent::tearDown();
    }

    /**
     * Writes a channel file of $count records: the first $shared are the same on every node (a copied file), the
     * rest are this node's own.
     *
     * @return array path, offsets (seq => byte offset after the line), hashes (seq => hash), ids (seq => id)
     */
    protected function writeFile( $node, $count, $shared = 0, $extra = '' )
    {
        $path = $this->dir . $node . '/' . self::FILE;
        $text = '';
        $out = array( 'path' => $path, 'offsets' => array(), 'hashes' => array(), 'ids' => array() );
        $prev = 'sha256:' . str_repeat( '0', 64 );
        for ( $seq = 1; $seq <= $count; $seq++ )
        {
            $who = $seq <= $shared ? 'shared' : $node;
            $id = strtoupper( substr( hash( 'sha256', $who . ':' . $seq ), 0, 26 ) );
            $hash = 'sha256:' . hash( 'sha256', $prev . $id );
            $rec = array( 'id' => $id, 'seq' => $seq, 'name' => 'access.session.login', 'prev' => $prev, 'hash' => $hash );
            if ( $extra !== '' && $seq === $count )
                $rec['after'] = array( 'pad' => $extra );
            $text .= json_encode( $rec ) . "\n";
            $out['offsets'][$seq] = strlen( $text );
            $out['hashes'][$seq] = $hash;
            $out['ids'][$seq] = $id;
            $prev = $hash;
        }
        file_put_contents( $path, $text );
        return $out;
    }

    protected function src( $path )
    {
        return array( 'channel' => 'access', 'file' => self::FILE, 'path' => $path, 'chained' => true );
    }

    protected function cursor( $file, $offset, $seq, $hash )
    {
        return array( 'channel' => 'access', 'file_name' => $file, 'byte_offset' => $offset, 'last_seq' => $seq, 'last_hash' => $hash );
    }

    /**
     * The rows a node would insert from $from on: (channel, file_name, seq) => id, like the unique index sees them.
     */
    protected function rowsFrom( array $file, array $start )
    {
        $offset = $start['cursor'] ? (int)$start['cursor']['byte_offset'] : 0;
        $rows = array();
        foreach ( $file['offsets'] as $seq => $end )
            if ( $end > $offset )
                $rows['access|' . $start['key'] . '|' . $seq] = $file['ids'][$seq];
        return $rows;
    }

    /** FK-01 */
    public function testTwoNodesNeverClaimTheSameFileLine()
    {
        // both nodes copied the first 64 lines of one file, then each appended records of its own
        $web = $this->writeFile( 'web', 70, 64 );
        $cluster = $this->writeFile( 'cluster', 66, 64 );
        $this->assertNotSame( $web['ids'][65], $cluster['ids'][65], 'two chains of the same name and line numbers' );

        $index = array();
        foreach ( array( 'web' => $web, 'cluster' => $cluster ) as $node => $file )
        {
            $start = expAuditIndexer::startFor( $this->src( $file['path'] ), array(), $node );
            $this->assertSame( $node . '/' . self::FILE, $start['key'] );
            foreach ( $this->rowsFrom( $file, $start ) as $unique => $id )
            {
                $this->assertArrayNotHasKey( $unique, $index, "$node claims $unique a second time" );
                $index[$unique] = $id;
            }
        }
        $this->assertCount( 70 + 66, $index );
    }

    /** FK-02 */
    public function testOlderCursorIsTakenOverOnlyByTheNodeItFollows()
    {
        // what web's PostgreSQL leader showed: the old key's cursor came from another node's file (65 lines in
        // the bytes this file needs for 64), so this node inserted its line 65 over the other one's
        $other = $this->writeFile( 'web', 65, 64 );
        $mine = $this->writeFile( 'cluster', 174, 64 );
        $old = array( "access\n" . self::FILE => $this->cursor( self::FILE, $other['offsets'][65], 65, $other['hashes'][65] ) );

        $start = expAuditIndexer::startFor( $this->src( $other['path'] ), $old, 'web' );
        $this->assertSame( 'web/' . self::FILE, $start['key'] );
        $this->assertTrue( $start['adopted'], 'the node whose file the cursor follows goes on from it' );
        $this->assertSame( $other['offsets'][65], (int)$start['cursor']['byte_offset'] );
        $this->assertSame( array(), $this->rowsFrom( $other, $start ), 'nothing is read twice' );

        $start = expAuditIndexer::startFor( $this->src( $mine['path'] ), $old, 'cluster' );
        $this->assertSame( 'cluster/' . self::FILE, $start['key'] );
        $this->assertNull( $start['cursor'], 'another node\'s file of the same name is read from its start' );
        $this->assertFalse( $start['adopted'] );
        $rows = $this->rowsFrom( $mine, $start );
        $this->assertCount( 174, $rows );
        $this->assertSame( $mine['ids'][65], $rows['access|cluster/' . self::FILE . '|65'] );

        // the same cursor at an offset that is no line end of this file
        $odd = array( "access\n" . self::FILE => $this->cursor( self::FILE, $mine['offsets'][64] + 7, 65, $other['hashes'][65] ) );
        $this->assertNull( expAuditIndexer::startFor( $this->src( $mine['path'] ), $odd, 'cluster' )['cursor'] );
    }

    /** FK-03 */
    public function testNodeCursorWinsAndImportedFilesKeepTheirNames()
    {
        $file = $this->writeFile( 'web', 10 );
        $cursors = array(
            "access\n" . self::FILE => $this->cursor( self::FILE, $file['offsets'][4], 4, $file['hashes'][4] ),
            "access\nweb/" . self::FILE => $this->cursor( 'web/' . self::FILE, $file['offsets'][8], 8, $file['hashes'][8] ),
        );
        $start = expAuditIndexer::startFor( $this->src( $file['path'] ), $cursors, 'web' );
        $this->assertSame( 'web/' . self::FILE, $start['key'] );
        $this->assertFalse( $start['adopted'] );
        $this->assertSame( 8, (int)$start['cursor']['last_seq'] );

        $imported = array( 'channel' => 'access', 'file' => 'imported/' . self::FILE, 'path' => $file['path'], 'chained' => false );
        $cursors["access\nimported/" . self::FILE] = $this->cursor( 'imported/' . self::FILE, 5, 1, '' );
        $start = expAuditIndexer::startFor( $imported, $cursors, 'web' );
        $this->assertSame( 'imported/' . self::FILE, $start['key'] );
        $this->assertSame( 5, (int)$start['cursor']['byte_offset'] );
    }

    /** FK-04 */
    public function testCursorFitsFile()
    {
        $file = $this->writeFile( 'web', 3, 0, str_repeat( 'x', 200000 ) );
        $path = $file['path'];
        $this->assertTrue( expAuditIndexer::cursorFitsFile( $path, $this->cursor( self::FILE, 0, 0, '' ) ), 'offset 0' );
        $this->assertTrue( expAuditIndexer::cursorFitsFile( $path, $this->cursor( self::FILE, $file['offsets'][1], 1, $file['hashes'][1] ) ), 'the first line' );
        $this->assertTrue( expAuditIndexer::cursorFitsFile( $path, $this->cursor( self::FILE, $file['offsets'][3], 3, $file['hashes'][3] ) ), 'a last line longer than one read' );
        $this->assertFalse( expAuditIndexer::cursorFitsFile( $path, $this->cursor( self::FILE, $file['offsets'][3], 3, $file['hashes'][2] ) ), 'another record' );
        $this->assertFalse( expAuditIndexer::cursorFitsFile( $path, $this->cursor( self::FILE, $file['offsets'][3] + 1, 3, $file['hashes'][3] ) ), 'beyond the end' );
        $this->assertFalse( expAuditIndexer::cursorFitsFile( $path, $this->cursor( self::FILE, $file['offsets'][2] - 1, 2, $file['hashes'][2] ) ), 'not at a line end' );
        $this->assertFalse( expAuditIndexer::cursorFitsFile( $this->dir . 'web/missing.jsonl', $this->cursor( self::FILE, 10, 1, $file['hashes'][1] ) ), 'no file' );
    }

    /** FK-05 */
    public function testNodeNames()
    {
        $this->assertSame( 'cluster', expAuditIndexer::cleanNodeName( 'cluster.my.se7enx.com', true ) );
        $this->assertSame( 'web', expAuditIndexer::cleanNodeName( 'web', true ) );
        $this->assertSame( 'node-a_1', expAuditIndexer::cleanNodeName( 'node-a_1', false ) );
        $this->assertSame( 'nodeaexampleorg', expAuditIndexer::cleanNodeName( 'node a/../example.org', false ), 'a configured name keeps no path or space' );
        $this->assertSame( 24, strlen( expAuditIndexer::cleanNodeName( str_repeat( 'n', 40 ), false ) ) );
        $this->assertSame( 'node', expAuditIndexer::cleanNodeName( '', true ) );
        $this->assertSame( 'node', expAuditIndexer::cleanNodeName( '///', false ) );
        $this->assertLessThanOrEqual( 64, strlen( expAuditIndexer::cleanNodeName( str_repeat( 'n', 40 ), false ) . '/' . self::FILE ),
                                      'a node key fits file_name (64)' );
    }

    /** FK-06 */
    public function testUnindexedRowsCarryTheFileKey()
    {
        $file = $this->writeFile( 'web', 6 );
        // a connection without the audit tables: no cursors, every line of the live file is not indexed yet
        $db = new class {
            public function databaseName() { return 'none'; }
            public function relationList() { return array(); }
        };
        $src = $this->src( $file['path'] );
        $indexer = new class( $db, array( 'logDir' => $this->dir . 'web' ), array( 'nodeName' => 'web', 'indexReads' => false ) ) extends expAuditIndexer {
            public $src = array();
            public function sources( $only = null ) { return array( $this->src ); }
        };
        $indexer->src = $src;

        $rows = $indexer->unindexedRows( array(), null, 50 );
        $this->assertCount( 6, $rows );
        foreach ( $rows as $r )
            $this->assertSame( 'web/' . self::FILE, $r['file_name'] );

        // only the tail of the file (the byte offset of the read is not the start window)
        $tail = $file['offsets'][6] - $file['offsets'][4] + 1;
        $rows = $indexer->unindexedRows( array(), null, 50, $tail );
        $ids = array_column( $rows, 'id' );
        sort( $ids );
        $want = array( $file['ids'][5], $file['ids'][6] );
        sort( $want );
        $this->assertSame( $want, $ids, 'the last two lines; the cut line before them is left out' );
        foreach ( $rows as $r )
            $this->assertSame( 'web/' . self::FILE, $r['file_name'] );
    }
}
