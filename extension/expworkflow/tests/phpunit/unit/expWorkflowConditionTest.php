<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** D:add-workflow-condition-transitions/2 */
class expWorkflowConditionTest extends TestCase
{
    private function facts(): array
    {
        return array(
            'attributes' => array(
                'title' => array( 'datatype' => 'ezstring', 'filled' => true, 'alt_text' => false, 'relations' => 0 ),
                'image' => array( 'datatype' => 'ezimage', 'filled' => true, 'alt_text' => true, 'relations' => 0 ),
                'authors' => array( 'datatype' => 'ezobjectrelationlist', 'filled' => false, 'alt_text' => false, 'relations' => 0 ),
            ),
            'related' => array( 'image' ),
        );
    }

    private function keys( $when ): array
    {
        return array_map( static function ( array $f ) { return $f['key']; }, expWorkflowCondition::findings( $when ) );
    }

    public function testEmptyConditionIsAFinding(): void
    {
        foreach ( array( null, array(), array( 'all' => array() ), 'x', array( 'all' => 'x' ) ) as $when )
            self::assertSame( array( 'condition_missing' ), $this->keys( $when ) );
    }

    public function testTwentyOneTestsAreTooMany(): void
    {
        $all = array_fill( 0, 21, array( 'test' => 'filled', 'attribute' => 'title' ) );
        self::assertSame( array( array( 'key' => 'condition_too_many', 'params' => array( 'count' => 21, 'max' => 20 ) ) ),
            expWorkflowCondition::findings( array( 'all' => $all ) ) );
        self::assertSame( array(), expWorkflowCondition::findings( array( 'all' => array_slice( $all, 0, 20 ) ) ) );
    }

    public function testUnknownTestIsNamed(): void
    {
        self::assertSame( array( array( 'key' => 'condition_unknown_test', 'params' => array( 'test' => 'length' ) ) ),
            expWorkflowCondition::findings( array( 'all' => array( array( 'test' => 'length' ) ) ) ) );
    }

    public function testMalformedTestsAreFindingsNotWarnings(): void
    {
        $when = array( 'all' => array(
            array( 'test' => 'filled', 'attribute' => 'title' ),
            'filled',
            array( 'test' => 'filled', 'attribute' => 'title', 'min' => 1 ),
            array( 'test' => 'filled' ),
            array( 'test' => 'related', 'attribute' => 'title' ),
            array( 'test' => 'alt_text', 'attribute' => '' ),
        ) );
        $indexes = array();
        foreach ( expWorkflowCondition::findings( $when ) as $f )
        {
            self::assertSame( 'condition_test_invalid', $f['key'] );
            $indexes[] = $f['params']['index'];
        }
        self::assertSame( array( 2, 3, 4, 5, 6 ), $indexes );
        self::assertSame( array( 'condition_missing' ), $this->keys( array( 'all' => array( '0' => array( 'test' => 'filled', 'attribute' => 'a' ), '2' => array( 'test' => 'filled', 'attribute' => 'a' ) ) ) ) );
        self::assertSame( array(), expWorkflowCondition::tests( $when ) );
    }

    public function testHoldsNeedsEveryTest(): void
    {
        $when = array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title' ), array( 'test' => 'alt_text', 'attribute' => 'image' ) ) );
        self::assertTrue( expWorkflowCondition::holds( $when, $this->facts() ) );
        $facts = $this->facts();
        $facts['attributes']['image']['alt_text'] = false;
        self::assertFalse( expWorkflowCondition::holds( $when, $facts ) );
        self::assertFalse( expWorkflowCondition::holds( null, $this->facts() ) );
    }

    public function testRelationNeedsAtLeastOneRelation(): void
    {
        $when = array( 'all' => array( array( 'test' => 'relation', 'attribute' => 'authors' ) ) );
        self::assertFalse( expWorkflowCondition::holds( $when, $this->facts() ) );
        $facts = $this->facts();
        $facts['attributes']['authors']['relations'] = 2;
        self::assertTrue( expWorkflowCondition::holds( $when, $facts ) );
    }

    public function testMissingAttributeFailsTheTest(): void
    {
        foreach ( array( 'filled', 'alt_text', 'relation' ) as $test )
        {
            $when = array( 'all' => array( array( 'test' => $test, 'attribute' => 'nope' ) ) );
            self::assertFalse( expWorkflowCondition::holds( $when, $this->facts() ) );
            self::assertFalse( expWorkflowCondition::holds( $when, array() ) );
        }
    }

    public function testRelatedWithAndWithoutClass(): void
    {
        $facts = $this->facts();
        self::assertTrue( expWorkflowCondition::holds( array( 'all' => array( array( 'test' => 'related' ) ) ), $facts ) );
        self::assertTrue( expWorkflowCondition::holds( array( 'all' => array( array( 'test' => 'related', 'class' => '' ) ) ), $facts ) );
        self::assertTrue( expWorkflowCondition::holds( array( 'all' => array( array( 'test' => 'related', 'class' => 'image' ) ) ), $facts ) );
        self::assertFalse( expWorkflowCondition::holds( array( 'all' => array( array( 'test' => 'related', 'class' => 'person' ) ) ), $facts ) );
        $facts['related'] = array();
        self::assertFalse( expWorkflowCondition::holds( array( 'all' => array( array( 'test' => 'related' ) ) ), $facts ) );
    }

    public function testUnmetListsFailingTestsInOrder(): void
    {
        $a = array( 'test' => 'relation', 'attribute' => 'authors' );
        $b = array( 'test' => 'filled', 'attribute' => 'title' );
        $c = array( 'test' => 'related', 'class' => 'person' );
        self::assertSame( array( $a, $c ), expWorkflowCondition::unmet( array( 'all' => array( $a, $b, $c ) ), $this->facts() ) );
        self::assertSame( array(), expWorkflowCondition::unmet( array( 'all' => array( $b ) ), $this->facts() ) );
    }

    public function testTwoConditionsMayExpressOr(): void
    {
        $first = array( 'all' => array( array( 'test' => 'related', 'class' => 'person' ) ) );
        $second = array( 'all' => array( array( 'test' => 'related', 'class' => 'image' ) ) );
        self::assertFalse( expWorkflowCondition::holds( $first, $this->facts() ) );
        self::assertTrue( expWorkflowCondition::holds( $second, $this->facts() ) );
    }
}
