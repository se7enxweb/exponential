<?php
/**
 * expLayoutSet: the layout of a request read from its address, and a redirect inside a layout that stays in it
 * (/layout/set/print/<old alias> -> /layout/set/print/<new alias>). No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/pageoutline/expLayoutSetTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expLayoutSetTest extends PHPUnit\Framework\TestCase
{
    public function testFromUri()
    {
        $this->assertSame( 'print', expLayoutSet::fromUri( '/layout/set/print/about' ) );
        $this->assertSame( 'opml', expLayoutSet::fromUri( '/eng/layout/set/opml/?x=1' ) );
        $this->assertSame( 'print', expLayoutSet::fromUri( '/layout/set/print' ) );
        $this->assertSame( '', expLayoutSet::fromUri( '/about/layout-set' ) );
        $this->assertSame( '', expLayoutSet::fromUri( '/' ) );
    }

    public function testKeepInRedirect()
    {
        $this->assertSame( 'layout/set/print/playlist', expLayoutSet::keepInRedirect( 'playlist', '/layout/set/print/playlists' ) );
        $this->assertSame( 'layout/set/print/a/b', expLayoutSet::keepInRedirect( '/a/b', '/layout/set/print/old' ) );
        $this->assertSame( 'playlist', expLayoutSet::keepInRedirect( 'playlist', '/playlists' ) );
        $this->assertSame( 'https://other.example/x', expLayoutSet::keepInRedirect( 'https://other.example/x', '/layout/set/print/x' ) );
        $this->assertSame( 'layout/set/opml/x', expLayoutSet::keepInRedirect( 'layout/set/opml/x', '/layout/set/print/y' ) );
    }
}
