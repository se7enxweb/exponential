<?php
/**
 * The writer of the GraphQL mutations assignSection, setObjectStates and restoreContent on SQLite: a database file of its own with
 * the kernel schema and the clean data, the administrator and the anonymous user of the clean data, a state group made
 * for the test. No installation and no GraphQL library needed.
 *
 *     php vendor/bin/phpunit --filter expGraphQLWriterSectionsStatesSqliteTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLWriterSectionsStatesSqliteTest extends TestCase
{
    /** @var eZSQLite3DB|null */
    private $db;

    /** @var string|null */
    private $dir;

    /** @var array|null */
    private $saved;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $root = dirname( __DIR__, 5 );
        $this->dir = $root . '/var/tmp/graphql-writer-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0775, true );
        $handler = set_exception_handler( null );
        restore_exception_handler();
        // nothing here may ask the installation's database: a run without one (the DB-less suite) has none
        $this->saved = array( 'db' => array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null, 'handler' => $handler );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->dir . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        // the search index update of a section change reads the siteaccess, which a test run has none of
        $this->saved['access'] = array_key_exists( 'eZCurrentAccess', $GLOBALS ) ? array( $GLOBALS['eZCurrentAccess'] ) : null;
        if ( $this->saved['access'] === null )
            $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        // the kernel's operations (content/publish of a restore) are read from the kernel's modules
        $this->saved['modules'] = eZModule::globalPathList();
        eZModule::setGlobalPathList( array( 'kernel' ) );
        $GLOBALS['eZDBGlobalInstance'] = $this->db;
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, $root . '/share/db_schema.dba', $messages ), 'the kernel schema' );
        $this->assertNotFalse( $this->db->insertFile( $root . '/kernel/sql/sqlite', 'cleandata.sql', false ), 'kernel/sql/sqlite/cleandata.sql loads' );
        eZContentLanguage::expireCache( false );
        eZContentObject::clearCache();
        eZRole::expireCache();
    }

    protected function tearDown(): void
    {
        if ( $this->saved !== null )
        {
            if ( $this->saved['access'] === null )
                unset( $GLOBALS['eZCurrentAccess'] );
            eZModule::setGlobalPathList( $this->saved['modules'] );
            if ( $this->saved['db'] === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                $GLOBALS['eZDBGlobalInstance'] = $this->saved['db'][0];
            for ( $i = 0; $i < 5; $i++ )
            {
                $now = set_exception_handler( null );
                restore_exception_handler();
                if ( $now === $this->saved['handler'] )
                    break;
                restore_exception_handler();
            }
        }
        eZContentObject::clearCache();
        eZContentLanguage::expireCache( false );
        if ( $this->db )
            $this->db->close();
        if ( $this->dir !== null && is_dir( $this->dir ) )
        {
            foreach ( array_diff( (array)scandir( $this->dir ), array( '.', '..' ) ) as $file )
                @unlink( $this->dir . '/' . $file );
            @rmdir( $this->dir );
        }
        parent::tearDown();
    }

    /**
     * @param int $userId 14: the administrator of the clean data; 10: the anonymous user
     * @return expGraphQLWriter
     */
    private function writer( $userId )
    {
        $user = eZUser::fetch( (int)$userId );
        $this->assertInstanceOf( 'eZUser', $user );
        eZUser::setCurrentlyLoggedInUser( $user, (int)$userId, eZUser::NO_SESSION_REGENERATE );
        // an object keeps what the user before it may do: fetched again for this one
        eZContentObject::clearCache();
        $catalogue = expGraphQLClassCatalogue::filtered( expGraphQLClassCatalogue::fromDatabase()->classes(), array() );
        return new expGraphQLWriter( new expGraphQLRepository( $catalogue, array() ), $catalogue, $user );
    }

    /** @return int the node of a folder of the clean data below the root, and its object */
    private function folderNode()
    {
        $row = $this->db->arrayQuery( "SELECT t.node_id, t.contentobject_id FROM ezcontentobject_tree t, ezcontentobject o, ezcontentclass c
                                       WHERE t.contentobject_id = o.id AND o.contentclass_id = c.id AND c.identifier = 'folder' AND c.version = 0
                                         AND t.node_id = t.main_node_id AND t.depth >= 2 ORDER BY t.node_id", array( 'limit' => 1 ) );
        $this->assertNotEmpty( $row, 'the clean data has a folder below the root' );
        return array( (int)$row[0]['node_id'], (int)$row[0]['contentobject_id'] );
    }

    private function sectionOf( $objectId )
    {
        $rows = $this->db->arrayQuery( 'SELECT section_id FROM ezcontentobject WHERE id = ' . (int)$objectId );
        return (int)$rows[0]['section_id'];
    }

    public function testAnAdministratorAssignsASectionAndTheAnonymousUserMayNot()
    {
        list( $nodeId, $objectId ) = $this->folderNode();
        $before = $this->sectionOf( $objectId );
        $target = $before === 3 ? 1 : 3;
        $this->assertInstanceOf( 'eZSection', eZSection::fetch( $target ), 'the clean data has the section' );

        try
        {
            $this->writer( 10 )->assignSection( $nodeId, $target, 'object' );
            $this->fail( 'the anonymous user may not assign a section' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertContains( $e->errorCode(), array( expGraphQLError::FORBIDDEN, expGraphQLError::NOT_FOUND ) );
        }
        $this->assertSame( $before, $this->sectionOf( $objectId ), 'nothing changed' );

        $answer = $this->writer( 14 )->assignSection( $nodeId, $target, 'object' );
        $this->assertSame( expGraphQLWriter::DONE, $answer['status'] );
        $this->assertSame( $objectId, $answer['contentId'] );
        eZContentObject::clearCache();
        $this->assertSame( $target, $this->sectionOf( $objectId ) );

        foreach ( array( array( 999999, 'object', expGraphQLError::BAD_USER_INPUT ), array( $target, 'everything', expGraphQLError::BAD_USER_INPUT ) ) as $case )
        {
            try
            {
                $this->writer( 14 )->assignSection( $nodeId, $case[0], $case[1] );
                $this->fail( 'refused: section ' . $case[0] . ', scope ' . $case[1] );
            }
            catch ( expGraphQLError $e )
            {
                $this->assertSame( $case[2], $e->errorCode() );
            }
        }
    }

    public function testObjectStatesAreSetByGroupAndStateIdentifier()
    {
        $language = null;
        foreach ( (array)eZContentLanguage::fetchList( true ) as $l )
        {
            $language = $l;
            break;
        }
        $locale = (string)$language->attribute( 'locale' );
        $group = new eZContentObjectStateGroup();
        $group->setAttribute( 'identifier', 'review' );
        $translation = $group->translationByLocale( $locale );
        $group->setAttribute( 'default_language_id', (int)$translation->realLanguageID() );
        $translation->setAttribute( 'name', 'Review' );
        $translation->setAttribute( 'description', 'Where content is in its review' );
        $group->store();
        foreach ( array( 'draft', 'approved' ) as $identifier )
        {
            $group = eZContentObjectStateGroup::fetchByIdentifier( 'review' );
            $state = $group->newState( $identifier );
            $t = $state->translationByLocale( $locale );
            $state->setAttribute( 'default_language_id', (int)$t->realLanguageID() );
            $t->setAttribute( 'name', ucfirst( $identifier ) );
            $t->setAttribute( 'description', ucfirst( $identifier ) );
            $state->store();
        }
        eZContentObjectState::cleanDefaultsCache();
        $approved = eZContentObjectStateGroup::fetchByIdentifier( 'review' )->stateByIdentifier( 'approved' );
        $this->assertInstanceOf( 'eZContentObjectState', $approved );

        list( , $objectId ) = $this->folderNode();
        try
        {
            $this->writer( 10 )->setObjectStates( $objectId, array( 'review/approved' ) );
            $this->fail( 'the anonymous user may not set a state' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertContains( $e->errorCode(), array( expGraphQLError::FORBIDDEN, expGraphQLError::NOT_FOUND ) );
        }

        $answer = $this->writer( 14 )->setObjectStates( $objectId, array( 'review/approved' ) );
        $this->assertSame( expGraphQLWriter::DONE, $answer['status'] );
        eZContentObject::clearCache();
        $states = (array)eZContentObject::fetch( $objectId )->attribute( 'state_id_array' );
        $this->assertContains( (int)$approved->attribute( 'id' ), array_map( 'intval', $states ) );

        foreach ( array( array( 'review/nonsense' ), array( 'approved' ), array( 'ez_lock/locked' ), array( 'ibexa_lock/locked' ) ) as $states )
        {
            // the lock group has one of its two names
            if ( $states === array( 'ibexa_lock/locked' ) )
                $this->assertNotFalse( $this->db->query( "UPDATE ezcobj_state_group SET identifier = 'ibexa_lock' WHERE identifier = 'ez_lock'" ) );
            try
            {
                $this->writer( 14 )->setObjectStates( $objectId, $states );
                $this->fail( 'refused: ' . implode( ',', $states ) );
            }
            catch ( expGraphQLError $e )
            {
                $this->assertSame( expGraphQLError::BAD_USER_INPUT, $e->errorCode(), 'unknown, not group/state, or a kernel group' );
            }
        }
    }

    public function testContentIsRestoredFromTheTrash()
    {
        list( $nodeId, $objectId ) = $this->folderNode();
        $parentRows = $this->db->arrayQuery( 'SELECT parent_node_id FROM ezcontentobject_tree WHERE node_id = ' . (int)$nodeId );
        $parentId = (int)$parentRows[0]['parent_node_id'];
        $this->writer( 14 );
        eZContentObjectTreeNode::removeSubtrees( array( $nodeId ), true );
        eZContentObject::clearCache();
        $this->assertSame( eZContentObject::STATUS_ARCHIVED, (int)eZContentObject::fetch( $objectId )->attribute( 'status' ), 'in the trash' );

        try
        {
            $this->writer( 10 )->restore( $objectId );
            $this->fail( 'the anonymous user may not restore' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertSame( expGraphQLError::FORBIDDEN, $e->errorCode() );
        }

        $answer = $this->writer( 14 )->restore( $objectId );
        $this->assertSame( expGraphQLWriter::PUBLISHED, $answer['status'] );
        eZContentObject::clearCache();
        $object = eZContentObject::fetch( $objectId );
        $this->assertSame( eZContentObject::STATUS_PUBLISHED, (int)$object->attribute( 'status' ) );
        $main = eZContentObjectTreeNode::fetch( (int)$object->attribute( 'main_node_id' ) );
        $this->assertSame( $parentId, (int)$main->attribute( 'parent_node_id' ), 'back below its original parent' );
        $this->assertNull( eZContentObjectTrashNode::fetchByContentObjectID( $objectId ), 'out of the trash' );

        try
        {
            $this->writer( 14 )->restore( $objectId );
            $this->fail( 'what is not in the trash is not restored' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertSame( expGraphQLError::NOT_FOUND, $e->errorCode() );
        }
    }

    /**
     * The events of the journal a removal writes, with a journal of the test's own.
     *
     * @param callable $remove
     * @return array[] the records written
     */
    private function journalOf( callable $remove )
    {
        expGraphQLEventListener::reset();
        expGraphQLEventListener::$forceActive = true;
        expGraphQLEventListener::$journal = new expGraphQLEvents( $this->dir . '/events' );
        try
        {
            $remove();
            expGraphQLEventListener::flush();
        }
        finally
        {
            expGraphQLEventListener::$forceActive = null;
            expGraphQLEventListener::$journal = null;
            expGraphQLEventListener::reset();
        }
        $records = array();
        foreach ( (array)glob( $this->dir . '/events/*.jsonl' ) as $file )
        {
            foreach ( file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line )
                $records[] = json_decode( $line, true );
        }
        foreach ( (array)glob( $this->dir . '/events/*' ) as $file )
            @unlink( $file );
        @rmdir( $this->dir . '/events' );
        return $records;
    }

    /**
     * A trash or delete event names the locations the object had and their parents: they are gone when the event is
     * noted, and a receiver purges the parent's lists by them.
     */
    public function testTrashAndDeleteEventsNameTheLocationsTheObjectHad()
    {
        list( $nodeId, $objectId ) = $this->folderNode();
        $rows = $this->db->arrayQuery( 'SELECT parent_node_id, path_string FROM ezcontentobject_tree WHERE node_id = ' . (int)$nodeId );
        $parentId = (int)$rows[0]['parent_node_id'];
        $this->writer( 14 );

        $records = $this->journalOf( function () use ( $nodeId ) { eZContentObjectTreeNode::removeSubtrees( array( $nodeId ), true ); } );
        $trash = array_values( array_filter( $records, function ( $r ) use ( $objectId ) { return $r['event'] === 'trash' && (int)$r['objectId'] === $objectId; } ) );
        $this->assertCount( 1, $trash, 'one trash event: ' . json_encode( $records ) );
        $this->assertSame( array( $nodeId ), $trash[0]['nodeIds'], 'the location it had' );
        $this->assertSame( array( $parentId ), $trash[0]['parentNodeIds'], 'the parent of that location' );
        $this->assertSame( array( (string)$rows[0]['path_string'] ), $trash[0]['pathStrings'] );
        $this->assertSame( $nodeId, (int)$trash[0]['mainNodeId'] );

        // purged from the trash later, in another request: the trash node still knows where it was
        eZContentObject::clearCache();
        $records = $this->journalOf( function () use ( $objectId ) { eZContentObject::fetch( $objectId )->purge(); } );
        $delete = array_values( array_filter( $records, function ( $r ) use ( $objectId ) { return $r['event'] === 'delete' && (int)$r['objectId'] === $objectId; } ) );
        $this->assertCount( 1, $delete, 'one delete event: ' . json_encode( $records ) );
        $this->assertSame( array( $nodeId ), $delete[0]['nodeIds'] );
        $this->assertSame( array( $parentId ), $delete[0]['parentNodeIds'] );
    }

    public function testADeleteWithoutTheTrashNamesTheLocationsTheObjectHad()
    {
        list( $nodeId, $objectId ) = $this->folderNode();
        $rows = $this->db->arrayQuery( 'SELECT parent_node_id FROM ezcontentobject_tree WHERE node_id = ' . (int)$nodeId );
        $this->writer( 14 );
        $records = $this->journalOf( function () use ( $nodeId ) { eZContentObjectTreeNode::removeSubtrees( array( $nodeId ), false ); } );
        $delete = array_values( array_filter( $records, function ( $r ) use ( $objectId ) { return $r['event'] === 'delete' && (int)$r['objectId'] === $objectId; } ) );
        $this->assertCount( 1, $delete, 'one delete event: ' . json_encode( $records ) );
        $this->assertSame( array( $nodeId ), $delete[0]['nodeIds'] );
        $this->assertSame( array( (int)$rows[0]['parent_node_id'] ), $delete[0]['parentNodeIds'] );
    }
}
