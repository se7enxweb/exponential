<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The policy limitation "Workflow stage": value list, function list entry, access decision and fetch condition.
 */
use PHPUnit\Framework\TestCase;

class expWorkflowStageLimitationTest extends TestCase
{
    /** @var array[] object id => instance rows */
    private $instances = array();

    /** @var string[] the stages of the published definitions */
    private $published = array();

    protected function setUp(): void
    {
        $this->instances = array();
        $this->published = array( 'a/draft', 'a/review', 'b/draft', "b/it's", 'c/draft' );
    }

    private function handler(): expWorkflowStageLimitation
    {
        return new expWorkflowStageLimitation(
            function ( $objectId ) { return $this->instances[$objectId] ?? array(); },
            function ( $value ) { return str_replace( "'", "''", $value ); },
            function () { return $this->published; } );
    }

    private function rows( string $identifier, string $stage ): array
    {
        return array( array( 'identifier' => $identifier, 'stage' => $stage ) );
    }

    public function testStageValuesListTheStagesOfEveryDefinition(): void
    {
        $a = json_encode( array( 'identifier' => 'a', 'stages' => array( array( 'id' => 'draft', 'name' => 'Draft' ), array( 'id' => 'review' ), array( 'name' => 'no id' ) ) ) );
        $b = json_encode( array( 'identifier' => 'b', 'stages' => array( array( 'id' => 'draft', 'name' => 'Draft' ) ) ) );
        $this->assertSame( array(
                array( 'id' => 'a/draft', 'name' => 'a: Draft' ),
                array( 'id' => 'a/review', 'name' => 'a: review' ),
                array( 'id' => 'b/draft', 'name' => 'b: Draft' ) ),
            expWorkflowPolicy::stageValues( array( 'a' => $a, 'bad' => 'not json', 'b' => $b ) ) );
    }

    public function testAccessNeedsARunningInstanceInAChosenStage(): void
    {
        $this->instances[1] = $this->rows( 'a', 'draft' );
        $this->instances[2] = $this->rows( 'a', 'review' );
        $h = $this->handler();
        $values = array( 'a/draft', 'b/draft' );
        $this->assertTrue( $h->checkAccess( 'WorkflowStage', $values, 'edit', $this->object( 1 ), 5 ) );
        $this->assertFalse( $h->checkAccess( 'WorkflowStage', $values, 'edit', $this->object( 2 ), 5 ), 'another stage' );
        $this->assertFalse( $h->checkAccess( 'WorkflowStage', $values, 'edit', $this->object( 3 ), 5 ), 'no instance' );
    }

    public function testTheSameIdentifierOfAnotherWorkflowDoesNotMatch(): void
    {
        $this->instances[1] = $this->rows( 'c', 'draft' );
        $this->assertFalse( $this->handler()->checkAccess( 'WorkflowStage', array( 'a/draft', 'b/draft' ), 'edit', $this->object( 1 ), 5 ) );
    }

    public function testARemovedStageMatchesNothing(): void
    {
        $this->instances[1] = $this->rows( 'a', 'draft' );
        $this->assertFalse( $this->handler()->checkAccess( 'WorkflowStage', array( 'a/gone' ), 'edit', $this->object( 1 ), 5 ) );
        $this->assertFalse( $this->handler()->checkAccess( 'WorkflowStage', array(), 'edit', $this->object( 1 ), 5 ) );
    }

    public function testAStageMissingFromThePublishedDefinitionsMatchesNothing(): void
    {
        $this->instances[1] = $this->rows( 'a', 'draft' );
        $this->published = array( 'a/review' );
        $h = $this->handler();
        $this->assertFalse( $h->checkAccess( 'WorkflowStage', array( 'a/draft' ), 'edit', $this->object( 1 ), 5 ) );
        $this->assertFalse( $h->permissionSQL( 'WorkflowStage', array( 'a/draft' ), 'ezcontentobject_tree', 5 ) );
        $this->assertFalse( $h->checkAccess( 'WorkflowStage', array( 'A/draft' ), 'edit', $this->object( 1 ), 5 ), 'exact ids only' );
        $sql = $h->permissionSQL( 'WorkflowStage', array( 'a/draft', 'a/review' ), 'ezcontentobject_tree', 5 );
        $this->assertStringContainsString( "i.stage = 'review'", $sql );
        $this->assertStringNotContainsString( "i.stage = 'draft'", $sql );
    }

