<?php
/**
 * A well-known URI reaches the REST kernel also through index.php: a site whose web server rules predate the
 * /.well-known/ rewrite of .htaccess_root (an older .htaccess, nginx or Velocity configurations written from it)
 * sends /.well-known/<name> to index.php, which answered the site's 404 before.
 *
 * - index.php hands /.well-known/<name> to ezpKernelRest before the web kernel is built, without reading rest.ini:
 *   the Map[] lines of an extension (exp_app_connect's assetlinks.json and apple-app-site-association) are only read
 *   once a kernel has activated the extensions, so a check of the map in index.php saw the kernel's own names only,
 *   and its early rest.ini instance stayed without the extensions' settings;
 * - every name of the name form is handed over (the REST kernel routes the mapped ones and answers 404 for the
 *   others, as with .htaccess_root); a deeper path, a dot name and other addresses are not;
 * - the kernel's own rest.ini maps oauth-authorization-server.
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
    public function testIndexHandsWellKnownToTheRestKernelFirst()
    {
        $source = file_get_contents( dirname( __DIR__, 5 ) . '/index.php' );
        $guard = strpos( $source, "strncmp( \$_SERVER['REQUEST_URI'], '/.well-known/', 13 )" );
        $this->assertNotFalse( $guard, 'index.php checks for /.well-known/' );
        $check = strpos( $source, 'expRestWellKnown::isWellKnownAddress(', $guard );
        $rest = strpos( $source, 'new ezpKernel( new ezpKernelRest() )', $guard );
        $web = strpos( $source, 'new ezpKernel( new ezpKernelWeb() )' );
        $this->assertNotFalse( $check );
        $this->assertNotFalse( $rest );
        $this->assertNotFalse( $web );
        $this->assertLessThan( $web, $rest, 'the REST kernel answers before the web kernel is built' );
        $this->assertStringNotContainsString( "eZINI::instance( 'rest.ini' )", substr( $source, 0, $web ),
            'index.php reads no rest.ini before a kernel has activated the extensions' );
    }

    public static function addresses()
    {
        return array(
            'kernel discovery' => array( '/.well-known/oauth-authorization-server', true ),
            'extension name (exp_app_connect, Android)' => array( '/.well-known/assetlinks.json', true ),
            'extension name (exp_app_connect, Apple)' => array( '/.well-known/apple-app-site-association', true ),
            'with a query' => array( '/.well-known/assetlinks.json?x=1', true ),
            'unmapped name: the REST kernel answers 404' => array( '/.well-known/security.txt', true ),
            'deeper path (ACME)' => array( '/.well-known/acme-challenge/token', false ),
            'dot name' => array( '/.well-known/.htaccess', false ),
            'the folder' => array( '/.well-known/', false ),
            'another address' => array( '/content/view/full/2', false ),
            'not a string' => array( null, false ),
        );
    }

    /**
     * @dataProvider addresses
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('addresses')]
    public function testIsWellKnownAddress( $uri, $expected )
    {
        $this->assertSame( $expected, expRestWellKnown::isWellKnownAddress( $uri ) );
    }

    public function testExtensionMappedNameIsRoutedByTheMap()
    {
        $map = array( 'oauth-authorization-server' => '/auth/v1/oauth/metadata',
                      'assetlinks.json' => '/appconnect/v1/assetlinks.json' );
        $this->assertSame( '/appconnect/v1/assetlinks.json', expRestWellKnown::route( '/.well-known/assetlinks.json', $map ) );
        $this->assertNull( expRestWellKnown::route( '/.well-known/apple-app-site-association', $map ) );
    }

    public function testKernelMapRoutesDiscovery()
    {
        $ini = file_get_contents( dirname( __DIR__, 5 ) . '/settings/rest.ini' );
        $this->assertSame( 1, preg_match( '/^\[WellKnownSettings\]\n(.*?)(?=^\[)/ms', $ini, $section ) );
        preg_match_all( '/^Map\[([^\]]+)\]=(.*)$/m', $section[1], $lines, PREG_SET_ORDER );
        $map = array();
        foreach ( $lines as $line )
            $map[$line[1]] = trim( $line[2] );
        $this->assertNotNull( expRestWellKnown::route( '/.well-known/oauth-authorization-server', $map ) );
    }
}
