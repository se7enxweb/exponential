<?php
/**
 * Tests of the SQL the tree node fetches add for the content/read limitations of a user, without the database:
 * eZContentObjectTreeNode::createPermissionCheckingSQL() (one OR group per policy, the limitations of a policy
 * joined by AND, Node and Subtree as alternatives of each other, User_Subtree and User_Section from limited role
 * assignments, object state groups joined once per group (one table, the link limited to the states of the group, with
 * the same nodes as the three-table join of before), the condition of the handler of an extension limitation
 * and no access for one without handler) and createShowInvisibleSQLString().
 *
 * A database handler that only escapes stands in for the real one while a test runs.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/fixtures/ezcontentpermissionsqltestdb.php';

/** Limits a fetch to nodes up to the depth given as the limitation value */
class X1PermissionSQLLimitationHandler implements ezpContentLimitationHandler
{
    public function checkAccess( $limitation, array $values, $functionName, $subject, $userID )
    {
        return false;
    }

    public function permissionSQL( $limitation, array $values, $tableAliasName, $userID )
    {
        return "$tableAliasName.depth <= " . (int)$values[0];
    }
}

/** Answers with a condition that closes the parentheses it is put in and opens a policy of its own */
class X1PermissionSQLBreakoutHandler extends X1PermissionSQLLimitationHandler
{
    public function permissionSQL( $limitation, array $values, $tableAliasName, $userID )
    {
        return '1 = 1 ) OR ( 1 = 1';
    }
}