    public function testNonStringAndSlashlessValuesNeverMatch(): void
    {
        $this->instances[1] = $this->rows( 'a', 'draft' );
        $h = $this->handler();
        $this->assertFalse( $h->checkAccess( 'WorkflowStage', array( 1, null, array( 'a/draft' ), 'adraft', '/draft', 'a/' ), 'edit', $this->object( 1 ), 5 ) );
        $this->assertFalse( $h->checkAccess( 'WorkflowStage', array( 'a/draft' ), 'edit', null, 5 ) );
    }

    public function testNodeAndVersionSubjectsUseTheirObjectId(): void
    {
        $this->instances[7] = $this->rows( 'a', 'draft' );
        $h = $this->handler();
        $this->assertTrue( $h->checkAccess( 'WorkflowStage', array( 'a/draft' ), 'edit', $this->withAttribute( eZContentObjectTreeNode::class, 'contentobject_id', 7 ), 5 ) );
        $this->assertTrue( $h->checkAccess( 'WorkflowStage', array( 'a/draft' ), 'edit', $this->withAttribute( eZContentObjectVersion::class, 'contentobject_id', 7 ), 5 ) );
    }

    public function testSqlIsOneConditionWithEscapedPairs(): void
    {
        $sql = $this->handler()->permissionSQL( 'WorkflowStage', array( 'a/draft', "b/it's", 'nostage' ), 'ezcontentobject_tree', 5 );
        $this->assertSame( "ezcontentobject.id IN ( SELECT i.object_id FROM expwf_instance i INNER JOIN expwf_definition d ON d.id = i.definition_id"
            . " WHERE i.status = 'running' AND ( ( d.identifier = 'a' AND i.stage = 'draft' ) OR ( d.identifier = 'b' AND i.stage = 'it''s' ) ) )", $sql );
        if ( class_exists( 'ezpContentLimitation' ) )
            $this->assertTrue( ezpContentLimitation::isSelfContainedSQL( $sql ) );
    }

    public function testSqlMatchesNothingWithoutAUsableValue(): void
    {
        $this->assertFalse( $this->handler()->permissionSQL( 'WorkflowStage', array(), 'ezcontentobject_tree', 5 ) );
        $this->assertFalse( $this->handler()->permissionSQL( 'WorkflowStage', array( 'nostage', 5 ), 'ezcontentobject_tree', 5 ) );
    }

    public function testFunctionListAddsTheLimitationToEditAndPublishOnly(): void
    {
        $list = array( 'edit' => array(), 'publish' => array( 'Class' => array( 'name' => 'Class' ) ), 'read' => array() );
        $out = expWorkflowStageLimitation::functionList( $list, 'content' );
        $entry = array( 'name' => 'WorkflowStage', 'label' => 'Workflow stage', 'values' => array(), 'class' => 'expWorkflowPolicy',
            'function' => 'stages', 'parameter' => array() );
        $this->assertSame( $entry, $out['edit']['WorkflowStage'] );
        $this->assertSame( $entry, $out['publish']['WorkflowStage'] );
        $this->assertArrayHasKey( 'Class', $out['publish'] );
        $this->assertSame( array(), $out['read'] );
        $this->assertSame( $list, expWorkflowStageLimitation::functionList( $list, 'user' ) );
        $this->assertSame( array( 'read' => array() ), expWorkflowStageLimitation::functionList( array( 'read' => array() ), 'content' ) );
        $this->assertTrue( method_exists( 'expWorkflowPolicy', 'stages' ) );
    }

    private function object( int $id )
    {
        return $this->withAttribute( eZContentObject::class, 'id', $id );
    }

    /** An instance of the kernel class without its constructor, answering attribute() for one name. */
    private function withAttribute( string $class, string $name, $value )
    {
        $subject = ( new ReflectionClass( $class ) )->newInstanceWithoutConstructor();
        $subject->setAttribute( $name, $value );
        return $subject;
    }
}
