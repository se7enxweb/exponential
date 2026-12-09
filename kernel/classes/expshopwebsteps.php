<?php
/**
 * The checkout steps of the shop's web pages (shop/userregister, shop/confirmorder, shop/checkout, shop/orderview) as
 * they run when a visitor opens them: what each view reads from the session, which shop operations it runs, and
 * where it sends the visitor. The PHP views and the session end point of the GraphQL API (accountForms.shop, for a
 * design that draws these pages itself, such as react_media) both call these, so a page drawn either way runs exactly
 * the same steps: the same basket price update, the same confirm order and checkout operations with their workflows,
 * the same session variables and the same redirects.
 *
 * Every step returns an array with 'kind':
 *   redirect  'redirect' is the address to send the visitor to (as $module->redirectTo() takes it)
 *   order     'order' is the eZOrder the page shows (confirmorder, orderview)
 *   template  the page is 'template' (a design: template name) drawn with 'variables'
 *   content   'content' is the page's content as a workflow gave it, 'path' its path when it gave one
 *   empty     nothing to show (the view's result is empty)
 *   error     'error' is the eZError kernel code the view answers with (orderview)
 * The POST actions of the forms (Store, Confirm, Cancel) stay in the views.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expShopWebSteps
{
    /**
     * The values shop/userregister fills its form with before anything is posted: the name and e-mail address of a
     * signed-in user, and the address of their latest active order.
     *
     * @param eZUser $user
     * @return array first_name, last_name, email, street1, street2, zip, place, phone, state, country, comment
     */
    public static function accountFormValues( eZUser $user )
    {
        $values = array( 'first_name' => '', 'last_name' => '', 'email' => '', 'street1' => '', 'street2' => '', 'zip' => '',
                         'place' => '', 'phone' => '', 'state' => '', 'country' => '', 'comment' => '' );
        if ( $user->isRegistered() )
        {
            $userObject = $user->attribute( 'contentobject' );
            $userMap = $userObject->dataMap();
            $values['first_name'] = $userMap['first_name']->content();
            $values['last_name'] = $userMap['last_name']->content();
            $values['email'] = $user->attribute( 'email' );
        }

        // Initialize variables
        $orderList = eZOrder::activeByUserID( $user->attribute( 'contentobject_id' ) );
        if ( count( $orderList ) > 0 and $user->isRegistered() )
        {
            $accountInfo = $orderList[0]->accountInformation();
            $values['street1'] = $accountInfo['street1'];
            $values['street2'] = $accountInfo['street2'];
            $values['zip'] = $accountInfo['zip'];
            // orders made before the address line was renamed carry it as place
            $values['place'] = isset( $accountInfo['city'] ) && $accountInfo['city'] !== ''
                               ? $accountInfo['city'] : $accountInfo['place'];
            if ( isset( $accountInfo['phone'] ) )
                $values['phone'] = $accountInfo['phone'];
            $values['state'] = $accountInfo['state'];
            $values['country'] = $accountInfo['country'];
        }
        return $values;
    }

    /**
     * shop/confirmorder, first part: the temporary order of the session (MyTemporaryOrderID). Without one, back to
     * the basket; an order already confirmed is not confirmed again: its receipt for the buyer of this session, the
     * basket for anyone else (the session forgets the order either way).
     *
     * @param eZHTTPTool $http
     * @return array kind order (with 'order') or redirect
     */
    public static function confirmOrderOrder( eZHTTPTool $http )
    {
        $orderID = $http->sessionVariable( 'MyTemporaryOrderID' );
        $order = is_numeric( $orderID ) && (int)$orderID > 0 ? eZOrder::fetch( (int)$orderID ) : null;
        if ( !is_object( $order ) )
            return array( 'kind' => 'redirect', 'redirect' => '/shop/' . eZBasket::viewName() . '/' );

        if ( !$order->attribute( 'is_temporary' ) )
        {
            $http->removeSessionVariable( 'MyTemporaryOrderID' );
            if ( $http->hasSessionVariable( 'UserOrderID' ) && $http->sessionVariable( 'UserOrderID' ) == $order->attribute( 'id' ) )
                return array( 'kind' => 'redirect', 'redirect' => eZShopReceipt::linkURL( $order ) );
            return array( 'kind' => 'redirect', 'redirect' => '/shop/' . eZBasket::viewName() . '/' );
        }
        return array( 'kind' => 'order', 'order' => $order );
    }

    /**
     * shop/confirmorder, second part (the page itself, after the form's buttons): the basket's prices are updated
     * and the shop's confirm order operation runs (shipping, discounts and other workflows on the order).
     *
     * @param eZOrder $order the temporary order of confirmOrderOrder()
     * @return array kind order (the order as it is now), redirect, content (a workflow's page) or empty
     */
    public static function confirmOrderPrepare( eZOrder $order )
    {
        $basket = eZBasket::currentBasket();
        $basket->updatePrices();

        $operationResult = eZOperationHandler::execute( 'shop', 'confirmorder', array( 'order_id' => $order->attribute( 'id' ) ) );

        switch ( $operationResult['status'] )
        {
            case eZModuleOperationInfo::STATUS_CONTINUE:
            {
                if ( $operationResult != null &&
                     !isset( $operationResult['result'] ) &&
                     ( !isset( $operationResult['redirect_url'] ) || $operationResult['redirect_url'] == null ) )
                {
                    return array( 'kind' => 'order', 'order' => eZOrder::fetch( $order->attribute( 'id' ) ),
                                  'path' => array( array( 'url' => false, 'text' => ezpI18n::tr( 'kernel/shop', 'Confirm order' ) ) ) );
                }
            } break;

            case eZModuleOperationInfo::STATUS_HALTED:
            case eZModuleOperationInfo::STATUS_REPEAT:
            {
                if ( isset( $operationResult['redirect_url'] ) )
                    return array( 'kind' => 'redirect', 'redirect' => $operationResult['redirect_url'] );
                if ( isset( $operationResult['result'] ) )
                    return self::operationContent( $operationResult['result'] );
            } break;

            case eZModuleOperationInfo::STATUS_CANCELLED:
            {
                return array( 'kind' => 'content',
                              'content' => isset( $operationResult['result']['content'] )
                                           ? $operationResult['result']['content']
                                           : ezpI18n::tr( 'kernel/shop', "The confirm order operation was canceled. Try to checkout again." ),
                              'path' => array( array( 'url' => false, 'text' => ezpI18n::tr( 'kernel/shop', 'Confirm order' ) ) ) );
            }
        }
        return array( 'kind' => 'empty' );
    }

    /**
     * shop/checkout as the visitor opens it after Confirm: the shop's checkout operation runs on the temporary order
     * of the session (or waits up to 25 seconds for a payment gateway's callback), then the receipt, a workflow's
     * page, "check out again" or the cancelled checkout.
     *
     * @param eZHTTPTool $http
     * @return array kind redirect, content, template or empty
     */
    public static function checkout( eZHTTPTool $http )
    {
        $orderID = $http->sessionVariable( 'MyTemporaryOrderID' );
        // A visitor without a temporary order (a fresh session, a crawler, a second tab after the order was made):
        // no lookup, since id = '' is a type error on PostgreSQL
        $order = is_numeric( $orderID ) && (int)$orderID > 0 ? eZOrder::fetch( (int)$orderID ) : null;
        if ( !$order instanceof eZOrder )
            return array( 'kind' => 'empty' );

        $checkoutPath = array( array( 'url' => false, 'text' => ezpI18n::tr( 'kernel/shop', 'Checkout' ) ) );
        if ( $order->attribute( 'is_temporary' ) )
        {
            $paymentObj = eZPaymentObject::fetchByOrderID( $orderID );
            if ( $paymentObj != null )
            {
                $startTime = time();
                while ( ( time() - $startTime ) < 25 )
                {
                    eZDebug::writeDebug( "next iteration", "checkout" );
                    $order = eZOrder::fetch( $orderID );
                    if ( $order->attribute( 'is_temporary' ) == 0 )
                        break;
                    sleep( 2 );
                }
            }
            $order = eZOrder::fetch( $orderID );
            if ( $order->attribute( 'is_temporary' ) == 1 && $paymentObj == null )
            {
                $email = $order->accountEmail();
                $order->setAttribute( 'email', $email );
                $order->store();

                $http->setSessionVariable( "UserOrderID", $order->attribute( 'id' ) );

                // Audit (doc/eng-us/bc/6.0/audit.md, commerce.basket.checkout): items and total, never the address
                if ( class_exists( 'expAuditHook' ) )
                    expAuditHook::emit( 'commerce.basket.checkout', function () use ( $order ) {
                        return array( 'object' => array( 'type' => 'basket', 'id' => (int)$order->attribute( 'productcollection_id' ) ),
                                      'target' => array( 'type' => 'order', 'id' => (int)$order->attribute( 'id' ) ),
                                      'after' => array( 'items' => count( (array)$order->attribute( 'product_items' ) ),
                                                        'total' => (string)$order->attribute( 'total_inc_vat' ) ) );
                    } );

                $operationResult = eZOperationHandler::execute( 'shop', 'checkout', array( 'order_id' => $order->attribute( 'id' ) ) );
                switch ( $operationResult['status'] )
                {
                    case eZModuleOperationInfo::STATUS_HALTED:
                    case eZModuleOperationInfo::STATUS_REPEAT:
                    {
                        if ( isset( $operationResult['redirect_url'] ) )
                            return array( 'kind' => 'redirect', 'redirect' => $operationResult['redirect_url'] );
                        if ( isset( $operationResult['result'] ) )
                            return self::operationContent( $operationResult['result'] );
                    } break;

                    case eZModuleOperationInfo::STATUS_CANCELLED:
                        return array( 'kind' => 'template', 'template' => 'design:shop/cancelcheckout.tpl',
                                      'variables' => array( 'operation_result' => $operationResult ), 'path' => $checkoutPath );
                }
            }
            else if ( $order->attribute( 'is_temporary' ) == 0 )
            {
                $http->removeSessionVariable( "CheckoutAttempt" );
                return array( 'kind' => 'redirect', 'redirect' => eZShopReceipt::linkURLForID( $orderID ) );
            }
            else
            {
                // Get the attempt number and the order.
                $attempt = ( $http->hasSessionVariable( "CheckoutAttempt" ) ? $http->sessionVariable( "CheckoutAttempt" ) : 0 );
                $attemptOrderID = ( $http->hasSessionVariable( "CheckoutAttemptOrderID" ) ? $http->sessionVariable( "CheckoutAttemptOrderID" ) : 0 );

                // This attempt is for another order. So reset the attempt.
                if ( $attempt != 0 && $attemptOrderID != $orderID )
                    $attempt = 0;

                $http->setSessionVariable( "CheckoutAttempt", ++$attempt );
                $http->setSessionVariable( "CheckoutAttemptOrderID", $orderID );

                if ( $attempt < 4 )
                    return array( 'kind' => 'template', 'template' => 'design:shop/checkoutagain.tpl',
                                  'variables' => array( 'attempt' => $attempt, 'orderID' => $orderID ), 'path' => $checkoutPath );

                // Got no receipt or callback from the payment server.
                $http->removeSessionVariable( "CheckoutAttempt" );
                return array( 'kind' => 'template', 'template' => 'design:shop/cancelcheckout.tpl',
                              'variables' => array( 'ErrorCode' => 'NO_CALLBACK', 'OrderID' => $orderID ), 'path' => $checkoutPath );
            }
        }
        return array( 'kind' => 'redirect', 'redirect' => eZShopReceipt::linkURLForID( $orderID ) );
    }

    /**
     * shop/orderview: the order, when the user may see it: staff with shop/administrate; a customer with shop/buy
     * their own order, or, signed out, the order this session just made (UserOrderID).
     *
     * @param int $orderID
     * @param eZUser $user
     * @param eZHTTPTool $http
     * @return array kind order or error (eZError::KERNEL_NOT_AVAILABLE, eZError::KERNEL_ACCESS_DENIED)
     */
    public static function orderView( $orderID, eZUser $user, eZHTTPTool $http )
    {
        $order = eZOrder::fetch( $orderID );
        if ( !$order )
            return array( 'kind' => 'error', 'error' => eZError::KERNEL_NOT_AVAILABLE );

        $access = false;
        $accessToAdministrate = $user->hasAccessTo( 'shop', 'administrate' );
        $accessToBuy = $user->hasAccessTo( 'shop', 'buy' );
        if ( $accessToAdministrate['accessWord'] != 'no' )
        {
            $access = true;
        }
        else if ( $accessToBuy['accessWord'] != 'no' )
        {
            if ( $user->id() == eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ) )
                $access = $orderID == $http->sessionVariable( 'UserOrderID' );
            else
                $access = $order->attribute( 'user_id' ) == $user->id();
        }
        if ( !$access )
            return array( 'kind' => 'error', 'error' => eZError::KERNEL_ACCESS_DENIED );
        return array( 'kind' => 'order', 'order' => $order,
                      'path' => array( array( 'url' => 'shop/orderlist', 'text' => ezpI18n::tr( 'kernel/shop', 'Order list' ) ),
                                       array( 'url' => false, 'text' => ezpI18n::tr( 'kernel/shop', 'Order #%order_id', null, array( '%order_id' => $order->attribute( 'order_nr' ) ) ) ) ) );
    }

    /**
     * The page a workflow of an operation answered with (pure): its content, and its path when it gave one.
     *
     * @param mixed $result an operation result's 'result'
     * @return array kind content
     */
    public static function operationContent( $result )
    {
        $step = array( 'kind' => 'content', 'content' => false );
        if ( is_array( $result ) )
        {
            if ( isset( $result['content'] ) )
                $step['content'] = $result['content'];
            if ( isset( $result['path'] ) )
                $step['path'] = $result['path'];
        }
        else
        {
            $step['content'] = $result;
        }
        return $step;
    }
}
