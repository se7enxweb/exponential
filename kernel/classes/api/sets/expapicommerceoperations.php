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
        );
    }

    public function operations()
    {
        $currency = array( 'type' => 'string', 'pattern' => '^[A-Za-z]{3}$', 'description' => 'Also the price in this currency (ISO 4217), by the currency table.' );
        $paging = array( 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                         'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) );
        return array(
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
}

?>
