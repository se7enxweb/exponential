<?php
/**
 * expNodeContentOutline and the datatype handlers (expOutline*Handler): a node's attributes as outline nodes, grouped
 * by class attribute category in class order, each datatype as its handler writes it, empty, private and unreadable
 * content left out, each node once, the depth and size bounded; and expPageOutline / expPageOutlineTree with the
 * content of the nodes its cards link to (inline for OPML, loaded when opened in the outline browser). No database:
 * the kernel lookups are replaced by fixtures.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/pageoutline/expNodeContentOutlineTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A content object attribute without a database */
class expOutlineFixtureAttribute
{
    public $row;
    public $name;
    public $contentValue;
    public $string;
    public $category;
    public $collector = false;

    public function __construct( $datatype, $name, array $row = array(), $content = null, $string = null, $category = 'content' )
    {
        $this->row = $row + array( 'data_type_string' => $datatype, 'data_text' => '', 'data_int' => 0, 'data_float' => 0.0,
                                   'contentclass_attribute_identifier' => strtolower( str_replace( ' ', '_', $name ) ),
                                   'contentobject_id' => 10, 'id' => 100 );
        $this->name = $name;
        $this->contentValue = $content;
        $this->string = $string;
        $this->category = $category;
    }

    public function attribute( $name )
    {
        return isset( $this->row[$name] ) ? $this->row[$name] : null;
    }

    public function content()
    {
        return $this->contentValue !== null ? $this->contentValue : $this->row['data_text'];
    }

    public function toString()
    {
        return $this->string !== null ? $this->string : (string)$this->row['data_text'];
    }

    public function metaData()
    {
        return $this->toString();
    }

    public function hasContent()
    {
        if ( $this->contentValue !== null )
            return true;
        return trim( (string)$this->row['data_text'] ) !== '' || (int)$this->row['data_int'] !== 0 || (float)$this->row['data_float'] !== 0.0;
    }

    public function contentClassAttribute()
    {
        return new expOutlineFixtureClassAttribute( $this->name, $this->category, $this->collector );
    }

    public function dataType()
    {
        return null;
    }
}

class expOutlineFixtureClassAttribute
{
    private $values;

    public function __construct( $name, $category, $collector )
    {
        $this->values = array( 'name' => $name, 'category' => $category, 'is_information_collector' => $collector, 'contentclass_id' => 0 );
    }

    public function attribute( $name )
    {
        return isset( $this->values[$name] ) ? $this->values[$name] : null;
    }
}

/** A node, an object or a tag without a database */
class expOutlineFixtureNode
{
    public $values;
    public $readable;
    public $attributes;

    public function __construct( $nodeId, $name, $path, array $attributes = array(), $readable = true )
    {
        $this->values = array( 'node_id' => $nodeId, 'name' => $name, 'id' => $nodeId + 1000, 'is_invisible' => false );
        $this->path = $path;
        $this->attributes = $attributes;
        $this->readable = $readable;
    }

    public $path;

    public function attribute( $name )
    {
        if ( $name === 'object' )
            return $this;
        return isset( $this->values[$name] ) ? $this->values[$name] : null;
    }

    public function urlAlias()
    {
        return $this->path;
    }

    public function dataMap()
    {
        return $this->attributes;
    }
}

class expOutlineFixtureTags
{
    private $tags;

    public function __construct( array $tags )
    {
        $this->tags = $tags;
    }

    public function tags()
    {
        return $this->tags;
    }
}

class expOutlineFixtureTag
{
    private $keyword;
    private $url;

    public function __construct( $keyword, $url )
    {
        $this->keyword = $keyword;
        $this->url = $url;
    }

    public function getKeyword()
    {
        return $this->keyword;
    }

    public function getUrl()
    {
        return $this->url;
    }
}

class expOutlineFixtureContent
{
    private $values;

    public function __construct( array $values )
    {
        $this->values = $values;
    }

    public function hasAttribute( $name )
    {
        return array_key_exists( $name, $this->values );
    }

    public function attribute( $name )
    {
        return $this->values[$name];
    }
}

/** The outline with fixtures for the kernel's answers */
class expNodeContentOutlineFixture extends expNodeContentOutline
{
    /** @var expOutlineFixtureNode[] by node id */
    public $nodes = array();

