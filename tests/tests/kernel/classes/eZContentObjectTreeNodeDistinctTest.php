<?php
/**
 * When a node list query keeps SELECT DISTINCT: eZContentObjectTreeNode::nodeListNeedsDistinct() and
 * nodeListDistinctMode() (site.ini [ContentSettings] NodeListDistinct). No database: the decision reads only the SQL
 * parts the builders return. The result sets of both modes are compared on the engines by
 * eZContentObjectTreeNodeDistinctSqliteTest and eZContentObjectTreeNodeDistinctDatabaseTest.
 *
 *  NL-01 the four base tables alone (tree, object, class, name) leave DISTINCT out in auto mode
 *  NL-02 always, and any value other than auto, keeps DISTINCT for every query
 *  NL-03 sorting by node and object columns joins nothing; an attribute, class name or state sort keeps DISTINCT
 *  NL-04 an attribute filter on node and object columns joins nothing; one that joins a table keeps DISTINCT
 *  NL-05 every part of an extended attribute filter keeps DISTINCT
 *  NL-06 a permission condition in the WHERE clause joins nothing; a joined table or a temporary table keeps DISTINCT
 *  NL-07 a GROUP BY keeps DISTINCT
 *  NL-08 a part that is not the builder's array keeps DISTINCT (nothing is known about it)
 *  NL-09 the mode read from site.ini: auto, AUTO with spaces, always, an unknown value
 *  NL-10 the sort strings of the real builder for node and object columns leave DISTINCT out
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/eZContentObjectTreeNodeDistinctTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZContentObjectTreeNodeDistinctTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
    }

    protected function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
    }

    /** The parts of a plain list: no sort join, no filters, a full-access permission condition, no GROUP BY. */
    private static function plain()
    {
        return array(
            'sorting' => array( 'sortCount' => 1, 'sortingFields' => ' path_string ASC', 'attributeJoinCount' => 0,
                                'attributeFromSQL' => '', 'attributeTargetSQL' => '', 'attributeWhereSQL' => '' ),
            'attribute_filter' => array( 'from' => '', 'where' => '' ),
            'extended_attribute_filter' => array( 'tables' => '', 'joins' => '', 'columns' => '', 'group_by' => '' ),
            'permission' => array( 'from' => '', 'where' => '', 'temp_tables' => array() ),
            'group_by' => '',
        );
    }

    private static function with( $part, $key, $value )
    {
        $parts = self::plain();
        if ( $key === null )
            $parts[$part] = $value;
        else
            $parts[$part][$key] = $value;
        return $parts;
    }

    /** NL-01 */
    public function testBaseTablesLeaveDistinctOut()
    {
        $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct( self::plain(), 'auto' ) );
        $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct( array(), 'auto' ), 'no parts at all' );
        $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct(
            array( 'attribute_filter' => self::plain()['attribute_filter'], 'permission' => self::plain()['permission'] ), 'auto' ),
            'the parts of the count query' );
    }

    /** NL-02 */
    public function testAlwaysKeepsDistinct()
    {
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::plain(), 'always' ) );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( array(), 'always' ) );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::plain(), 'disabled' ), 'an unknown mode' );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::plain(), '' ), 'an empty mode' );
    }

    /** NL-03 */
    public function testSortJoins()
    {
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'sorting', 'attributeFromSQL',
            ' INNER JOIN ezcontentobject_attribute a0 ON (a0.contentobject_id = ezcontentobject.id AND a0.contentclassattribute_id = 4)' ), 'auto' ),
            'an attribute sort' );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'sorting', 'attributeTargetSQL', ', a0.sort_key_string' ), 'auto' ),
            'a sort column of a joined table' );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'sorting', 'attributeFromSQL',
            ' INNER JOIN ezcobj_state s0 ON (s0.group_id = 2) INNER JOIN ezcobj_state_link sl0 ON (sl0.contentobject_id = ezcontentobject.id)' ), 'auto' ),
            'a state sort' );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'sorting', 'attributeWhereSQL', ' a0.version = 1 AND' ), 'auto' ),
            'a sort condition' );
    }

    /** NL-04 */
    public function testAttributeFilterJoins()
    {
        $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'attribute_filter', 'where',
            " ( ezcontentobject_tree.modified_subnode < '1757178618' ) AND " ), 'auto' ), 'a filter on a node column (a forum previous/next lookup)' );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( array_merge( self::plain(), array( 'attribute_filter' => array(
            'from' => ' INNER JOIN ezcontentobject_attribute a0 ON (a0.contentobject_id = ezcontentobject.id) ',
            'where' => " a0.contentclassattribute_id = 4 AND a0.sort_key_string = 'x' AND " ) ) ), 'auto' ), 'a filter on an attribute' );
    }

    /** NL-05 */
    public function testExtendedAttributeFilter()
    {
        foreach ( array( 'tables' => ', eztags_attribute_link', 'joins' => ' eztags_attribute_link.object_id = ezcontentobject.id AND ',
                         'columns' => ', eztags_attribute_link.keyword_id', 'group_by' => ' GROUP BY ezcontentobject_tree.node_id' ) as $key => $value )
        {
            $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'extended_attribute_filter', $key, $value ), 'auto' ), $key );
        }
        $nothing = false;
        $empty = eZContentObjectTreeNode::createExtendedAttributeFilterSQLStrings( $nothing );
        $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'extended_attribute_filter', null, $empty ), 'auto' ),
            'no extended attribute filter, as the builder returns it' );
    }

    /** NL-06 */
    public function testPermissionJoins()
    {
        $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'permission', 'where',
            " AND ((ezcontentobject.section_id in (1, 11)) OR (ezcontentobject_tree.path_string like '/1/2/%' AND ezcontentobject.owner_id = '14')) " ),
            'auto' ), 'Section, Subtree and Owner limitations' );
        $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'permission', null,
            eZContentObjectTreeNode::createPermissionCheckingSQL( false ) ), 'auto' ), 'no read access' );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'permission', 'from',
            ' LEFT JOIN ezgroup_perm_tmp_1 ON ezgroup_perm_tmp_1.user_id = ezcontentobject.owner_id' ), 'auto' ), 'a Group limitation' );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'permission', 'temp_tables', array( 'ezgroup_perm_tmp_1' ) ),
            'auto' ), 'a temporary table' );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'permission', 'from',
            ' INNER JOIN ezcobj_state_link ezcobj_state_lnk_0_perm ON (ezcobj_state_lnk_0_perm.contentobject_id = ezcontentobject.id) ' ),
            'auto' ), 'a StateGroup limitation' );
    }

    /** NL-07 */
    public function testGroupBy()
    {
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'group_by', null, 'GROUP BY ezcontentobject.contentclass_id' ), 'auto' ) );
    }

    /** NL-08 */
    public function testUnknownPart()
    {
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'permission', null, false ), 'auto' ) );
        $this->assertTrue( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'attribute_filter', null, 'INNER JOIN x' ), 'auto' ) );
    }

    /** NL-09 */
    public function testModeFromSettings()
    {
        foreach ( array( 'auto' => 'auto', ' AUTO ' => 'auto', 'always' => 'always', 'off' => 'always', '' => 'always' ) as $value => $mode )
        {
            ezpINIHelper::setINISetting( 'site.ini', 'ContentSettings', 'NodeListDistinct', $value );
            $this->assertSame( $mode, eZContentObjectTreeNode::nodeListDistinctMode(), "NodeListDistinct=$value" );
            $this->assertSame( $mode === 'always', eZContentObjectTreeNode::nodeListNeedsDistinct( self::plain() ), "a plain list with $value" );
            ezpINIHelper::restoreINISettings();
        }
    }

    /** NL-10 */
    public function testSortBuilderOnNodeAndObjectColumns()
    {
        foreach ( array( 'path', 'path_string', 'published', 'modified', 'modified_subnode', 'section', 'node_id', 'contentobject_id', 'depth',
                         'class_identifier', 'priority', 'visibility', 'name' ) as $key )
        {
            $sorting = eZContentObjectTreeNode::createSortingSQLStrings( array( array( $key, false ), array( 'node_id', true ) ) );
            $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'sorting', null, $sorting ), 'auto' ), "sort by $key" );
        }
        $this->assertFalse( eZContentObjectTreeNode::nodeListNeedsDistinct( self::with( 'sorting', null,
            eZContentObjectTreeNode::createSortingSQLStrings( false ) ), 'auto' ), 'the default sort' );
    }
}
