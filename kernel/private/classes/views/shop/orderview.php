<?php
/**
 * The code of kernel/shop/orderview.php, moved into a class (#207 stage 1). The file kernel/shop/orderview.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/shop/orderview.php:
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

class Orderview extends \Exponential\Runnable\ModuleView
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

        $OrderID = $Params['OrderID'];
        $module = $Params['Module'];

        // staff with shop/administrate; a customer with shop/buy their own order, or, signed out, the order this
        // session just made: expShopWebSteps, which the API's session end point (accountForms.shop) asks too
        $step = \expShopWebSteps::orderView( $OrderID, \eZUser::currentUser(), \eZHTTPTool::instance() );
        if ( $step['kind'] === 'error' )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( $step['error'], 'kernel' ) );
        }
        $tpl = \eZTemplate::factory();
        $tpl->setVariable( "order", $step['order'] );

        $Result = array();
        $Result['content'] = $tpl->fetch( "design:shop/orderview.tpl" );
        $Result['path'] = $step['path'];

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
