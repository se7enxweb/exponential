<?php
/**
 * The basket, checkout and wish list of the set commerce without a database (expApiBasket, expApiCommerceOperations):
 * basket tokens signed and checked, session keys derived and never the token, the current basket's key for one
 * request only, a basket's VAT groups, shipping and totals, the account XML of the shop's account handler read back,
 * and the operations' policies (shop/buy for the basket and the checkout, signed-in users for the wish list); the
 * basket of the web session through graphql/query (read with the session, changed with its form token as well).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiCommerceBasketTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        // expservices (shipped with the kernel) is an extension: its classes are not in the kernel's autoload
        if ( !class_exists( 'expCommerceExport' ) )
            require_once dirname( __DIR__, 5 ) . '/extension/expservices/classes/commerce/expcommerceexport.php';
    }

    protected function setUp(): void
    {
        expApiBasket::$key = str_repeat( 'b', 64 );
    }

    protected function tearDown(): void
    {
        expApiBasket::$key = null;
        eZBasket::setSessionKeyOverride( null );
        expApiOperationCatalogue::reset();
    }

    public function testTokens()
    {
        $token = expApiBasket::newToken();
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{32}\.[0-9a-f]{32}$/', $token );
        $id = expApiBasket::tokenId( $token );
        $this->assertSame( substr( $token, 0, 32 ), $id );
        $this->assertNull( expApiBasket::tokenId( $id . '.' . str_repeat( '0', 32 ) ), 'a forged signature' );
        $this->assertNull( expApiBasket::tokenId( 'nonsense' ) );
        $key = expApiBasket::tokenSessionKey( $id );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', $key );
        $this->assertNotSame( $id, $key, 'the session key is not the token' );
        $this->assertNotSame( $key, expApiBasket::userSessionKey( 14 ) );
        $this->assertSame( expApiBasket::userSessionKey( 14 ), expApiBasket::userSessionKey( 14 ) );
        $this->assertNotSame( expApiBasket::userSessionKey( 14 ), expApiBasket::userSessionKey( 15 ) );
        expApiBasket::$key = str_repeat( 'c', 64 );
        $this->assertNull( expApiBasket::tokenId( $token ), 'another key' );
    }

    public function testTheCurrentBasketKeyHoldsForOneRequest()
    {
        $this->assertNull( eZBasket::sessionKeyOverride() );
        eZBasket::setSessionKeyOverride( 'abc' );
        $this->assertSame( 'abc', eZBasket::sessionKeyOverride() );
        $saved = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? $_SERVER['REQUEST_TIME_FLOAT'] : null;
        $_SERVER['REQUEST_TIME_FLOAT'] = 12345.678;
        $this->assertNull( eZBasket::sessionKeyOverride(), 'the next request of a persistent worker' );
        if ( $saved === null )
            unset( $_SERVER['REQUEST_TIME_FLOAT'] );
        else
            $_SERVER['REQUEST_TIME_FLOAT'] = $saved;
    }

    public function testABasketAnswer()
    {
        $line = function ( $id, $vat, $inc, $ex, $count ) {
            return array( 'id' => $id, 'object_id' => 59, 'node_id' => 61, 'name' => 'P' . $id, 'count' => $count, 'unit_price' => $inc, 'is_vat_included' => true,
                          'vat_percent' => $vat, 'discount_percent' => 0.0, 'options' => array(), 'unit_inc_vat' => $inc, 'unit_ex_vat' => $ex,
                          'total_inc_vat' => $inc * $count, 'total_ex_vat' => $ex * $count );
        };
        $answer = expApiCommerceOperations::basketAnswer( array( $line( 1, 19.0, 119.0, 100.0, 2 ), $line( 2, 7.0, 10.7, 10.0, 1 ) ), 'EUR',
                                                         array( 'total_price_inc_vat' => 5.95, 'total_price_ex_vat' => 5.0 ), true, 0, 'tok' );
        $this->assertSame( 'tok', $answer['token'] );
        $this->assertSame( array( 19.0, 7.0 ), array_column( $answer['vat'], 'vatPercent' ) );
        $this->assertSame( 38.0, $answer['vat'][0]['vat'] );
        $this->assertSame( 254.65, $answer['totals']['totalIncVat'], 'lines and shipping' );
        $this->assertSame( 215.0, $answer['totals']['totalExVat'] );
        $this->assertSame( 5.95, $answer['totals']['shippingIncVat'] );
        $this->assertSame( 3, $answer['totals']['quantity'] );
        $this->assertNull( $answer['checkoutOrderId'] );
        $this->assertSame( 'P1', $answer['lines'][0]['name'] );
        $empty = expApiCommerceOperations::basketAnswer( array(), '', null, true, 7 );
        $this->assertNull( $empty['totals']['shippingIncVat'] );
        $this->assertSame( 7, $empty['checkoutOrderId'] );
        $provider = new expApiCommerceOperations();
        $this->assertSame( $provider->schemas()['CommerceBasket']['required'], array_keys( $answer ) );
    }

    public function testTheAccountReadsBack()
    {
        $account = array( 'firstName' => 'Ann', 'lastName' => 'Example <b>', 'email' => 'ann@example.invalid', 'street1' => 'Main 1', 'zip' => '10115',
                          'city' => 'Berlin', 'country' => 'DE', 'comment' => 'Ring & wait' );
        $xml = expApiCommerceOperations::accountXml( $account );
        $this->assertStringContainsString( '<shop_account>', $xml );
        $back = expApiCommerceOperations::accountOf( $xml );
        $this->assertSame( 'Example <b>', $back['lastName'] );
        $this->assertSame( 'Ring & wait', $back['comment'] );
        $this->assertSame( '', $back['phone'] );
        $this->assertNull( expApiCommerceOperations::accountOf( '' ) );
        $this->assertNull( expApiCommerceOperations::accountOf( '<other/>' ) );
    }

    public function testAWishListItemCarriesItsCount()
    {
        // shop/wishlist.tpl shows each item's count in its count field: the answer carries it, as the schema says
        $provider = new expApiCommerceOperations();
        $item = expApiCommerceOperations::wishlistItemAnswer( 7, 70, 301, 'Yoga mat', 3, array( array( 'name' => 'Size', 'value' => 'L', 'additionalPrice' => 1.5 ) ), null );
        $this->assertSame( 3, $item['count'] );
        $this->assertSame( $provider->schemas()['CommerceWishlistItem']['required'], array_keys( $item ) );
        $this->assertSame( 'integer', $provider->schemas()['CommerceWishlistItem']['properties']['count']['type'] );
        $this->assertNull( expApiCommerceOperations::wishlistItemAnswer( 8, 80, null, 'Gone', 1, array(), null )['nodeId'] );
    }

    public function testPolicies()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiCommerceOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $policies = array();
        foreach ( $catalogue->operations() as $operation )
            $policies[$operation['id']] = array( $operation['policy'], $operation['internal'] );
        foreach ( array( 'commerce.basket.create', 'commerce.basket.get', 'commerce.basket.add', 'commerce.basket.update', 'commerce.basket.remove',
                         'commerce.checkout.start', 'commerce.checkout.confirm', 'commerce.checkout.cancel' ) as $id )
            $this->assertSame( array( array( 'shop', 'buy' ), false ), $policies[$id], $id );
        foreach ( array( 'commerce.wishlist.get', 'commerce.wishlist.add', 'commerce.wishlist.remove' ) as $id )
            $this->assertSame( array( 'user', true ), $policies[$id], $id );
    }

    protected static function webSessionCall( $formTokenChecked )
    {
        $context = new expGraphQLContext( new eZUser( array( 'contentobject_id' => 10 ) ), expGraphQLContext::AUTH_SESSION,
                                          new expGraphQLRepository( new expGraphQLClassCatalogue( array() ) ) );
        $context->webSession = true;
        $context->formTokenChecked = $formTokenChecked;
        $call = new expApiOperationCall( array( 'id' => 'commerce.basket.get' ), new eZUser( array( 'contentobject_id' => 10 ) ), null, true,
                                         expApiOperationCall::TRANSPORT_GRAPHQL );
        $call->context = $context;
        return $call;
    }

    public function testTheWebSessionReadsItsBasketAndChangesItWithTheFormToken()
    {
        $this->assertSame( 'none', expApiBasket::webSessionAccess( false, false, false ), 'no session: an empty basket' );
        $this->assertSame( 'read', expApiBasket::webSessionAccess( true, false, false ), 'reading needs no form token' );
        $this->assertSame( 'write', expApiBasket::webSessionAccess( true, true, true ) );
        $this->assertSame( 'form_token', expApiBasket::webSessionAccess( true, true, false ), 'a change without the form token' );
        $this->assertSame( 'form_token', expApiBasket::webSessionAccess( false, true, true ), 'a change without a session' );
        $this->assertSame( 'form_token', expApiBasket::webSessionAccess( false, true, false ) );
    }

    public function testAWebSessionRequestNeverUsesABasketToken()
    {
        // no session runs here (no database, no cookie): reading answers no basket, with no token, and makes none;
        // a forged token in the header is not even looked at
        expApiBasket::$requestToken = 'not-a-token';
        try
        {
            $this->assertSame( array( null, null ), expApiBasket::forCall( self::webSessionCall( false ), false ) );
            try
            {
                expApiBasket::forCall( self::webSessionCall( false ), true );
                $this->fail( 'a change without the form token is refused' );
            }
            catch ( expApiProblem $problem )
            {
                $this->assertSame( 403, $problem->status );
                $this->assertSame( 'form_token', $problem->problemCode );
            }
        }
        finally
        {
            expApiBasket::$requestToken = null;
        }
    }

    public function testTheChangesOfABasketNameTheFormTokenProblem()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiCommerceOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        foreach ( array( 'commerce.basket.add', 'commerce.basket.update', 'commerce.basket.remove' ) as $id )
        {
            $operation = $catalogue->operation( $id );
            $this->assertContains( 'form_token', $operation['problems'][403] ?? array(), $id );
        }
    }
}

?>
