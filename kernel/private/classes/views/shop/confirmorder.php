<?php
/**
 * The code of kernel/shop/confirmorder.php, moved into a class (#207 stage 1). The file kernel/shop/confirmorder.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/shop/confirmorder.php:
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

class Confirmorder extends \Exponential\Runnable\ModuleView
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

        $http = \eZHTTPTool::instance();
        $module = $Params['Module'];


        $tpl = \eZTemplate::factory();
        $tpl->setVariable( "module_name", 'shop' );

        // The temporary order of the session: without one back to the basket, and an order already confirmed is
        // not confirmed again (the session keeps MyTemporaryOrderID after checkout, so the Back button, a bookmark
        // or a second tab came here and ran the confirm order operation on the finished order once more). The
        // steps are expShopWebSteps, which the API's session end point (accountForms.shop) runs too.
        $step = \expShopWebSteps::confirmOrderOrder( $http );
        if ( $step['kind'] === 'redirect' )
        {
            $module->redirectTo( $step['redirect'] );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }
        $order = $step['order'];

        if ( $http->hasPostVariable( "ConfirmOrderButton" ) )
        {
            $order->detachProductCollection();
            $ini = \eZINI::instance();
            if ( $ini->variable( 'ShopSettings', 'ClearBasketOnCheckout' ) == 'enabled' )
            {
                $basket = \eZBasket::currentBasket();
                $basket->remove();
            }
            $module->redirectTo( '/shop/checkout/' );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        if ( $http->hasPostVariable( "CancelButton" ) )
        {
            $order->purge( /*$removeCollection = */ false );
            $module->redirectTo( '/shop/' . \eZBasket::viewName() . '/' );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        // the basket's prices, then the shop's confirm order operation (shipping, discounts, other workflows)
        $step = \expShopWebSteps::confirmOrderPrepare( $order );
        switch ( $step['kind'] )
        {
            case 'redirect':
                $module->redirectTo( $step['redirect'] );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            case 'order':
                $tpl->setVariable( "order", $step['order'] );
                $Result = array();
                $Result['content'] = $tpl->fetch( "design:shop/confirmorder.tpl" );
                $Result['path'] = $step['path'];
                break;
            case 'content':
                $Result = array();
                $Result['content'] = $step['content'];
                if ( isset( $step['path'] ) )
                    $Result['path'] = $step['path'];
                break;
        }

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
