<?php
/**
 * The custom HTTP headers of site.ini [HTTPHeaderSettings] reach as many levels below their path as their depth says,
 * for the root path "/" as for any other, and a content/view path without a node ID is no warning.
 *
 * The root path counted as one level deeper than it is ("/" and "/news" both counted as level 2), so a header for "/"
 * with a depth reached one level further than the same depth below any other path. content/view/<view> without a node
 * ID read the missing fourth part of the path unchecked.
 *
 *  HDR-01  pathLevel(): "/" is 0, "/news" 1, "/news/latest" 2; trailing and double slashes do not count
 *  HDR-02  a depth reaches the same number of levels below "/" as below "/news"
 *  HDR-03  a level keeps the header off the levels above it (site.ini's example: Pragma[/news]=;2;0)
 *  HDR-04  contentViewNodeID() gives the node ID, and 0 for a path without one
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/eZHTTPHeaderDepthTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZHTTPHeaderDepthTest extends PHPUnit\Framework\TestCase
{
    public function testPathLevels()
    {
        $this->assertSame( 0, eZHTTPHeader::pathLevel( '/' ) );
        $this->assertSame( 0, eZHTTPHeader::pathLevel( '' ) );
        $this->assertSame( 1, eZHTTPHeader::pathLevel( '/news' ) );
        $this->assertSame( 2, eZHTTPHeader::pathLevel( '/news/latest' ) );
        $this->assertSame( 2, eZHTTPHeader::pathLevel( '/news//latest/' ) );
    }

    public function testADepthReachesAsFarBelowTheRootAsBelowAnyPath()
    {
        // two levels below the root
        $this->assertTrue( eZHTTPHeader::appliesAtDepth( '/', '/', 2 ) );
        $this->assertTrue( eZHTTPHeader::appliesAtDepth( '/', '/a', 2 ) );
        $this->assertTrue( eZHTTPHeader::appliesAtDepth( '/', '/a/b', 2 ) );
        $this->assertFalse( eZHTTPHeader::appliesAtDepth( '/', '/a/b/c', 2 ), 'three levels below the root' );

        // two levels below /news
        $this->assertTrue( eZHTTPHeader::appliesAtDepth( '/news', '/news/a/b', 2 ) );
        $this->assertFalse( eZHTTPHeader::appliesAtDepth( '/news', '/news/a/b/c', 2 ) );

        // depth 0: the path itself only
        $this->assertTrue( eZHTTPHeader::appliesAtDepth( '/', '/', 0 ) );
        $this->assertFalse( eZHTTPHeader::appliesAtDepth( '/', '/news', 0 ) );
    }

    public function testALevelKeepsTheHeaderOffTheLevelsAboveIt()
    {
        $this->assertTrue( eZHTTPHeader::appliesAtDepth( '/news', '/news', 2, 0 ) );
        $this->assertTrue( eZHTTPHeader::appliesAtDepth( '/news', '/news/a/b', 2, 0 ) );
        $this->assertFalse( eZHTTPHeader::appliesAtDepth( '/news', '/news', 2, 1 ) );
        $this->assertTrue( eZHTTPHeader::appliesAtDepth( '/news', '/news/a', 2, 1 ) );
        $this->assertFalse( eZHTTPHeader::appliesAtDepth( '/news', '/news/a/b/c', 2, 1 ) );
    }

    public function testContentViewNodeID()
    {
        $this->assertSame( 2, eZHTTPHeader::contentViewNodeID( 'content/view/full/2' ) );
        $this->assertSame( 43, eZHTTPHeader::contentViewNodeID( 'content/view/line/43/(offset)/10' ) );
        $this->assertSame( 0, eZHTTPHeader::contentViewNodeID( 'content/view/full' ) );
        $this->assertSame( 0, eZHTTPHeader::contentViewNodeID( 'content/view/' ) );
    }
}
