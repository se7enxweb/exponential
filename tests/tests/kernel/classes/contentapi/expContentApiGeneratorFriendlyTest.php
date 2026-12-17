<?php
/**
 * The core contract is written so that OpenAPI Generator keeps its meaning: no allOf in the core document (the
 * generator dropped the 3.1 nullable types of properties it copied out of allOf, so a generated Content claimed that
 * published, location ... are never null), and Content without classes carries the properties of ContentBase with
 * the same types and nullability. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentapi/expContentApiGeneratorFriendlyTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expContentApiGeneratorFriendlyTest extends PHPUnit\Framework\TestCase
{
    public function testTheCoreDocumentHasNoAllOf()
    {
        $json = (string)file_get_contents( dirname( __DIR__, 5 ) . '/share/api/exponential-core.openapi.json' );
        $this->assertStringNotContainsString( '"allOf"', $json );
        $this->assertStringNotContainsString( '"allOf"', expContentApiOpenApi::core()->json() );
    }

    public function testContentWithoutClassesIsContentBase()
    {
        $schemas = expContentApiOpenApi::core()->document()['components']['schemas'];
        $this->assertSame( $schemas['ContentBase']['properties'], $schemas['Content']['properties'] );
        $this->assertSame( $schemas['ContentBase']['required'], $schemas['Content']['required'] );
        $this->assertSame( array( 'string', 'null' ), $schemas['Content']['properties']['published']['type'] );
    }

    public function testEveryCacheableGetTakesIfNoneMatch()
    {
        foreach ( array( 'core' => expContentApiOpenApi::core(), 'extended' => expContentApiOpenApi::extended() ) as $label => $generator )
        {
            foreach ( $generator->document()['paths'] as $path => $item )
            {
                if ( !isset( $item['get']['responses']['304'] ) )
                    continue;
                $refs = array();
                foreach ( isset( $item['get']['parameters'] ) ? $item['get']['parameters'] : array() as $parameter )
                    $refs[] = isset( $parameter['$ref'] ) ? $parameter['$ref'] : strtolower( (string)$parameter['name'] );
                $this->assertTrue( in_array( '#/components/parameters/IfNoneMatch', $refs, true ) || in_array( 'if-none-match', $refs, true ),
                                   "$label: GET $path answers 304 and must take If-None-Match" );
            }
        }
    }
}
