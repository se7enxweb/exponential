<?php
/**
 * eZContentObject keeps its attribute caches in declared properties. eZPersistentObject answers every undeclared
 * property through __get()/__set(), by value: once a declared cache property is unset(), a later
 * "$this->ContentObjectAttributes[$version][$language] = …" writes into a copy ("Indirect modification of overloaded
 * property") and the cache stays empty. Seen when publishing from the edit-conflict page after storeInput().
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class ContentObjectDeclaredPropertiesTest extends PHPUnit\Framework\TestCase
{
    private static function source()
    {
        return (string)file_get_contents( dirname( __DIR__, 4 ) . '/kernel/classes/ezcontentobject.php' );
    }

    public function testNoDeclaredPropertyIsUnset()
    {
        $declared = array();
        foreach ( ( new ReflectionClass( 'eZContentObject' ) )->getProperties() as $property )
        {
            if ( $property->getDeclaringClass()->getName() === 'eZContentObject' && !$property->isStatic() )
                $declared[] = $property->getName();
        }
        $this->assertContains( 'ContentObjectAttributes', $declared );
        $this->assertContains( 'DataMap', $declared );

        preg_match_all( '/unset\(\s*\$this->(\w+)\s*\)/', self::source(), $m );
        $this->assertSame( array(), array_values( array_intersect( array_unique( $m[1] ), $declared ) ),
            'declared properties unset in eZContentObject (empty them instead)' );
    }

    public function testStoreInputEmptiesTheAttributeCache()
    {
        $source = self::source();
        $at = strpos( $source, 'function storeInput(' );
        $this->assertNotFalse( $at );
        $end = strpos( $source, "\n    }\n", $at );
        $body = substr( $source, $at, $end - $at );
        $this->assertStringContainsString( '$this->ContentObjectAttributes = array();', $body );
    }
}
