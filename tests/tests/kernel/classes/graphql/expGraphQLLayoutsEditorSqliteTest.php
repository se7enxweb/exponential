<?php
/**
 * The layout editor of the GraphQL API (expGraphQLLayoutsSource) with Exponential Layouts on SQLite: a database file of
 * its own with the kernel schema and the tables of explayouts. A block keeps its uuid when the draft is made and when
 * it is published (new ids each time), a copied layout gets new uuids, a block is found in the draft by its uuid or by
 * the id of the published block, a block of a linked zone belongs to the shared layout, a block changed in the draft
 * goes live with the publish, a draft is discarded, the end of a zone's link chain is named, and the uuids of blocks
 * stored before them are backfilled with the draft matched to the published layout. Code deployed before the
 * database update (no column uuid) reads and writes layouts without uuids, and nothing fails.
 *
 * Needs explayouts 1.4.58 and explayouts_core 1.0.16 (the uuid column): the installation's, or the folder of
 * EXP_TEST_EXPLAYOUTS_PATH holding both, else the test is skipped.
 *
 *     EXP_TEST_EXPLAYOUTS_PATH=/path/to/extensions php vendor/bin/phpunit --filter expGraphQLLayoutsEditorSqliteTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLLayoutsEditorSqliteTest extends TestCase
{
    /** @var eZSQLite3DB|null */
    private $db;

    /** @var string|null */
    private $dir;

    /** @var array|null */
    private $saved;

    /** @var expGraphQLLayoutsSource */
    private $source;

    /**
     * Makes the classes of explayouts and explayouts_core loadable.
     *
     * @return string|null the folder holding both, or null: not there, or without the uuid column
     */
    private static function layouts()
    {
        if ( class_exists( 'expLayoutsLayout' ) && class_exists( 'expLayoutsCoreLayoutService' ) )
            $base = dirname( ( new ReflectionClass( 'expLayoutsLayout' ) )->getFileName(), 3 );
        else
        {
            $base = null;
            foreach ( array( (string)getenv( 'EXP_TEST_EXPLAYOUTS_PATH' ), dirname( __DIR__, 5 ) . '/extension' ) as $candidate )
            {
                if ( $candidate !== '' && is_file( "$candidate/explayouts/classes/explayoutslayout.php" ) && is_dir( "$candidate/explayouts_core/classes" ) )
                {
                    $base = $candidate;
                    break;
                }
            }
            if ( $base === null )
                return null;
            $dirs = array( "$base/explayouts/classes", "$base/explayouts_core/classes" );
            spl_autoload_register( function ( $class ) use ( $dirs ) {
                if ( strncasecmp( $class, 'expLayouts', 10 ) !== 0 )
                    return;
                foreach ( $dirs as $dir )
                {
                    if ( is_file( "$dir/" . strtolower( $class ) . '.php' ) )
                    {
                        require_once "$dir/" . strtolower( $class ) . '.php';
                        return;
                    }
                }
            } );
        }
        if ( !is_file( "$base/explayouts/share/db_schema.dba" ) || !method_exists( 'expLayoutsBlock', 'fetchByUuid' ) )
            return null;
        return $base;
    }

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $base = self::layouts();
        if ( $base === null )
            $this->markTestSkipped( 'Exponential Layouts with block uuids (explayouts 1.4.58, explayouts_core 1.0.16) is not here; set EXP_TEST_EXPLAYOUTS_PATH' );
        $root = dirname( __DIR__, 5 );
        $this->dir = $root . '/var/tmp/graphql-layouts-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0775, true );
        $handler = set_exception_handler( null );
        restore_exception_handler();
        $this->saved = array( 'db' => array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null, 'handler' => $handler );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->dir . '/layouts.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $GLOBALS['eZDBGlobalInstance'] = $this->db;
        $this->base = $base;
        $this->install( true );
        $this->source = new expGraphQLLayoutsSource();
        expGraphQLLayoutsExtension::resetPublished();
    }

    /** @var string the folder of explayouts and explayouts_core */
    private $base;

    /**
     * Makes the tables of the kernel and of explayouts in the database of the test. A publish of explayouts 1.6 reads
     * ezsite_data and writes ezpending_actions.
     *
     * @param bool $uuid with the column uuid of explayouts_block (false: as before the database update 1.4.57 to 1.4.58,
     *                   so without the table and the columns of 1.6 too)
     */
    private function install( $uuid )
    {
        $schema = expKernelTableSchema::read( $this->base . '/explayouts/share/db_schema.dba' );
        $messages = array();
        if ( $uuid )
            $this->assertTrue( expKernelTableSchema::install( array(), $this->db, dirname( __DIR__, 5 ) . '/share/db_schema.dba', $messages ),
                               'the kernel schema: ' . implode( '; ', $messages ) );
        else
        {
            foreach ( array_keys( $schema ) as $table )
                $this->db->query( "DROP TABLE IF EXISTS $table" );
            unset( $schema['explayouts_block']['fields']['uuid'], $schema['explayouts_block']['indexes']['idx_block_uuid'] );
            unset( $schema['explayouts_layout_version'], $schema['explayouts_layout']['fields']['description'] );
            foreach ( array( 'config', 'always_available', 'translatable' ) as $column )
                unset( $schema['explayouts_block']['fields'][$column] );
            foreach ( array( 'view_type', 'config' ) as $column )
                unset( $schema['explayouts_collection_item']['fields'][$column] );
        }
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, $schema, $messages ), 'the tables of explayouts: ' . implode( '; ', $messages ) );
        self::forgetSchema();
        $this->assertSame( $uuid, expLayoutsBlock::hasUuidColumn() );
    }

    /** Forgets what the classes of explayouts know about the database: the next test, or the next suite, has another one. */
    private static function forgetSchema()
    {
        foreach ( array( 'expLayoutsBlock' => 'resetUuidColumn', 'expLayoutsHistory' => 'forgetAvailable', 'expLayoutsServerSync' => 'reset' ) as $class => $method )
        {
            if ( class_exists( $class ) && method_exists( $class, $method ) )
                $class::$method();
        }
    }

    protected function tearDown(): void
    {
        if ( $this->saved !== null )
        {
            if ( $this->saved['db'] === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                $GLOBALS['eZDBGlobalInstance'] = $this->saved['db'][0];
            self::forgetSchema();
            // the kernel's code sets an exception handler of its own; the one before the test comes back
            for ( $i = 0; $i < 5; $i++ )
            {
                $now = set_exception_handler( null );
                restore_exception_handler();
                if ( $now === $this->saved['handler'] )
                    break;
                restore_exception_handler();
            }
        }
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
     * @param string $identifier
     * @param bool $shared
     * @return expLayoutsLayout a published layout
     */
    private static function layout( $identifier, $shared = false )
    {
        $layout = expLayoutsLayout::create( $identifier, ucfirst( $identifier ), 'layout_1' );
        $layout->setAttribute( 'status', 2 );
        $layout->setAttribute( 'shared', $shared ? 1 : 0 );
        $layout->store();
        return $layout;
    }

    /**
     * @param expLayoutsLayout $layout
     * @param string $identifier
     * @param array|null $link array( layout id, zone identifier )
     * @return expLayoutsZone
     */
    private static function zone( $layout, $identifier, $link = null )
    {
        $zone = expLayoutsZone::create( (int)$layout->attribute( 'id' ), $identifier, 2 );
        if ( $link !== null )
        {
            $zone->setAttribute( 'linked_layout_id', $link[0] );
            $zone->setAttribute( 'linked_zone_identifier', $link[1] );
        }
        $zone->store();
        return $zone;
    }

    /**
     * @param expLayoutsZone $zone
     * @param string $definition
     * @param int $position
     * @param int $parentId
     * @param string $placeholder
     * @return expLayoutsBlock a published block
     */
    private static function block( $zone, $definition, $position, $parentId = 0, $placeholder = '' )
    {
        $block = expLayoutsBlock::create( (int)$zone->attribute( 'id' ), (int)$zone->attribute( 'layout_id' ), $definition, ucfirst( $definition ) );
        $block->setAttribute( 'status', 2 );
        $block->setAttribute( 'position', $position );
        $block->setAttribute( 'view_type', $definition );
        $block->setAttribute( 'parent_id', $parentId );
        $block->setAttribute( 'placeholder', $placeholder );
        $block->store();
        return $block;
    }

    /**
     * @param array $layout of the source
     * @return array uuid => block of the source: every block of a layout, its containers' children included
     */
    private function blocksOf( array $layout )
    {
        $blocks = array();
        $walk = function ( array $list ) use ( &$walk, &$blocks ) {
            foreach ( $list as $block )
            {
                $blocks[$block['uuid']] = $block;
                $walk( $this->source->children( $block['id'], $block['status'] ) );
            }
        };
        foreach ( $this->source->zones( $layout['id'], $layout['status'] ) as $zone )
        {
            if ( $zone['sourceLayoutId'] === $layout['id'] )
                $walk( $this->source->blocks( $zone['sourceZoneId'], $zone['sourceStatus'] ) );
        }
        return $blocks;
    }

    /** @return array the fixture: shared, home, title, column, html, menu */
    private function fixture()
    {
        $shared = self::layout( 'header_footer', true );
        $menu = self::block( self::zone( $shared, 'header' ), 'menu', 0 );
        $home = self::layout( 'home' );
        self::zone( $home, 'header', array( (int)$shared->attribute( 'id' ), 'header' ) );
        $main = self::zone( $home, 'main' );
        $title = self::block( $main, 'title', 0 );
        expLayoutsBlockParameter::set( (int)$title->attribute( 'id' ), 'title', 'Old' );
        expLayoutsBlockParameter::set( (int)$title->attribute( 'id' ), 'tag', 'h2' );
        $column = self::block( $main, 'column', 1 );
        $html = self::block( $main, 'html', 0, (int)$column->attribute( 'id' ), 'main' );
        return compact( 'shared', 'menu', 'home', 'title', 'column', 'html' );
    }

    public function testBlocksKeepTheirUuidsThroughDraftAndPublish()
    {
        $f = $this->fixture();
        $homeId = (int)$f['home']->attribute( 'id' );
        $published = $this->blocksOf( $this->source->layoutById( $homeId ) );
        $this->assertCount( 3, $published );
        foreach ( array_keys( $published ) as $uuid )
            $this->assertMatchesRegularExpression( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid, 'a UUID, version 4' );

        $zones = $this->source->zones( $homeId );
        $this->assertSame( array( 'header', (int)$f['shared']->attribute( 'id' ), 'header' ), array( $zones[0]['identifier'], $zones[0]['sourceLayoutId'], $zones[0]['sourceZone'] ),
                           'a linked zone: the end of its link chain' );
        $this->assertSame( array( $homeId, 'main' ), array( $zones[1]['sourceLayoutId'], $zones[1]['sourceZone'] ), 'a zone of its own: itself' );

        $made = $this->source->createDraft( null, 'home' );
        $this->assertTrue( $made['created'] );
        $draft = $made['layout'];
        $this->assertSame( array( 1, $homeId ), array( $draft['status'], $draft['publishedId'] ) );
        $this->assertNotSame( $homeId, $draft['id'], 'a draft is a row of its own' );
        $this->assertSame( $draft['id'], $this->source->createDraft( $homeId )['layout']['id'], 'the draft there is' );
        $this->assertFalse( $this->source->createDraft( $homeId )['created'] );
        $inDraft = $this->blocksOf( $draft );
        $this->assertSame( array_keys( $published ), array_keys( $inDraft ), 'the draft keeps the uuids' );
        $titleUuid = (string)$f['title']->attribute( 'uuid' );
        $this->assertNotSame( $published[$titleUuid]['id'], $inDraft[$titleUuid]['id'], 'under new ids' );

        // found by its uuid, or by the id of the published block
        $byUuid = $this->source->draftBlock( $draft, null, $titleUuid );
        $byId = $this->source->draftBlock( $draft, (int)$f['title']->attribute( 'id' ), null );
        $this->assertSame( array( 'own', $inDraft[$titleUuid]['id'] ), array( $byUuid['owner'], $byUuid['block']['id'] ) );
        $this->assertSame( $byUuid, $byId );
        $this->assertSame( 'linked', $this->source->draftBlock( $draft, (int)$f['menu']->attribute( 'id' ), null )['owner'], 'a block of the shared layout' );
        $this->assertNull( $this->source->draftBlock( $draft, null, 'no-such-uuid' ) );

        $this->source->updateBlock( $byUuid['block']['id'], array( 'viewType' => 'title_large', 'name' => 'Heading', 'parameters' => array( 'title' => 'New', 'tag' => null ) ) );
        $this->assertSame( array( 'title' => 'New' ), $this->source->parametersOf( array( $byUuid['block']['id'] ) )[$byUuid['block']['id']] );
        $this->assertSame( array( 'title' => 'Old', 'tag' => 'h2' ), $this->source->parametersOf( array( (int)$f['title']->attribute( 'id' ) ) )[(int)$f['title']->attribute( 'id' )],
                           'the published block is as it was' );

        $after = $this->source->publishDraft( $draft['id'] );
        $this->assertSame( $homeId, $after['id'], 'the published row stays' );
        $this->assertNull( $this->source->draft( $homeId ), 'the draft is gone' );
        $live = $this->blocksOf( $after );
        $this->assertSame( array_keys( $published ), array_keys( $live ), 'the publish keeps the uuids' );
        $this->assertSame( array( 'title_large', 'Heading' ), array( $live[$titleUuid]['viewType'], $live[$titleUuid]['name'] ) );
        $this->assertSame( array( 'title' => 'New' ), $this->source->parametersOf( array( $live[$titleUuid]['id'] ) )[$live[$titleUuid]['id']] );
        $this->assertNotSame( $published[$titleUuid]['id'], $live[$titleUuid]['id'] );
    }

    public function testADraftIsDiscardedAndACopyHasUuidsOfItsOwn()
    {
        $f = $this->fixture();
        $homeId = (int)$f['home']->attribute( 'id' );
        $this->assertNull( $this->source->discardDraft( $homeId ), 'no draft, nothing to discard' );
        $draft = $this->source->createDraft( $homeId )['layout'];
        $published = $this->source->discardDraft( $draft['id'] );
        $this->assertSame( $homeId, $published['id'] );
        $this->assertNull( $this->source->draft( $homeId ) );
        $this->assertNull( expLayoutsLayout::fetch( $draft['id'] ), 'its row is removed' );

        $copy = ( new expLayoutsCoreLayoutService() )->copy( $homeId );
        $this->assertInstanceOf( 'expLayoutsLayout', $copy );
        $mine = array_keys( $this->blocksOf( $this->source->layoutById( $homeId ) ) );
        $theirs = array_keys( $this->blocksOf( array( 'id' => (int)$copy->attribute( 'id' ), 'status' => (int)$copy->attribute( 'status' ) ) ) );
        $this->assertCount( 3, $theirs );
        $this->assertSame( array(), array_intersect( $mine, $theirs ), 'a copy is a layout of its own' );
    }

    public function testCodeDeployedBeforeTheDatabaseUpdateKeepsWorking()
    {
        $this->install( false );
        $f = $this->fixture();
        $homeId = (int)$f['home']->attribute( 'id' );
        $this->assertFalse( $f['title']->hasAttribute( 'uuid' ), 'no column, no attribute' );
        if ( method_exists( 'expLayoutsBlock', 'hasExtraColumns' ) )
            $this->assertFalse( expLayoutsBlock::hasExtraColumns(), 'nor the columns of explayouts 1.6' );
        if ( class_exists( 'expLayoutsHistory' ) )
            $this->assertFalse( expLayoutsHistory::isAvailable(), 'nor its table for old versions' );
        $published = $this->source->layoutById( $homeId );
        $this->assertSame( 'home', $published['identifier'] );
        $draft = $this->source->createDraft( $homeId )['layout'];
        $blocks = $this->source->blocks( $this->source->zones( $draft['id'], 1 )[1]['sourceZoneId'], 1 );
        $this->assertSame( array( '', '' ), array_column( $blocks, 'uuid' ), 'the blocks of the draft have no uuid' );
        $this->assertNull( $this->source->draftBlock( $draft, null, 'any' ), 'nothing is found by a uuid' );
        $found = $this->source->draftBlock( $draft, $blocks[0]['id'], null );
        $this->assertSame( 'own', $found['owner'], 'by its id it is' );
        $this->source->updateBlock( $blocks[0]['id'], array( 'name' => 'Still works' ) );
        $this->assertSame( $homeId, $this->source->publishDraft( $draft['id'] )['id'] );
        $this->assertSame( array( 'assigned' => 0, 'matched' => 0, 'missing' => true ), expLayoutsBlock::backfillUuids(), 'the backfill waits for the column' );
    }

    public function testTheUuidsOfOlderBlocksAreBackfilled()
    {
        $f = $this->fixture();
        $homeId = (int)$f['home']->attribute( 'id' );
        $draft = $this->source->createDraft( $homeId )['layout'];
        // the rows of an installation before the uuids
        $this->db->query( "UPDATE explayouts_block SET uuid = ''" );
        $counts = expLayoutsBlock::backfillUuids();
        $this->assertSame( array( 'assigned' => 4, 'matched' => 3 ), $counts, 'the published blocks and the menu get new ones, the draft takes theirs' );
        $this->assertSame( array_keys( $this->blocksOf( $this->source->layoutById( $homeId ) ) ), array_keys( $this->blocksOf( $draft ) ) );
        $this->assertSame( array( 'assigned' => 0, 'matched' => 0 ), expLayoutsBlock::backfillUuids(), 'a second run changes nothing' );
    }
}

?>
