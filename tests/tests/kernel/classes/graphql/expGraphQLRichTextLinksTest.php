<?php
/**
 * The links of a rich text field (RichText.links, expGraphQLRichTextLinks) without a database: the <link> elements
 * of the stored XML, the external addresses a front end may link to, and the address of every link resolved as the
 * site's output handler resolves it, with lookups that stand in for ezurl and the content the reader may read.
 *
 *     php vendor/bin/phpunit --filter expGraphQLRichTextLinksTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\TestCase;

/** The lookups of expGraphQLRichTextLinks from arrays: what is not listed does not exist or may not be read. */
class expGraphQLRichTextLinksFake extends expGraphQLRichTextLinks
{
    /** @var array url id => address */
    public $urlRows = array();

    /** @var array node id => target */
    public $readableNodes = array();

    /** @var array object id => node id of its main node */
    public $readableObjects = array();

    /** @var array[] the lookups asked for, to count the queries */
    public $asked = array();

    protected function urls( array $ids )
    {
        $this->asked[] = array( 'urls', $ids );
        return array_intersect_key( $this->urlRows, array_flip( $ids ) );
    }

    protected function targets( array $nodeIds, array $nodeRemoteIds, array $objectIds, array $objectRemoteIds )
    {
        $this->asked[] = array( 'targets', $nodeIds, $nodeRemoteIds, $objectIds, $objectRemoteIds );
        $targets = array();
        foreach ( $this->readableNodes as $id => $target )
        {
            if ( in_array( $id, $nodeIds, true ) )
                $targets['node:' . $id] = $target;
            if ( in_array( $target['nodeRemoteId'], $nodeRemoteIds, true ) )
                $targets['noderemote:' . $target['nodeRemoteId']] = $target;
        }
        foreach ( $this->readableObjects as $objectId => $nodeId )
        {
            $target = $this->readableNodes[$nodeId];
            if ( in_array( $objectId, $objectIds, true ) )
                $targets['object:' . $objectId] = $target;
            if ( in_array( $target['objectRemoteId'], $objectRemoteIds, true ) )
                $targets['objectremote:' . $target['objectRemoteId']] = $target;
        }
        return $targets;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLRichTextLinksTest extends TestCase
{
    private static function resolver()
    {
        $links = new expGraphQLRichTextLinksFake( function ( $url ) { return 'https://example.com/en/' . ltrim( $url, '/' ); } );
        $links->urlRows = array( 1 => 'https://exponential.earth/?a=1&b=2', 2 => 'javascript:alert(1)', 3 => 'mailto:info@example.com',
                                 4 => '/about/company', 5 => 'tel:+4930123', 6 => 'ftp://example.com/file', 7 => '#top',
                                 8 => 'java&#x09;script:alert(1)', 9 => '//evil.example/x' );
        $links->readableNodes = array(
            58 => array( 'nodeId' => 58, 'objectId' => 57, 'nodeRemoteId' => 'node-58', 'objectRemoteId' => 'object-57', 'urlAlias' => 'about/company', 'tags' => array( 'l58', 'pl2', 'p2', 'p58' ) ),
            60 => array( 'nodeId' => 60, 'objectId' => 59, 'nodeRemoteId' => 'node-60', 'objectRemoteId' => 'object-59', 'urlAlias' => 'news', 'tags' => array( 'l60', 'pl2', 'p2', 'p60' ) ),
        );
        $links->readableObjects = array( 59 => 60 );
        return $links;
    }

    private static function xml( $body )
    {
        return '<?xml version="1.0" encoding="utf-8"?><section xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/"><paragraph>' . $body . '</paragraph></section>';
    }

    public function testTheLinksOfTheXmlAreReadInTheOrderOfTheDocument()
    {
        $links = expGraphQLRichTextLinks::parse( self::xml(
            '<link url_id="3">mail</link> <link node_id="58" anchor_name="team" view="line">a</link> <link object_id="59">b</link>'
            . '<link object_remote_id="object-59">c</link><link url_id="x" node_id="-1" view="../full">d</link>' ) );
        $this->assertCount( 5, $links );
        $this->assertSame( 3, $links[0]['urlId'] );
        $this->assertSame( array( 58, 'line', 'team' ), array( $links[1]['nodeId'], $links[1]['view'], $links[1]['anchor'] ) );
        $this->assertSame( 59, $links[2]['objectId'] );
        $this->assertSame( 'object-59', $links[3]['objectRemoteId'] );
        $this->assertSame( array( null, null, null ), array( $links[4]['urlId'], $links[4]['nodeId'], $links[4]['view'] ), 'no number, no view name: nothing' );
        $this->assertSame( array(), expGraphQLRichTextLinks::parse( '' ) );
        $this->assertSame( array(), expGraphQLRichTextLinks::parse( self::xml( 'no links' ) ) );
        $this->assertSame( array(), expGraphQLRichTextLinks::parse( '<section><link url_id="1">broken</section>' ), 'XML that does not parse has no links' );
    }

    public function testOnlyAddressesAFrontEndMayLinkToAreGiven()
    {
        foreach ( array( 'https://exponential.earth/', 'http://example.com', 'mailto:a@example.com', 'tel:+4930123', 'HTTPS://EXAMPLE.COM',
                         '/about', 'about/company', '#top', '?page=2', '&#99999999999;x' ) as $url )
            $this->assertSame( $url, expGraphQLRichTextLinks::safeUrl( $url ), $url );
        foreach ( array( 'javascript:alert(1)', ' JavaScript:alert(1)', "java\tscript:alert(1)", 'java&#x09;script:alert(1)', 'javascript&colon;alert(1)',
                         '&#106avascript:alert(1)', '&#x6A;avascript:alert(1)', 'java&#9script:alert(1)', '&amp;#106;avascript:x',
                         '//evil.example/', '\\\\evil.example', '\\/evil.example', ' //evil.example', '/&#47;evil.example',
                         'data:text/html,<b>', 'vbscript:x', 'ftp://example.com', 'file:///etc/passwd', '', '   ', null ) as $url )
            $this->assertNull( expGraphQLRichTextLinks::safeUrl( $url ), var_export( $url, true ) );
    }

    public function testExternalLinksGiveTheirAddressAndRelativeOnesTheAddressOfTheSiteaccess()
    {
        $resolver = self::resolver();
        $links = $resolver->linksOf( self::xml( '<link url_id="1">a</link><link url_id="2">b</link><link url_id="3">c</link><link url_id="4">d</link>'
                                                . '<link url_id="5">e</link><link url_id="6">f</link><link url_id="7">g</link><link url_id="99">h</link>'
                                                . '<link url_id="8">i</link><link url_id="1" anchor_name="part">j</link><link url_id="9">k</link>' ) );
        $this->assertSame( array( 'urlId' => 1, 'url' => 'https://exponential.earth/?a=1&b=2', 'nodeId' => null, 'objectId' => null, 'nodeRemoteId' => null,
                                  'objectRemoteId' => null, 'href' => 'https://exponential.earth/?a=1&b=2', 'anchor' => null ), $links[0], 'the stored address, not escaped for HTML' );
        $this->assertSame( array( null, null ), array( $links[1]['url'], $links[1]['href'] ), 'javascript: never' );
        $this->assertSame( 'mailto:info@example.com', $links[2]['href'] );
        $this->assertSame( array( '/about/company', 'https://example.com/en/about/company' ), array( $links[3]['url'], $links[3]['href'] ), 'as ezurl makes it' );
        $this->assertSame( 'tel:+4930123', $links[4]['href'] );
        $this->assertNull( $links[5]['href'], 'ftp: is not one a front end links to' );
        $this->assertSame( '#top', $links[6]['href'] );
        $this->assertSame( array( 99, null, null ), array( $links[7]['urlId'], $links[7]['url'], $links[7]['href'] ), 'a url id without a row' );
        $this->assertNull( $links[8]['href'], 'a scheme hidden behind an entity' );
        $this->assertSame( 'https://exponential.earth/?a=1&b=2#part', $links[9]['href'] );
        $this->assertSame( array( null, null ), array( $links[10]['url'], $links[10]['href'] ), 'a protocol-relative address is another host: never' );
        $this->assertSame( array( array( 'urls', array( 1, 2, 3, 4, 5, 6, 7, 99, 8, 9 ) ) ), $resolver->asked, 'one lookup for every address' );
    }

    public function testInternalLinksGiveTheUrlAliasOfContentTheReaderMayRead()
    {
        $resolver = self::resolver();
        $links = $resolver->linksOf( self::xml( '<link node_id="58">a</link><link node_id="58" anchor_name="team">b</link><link node_id="58" view="line">c</link>'
                                                . '<link node_id="77">secret</link><link object_id="59">d</link><link object_id="57">e</link>'
                                                . '<link node_remote_id="node-58">f</link><link object_remote_id="object-59">g</link><link anchor_name="top">h</link>' ) );
        $this->assertSame( array( 'urlId' => null, 'url' => null, 'nodeId' => 58, 'objectId' => 57, 'nodeRemoteId' => 'node-58', 'objectRemoteId' => 'object-57',
                                  'href' => 'https://example.com/en/about/company', 'anchor' => null ), $links[0] );
        $this->assertSame( 'https://example.com/en/about/company#team', $links[1]['href'] );
        $this->assertSame( 'https://example.com/en/content/view/line/58', $links[2]['href'], 'a view: the view of the node, as the site links' );
        $this->assertSame( array( 'urlId' => null, 'url' => null, 'nodeId' => 77, 'objectId' => null, 'nodeRemoteId' => null, 'objectRemoteId' => null,
                                  'href' => null, 'anchor' => null ), $links[3], 'what the reader may not read: no address and nothing about it' );
        $this->assertSame( array( 60, 59, 'https://example.com/en/news' ), array( $links[4]['nodeId'], $links[4]['objectId'], $links[4]['href'] ), 'the main node of the object' );
        $this->assertSame( array( null, 57, null ), array( $links[5]['nodeId'], $links[5]['objectId'], $links[5]['href'] ), 'object 57 may not be read here' );
        $this->assertSame( array( 58, 'https://example.com/en/about/company' ), array( $links[6]['nodeId'], $links[6]['href'] ) );
        $this->assertSame( array( 59, 'https://example.com/en/news' ), array( $links[7]['objectId'], $links[7]['href'] ) );
        $this->assertSame( array( '#top', 'top' ), array( $links[8]['href'], $links[8]['anchor'] ), 'a part of the same page' );
        $this->assertSame( array( array( 'targets', array( 58, 77 ), array( 'node-58' ), array( 59, 57 ), array( 'object-59' ) ) ),
                           $resolver->asked, 'one lookup for all the content the links name' );
        $this->assertSame( array( 'l58', 'pl2', 'p2', 'p58', 'l77', 'l60', 'p60', 'c57' ), $resolver->cacheTags(),
                           'the purge tags of the linked locations, and l / c of the ids that did not resolve (a later publish purges)' );
    }

    public function testTheFirstAttributeOfTheSiteDecidesAsInTheOutputHandler()
    {
        $links = self::resolver()->linksOf( self::xml( '<link url_id="3" node_id="58">a</link><link node_id="58" object_id="59">b</link><link href="https://example.org/x" object_remote_id="object-59">c</link>' ) );
        $this->assertSame( 'mailto:info@example.com', $links[0]['href'] );
        $this->assertSame( 58, $links[0]['nodeId'], 'the attributes are listed as stored' );
        $this->assertSame( 'https://example.com/en/about/company', $links[1]['href'] );
        $this->assertSame( array( 'https://example.org/x', 'https://example.org/x' ), array( $links[2]['url'], $links[2]['href'] ), 'an href attribute of an imported document' );
    }

    public function testAtMostMaxLinksAreResolved()
    {
        $resolver = self::resolver();
        $body = str_repeat( '<link node_id="58">a</link>', expGraphQLRichTextLinks::MAX_LINKS ) . '<link url_id="1">over</link><link anchor_name="top">over</link>';
        $links = $resolver->linksOf( self::xml( $body ) );
        $this->assertCount( expGraphQLRichTextLinks::MAX_LINKS + 2, $links, 'every link is listed' );
        $this->assertSame( 'https://example.com/en/about/company', $links[expGraphQLRichTextLinks::MAX_LINKS - 1]['href'] );
        $this->assertSame( array( 'urlId' => 1, 'url' => null, 'nodeId' => null, 'objectId' => null, 'nodeRemoteId' => null, 'objectRemoteId' => null,
                                  'href' => null, 'anchor' => null ), $links[expGraphQLRichTextLinks::MAX_LINKS], 'beyond the cap: as stored, not resolved' );
        $this->assertNull( $links[expGraphQLRichTextLinks::MAX_LINKS + 1]['href'] );
        $this->assertSame( array( array( 'targets', array( 58 ), array(), array(), array() ) ), $resolver->asked, 'nothing beyond the cap is looked up' );
    }

    public function testARichTextWithoutLinksAsksNothing()
    {
        $resolver = self::resolver();
        $this->assertSame( array(), $resolver->linksOf( self::xml( 'text' ) ) );
        $this->assertSame( array(), $resolver->asked );
        $this->assertSame( array(), ( new expGraphQLRichText( self::xml( 'text' ) ) )->links() );
    }
}

?>
