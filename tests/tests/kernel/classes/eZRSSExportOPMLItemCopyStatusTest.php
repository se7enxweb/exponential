<?php
/**
 * An OPML export's outlines keep their nesting when they are copied between statuses.
 *
 * Publishing an OPML export copies its draft lines to new valid rows, and opening it for editing copies the valid
 * lines to new draft rows. Each copy gets a new id, so a line's parent_id must follow its parent onto the copy: kept
 * as it was, it pointed at a row of the other status, the folder was left empty and its feeds stood beside it at the
 * top of the document. Run on a SQLite database in memory with the table from share/db_schema.dba.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group opml
 */

require_once __DIR__ . '/datatable/expDataTableTestLoader.php';

#[\PHPUnit\Framework\Attributes\Group('opml')]
class eZRSSExportOPMLItemCopyStatusTest extends PHPUnit\Framework\TestCase
{
    const EXPORT = 7;

    /** @var array|null the database instance of before the test */
    private $savedGlobal = null;

    /** @var bool whether the global database was replaced */
    private $replacedGlobal = false;

    public static function setUpBeforeClass(): void
    {
        // the kernel installs its exception handler once per process: here, not inside a test
        eZExecution::registerShutdownHandler();
    }

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->savedGlobal = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        $this->replacedGlobal = true;
        $db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => ':memory:',
                                      'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                      'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                      'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                      'use_persistent_connection' => false, 'show_errors' => false ) );
        eZDB::setInstance( $db );
        expKernelTableSchema::reset();
        $schema = expKernelTableSchema::read( expDataTableTestLoader::root() . '/share/db_schema.dba' );
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array( 'ezrss_export_opml_item' ), $db, $schema, $messages ),
                           implode( '; ', $messages ) );
    }

    protected function tearDown(): void
    {
        if ( !$this->replacedGlobal )
            return;
        if ( $this->savedGlobal === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $this->savedGlobal[0];
        expKernelTableSchema::reset();
    }

    /** One line of the draft, as the edit page makes it */
    private static function line( $type, $text, $priority, $parentID = 0, $target = 0 )
    {
        $item = eZRSSExportOPMLItem::create( self::EXPORT, $target, $priority );
        $item->setAttribute( 'outline_type', $type );
        $item->setAttribute( 'outline_text', $text );
        $item->setAttribute( 'parent_id', $parentID );
        $item->setAttribute( 'status', eZRSSExport::STATUS_DRAFT );
        $item->store();
        return (int) $item->attribute( 'id' );
    }

    /** The tree of one status as text => children, top level first */
    private static function shape( $status )
    {
        $walk = function ( array $branch ) use ( &$walk )
        {
            $out = array();
            foreach ( $branch as $node )
                $out[$node['item']->attribute( 'outline_text' )] = $walk( $node['children'] );
            return $out;
        };
        return $walk( eZRSSExportOPMLItem::fetchTree( self::EXPORT, $status ) );
    }

    /** Every parent_id of a status names a row of that status and that export */
    private function assertNoParentOutsideItsStatus( $status )
    {
        foreach ( eZRSSExportOPMLItem::fetchList( self::EXPORT, $status ) as $item )
        {
            $parentID = (int) $item->attribute( 'parent_id' );
            if ( !$parentID )
                continue;
            $parent = eZRSSExportOPMLItem::fetch( $parentID, true, $status );
            $this->assertNotNull( $parent, 'line "' . $item->attribute( 'outline_text' ) . '" points at a row of another status' );
            $this->assertSame( self::EXPORT, (int) $parent->attribute( 'rssexport_id' ) );
            $this->assertSame( 'group', $parent->attribute( 'outline_type' ) );
        }
    }

    public function testAFolderKeepsItsFeedsThroughPublishEditAndRepublish()
    {
        // the feeds come before their folder in the document order, so a single pass could not know its new id
        $folder = self::line( 'group', 'Folder', 5 );
        self::line( 'rss', 'Feed A', 1, $folder, 101 );
        self::line( 'rss', 'Feed B', 2, $folder, 102 );
        self::line( 'rss', 'Top feed', 9, 0, 103 );

        $expected = array( 'Folder' => array( 'Feed A' => array(), 'Feed B' => array() ), 'Top feed' => array() );
        $this->assertSame( $expected, self::shape( eZRSSExport::STATUS_DRAFT ) );

        // publish: the draft becomes the valid document
        $map = eZRSSExportOPMLItem::copyStatus( self::EXPORT, eZRSSExport::STATUS_DRAFT, eZRSSExport::STATUS_VALID );
        $this->assertCount( 4, $map );
        $this->assertSame( $expected, self::shape( eZRSSExport::STATUS_VALID ), 'after the first publish' );
        $this->assertNoParentOutsideItsStatus( eZRSSExport::STATUS_VALID );

        // the published draft goes away, as the edit page does it
        eZRSSExportOPMLItem::removeByExport( self::EXPORT, eZRSSExport::STATUS_DRAFT );

        // edit again: the valid rows become a new draft
        eZRSSExportOPMLItem::copyStatus( self::EXPORT, eZRSSExport::STATUS_VALID, eZRSSExport::STATUS_DRAFT );
        $this->assertSame( $expected, self::shape( eZRSSExport::STATUS_DRAFT ), 'in the new draft' );
        $this->assertNoParentOutsideItsStatus( eZRSSExport::STATUS_DRAFT );
        // the published document is untouched by opening the edit
        $this->assertSame( $expected, self::shape( eZRSSExport::STATUS_VALID ) );

        // republish, this time with the old draft rows still there, as a publish leaves them
        eZRSSExportOPMLItem::copyStatus( self::EXPORT, eZRSSExport::STATUS_DRAFT, eZRSSExport::STATUS_VALID );
        $this->assertSame( $expected, self::shape( eZRSSExport::STATUS_VALID ), 'after the republish' );
        $this->assertNoParentOutsideItsStatus( eZRSSExport::STATUS_VALID );
        $this->assertSame( 4, eZRSSExportOPMLItem::fetchListCount( self::EXPORT, eZRSSExport::STATUS_VALID ) );

        // and a second edit still finds the folder with both its feeds
        eZRSSExportOPMLItem::copyStatus( self::EXPORT, eZRSSExport::STATUS_VALID, eZRSSExport::STATUS_DRAFT );
        $this->assertSame( $expected, self::shape( eZRSSExport::STATUS_DRAFT ), 'in the second draft' );
        $this->assertNoParentOutsideItsStatus( eZRSSExport::STATUS_DRAFT );
        $this->assertSame( 4, eZRSSExportOPMLItem::fetchListCount( self::EXPORT, eZRSSExport::STATUS_DRAFT ) );
    }

    public function testANestedFolderAndADanglingParentAreCopiedSoundly()
    {
        $outer = self::line( 'group', 'Outer', 1 );
        $inner = self::line( 'group', 'Inner', 2, $outer );
        self::line( 'rss', 'Deep feed', 3, $inner, 201 );
        // a folder removed earlier left this line pointing at nothing: it stays at the top, pointing at nothing still
        self::line( 'rss', 'Orphan', 4, 999999, 202 );

        eZRSSExportOPMLItem::copyStatus( self::EXPORT, eZRSSExport::STATUS_DRAFT, eZRSSExport::STATUS_VALID );
        $this->assertSame( array( 'Outer' => array( 'Inner' => array( 'Deep feed' => array() ) ), 'Orphan' => array() ),
                           self::shape( eZRSSExport::STATUS_VALID ) );
        $this->assertNoParentOutsideItsStatus( eZRSSExport::STATUS_VALID );
    }
}