class eZContentPermissionSQLTest extends PHPUnit\Framework\TestCase
{
    private $db;
    private $hadDB;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        $this->hadDB = array_key_exists( 'eZDBGlobalInstance', $GLOBALS );
        $this->db = $GLOBALS['eZDBGlobalInstance'] ?? null;
        eZDB::setInstance( new eZContentPermissionSQLTestDB() );
    }

    protected function tearDown(): void
    {
        if ( $this->hadDB )
            $GLOBALS['eZDBGlobalInstance'] = $this->db;
        else
            unset( $GLOBALS['eZDBGlobalInstance'] );
        ezpINIHelper::restoreINISettings();
    }

    private function where( $limitationList )
    {
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( $limitationList );
        $this->assertSame( array(), $sql['temp_tables'] );
        return $sql['where'];
    }

    public function testFullAccessAddsNoCondition()
    {
        // An empty list: accessWord 'yes', or a fetch given an empty Limitation
        $this->assertSame( array( 'from' => '', 'where' => '', 'temp_tables' => array() ), eZContentObjectTreeNode::createPermissionCheckingSQL( array() ) );
    }

    public function testNoReadAccessGivesAConditionNoNodeMeets()
    {
        // false: a user without any content/read policy, or whose access array could not be read (fail-closed).
        // The empty condition of before listed every node to such a user.
        $this->assertSame( array( 'from' => '', 'where' => ' AND 0 = 1 ', 'temp_tables' => array() ), eZContentObjectTreeNode::createPermissionCheckingSQL( false ) );
        foreach ( array( 'enabled', 'disabled' ) as $setting )
        {
            ezpINIHelper::setINISetting( 'site.ini', 'RoleSettings', 'PermissionSQLOptimization', $setting );
            $this->assertSame( ' AND 0 = 1 ', eZContentObjectTreeNode::createPermissionCheckingSQL( false, 'ezcontentobject_trash', 'ezcot',
                                                                                                    array( 'paths' => array( '/1/2/' ) ) )['where'], $setting );
        }
    }

    public function testClassAndSectionOfOnePolicyAreJoinedByAnd()
    {
        $this->assertSame( ' AND ((ezcontentobject.contentclass_id in (2, 5) AND ezcontentobject.section_id in (1))) ',
                           $this->where( array( 'p_1' => array( 'Class' => array( 2, 5 ), 'Section' => array( 1 ) ) ) ) );
    }

    public function testPoliciesAreAlternatives()
    {
        $this->assertSame( ' AND ((ezcontentobject.contentclass_id in (2)) OR (ezcontentobject.section_id in (3, 4))) ',
                           $this->where( array( 'p_1' => array( 'Class' => array( 2 ) ), 'p_2' => array( 'User_Section' => array( 3, 4 ) ) ) ) );
    }

    public function testEmptyClassListIsNoCondition()
    {
        $this->assertSame( '', $this->where( array( 'p_1' => array( 'Class' => array() ) ) ) );
        $this->assertSame( ' AND ((ezcontentobject.section_id in (1))) ',
                           $this->where( array( 'p_1' => array( 'Class' => array(), 'Section' => array( 1 ) ) ) ) );
    }

    public function testNodeAndSubtreeArePlacementsThatAreAlternatives()
    {
        $this->assertSame(
            " AND ((( ( ezcontentobject_tree.node_id in (43, 44) ) OR ( ezcontentobject_tree.path_string like '/1/2/%' OR ezcontentobject_tree.path_string like '/1/5/%' ) ))) ",
            $this->where( array( 'p_1' => array( 'Node' => array( 43, 44 ), 'Subtree' => array( '/1/2/', '/1/5/' ) ) ) ) );
    }

    public function testUserSubtreeNarrowsThePolicyWithAnd()
    {
        $this->assertSame(
            " AND ((ezcontentobject.contentclass_id in (2) AND ezcontentobject_tree.path_string like '/1/2/77/%')) ",
            $this->where( array( 'p_1' => array( 'Class' => array( 2 ), 'User_Subtree' => array( '/1/2/77/' ) ) ) ) );
    }

    public function testSubtreeValuesAreEscaped()
    {
        $this->assertSame(
            " AND ((( ( ezcontentobject_tree.path_string like '/1/\\'x/%' ) ))) ",
            $this->where( array( 'p_1' => array( 'Subtree' => array( "/1/'x/" ) ) ) ) );
    }

    public function testTableAliasIsUsedForPlacements()
    {
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array( array( 'Node' => array( 2 ), 'User_Subtree' => array( '/1/' ) ) ), 'ezcontentobject_tree', 't' );
        $this->assertSame( " AND ((t.path_string like '/1/%' AND ( ( t.node_id in (2) ) ))) ", $sql['where'] );
    }

    public function testStateGroupsAreJoinedOncePerGroup()
    {
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array(
            'p_1' => array( 'StateGroup_ez_lock' => array( 1 ), 'StateGroup_other' => array( 5, 6 ) ),
            'p_2' => array( 'StateGroup_ez_lock' => array( 2 ) ),
        ) );
        $this->assertSame( 2, substr_count( $sql['from'], 'INNER JOIN ezcobj_state_link' ) );
        $this->assertStringContainsString( "ezcobj_state_grp_0_perm.identifier = 'ez_lock'", $sql['from'] );
        $this->assertStringContainsString( "ezcobj_state_grp_1_perm.identifier = 'other'", $sql['from'] );
        $this->assertSame( ' AND ((ezcobj_state_0_perm.id = 1 AND ezcobj_state_1_perm.id IN ( 5, 6 )) OR (ezcobj_state_0_perm.id = 2)) ', $sql['where'] );
    }

    public function testStateGroupIdentifierIsEscaped()
    {
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array( array( "StateGroup_a'b" => array( 1 ) ) ) );
        $this->assertStringContainsString( "identifier = 'a\\'b'", $sql['from'] );
    }

    /**
     * The tables of object states, filled: group 1 'lock' (states 1, 2), group 2 'help' (states 3, 4, 5), group 3
     * 'empty' without states. Objects 1 to 6, each on its node; object 4 has no state of 'help', object 5 none at
     * all, object 6 two states of 'help' (which the kernel never writes; the old join gave it two rows).
     *
     * @return PDO
     */
    private function statePDO()
    {
        if ( !extension_loaded( 'pdo_sqlite' ) )
        {
            $this->markTestSkipped( 'pdo_sqlite is not loaded' );
        }
        $pdo = new PDO( 'sqlite::memory:' );
        $pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
        $pdo->exec( 'CREATE TABLE ezcontentobject_tree ( node_id INTEGER, contentobject_id INTEGER, path_string TEXT )' );
        $pdo->exec( 'CREATE TABLE ezcontentobject ( id INTEGER, contentclass_id INTEGER, section_id INTEGER, owner_id INTEGER )' );
        $pdo->exec( 'CREATE TABLE ezcobj_state_group ( id INTEGER, identifier TEXT )' );
        $pdo->exec( 'CREATE TABLE ezcobj_state ( id INTEGER, group_id INTEGER, identifier TEXT )' );
        $pdo->exec( 'CREATE TABLE ezcobj_state_link ( contentobject_id INTEGER, contentobject_state_id INTEGER )' );
        $pdo->exec( "INSERT INTO ezcobj_state_group VALUES ( 1, 'lock' ), ( 2, 'help' ), ( 3, 'empty' )" );
        $pdo->exec( "INSERT INTO ezcobj_state VALUES ( 1, 1, 'a' ), ( 2, 1, 'b' ), ( 3, 2, 'c' ), ( 4, 2, 'd' ), ( 5, 2, 'e' )" );
        $links = array( 1 => array( 1, 3 ), 2 => array( 2, 4 ), 3 => array( 1, 5 ), 4 => array( 2 ), 5 => array(), 6 => array( 1, 3, 4 ) );
        foreach ( $links as $objectID => $stateIDs )
        {
            $pdo->exec( "INSERT INTO ezcontentobject_tree VALUES ( $objectID, $objectID, '/1/2/$objectID/' )" );
            $pdo->exec( "INSERT INTO ezcontentobject VALUES ( $objectID, 2, " . ( $objectID % 2 ? 1 : 3 ) . ", 14 )" );
            foreach ( $stateIDs as $stateID )
            {
                $pdo->exec( "INSERT INTO ezcobj_state_link VALUES ( $objectID, $stateID )" );
            }
        }
        return $pdo;
    }

    /** The node ids a condition lets through, as the node list query asks for them (with DISTINCT when it keeps it) */
    private function nodeIDs( PDO $pdo, array $sql )
    {
        $distinct = eZContentObjectTreeNode::nodeListNeedsDistinct( array( 'permission' => $sql ), 'auto' ) ? 'DISTINCT ' : '';
        $query = "SELECT $distinct ezcontentobject_tree.node_id FROM ezcontentobject_tree " .
                 'INNER JOIN ezcontentobject ON ezcontentobject.id = ezcontentobject_tree.contentobject_id ' .
                 $sql['from'] . ' WHERE 1 = 1 ' . $sql['where'] . ' ORDER BY 1';
        return array_map( 'intval', $pdo->query( $query )->fetchAll( PDO::FETCH_COLUMN ) );
    }

    /**
     * With the states of the group read (as numbers, once per group), no table is joined: the whole condition asks
     * for a state link of each group, a policy for a link to one of its states of that group
     */
    public function testAStateGroupJoinsNoTableWhenItsStatesAreKnown()
    {
        $db = new eZContentPermissionSQLTestDB( $this->statePDO() );
        eZDB::setInstance( $db );
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array(
            'p_1' => array( 'StateGroup_lock' => array( 1 ), 'StateGroup_help' => array( 3, 5, 3 ) ),
            'p_2' => array( 'StateGroup_lock' => array( 2, 4 ) ),
            'p_3' => array( 'Section' => array( 2 ), 'StateGroup_help' => array( 1 ) ),
        ) );
        $this->assertSame( '', $sql['from'] );
        $this->assertSame( array(), $sql['temp_tables'] );
        $this->assertSame( ' AND EXISTS (SELECT 1 FROM ezcobj_state_link ezcobj_state_lnk_0_perm WHERE ezcobj_state_lnk_0_perm.contentobject_id = ezcontentobject.id AND ezcobj_state_lnk_0_perm.contentobject_state_id IN ( 1, 2 ))' .
                           ' AND EXISTS (SELECT 1 FROM ezcobj_state_link ezcobj_state_lnk_1_perm WHERE ezcobj_state_lnk_1_perm.contentobject_id = ezcontentobject.id AND ezcobj_state_lnk_1_perm.contentobject_state_id IN ( 3, 4, 5 ))' .
                           ' AND ((EXISTS (SELECT 1 FROM ezcobj_state_link ezcobj_state_0_perm WHERE ezcobj_state_0_perm.contentobject_id = ezcontentobject.id AND ezcobj_state_0_perm.contentobject_state_id = 1)' .
                           ' AND EXISTS (SELECT 1 FROM ezcobj_state_link ezcobj_state_1_perm WHERE ezcobj_state_1_perm.contentobject_id = ezcontentobject.id AND ezcobj_state_1_perm.contentobject_state_id IN ( 3, 5 )))' .
                           ' OR (EXISTS (SELECT 1 FROM ezcobj_state_link ezcobj_state_0_perm WHERE ezcobj_state_0_perm.contentobject_id = ezcontentobject.id AND ezcobj_state_0_perm.contentobject_state_id = 2))' .
                           ' OR (ezcontentobject.section_id in (2) AND 1 = 0)) ',
                           $sql['where'] );
        $this->assertCount( 2, $db->queries );
        // No join, but the list keeps DISTINCT, which decides the order of nodes with the same sort value
        $this->assertTrue( $sql['distinct'] );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( array( 'permission' => $sql ), 'auto' ) );
    }

    /**
     * The condition without joins lets through the same nodes as the three-table join of before
     * (PermissionSQLOptimization disabled), for the policies of a visitor role and an editor role, an unknown group, a
     * group without states and values of another group: objects without a state of the group stay out, as before,
     * also for the policies without a state limitation
     */
    public function testTheStateJoinLetsThroughTheNodesOfTheThreeTableJoin()
    {
        $pdo = $this->statePDO();
        eZDB::setInstance( new eZContentPermissionSQLTestDB( $pdo ) );
        $lists = array(
            'visitor' => array( 'p_1' => array( 'Section' => array( 1 ), 'Node' => array( 2 ), 'Subtree' => array( '/1/2/3/', '/1/5/' ) ),
                                'p_2' => array( 'Section' => array( 3 ), 'StateGroup_help' => array( 4 ) ),
                                'p_3' => array( 'Node' => array( 6 ) ) ),
            'editor'  => array( 'p_1' => array( 'Section' => array( 1, 3 ), 'User_Subtree' => array( '/1/2/' ) ),
                                'p_2' => array( 'StateGroup_help' => array( 3, 5 ), 'StateGroup_lock' => array( 1 ) ) ),
            'unknown' => array( 'p_1' => array( 'StateGroup_nosuchgroup' => array( 1 ) ), 'p_2' => array( 'Section' => array( 1 ) ) ),
            'empty'   => array( 'p_1' => array( 'StateGroup_empty' => array( 1 ) ), 'p_2' => array( 'Section' => array( 3 ) ) ),
            'other'   => array( 'p_1' => array( 'StateGroup_help' => array( 1, 2 ) ) ),
            'mixed'   => array( 'p_1' => array( 'StateGroup_help' => array( 1, 4 ), 'StateGroup_lock' => array( 1, 2 ) ),
                                'p_2' => array( 'StateGroup_help' => array( 3 ), 'Section' => array( 1 ) ) ),
        );
        $expected = array( 'visitor' => array( 2, 3, 6 ), 'editor' => array( 1, 2, 3, 6 ), 'unknown' => array(), 'empty' => array(),
                           'other' => array(), 'mixed' => array( 1, 2, 6 ) );
        foreach ( $lists as $name => $list )
        {
            ezpINIHelper::setINISetting( 'site.ini', 'RoleSettings', 'PermissionSQLOptimization', 'disabled' );
            $before = eZContentObjectTreeNode::createPermissionCheckingSQL( $list );
            $this->assertStringContainsString( 'INNER JOIN ezcobj_state_group', $before['from'], $name );
            ezpINIHelper::setINISetting( 'site.ini', 'RoleSettings', 'PermissionSQLOptimization', 'enabled' );
            $now = eZContentObjectTreeNode::createPermissionCheckingSQL( $list );
            $this->assertSame( '', $now['from'], $name );
            $this->assertSame( $expected[$name], $this->nodeIDs( $pdo, $before ), "$name before" );
            $this->assertSame( $expected[$name], $this->nodeIDs( $pdo, $now ), "$name now" );
        }
        $this->assertStringStartsWith( ' AND 0 = 1 AND ', eZContentObjectTreeNode::createPermissionCheckingSQL( $lists['unknown'] )['where'] );
    }

    /** A state limitation without values gives its policy no access, with the states of the group read or not */
    public function testAStateLimitationWithoutValuesGivesNoAccess()
    {
        eZDB::setInstance( new eZContentPermissionSQLTestDB( $this->statePDO() ) );
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array( array( 'StateGroup_lock' => array() ) ) );
        $this->assertStringEndsWith( ' AND ((1 = 0)) ', $sql['where'] );
        eZDB::setInstance( new eZContentPermissionSQLTestDB() );
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array( array( 'StateGroup_lock' => array() ) ) );
        $this->assertSame( ' AND ((ezcobj_state_0_perm.id = 0)) ', $sql['where'] );
    }

    /** When the states of the group cannot be read, the three tables are joined as before */
    public function testTheThreeTableJoinWhenTheStatesCannotBeRead()
    {
        $db = new eZContentPermissionSQLTestDB();
        eZDB::setInstance( $db );
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array( array( 'StateGroup_lock' => array( 1 ) ) ) );
        $this->assertSame( 1, count( $db->queries ) );
        $this->assertStringContainsString( "INNER JOIN ezcobj_state_group ezcobj_state_grp_0_perm ON (ezcobj_state_grp_0_perm.identifier = 'lock')", $sql['from'] );
        $this->assertSame( ' AND ((ezcobj_state_0_perm.id = 1)) ', $sql['where'] );
    }

    /** The identifier is escaped in the query that reads the states of its group */
    public function testTheGroupIdentifierIsEscapedInTheStateQuery()
    {
        $db = new eZContentPermissionSQLTestDB();
        eZDB::setInstance( $db );
        eZContentObjectTreeNode::createPermissionCheckingSQL( array( array( "StateGroup_a'b" => array( 1 ) ) ) );
        $this->assertCount( 1, $db->queries );
        $this->assertStringContainsString( "ezcobj_state_group.identifier = 'a\\'b'", $db->queries[0] );
    }

    public function testKernelLimitationsOfOtherFunctionsAreIgnored()
    {
        $this->assertSame( '', $this->where( array( 'p_1' => array( 'ParentClass' => array( 1 ), 'Language' => array( 'eng-GB' ) ) ) ) );
    }

    /**
     * A limitation of an extension without a handler (site.ini [RoleSettings] LimitationHandlers[]) gives its policy
     * no access; it was ignored, and the fetch listed every object the rest of the policy allowed
     */
    public function testExtensionLimitationWithoutAHandlerClosesItsPolicy()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'RoleSettings', 'LimitationHandlers', array() );
        $this->assertSame( ' AND ((ezcontentobject.contentclass_id in (2) AND 1 = 0) OR (ezcontentobject.section_id in (3))) ',
                           $this->where( array( 'p_1' => array( 'Class' => array( 2 ), 'X1Limitation' => array( 1 ) ),
                                                'p_2' => array( 'Section' => array( 3 ) ) ) ) );
        $this->assertSame( ' AND ((1 = 0)) ', $this->where( array( 'p_1' => array( 'X1Limitation' => array( 1 ) ) ) ) );
    }

    /** The condition of the handler joins the other limitations of its policy */
    public function testExtensionLimitationWithAHandlerAddsItsCondition()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'RoleSettings', 'LimitationHandlers', array( 'X1Limitation' => 'X1PermissionSQLLimitationHandler' ) );
        // The handler is asked for the current user: a stand-in, so no session or database is needed
        $hadUser = array_key_exists( 'eZUserGlobalInstance_', $GLOBALS );
        $user = $hadUser ? $GLOBALS['eZUserGlobalInstance_'] : null;
        $GLOBALS['eZUserGlobalInstance_'] = new eZUser( array( 'contentobject_id' => eZUser::anonymousId(), 'login' => 'x1anonymous' ) );
        try
        {
            $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array( 'p_1' => array( 'Class' => array( 2 ), 'X1Limitation' => array( 4 ) ) ), 'ezcontentobject_tree', 't' );
        }
        finally
        {
            if ( $hadUser )
                $GLOBALS['eZUserGlobalInstance_'] = $user;
            else
                unset( $GLOBALS['eZUserGlobalInstance_'] );
        }
        $this->assertSame( ' AND ((ezcontentobject.contentclass_id in (2) AND ( t.depth <= 4 ))) ', $sql['where'] );
    }

    /**
     * The values of the Class, Section, Node and state limitations are cast to integers: a value that got into a
     * policy some other way than through the role editor cannot change the condition
     */
    public function testKernelLimitationValuesAreIntegers()
    {
        $this->assertSame( ' AND ((ezcontentobject.contentclass_id in (2, 1) AND ezcontentobject.section_id in (3))) ',
                           $this->where( array( 'p_1' => array( 'Class' => array( '2', '1) OR (1=1' ), 'Section' => array( '3 OR 1=1' ) ) ) ) );
        $this->assertSame( ' AND ((( ( ezcontentobject_tree.node_id in (43) ) ))) ',
                           $this->where( array( 'p_1' => array( 'Node' => array( '43) OR (1=1' ) ) ) ) );
        $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array( array( 'StateGroup_a' => array( '1 OR 1=1' ) ),
                                                                            array( 'StateGroup_b' => array( '2 x', '3' ) ) ) );
        $this->assertSame( ' AND ((ezcobj_state_0_perm.id = 1) OR (ezcobj_state_1_perm.id IN ( 2, 3 ))) ', $sql['where'] );
    }

    /** A handler's condition that would leave its parentheses closes the policy instead */
    public function testAConditionThatLeavesItsParenthesesClosesThePolicy()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'RoleSettings', 'LimitationHandlers', array( 'X1Limitation' => 'X1PermissionSQLBreakoutHandler' ) );
        ezpContentLimitation::resetCache();
        $hadUser = array_key_exists( 'eZUserGlobalInstance_', $GLOBALS );
        $user = $hadUser ? $GLOBALS['eZUserGlobalInstance_'] : null;
        $GLOBALS['eZUserGlobalInstance_'] = new eZUser( array( 'contentobject_id' => eZUser::anonymousId(), 'login' => 'x1anonymous' ) );
        try
        {
            $sql = eZContentObjectTreeNode::createPermissionCheckingSQL( array( 'p_1' => array( 'Class' => array( 2 ), 'X1Limitation' => array( 4 ) ) ), 'ezcontentobject_tree', 't' );
        }
        finally
        {
            if ( $hadUser )
                $GLOBALS['eZUserGlobalInstance_'] = $user;
            else
                unset( $GLOBALS['eZUserGlobalInstance_'] );
        }
        $this->assertSame( ' AND ((ezcontentobject.contentclass_id in (2) AND 1 = 0)) ', $sql['where'] );
    }

    public function testShowInvisibleSQLString()
    {
        $this->assertSame( '', eZContentObjectTreeNode::createShowInvisibleSQLString( false, true ) );
        $this->assertSame( 'AND ezcontentobject_tree.is_invisible = 0', eZContentObjectTreeNode::createShowInvisibleSQLString( false, false ) );
    }
}
