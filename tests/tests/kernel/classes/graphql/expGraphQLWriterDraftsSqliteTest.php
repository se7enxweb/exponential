<?php
/**
 * The writer of the GraphQL mutations updateDraft, discardDraft and publishDraft with expectedVersion (and the number
 * Content.currentVersion answers) on SQLite: a database file of its own with the kernel schema and the clean data, the
 * administrator and the anonymous user of the clean data. No installation and no GraphQL library needed.
 *
 *     php vendor/bin/phpunit --filter expGraphQLWriterDraftsSqliteTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLWriterDraftsSqliteTest extends TestCase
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
        // what the test published is noted for the end of the process, when its database is gone: the kernel would open
        // the default connection of settings/site.ini to complete the notes
        expGraphQLEventListener::reset();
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

    /**
     * @param int $objectId
     * @return int[] version number => status
     */
    private function versions( $objectId )
    {
        $versions = array();
        foreach ( $this->db->arrayQuery( 'SELECT version, status FROM ezcontentobject_version WHERE contentobject_id = ' . (int)$objectId . ' ORDER BY version' ) as $row )
            $versions[(int)$row['version']] = (int)$row['status'];
        return $versions;
    }

    /**
     * @param int $objectId
     * @param int $version
     * @return string the name field of a version, as stored
     */
    private function nameIn( $objectId, $version )
    {
        $rows = $this->db->arrayQuery( "SELECT data_text FROM ezcontentobject_attribute a, ezcontentclass_attribute c
                                        WHERE a.contentclassattribute_id = c.id AND c.identifier = 'name' AND c.version = 0
                                          AND a.contentobject_id = " . (int)$objectId . ' AND a.version = ' . (int)$version );
        return $rows ? (string)$rows[0]['data_text'] : '';
    }

    private static function nameField( $value )
    {
        return array( array( 'identifier' => 'name', 'value' => $value ) );
    }

    public function testSavesGoIntoOneDraft()
    {
        list( , $objectId ) = $this->folderNode();
        $draft = $this->writer( 14 )->update( array( 'id' => $objectId, 'fields' => self::nameField( 'First save' ), 'publish' => false ) );
        $this->assertSame( expGraphQLWriter::DRAFT, $draft['status'] );
        $version = $draft['version'];
        $count = count( $this->versions( $objectId ) );

        $answer = $this->writer( 14 )->saveDraft( array( 'id' => $objectId, 'version' => $version, 'fields' => self::nameField( 'Second save' ) ) );
        $this->assertSame( array( expGraphQLWriter::DRAFT, $version ), array( $answer['status'], $answer['version'] ) );
        $this->assertSame( $count, count( $this->versions( $objectId ) ), 'no new version' );
        $this->assertSame( 'Second save', $this->nameIn( $objectId, $version ) );
        $this->assertSame( 'Second save', $answer['content']->name(), 'the answer reads the draft' );

        foreach ( array( array( 10, $version, array( expGraphQLError::NOT_FOUND, expGraphQLError::FORBIDDEN ) ),
                         array( 14, 1, array( expGraphQLError::BAD_USER_INPUT ) ),
                         array( 14, 999, array( expGraphQLError::NOT_FOUND ) ) ) as $case )
        {
            try
            {
                $this->writer( $case[0] )->saveDraft( array( 'id' => $objectId, 'version' => $case[1], 'fields' => self::nameField( 'No' ) ) );
                $this->fail( 'refused: user ' . $case[0] . ', version ' . $case[1] );
            }
            catch ( expGraphQLError $e )
            {
                $this->assertContains( $e->errorCode(), $case[2], 'user ' . $case[0] . ', version ' . $case[1] );
            }
        }
        $this->assertSame( 'Second save', $this->nameIn( $objectId, $version ), 'nothing refused was written' );
        try
        {
            $this->writer( 14 )->saveDraft( array( 'id' => $objectId, 'version' => $version, 'fields' => self::nameField( 'x' ), 'language' => 'nor-NO' ) );
            $this->fail( 'a language the draft has no translation in' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertSame( expGraphQLError::BAD_USER_INPUT, $e->errorCode() );
        }

        $published = $this->writer( 14 )->publishDraft( $objectId, $version );
        $this->assertSame( expGraphQLWriter::PUBLISHED, $published['status'] );
        $this->assertSame( $version, $published['content']->currentVersion(), 'Content.currentVersion is the version published now' );
    }

    public function testAPublishOverAnotherOneIsAConflict()
    {
        list( , $objectId ) = $this->folderNode();
        $current = (int)eZContentObject::fetch( $objectId )->attribute( 'current_version' );
        $mine = $this->writer( 14 )->update( array( 'id' => $objectId, 'fields' => self::nameField( 'Mine' ), 'publish' => false ) );
        $theirs = $this->writer( 14 )->update( array( 'id' => $objectId, 'fields' => self::nameField( 'Theirs' ), 'publish' => false ) );
        $answer = $this->writer( 14 )->publishDraft( $objectId, $theirs['version'], $current );
        $this->assertSame( expGraphQLWriter::PUBLISHED, $answer['status'], 'the version published is the one expected' );
        try
        {
            $this->writer( 14 )->publishDraft( $objectId, $mine['version'], $current );
            $this->fail( 'another version was published in between' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertSame( expGraphQLError::CONFLICT, $e->errorCode() );
        }
        $versions = $this->versions( $objectId );
        $this->assertSame( eZContentObjectVersion::STATUS_DRAFT, $versions[$mine['version']], 'nothing was published' );
        eZContentObject::clearCache();
        $this->assertSame( $theirs['version'], (int)eZContentObject::fetch( $objectId )->attribute( 'current_version' ) );
        $answer = $this->writer( 14 )->publishDraft( $objectId, $mine['version'], $theirs['version'] );
        $this->assertSame( expGraphQLWriter::PUBLISHED, $answer['status'], 'with the version published now it goes' );
    }

    public function testADraftIsDiscarded()
    {
        list( , $objectId ) = $this->folderNode();
        $draft = $this->writer( 14 )->update( array( 'id' => $objectId, 'fields' => self::nameField( 'Left behind' ), 'publish' => false ) );
        try
        {
            $this->writer( 10 )->discardDraft( $objectId, $draft['version'] );
            $this->fail( 'the anonymous user may not discard it' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertContains( $e->errorCode(), array( expGraphQLError::NOT_FOUND, expGraphQLError::FORBIDDEN ) );
        }
        $this->assertArrayHasKey( $draft['version'], $this->versions( $objectId ) );

        $answer = $this->writer( 14 )->discardDraft( $objectId, $draft['version'] );
        $this->assertSame( array( expGraphQLWriter::DELETED, $objectId, $draft['version'] ), array( $answer['status'], $answer['contentId'], $answer['version'] ) );
        $this->assertArrayNotHasKey( $draft['version'], $this->versions( $objectId ), 'the version is gone' );
        $this->assertNotNull( eZContentObject::fetch( $objectId ), 'the content stays' );

        $current = (int)eZContentObject::fetch( $objectId )->attribute( 'current_version' );
        try
        {
            $this->writer( 14 )->discardDraft( $objectId, $current );
            $this->fail( 'the published version is no draft' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertSame( expGraphQLError::BAD_USER_INPUT, $e->errorCode() );
        }
    }
}

?>
