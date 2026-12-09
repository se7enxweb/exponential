<?php
/**
 * The set commerce (doc/eng-us/headless/commerce.md), first part: the product catalogue with prices (VAT, discounts,
 * another currency) and options, and the signed-in customer's own orders. The basket, the checkout through a payment
 * gateway and the wish list follow in this set: the basket of Exponential belongs to a session, and the API signs in
 * without one, so they need a basket of their own first.
 *
 *   GET /api/content/v1/commerce/products              commerceProducts  products below a node, by words, paged
 *   GET /api/content/v1/commerce/products/{nodeId}     commerceProduct   one product with its fields and options
 *   GET /api/content/v1/commerce/orders                commerceOrders    the requester's orders, newest first
 *   GET /api/content/v1/commerce/orders/{orderId}      commerceOrder     one of them with lines, extra items and status history
 *
 * Products are public as far as content/read reaches (the tree fetches apply the read policies). Orders are the
 * requester's own, completed ones (never a temporary order of a running checkout); another customer's order answers
 * 404. Card data never touches Exponential: payment stays with the gateway extensions.
 *
 * Needs the extension expservices (expCommerceExport), shipped with the kernel.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiCommerceOperations implements expApiOperationProvider
{
    /** Products looked at for a search by words at most. */
    const SEARCH_SCAN = 2000;

    public function set()
    {
        return 'commerce';
    }

    public function description()
    {
        return 'The shop: products with prices and options, and the customer\'s own orders.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expCommerceExport' ) && class_exists( 'eZShopFunctions' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $int = array( 'type' => 'integer' );
        $number = array( 'type' => array( 'number', 'null' ) );
        $bool = array( 'type' => 'boolean' );
        $product = array(
            'nodeId' => $int, 'objectId' => $int, 'parentNodeId' => $int, 'name' => $string, 'classIdentifier' => $string, 'urlAlias' => $string,
            'published' => $nullableString,
            'price' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/CommercePrice' ), array( 'type' => 'null' ) ),
                              'description' => 'Null for a product class without a price attribute value.' ),
            'hasOptions' => $bool,
        );
        $line = array( 'id' => $int, 'objectId' => $int, 'nodeId' => array( 'type' => array( 'integer', 'null' ) ), 'name' => $string, 'count' => $int,
                       'unitIncVat' => $number, 'unitExVat' => $number, 'vatPercent' => $number, 'discountPercent' => $number,
                       'totalIncVat' => $number, 'totalExVat' => $number,
                       'options' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceLineOption' ) ) );
        $order = array( 'id' => $int, 'orderNr' => $int, 'created' => $nullableString, 'status' => $string, 'statusModified' => $nullableString,
                        'archived' => $bool, 'currency' => $string, 'totalIncVat' => $number, 'totalExVat' => $number );
        return array(
            'CommerceMoney' => array( 'type' => 'object', 'required' => array( 'currency', 'incVat', 'exVat' ),
                                      'properties' => array( 'currency' => $string, 'incVat' => $number, 'exVat' => $number ) ),
            'CommercePrice' => array( 'type' => 'object',
                                      'required' => array( 'currency', 'price', 'incVat', 'exVat', 'vatPercent', 'vatIncluded', 'discountPercent', 'discountIncVat', 'discountExVat', 'hasDiscount', 'inCurrency' ),
                                      'properties' => array( 'currency' => $string, 'price' => array( 'type' => array( 'number', 'null' ), 'description' => 'The price as entered.' ),
                                                             'incVat' => $number, 'exVat' => $number, 'vatPercent' => $number,
                                                             'vatIncluded' => array( 'type' => 'boolean', 'description' => 'The entered price includes VAT.' ),
                                                             'discountPercent' => $number, 'discountIncVat' => $number, 'discountExVat' => $number, 'hasDiscount' => $bool,
                                                             'inCurrency' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/CommerceMoney' ), array( 'type' => 'null' ) ),
                                                                                    'description' => 'The price in the currency asked for (currency=), by the currency table\'s rates.' ) ) ),
            'CommerceProduct' => array( 'type' => 'object', 'required' => array_keys( $product ), 'properties' => $product ),
            'CommerceProducts' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                         'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                                'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceProduct' ) ) ) ),
            'CommerceChoice' => array( 'type' => 'object', 'required' => array( 'id', 'value', 'additionalPrice' ),
                                       'properties' => array( 'id' => $int, 'value' => $string, 'additionalPrice' => $number ) ),
            'CommerceOptionGroup' => array( 'type' => 'object', 'required' => array( 'name', 'choices' ),
                                            'properties' => array( 'name' => $string, 'choices' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceChoice' ) ) ) ),
            'CommerceOption' => array( 'type' => 'object', 'required' => array( 'attributeId', 'identifier', 'type', 'groups' ),
                                       'properties' => array( 'attributeId' => $int, 'identifier' => $string, 'type' => $string,
                                                              'groups' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceOptionGroup' ) ) ) ),
            'CommerceProductDetail' => array( 'type' => 'object', 'required' => array_merge( array_keys( $product ), array( 'number', 'fields', 'options' ) ),
                                              'properties' => $product + array(
                                                  'number' => array( 'type' => array( 'string', 'null' ), 'description' => 'The product number (attribute product_number).' ),
                                                  'fields' => array( 'type' => 'object', 'description' => 'Text, number and rich text fields as plain text, by attribute identifier.' ),
                                                  'options' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceOption' ) ) ) ),
            'CommerceLineOption' => array( 'type' => 'object', 'required' => array( 'name', 'value', 'additionalPrice' ),
                                           'properties' => array( 'name' => $string, 'value' => $string, 'additionalPrice' => $number ) ),
            'CommerceLine' => array( 'type' => 'object', 'required' => array_keys( $line ), 'properties' => $line ),
            'CommerceOrderItem' => array( 'type' => 'object', 'required' => array( 'type', 'description', 'priceIncVat', 'priceExVat', 'vatPercent' ),
                                          'properties' => array( 'type' => array( 'type' => 'string', 'description' => 'shipping, discount ...' ), 'description' => $string,
                                                                 'priceIncVat' => $number, 'priceExVat' => $number, 'vatPercent' => $number ) ),
            'CommerceStatusChange' => array( 'type' => 'object', 'required' => array( 'status', 'modified' ), 'properties' => array( 'status' => $string, 'modified' => $string ) ),
            'CommerceOrder' => array( 'type' => 'object', 'required' => array_keys( $order ), 'properties' => $order ),
            'CommerceOrders' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                       'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                              'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceOrder' ) ) ) ),
            'CommerceOrderDetail' => array( 'type' => 'object', 'required' => array_merge( array_keys( $order ), array( 'lines', 'orderItems', 'history' ) ),
                                            'properties' => $order + array(
                                                'lines' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceLine' ) ),
                                                'orderItems' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceOrderItem' ) ),
                                                'history' => array( 'type' => 'array', 'description' => 'The status changes, newest first.', 'items' => array( '$ref' => '#/components/schemas/CommerceStatusChange' ) ) ) ),
        ) + self::basketSchemas();
    }

    /**
     * The schemas of the basket, the checkout and the wish list (part 2).
     */
    protected static function basketSchemas()
    {
        $string = array( 'type' => 'string' );
        $int = array( 'type' => 'integer' );
        $number = array( 'type' => array( 'number', 'null' ) );
        $bool = array( 'type' => 'boolean' );
        $lines = array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceLine' ) );
        return array(
            'CommerceVatGroup' => array( 'type' => 'object', 'required' => array( 'vatPercent', 'totalExVat', 'totalIncVat', 'vat' ),
                                         'properties' => array( 'vatPercent' => $number, 'totalExVat' => $number, 'totalIncVat' => $number, 'vat' => $number ) ),
            'CommerceTotals' => array( 'type' => 'object', 'required' => array( 'lines', 'quantity', 'totalIncVat', 'totalExVat', 'vat', 'shippingIncVat', 'shippingExVat' ),
                                       'properties' => array( 'lines' => $int, 'quantity' => $int,
                                                              'totalIncVat' => array( 'type' => array( 'number', 'null' ), 'description' => 'Lines and shipping.' ),
                                                              'totalExVat' => $number, 'vat' => $number,
                                                              'shippingIncVat' => array( 'type' => array( 'number', 'null' ), 'description' => 'By the shipping handler (shop.ini); null: none.' ),
                                                              'shippingExVat' => $number ) ),
            'CommerceBasket' => array( 'type' => 'object', 'required' => array( 'token', 'currency', 'lines', 'vat', 'totals', 'vatKnown', 'checkoutOrderId' ),
                                       'properties' => array(
                                           'token' => array( 'type' => array( 'string', 'null' ),
                                                             'description' => 'Only from commerce.basket.create for an anonymous client: send it back in the header X-Exponential-Basket.' ),
                                           'currency' => $string, 'lines' => $lines,
                                           'vat' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceVatGroup' ) ),
                                           'totals' => array( '$ref' => '#/components/schemas/CommerceTotals' ),
                                           'vatKnown' => array( 'type' => 'boolean', 'description' => 'The VAT is known (a dynamic VAT needs the buyer\'s country).' ),
                                           'checkoutOrderId' => array( 'type' => array( 'integer', 'null' ), 'description' => 'The temporary order of a running checkout.' ) ) ),
            'CommerceAccount' => array( 'type' => 'object', 'required' => array( 'firstName', 'lastName', 'email', 'street1', 'street2', 'zip', 'city', 'state', 'country', 'phone', 'comment' ),
                                        'properties' => array( 'firstName' => $string, 'lastName' => $string, 'email' => $string, 'street1' => $string, 'street2' => $string,
                                                               'zip' => $string, 'city' => $string, 'state' => $string, 'country' => $string, 'phone' => $string, 'comment' => $string ) ),
            'CommerceCheckout' => array( 'type' => 'object', 'required' => array( 'status', 'orderId', 'account', 'lines', 'orderItems', 'totalIncVat', 'totalExVat', 'currency', 'redirectUrl', 'message' ),
                                         'properties' => array(
                                             'status' => array( 'type' => 'string', 'enum' => array( 'review', 'placed', 'payment', 'cancelled' ),
                                                                'description' => 'review: the temporary order waits for confirm; placed: the order is complete; payment: a payment gateway takes over; cancelled: the checkout stopped.' ),
                                             'orderId' => array( 'type' => array( 'integer', 'null' ) ),
                                             'account' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/CommerceAccount' ), array( 'type' => 'null' ) ) ),
                                             'lines' => $lines,
                                             'orderItems' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceOrderItem' ) ),
                                             'totalIncVat' => $number, 'totalExVat' => $number, 'currency' => $string,
                                             'redirectUrl' => array( 'type' => array( 'string', 'null' ), 'description' => 'Where the buyer pays, when the gateway gives one.' ),
                                             'message' => $string ) ),
            'CommerceWishlistItem' => array( 'type' => 'object', 'required' => array( 'id', 'objectId', 'nodeId', 'name', 'count', 'options', 'price' ),
                                             'properties' => array( 'id' => $int, 'objectId' => $int, 'nodeId' => array( 'type' => array( 'integer', 'null' ) ), 'name' => $string,
                                                                    'count' => array( 'type' => 'integer', 'description' => 'How many the list keeps of it (the wish list page\'s count field).' ),
                                                                    'options' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceLineOption' ) ),
                                                                    'price' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/CommercePrice' ), array( 'type' => 'null' ) ),
                                                                                      'description' => 'The product\'s price now; null when it is gone or unreadable.' ) ) ),
            'CommerceWishlist' => array( 'type' => 'object', 'required' => array( 'items' ),
                                         'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommerceWishlistItem' ) ) ) ),
        );
    }

    public function operations()
    {
        $currency = array( 'type' => 'string', 'pattern' => '^[A-Za-z]{3}$', 'description' => 'Also the price in this currency (ISO 4217), by the currency table.' );
        $paging = array( 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                         'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) );
        return array_merge( array(
            array( 'id' => 'commerce.products', 'http' => array( 'GET', '/products' ),
                   'summary' => 'Products below a node (all products by default), by name or newest first, or by words in name, number and description.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'parentNodeId' => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ),
                       'q' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 200 ),
                       'sort' => array( 'type' => 'string', 'enum' => array( 'name', 'published' ), 'default' => 'name' ),
                       'currency' => $currency ) + $paging ),
                   'output' => array( '$ref' => '#/components/schemas/CommerceProducts' ), 'policy' => 'public',
                   'problems' => array( 404 => array( 'not_found' ), 422 => array( 'invalid' ) ), 'handler' => array( __CLASS__, 'products' ) ),
            array( 'id' => 'commerce.product', 'http' => array( 'GET', '/products/{nodeId}' ), 'summary' => 'One product with its price, fields and the options a buyer chooses.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ), 'currency' => $currency ) ),
                   'output' => array( '$ref' => '#/components/schemas/CommerceProductDetail' ), 'policy' => 'public',
                   'problems' => array( 404 => array( 'not_found' ), 422 => array( 'invalid' ) ), 'handler' => array( __CLASS__, 'product' ) ),
            array( 'id' => 'commerce.orders', 'http' => array( 'GET', '/orders' ), 'summary' => 'The requester\'s orders, newest first (archived ones too).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => $paging ),
                   'output' => array( '$ref' => '#/components/schemas/CommerceOrders' ), 'policy' => 'user', 'internal' => true,
                   'problems' => array( 401 => array( 'unauthorized' ), 422 => array( 'invalid' ) ), 'handler' => array( __CLASS__, 'orders' ) ),
            array( 'id' => 'commerce.order', 'http' => array( 'GET', '/orders/{orderId}' ), 'summary' => 'One of the requester\'s orders with its lines, extra items and status history.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'orderId' ),
                                     'properties' => array( 'orderId' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/CommerceOrderDetail' ), 'policy' => 'user', 'internal' => true,
                   'problems' => array( 401 => array( 'unauthorized' ), 404 => array( 'not_found' ), 422 => array( 'invalid' ) ), 'handler' => array( __CLASS__, 'order' ) ),
        ), self::basketOperations() );
    }

    /**
     * The operations of the basket, the checkout and the wish list (part 2).
     */
    protected static function basketOperations()
    {
        $basket = array( '$ref' => '#/components/schemas/CommerceBasket' );
        $buy = array( 'shop', 'buy' );
        $none = array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() );
        $options = array( 'type' => 'object', 'description' => 'Option attribute id => choice id (ezoption, ezmultioption: choice ids by group).' );
        $item = array( 'type' => 'integer', 'minimum' => 1 );
        $text = function ( $max ) { return array( 'type' => 'string', 'maxLength' => $max ); };
        // the problems of the basket (expApiBasket::forCall(), requestBasket()): every operation that reads the basket
        // of the request answers them; 503 unavailable when there is no secret store for the basket tokens
        // 403 form_token: a change to the basket of the web session (graphql/query) without the session's form token
        $token = array( 401 => array( 'unauthorized', 'basket_token_invalid', 'basket_token_required' ), 403 => array( 'form_token' ),
                        404 => array( 'not_found', 'basket_gone' ), 422 => array( 'invalid' ), 503 => array( 'unavailable' ) );
        $problems = function ( array $more ) use ( $token ) {
            foreach ( $more as $status => $codes )
                $token[$status] = array_values( array_unique( array_merge( isset( $token[$status] ) ? $token[$status] : array(), $codes ) ) );
            ksort( $token );
            return $token;
        };
        $wishlist = array( 401 => array( 'unauthorized' ), 422 => array( 'invalid' ) );
        return array(
            array( 'id' => 'commerce.basket.create', 'kind' => 'mutation', 'http' => array( 'POST', '/basket' ),
                   'summary' => 'A basket: for an anonymous client a new one with its token (send it back in X-Exponential-Basket); for a signed-in user theirs.',
                   'input' => $none, 'output' => $basket, 'policy' => $buy, 'problems' => array( 401 => array( 'unauthorized', 'basket_token_invalid' ), 422 => array( 'invalid' ), 503 => array( 'unavailable' ) ), 'handler' => array( __CLASS__, 'basketCreate' ) ),
            array( 'id' => 'commerce.basket.get', 'http' => array( 'GET', '/basket' ), 'summary' => 'The basket with its lines, VAT per rate, shipping and totals.',
                   'input' => $none, 'output' => $basket, 'policy' => $buy, 'problems' => array( 401 => array( 'unauthorized', 'basket_token_invalid' ), 404 => array( 'not_found', 'basket_gone' ), 422 => array( 'invalid' ), 503 => array( 'unavailable' ) ), 'handler' => array( __CLASS__, 'basketGet' ) ),
            array( 'id' => 'commerce.basket.add', 'kind' => 'mutation', 'http' => array( 'POST', '/basket/lines' ),
                   'summary' => 'Puts a product into the basket, with its options, as the shop\'s add-to-basket does (workflows included).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'The product\'s node.' ),
                       'quantity' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 10000, 'default' => 1 ), 'options' => $options ) ),
                   'output' => $basket, 'policy' => $buy, 'problems' => $problems( array( 409 => array( 'checkout_running' ), 500 => array( 'internal' ) ) ), 'handler' => array( __CLASS__, 'basketAdd' ) ),
            array( 'id' => 'commerce.basket.update', 'kind' => 'mutation', 'http' => array( 'PATCH', '/basket/lines/{lineId}' ),
                   'summary' => 'Sets the quantity of a line (0 removes it), or its options (the line is put in again with them).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'lineId' ), 'properties' => array(
                       'lineId' => $item, 'quantity' => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 10000 ), 'options' => $options ) ),
                   'output' => $basket, 'policy' => $buy, 'problems' => $problems( array( 409 => array( 'checkout_running', 'conflict' ), 500 => array( 'internal' ) ) ), 'handler' => array( __CLASS__, 'basketUpdate' ) ),
            array( 'id' => 'commerce.basket.remove', 'kind' => 'mutation', 'http' => array( 'DELETE', '/basket/lines/{lineId}' ), 'summary' => 'Removes a line.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'lineId' ), 'properties' => array( 'lineId' => $item ) ),
                   'output' => $basket, 'policy' => $buy, 'problems' => $problems( array( 409 => array( 'checkout_running' ) ) ), 'handler' => array( __CLASS__, 'basketRemove' ) ),
            array( 'id' => 'commerce.checkout.start', 'kind' => 'mutation', 'http' => array( 'POST', '/checkout' ),
                   'summary' => 'Makes the temporary order of the basket with the buyer\'s account and address, and the shop\'s confirm step (shipping, discounts): nothing is charged.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'firstName', 'lastName', 'email' ), 'properties' => array(
                       'firstName' => $text( 100 ), 'lastName' => $text( 100 ), 'email' => array( 'type' => 'string', 'format' => 'email', 'maxLength' => 150 ),
                       'street1' => $text( 200 ), 'street2' => $text( 200 ), 'zip' => $text( 20 ), 'city' => $text( 100 ), 'state' => $text( 100 ),
                       'country' => $text( 100 ), 'phone' => $text( 50 ), 'comment' => $text( 2000 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/CommerceCheckout' ), 'policy' => $buy, 'problems' => $problems( array( 401 => array( 'sign_in_required' ), 409 => array( 'basket_empty' ) ) ), 'handler' => array( __CLASS__, 'checkoutStart' ) ),
            array( 'id' => 'commerce.checkout.confirm', 'kind' => 'mutation', 'http' => array( 'POST', '/checkout/confirm' ),
                   'summary' => 'Runs the shop\'s checkout of the temporary order: the order completes, or the payment gateway takes over and completes it on its callback.',
                   'input' => $none, 'output' => array( '$ref' => '#/components/schemas/CommerceCheckout' ), 'policy' => $buy, 'events' => array(),
                   'problems' => $problems( array( 409 => array( 'no_checkout' ), 500 => array( 'internal' ) ) ), 'handler' => array( __CLASS__, 'checkoutConfirm' ) ),
            array( 'id' => 'commerce.checkout.cancel', 'kind' => 'mutation', 'http' => array( 'POST', '/checkout/cancel' ),
                   'summary' => 'Drops the temporary order: the basket is the buyer\'s again.',
                   'input' => $none, 'output' => $basket, 'policy' => $buy, 'problems' => $problems( array( 409 => array( 'no_checkout' ) ) ), 'handler' => array( __CLASS__, 'checkoutCancel' ) ),
            array( 'id' => 'commerce.wishlist.get', 'http' => array( 'GET', '/wishlist' ), 'summary' => 'The requester\'s wish list with the products\' prices now.',
                   'input' => $none, 'output' => array( '$ref' => '#/components/schemas/CommerceWishlist' ), 'policy' => 'user', 'internal' => true,
                   'problems' => $wishlist, 'handler' => array( __CLASS__, 'wishlistGet' ) ),
            array( 'id' => 'commerce.wishlist.add', 'kind' => 'mutation', 'http' => array( 'POST', '/wishlist/items' ), 'summary' => 'Puts a product on the wish list (once).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ), 'options' => $options ) ),
                   'output' => array( '$ref' => '#/components/schemas/CommerceWishlist' ), 'policy' => 'user', 'internal' => true, 'problems' => $wishlist + array( 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'wishlistAdd' ) ),
            array( 'id' => 'commerce.wishlist.remove', 'kind' => 'mutation', 'http' => array( 'DELETE', '/wishlist/items/{itemId}' ), 'summary' => 'Takes an item off the wish list.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'itemId' ), 'properties' => array( 'itemId' => $item ) ),
                   'output' => array( '$ref' => '#/components/schemas/CommerceWishlist' ), 'policy' => 'user', 'internal' => true, 'problems' => $wishlist + array( 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'wishlistRemove' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * A price as answered (pure): expCommerceExport::price() in the contract's names.
     *
     * @param array|null $p
     * @return array|null
     */
    public static function priceAnswer( $p )
    {
        if ( !is_array( $p ) )
            return null;
        $in = isset( $p['in_currency'] ) && is_array( $p['in_currency'] )
            ? array( 'currency' => (string)$p['in_currency']['currency'], 'incVat' => $p['in_currency']['inc_vat'], 'exVat' => $p['in_currency']['ex_vat'] ) : null;
        return array( 'currency' => (string)$p['currency'], 'price' => $p['price'], 'incVat' => $p['inc_vat'], 'exVat' => $p['ex_vat'], 'vatPercent' => $p['vat_percent'],
                      'vatIncluded' => (bool)$p['is_vat_included'], 'discountPercent' => $p['discount_percent'], 'discountIncVat' => $p['discount_inc_vat'],
                      'discountExVat' => $p['discount_ex_vat'], 'hasDiscount' => (bool)$p['has_discount'], 'inCurrency' => $in );
    }

    /**
     * A product as answered (pure): expCommerceExport::product().
     */
    public static function productAnswer( array $p )
    {
        return array( 'nodeId' => (int)$p['node_id'], 'objectId' => (int)$p['object_id'], 'parentNodeId' => (int)$p['parent_node_id'], 'name' => (string)$p['name'],
                      'classIdentifier' => (string)$p['class'], 'urlAlias' => (string)$p['url_alias'], 'published' => $p['published'],
                      'price' => self::priceAnswer( $p['price'] ), 'hasOptions' => (bool)$p['has_options'] );
    }

    /**
     * An order as answered (pure): expCommerceExport::order(), without the e-mail, account name, user id and the
     * modifiers of the status history (the staff who changed it).
     *
     * @param array $o
     * @param array $statusNames status id => name (for the history)
     */
    public static function orderAnswer( array $o, array $statusNames = array() )
    {
        $out = array( 'id' => (int)$o['id'], 'orderNr' => (int)$o['order_nr'], 'created' => $o['created'], 'status' => (string)$o['status_name'],
                      'statusModified' => $o['status_modified'], 'archived' => (bool)$o['is_archived'], 'currency' => (string)$o['currency'],
                      'totalIncVat' => $o['total_inc_vat'], 'totalExVat' => $o['total_ex_vat'] );
        if ( !isset( $o['items'] ) )
            return $out;
        $out['lines'] = array();
        foreach ( (array)$o['items'] as $i )
        {
            $options = array();
            foreach ( (array)$i['options'] as $opt )
                $options[] = array( 'name' => (string)$opt['name'], 'value' => (string)$opt['value'], 'additionalPrice' => $opt['additional_price'] );
            $out['lines'][] = array( 'id' => (int)$i['id'], 'objectId' => (int)$i['object_id'], 'nodeId' => $i['node_id'], 'name' => (string)$i['name'], 'count' => (int)$i['count'],
                                     'unitIncVat' => $i['unit_inc_vat'], 'unitExVat' => $i['unit_ex_vat'], 'vatPercent' => $i['vat_percent'], 'discountPercent' => $i['discount_percent'],
                                     'totalIncVat' => $i['total_inc_vat'], 'totalExVat' => $i['total_ex_vat'], 'options' => $options );
        }
        $out['orderItems'] = array();
        foreach ( (array)$o['order_items'] as $oi )
            $out['orderItems'][] = array( 'type' => (string)$oi['type'], 'description' => (string)$oi['description'], 'priceIncVat' => $oi['price_inc_vat'],
                                          'priceExVat' => $oi['price_ex_vat'], 'vatPercent' => $oi['vat_percent'] );
        $out['history'] = array();
        foreach ( (array)$o['history'] as $h )
            $out['history'][] = array( 'status' => isset( $statusNames[(int)$h['status_id']] ) ? (string)$statusNames[(int)$h['status_id']] : (string)$h['status_id'],
                                       'modified' => (string)$h['modified'] );
        return $out;
    }

    // ------------------------------------------------------------------ handlers

    protected static function currency( array $input )
    {
        return isset( $input['currency'] ) ? strtoupper( (string)$input['currency'] ) : false;
    }

    public static function products( array $input, expApiOperationCall $call )
    {
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 25;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $parent = isset( $input['parentNodeId'] ) ? (int)$input['parentNodeId'] : 1;
        $currency = self::currency( $input );
        $classes = array();
        foreach ( (array)eZShopFunctions::productClassList() as $class )
            $classes[] = (string)$class->attribute( 'identifier' );
        $empty = array( 'total' => 0, 'offset' => $offset, 'limit' => $limit, 'items' => array() );
        if ( !$classes )
            return $empty;
        $parentNode = eZContentObjectTreeNode::fetch( $parent );
        if ( !$parentNode instanceof eZContentObjectTreeNode || ( $parent !== 1 && !$parentNode->canRead() ) )
            throw new expApiProblem( 404, "There is no node $parent." );
        $call->addTags( array( 'p' . $parent ) );
        $filter = array( 'ClassFilterType' => 'include', 'ClassFilterArray' => $classes );
        if ( isset( $input['q'] ) )
        {
            // the name, the product number and the descriptions of every product below: a shop is small, no index needed
            $needle = mb_strtolower( trim( (string)$input['q'] ) );
            $hits = array();
            foreach ( (array)eZContentObjectTreeNode::subTreeByNodeID( $filter + array( 'Limit' => self::SEARCH_SCAN, 'SortBy' => array( array( 'name', true ) ) ), $parent ) as $n )
            {
                $hay = (string)$n->attribute( 'name' );
                $map = $n->attribute( 'data_map' );
                foreach ( array( 'product_number', 'short_description', 'description', 'caption' ) as $f )
                    if ( isset( $map[$f] ) && $call->showsField( $map[$f] ) )
                        $hay .= ' ' . strip_tags( (string)$map[$f]->toString() );
                if ( mb_strpos( mb_strtolower( $hay ), $needle ) !== false )
                    $hits[] = $n;
            }
            $items = array();
            foreach ( array_slice( $hits, $offset, $limit ) as $n )
                $items[] = self::productAnswer( expCommerceExport::product( $n, $currency ) );
            return array( 'total' => count( $hits ), 'offset' => $offset, 'limit' => $limit, 'items' => $items );
        }
        $sort = isset( $input['sort'] ) && $input['sort'] === 'published' ? array( array( 'published', false ) ) : array( array( 'name', true ) );
        $items = array();
        foreach ( (array)eZContentObjectTreeNode::subTreeByNodeID( $filter + array( 'SortBy' => $sort, 'Limit' => $limit, 'Offset' => $offset ), $parent ) as $n )
            $items[] = self::productAnswer( expCommerceExport::product( $n, $currency ) );
        return array( 'total' => (int)eZContentObjectTreeNode::subTreeCountByNodeID( $filter, $parent ), 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }

    public static function product( array $input, expApiOperationCall $call )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$input['nodeId'] );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() || !eZShopFunctions::isProductObject( $node->attribute( 'object' ) ) )
            throw new expApiProblem( 404, 'There is no product at node ' . (int)$input['nodeId'] . '.' );
        $call->addTags( array( 'c' . (int)$node->attribute( 'contentobject_id' ), 'l' . (int)$node->attribute( 'node_id' ) ) );
        $p = expCommerceExport::product( $node, self::currency( $input ), true );
        $options = array();
        foreach ( expCommerceExport::optionAttributes( $node->attribute( 'data_map' ) ) as $a )
        {
            $o = expCommerceExport::options( $a );
            $groups = array();
            foreach ( (array)$o['groups'] as $g )
                $groups[] = array( 'name' => (string)$g['name'],
                                   'choices' => array_values( array_map( function ( $c ) { return array( 'id' => (int)$c['id'], 'value' => (string)$c['value'], 'additionalPrice' => $c['additional_price'] ); }, (array)$g['choices'] ) ) );
            $options[] = array( 'attributeId' => (int)$o['attribute_id'], 'identifier' => (string)$o['identifier'], 'type' => (string)$o['type'], 'groups' => $groups );
        }
        $fields = array();
        $map = $node->attribute( 'data_map' );
        foreach ( (array)$p['fields'] as $identifier => $value )
        {
            // graphql.ini HiddenFieldList[], HiddenDatatypeList[] and the anonymous rule (expApiOperationCall::showsField())
            if ( isset( $map[$identifier] ) && !$call->showsField( $map[$identifier] ) )
                continue;
            $fields[(string)$identifier] = (string)$value;
        }
        return self::productAnswer( $p ) + array( 'number' => isset( $p['number'] ) && $p['number'] !== null ? (string)$p['number'] : null,
                                                  'fields' => $fields ? $fields : new stdClass(), 'options' => $options );
    }

    public static function orders( array $input, expApiOperationCall $call )
    {
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 25;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $items = array();
        foreach ( (array)eZOrder::fetchListByUserID( $userId, $offset, $limit ) as $o )
            $items[] = self::orderAnswer( expCommerceExport::order( $o ) );
        return array( 'total' => (int)eZOrder::countByUserID( $userId ), 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }

    public static function order( array $input, expApiOperationCall $call )
    {
        $order = eZOrder::fetch( (int)$input['orderId'] );
        if ( !$order instanceof eZOrder || (int)$order->attribute( 'user_id' ) !== (int)$call->user->attribute( 'contentobject_id' ) || $order->attribute( 'is_temporary' ) )
            throw new expApiProblem( 404, 'There is no order ' . (int)$input['orderId'] . ' of this user.' );
        $names = array();
        foreach ( eZOrderStatus::fetchList( true, true ) as $status )
            $names[(int)$status->attribute( 'status_id' )] = (string)$status->attribute( 'name' );
        return self::orderAnswer( expCommerceExport::order( $order, true ), $names );
    }

    // ------------------------------------------------------------------ part 2: basket, checkout, wish list

    /**
     * A basket as answered (pure apart from the basket's own reads).
     *
     * @param array $lines expCommerceExport::items()
     * @param string $currency
     * @param array|null $shipping itemsInfo()['additional_info']['shipping_total'] (total_price_inc_vat, total_price_ex_vat)
     * @param bool $vatKnown
     * @param int $orderId the temporary order of a running checkout (0: none)
     * @param string|null $token
     * @return array CommerceBasket
     */
    public static function basketAnswer( array $lines, $currency, $shipping, $vatKnown, $orderId, $token = null )
    {
        $groups = array();
        foreach ( $lines as $line )
        {
            $k = (string)$line['vat_percent'];
            if ( !isset( $groups[$k] ) )
                $groups[$k] = array( 'vatPercent' => $line['vat_percent'], 'totalExVat' => 0.0, 'totalIncVat' => 0.0 );
            $groups[$k]['totalExVat'] += (float)$line['total_ex_vat'];
            $groups[$k]['totalIncVat'] += (float)$line['total_inc_vat'];
        }
        $vat = array();
        foreach ( $groups as $g )
            $vat[] = array( 'vatPercent' => $g['vatPercent'], 'totalExVat' => round( $g['totalExVat'], 4 ), 'totalIncVat' => round( $g['totalIncVat'], 4 ),
                            'vat' => round( $g['totalIncVat'] - $g['totalExVat'], 4 ) );
        $t = expCommerceExport::totals( $lines, (string)$currency );
        $shipInc = is_array( $shipping ) && (float)$shipping['total_price_inc_vat'] > 0 ? round( (float)$shipping['total_price_inc_vat'], 4 ) : null;
        $shipEx = $shipInc !== null ? round( (float)$shipping['total_price_ex_vat'], 4 ) : null;
        $inc = round( $t['total_inc_vat'] + (float)$shipInc, 4 );
        $ex = round( $t['total_ex_vat'] + (float)$shipEx, 4 );
        $answerLines = self::orderAnswer( array( 'id' => 0, 'order_nr' => 0, 'created' => null, 'status_name' => '', 'status_modified' => null, 'is_archived' => false,
                                                 'currency' => '', 'total_inc_vat' => null, 'total_ex_vat' => null, 'items' => $lines, 'order_items' => array(), 'history' => array() ) )['lines'];
        return array( 'token' => $token, 'currency' => (string)$currency, 'lines' => $answerLines, 'vat' => $vat,
                      'totals' => array( 'lines' => (int)$t['lines'], 'quantity' => (int)$t['quantity'], 'totalIncVat' => $inc, 'totalExVat' => $ex,
                                         'vat' => round( $inc - $ex, 4 ), 'shippingIncVat' => $shipInc, 'shippingExVat' => $shipEx ),
                      'vatKnown' => (bool)$vatKnown, 'checkoutOrderId' => (int)$orderId > 0 ? (int)$orderId : null );
    }

    protected static function answerBasket( $basket, $token = null )
    {
        if ( !$basket instanceof eZBasket )
            return self::basketAnswer( array(), '', null, true, 0, $token );
        $collection = $basket->productCollection();
        $lines = $collection ? expCommerceExport::items( $collection ) : array();
        $info = $lines ? $basket->itemsInfo() : array();
        $shipping = isset( $info['additional_info']['shipping_total'] ) ? $info['additional_info']['shipping_total'] : null;
        $orderId = (int)$basket->attribute( 'order_id' );
        $order = $orderId ? eZOrder::fetch( $orderId ) : null;
        return self::basketAnswer( $lines, $collection ? (string)$collection->attribute( 'currency_code' ) : '', $shipping, $basket->isVATKnown(),
                                   $order instanceof eZOrder && $order->attribute( 'is_temporary' ) ? $orderId : 0, $token );
    }

    /**
     * @return eZBasket the request's basket
     * @throws expApiProblem
     */
    protected static function requestBasket( expApiOperationCall $call, $create = true )
    {
        list( $basket ) = expApiBasket::forCall( $call, $create );
        if ( !$basket instanceof eZBasket )
            throw new expApiProblem( 404, 'There is no basket yet: commerce.basket.create.', 'basket_gone' );
        return $basket;
    }

    /**
     * The product of a node the requester may read, 404 otherwise.
     *
     * @return eZContentObject
     */
    protected static function productObject( $nodeId )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        $object = $node instanceof eZContentObjectTreeNode ? $node->attribute( 'object' ) : null;
        if ( !$object instanceof eZContentObject || !$node->canRead() || !eZShopFunctions::isProductObject( $object ) )
            throw new expApiProblem( 404, 'There is no product at node ' . (int)$nodeId . '.' );
        return $object;
    }

    /**
     * @return array the option list of the add-to-basket operation: attribute id => choice id
     */
    protected static function optionList( array $input )
    {
        $list = array();
        foreach ( isset( $input['options'] ) && is_array( $input['options'] ) ? $input['options'] : array() as $attributeId => $choice )
        {
            if ( !ctype_digit( (string)$attributeId ) )
                throw new expApiProblem( 422, 'An option is attribute id => choice id.', 'invalid' );
            $list[(int)$attributeId] = is_array( $choice ) ? array_map( 'intval', $choice ) : (int)$choice;
        }
        return $list;
    }

    /**
     * The module paths the shop's operations are looked up in: the REST entry point does not set them.
     */
    protected static function modules()
    {
        if ( !eZModule::globalPathList() )
            eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
    }

    protected static function add( eZBasket $basket, eZContentObject $object, $quantity, array $options )
    {
        self::modules();
        if ( (int)$basket->attribute( 'order_id' ) )
            throw new expApiProblem( 409, 'A checkout of this basket is running: confirm or cancel it first.', 'checkout_running' );
        $error = $basket->canAddProduct( $object );
        if ( $error !== eZError::SHOP_OK )
            throw new expApiProblem( 422, $error === eZError::SHOP_NOT_A_PRODUCT ? 'The object is not a product.' : 'The product does not fit this basket (its type or currency).', 'invalid' );
        $result = eZOperationHandler::execute( 'shop', 'addtobasket', array( 'basket_id' => $basket->attribute( 'id' ), 'object_id' => (int)$object->attribute( 'id' ),
                                                                            'quantity' => (int)$quantity, 'option_list' => $options ) );
        if ( !is_array( $result ) || !isset( $result['status'] ) )
            throw new expApiProblem( 500, 'The shop\'s add-to-basket operation did not run.' );
        if ( $result['status'] === eZModuleOperationInfo::STATUS_CANCELLED )
            throw new expApiProblem( 422, isset( $result['reason'] ) && $result['reason'] === 'validation' ? 'The options are not valid.' : 'The product could not be added.', 'invalid' );
    }

    protected static function line( eZBasket $basket, $lineId )
    {
        $item = eZProductCollectionItem::fetch( (int)$lineId );
        if ( !$item instanceof eZProductCollectionItem || (int)$item->attribute( 'productcollection_id' ) !== (int)$basket->attribute( 'productcollection_id' ) )
            throw new expApiProblem( 404, 'There is no line ' . (int)$lineId . ' in this basket.' );
        if ( (int)$basket->attribute( 'order_id' ) )
            throw new expApiProblem( 409, 'A checkout of this basket is running: confirm or cancel it first.', 'checkout_running' );
        return $item;
    }

    public static function basketCreate( array $input, expApiOperationCall $call )
    {
        if ( !$call->public && !$call->user->isAnonymous() )
            return self::answerBasket( self::requestBasket( $call ) );
        list( $basket, $token ) = expApiBasket::createForToken( (int)$call->user->attribute( 'contentobject_id' ) );
        return self::answerBasket( $basket, $token );
    }

    public static function basketGet( array $input, expApiOperationCall $call )
    {
        list( $basket ) = expApiBasket::forCall( $call, false );
        return self::answerBasket( $basket );
    }

    public static function basketAdd( array $input, expApiOperationCall $call )
    {
        $basket = self::requestBasket( $call );
        self::add( $basket, self::productObject( $input['nodeId'] ), isset( $input['quantity'] ) ? (int)$input['quantity'] : 1, self::optionList( $input ) );
        return self::answerBasket( $basket );
    }

    public static function basketUpdate( array $input, expApiOperationCall $call )
    {
        $basket = self::requestBasket( $call );
        $item = self::line( $basket, $input['lineId'] );
        $quantity = isset( $input['quantity'] ) ? (int)$input['quantity'] : (int)$item->attribute( 'item_count' );
        if ( isset( $input['options'] ) )
        {
            $object = eZContentObject::fetch( (int)$item->attribute( 'contentobject_id' ) );
            if ( !$object instanceof eZContentObject || !$object->canRead() )
                throw new expApiProblem( 409, 'The product of this line is gone.', 'conflict' );
            $item->remove();
            if ( $quantity > 0 )
                self::add( $basket, $object, $quantity, self::optionList( $input ) );
        }
        else if ( $quantity === 0 )
            $item->remove();
        else
        {
            $item->setAttribute( 'item_count', $quantity );
            $item->store();
        }
        return self::answerBasket( $basket );
    }

    public static function basketRemove( array $input, expApiOperationCall $call )
    {
        $basket = self::requestBasket( $call );
        self::line( $basket, $input['lineId'] )->remove();
        return self::answerBasket( $basket );
    }

    /** @return bool shop.ini [ShopSettings] AllowGuestCheckout=true: anonymous buyers check out */
    protected static function guestCheckout()
    {
        $ini = eZINI::instance( 'shop.ini' );
        return $ini->hasVariable( 'ShopSettings', 'AllowGuestCheckout' ) && $ini->variable( 'ShopSettings', 'AllowGuestCheckout' ) === 'true';
    }

    /**
     * The account XML of the shop's account handler "ez" (shop/userregister writes the same).
     *
     * @param array $account the input of commerce.checkout.start
     * @return string
     */
    public static function accountXml( array $account )
    {
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $root = $doc->createElement( 'shop_account' );
        $doc->appendChild( $root );
        $map = array( 'first-name' => 'firstName', 'last-name' => 'lastName', 'email' => 'email', 'street1' => 'street1', 'street2' => 'street2', 'zip' => 'zip',
                      'city' => 'city', 'state' => 'state', 'country' => 'country', 'phone' => 'phone', 'comment' => 'comment' );
        foreach ( $map as $element => $key )
        {
            $node = $doc->createElement( $element );
            $node->appendChild( $doc->createTextNode( isset( $account[$key] ) ? trim( (string)$account[$key] ) : '' ) );
            $root->appendChild( $node );
        }
        return $doc->saveXML();
    }

    /**
     * The account of an order's XML (pure).
     *
     * @return array|null CommerceAccount
     */
    public static function accountOf( $xml )
    {
        if ( !is_string( $xml ) || trim( $xml ) === '' )
            return null;
        $doc = new DOMDocument();
        if ( !@$doc->loadXML( $xml, LIBXML_NONET ) || !$doc->documentElement || $doc->documentElement->nodeName !== 'shop_account' )
            return null;
        $read = function ( $name ) use ( $doc ) { $n = $doc->getElementsByTagName( $name )->item( 0 ); return $n ? (string)$n->textContent : ''; };
        return array( 'firstName' => $read( 'first-name' ), 'lastName' => $read( 'last-name' ), 'email' => $read( 'email' ), 'street1' => $read( 'street1' ),
                      'street2' => $read( 'street2' ), 'zip' => $read( 'zip' ), 'city' => $read( 'city' ), 'state' => $read( 'state' ), 'country' => $read( 'country' ),
                      'phone' => $read( 'phone' ), 'comment' => $read( 'comment' ) );
    }

    protected static function checkoutAnswer( $status, eZOrder $order, $redirectUrl = null, $message = '' )
    {
        $o = self::orderAnswer( expCommerceExport::order( $order, true ) );
        return array( 'status' => $status, 'orderId' => (int)$order->attribute( 'id' ), 'account' => self::accountOf( (string)$order->attribute( 'data_text_1' ) ),
                      'lines' => $o['lines'], 'orderItems' => $o['orderItems'], 'totalIncVat' => $o['totalIncVat'], 'totalExVat' => $o['totalExVat'],
                      'currency' => $o['currency'], 'redirectUrl' => $redirectUrl, 'message' => (string)$message );
    }

    /**
     * @return eZOrder the temporary order of the basket's running checkout
     */
    protected static function temporaryOrder( eZBasket $basket )
    {
        $id = (int)$basket->attribute( 'order_id' );
        $order = $id ? eZOrder::fetch( $id ) : null;
        if ( !$order instanceof eZOrder || !$order->attribute( 'is_temporary' ) )
            throw new expApiProblem( 409, 'No checkout of this basket is running: commerce.checkout.start.', 'no_checkout' );
        return $order;
    }

    public static function checkoutStart( array $input, expApiOperationCall $call )
    {
        $basket = self::requestBasket( $call );
        if ( $basket->isEmpty() )
            throw new expApiProblem( 409, 'The basket is empty.', 'basket_empty' );
        if ( ( $call->public || $call->user->isAnonymous() ) && !self::guestCheckout() )
            throw new expApiProblem( 401, 'Sign in to check out (shop.ini [ShopSettings] AllowGuestCheckout is not true).', 'sign_in_required' );
        $id = (int)$basket->attribute( 'order_id' );
        $order = $id ? eZOrder::fetch( $id ) : null;
        if ( !$order instanceof eZOrder || !$order->attribute( 'is_temporary' ) )
            $order = $basket->createOrder();
        $order->setAttribute( 'data_text_1', self::accountXml( $input ) );
        $order->setAttribute( 'account_identifier', 'ez' );
        $order->setAttribute( 'email', trim( (string)$input['email'] ) );
        $order->store();
        self::modules();
        eZOperationHandler::execute( 'shop', 'confirmorder', array( 'order_id' => $order->attribute( 'id' ) ) );
        $fresh = eZOrder::fetch( (int)$order->attribute( 'id' ) );
        return self::checkoutAnswer( 'review', $fresh instanceof eZOrder ? $fresh : $order, null, 'Confirm with commerce.checkout.confirm; nothing is charged yet.' );
    }

    public static function checkoutConfirm( array $input, expApiOperationCall $call )
    {
        $basket = self::requestBasket( $call );
        $order = self::temporaryOrder( $basket );
        self::modules();
        $result = eZOperationHandler::execute( 'shop', 'checkout', array( 'order_id' => $order->attribute( 'id' ) ) );
        if ( !is_array( $result ) || !isset( $result['status'] ) )
            throw new expApiProblem( 500, 'The shop\'s checkout operation did not run.' );
        $status = $result['status'];
        $fresh = eZOrder::fetch( (int)$order->attribute( 'id' ) );
        $order = $fresh instanceof eZOrder ? $fresh : $order;
        if ( $status === eZModuleOperationInfo::STATUS_CANCELLED )
            return self::checkoutAnswer( 'cancelled', $order, null, isset( $result['reason'] ) ? (string)$result['reason'] : 'The checkout was cancelled by a workflow.' );
        if ( $status === eZModuleOperationInfo::STATUS_HALTED || $status === eZModuleOperationInfo::STATUS_REPEAT || $order->attribute( 'is_temporary' ) )
        {
            $redirect = isset( $result['redirect_url'] ) && is_string( $result['redirect_url'] ) && preg_match( '#^https://#', $result['redirect_url'] ) ? $result['redirect_url'] : null;
            return self::checkoutAnswer( 'payment', $order, $redirect, $redirect !== null
                ? 'The payment gateway takes over: send the buyer to redirectUrl; the order completes on the gateway\'s callback.'
                : 'A workflow of the checkout waits (a payment gateway without an address for the API); the order completes when it finishes.' );
        }
        return self::checkoutAnswer( 'placed', $order, null, 'The order is placed.' );
    }

    public static function checkoutCancel( array $input, expApiOperationCall $call )
    {
        $basket = self::requestBasket( $call );
        $order = self::temporaryOrder( $basket );
        $order->purge( false );
        $basket->setAttribute( 'order_id', 0 );
        $basket->store();
        return self::answerBasket( $basket );
    }

    /**
     * An item of the wish list as answered (pure): its count too, which shop/wishlist.tpl shows in its count field.
     *
     * @return array CommerceWishlistItem
     */
    public static function wishlistItemAnswer( $id, $objectId, $nodeId, $name, $count, array $options, $price )
    {
        return array( 'id' => (int)$id, 'objectId' => (int)$objectId, 'nodeId' => $nodeId === null ? null : (int)$nodeId, 'name' => (string)$name,
                      'count' => (int)$count, 'options' => $options, 'price' => $price );
    }

    protected static function wishlistAnswer( eZWishList $list )
    {
        $collection = eZProductCollection::fetch( (int)$list->attribute( 'productcollection_id' ) );
        $items = array();
        foreach ( $collection ? $collection->itemList() : array() as $item )
        {
            $object = eZContentObject::fetch( (int)$item->attribute( 'contentobject_id' ) );
            $node = $object instanceof eZContentObject && $object->canRead() ? $object->attribute( 'main_node' ) : null;
            $options = array();
            foreach ( $item->attribute( 'option_list' ) as $o )
                $options[] = array( 'name' => (string)$o->attribute( 'name' ), 'value' => (string)$o->attribute( 'value' ), 'additionalPrice' => expCommerceExport::num( $o->attribute( 'price' ) ) );
            $items[] = self::wishlistItemAnswer( (int)$item->attribute( 'id' ), (int)$item->attribute( 'contentobject_id' ),
                                                 $node instanceof eZContentObjectTreeNode ? (int)$node->attribute( 'node_id' ) : null, (string)$item->attribute( 'name' ),
                                                 (int)$item->attribute( 'item_count' ), $options,
                                                 $node instanceof eZContentObjectTreeNode ? self::priceAnswer( expCommerceExport::price( $node->attribute( 'data_map' ) ) ) : null );
        }
        return array( 'items' => $items );
    }

    public static function wishlistGet( array $input, expApiOperationCall $call )
    {
        return self::wishlistAnswer( eZWishList::currentWishList() );
    }

    public static function wishlistAdd( array $input, expApiOperationCall $call )
    {
        $object = self::productObject( $input['nodeId'] );
        $options = self::optionList( $input );
        $list = eZWishList::currentWishList();
        $collection = eZProductCollection::fetch( (int)$list->attribute( 'productcollection_id' ) );
        foreach ( $collection ? $collection->itemList() : array() as $item )
            if ( (int)$item->attribute( 'contentobject_id' ) === (int)$object->attribute( 'id' ) && !$options && !$item->attribute( 'option_list' ) )
                return self::wishlistAnswer( $list );
        $db = eZDB::instance();
        $db->begin();
        $item = eZProductCollectionItem::create( (int)$list->attribute( 'productcollection_id' ) );
        $item->setAttribute( 'name', (string)$object->attribute( 'name' ) );
        $item->setAttribute( 'contentobject_id', (int)$object->attribute( 'id' ) );
        $item->setAttribute( 'item_count', 1 );
        $item->store();
        foreach ( $options as $attributeId => $choices )
            foreach ( (array)$choices as $choice )
            {
                $attribute = eZContentObjectAttribute::fetch( (int)$attributeId, $object->attribute( 'current_version' ) );
                if ( !$attribute || (int)$attribute->attribute( 'contentobject_id' ) !== (int)$object->attribute( 'id' ) )
                    continue;
                $data = $attribute->dataType()->productOptionInformation( $attribute, $choice, $item );
                if ( $data )
                    eZProductCollectionItemOption::create( $item->attribute( 'id' ), $data['id'], $data['name'], $data['value'], 0, (int)$attributeId )->store();
            }
        $db->commit();
        return self::wishlistAnswer( $list );
    }

    public static function wishlistRemove( array $input, expApiOperationCall $call )
    {
        $list = eZWishList::currentWishList();
        $item = eZProductCollectionItem::fetch( (int)$input['itemId'] );
        if ( !$item instanceof eZProductCollectionItem || (int)$item->attribute( 'productcollection_id' ) !== (int)$list->attribute( 'productcollection_id' ) )
            throw new expApiProblem( 404, 'There is no item ' . (int)$input['itemId'] . ' on this wish list.' );
        $item->remove();
        return self::wishlistAnswer( $list );
    }
}

?>
