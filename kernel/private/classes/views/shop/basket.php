<?php
/**
 * The code of kernel/shop/basket.php, moved into a class (#207 stage 1). The file kernel/shop/basket.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/shop/basket.php:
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

class Basket extends \Exponential\Runnable\ModuleView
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


        $basket = \eZBasket::currentBasket();
        $basket->updatePrices(); // Update the prices. Transaction not necessary.


        if ( $http->hasPostVariable( "ActionAddToBasket" ) )
        {
            $objectID = $http->postVariable( "ContentObjectID" );

            if ( $http->hasPostVariable( "Quantity" ) )
            {
                $quantity = (int)$http->postVariable( "Quantity" );
                if ( $quantity <= 0 )
                {
                    $quantity = 1;
                }
            }
            else
            {
                $quantity = 1;
            }

            if ( $http->hasPostVariable( 'eZOption' ) )
                $optionList = $http->postVariable( 'eZOption' );
            else
                $optionList = array();

            $fromPage = '';
            if ( $http->hasSessionVariable( 'LastAccessesURI' ) )
            {
                $fromPage = $http->sessionVariable( 'LastAccessesURI' );
            }
            else
            {
                $fromPage = \eZSys::serverVariable ( 'HTTP_REFERER', true );
            }
            $http->setSessionVariable( "FromPage", $fromPage );
            $http->setSessionVariable( "AddToBasket_OptionList_" . $objectID, $optionList );

            $module->redirectTo( "/shop/add/" . $objectID . "/" . $quantity );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        if ( $http->hasPostVariable( "RemoveProductItemButton" ) )
        {
            $itemCountList = $http->postVariable( "ProductItemCountList" );
            $itemIDList = $http->postVariable( "ProductItemIDList" );

            if ( is_array( $itemCountList ) && is_array( $itemIDList ) && count( $itemCountList ) == count( $itemIDList ) && is_object( $basket ) )
            {
                $productCollectionID = $basket->attribute( 'productcollection_id' );
                $removeItem = $http->postVariable( "RemoveProductItemButton" );
                if ( $http->hasPostVariable( "RemoveProductItemDeleteList" ) )
                    $itemList = $http->postVariable( "RemoveProductItemDeleteList" );
                else
                    $itemList = array();

                $i = 0;

                $db = \eZDB::instance();
                $db->begin();
                try
                {
                    $itemCountError = false;
                    foreach ( $itemIDList as $id )
                    {
                        $item = \eZProductCollectionItem::fetch( $id );
                        if ( is_object( $item ) && $item->attribute( 'productcollection_id' ) == $productCollectionID )
                        {
                            if ( is_numeric( $itemCountList[$i] ) and $itemCountList[$i] > 0 )
                            {
                                $item->setAttribute( "item_count", $itemCountList[$i] );
                                $item->store();
                            }
                            else
                            {
                                if ( ( is_numeric( $removeItem ) and $id != $removeItem ) or ( is_array( $itemList ) and !in_array( $id, $itemList ) ) )
                                    $itemCountError = true;
                            }
                        }
                        $i++;
                    }
                    if ( is_numeric( $removeItem )  )
                    {
                        $basket->removeItem( $removeItem );
                    }
                    else
                    {
                        foreach ( $itemList as $item )
                        {
                            $basket->removeItem( $item );
                        }
                    }

                    // Update shipping info after removing an item from the basket.
                    \eZShippingManager::updateShippingInfo( $basket->attribute( 'productcollection_id' ) );

                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();

                if ( $itemCountError )
                {
                    $module->redirectTo( $module->functionURI( \eZBasket::viewName() ) . "/(error)/invaliditemcount" );
                    return $this->viewResult( isset( $Result ) ? $Result : null, null );
                }

                $module->redirectTo( $module->functionURI( \eZBasket::viewName() ) . "/" );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }
        }

        if ( $http->hasPostVariable( "StoreChangesButton" ) )
        {
            $itemCountList = $http->postVariable( "ProductItemCountList" );
            $itemIDList = $http->postVariable( "ProductItemIDList" );

            // We should check item count, all itemcounts must be greater than 0
            foreach ( $itemCountList as $itemCount )
            {
                // If item count of product <= 0 we should show the error
                if ( !is_numeric( $itemCount ) or $itemCount < 0 )
                {
                    // Redirect to basket
                    $module->redirectTo( $module->functionURI( \eZBasket::viewName() ) . "/(error)/invaliditemcount" );
                    return $this->viewResult( isset( $Result ) ? $Result : null, null );
                }
            }

            $http->setSessionVariable( 'ProductItemCountList', $itemCountList );
            $http->setSessionVariable( 'ProductItemIDList', $itemIDList );

            $module->redirectTo( '/shop/updatebasket/' );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        if ( $http->hasPostVariable( "ContinueShoppingButton" ) )
        {
            $itemCountList = $http->hasPostVariable( "ProductItemCountList" ) ? $http->postVariable( "ProductItemCountList" ) : false;
            $itemIDList = $http->hasPostVariable( "ProductItemIDList" ) ? $http->postVariable( "ProductItemIDList" ) : false;
            if ( is_array( $itemCountList ) && is_array( $itemIDList ) && count( $itemCountList ) == count( $itemIDList ) && is_object( $basket ) )
            {
                $productCollectionID = $basket->attribute( 'productcollection_id' );

                $i = 0;

                $db = \eZDB::instance();
                $db->begin();
                try
                {
                    $itemCountError = false;
                    foreach ( $itemIDList as $id )
                    {
                        if ( !is_numeric( $itemCountList[$i] ) or $itemCountList[$i] <= 0 )
                        {
                            $itemCountError = true;
                        }
                        else
                        {
                            $item = \eZProductCollectionItem::fetch( $id );
                            if ( is_object( $item ) && $item->attribute( 'productcollection_id' ) == $productCollectionID )
                            {
                                $item->setAttribute( "item_count", $itemCountList[$i] );
                                $item->store();
                            }
                        }
                        $i++;
                    }
                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();
                if ( $itemCountError )
                {
                    // Redirect to basket
                    $module->redirectTo( $module->functionURI( \eZBasket::viewName() ) . "/(error)/invaliditemcount" );
                    return $this->viewResult( isset( $Result ) ? $Result : null, null );
                }
            }
            $fromURL = $http->sessionVariable( "FromPage" );
            $http->RemoveSessionVariable( "FromPage" );
            $module->redirectTo( $fromURL );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        $doCheckout = false;
        if ( $http->hasSessionVariable( 'DoCheckoutAutomatically' ) )
        {
            if ( $http->sessionVariable( 'DoCheckoutAutomatically' ) === true )
            {
                $doCheckout = true;
                $http->setSessionVariable( 'DoCheckoutAutomatically', false );
            }
        }

        $removedItems = array();

        if ( $http->hasPostVariable( "CheckoutButton" ) or ( $doCheckout === true ) )
        {
            if ( $http->hasPostVariable( "ProductItemIDList" ) )
            {
                $itemCountList = $http->postVariable( "ProductItemCountList" );

                $counteditems = 0;
                foreach ($itemCountList as $itemCount)
                {
                    $counteditems = $counteditems + $itemCount;
                }
                $zeroproduct = false;
                if ( $counteditems == 0 )
                {
                    $zeroproduct = true;
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $module->functionURI( \eZBasket::viewName() ) ) );
                }

                $itemIDList = $http->postVariable( "ProductItemIDList" );

                if ( is_array( $itemCountList ) && is_array( $itemIDList ) && count( $itemCountList ) == count( $itemIDList ) && is_object( $basket ) )
                {
                    $productCollectionID = $basket->attribute( 'productcollection_id' );
                    $db = \eZDB::instance();
                    $db->begin();
                    try
                    {

                        for ( $i = 0, $itemCountError = false; $i < count( $itemIDList ); ++$i )
                        {
                            // If item count of product <= 0 we should show the error
                            if ( !is_numeric( $itemCountList[$i] ) or $itemCountList[$i] <= 0 )
                            {
                                $itemCountError = true;
                                continue;
                            }
                            $item = \eZProductCollectionItem::fetch( $itemIDList[$i] );
                            if ( is_object( $item ) && $item->attribute( 'productcollection_id' ) == $productCollectionID )
                            {
                                $item->setAttribute( "item_count", $itemCountList[$i] );
                                $item->store();
                            }
                        }
                    }
                    catch ( \Throwable $e )
                    {
                        // nothing of a transaction that failed half way is committed by a later commit()
                        if ( $db->transactionCounter() > 0 )
                            $db->rollback();
                        throw $e;
                    }
                    $db->commit();
                    if ( $itemCountError )
                    {
                        // Redirect to basket
                        $module->redirectTo( $module->functionURI( \eZBasket::viewName() ) . "/(error)/invaliditemcount" );
                        return $this->viewResult( isset( $Result ) ? $Result : null, null );
                    }
                }
            }

            // Fetch the shop account handler
            $accountHandler = \eZShopAccountHandler::instance();

            // Do we have all the information we need to start the checkout
            if ( !$accountHandler->verifyAccountInformation() )
            {
                // Fetches the account information, normally done with a redirect
                $accountHandler->fetchAccountInformation( $module );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }
            else
            {
                // Creates an order and redirects
                $basket = \eZBasket::currentBasket();
                $productCollectionID = $basket->attribute( 'productcollection_id' );

                $verifyResult = \eZProductCollection::verify( $productCollectionID  );

                $db = \eZDB::instance();
                $db->begin();
                try
                {
                    $basket->updatePrices();

                    if ( $verifyResult === true )
                    {
                        $order = $basket->createOrder();
                        $order->setAttribute( 'account_identifier', "default" );
                        $order->store();

                        $http->setSessionVariable( 'MyTemporaryOrderID', $order->attribute( 'id' ) );

                        $db->commit();
                        $module->redirectTo( '/shop/confirmorder/' );
                        return $this->viewResult( isset( $Result ) ? $Result : null, null );
                    }
                    else
                    {
                        $basket = \eZBasket::currentBasket();
                        $removedItems = array();
                        foreach ( $itemList as $item )
                        {
                            $removedItems[] = $item;
                            $basket->removeItem( $item->attribute( 'id' ) );
                        }
                    }
                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();
            }
        }
        $basket = \eZBasket::currentBasket();

        $tpl = \eZTemplate::factory();
        if ( isset( $Params['Error'] ) )
        {
            $tpl->setVariable( 'error', $Params['Error'] );
            if ( $Params['Error'] == 'options' )
            {
                $tpl->setVariable( 'error_data', $http->sessionVariable( 'BasketError') );
                $http->removeSessionVariable( 'BasketError');
            }
        }
        $tpl->setVariable( "removed_items", $removedItems);
        $tpl->setVariable( "basket", $basket );
        $tpl->setVariable( "module_name", 'shop' );
        $tpl->setVariable( "vat_is_known", $basket->isVATKnown() );


        // Add shipping cost to the total items price and store the sum to corresponding template vars.
        $shippingInfo = \eZShippingManager::getShippingInfo( $basket->attribute( 'productcollection_id' ) );
        if ( $shippingInfo !== null )
        {
            // to make backwards compability with old version, allways set the cost inclusive vat.
            if ( ( isset( $shippingInfo['is_vat_inc'] ) and $shippingInfo['is_vat_inc'] == 0 ) or
                 !isset( $shippingInfo['is_vat_inc'] ) )
            {
                $additionalShippingValues = \eZShippingManager::vatPriceInfo( $shippingInfo );
                $shippingInfo['cost'] = $additionalShippingValues['total_shipping_inc_vat'];
                $shippingInfo['is_vat_inc'] = 1;
            }

            $totalIncShippingExVat  = $basket->attribute( 'total_ex_vat'  ) + $shippingInfo['cost'];
            $totalIncShippingIncVat = $basket->attribute( 'total_inc_vat' ) + $shippingInfo['cost'];

            $tpl->setVariable( 'shipping_info', $shippingInfo );
            $tpl->setVariable( 'total_inc_shipping_ex_vat', $totalIncShippingExVat );
            $tpl->setVariable( 'total_inc_shipping_inc_vat', $totalIncShippingIncVat );
        }

        $Result = array();
        // Templates post back to the basket page, so they need the configured view
        // name as well; the form action is a URI and must follow the setting.
        $tpl->setVariable( 'basket_view_name', \eZBasket::viewName() );

        // The template follows the configured view name too, so a shop served at
        // /shop/cart/ renders shop/cart.tpl and can be styled separately. The
        // shipped cart.tpl includes basket.tpl, so a design that only overrides
        // shop/basket.tpl still applies.
        $Result['content'] = $tpl->fetch( 'design:shop/' . \eZBasket::viewTemplate() . '.tpl' );
        // The breadcrumb follows the configured view name, so a site served at
        // /shop/cart/ does not label the page Basket. Both strings stay translatable
        // in their own right.
        $Result['path'] = array( array( 'url' => false,
                                        'text' => \eZBasket::viewName() === 'cart'
                                                  ? \ezpI18n::tr( 'kernel/shop', 'Cart' )
                                                  : \ezpI18n::tr( 'kernel/shop', 'Basket' ) ) );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