    /** @var array<string, int> address => node id */
    public $addresses = array();

    /** @var array<int, string> url id => address */
    public $urls = array();

    /** @var array<int, array> object id => image */
    public $images = array();

    public function __construct( array $settings = array() )
    {
        $handlers = array();
        foreach ( array( 'ezstring' => 'Text', 'eztext' => 'Text', 'ezxmltext' => 'RichText', 'ezurl' => 'Url', 'eztags' => 'Tags',
                         'ezkeyword' => 'Keyword', 'ezdate' => 'Date', 'ezdatetime' => 'Date', 'ezimage' => 'Image',
                         'ezobjectrelation' => 'Relation', 'ezobjectrelationlist' => 'Relation', 'ezauthor' => 'Author',
                         'ezinteger' => 'Value', 'ezfloat' => 'Value', 'ezboolean' => 'Value', 'ezbinaryfile' => 'File',
                         'ezmedia' => 'File', 'ezemail' => 'Email' ) as $datatype => $handler )
            $handlers[$datatype] = 'expOutline' . $handler . 'Handler';
        parent::__construct( $settings + array( 'handlers' => $handlers ) );
    }

    public function add( expOutlineFixtureNode $node )
    {
        $this->nodes[$node->values['node_id']] = $node;
        $this->addresses['https://example.com/' . $node->path] = $node->values['node_id'];
        return $node;
    }

    protected function fetchNode( $nodeId )
    {
        return isset( $this->nodes[$nodeId] ) ? $this->nodes[$nodeId] : null;
    }

    protected function canRead( $node )
    {
        return $node->readable;
    }

    /** @var int[] nodes outside the site's content tree */
    public $outside = array();

    protected function inSiteTree( $node )
    {
        return !in_array( $node->values['node_id'], $this->outside, true );
    }

    protected function groupedDataMap( $object )
    {
        $groups = array();
        foreach ( $object->dataMap() as $identifier => $attribute )
        {
            $category = in_array( $attribute->category, array( 'content', 'meta' ), true ) ? $attribute->category : 'content';
            $groups[$category][$identifier] = $attribute;
        }
        return $groups;
    }

    protected function categoryNames()
    {
        return array( 'content' => 'Content', 'meta' => 'Meta' );
    }

    public function nodeIdByUrl( $url )
    {
        return isset( $this->addresses[$url] ) ? $this->addresses[$url] : 0;
    }

    public function url( $path )
    {
        $path = (string)$path;
        return preg_match( '#^[a-z]+:#', $path ) ? $path : 'https://example.com/' . ltrim( $path, '/' );
    }

    public function urlById( $urlId )
    {
        return isset( $this->urls[$urlId] ) ? $this->urls[$urlId] : '';
    }

    public function readableObjectNode( $objectId )
    {
        foreach ( $this->nodes as $node )
        {
            if ( $node->values['id'] === (int)$objectId )
                return $node->readable ? $node : null;
        }
        return null;
    }

    public function readableObject( $objectId )
    {
        return $this->readableObjectNode( $objectId );
    }

    public function image( $attribute, $alias = 'reference' )
    {
        $content = $attribute->content();
        return is_array( $content ) && isset( $content['url'] ) ? $content : null;
    }

    public function formatDate( $time, $withTime )
    {
        return gmdate( $withTime ? 'Y-m-d H:i' : 'Y-m-d', (int)$time );
    }

    public function translate( $text )
    {
        return $text;
    }

    public function fragmentUrl( $node, $depth = 2 )
    {
        return '/layout/set/outline/' . $node->path . '/(fragment)/children/(depth)/' . $depth;
    }
}

class expNodeContentOutlineTest extends PHPUnit\Framework\TestCase
{
    /**
     * The outline of one node as XPath on <body>.
     *
     * @param expNodeContentOutlineFixture $outline
     * @param int                          $nodeId
     * @param int|null                     $depth
     * @return DOMXPath
     */
    private function write( expNodeContentOutlineFixture $outline, $nodeId, $depth = 0 )
    {
        $document = new DOMDocument( '1.0', 'UTF-8' );
        $body = $document->appendChild( $document->createElement( 'body' ) );
        $outline->append( $body, $nodeId, $depth );
        return new DOMXPath( $document );
    }

