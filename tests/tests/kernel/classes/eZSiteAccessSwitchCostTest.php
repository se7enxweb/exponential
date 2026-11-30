<?php
/**
 * A web request pays for no full siteaccess load: eZSiteAccess::change() to another siteaccess is a full load()
 * only while a siteaccess is current, and a request starts with none.
 *
 *  SC-01 - Exponential Velocity's warm-up forgets the siteaccess it rendered with ($GLOBALS['eZCurrentAccess']), so
 *          the first change() of every request in a persistent worker is the bootstrap step, as in a fresh PHP-FPM
 *          process. Kept, every request to another siteaccess than the warm-up's would run a full load() (measured
 *          on alpha, eng and admin: 4.5 ms against 1.1 ms per switch, median).
 *  SC-02 - the web kernel changes the siteaccess once per request, with the matched one
 *
 * No database: the files are read.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class eZSiteAccessSwitchCostTest extends PHPUnit\Framework\TestCase
{
    private static function read( $path )
    {
        $file = dirname( __DIR__, 4 ) . '/' . $path;
        if ( !is_file( $file ) )
            self::markTestSkipped( "$path is not in this checkout" );
        return (string)file_get_contents( $file );
    }

    /** SC-01 */
    public function testTheVelocityWarmUpForgetsTheCurrentSiteAccess()
    {
        $source = self::read( 'kernel/private/classes/commands/velocity-warmup.php' );
        $start = strpos( $source, '$clearPrefixes = array(' );
        $this->assertNotFalse( $start );
        $list = substr( $source, $start, strpos( $source, ');', $start ) - $start );
        $this->assertStringContainsString( "'eZCurrentAccess'", $list );
        // and the list is applied to every global of the worker's snapshot
        $this->assertMatchesRegularExpression( '/foreach \(array_keys\(\$GLOBALS\) as \$__g\).*?unset\(\$GLOBALS\[\$__g\]\);/s', $source );
    }

    /** SC-02 */
    public function testTheWebKernelChangesTheSiteAccessOnce()
    {
        $source = self::read( 'kernel/private/classes/ezpkernelweb.php' );
        $start = strpos( $source, '// Use injected siteaccess if available or match it internally.' );
        $this->assertNotFalse( $start );
        $init = substr( $source, $start, 3000 );
        $this->assertSame( 1, substr_count( $init, 'eZSiteAccess::change(' ) );
        $this->assertSame( 0, substr_count( $init, 'eZSiteAccess::load(' ) );
    }
}
