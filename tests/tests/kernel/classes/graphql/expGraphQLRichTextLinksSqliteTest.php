<?php
/**
 * The links of a rich text field (RichText.links) on SQLite: a database file of its own with the kernel schema and
 * the clean data. The description of the start page links to an external address (an entry of ezurl), to a node,
 * to an object and to a node of the media library; the administrator gets every address, the anonymous user no
 * address of what it may not read. No installation needed.
 *
 *     php vendor/bin/phpunit --filter expGraphQLRichTextLinksSqliteTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\TestCase;

/** The SQLite driver, counting the statements it runs (to show the cost of links does not grow with their number). */
class expGraphQLRichTextLinksCountingDB extends eZSQLite3DB
{
    /** @var string[] */
    public $statements = array();

    function query( $sql, $server = false )
    {
        $this->statements[] = (string)$sql;
        return parent::query( $sql, $server );
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->statements[] = (string)$sql;
        return parent::arrayQuery( $sql, $params, $server );
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLRichTextLinksSqliteTest extends TestCase
{
    /** The anonymous user and the administrator of the clean data. */
    const ANONYMOUS = 10;
    const ADMIN = 14;

    /** @var expGraphQLRichTextLinksCountingDB|null */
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
        $this->dir = $root . '/var/tmp/graphql-richtext-links-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0775, true );
        $handler = set_exception_handler( null );
        restore_exception_handler();
        // nothing here may ask the installation's database: a run without one (the DB-less suite) has none
        $this->saved = array( 'db' => array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null, 'handler' => $handler );
        $this->db = new expGraphQLRichTextLinksCountingDB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->dir . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->saved['access'] = array_key_exists( 'eZCurrentAccess', $GLOBALS ) ? array( $GLOBALS['eZCurrentAccess'] ) : null;
        if ( $this->saved['access'] === null )
            $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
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
        eZUser::setCurrentlyLoggedInUser( null, 0, eZUser::NO_SESSION_REGENERATE );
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
     * @param int $userId
     * @return expGraphQLContext a request of that user, its addresses starting with https://example.com
     */
    private function contextOf( $userId )
    {
        $user = eZUser::fetch( (int)$userId );
        $this->assertInstanceOf( 'eZUser', $user );
        eZUser::setCurrentlyLoggedInUser( $user, (int)$userId, eZUser::NO_SESSION_REGENERATE );
        // an object keeps what the user before it may do: fetched again for this one
        eZContentObject::clearCache();
        $catalogue = expGraphQLClassCatalogue::filtered( expGraphQLClassCatalogue::fromDatabase()->classes(), array() );
        return new expGraphQLContext( $user, expGraphQLContext::AUTH_TOKEN, new expGraphQLRepository( $catalogue, array() ), 'https://example.com' );
    }

    /** @return array( node id, object id, URL alias ) of the folder of the media library the anonymous user may not read */
    private function mediaNode()
    {
        $rows = $this->db->arrayQuery( "SELECT t.node_id, t.contentobject_id FROM ezcontentobject_tree t, ezcontentobject o
                                        WHERE t.contentobject_id = o.id AND o.section_id = 3 AND t.node_id = t.main_node_id ORDER BY t.depth, t.node_id",
                                       array( 'limit' => 1 ) );
        $this->assertNotEmpty( $rows, 'the clean data has a media library' );
        $node = eZContentObjectTreeNode::fetch( (int)$rows[0]['node_id'] );
        return array( (int)$rows[0]['node_id'], (int)$rows[0]['contentobject_id'], (string)$node->urlAlias() );
    }

    /**
     * @return array( the XML, the url id, the url id of a script address, the media node )
     */
    private function document()
    {
        $urlId = (int)eZURL::registerURL( 'https://exponential.earth/docs?a=1&b=2' );
        $scriptId = (int)eZURL::registerURL( 'javascript:alert(1)' );
        $this->assertGreaterThan( 0, $urlId );
        $media = $this->mediaNode();
        $xml = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" '
             . 'xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/"><paragraph>'
             . '<link url_id="' . $urlId . '">docs</link> <link url_id="' . $scriptId . '">bad</link> '
             . '<link node_id="' . $media[0] . '" anchor_name="list">media</link> <link object_id="' . $media[1] . '">media object</link> '
             . '<link node_id="99999">gone</link></paragraph></section>';
        return array( $xml, $urlId, $scriptId, $media );
    }

    public function testTheLinksGetTheAddressesTheSiteLinksTo()
    {
        list( $xml, $urlId, $scriptId, $media ) = $this->document();
        $context = $this->contextOf( self::ADMIN );
        $links = ( new expGraphQLRichText( $xml ) )->links( $context );
        $this->assertCount( 5, $links );
        $this->assertSame( array( $urlId, 'https://exponential.earth/docs?a=1&b=2', 'https://exponential.earth/docs?a=1&b=2' ),
                           array( $links[0]['urlId'], $links[0]['url'], $links[0]['href'] ) );
        $this->assertSame( array( $scriptId, null, null ), array( $links[1]['urlId'], $links[1]['url'], $links[1]['href'] ), 'a script address is never given' );
        $node = eZContentObjectTreeNode::fetch( $media[0] );
        $this->assertSame( $media[1], $links[2]['objectId'], 'the object of the node' );
        $this->assertSame( (string)$node->attribute( 'remote_id' ), $links[2]['nodeRemoteId'] );
        $this->assertSame( $context->siteUrl( $media[2] ) . '#list', $links[2]['href'] );
        $this->assertStringStartsWith( 'https://example.com/', $links[2]['href'] );
        $this->assertSame( array( $media[0], $context->siteUrl( $media[2] ) ), array( $links[3]['nodeId'], $links[3]['href'] ), 'the main node of the object' );
        $this->assertSame( array( 99999, null ), array( $links[4]['nodeId'], $links[4]['href'] ), 'a node that does not exist' );
        $this->assertContains( 'l' . $media[0], $context->cacheTags(), 'a change of the linked location purges the answer' );
    }

    public function testTheAnonymousUserGetsNoAddressOfWhatItMayNotRead()
    {
        list( $xml, $urlId, , $media ) = $this->document();
        $links = ( new expGraphQLRichText( $xml ) )->links( $this->contextOf( self::ANONYMOUS ) );
        $this->assertSame( 'https://exponential.earth/docs?a=1&b=2', $links[0]['href'], 'an external address is part of the text' );
        $this->assertSame( array( 'urlId' => null, 'url' => null, 'nodeId' => $media[0], 'objectId' => null, 'nodeRemoteId' => null, 'objectRemoteId' => null,
                                  'href' => null, 'anchor' => 'list' ), $links[2], 'nothing about the media node but what the XML says' );
        $this->assertSame( array( null, $media[1], null ), array( $links[3]['nodeId'], $links[3]['objectId'], $links[3]['href'] ) );
    }

    /**
     * @param int[] $nodeIds
     * @param int $userId
     * @return array( statements run, links )
     */
    private function statementsFor( array $nodeIds, array $objectIds, array $nodeRemoteIds, $userId )
    {
        $context = $this->contextOf( $userId );
        $body = '';
        foreach ( $nodeIds as $id )
            $body .= '<link node_id="' . $id . '">n</link>';
        foreach ( $objectIds as $id )
            $body .= '<link object_id="' . $id . '">o</link>';
        foreach ( $nodeRemoteIds as $id )
            $body .= '<link node_remote_id="' . htmlspecialchars( $id, ENT_QUOTES ) . '">r</link>';
        $xml = '<?xml version="1.0" encoding="utf-8"?><section><paragraph>' . $body . '</paragraph></section>';
        $resolver = new expGraphQLRichTextLinks( function ( $url ) use ( $context ) { return $context->siteUrl( $url ); } );
        $before = count( $this->db->statements );
        $links = $resolver->linksOf( $xml );
        return array( array_slice( $this->db->statements, $before ), $links, $resolver->cacheTags() );
    }

    public function testTheNumberOfQueriesDoesNotGrowWithTheNumberOfLinks()
    {
        $rows = $this->db->arrayQuery( 'SELECT node_id, contentobject_id, remote_id FROM ezcontentobject_tree WHERE node_id = main_node_id AND depth >= 1 ORDER BY node_id',
                                       array( 'limit' => 12 ) );
        $this->assertGreaterThanOrEqual( 12, count( $rows ), 'the clean data has a dozen main nodes' );
        $nodes = array_map( function ( $r ) { return (int)$r['node_id']; }, $rows );
        $objects = array_map( function ( $r ) { return (int)$r['contentobject_id']; }, $rows );
        $remotes = array_map( function ( $r ) { return (string)$r['remote_id']; }, $rows );
        // the policies of the user are read once, whatever the links: warm them first
        $this->statementsFor( array( $nodes[0] ), array( $objects[0] ), array( $remotes[0] ), self::ADMIN );
        eZContentObject::clearCache();
        list( $few, $fewLinks ) = $this->statementsFor( array( $nodes[1] ), array( $objects[2] ), array( $remotes[3] ), self::ADMIN );
        eZContentObject::clearCache();
        list( $many, $manyLinks ) = $this->statementsFor( array_slice( $nodes, 4, 4 ), array_slice( $objects, 8, 2 ), array_slice( $remotes, 10, 2 ), self::ADMIN );
        $this->assertCount( 3, $fewLinks );
        $this->assertCount( 8, $manyLinks );
        foreach ( array_merge( $fewLinks, $manyLinks ) as $link )
            $this->assertNotNull( $link['href'], 'every one of them resolves for the administrator' );
        $this->assertLessThanOrEqual( count( $few ), count( $many ), "the same queries for 8 links as for 3:\n" . implode( "\n", $many ) );
        $this->assertLessThanOrEqual( 12, count( $many ), "a fixed number of queries:\n" . implode( "\n", $many ) );
    }

    public function testIdsThatDoNotResolveAreTaggedSoTheirPublishPurges()
    {
        list( , $links, $tags ) = $this->statementsFor( array( 99999 ), array( 88888 ), array( 'no-such-remote-id' ), self::ADMIN );
        $this->assertSame( array( null, null, null ), array_column( $links, 'href' ) );
        $this->assertContains( 'l99999', $tags );
        $this->assertContains( 'c88888', $tags );
        list( $xml, , , $media ) = $this->document();
        $context = $this->contextOf( self::ANONYMOUS );
        ( new expGraphQLRichText( $xml ) )->links( $context );
        $this->assertContains( 'l' . $media[0], $context->cacheTags(), 'a node the reader may not read: its later change purges too' );
        $this->assertContains( 'c' . $media[1], $context->cacheTags() );
    }

    public function testTheQueryAnswersTheLinksOfAField()
    {
        if ( !class_exists( 'GraphQL\GraphQL' ) )
            $this->markTestSkipped( 'webonyx/graphql-php is not installed' );
        list( $xml, $urlId, , $media ) = $this->document();
        // the description of the start page (node 2) is the text with the links
        $rows = $this->db->arrayQuery( "SELECT a.id FROM ezcontentobject_attribute a, ezcontentobject_tree t, ezcontentclass_attribute c
                                        WHERE t.node_id = 2 AND a.contentobject_id = t.contentobject_id AND a.contentclassattribute_id = c.id
                                          AND c.identifier = 'description' AND c.version = 0" );
        $this->assertNotEmpty( $rows, 'the start page of the clean data is a folder with a description' );
        $this->db->query( "UPDATE ezcontentobject_attribute SET data_text = '" . $this->db->escapeString( $xml ) . "' WHERE id = " . (int)$rows[0]['id'] );
        $context = $this->contextOf( self::ADMIN );
        $catalogue = expGraphQLClassCatalogue::filtered( expGraphQLClassCatalogue::fromDatabase()->classes(), array() );
        $server = new expGraphQLServer( new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ) ) );
        $answer = $server->execute( '{ node(id: 2) { ... on folder { description { links { urlId url nodeId objectId href anchor } } } } }', null, null, $context );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $links = $answer['data']['node']['description']['links'];
        $this->assertCount( 5, $links );
        $this->assertSame( array( 'urlId' => $urlId, 'url' => 'https://exponential.earth/docs?a=1&b=2', 'nodeId' => null, 'objectId' => null,
                                  'href' => 'https://exponential.earth/docs?a=1&b=2', 'anchor' => null ), $links[0] );
        $this->assertSame( $media[0], $links[2]['nodeId'] );
        $this->assertSame( $context->siteUrl( $media[2] ) . '#list', $links[2]['href'] );
    }
}

?>