    private function texts( DOMXPath $x, $query )
    {
        $texts = array();
        foreach ( $x->query( $query ) as $node )
            $texts[] = $node->getAttribute( 'text' );
        return $texts;
    }

    private function article( expNodeContentOutlineFixture $outline )
    {
        $outline->add( new expOutlineFixtureNode( 70, 'Jane Smith', 'authors/jane-smith' ) );
        $outline->add( new expOutlineFixtureNode( 71, 'Hidden author', 'authors/hidden', array(), false ) );
        $xml = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/">'
            . '<paragraph>Intro with <link url_id="5">a link</link>.</paragraph>'
            . '<section><header>Ingredients</header><paragraph><ul><li><paragraph>One</paragraph></li><li><paragraph>Two<ul><li><paragraph>Two.a</paragraph></li></ul></paragraph></li></ul></paragraph>'
            . '<section><header>Deeper</header><paragraph>Deep text</paragraph></section></section>'
            . '<section><header>Table</header><paragraph><table><tr><th>A</th><th>B</th></tr><tr><td>1</td><td>2</td></tr></table></paragraph>'
            . '<paragraph><link url_id="6">Only a link</link></paragraph><paragraph><link href="javascript:alert(1)">bad</link></paragraph></section></section>';
        $outline->urls = array( 5 => 'https://example.org/a', 6 => 'https://example.org/b' );
        return $outline->add( new expOutlineFixtureNode( 50, 'Article', 'news/article', array(
            'title' => new expOutlineFixtureAttribute( 'ezstring', 'Title', array( 'data_text' => 'Hello  world' ) ),
            'empty' => new expOutlineFixtureAttribute( 'ezstring', 'Empty', array( 'data_text' => '' ) ),
            'authors' => new expOutlineFixtureAttribute( 'ezobjectrelationlist', 'Authors', array( 'data_text' => 'x' ), array( 'relation_list' => array(
                array( 'contentobject_id' => 1070 ), array( 'contentobject_id' => 1071 ), array( 'contentobject_id' => 1070 ) ) ) ),
            'body' => new expOutlineFixtureAttribute( 'ezxmltext', 'Body', array( 'data_text' => $xml ) ),
            'published' => new expOutlineFixtureAttribute( 'ezdatetime', 'Publish date', array( 'data_int' => 1534927260 ) ),
            'tags' => new expOutlineFixtureAttribute( 'eztags', 'Tags', array( 'data_text' => 'x' ), new expOutlineFixtureTags( array(
                new expOutlineFixtureTag( 'Running', 'tags/view/Topics/Running' ), new expOutlineFixtureTag( 'Running', 'tags/view/Topics/Running' ),
                new expOutlineFixtureTag( 'Wearables', 'tags/view/Topics/Wearables' ) ) ) ),
            'calories' => new expOutlineFixtureAttribute( 'ezinteger', 'Calories', array( 'data_int' => 261 ) ),
            'url_text' => new expOutlineFixtureAttribute( 'ezstring', 'URL text', array( 'data_text' => 'Read on' ), null, null, 'meta' ),
            'flag' => new expOutlineFixtureAttribute( 'ezboolean', 'Autoplay', array( 'data_int' => 1, 'data_text' => '1' ), null, null, 'meta' ),
            'secret' => new expOutlineFixtureAttribute( 'ezuser', 'Account', array( 'data_text' => 'admin' ) ),
            'mail' => new expOutlineFixtureAttribute( 'ezemail', 'E-mail', array( 'data_text' => 'jane@example.com' ) ),
        ) ) );
    }

