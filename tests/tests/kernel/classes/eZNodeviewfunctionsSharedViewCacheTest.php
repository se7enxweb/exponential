<?php
/**
 * The content view cache shared in Valkey (sevenx_valkey_cache) in kernel/content/view.php.
 *
 *  SVC-01 — A view whose template set cache_ttl=0 (no_cache) is never stored
 *  SVC-02 — A render that may not be kept ('store' false) is never stored
 *  SVC-03 — A positive cache_ttl is the lifetime; without one the default (3600 s)
 *  SVC-04 — An earlier cache_expires shortens the lifetime; one that has come means not stored
 *  SVC-05 — Signed-in visitors neither read nor write the shared cache: the view turns it off before the lookup
 *  SVC-06 — A view that is not stored gives back the generation lock (releaseLock(), else purge())
 *  SVC-07 — A view replayed from the shared cache gives the page its expiry, so the page cache does not keep it longer
 *
 * No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

class eZNodeviewfunctionsSharedViewCacheTest extends PHPUnit\Framework\TestCase
{
    const NOW = 1796200000;

    private static function data( array $result, $store = true )
    {
        return array( 'content' => $result, 'scope' => 'viewcache', 'store' => $store );
    }

    /** SVC-01 */
    public function testNoCacheViewIsNeverStored()
    {
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array( 'cache_ttl' => 0, 'no_cache' => true ) ), self::NOW ) );
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array( 'cache_ttl' => 0 ) ), self::NOW ), 'cache_ttl=0 alone' );
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array( 'cache_ttl' => '0' ) ), self::NOW ), 'cache_ttl as a string' );
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array( 'cache_ttl' => -1, 'no_cache' => true ) ), self::NOW ), 'no_cache alone' );
    }

    /** SVC-02 */
    public function testRenderThatMayNotBeKeptIsNeverStored()
    {
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array( 'cache_ttl' => -1 ), false ), self::NOW ) );
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime( array( 'content' => 'text', 'store' => true ), self::NOW ), 'no $Result array' );
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime( false, self::NOW ), 'no data' );
    }

    /** SVC-03 */
    public function testPositiveCacheTtlIsTheLifetime()
    {
        $this->assertSame( 600, eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array( 'cache_ttl' => 600 ) ), self::NOW ) );
        $this->assertSame( 86400, eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array( 'cache_ttl' => '86400' ) ), self::NOW ) );
        $this->assertSame( 3600, eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array( 'cache_ttl' => -1 ) ), self::NOW ), 'no cache_ttl' );
        $this->assertSame( 3600, eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array() ), self::NOW ), 'cache_ttl missing' );
        $this->assertSame( 120, eZNodeviewfunctions::sharedViewCacheLifetime( self::data( array() ), self::NOW, 120 ), 'the default given' );
    }

    /** SVC-04 */
    public function testCacheExpiresShortensOrStopsTheStore()
    {
        $this->assertSame( 300, eZNodeviewfunctions::sharedViewCacheLifetime(
            self::data( array( 'cache_ttl' => 600, 'cache_expires' => self::NOW + 300 ) ), self::NOW ) );
        $this->assertSame( 600, eZNodeviewfunctions::sharedViewCacheLifetime(
            self::data( array( 'cache_ttl' => 600, 'cache_expires' => self::NOW + 900 ) ), self::NOW ), 'a later expiry does not raise it' );
        $this->assertSame( 45, eZNodeviewfunctions::sharedViewCacheLifetime(
            self::data( array( 'cache_ttl' => -1, 'cache_expires' => self::NOW + 45 ) ), self::NOW ), 'cache_until() without cache_ttl' );
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime(
            self::data( array( 'cache_ttl' => 600, 'cache_expires' => self::NOW ) ), self::NOW ), 'expiry has come' );
    }

    private static function viewSource()
    {
        return file_get_contents( dirname( __DIR__, 4 ) . '/kernel/private/classes/views/content/view.php' );
    }

    /** SVC-05 */
    public function testSignedInVisitorsTurnTheSharedCacheOffBeforeTheLookup()
    {
        $source = self::viewSource();
        $check = strpos( $source, "class_exists( 'sevenxValkeyCacheBlock' ) && \\eZUser::isCurrentUserRegistered()" );
        $this->assertNotFalse( $check, 'the view checks for a signed-in visitor when the Valkey cache is in use' );
        $lookup = strpos( $source, '$sevenxValkeyCacheBlock->get(' );
        $this->assertNotFalse( $lookup );
        $this->assertLessThan( $lookup, $check, 'the check comes before the lookup' );
        $this->assertMatchesRegularExpression(
            '/isCurrentUserRegistered\(\)\s*\)\s*\{\s*\$viewCacheEnabled = false;/',
            $source, 'a signed-in visitor gets the view cache off, so nothing is read or written' );
    }

    /** SVC-06 */
    public function testViewNotStoredGivesBackTheLock()
    {
        $source = self::viewSource();
        $this->assertStringContainsString( 'eZNodeviewfunctions::sharedViewCacheLifetime( $data, time() )', $source );
        $this->assertStringNotContainsString( '$result, 3600, 0, $NodeID', $source, 'no fixed lifetime any more' );
        $this->assertMatchesRegularExpression(
            '/releaseLock\( \$cacheFileArray\[\'cache_path\'\] \);\s*else\s*\$sevenxValkeyCacheBlock->purge\( \$cacheFileArray\[\'cache_path\'\] \);/',
            $source );
    }

    /** SVC-07 */
    public function testReplayedViewGivesThePageItsExpiry()
    {
        expCacheUntil::reset();
        expCacheUntil::setClock( self::NOW );
        try
        {
            $this->assertNull( eZNodeviewfunctions::limitToCachedView( array( 'cache_ttl' => -1 ), self::NOW ) );
            $this->assertNull( expCacheUntil::expires(), 'a view without a lifetime sets none' );

            // generated 14 minutes ago with cache_ttl=900: one minute is left
            $this->assertSame( self::NOW + 60, eZNodeviewfunctions::limitToCachedView(
                array( 'cache_ttl' => 900, 'cache_expires' => self::NOW + 60, 'cache_expires_source' => 'cache_ttl=900' ), self::NOW ) );
            $this->assertSame( 60, expCacheUntil::remaining() );
            $this->assertSame( 'view cache: cache_ttl=900', expCacheUntil::source() );
        }
        finally
        {
            expCacheUntil::setClock( null );
            expCacheUntil::reset();
        }
    }

    /** SVC-07 */
    public function testBothViewCachesHandOnTheExpiryOnAHit()
    {
        $this->assertMatchesRegularExpression(
            '/limitToCachedView\( \$result, time\(\) \);\s*class_exists\( \'expRenderStats\' \) && \\\\expRenderStats::noteViewCacheHit\(\);/',
            self::viewSource(), 'the hit in the cache shared in Valkey' );
        $this->assertStringContainsString( 'self::limitToCachedView( $Result, $mtime );',
            file_get_contents( dirname( __DIR__, 4 ) . '/kernel/classes/eznodeviewfunctions.php' ), 'the hit in the cache files' );
    }
}
