<?php
/**
 * eZPersistentObject writes only column names where a query names a column, without the database: a sort key, a
 * grouping key, a condition, the name of a custom field and an order field are a field of the definition or a plain
 * identifier (table.column at most). Anything else is left out with an error and the page goes on.
 *
 *  PI-01 - isPlainIdentifier() takes plain names and table.name, and fields of the definition
 *  PI-02 - isPlainIdentifier() refuses expressions, statements, comments, quotes and anything not a string
 *  PI-03 - sortText() writes the accepted keys with ASC or DESC and leaves the others out
 *  PI-04 - sortText() reads "desc" in any case and true as DESC, everything else as ASC
 *  PI-05 - groupingText() writes the accepted keys and leaves the others out
 *  PI-06 - fetchObjectList() puts no SQL of a sort key into the query, and still sorts by the keys that are columns
 *  PI-07 - fetchObjectList() leaves out a grouping key and a custom field whose name is not an identifier
 *  PI-08 - A condition whose left side is not a column matches no row (1=0); LOWER( column ) still works
 *  PI-09 - count() counts all rows when its field is not a column; a column and DISTINCT column are kept
 *  PI-10 - newObjectOrder() and reorderObject() run no query for an order field that is not a column
 *  PI-11 - A query with plain keys is exactly the query of the previous release
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

/**
 * A database handler that runs nothing: it records the queries and answers every SELECT with one row.
 */
class eZPersistentObjectPlainIdentifierTestDB extends eZNullDB
{
    public $queries = array();

    public function __construct()
    {
    }

    function databaseName()
    {
        return 'mysql';
    }

    function useShortNames()
    {
        return false;
    }

    function bindingType()
    {
        return eZDBInterface::BINDING_NO;
    }

    function query( $sql, $server = false )
    {
        $this->queries[] = $sql;
        return true;
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->queries[] = $sql;
        return array( array( 'id' => 1, 'row_count' => 1 ) );
    }

    function escapeString( $str )
    {
        return addslashes( (string)$str );
    }

    function begin()
    {
        return true;
    }

    function commit()
    {
        return true;
    }
}

