<?php
/**
 * The admin's sub-items list (ezjscnode::subtree) and its tree (content/treemenu) no longer fail with "Call to a
 * member function attribute() on false" for a node whose object, or whose object's current version, is gone.
 *
 * A subtree removal run as a content job removes objects in batches; a list read between two steps saw a node
 * whose object (or current version) had already been deleted, and ezjscAjaxContent::simplify() called
 * attribute() on the false that came back, so the whole list answered with a fatal error.
 *
 *  MISS-01  simplify() of a node without an object: null, and nodeEncode() leaves it out of a list
 *  MISS-02  creatorOf() of an object without its current version: id and name null, never a fatal error
 *  MISS-03  the tree view skips a child without an object and keeps children_count equal to its children
 *
 * Stand-in nodes and objects, so no database is needed.
 *
 * Run: php vendor/bin/phpunit tests/tests/extension/ezjscore/ezjscAjaxContentMissingObjectTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 4 ) . '/extension/ezjscore/classes/ezjscajaxcontent.php';

/** A node whose object has been removed: attribute( 'object' ) gives false, as eZContentObject::fetch() does. */
class ezjscAjaxContentMissingObjectTestNode extends eZContentObjectTreeNode
{
    public function __construct()
    {
    }

    public function attribute( $attr, $noFunction = false )
    {
        return $attr === 'object' ? false : null;
    }
}

/** An object whose current version row is gone: attribute( 'current' ) gives false. */
class ezjscAjaxContentMissingObjectTestObject extends eZContentObject
{
    public function __construct()
    {
    }

    public function attribute( $attr, $noFunction = false )
    {
        return $attr === 'current' ? false : null;
    }
}

class ezjscAjaxContentMissingObjectTest extends PHPUnit\Framework\TestCase
{
    /** MISS-01 */
    public function testNodeWithoutObjectIsLeftOut()
    {
        $node = new ezjscAjaxContentMissingObjectTestNode();
        $this->assertNull( ezjscAjaxContent::simplify( $node, array( 'fetchCreator' => true ) ) );
        $list = ezjscAjaxContent::nodeEncode( array( $node, array( 'name' => 'kept' ) ), array( 'fetchCreator' => true ), 'raw' );
        $this->assertSame( array( array( 'name' => 'kept' ) ), $list );
        $this->assertSame( '[]', ezjscAjaxContent::nodeEncode( array( $node ), array(), 'json' ) );
    }

    /** MISS-02 */
    public function testObjectWithoutCurrentVersionHasNoCreator()
    {
        $this->assertSame( array( 'id' => null, 'name' => null ),
                           ezjscAjaxContent::creatorOf( new ezjscAjaxContentMissingObjectTestObject() ) );
        $source = file_get_contents( dirname( __DIR__, 4 ) . '/extension/ezjscore/classes/ezjscajaxcontent.php' );
        $this->assertStringNotContainsString( "attribute( 'current' )->attribute(", $source );
    }

    /** MISS-03 */
    public function testTreeMenuSkipsChildWithoutObject()
    {
        $source = file_get_contents( dirname( __DIR__, 4 ) . '/kernel/private/classes/views/content/treemenu.php' );
        $loop = substr( $source, strpos( $source, 'foreach ( $children as $child )' ) );
        $this->assertMatchesRegularExpression( '/\$childObject = \$child->object\(\);\s*(\/\/[^\n]*\n\s*)*if \( !\$childObject instanceof \\\\eZContentObject \)\s*\{\s*continue;/', $loop );
        $this->assertStringContainsString( "\$response['children_count'] = count( \$response['children'] );\n            \$jsonText= json_encode( \$response );", $source );
    }
}