    public function testGroupsByCategoryInClassOrderAndLeavesOutEmptyAndPrivate()
    {
        $outline = new expNodeContentOutlineFixture();
        $this->article( $outline );
        $x = $this->write( $outline, 50 );
        $this->assertSame( array( 'Content', 'Meta' ), $this->texts( $x, '/body/outline' ) );
        $this->assertSame( array( 'Title: Hello world', 'Authors', 'Body', 'Publish date: 2018-08-22 08:41', 'Tags', 'Calories: 261' ),
                           $this->texts( $x, '/body/outline[@text="Content"]/outline' ) );
        $this->assertSame( array( 'URL text: Read on', 'Autoplay: Yes' ), $this->texts( $x, '/body/outline[@text="Meta"]/outline' ) );
        $this->assertSame( 0, $x->query( '//outline[contains(@text,"jane@example.com") or contains(@text,"admin") or contains(@text,"Empty")]' )->length );
    }

    public function testRelationsLinkToReadableNodesOnce()
    {
        $outline = new expNodeContentOutlineFixture();
        $this->article( $outline );
        $x = $this->write( $outline, 50 );
        $this->assertSame( array( 'Jane Smith' ), $this->texts( $x, '//outline[@text="Authors"]/outline' ) );
        $this->assertSame( 'https://example.com/authors/jane-smith', $x->evaluate( 'string(//outline[@text="Authors"]/outline/@url)' ) );
    }

    public function testTagsAreLinksToTheirPages()
    {
        $outline = new expNodeContentOutlineFixture();
        $this->article( $outline );
        $x = $this->write( $outline, 50 );
        $this->assertSame( array( 'Running', 'Wearables' ), $this->texts( $x, '//outline[@text="Tags"]/outline' ) );
        $this->assertSame( 'https://example.com/tags/view/Topics/Wearables', $x->evaluate( 'string(//outline[@text="Wearables"]/@url)' ) );
        $this->assertSame( 'link', $x->evaluate( 'string(//outline[@text="Wearables"]/@type)' ) );
    }

    public function testDateCarriesCreated()
    {
        $outline = new expNodeContentOutlineFixture();
        $this->article( $outline );
        $x = $this->write( $outline, 50 );
        $this->assertSame( 'Wed, 22 Aug 2018 08:41:00 GMT', $x->evaluate( 'string(//outline[starts-with(@text,"Publish date")]/@created)' ) );
    }

    public function testRichTextIsItsStructure()
    {
        $outline = new expNodeContentOutlineFixture();
        $this->article( $outline );
        $x = $this->write( $outline, 50 );
        $this->assertSame( array( 'Intro with a link.', 'Ingredients', 'Table' ), $this->texts( $x, '//outline[@text="Body"]/outline' ) );
        $this->assertSame( 'https://example.org/a', $x->evaluate( 'string(//outline[@text="Intro with a link."]/outline[@text="a link"]/@url)' ) );
        $this->assertSame( array( 'One', 'Two', 'Deeper' ), $this->texts( $x, '//outline[@text="Ingredients"]/outline' ) );
        $this->assertSame( array( 'Two.a' ), $this->texts( $x, '//outline[@text="Two"]/outline' ) );
        $this->assertSame( array( 'Deep text' ), $this->texts( $x, '//outline[@text="Deeper"]/outline' ) );
        $this->assertSame( array( 'Table', 'Only a link', 'bad' ), $this->texts( $x, '//outline[@text="Body"]/outline[@text="Table"]/outline' ) );
        $this->assertSame( array( 'A | B', '1 | 2' ), $this->texts( $x, '//outline[@text="Body"]/outline[@text="Table"]/outline[@text="Table"]/outline' ) );
        $this->assertSame( 'https://example.org/b', $x->evaluate( 'string(//outline[@text="Only a link"]/@url)' ) );
        // no address for a script link
        $this->assertSame( '', $x->evaluate( 'string(//outline[@text="bad"]/@url)' ) );
    }

    public function testRichTextOfOneParagraphIsOneValue()
    {
        $outline = new expNodeContentOutlineFixture();
        $outline->add( new expOutlineFixtureNode( 51, 'N', 'n', array(
            'intro' => new expOutlineFixtureAttribute( 'ezxmltext', 'Intro', array( 'data_text' => '<section><paragraph>Just  this.</paragraph></section>' ) ),
            'broken' => new expOutlineFixtureAttribute( 'ezxmltext', 'Broken', array( 'data_text' => '<section><paragraph>' ) ),
        ) ) );
        $x = $this->write( $outline, 51 );
        $this->assertSame( array( 'Intro: Just this.' ), $this->texts( $x, '/body/outline/outline' ) );
    }