class eZPersistentObjectPlainIdentifierTestObject extends eZPersistentObject
{
    public static function definition()
    {
        return array( 'fields' => array( 'id' => array( 'name' => 'ID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                                         'keyword' => array( 'name' => 'Keyword', 'datatype' => 'string', 'default' => '', 'required' => true ),
                                         'placement' => array( 'name' => 'Placement', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                                         'modified' => array( 'name' => 'Modified', 'datatype' => 'integer', 'default' => 0, 'required' => true ) ),
                      'keys' => array( 'id' ),
                      'sort' => array( 'keyword' => 'asc' ),
                      'class_name' => 'eZPersistentObjectPlainIdentifierTestObject',
                      'name' => 'x1_plain_identifier_test' );
    }
}

class eZPersistentObjectPlainIdentifierTest extends PHPUnit\Framework\TestCase
{
    private $hadDB;
    private $previousDB;
    /** @var eZPersistentObjectPlainIdentifierTestDB */
    private $db;

    protected function setUp(): void
    {
        // the instance as it is, without creating one (eZDB::instance() would connect)
        $this->hadDB = array_key_exists( 'eZDBGlobalInstance', $GLOBALS );
        $this->previousDB = $this->hadDB ? $GLOBALS['eZDBGlobalInstance'] : null;
        $this->db = new eZPersistentObjectPlainIdentifierTestDB();
        eZDB::setInstance( $this->db );
    }

    protected function tearDown(): void
    {
        if ( $this->hadDB )
            eZDB::setInstance( $this->previousDB );
        else
            unset( $GLOBALS['eZDBGlobalInstance'] );
    }

    private function fields()
    {
        $def = eZPersistentObjectPlainIdentifierTestObject::definition();
        return $def['fields'];
    }

    private function lastQuery()
    {
        $this->assertNotEmpty( $this->db->queries, 'no query was run' );
        return preg_replace( '/\s+/', ' ', trim( end( $this->db->queries ) ) );
    }

    /**
     * The values a request parameter could carry into a sort key.
     */
    public static function unsafeNames()
    {
        return array(
            'second statement' => array( "eztags.id; SELECT login FROM ezuser WHERE login='admin' --" ),
            'expression'       => array( 'eztags.id*(CASE WHEN (1=1) THEN 1 ELSE -1 END)' ),
            'multiplication'   => array( 'id*1' ),
            'direction inside' => array( 'id desc' ),
            'function'         => array( 'RAND()' ),
            'comment'          => array( 'id/**/' ),
            'line comment'     => array( 'id--' ),
            'quote'            => array( "id'" ),
            'backtick'         => array( 'id`' ),
            'three parts'      => array( 'a.b.c' ),
            'leading digit'    => array( '1id' ),
            'leading space'    => array( ' id' ),
            'trailing newline' => array( "id\n" ),
            'empty'            => array( '' ),
            'subselect'        => array( '(SELECT 1)' ),
        );
    }

    /** PI-01 */
    public function testPlainNamesAndFieldsAreAccepted()
    {
        foreach ( array( 'id', 'keyword', 'eztags.id', 'eztags.modified', '_x', 'A1_b2', 'ezcontentobject_tree.path_string' ) as $name )
        {
            $this->assertTrue( eZPersistentObject::isPlainIdentifier( $name ), $name );
        }
        $this->assertTrue( eZPersistentObject::isPlainIdentifier( 'placement', $this->fields() ) );

        // a field of the definition whose name is no plain identifier, also by its short name and behind its table
        $odd = array( 'odd-name' => array( 'name' => 'Odd', 'datatype' => 'string', 'short_name' => 'odd-short' ) );
        $this->assertTrue( eZPersistentObject::isPlainIdentifier( 'odd-name', $odd ) );
        $this->assertTrue( eZPersistentObject::isPlainIdentifier( 'odd-short', $odd ) );
        $this->assertTrue( eZPersistentObject::isPlainIdentifier( 'x1.odd-name', $odd ) );
        $this->assertFalse( eZPersistentObject::isPlainIdentifier( 'x 1.odd-name', $odd ) );
        $this->assertFalse( eZPersistentObject::isPlainIdentifier( 'odd-name' ) );
    }

    /** PI-02 */
    public function testUnsafeNamesAreRefused()
    {
        foreach ( self::unsafeNames() as $label => $name )
        {
            $this->assertFalse( eZPersistentObject::isPlainIdentifier( $name[0] ), $label );
            $this->assertFalse( eZPersistentObject::isPlainIdentifier( $name[0], $this->fields() ), $label );
            $this->assertFalse( eZPersistentObject::isConditionColumn( $name[0] ), $label );
        }
    }

    /** PI-02 */
    public function testNonStringsAreRefused()
    {
        foreach ( array( null, false, true, 0, 1, 1.5, array( 'id' ) ) as $value )
        {
            $this->assertFalse( eZPersistentObject::isPlainIdentifier( $value ), var_export( $value, true ) );
        }
    }

    /** PI-03 */
    public function testSortTextLeavesOutWhatIsNoColumn()
    {
        $this->assertSame( ' ORDER BY keyword ASC, id DESC',
                           eZPersistentObject::sortText( array( 'keyword' => 'asc', 'id; DROP TABLE x --' => 'asc', 'id' => 'desc' ),
                                                         $this->fields() ) );
        $this->assertSame( '', eZPersistentObject::sortText( array( 'id*(1)' => 'asc' ), $this->fields() ) );
        $this->assertSame( '', eZPersistentObject::sortText( array() ) );
        // a list instead of field => direction: the numeric keys are no columns
        $this->assertSame( '', eZPersistentObject::sortText( array( 'id', 'keyword' ) ) );
    }

    /** PI-04 */
    public function testTheDirectionIsOnlyAscOrDesc()
    {
        $this->assertSame( ' ORDER BY a DESC, b DESC, c DESC, d ASC, e ASC, f ASC, g ASC, h ASC',
                           eZPersistentObject::sortText( array( 'a' => 'desc', 'b' => 'DESC', 'c' => true, 'd' => 'asc',
                                                                'e' => false, 'f' => 'desc; DROP TABLE x', 'g' => null,
                                                                'h' => 'up' ) ) );
    }

    /** PI-05 */
    public function testGroupingTextLeavesOutWhatIsNoColumn()
    {
        $this->assertSame( ' GROUP BY id, x1_plain_identifier_test.keyword',
                           eZPersistentObject::groupingText( array( 'id', 'id) UNION SELECT 1 --', 'x1_plain_identifier_test.keyword' ),
                                                             $this->fields() ) );
        $this->assertSame( '', eZPersistentObject::groupingText( array( 'COUNT(*)' ) ) );
    }

    /** PI-06 */
    public function testFetchObjectListPutsNoSortSQLIntoTheQuery()
    {
        $def = eZPersistentObjectPlainIdentifierTestObject::definition();
        foreach ( self::unsafeNames() as $label => $name )
        {
            $this->db->queries = array();
            eZPersistentObject::fetchObjectList( $def, null, array( 'placement' => 2 ), array( $name[0] => 'desc' ), null, false );
            $sql = $this->lastQuery();
            $this->assertStringNotContainsString( 'ORDER BY', $sql, $label );
            if ( $name[0] !== '' && $name[0] !== 'id' )
            {
                $this->assertStringNotContainsString( trim( $name[0] ), substr( $sql, strpos( $sql, 'WHERE' ) ), $label );
            }
        }

        $this->db->queries = array();
        eZPersistentObject::fetchObjectList( $def, null, null,
                                             array( 'eztags.id; SELECT 1 --' => 'asc', 'x1_plain_identifier_test.modified' => 'desc', 'id' => 'asc' ),
                                             null, false );
        $this->assertStringEndsWith( 'ORDER BY x1_plain_identifier_test.modified DESC, id ASC', $this->lastQuery() );
    }

    /** PI-07 */
    public function testFetchObjectListLeavesOutABadGroupingKeyAndCustomFieldName()
    {
        $def = eZPersistentObjectPlainIdentifierTestObject::definition();
        eZPersistentObject::fetchObjectList( $def, array(), null, false, null, false,
                                             array( 'keyword', 'keyword, (SELECT 1)' ),
                                             array( array( 'operation' => 'COUNT( id )', 'name' => 'n' ),
                                                    array( 'operation' => 'MAX( id )', 'name' => 'm FROM ezuser --' ) ) );
        $this->assertSame( 'SELECT COUNT( id ) AS n FROM x1_plain_identifier_test GROUP BY keyword', $this->lastQuery() );
    }

    /** PI-08 */
    public function testABadConditionMatchesNoRow()
    {
        $this->assertSame( " WHERE  1=0 AND id='3'",
                           eZPersistentObject::conditionText( array( '1=1 OR id' => 5, 'id' => 3 ) ) );
        $this->assertSame( " WHERE  LOWER( login )='admin'",
                           eZPersistentObject::conditionText( array( 'LOWER( login )' => 'admin' ) ) );
        $this->assertSame( " WHERE  x.id IN ( '1', '2' ) ",
                           eZPersistentObject::conditionText( array( 'x.id' => array( array( 1, 2 ) ) ) ) );
        $this->assertSame( " WHERE  1=0",
                           eZPersistentObject::conditionTextByRow( array( 'id OR 1' ), array( 'id OR 1' => 2 ) ) );
        $this->assertTrue( eZPersistentObject::isConditionColumn( 'upper(ezuser.email)' ) );
        // eZUser::fetchByName() and fetchByEmail(), and the tag suggestions of eztags (ezjscTags)
        foreach ( array( 'LOWER( login )', 'LOWER( email )', 'LOWER( eztags_keyword.keyword )' ) as $column )
        {
            $this->assertTrue( eZPersistentObject::isConditionColumn( $column ), $column );
        }
        $this->assertSame( " WHERE  LOWER( eztags_keyword.keyword ) like 'foo%'",
                           eZPersistentObject::conditionText( array( 'LOWER( eztags_keyword.keyword )' => array( 'like', 'foo%' ) ) ) );
        $this->assertFalse( eZPersistentObject::isConditionColumn( 'LOWER( login ) OR 1' ) );
    }

    /** PI-09 */
    public function testCountTakesOnlyAColumn()
    {
        $def = eZPersistentObjectPlainIdentifierTestObject::definition();
        eZPersistentObject::count( $def, null, 'id) FROM ezuser --' );
        $this->assertStringStartsWith( 'SELECT COUNT( * ) AS row_count FROM', $this->lastQuery() );
        eZPersistentObject::count( $def, null, 'id' );
        $this->assertStringStartsWith( 'SELECT COUNT( id ) AS row_count FROM', $this->lastQuery() );
        eZPersistentObject::count( $def, null, 'DISTINCT keyword' );
        $this->assertStringStartsWith( 'SELECT COUNT( DISTINCT keyword ) AS row_count FROM', $this->lastQuery() );
    }

    /** PI-10 */
    public function testAnOrderFieldThatIsNoColumnRunsNoQuery()
    {
        $def = eZPersistentObjectPlainIdentifierTestObject::definition();
        $this->assertSame( 1, eZPersistentObject::newObjectOrder( $def, 'placement) FROM ezuser --', array( 'id' => 1 ) ) );
        eZPersistentObject::reorderObject( $def, array( 'placement=1 --' => 2 ), array( 'id' => 1 ) );
        $this->assertSame( array(), $this->db->queries );
    }

    /** PI-11 */
    public function testPlainKeysGiveTheQueryOfThePreviousRelease()
    {
        $def = eZPersistentObjectPlainIdentifierTestObject::definition();
        eZPersistentObject::fetchObjectList( $def, array( 'id', 'keyword' ), array( 'placement' => array( '>', 1 ) ),
                                             array( 'modified' => 'desc', 'id' => 'asc' ), null, false, array( 'id', 'keyword' ) );
        $this->assertSame( "SELECT id, keyword FROM x1_plain_identifier_test WHERE placement > '1' GROUP BY id, keyword ORDER BY modified DESC, id ASC",
                           $this->lastQuery() );
        eZPersistentObject::fetchObjectList( $def, array( 'id' ), null, null, null, false );
        $this->assertSame( 'SELECT id FROM x1_plain_identifier_test ORDER BY keyword ASC', $this->lastQuery() );
    }
}
