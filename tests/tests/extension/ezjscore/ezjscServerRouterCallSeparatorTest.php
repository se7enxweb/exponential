<?php
/**
 * Several calls in one ezjscore/call request: the jQuery plugin joins them with the separator ezjscore/call splits on.
 *
 * The plugin joined the calls with "@SEPERATOR$" while ezjscore/call split on "@SEPARATOR$", so a request with more
 * than one call reached the server as a single call with a broken name and every call in it failed. Both sides now
 * read ezjscServerRouter::CALL_SEPARATOR; the old spelling is still accepted in a request.
 *
 *  SEP-01  splitCallList() splits on CALL_SEPARATOR
 *  SEP-02  splitCallList() splits on the old spelling too, and on a mix of both
 *  SEP-03  an empty request has no calls; a single call is one call
 *  SEP-04  the jQuery plugin ezjscServerFunctionsJs::jqueryio() generates joins with CALL_SEPARATOR
 *
 * Run: php vendor/bin/phpunit tests/tests/extension/ezjscore/ezjscServerRouterCallSeparatorTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

$ezjscoreRoot = dirname( __DIR__, 4 ) . '/extension/ezjscore';
require_once $ezjscoreRoot . '/classes/ezjscserverrouter.php';
require_once $ezjscoreRoot . '/classes/ezjscserverfunctions.php';
require_once $ezjscoreRoot . '/classes/ezjscserverfunctionsjs.php';
unset( $ezjscoreRoot );

class ezjscServerRouterCallSeparatorTest extends PHPUnit\Framework\TestCase
{
    public function testSplitsOnTheSeparator()
    {
        $this->assertSame( '@SEPARATOR$', ezjscServerRouter::CALL_SEPARATOR );
        $this->assertSame(
            array( 'ezjsc::time', 'ezjscnode::load::2' ),
            ezjscServerRouter::splitCallList( 'ezjsc::time' . ezjscServerRouter::CALL_SEPARATOR . 'ezjscnode::load::2' )
        );
    }

    public function testSplitsOnTheOldSpellingToo()
    {
        $this->assertSame(
            array( 'ezjsc::time', 'ezjscnode::load::2' ),
            ezjscServerRouter::splitCallList( 'ezjsc::time@SEPERATOR$ezjscnode::load::2' )
        );
        $this->assertSame(
            array( 'a::b', 'c::d', 'e::f' ),
            ezjscServerRouter::splitCallList( 'a::b@SEPERATOR$c::d@SEPARATOR$e::f' )
        );
    }

    public function testEmptyAndSingleRequests()
    {
        $this->assertSame( array(), ezjscServerRouter::splitCallList( '' ) );
        $this->assertSame( array(), ezjscServerRouter::splitCallList( null ) );
        $this->assertSame( array( 'ezjsc::time' ), ezjscServerRouter::splitCallList( 'ezjsc::time' ) );
    }

    public function testTheJQueryPluginJoinsWithTheSameSeparator()
    {
        $script = ezjscServerFunctionsJs::jqueryio( array() );
        $this->assertStringContainsString( "_seperator = '" . ezjscServerRouter::CALL_SEPARATOR . "'", $script );
        $this->assertStringNotContainsString( ezjscServerRouter::LEGACY_CALL_SEPARATOR, $script );
    }
}