    public function testRichTextEmbedsAreImagesOrLinks()
    {
        $outline = new expNodeContentOutlineFixture();
        $image = $outline->add( new expOutlineFixtureNode( 60, 'Garmin', 'media/garmin', array(
            'image' => new expOutlineFixtureAttribute( 'ezimage', 'Image', array( 'data_text' => 'x' ), array( 'url' => 'https://example.com/var/garmin.png', 'alt' => '' ) ),
        ) ) );
        $outline->add( new expOutlineFixtureNode( 61, 'Other page', 'other', array() ) );
        $outline->add( new expOutlineFixtureNode( 62, 'Private', 'private', array(), false ) );
        $outline->add( new expOutlineFixtureNode( 52, 'N', 'n', array(
            'body' => new expOutlineFixtureAttribute( 'ezxmltext', 'Body', array( 'data_text' => '<section><paragraph>Text</paragraph><paragraph><embed object_id="1060" size="medium"/></paragraph>'
                . '<paragraph><embed node_id="61"/></paragraph><paragraph><embed object_id="1062"/></paragraph></section>' ) ),
        ) ) );
        $x = $this->write( $outline, 52 );
        $this->assertSame( array( 'Text', 'Image: Garmin', 'Other page' ), $this->texts( $x, '//outline[@text="Body"]/outline' ) );
        $this->assertSame( 'https://example.com/var/garmin.png', $x->evaluate( 'string(//outline[@text="Image: Garmin"]/@url)' ) );
        $this->assertSame( 'https://example.com/other', $x->evaluate( 'string(//outline[@text="Other page"]/@url)' ) );
        $this->assertNotNull( $image );
    }

    public function testValueHandlers()
    {
        $outline = new expNodeContentOutlineFixture();
        $outline->add( new expOutlineFixtureNode( 53, 'N', 'n', array(
            'url' => new expOutlineFixtureAttribute( 'ezurl', 'Website', array( 'data_text' => 'Example' ), 'https://example.org/' ),
            'bare' => new expOutlineFixtureAttribute( 'ezurl', 'Bare', array( 'data_text' => '' ), 'https://example.org/bare' ),
            'image' => new expOutlineFixtureAttribute( 'ezimage', 'Image', array( 'data_text' => 'x' ), array( 'url' => 'https://example.com/var/a/power-up_smoothie.jpg', 'alt' => '' ) ),
            'alt' => new expOutlineFixtureAttribute( 'ezimage', 'Poster', array( 'data_text' => 'x' ), array( 'url' => 'https://example.com/var/b.jpg', 'alt' => 'A runner' ) ),
            'file' => new expOutlineFixtureAttribute( 'ezbinaryfile', 'File', array( 'data_text' => 'x', 'contentobject_id' => 9, 'id' => 99 ), new expOutlineFixtureContent( array( 'original_filename' => 'Plan 2026.pdf' ) ) ),
            'keywords' => new expOutlineFixtureAttribute( 'ezkeyword', 'Keywords', array( 'data_text' => 'x' ), null, 'apple, pear,apple,  ' ),
            'authors' => new expOutlineFixtureAttribute( 'ezauthor', 'Authors', array( 'data_text' => 'x' ), new expOutlineFixtureContent( array( 'author_list' => array(
                array( 'name' => 'Ann', 'email' => 'ann@example.com' ), array( 'name' => 'Bob', 'email' => 'bob@example.com' ) ) ) ) ),
            'one_author' => new expOutlineFixtureAttribute( 'ezauthor', 'Writer', array( 'data_text' => 'x' ), new expOutlineFixtureContent( array( 'author_list' => array(
                array( 'name' => 'Cy', 'email' => 'cy@example.com' ) ) ) ) ),
            'off' => new expOutlineFixtureAttribute( 'ezboolean', 'Featured', array( 'data_int' => 0, 'data_text' => '0' ), 0 ),
            'date' => new expOutlineFixtureAttribute( 'ezdate', 'Day', array( 'data_int' => 1700000000 ) ),
            'text' => new expOutlineFixtureAttribute( 'eztext', 'Notes', array( 'data_text' => "First  para\nstill first\n\nSecond" ) ),
        ) ) );
        $x = $this->write( $outline, 53 );
        $this->assertSame( array( 'Website: Example', 'Bare: https://example.org/bare', 'Image: Power up smoothie', 'Poster: A runner', 'File: Plan 2026.pdf',
                                  'Keywords', 'Authors', 'Writer: Cy', 'Featured: No', 'Day: 2023-11-14', 'Notes' ),
                           $this->texts( $x, '/body/outline/outline' ) );
        $this->assertSame( 'https://example.org/', $x->evaluate( 'string(//outline[@text="Website: Example"]/@url)' ) );
        $this->assertSame( 'https://example.com/content/download/9/99/file/Plan%202026.pdf', $x->evaluate( 'string(//outline[@text="File: Plan 2026.pdf"]/@url)' ) );
        $this->assertSame( array( 'apple', 'pear' ), $this->texts( $x, '//outline[@text="Keywords"]/outline' ) );
        $this->assertSame( array( 'Ann', 'Bob' ), $this->texts( $x, '//outline[@text="Authors"]/outline' ) );
        $this->assertSame( 0, $x->query( '//outline[contains(@text,"@example.com")]' )->length, 'no e-mail address of an author' );
        $this->assertSame( array( 'First para still first', 'Second' ), $this->texts( $x, '//outline[@text="Notes"]/outline' ) );
    }

