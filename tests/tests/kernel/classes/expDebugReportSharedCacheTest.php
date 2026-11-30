<?php
/**
 * A response that carries the debug report never gets a shared-cache header, in whichever order the kernel sends
 * its headers:
 *
 *  DS-01 - expCacheUntil first (as ezpKernelWeb does: the page's expiry, then the report): with [CacheUntilSettings]
 *          LiteSpeedMaxAge it had sent X-LiteSpeed-Cache-Control: max-age, public max-age and s-maxage, and the
 *          report's headers (eZDebugReportNoStoreHeaders()) cancel every one of them; Surrogate-Control and
 *          X-Accel-Expires (from [HTTPHeaderSettings]) become no-store and 0
 *  DS-02 - expCacheUntil after the report: a no-store response gets no lifetime, no Expires and LiteSpeed no-cache
 *  DS-03 - without any header before, the report still sends private, no-store and LiteSpeed no-cache
 *
 * No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/../../../../kernel/classes/expcacheuntil.php';
require_once __DIR__ . '/../../../../kernel/private/classes/global_functions.php';

class expDebugReportSharedCacheTest extends PHPUnit\Framework\TestCase
{
    /** 2026-11-15 09:00:00 in Berlin */
    const NOW = 1794729600;

    protected function setUp(): void
    {
        expCacheUntil::reset();
        expCacheUntil::setClock( self::NOW );
        expCacheUntil::setTimeZone( 'Europe/Berlin' );
        expCacheUntil::setSharedCacheDefault( 30 );
    }

    protected function tearDown(): void
    {
        expCacheUntil::reset();
        expCacheUntil::setClock( null );
        expCacheUntil::setTimeZone( null );
        expCacheUntil::setSharedCacheDefault( null );
    }

    /** Applies changes (name => value, null removes) to a header list (lower-case name => value), as header() does */
    private static function apply( array $headers, array $changes )
    {
        foreach ( $changes as $name => $value )
        {
            if ( $value === null )
                unset( $headers[strtolower( $name )] );
            else
                $headers[strtolower( $name )] = $value;
        }
        return $headers;
    }

    private static function lines( array $headers )
    {
        $lines = array();
        foreach ( $headers as $name => $value )
            $lines[] = $name . ': ' . $value;
        return $lines;
    }

    /** No header of $headers lets a shared cache keep the response */
    private function assertNoSharedCacheHeader( array $headers )
    {
        $this->assertSame( 'private, no-store', $headers['cache-control'] );
        $this->assertDoesNotMatchRegularExpression( '/\b(public|s-maxage|max-age)\b/i', $headers['cache-control'] );
        $this->assertSame( 'no-cache', $headers['x-litespeed-cache-control'] );
        if ( isset( $headers['surrogate-control'] ) )
            $this->assertSame( 'no-store', $headers['surrogate-control'] );
        if ( isset( $headers['x-accel-expires'] ) )
            $this->assertSame( '0', $headers['x-accel-expires'] );
        $this->assertArrayNotHasKey( 'expires', $headers );
        $this->assertArrayNotHasKey( 'pragma', $headers );
    }

    /** DS-01 */
    public function testTheReportCancelsWhatTheExpirySent()
    {
        expCacheUntil::request( '+60 seconds', 'design:pagelayout.tpl' );
        $headers = array( 'cache-control' => 'public, max-age=300', 'pragma' => 'no-cache',
                          'surrogate-control' => 'max-age=600', 'x-accel-expires' => '600' );
        // anonymous, LiteSpeedMaxAge enabled: the tetrawebsystems.com case
        $headers = self::apply( $headers, expCacheUntil::headerChanges( $headers, true, true, true ) );
        $this->assertSame( 'max-age=60', $headers['x-litespeed-cache-control'], 'the lifetime LiteSpeed kept the page for' );

        $headers = self::apply( $headers, eZDebugReportNoStoreHeaders( self::lines( $headers ) ) );
        $this->assertNoSharedCacheHeader( $headers );
        $this->assertSame( 'no-store', $headers['surrogate-control'] );
        $this->assertSame( '0', $headers['x-accel-expires'] );
    }

    /** DS-02 */
    public function testTheExpiryDoesNotOverrideTheReport()
    {
        $headers = self::apply( array( 'cache-control' => 'public, max-age=300' ),
                                eZDebugReportNoStoreHeaders( array( 'Cache-Control: public, max-age=300' ) ) );
        expCacheUntil::request( '+60 seconds', 'design:pagelayout.tpl' );
        $changes = expCacheUntil::headerChanges( $headers, true, true, true );
        $this->assertArrayNotHasKey( 'Cache-Control', $changes );
        $this->assertArrayNotHasKey( 'Expires', $changes );
        $this->assertSame( 'no-cache', $changes['X-LiteSpeed-Cache-Control'] );
        $this->assertNoSharedCacheHeader( self::apply( $headers, $changes ) );

        // a page no template gave an expiry: nothing changes
        expCacheUntil::reset();
        $this->assertSame( array(), expCacheUntil::headerChanges( $headers, true, true ) );
    }

    /** DS-03 */
    public function testTheReportAlone()
    {
        $changes = eZDebugReportNoStoreHeaders( array() );
        $this->assertNoSharedCacheHeader( self::apply( array( 'expires' => 'Mon, 26 Jul 1997 05:00:00 GMT' ), $changes ) );
        $this->assertArrayNotHasKey( 'Surrogate-Control', $changes, 'not added where the response had none' );
        $this->assertArrayNotHasKey( 'X-Accel-Expires', $changes );
    }
}
