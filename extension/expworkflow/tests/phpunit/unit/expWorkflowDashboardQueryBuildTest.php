<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowDashboardQuery::build() on plain inputs: no database.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowDashboardQueryBuildTest extends TestCase
{
    private function build( array $in )
    {
        return expWorkflowDashboardQuery::build( $in + array( 'definition' => 'news', 'userId' => 7, 'now' => 1000,
            'permission' => array( 'from' => '', 'where' => ' AND tp.path_string LIKE \'/1/2/%\' ' ) ), static function ( $s ) { return addslashes( $s ); } );
    }

    public function testStringsAreEscapedAndIdsCast(): void
    {
        $sql = $this->build( array( 'definition' => "a'b", 'userId' => '7 OR 1=1', 'assignee' => '5x' ) );
        $this->assertStringContainsString( "d.identifier = 'a\\'b'", $sql['where'] );
        $this->assertStringContainsString( 'v.creator_id = 7 ', $sql['where'] );
        $this->assertStringContainsString( 'p.participant_id = 5 AND p.participant_role = 4', $sql['where'] );
    }

    public function testFiltersAreInWhereAndCountIdentically(): void
    {
        $sql = $this->build( array( 'stage' => 'review', 'class' => 'article', 'subtree' => '/1/2/', 'language' => 'ger-DE', 'overdue' => true ) );
        foreach ( array( "i.stage = 'review'", "c.identifier = 'article'", "t.path_string LIKE '/1/2/%'", "i.language_code = 'ger-DE'", 'tm.due < 1000' ) as $part )
        {
            $this->assertStringContainsString( $part, $sql['select'] );
            $this->assertStringContainsString( $part, $sql['count'] );
        }
        $this->assertStringContainsString( ' FROM ' . $sql['from'] . ' WHERE ' . $sql['where'], $sql['select'] );
        $this->assertSame( 'SELECT COUNT(*) AS n FROM ' . $sql['from'] . ' WHERE ' . $sql['where'], $sql['count'] );
        $this->assertStringNotContainsString( 'LIMIT', $sql['count'] );
    }

    public function testSelectCarriesModifiedForTheSeenStamp(): void
    {
        $this->assertStringContainsString( 'i.modified', $this->build( array() )['select'] );
    }

    public function testNoOptionalFilterWithoutInput(): void
    {
        $sql = $this->build( array() );
        $this->assertStringNotContainsString( 'i.stage =', $sql['where'] );
        $this->assertStringNotContainsString( 'participant_role = 4', $sql['where'] );
        $this->assertStringNotContainsString( 'tm.due <', $sql['where'] );
    }

    public function testPaging(): void
    {
        $this->assertSame( 20, expWorkflowDashboardQuery::PAGE_SIZE );
        $this->assertStringContainsString( 'LIMIT 20 OFFSET 0', $this->build( array() )['select'] );
        $this->assertStringContainsString( 'LIMIT 20 OFFSET 20', $this->build( array( 'page' => 2 ) )['select'] );
        $this->assertStringContainsString( 'OFFSET 0', $this->build( array( 'page' => -3 ) )['select'] );
    }

    public function testReadConditionHasPublishedAndUnpublishedBranch(): void
    {
        $where = $this->build( array() )['where'];
        $this->assertStringContainsString( "t.node_id IS NOT NULL AND EXISTS ( SELECT 1 FROM ezcontentobject_tree tp WHERE tp.node_id = t.node_id AND ( tp.path_string LIKE '/1/2/%' ) )", $where );
        $this->assertStringContainsString( 't.node_id IS NULL AND ( v.creator_id = 7 OR EXISTS ( SELECT 1 FROM ezcollab_item_participant_link p WHERE p.collaboration_id = i.collab_id AND p.participant_id = 7 )', $where );
    }

    public function testNoReadAccessShowsOnlyOwnUnpublished(): void
    {
        $where = $this->build( array( 'permission' => array( 'from' => '', 'where' => ' AND 0 = 1 ' ) ) )['where'];
        $this->assertStringContainsString( 'tp.node_id = t.node_id AND ( 0 = 1 )', $where );
    }

    public function testLimitationsPoliciesOrAndLimitationsAnd(): void
    {
        $where = $this->build( array( 'limitations' => array(
            array( 'Workflow' => array( 'news' ), 'Class' => array( '4', '5x' ) ),
            array( 'Section' => array( '3' ), 'Subtree' => array( '/1/2/' ) ),
        ) ) )['where'];
        $this->assertStringContainsString( "( ( d.identifier IN ( 'news' ) AND ezcontentobject.contentclass_id IN ( 4, 5 ) ) OR ( ezcontentobject.section_id IN ( 3 ) AND ( t.path_string LIKE '/1/2/%' ) ) )", $where );
    }

    public function testEmptyLimitationsMatchNothingAndStarMatchesAll(): void
    {
        $this->assertStringContainsString( '0 = 1', $this->build( array( 'limitations' => array() ) )['where'] );
        $this->assertStringNotContainsString( 'ezcontentobject.section_id', $this->build( array( 'limitations' => '*' ) )['where'] );
    }

    public function testMaliciousSubtreeMatchesNothing(): void
    {
        $where = $this->build( array( 'subtree' => "/1/' OR 1=1 --" ) )['where'];
        $this->assertStringContainsString( '0 = 1', $where );
        $this->assertStringNotContainsString( 'OR 1=1', $where );
    }

    public function testKernelShapedFragmentUsesUnaliasedObjectAndStaysInSubselect(): void
    {
        $permission = array(
            'from' => ' INNER JOIN ezcobj_state_link ON ezcobj_state_link.contentobject_id = ezcontentobject.id',
            'where' => ' AND ( ezcontentobject.contentclass_id IN ( 2 ) AND ezcobj_state_link.contentobject_state_id IN ( 1 ) ) ',
        );
        $sql = $this->build( array( 'permission' => $permission ) );
        $this->assertDoesNotMatchRegularExpression( '/\bo\./', $sql['select'] );
        $this->assertStringContainsString( 'JOIN ezcontentobject ON ezcontentobject.id', $sql['from'] );
        $this->assertStringNotContainsString( 'ezcobj_state_link', $sql['from'] );
        $this->assertStringContainsString( 'FROM ezcontentobject_tree tp INNER JOIN ezcobj_state_link', $sql['where'] );
    }

    public function testUnknownAndEmptyLimitationsFailClosedUserScopesApply(): void
    {
        $unknown = $this->build( array( 'limitations' => array( array( 'Mystery' => array( 'x' ) ) ) ) )['where'];
        $this->assertStringContainsString( '( 0 = 1 )', $unknown );
        $empty = $this->build( array( 'limitations' => array( array( 'Class' => array() ) ) ) )['where'];
        $this->assertStringContainsString( '( 0 = 1 )', $empty );
        $user = $this->build( array( 'limitations' => array( array( 'User_Section' => array( '3' ), 'User_Subtree' => array( '/1/2/' ) ) ) ) )['where'];
        $this->assertStringContainsString( 'ezcontentobject.section_id IN ( 3 )', $user );
        $this->assertStringContainsString( "t.path_string LIKE '/1/2/%'", $user );
    }

    public function testAllowsWorkflowFollowsTheWorkflowLimitation(): void
    {
        $this->assertTrue( expWorkflowDashboardQuery::allowsWorkflow( '*', 'a' ) );
        $this->assertTrue( expWorkflowDashboardQuery::allowsWorkflow( array( array( 'Workflow' => array( 'a' ) ) ), 'a' ) );
        $this->assertFalse( expWorkflowDashboardQuery::allowsWorkflow( array( array( 'Workflow' => array( 'a' ) ) ), 'b' ) );
        $this->assertTrue( expWorkflowDashboardQuery::allowsWorkflow( array( array( 'Class' => array( '1' ) ) ), 'b' ) );
        $this->assertFalse( expWorkflowDashboardQuery::allowsWorkflow( array(), 'a' ) );
    }
}