    public function testPublicEmailOnlyWhenNamed()
    {
        $this->assertNull( ( new expOutlineEmailHandler() )->outline( new expOutlineFixtureAttribute( 'ezemail', 'E-mail', array( 'data_text' => 'a@example.com' ) ), new expNodeContentOutlineFixture() ) );
    }

    public function testStringHandlerShowsPlainWordsAndXmlFieldsOnly()
    {
        $outline = new expNodeContentOutlineFixture();
        $handler = new expOutlineStringHandler();
        $plain = $handler->outline( new expOutlineFixtureAttribute( 'mytype', 'Rating', array( 'data_text' => 'x' ), null, '4.5 of 5' ), $outline );
        $this->assertSame( 'Rating: 4.5 of 5', $plain->getAttribute( 'text' ) );
        foreach ( array( 'a:1:{i:0;s:1:"x";}', '1|#2|#Health', '<b>bold</b> words', str_repeat( 'x', 1001 ) ) as $string )
            $this->assertNull( $handler->outline( new expOutlineFixtureAttribute( 'mytype', 'X', array( 'data_text' => 'x' ), null, $string ), $outline ), $string );
        $fields = $handler->outline( new expOutlineFixtureAttribute( 'xrowmetadata', 'Meta data', array( 'data_text' => 'x' ), null,
            '<?xml version="1.0"?><MetaData><title>Page title</title><keywords/><change>daily</change></MetaData>' ), $outline );
        $texts = array();
        foreach ( $fields->childNodes as $child )
            $texts[] = $child->getAttribute( 'text' );
        $this->assertSame( array( 'title: Page title', 'change: daily' ), $texts );
        $this->assertNull( $handler->outline( new expOutlineFixtureAttribute( 'xrowmetadata', 'M', array( 'data_text' => 'x' ), null, '<MetaData><title/></MetaData>' ), $outline ) );
    }

    public function testUnreadableNodeAndCollectorsGiveNothing()
    {
        $outline = new expNodeContentOutlineFixture();
        $outline->add( new expOutlineFixtureNode( 54, 'Secret', 'secret', array( 'title' => new expOutlineFixtureAttribute( 'ezstring', 'Title', array( 'data_text' => 'x' ) ) ), false ) );
        $field = new expOutlineFixtureAttribute( 'ezstring', 'Your name', array( 'data_text' => 'x' ) );
        $field->collector = true;
        $outline->add( new expOutlineFixtureNode( 55, 'Form', 'form', array( 'name' => $field ) ) );
        $this->assertSame( 0, $this->write( $outline, 54 )->query( '//outline' )->length );
        $this->assertSame( 0, $this->write( $outline, 55 )->query( '//outline' )->length );
    }

