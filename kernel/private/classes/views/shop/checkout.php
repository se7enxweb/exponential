<?php
/**
 * The code of kernel/shop/checkout.php, moved into a class (#207 stage 1). The file kernel/shop/checkout.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/shop/checkout.php:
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

class Checkout extends \Exponential\Runnable\ModuleView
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

        // The shop's checkout operation on the temporary order of the session (or the wait for a payment gateway's
        // callback), then the receipt, a workflow's page, "check out again" or the cancelled checkout. The steps are
        // expShopWebSteps, which the API's session end point (accountForms.shop) runs too.
        $step = \expShopWebSteps::checkout( $http );
        switch ( $step['kind'] )
        {
            case 'redirect':
                $module->redirectTo( $step['redirect'] );
                break;
            case 'content':
                $Result = array();
                if ( isset( $step['path'] ) )
                    $Result['path'] = $step['path'];
                $Result['content'] = $step['content'];
                break;
            case 'template':
                $tpl = \eZTemplate::factory();
                foreach ( $step['variables'] as $name => $value )
                    $tpl->setVariable( $name, $value );
                $Result = array();
                $Result['content'] = $tpl->fetch( $step['template'] );
                $Result['path'] = $step['path'];
                break;
        }

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
