<?php
/**
 * Hooks and deliveries reach templates as objects; the template engine reads them through attribute().
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class expWorkflowTemplateAccessTest extends TestCase
{
    public function testAHookShowsItsPublicPropertiesToTemplates(): void
    {
        $hook = new expWorkflowHook( array( 'name' => 'Test-Hook', 'url' => 'https://example.invalid/x', 'enabled' => true ) );
        self::assertTrue( $hook->hasAttribute( 'name' ) );
        self::assertSame( 'Test-Hook', $hook->attribute( 'name' ) );
        self::assertSame( 'https://example.invalid/x', $hook->attribute( 'url' ) );
        self::assertTrue( (bool) $hook->attribute( 'enabled' ) );
        self::assertFalse( $hook->hasAttribute( 'nope' ) );
        self::assertNull( $hook->attribute( 'nope' ) );
    }

    public function testTheTemplatesReadOnlyPropertiesBothClassesHave(): void
    {
        $root = dirname( __DIR__, 3 ) . '/design/admin4/templates/expworkflow/hooks';
        $hookNames = ( new expWorkflowHook( array() ) )->attributes();
        $deliveryNames = ( new ReflectionClass( 'expWorkflowDelivery' ) )->newInstanceWithoutConstructor()->attributes();
        foreach ( array( 'list.tpl', 'log.tpl', 'test.tpl' ) as $file )
        {
            $source = (string) file_get_contents( $root . '/' . $file );
            preg_match_all( '/\$(?:row\.)?hook\.(\w+)/', $source, $h );
            foreach ( array_unique( $h[1] ) as $name )
                self::assertContains( $name, $hookNames, "$file: hook.$name" );
            preg_match_all( '/\$(?:row\.last|delivery)\.(\w+)/', $source, $d );
            foreach ( array_unique( $d[1] ) as $name )
                self::assertContains( $name, $deliveryNames, "$file: delivery.$name" );
        }
    }
}
