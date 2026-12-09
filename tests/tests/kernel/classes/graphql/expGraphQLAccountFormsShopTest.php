<?php
/**
 * The checkout pages of the account forms (accountForms.shop: shop/userregister, confirmorder, checkout, orderview):
 * answered on the session end point only, each null when the user may not open the page, and the pure answers of
 * the source (the form's values, the country groups, an order's customer, a workflow's page, the path). No database,
 * no session: a source of fixed answers.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expGraphQLAccountFormsExtensionTest.php';

class expGraphQLTestShopFormsSource extends expGraphQLTestAccountFormsSource
{
    /** @var string[] the pages the user may open */
    public $open = array( 'shop/userregister', 'shop/confirmorder', 'shop/checkout', 'shop/orderview' );

    /** @var string[] the steps that ran */
    public $ran = array();

    public function canOpen( $uri ) { return in_array( $uri, $this->open, true ); }

    public function shopAccountForm( eZUser $user )
    {
        $this->ran[] = 'account';
        return self::accountFormAnswer( array( 'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com', 'place' => 'Springfield', 'country' => 'Norway' ),
            array( array( 'label' => 'Most used countries', 'countries' => array( array( 'Alpha2' => 'NO', 'Name' => 'Norway' ) ) ),
                   array( 'label' => 'All countries', 'countries' => array( array( 'Alpha2' => 'NO', 'Name' => 'Norway', 'Repeated' => true ),
                                                                            array( 'Alpha2' => 'SE', 'Name' => 'Sweden' ) ) ) ) );
    }

    public function shopConfirmOrder()
    {
        $this->ran[] = 'confirmOrder';
        return array( 'kind' => 'order', 'redirect' => null, 'html' => null, 'path' => array( 'Confirm order' ),
                      'order' => array( 'id' => 7, 'orderNr' => 0, 'statusName' => 'Pending',
                                        'account' => self::orderAccountAnswer( array( 'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com',
                                                                                      'street1' => 'Main street 1', 'street2' => '', 'zip' => '1234', 'place' => 'Springfield',
                                                                                      'state' => '', 'country' => 'Norway', 'comment' => '' ) ),
                                        'productItems' => array( array( 'id' => 70, 'name' => 'Test product', 'urlAlias' => 'test-product-qa', 'count' => '2', 'vat' => '25',
                                                                        'discount' => '0', 'priceIncVat' => '$10.00', 'totalPriceExVat' => '$16.00', 'totalPriceIncVat' => '$20.00',
                                                                        'options' => array( array( 'name' => 'Size', 'value' => 'L', 'price' => '$1.00' ) ) ) ),
                                        'orderItems' => array( array( 'description' => 'Shipping', 'priceExVat' => '$4.00', 'priceIncVat' => '$5.00' ) ),
                                        'productTotalExVat' => '$16.00', 'productTotalIncVat' => '$20.00', 'totalExVat' => '$20.00', 'totalIncVat' => '$25.00',
                                        'history' => array() ) );
    }

    public function shopCheckout()
    {
        $this->ran[] = 'checkout';
        return array( 'kind' => 'redirect', 'redirect' => '/react/shop/orderview/7', 'html' => null, 'path' => array(), 'order' => null );
    }

    public function shopOrderView( $orderId, eZUser $user )
    {
        $this->ran[] = 'orderView:' . $orderId;
        return array( 'kind' => 'error', 'redirect' => null, 'html' => 'denied', 'path' => array(), 'order' => null );
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLAccountFormsShopTest extends PHPUnit\Framework\TestCase
{
    const QUERY = '{ accountForms { shop {
        account { firstName lastName email street1 street2 zip city state phone country comment countryGroups { label countries { alpha2 name repeated } } }
        confirmOrder { kind redirect html path order { id orderNr statusName account { firstName lastName city country } productItems { id name urlAlias count vat discount priceIncVat totalPriceExVat totalPriceIncVat options { name value price } }
                       orderItems { description priceExVat priceIncVat } productTotalExVat productTotalIncVat totalExVat totalIncVat history { modified statusName } } }
        checkout { kind redirect }
        orderView(orderId: 7) { kind html order { id } } } } }';

    public static function setUpBeforeClass(): void
    {
        expGraphQLAccountFormsExtensionTest::setUpBeforeClass();
    }

    protected static function query( $query, expGraphQLTestShopFormsSource $source, $sessionEndpoint, $authMode = expGraphQLContext::AUTH_SESSION )
    {
        $catalogue = expGraphQLClassCatalogue::filtered( array(), array() );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ), array( new expGraphQLAccountFormsExtension( $source ) ) );
        $context = new expGraphQLContext( new eZUser( array( 'contentobject_id' => 42, 'login' => 'jane' ) ), $authMode, new expGraphQLTestRepository( $catalogue, array() ) );
        $context->sessionEndpoint = $sessionEndpoint;
        return ( new expGraphQLServer( $builder ) )->execute( $query, null, null, $context );
    }

    public function testTheSessionEndPointAnswersEveryCheckoutPage()
    {
        $source = new expGraphQLTestShopFormsSource();
        $answer = self::query( self::QUERY, $source, true );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $shop = $answer['data']['accountForms']['shop'];
        $this->assertSame( array( 'firstName' => 'Jane', 'lastName' => 'Doe', 'email' => 'jane@example.com', 'street1' => '', 'street2' => '', 'zip' => '',
                                  'city' => 'Springfield', 'state' => '', 'phone' => '', 'country' => 'Norway', 'comment' => '' ),
                           array_diff_key( $shop['account'], array( 'countryGroups' => 1 ) ) );
        $this->assertSame( array( array( 'label' => 'Most used countries', 'countries' => array( array( 'alpha2' => 'NO', 'name' => 'Norway', 'repeated' => false ) ) ),
                                  array( 'label' => 'All countries', 'countries' => array( array( 'alpha2' => 'NO', 'name' => 'Norway', 'repeated' => true ),
                                                                                           array( 'alpha2' => 'SE', 'name' => 'Sweden', 'repeated' => false ) ) ) ),
                           $shop['account']['countryGroups'] );
        $this->assertSame( 'order', $shop['confirmOrder']['kind'] );
        $this->assertSame( array( 'Confirm order' ), $shop['confirmOrder']['path'] );
        $this->assertSame( array( 'firstName' => 'Jane', 'lastName' => 'Doe', 'city' => 'Springfield', 'country' => 'Norway' ), $shop['confirmOrder']['order']['account'] );
        $this->assertSame( '$20.00', $shop['confirmOrder']['order']['productItems'][0]['totalPriceIncVat'] );
        $this->assertSame( 'test-product-qa', $shop['confirmOrder']['order']['productItems'][0]['urlAlias'] );
        $this->assertSame( array( array( 'name' => 'Size', 'value' => 'L', 'price' => '$1.00' ) ), $shop['confirmOrder']['order']['productItems'][0]['options'] );
        $this->assertSame( array( 'kind' => 'redirect', 'redirect' => '/react/shop/orderview/7' ), $shop['checkout'] );
        $this->assertSame( array( 'kind' => 'error', 'html' => 'denied', 'order' => null ), $shop['orderView'] );
        $this->assertSame( array( 'account', 'confirmOrder', 'checkout', 'orderView:7' ), $source->ran );
    }

    public function testNoOtherEndPointAnswersNorRunsAStep()
    {
        foreach ( array( expGraphQLContext::AUTH_TOKEN, expGraphQLContext::AUTH_API_KEY, expGraphQLContext::AUTH_ANONYMOUS ) as $mode )
        {
            $source = new expGraphQLTestShopFormsSource();
            $answer = self::query( self::QUERY, $source, false, $mode );
            $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
            $this->assertNull( $answer['data']['accountForms'], $mode );
            $this->assertSame( array(), $source->ran, $mode );
        }
    }

    public function testAPageTheUserMayNotOpenIsNullAndItsStepsDoNotRun()
    {
        $source = new expGraphQLTestShopFormsSource();
        $source->open = array( 'shop/userregister' );
        $answer = self::query( self::QUERY, $source, true );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $shop = $answer['data']['accountForms']['shop'];
        $this->assertNotNull( $shop['account'] );
        $this->assertNull( $shop['confirmOrder'] );
        $this->assertNull( $shop['checkout'] );
        $this->assertNull( $shop['orderView'] );
        $this->assertSame( array( 'account' ), $source->ran );
    }

    public function testTheCustomerOfAnOrderFallsBackToPlaceForTheCity()
    {
        $this->assertNull( expGraphQLAccountFormsSource::orderAccountAnswer( null ) );
        $account = expGraphQLAccountFormsSource::orderAccountAnswer( array( 'first_name' => 'A', 'place' => 'Oldtown', 'city' => '' ) );
        $this->assertSame( 'Oldtown', $account['city'] );
        $this->assertSame( '', $account['phone'] );
        $account = expGraphQLAccountFormsSource::orderAccountAnswer( array( 'city' => 'Newtown', 'place' => 'Oldtown', 'phone' => '555' ) );
        $this->assertSame( 'Newtown', $account['city'] );
        $this->assertSame( '555', $account['phone'] );
    }

    public function testThePathTextsAndAWorkflowsPage()
    {
        $this->assertSame( array( 'Order list', 'Order #12' ),
                           expGraphQLAccountFormsSource::pathTexts( array( array( 'url' => 'shop/orderlist', 'text' => 'Order list' ), array( 'url' => false, 'text' => 'Order #12' ), 'junk' ) ) );
        $this->assertSame( array( 'kind' => 'content', 'content' => '<p>Pay</p>', 'path' => array( array( 'text' => 'Payment' ) ) ),
                           expShopWebSteps::operationContent( array( 'content' => '<p>Pay</p>', 'path' => array( array( 'text' => 'Payment' ) ) ) ) );
        $this->assertSame( array( 'kind' => 'content', 'content' => 'plain' ), expShopWebSteps::operationContent( 'plain' ) );
        $this->assertSame( array( 'kind' => 'content', 'content' => false ), expShopWebSteps::operationContent( array() ) );
    }

    public function testARedirectIsSetAsTheViewsRedirectToSetsIt()
    {
        // the PHP view's Location has no trailing slash (redirectTo() takes it off): the API's redirect must not either
        $this->assertSame( array( '/shop/cart', false ), eZModule::redirectTarget( '/shop/cart/' ) );
        $this->assertSame( array( '/shop/orderview/12', false ), eZModule::redirectTarget( '/shop/orderview/12//' ) );
        $this->assertSame( array( '/', false ), eZModule::redirectTarget( '/' ) );
        $this->assertSame( array( '/', false ), eZModule::redirectTarget( '///' ) );
        $this->assertSame( array( '', false ), eZModule::redirectTarget( null ) );
        // the redirect rules refuse what the view would answer with 403
        list( , $reason ) = eZModule::redirectTarget( 'javascript:alert(1)' );
        $this->assertNotFalse( $reason );
        $this->assertNull( ( new expGraphQLAccountFormsSource() )->redirectAddress( 'javascript:alert(1)' ) );
    }

    public function testAStepAnswerOfTheSource()
    {
        $source = new expGraphQLAccountFormsSource();
        $this->assertSame( array( 'kind' => 'empty', 'redirect' => null, 'html' => null, 'order' => null, 'path' => array() ), $source->stepAnswer( array( 'kind' => 'empty' ) ) );
        $this->assertSame( 'notFound', $source->stepAnswer( array( 'kind' => 'error', 'error' => eZError::KERNEL_NOT_AVAILABLE ) )['html'] );
        $this->assertSame( 'denied', $source->stepAnswer( array( 'kind' => 'error', 'error' => eZError::KERNEL_ACCESS_DENIED ) )['html'] );
        $this->assertSame( '', $source->stepAnswer( array( 'kind' => 'content', 'content' => false ) )['html'] );
        // an order that is gone answers an empty page, never an error
        $this->assertSame( 'empty', $source->stepAnswer( array( 'kind' => 'order', 'order' => null ) )['kind'] );
    }
}
