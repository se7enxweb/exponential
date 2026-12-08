<?php
/**
 * The code of kernel/shop/customerorderview.php, moved into a class (#207 stage 1). The file kernel/shop/customerorderview.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 5a17c08bfc), Copyright (C) Mugo Web, GPL v2
 */
/*
 * The original header of kernel/shop/customerorderview.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Shop
{

class Customerorderview extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        // the visitor's own page (the session's basket, checkout, wish list or orders): never stored by a cache or
        // the site's service worker, under any siteaccess and engine alike
        header( 'Cache-Control: private, no-store' );

        $CustomerID = $Params['CustomerID'];
        $Email = $Params['Email'];
        $module = $Params['Module'];


        $http = \eZHTTPTool::instance();

        $tpl = \eZTemplate::factory();

        $Email = self::emailFromURL( $Email );
        $productList = \eZOrder::productList( $CustomerID, $Email );
        $orderList = \eZOrder::orderList( $CustomerID, $Email );

        $tpl->setVariable( "product_list", $productList );

        $tpl->setVariable( "order_list", $orderList );

        $Result = array();
        $Result['content'] = $tpl->fetch( "design:shop/customerorderview.tpl" );
        $path = array();
        $path[] = array( 'url' => '/shop/orderlist',
                         'text' => \ezpI18n::tr( 'kernel/shop', 'Order list' ) );
        $path[] = array( 'url' => false,
                         'text' => \ezpI18n::tr( 'kernel/shop', 'Customer order view' ) );
        $Result['path'] = $path;

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }

    /**
     * The customer's e-mail address from the path of shop/customerorderview/<user id>/<address>. The links
     * rawurlencode() the address, and the request URI is already decoded (twice, or once with [URLTranslator]
     * DecodeOnce=enabled), so it is not decoded again here: a third urldecode() turned "a+b@example.com" into
     * "a b@example.com". An address has no spaces, so a space is a "+" that one decoding too many changed (an
     * unencoded link, or the default double decoding).
     *
     * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 5a17c08bfc), Copyright (C) Mugo Web, GPL v2
     *
     * @param string|null $email the Email view parameter
     * @return string
     */
    public static function emailFromURL( $email )
    {
        return str_replace( ' ', '+', (string)$email );
    }
}

}
