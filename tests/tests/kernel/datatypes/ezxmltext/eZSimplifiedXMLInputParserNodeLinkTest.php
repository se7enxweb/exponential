<?php
/**
 * A link to an eznode:// path that does not resolve is reported and loses its target; a path that
 * resolves keeps its node id.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

// The kernel wrapper test helpers are not loaded by the test bootstrap.
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/class.php';
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/object.php';
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/node.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZSimplifiedXMLInputParserNodeLinkTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    const CLASS_IDENTIFIER = 'node_link_test';

    private $raised = array();

    public function setUp(): void
    {
        parent::setUp();
        eZUser::fetch( 14 )->loginCurrent();
        if ( !eZContentClass::fetchByIdentifier( self::CLASS_IDENTIFIER ) )
        {
            $class = new ezpClass( 'Node link test', self::CLASS_IDENTIFIER, '<title>' );
            $class->add( 'Title', 'title', 'ezstring' );
            $class->store();
        }
        $this->raised = array();
        set_error_handler( function ( $no, $str ) {
            $this->raised[] = $str;
            return true;
        } );
    }

    public function tearDown(): void
    {
        restore_error_handler();
        eZContentObject::clearCache();
        parent::tearDown();
    }

    public function testUnknownPath()
    {
        $parser = $this->parse( 'eznode://does/not/exist' );

        $this->assertCount( 1, $parser->getMessages() );
        $this->assertStringContainsString( 'does/not/exist', $parser->getMessages()[0] );
        $this->assertSame( array(), $this->raised, 'the parser raised a PHP warning or deprecation' );
        $link = $this->linkElement( $parser );
        $this->assertNotNull( $link );
        $this->assertFalse( $link->hasAttribute( 'node_id' ), 'an empty node reference was stored' );
        $this->assertFalse( $link->hasAttribute( 'href' ) );
    }

    public function testExistingPathUnchanged()
    {
        $object = new ezpObject( self::CLASS_IDENTIFIER, 2 );
        $object->title = 'Parser target';
        $object->publish();
        $node = eZContentObjectTreeNode::fetch( (int)$object->attribute( 'main_node_id' ) );
        $path = $node->attribute( 'path_identification_string' );

        $parser = $this->parse( 'eznode://' . $path );

        $this->assertSame( array(), $parser->getMessages() );
        $this->assertSame( array(), $this->raised );
        $link = $this->linkElement( $parser );
        $this->assertSame( (string)$node->attribute( 'node_id' ), $link->getAttribute( 'node_id' ) );
        $this->assertSame( 'true', $link->getAttribute( 'show_path' ) );
    }

    private function parse( $href )
    {
        $parser = new eZSimplifiedXMLInputParser( 0, eZXMLInputParser::ERROR_ALL, eZXMLInputParser::ERROR_ALL );
        $parser->setParseLineBreaks( true );
        $parser->process( '<paragraph><link href="' . $href . '">text</link></paragraph>' );
        return $parser;
    }

    private function linkElement( $parser )
    {
        $links = $parser->Document->getElementsByTagName( 'link' );
        return $links->length ? $links->item( 0 ) : null;
    }
}
