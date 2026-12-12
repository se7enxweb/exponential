<?php
/**
 * expRequestObjectCache, the rows one request reads again and again, without a database: the cache is forced on
 * (configure()), so nothing asks for a connection, and every row a test needs is put into the cache first.
 *
 *  RO-01 get(), set(), remember(): a value is kept and given again; false (a failed query) is not kept; off keeps nothing
 *  RO-02 noteWrite(): a write to a table the rows come from forgets everything; reads, other tables (the session, the
 *        visit, URL aliases, user settings) and an empty cache change nothing
 *  RO-03 eZDBQueryCache::noteWrite() and afterRollback() reach it, also with the query cache off
 *  RO-04 the size: the least recently used entry goes first
 *  RO-05 MaxAge: an older entry is read again
 *  RO-06 objectMemo(): kept beside the object for the same check value, not in it; clear() forgets it
 *  RO-07 resetRequest() starts empty and is a kernel request reset hook ('objectcache')
 *  RO-08 eZContentObjectTreeNode::fetchParent() gives the kept parent again while the parent node id is the same
 *  RO-09 eZURL::fetch(), eZURL::url(), eZURL::fetchRowsByIDList() and eZUser::fetch() answer from the kept rows with
 *        objects of their own; a kept "no row" is answered as none
 *  RO-10 the drivers that report their writes; the shipped settings
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expRequestObjectCacheTest extends PHPUnit\Framework\TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        expRequestObjectCache::configure( array( 'maxEntries' => 100, 'maxAge' => 3600 ), true );
    }

    public function tearDown(): void
    {
        expRequestObjectCache::configure( null, null );
        expRequestObjectCache::resetRequest();
        parent::tearDown();
    }

    // ---- RO-01 ----------------------------------------------------------------------------------

    public function testKeepsAndGivesAgain()
    {
        expRequestObjectCache::get( 'node', 'a', $found );
        $this->assertFalse( $found );
        expRequestObjectCache::set( 'node', 'a', array( array( 'node_id' => 2 ) ) );
        $this->assertSame( array( array( 'node_id' => 2 ) ), expRequestObjectCache::get( 'node', 'a', $found ) );
        $this->assertTrue( $found );

        $calls = 0;
        $loader = function() use ( &$calls ) {
            $calls++;
            return array( 'x' );
        };
        $this->assertSame( array( 'x' ), expRequestObjectCache::remember( 'state', 7, $loader ) );
        $this->assertSame( array( 'x' ), expRequestObjectCache::remember( 'state', 7, $loader ) );
        $this->assertSame( 1, $calls, 'read once' );

        // the same key in another bucket is another entry
        expRequestObjectCache::get( 'mainnode', 7, $found );
        $this->assertFalse( $found );
    }

    public function testFailedQueryIsNotKept()
    {
        $calls = 0;
        $loader = function() use ( &$calls ) {
            $calls++;
            return false;
        };
        $this->assertFalse( expRequestObjectCache::remember( 'node', 'b', $loader ) );
        $this->assertFalse( expRequestObjectCache::remember( 'node', 'b', $loader ) );
        $this->assertSame( 2, $calls );
        $this->assertSame( 0, expRequestObjectCache::count() );
    }

    public function testOffKeepsNothing()
    {
        expRequestObjectCache::configure( array( 'enabled' => false ), false );
        expRequestObjectCache::set( 'node', 'a', array( 1 ) );
        expRequestObjectCache::get( 'node', 'a', $found );
        $this->assertFalse( $found );
        $this->assertSame( 0, expRequestObjectCache::count() );
        $this->assertFalse( expRequestObjectCache::enabled() );
    }

    // ---- RO-02 ----------------------------------------------------------------------------------

    public static function providerWrites()
    {
        return array(
            'publish'      => array( "UPDATE ezcontentobject SET current_version=3 WHERE id=12", true ),
            'tree'         => array( "UPDATE ezcontentobject_tree SET parent_node_id=60 WHERE node_id=61", true ),
            'name'         => array( "INSERT INTO ezcontentobject_name (contentobject_id) VALUES (1)", true ),
            'state'        => array( "UPDATE ezcobj_state_link SET contentobject_state_id=2 WHERE contentobject_state_id=1 AND contentobject_id=5", true ),
            'url'          => array( "UPDATE ezurl SET is_valid=0 WHERE id=4", true ),
            'url link'     => array( "DELETE FROM ezurl_object_link WHERE url_id=4", true ),
            'user'         => array( "UPDATE ezuser SET email='a@example.com' WHERE contentobject_id=14", true ),
            'class'        => array( "UPDATE ezcontentclass SET identifier='x' WHERE id=1", true ),
            'section'      => array( "UPDATE ezsection SET name='x' WHERE id=1", true ),
            'assignment'   => array( "DELETE FROM eznode_assignment WHERE id=1", true ),
            'language'     => array( "INSERT INTO ezcontent_language (id) VALUES (8)", true ),
            'quoted'       => array( "UPDATE `ezcontentobject_tree` SET is_hidden=1", true ),
            'read'         => array( "SELECT * FROM ezcontentobject_tree WHERE node_id=2", false ),
            'read locked'  => array( "SELECT * FROM ezcontentobject_tree WHERE node_id=2 FOR UPDATE", false ),
            'begin'        => array( "BEGIN", false ),
            'session'      => array( "UPDATE ezsession SET data='x' WHERE session_key='y'", false ),
            'visit'        => array( "UPDATE ezuservisit SET current_visit_timestamp=1 WHERE user_id=14", false ),
            'user setting' => array( "UPDATE ezuser_setting SET is_enabled=1 WHERE user_id=14", false ),
            'url alias'    => array( "INSERT INTO ezurlalias_ml (id) VALUES (1)", false ),
            'view counter' => array( "UPDATE ezview_counter SET count=count+1 WHERE node_id=2", false ),
            'other'        => array( "INSERT INTO mytable (a) VALUES ('ezcontentobject')", true ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerWrites')]
    public function testWriteForgets( $sql, $forgets )
    {
        expRequestObjectCache::set( 'node', 'a', array( 1 ) );
        expRequestObjectCache::noteWrite( $sql );
        expRequestObjectCache::get( 'node', 'a', $found );
        $this->assertSame( !$forgets, $found, $sql );
    }

    // ---- RO-03 ----------------------------------------------------------------------------------

    public function testQueryCacheHooksReachIt()
    {
        $old = eZDBQueryCache::settings();
        eZDBQueryCache::setSettings( array( 'mode' => 'off' ) + $old );
        try
        {
            expRequestObjectCache::set( 'node', 'a', array( 1 ) );
            eZDBQueryCache::noteWrite( null, "UPDATE ezcontentobject_tree SET is_hidden=1 WHERE node_id=5" );
            $this->assertSame( 0, expRequestObjectCache::count(), 'a write reported by a driver, query cache off' );

            expRequestObjectCache::set( 'node', 'a', array( 1 ) );
            eZDBQueryCache::afterRollback();
            $this->assertSame( 0, expRequestObjectCache::count(), 'a rollback' );
        }
        finally
        {
            eZDBQueryCache::setSettings( null );
        }
    }

    // ---- RO-04 / RO-05 --------------------------------------------------------------------------

    public function testLeastRecentlyUsedGoesFirst()
    {
        expRequestObjectCache::configure( array( 'maxEntries' => 3 ), true );
        expRequestObjectCache::set( 'node', 1, 'one' );
        expRequestObjectCache::set( 'node', 2, 'two' );
        expRequestObjectCache::set( 'node', 3, 'three' );
        expRequestObjectCache::get( 'node', 1 );
        expRequestObjectCache::set( 'node', 4, 'four' );
        $this->assertSame( 3, expRequestObjectCache::count() );
        expRequestObjectCache::get( 'node', 2, $found );
        $this->assertFalse( $found, 'the least recently used one went' );
        $this->assertSame( 'one', expRequestObjectCache::get( 'node', 1 ) );
        $this->assertSame( 'four', expRequestObjectCache::get( 'node', 4 ) );
        $this->assertSame( 1, expRequestObjectCache::$stats['evictions'] );
    }

    public function testOlderThanMaxAgeIsReadAgain()
    {
        expRequestObjectCache::configure( array( 'maxAge' => 0 ), true );
        expRequestObjectCache::set( 'node', 1, 'one' );
        usleep( 2000 );
        expRequestObjectCache::get( 'node', 1, $found );
        $this->assertFalse( $found );
    }

    // ---- RO-06 ----------------------------------------------------------------------------------

    public function testObjectMemo()
    {
        $object = new stdClass();
        $before = serialize( $object );
        expRequestObjectCache::setObjectMemo( $object, 'parent', 5, 'the parent' );
        $this->assertSame( 'the parent', expRequestObjectCache::objectMemo( $object, 'parent', 5, $found ) );
        $this->assertTrue( $found );
        expRequestObjectCache::objectMemo( $object, 'parent', 6, $found );
        $this->assertFalse( $found, 'read for another parent node id' );
        expRequestObjectCache::objectMemo( new stdClass(), 'parent', 5, $found );
        $this->assertFalse( $found, 'another object' );
        $this->assertSame( $before, serialize( $object ), 'nothing is put into the object' );

        expRequestObjectCache::noteWrite( "UPDATE ezcontentobject_tree SET parent_node_id=6 WHERE node_id=7" );
        expRequestObjectCache::objectMemo( $object, 'parent', 5, $found );
        $this->assertFalse( $found, 'a write forgets it' );
    }

    // ---- RO-07 ----------------------------------------------------------------------------------

    public function testResetRequest()
    {
        $this->assertSame( array( 'expRequestObjectCache', 'resetRequest' ), expKernelServiceScope::DEFAULT_RESET_HOOKS['objectcache'] );
        expRequestObjectCache::set( 'node', 1, 'one' );
        expRequestObjectCache::setObjectMemo( $this, 'parent', 1, 'x' );
        expRequestObjectCache::resetRequest();
        $this->assertSame( 0, expRequestObjectCache::count() );
        expRequestObjectCache::objectMemo( $this, 'parent', 1, $found );
        $this->assertFalse( $found );
        $this->assertSame( array( 'hits' => 0, 'misses' => 0, 'clears' => 0, 'evictions' => 0 ), expRequestObjectCache::$stats );
    }

    // ---- RO-08 ----------------------------------------------------------------------------------

    public function testFetchParentGivesTheKeptParentAgain()
    {
        $node = new eZContentObjectTreeNode( array( 'node_id' => 61, 'parent_node_id' => 60 ) );
        $parent = new eZContentObjectTreeNode( array( 'node_id' => 60, 'parent_node_id' => 2 ) );
        expRequestObjectCache::setObjectMemo( $node, 'parent', 60, $parent );
        $this->assertSame( $parent, $node->fetchParent() );
        $this->assertSame( $parent, $node->attribute( 'parent' ), 'the template attribute too' );

        // a node without a parent (a draft's virtual node) asks for nothing
        $draft = new eZContentObjectTreeNode( array( 'node_id' => null, 'parent_node_id' => 0 ) );
        $this->assertNull( $draft->fetchParent() );
    }

    // ---- RO-09 ----------------------------------------------------------------------------------

    public function testURLAndUserFromTheKeptRows()
    {
        $row = array( 'id' => 4, 'url' => 'https://example.com/', 'original_url_md5' => md5( 'https://example.com/' ),
                      'is_valid' => 0, 'last_checked' => 0, 'created' => 1, 'modified' => 1 );
        expRequestObjectCache::set( 'url', 4, $row );
        expRequestObjectCache::set( 'url', 5, null );

        $this->assertSame( array( 4 => $row ), eZURL::fetchRowsByIDList( array( 4, 5, 4, 0 ) ) );
        $one = eZURL::fetch( 4 );
        $two = eZURL::fetch( 4 );
        $this->assertInstanceOf( 'eZURL', $one );
        $this->assertNotSame( $one, $two, 'every caller gets an object of its own' );
        $this->assertSame( 'https://example.com/', $one->attribute( 'url' ) );
        $this->assertSame( $row, eZURL::fetch( 4, false ) );
        $this->assertNull( eZURL::fetch( 5 ), 'a kept "no row"' );
        $this->assertSame( 'https://example.com/', eZURL::url( 4 ) );
        $this->assertSame( '/url/view/4', eZURL::url( 4, true ), 'an invalid URL, only valid ones asked for' );
        $this->assertFalse( eZURL::url( 5 ) );

        $user = array( 'contentobject_id' => 14, 'login' => 'admin', 'email' => 'admin@example.com',
                       'password_hash' => 'x', 'password_hash_type' => 2 );
        expRequestObjectCache::set( 'user', 14, $user );
        $a = eZUser::fetch( 14 );
        $b = eZUser::fetch( 14 );
        $this->assertInstanceOf( 'eZUser', $a );
        $this->assertNotSame( $a, $b );
        $this->assertSame( 'admin', $a->attribute( 'login' ) );
        $this->assertSame( $user, eZUser::fetch( 14, false ) );
        $this->assertNull( eZUser::fetch( 0 ) );
    }

    // ---- RO-10 ----------------------------------------------------------------------------------

    public function testDriversThatReportTheirWrites()
    {
        foreach ( array( 'eZMySQLiDB' => true, 'eZPostgreSQLDB' => true, 'eZSQLite3DB' => true, 'expMySQLWireDB' => true,
                         'expPostgreSQLWireDB' => true, 'expMongoDB' => false, 'expPDODB' => false, 'eZNullDB' => false ) as $class => $reports )
        {
            if ( !class_exists( $class ) )
                continue;
            $db = ( new ReflectionClass( $class ) )->newInstanceWithoutConstructor();
            $this->assertSame( $reports, expRequestObjectCache::reportsWrites( $db ), $class );
        }
    }

    public function testShippedSettings()
    {
        $ini = file_get_contents( dirname( __DIR__, 4 ) . '/settings/site.ini' );
        $this->assertStringContainsString( "\nRequestObjectCache=enabled\n", $ini );
        $this->assertStringContainsString( "\nRequestObjectCacheSize=2000\n", $ini );
        $this->assertStringContainsString( "\nRequestObjectCacheMaxAge=30\n", $ini );
        $this->assertSame( 2000, expRequestObjectCache::DEFAULT_MAX_ENTRIES );
        $this->assertSame( 30, expRequestObjectCache::DEFAULT_MAX_AGE );
    }
}
