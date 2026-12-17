<?php
/**
 * GET /resolve takes the URL alias as urlAlias since 6.0.15. A query parameter named path collided with the local
 * variable of the request path in generated clients (the Dart client of the core contract sent path=/resolve whatever
 * the caller gave); path stays for one release, deprecated, and urlAlias wins when both are sent. Checks the core
 * contract (share/api/exponential-core.openapi.json and the generator) and the controller. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentapi/expContentApiResolveParameterTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expContentApiResolveParameterTest extends PHPUnit\Framework\TestCase
{
    private static function parameters( array $document )
    {
        $result = array();
        foreach ( $document['paths']['/resolve']['get']['parameters'] as $parameter )
            if ( isset( $parameter['name'] ) )
                $result[$parameter['name']] = $parameter;
        return $result;
    }

    public function testTheCoreContractNamesUrlAliasAndDeprecatesPath()
    {
        foreach ( array( 'generated' => expContentApiOpenApi::core()->document(),
                         'committed' => json_decode( (string)file_get_contents( dirname( __DIR__, 5 ) . '/share/api/exponential-core.openapi.json' ), true ) ) as $label => $document )
        {
            $parameters = self::parameters( $document );
            $this->assertArrayHasKey( 'urlAlias', $parameters, $label );
            $this->assertFalse( $parameters['urlAlias']['required'], $label . ': either name may be sent' );
            $this->assertArrayNotHasKey( 'deprecated', $parameters['urlAlias'], $label );
            $this->assertArrayHasKey( 'path', $parameters, $label . ': the old name stays for one release' );
            $this->assertTrue( $parameters['path']['deprecated'], $label );
            $this->assertFalse( $parameters['path']['required'], $label );
        }
    }

    public function testTheControllerPrefersUrlAlias()
    {
        $source = (string)file_get_contents( dirname( __DIR__, 5 ) . '/kernel/classes/contentapi/rest/expcontentapirestcontroller.php' );
        $start = strpos( $source, 'public function doResolve()' );
        $this->assertNotFalse( $start );
        $body = substr( $source, $start, 700 );
        $this->assertLessThan( strpos( $body, "\$this->query( 'path' )" ), strpos( $body, "\$this->query( 'urlAlias' )" ) );
        $this->assertStringContainsString( "if ( \$path === '' )\n            \$path = \$this->query( 'path' );", $body );
    }
}
