<?php
/**
 * The set commerce (expApiCommerceOperations, doc/eng-us/headless/commerce.md) without a database: the set is valid
 * and off by default, products are public and orders internal for signed-in users, a price and a product in the
 * contract's names (another currency, no price), and an order without the customer's e-mail, account name, user id
 * or the staff who changed its status.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiCommerceOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheSetIsValidAndOff()
    {
        $this->assertNotContains( 'commerce', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiCommerceOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiCommerceOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $seen = array();
        foreach ( $catalogue->operations() as $operation )
            $seen[$operation['id']] = array( $operation['policy'], $operation['internal'], $operation['kind'] );
        $this->assertSame( array( 'public', false, 'query' ), $seen['commerce.products'] );
        $this->assertSame( array( 'public', false, 'query' ), $seen['commerce.product'] );
        $this->assertSame( array( 'user', true, 'query' ), $seen['commerce.orders'] );
        $this->assertSame( array( 'user', true, 'query' ), $seen['commerce.order'] );
    }

    public function testAProductInTheContractsNames()
    {
        $price = array( 'attribute' => 'price', 'currency' => 'EUR', 'price' => 119.0, 'inc_vat' => 119.0, 'ex_vat' => 100.0, 'vat_percent' => 19.0, 'is_vat_included' => true,
                        'discount_percent' => 0.0, 'discount_inc_vat' => 119.0, 'discount_ex_vat' => 100.0, 'has_discount' => false,
                        'in_currency' => array( 'currency' => 'USD', 'inc_vat' => 130.5, 'ex_vat' => 109.66 ) );
        $answer = expApiCommerceOperations::productAnswer( array( 'node_id' => 61, 'object_id' => 59, 'parent_node_id' => 60, 'name' => 'Lamp', 'class' => 'product',
                                                                  'url_alias' => 'Shop/Lamp', 'published' => '2026-12-05T00:00:00+00:00', 'price' => $price, 'has_options' => true ) );
        $this->assertSame( 119.0, $answer['price']['incVat'] );
        $this->assertTrue( $answer['price']['vatIncluded'] );
        $this->assertSame( array( 'currency' => 'USD', 'incVat' => 130.5, 'exVat' => 109.66 ), $answer['price']['inCurrency'] );
        $provider = new expApiCommerceOperations();
        $schemas = $provider->schemas();
        $this->assertSame( $schemas['CommerceProduct']['required'], array_keys( $answer ) );
        $this->assertSame( $schemas['CommercePrice']['required'], array_keys( $answer['price'] ) );
        unset( $price['in_currency'] );
        $this->assertNull( expApiCommerceOperations::priceAnswer( $price )['inCurrency'] );
        $this->assertNull( expApiCommerceOperations::priceAnswer( null ), 'a product without a price' );
    }

    public function testAnOrderWithoutPersonalOrStaffData()
    {
        $order = array( 'id' => 7, 'order_nr' => 1007, 'user_id' => 14, 'email' => 'CUSTOMER@example.invalid', 'account_name' => 'ACCOUNTNAME', 'created' => '2026-12-01T10:00:00+00:00',
                        'status_id' => 2, 'status_name' => 'Processing', 'status_modified' => '2026-12-02T10:00:00+00:00', 'is_archived' => false, 'is_temporary' => false,
                        'currency' => 'EUR', 'total_inc_vat' => 119.0, 'total_ex_vat' => 100.0, 'siteaccess' => 'SITEACCESS',
                        'items' => array( array( 'id' => 1, 'object_id' => 59, 'node_id' => 61, 'name' => 'Lamp', 'count' => 1, 'unit_price' => 119.0, 'is_vat_included' => true,
                                                 'vat_percent' => 19.0, 'discount_percent' => 0.0, 'options' => array( array( 'name' => 'Colour', 'value' => 'Red', 'additional_price' => 0.0, 'attribute_id' => 9 ) ),
                                                 'unit_inc_vat' => 119.0, 'unit_ex_vat' => 100.0, 'total_inc_vat' => 119.0, 'total_ex_vat' => 100.0 ) ),
                        'order_items' => array( array( 'id' => 3, 'type' => 'shipping', 'description' => 'Parcel', 'price_inc_vat' => 5.0, 'price_ex_vat' => 4.2, 'vat_percent' => 19.0 ) ),
                        'history' => array( array( 'status_id' => 2, 'modifier_id' => 4242, 'modified' => '2026-12-02T10:00:00+00:00' ) ) );
        $answer = expApiCommerceOperations::orderAnswer( $order, array( 2 => 'Processing' ) );
        $json = json_encode( $answer );
        foreach ( array( 'CUSTOMER', 'ACCOUNTNAME', 'SITEACCESS', '4242', 'user_id' ) as $hidden )
            $this->assertStringNotContainsString( $hidden, $json );
        $this->assertSame( array( array( 'status' => 'Processing', 'modified' => '2026-12-02T10:00:00+00:00' ) ), $answer['history'] );
        $this->assertSame( array( array( 'name' => 'Colour', 'value' => 'Red', 'additionalPrice' => 0.0 ) ), $answer['lines'][0]['options'] );
        $provider = new expApiCommerceOperations();
        $this->assertSame( $provider->schemas()['CommerceOrderDetail']['required'], array_keys( $answer ) );
        unset( $order['items'] );
        $this->assertSame( $provider->schemas()['CommerceOrder']['required'], array_keys( expApiCommerceOperations::orderAnswer( $order ) ) );
    }

    /**
     * Every problem the set's code throws (status and code) is named by an operation of the contract, and the OpenAPI
     * document answers it: generated clients and the SDK's conformance test know every code.
     */
    public function testTheContractNamesEveryProblemTheSetThrows()
    {
        $named = array();
        $catalogue = new expApiOperationCatalogue( array( new expApiCommerceOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        foreach ( $catalogue->operations() as $operation )
        {
            $this->assertArrayHasKey( 422, $operation['problems'], $operation['id'] . ': the input check answers 422 invalid' );
            foreach ( $operation['problems'] as $status => $codes )
                foreach ( $codes as $code )
                    $named[$status . ' ' . $code] = true;
        }
        $thrown = array();
        foreach ( array( 'kernel/classes/api/sets/expapicommerceoperations.php', 'kernel/classes/api/expapibasket.php' ) as $file )
        {
            if ( !is_file( $file ) )
                continue;
            preg_match_all( '/new expApiProblem\(\s*(\d{3}),(.*?)\);/s', file_get_contents( $file ), $matches, PREG_SET_ORDER );
            foreach ( $matches as $m )
            {
                $code = preg_match( "/,\s*'([a-z_]+)'\s*(?:,\s*array\(.*)?$/s", $m[2], $c ) ? $c[1] : expApiProblem::STATUSES[(int)$m[1]][0];
                $thrown[] = $m[1] . ' ' . $code;
            }
        }
        $this->assertNotEmpty( $thrown );
        foreach ( array_unique( $thrown ) as $problem )
            $this->assertArrayHasKey( $problem, $named, "thrown but not named in the contract: $problem" );

        $document = $catalogue->addToDocument( array( 'paths' => array(), 'tags' => array(), 'components' => array( 'schemas' => array(
            'Problem' => array( 'type' => 'object', 'properties' => array( 'code' => array( 'type' => 'string', 'enum' => array( 'bad_request', 'not_found' ) ) ) ) ) ) ) );
        $operation = $catalogue->operation( 'commerce.order' );
        $responses = $document['paths'][$operation['path']]['get']['responses'];
        $this->assertSame( array( 'not_found' ), $responses['404']['content']['application/problem+json']['schema']['allOf'][1]['properties']['code']['enum'] );
        $this->assertArrayHasKey( '422', $responses );
    }

    /**
     * The basket names 403 form_token; the catalogue answers 403 forbidden and insufficient_scope for it too (a read-only
     * API key adding a line), so the document lists all three, and the 422 of a refusal keeps the input check's invalid.
     */
    public function testTheBasketKeepsTheCataloguesOwnCodesBesideItsOwn()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiCommerceOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $document = $catalogue->addToDocument( expContentApiOpenApi::contentApi()->document() );
        $responses = $document['paths']['/commerce/basket/lines']['post']['responses'];
        $enum = function ( $status ) use ( $responses ) {
            return $responses[$status]['content']['application/problem+json']['schema']['allOf'][1]['properties']['code']['enum'];
        };
        $this->assertSame( array( 'form_token', 'forbidden', 'insufficient_scope' ), $enum( '403' ) );
        $this->assertContains( 'unauthorized', $enum( '401' ) );
        $this->assertContains( 'invalid', $enum( '422' ) );
        $this->assertSame( array( 'internal', 'contract_violation' ), $enum( '500' ) );
        $this->assertSame( array( 'checkout_running' ), $enum( '409' ) );
        foreach ( $document['paths'] as $path => $item )
        {
            foreach ( $item as $method => $operation )
            {
                if ( isset( $operation['responses']['403']['content'] ) )
                {
                    $codes = $operation['responses']['403']['content']['application/problem+json']['schema']['allOf'][1]['properties']['code']['enum'];
                    $this->assertContains( 'insufficient_scope', $codes, "$method $path" );
                    $this->assertContains( 'forbidden', $codes, "$method $path" );
                }
            }
        }
    }
}
