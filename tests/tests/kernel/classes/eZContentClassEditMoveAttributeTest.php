<?php
/**
 * Tests \Exponential\View\Kernel\ContentClass\Edit::attributeToMove(): the class editor moves
 * only attributes of the class being edited.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @package tests
 */

use Exponential\View\Kernel\ContentClass\Edit;

#[\PHPUnit\Framework\Attributes\Group('ezpDatabaseTestCase')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentClassEditMoveAttributeTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    private $classIDs = array();
    private $attributeIDs = array();

    protected function setUp(): void
    {
        parent::setUp();
        foreach ( array( 'a', 'b' ) as $key )
        {
            $class = eZContentClass::create( 14, array(), 'eng-GB' );
            $class->store();
            $this->classIDs[$key] = (int)$class->attribute( 'id' );
            for ( $n = 1; $n <= 3; $n++ )
            {
                $attribute = eZContentClassAttribute::create( $this->classIDs[$key], 'ezstring', array( 'placement' => $n ), 'eng-GB' );
                $attribute->store();
                $this->attributeIDs[$key][$n] = (int)$attribute->attribute( 'id' );
            }
        }
    }

    private function placements( $key )
    {
        $out = array();
        foreach ( $this->attributeIDs[$key] as $n => $id )
        {
            $attribute = eZContentClassAttribute::fetch( $id, true, eZContentClass::VERSION_STATUS_TEMPORARY );
            $out[$n] = (int)$attribute->attribute( 'placement' );
        }
        return $out;
    }

    public function testOwnAttributeIsMovable()
    {
        $attribute = Edit::attributeToMove( (string)$this->attributeIDs['a'][2], $this->classIDs['a'] );
        $this->assertInstanceOf( 'eZContentClassAttribute', $attribute );
        $this->assertSame( $this->attributeIDs['a'][2], (int)$attribute->attribute( 'id' ) );
    }

    public function testAttributeOfAnotherClassIsNotMovable()
    {
        $before = $this->placements( 'b' );
        $attribute = Edit::attributeToMove( (string)$this->attributeIDs['b'][1], $this->classIDs['a'] );
        $this->assertNull( $attribute );
        if ( $attribute !== null )
            $attribute->move( true );
        $this->assertSame( $before, $this->placements( 'b' ) );
    }

    public function testRemovedAttributeIsNotMovable()
    {
        $id = $this->attributeIDs['a'][3];
        eZContentClassAttribute::fetch( $id, true, eZContentClass::VERSION_STATUS_TEMPORARY )->removeThis();
        $this->assertNull( Edit::attributeToMove( (string)$id, $this->classIDs['a'] ) );
    }

    public function testMalformedIDIsNotMovable()
    {
        foreach ( array( array( 1 ), '1e3', '', null ) as $id )
            $this->assertNull( Edit::attributeToMove( $id, $this->classIDs['a'] ) );
    }

    public function testMoveDownSwapsWithTheNextAttribute()
    {
        $attribute = Edit::attributeToMove( $this->attributeIDs['a'][1], $this->classIDs['a'] );
        $this->assertNotNull( $attribute );
        $attribute->move( true );
        $placements = $this->placements( 'a' );
        $this->assertSame( array( 1 => 2, 2 => 1, 3 => 3 ), $placements );
    }
}