    public function testEachNodeOnceAndDepthAndBudget()
    {
        $outline = new expNodeContentOutlineFixture();
        $this->article( $outline );
        $document = new DOMDocument();
        $body = $document->appendChild( $document->createElement( 'body' ) );
        $this->assertSame( 2, $outline->append( $body, 50, 1 ) );
        $this->assertSame( 0, $outline->append( $body, 50, 1 ), 'a node once' );
        $x = new DOMXPath( $document );
        // depth 1: group, attribute, its values; nothing below
        $this->assertSame( 0, $x->query( '/body/outline/outline/outline/outline' )->length );
        $this->assertSame( array( 'Intro with a link.', 'Ingredients', 'Table' ), $this->texts( $x, '//outline[@text="Body"]/outline' ) );

        $small = new expNodeContentOutlineFixture( array( 'max_items' => 2 ) );
        $this->article( $small );
        $this->assertSame( 2, $this->write( $small, 50 )->query( '/body/outline/outline' )->length );
    }

    public function testSitePathOfAnAddress()
    {
        $this->assertSame( 'fitness/run', expNodeContentOutline::sitePath( 'https://example.com/fitness/run#top', 'https://example.com' ) );
        $this->assertSame( 'fitness/run', expNodeContentOutline::sitePath( 'https://example.com/react/fitness/run/(offset)/2', 'https://example.com', array( 'react' ) ) );
        $this->assertSame( 'a', expNodeContentOutline::sitePath( '/index.php/a', 'https://example.com' ) );
        $this->assertNull( expNodeContentOutline::sitePath( 'https://elsewhere.org/a', 'https://example.com' ) );
        $this->assertNull( expNodeContentOutline::sitePath( 'mailto:a@example.com', 'https://example.com' ) );
        $this->assertNull( expNodeContentOutline::sitePath( '#top', 'https://example.com' ) );
    }

    private function page( expNodeContentOutlineFixture $outline )
    {
        $this->article( $outline );
        $outline->add( new expOutlineFixtureNode( 80, 'Recipe', 'recipes/smoothie', array(
            'title' => new expOutlineFixtureAttribute( 'ezstring', 'Title', array( 'data_text' => 'Smoothie' ) ),
            'kcal' => new expOutlineFixtureAttribute( 'ezinteger', 'Calories', array( 'data_int' => 261 ) ),
        ) ) );
        $outline->add( new expOutlineFixtureNode( 2, 'Home', '', array(
            'title' => new expOutlineFixtureAttribute( 'ezstring', 'Title', array( 'data_text' => 'Home page' ) ),
        ) ) );
        return '<h1>Home</h1><h2>Most popular</h2>'
            . '<article><h3><a href="https://example.com/news/article">Article</a></h3><p>Jane Smith</p></article>'
            . '<article><h3><a href="https://example.com/recipes/smoothie">Smoothie</a></h3><p>10 min</p></article>'
            . '<h2>Again</h2><article><h3><a href="https://example.com/news/article">Article again</a></h3><p>Jane</p></article>'
            . '<ul><li><a href="https://example.com/recipes/smoothie">Smoothie link</a></li><li><a href="https://elsewhere.org/x">Elsewhere</a></li></ul>';
    }

    public function testOpmlCardsCarryTheirNodesContentOnce()
    {
        $outline = new expNodeContentOutlineFixture();
        $html = $this->page( $outline );
        $xml = expPageOutline::build( $html, array( 'url' => 'https://example.com/' ), array(), array(), array( 'node_content' => $outline, 'node_id' => 2, 'linked' => 'inline' ) );
        $document = new DOMDocument();
        $this->assertTrue( $document->loadXML( $xml ) );
        $x = new DOMXPath( $document );
        $this->assertSame( array( 'Content', 'Meta' ), $this->texts( $x, '//outline[@text="Article"]/outline' ) );
        $this->assertSame( array( 'Title: Smoothie', 'Calories: 261' ), $this->texts( $x, '//outline[@text="Smoothie"]/outline[@text="Content"]/outline' ) );
        $this->assertSame( 0, $x->query( '//outline[@text="Article again"]/outline' )->length, 'a node once' );
        $this->assertSame( 0, $x->query( '//outline[@text="Smoothie link"]/outline' )->length, 'a node once' );
        $this->assertSame( 0, $x->query( '//outline[@text="Elsewhere"]/outline' )->length );
        // the page's own node after the page
        $this->assertSame( 'Content', $x->evaluate( 'string(/opml/body/outline[last()]/@text)' ) );
        $this->assertSame( 'Title: Home page', $x->evaluate( 'string(/opml/body/outline[last()]/outline/@text)' ) );
        $this->assertSame( 0, $x->query( '//@data-exp-link-item|//@expOutlineSrc' )->length, 'no working attributes left' );
    }

