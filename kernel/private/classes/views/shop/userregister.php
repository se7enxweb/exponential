<?php
/**
 * The code of kernel/shop/userregister.php, moved into a class (#207 stage 1). The file kernel/shop/userregister.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/shop/userregister.php:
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

class Userregister extends \Exponential\Runnable\ModuleView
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

        if ( $module->isCurrentAction( 'Cancel' ) )
        {
            $module->redirectTo( '/shop/' . \eZBasket::viewName() . '/' );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        $user = \eZUser::currentUser();

        $firstName = '';
        $lastName = '';
        $email = '';
        if ( $user->isRegistered() )
        {
            $userObject = $user->attribute( 'contentobject' );
            $userMap = $userObject->dataMap();
            $firstName = $userMap['first_name']->content();
            $lastName = $userMap['last_name']->content();
            $email = $user->attribute( 'email' );
        }

        // Initialize variables
        $street1 = $street2 = $zip = $place = $state = $country = $comment = $phone = '';


        // Check if user has an earlier order, copy order info from that one
        $orderList = \eZOrder::activeByUserID( $user->attribute( 'contentobject_id' ) );
        if ( count( $orderList ) > 0 and  $user->isRegistered() )
        {
            $accountInfo = $orderList[0]->accountInformation();
            $street1 = $accountInfo['street1'];
            $street2 = $accountInfo['street2'];
            $zip = $accountInfo['zip'];
            // The handler returns the address under both names; prefer the current
            // one and fall back for orders stored before the rename.
            $place = isset( $accountInfo['city'] ) && $accountInfo['city'] !== ''
                     ? $accountInfo['city'] : $accountInfo['place'];
            if ( isset( $accountInfo['phone'] ) )
                $phone = $accountInfo['phone'];
            $state = $accountInfo['state'];
            $country = $accountInfo['country'];
        }

        $tpl->setVariable( "input_error", false );
        if ( $module->isCurrentAction( 'Store' ) )
        {
            $inputIsValid = true;
            $firstName = $http->postVariable( "FirstName" );
            if ( trim( $firstName ) == "" )
                $inputIsValid = false;
            $lastName = $http->postVariable( "LastName" );
            if ( trim( $lastName ) == "" )
                $inputIsValid = false;
            $email = $http->postVariable( "EMail" );
            if ( ! \eZMail::validate( $email ) )
                $inputIsValid = false;

            // Line 1 is the address; line 2 is the optional extra. The shipped code
            // had this the wrong way round - it required Street2 and ignored Street1,
            // so a form filled in the obvious way, with line 1 only, could not be
            // submitted and gave no clue why. The stray indentation on that if
            // suggests it was never meant to hang off Street2 at all.
            $street1 = $http->postVariable( "Street1" );
            if ( trim( $street1 ) == "" )
                $inputIsValid = false;
            $street2 = $http->postVariable( "Street2" );

            $zip = $http->postVariable( "Zip" );
            if ( trim( $zip ) == "" )
                $inputIsValid = false;
            // The field was renamed from Place to City. Accept either so a form that
            // has not been updated keeps posting successfully.
            $place = $http->hasPostVariable( "City" )
                     ? $http->postVariable( "City" )
                     : $http->postVariable( "Place" );
            if ( trim( $place ) == "" )
                $inputIsValid = false;
            // Phone is required only when the form actually offers it. The shipped
            // shop/userregister.tpl in design/standard, design/admin, ezwebin and
            // ezdemo has no Phone input, so requiring it unconditionally would make
            // those forms impossible to submit.
            $phone = '';
            if ( $http->hasPostVariable( "Phone" ) )
            {
                $phone = $http->postVariable( "Phone" );
                if ( trim( $phone ) == "" )
                    $inputIsValid = false;
            }
            $state = $http->postVariable( "State" );
            $country = $http->postVariable( "Country" );
            if ( trim( $country ) == "" )
                $inputIsValid = false;

            $comment = $http->postVariable( "Comment" );

            if ( $inputIsValid == true )
            {
                // Check for validation
                $basket = \eZBasket::currentBasket();

                $db = \eZDB::instance();
                $db->begin();
                try
                {
                    $order = $basket->createOrder();

                    $doc = new \DOMDocument( '1.0', 'utf-8' );

                    $root = $doc->createElement( "shop_account" );
                    $doc->appendChild( $root );

                    $firstNameNode = $doc->createElement( "first-name", $firstName );
                    $root->appendChild( $firstNameNode );

                    $lastNameNode = $doc->createElement( "last-name", $lastName );
                    $root->appendChild( $lastNameNode );

                    $emailNode = $doc->createElement( "email", $email );
                    $root->appendChild( $emailNode );

                    $street1Node = $doc->createElement( "street1", $street1 );
                    $root->appendChild( $street1Node );

                    $street2Node = $doc->createElement( "street2", $street2 );
                    $root->appendChild( $street2Node );

                    $zipNode = $doc->createElement( "zip", $zip );
                    $root->appendChild( $zipNode );

                    // Stored as <city>; eZUserShopAccountHandler reads <place> too, so
                    // orders written before the rename still render.
                    $placeNode = $doc->createElement( "city", $place );
                    $root->appendChild( $placeNode );

                    $stateNode = $doc->createElement( "state", $state );
                    $root->appendChild( $stateNode );

                    $countryNode = $doc->createElement( "country", $country );
                    $root->appendChild( $countryNode );

                    $phoneNode = $doc->createElement( "phone", $phone );
                    $root->appendChild( $phoneNode );

                    $commentNode = $doc->createElement( "comment", $comment );
                    $root->appendChild( $commentNode );

                    $xmlString = $doc->saveXML();

                    $order->setAttribute( 'data_text_1', $xmlString );
                    $order->setAttribute( 'account_identifier', "ez" );

                    $order->setAttribute( 'ignore_vat', 0 );

                    $order->store();
                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();
                \eZShopFunctions::setPreferredUserCountry( $country );
                $http->setSessionVariable( 'MyTemporaryOrderID', $order->attribute( 'id' ) );

                $module->redirectTo( '/shop/confirmorder/' );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }
            else
            {
                $tpl->setVariable( "input_error", true );
            }
        }

        $tpl->setVariable( "first_name", $firstName );
        $tpl->setVariable( "last_name", $lastName );
        $tpl->setVariable( "email", $email );

        $tpl->setVariable( "street1", $street1 );
        $tpl->setVariable( "street2", $street2 );
        $tpl->setVariable( "zip", $zip );
        $tpl->setVariable( "place", $place );
        $tpl->setVariable( "city", $place );
        $tpl->setVariable( "phone", $phone );
        $tpl->setVariable( "state", $state );
        $tpl->setVariable( "country", $country );
        $tpl->setVariable( "comment", $comment );

        $Result = array();
        $Result['content'] = $tpl->fetch( "design:shop/userregister.tpl" );
        $Result['path'] = array( array( 'url' => false,
                                        'text' => \ezpI18n::tr( 'kernel/shop', 'Enter account information' ) ) );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
