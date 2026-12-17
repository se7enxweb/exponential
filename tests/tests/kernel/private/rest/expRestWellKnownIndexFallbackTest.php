<?php
/**
 * A well-known URI the REST kernel answers reaches it also through index.php: a site whose web server rules predate
 * the /.well-known/ rewrite of .htaccess_root (an older .htaccess, nginx or Velocity configurations written from it)
 * sends /.well-known/oauth-authorization-server to index.php, which answered 404 before.
 *
 * - index.php hands a mapped name to ezpKernelRest before the web kernel is built, and only a mapped one;
 * - the kernel's own rest.ini maps oauth-authorization-server; an unmapped name or a deeper path is not routed.
 *
 * No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expRestWellKnownIndexFallbackTest extends PHPUnit\Framework\TestCase
{
    public function testIndexHandsMappedWellKnownToTheRestKernelFirst()
    {
        $source = file_get_contents( dirname( __DIR__, 5 ) . '/index.php' );
        $guard = strpos( $source, "strncmp( \$_SERVER['REQUEST_URI'], '/.well-known/', 13 )" );
        $this->assertNotFalse( $guard, 'index.php checks for /.well-known/' );
        $route = strpos( $source, 'expRestWellKnown::route(', $guard );
        $rest = strpos( $source, 'new ezpKernel( new ezpKernelRest() )', $guard );
        $web = strpos( $source, 'new ezpKernel( new ezpKernelWeb() )' );
        $this->assertNotFalse( $route, 'only a name rest.ini maps is handed over' );
        $this->assertNotFalse( $rest );
        $this->assertNotFalse( $web );
        $this->assertLessThan( $web, $rest, 'the REST kernel answers before the web kernel is built' );
    }

    public function testKernelMapRoutesDiscoveryOnly()
    {
        $ini = file_get_contents( dirname( __DIR__, 5 ) . '/settings/rest.ini' );
        $this->assertSame( 1, preg_match( '/^\[WellKnownSettings\]\n(.*?)(?=^\[)/ms', $ini, $section ) );
        preg_match_all( '/^Map\[([^\]]+)\]=(.*)$/m', $section[1], $lines, PREG_SET_ORDER );
        $map = array();
        foreach ( $lines as $line )
            $map[$line[1]] = trim( $line[2] );
        $this->assertNotNull( expRestWellKnown::route( '/.well-known/oauth-authorization-server', $map ) );
        $this->assertNull( expRestWellKnown::route( '/.well-known/security.txt', $map ) );
        $this->assertNull( expRestWellKnown::route( '/.well-known/acme-challenge/token', $map ) );
    }
}