    public function testOutlineBrowserLoadsTheContentOfLinkedNodesWhenOpened()
    {
        $outline = new expNodeContentOutlineFixture();
        $html = $this->page( $outline );
        $xml = expPageOutline::build( $html, array( 'url' => 'https://example.com/' ), array(), array(), array( 'node_content' => $outline, 'node_id' => 2, 'linked' => 'lazy', 'node_groups' => false ) );
        $this->assertStringContainsString( 'expOutlineSrc="/layout/set/outline/news/article/(fragment)/children/(depth)/2"', $xml );
        $this->assertStringNotContainsString( 'Home page', $xml, 'node_groups false: no groups of the page itself' );
        $html = expPageOutlineTree::items( $xml );
        $this->assertSame( 2, substr_count( $html, 'data-exp-outline-src="/layout/set/outline/news/article/(fragment)/children/(depth)/2"' ), 'every card that leads to the node opens' );
        $this->assertSame( 2, substr_count( $html, 'data-exp-outline-src="/layout/set/outline/recipes/smoothie/(fragment)/children/(depth)/2"' ) );
        $this->assertStringContainsString( 'href="/layout/set/outline/news/article"', $html );
        $this->assertStringNotContainsString( 'expOutlineSrc', $html );
    }

    public function testLinksToPagesOutsideTheSiteTreeGetNothing()
    {
        $outline = new expNodeContentOutlineFixture();
        $html = $this->page( $outline );
        $outline->outside = array( 80 );
        $xml = expPageOutline::build( $html, array( 'url' => 'https://example.com/' ), array(), array(), array( 'node_content' => $outline, 'node_id' => 2, 'linked' => 'lazy' ) );
        $this->assertStringNotContainsString( 'recipes/smoothie/(fragment)', $xml );
        $this->assertStringContainsString( 'news/article/(fragment)', $xml );
        // the page's own node is no link: it is outlined wherever it is
        $this->assertNull( $outline->resolve( 'https://example.com/recipes/smoothie' ) );
        $this->assertNotNull( $outline->resolve( 80 ) );
    }

    public function testKernelDatatypesHaveHandlersWithoutSettings()
    {
        // where layout.ini [OutlineDatatypes] is not read (an INI cache from before), the kernel's datatypes still
        // get their handlers; a setting changes one or leaves it out
        $outline = new expNodeContentOutline();
        $this->assertInstanceOf( 'expOutlineValueHandler', $outline->handler( 'ezboolean' ) );
        $this->assertInstanceOf( 'expOutlineRichTextHandler', $outline->handler( 'ezxmltext' ) );
        $this->assertInstanceOf( 'expOutlineTagsHandler', $outline->handler( 'eztags' ) );
        $changed = new expNodeContentOutline( array( 'handlers' => array( 'ezboolean' => 'none', 'mytype' => 'expOutlineTextHandler' ) ) );
        $this->assertNull( $changed->handler( 'ezboolean' ) );
        $this->assertInstanceOf( 'expOutlineTextHandler', $changed->handler( 'mytype' ) );
        $this->assertInstanceOf( 'expOutlineImageHandler', $changed->handler( 'ezimage' ) );
    }

    public function testLazyItemIgnoresForeignSources()
    {
        $xml = '<?xml version="1.0"?><opml version="2.0"><body><outline text="X" type="link" url="https://example.com/x" expOutlineSrc="javascript:alert(1)"/></body></opml>';
        $this->assertStringNotContainsString( 'data-exp-outline-src', expPageOutlineTree::items( $xml ) );
    }
}

?>
