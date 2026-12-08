<?php
/**
 * The shop's pages of a visitor (the session's basket, the checkout, the wish list, the orders) answer
 * Cache-Control: private, no-store, so no cache and no service worker keeps them. The kernel's default
 * (no-cache, must-revalidate) let the site's service worker store them under a siteaccess in the path, and replay
 * the stored copy after each post of the basket and the checkout: the buttons seemed to do nothing. Only PHP's
 * session limiter had added no-store where the engine let its headers through.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('shop')]
class expShopPersonalPagesNoStoreTest extends PHPUnit\Framework\TestCase
{
    public static function views()
    {
        $views = array();
        foreach ( array( 'basket', 'checkout', 'confirmorder', 'userregister', 'register', 'wishlist', 'orderview', 'customerorderview', 'myorders' ) as $view )
            $views[$view] = array( $view );
        return $views;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('views')]
    public function testTheVisitorsShopPageIsNeverStored( $view )
    {
        $file = dirname( __DIR__, 4 ) . '/kernel/private/classes/views/shop/' . $view . '.php';
        $source = file_get_contents( $file );
        $this->assertNotFalse( $source, $file );
        $this->assertMatchesRegularExpression( '/public function run\( array \$scope \)\s*\{.*?header\( \'Cache-Control: private, no-store\' \);/s', $source,
                                               'the header is sent at the start of the view, before any redirect or result' );
        $run = strpos( $source, 'public function run(' );
        $header = strpos( $source, "header( 'Cache-Control: private, no-store' );" );
        $first = strpos( $source, 'return ', $run );
        $this->assertLessThan( $first, $header, 'before the first answer of the view' );
    }
}

?>
