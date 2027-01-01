<?php
/**
 * The WHERE translation of the MongoDB adapter (expMongoDB) for qualified columns and subqueries, and its answer to
 * whether a table exists:
 *
 *  QT-01 a column qualified by the queried table or by its alias is the table's own field; any other qualifier is kept
 *  QT-02 the helpers that read a statement: the closing bracket, quoted values, the AND terms of a condition
 *  QT-03 "x IN ( SELECT ... )" whose subquery holds brackets of its own is read to its own closing bracket
 *  QT-04 a subquery that joins two tables ("FROM t1 a, t2 b WHERE a.k = b.k AND ...", or INNER JOIN ... ON) is
 *        answered without the SQL fallback; a shape it cannot read is left to arrayQuery() as before
 *  QT-05 a correlated [NOT] EXISTS becomes the IN list it amounts to
 *  QT-06 tableExistsInSchema(): a declared table, or a collection there; nothing else
 *  QT-07 the generated key of the .dba (type auto_increment) is an integer column
 *
 * No server needed: an in-process client evaluates the filters with MongoDB's rules; the SQL fallback is turned off,
 * so every answer is the adapter's own.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb
 */

require_once __DIR__ . '/stubs.php';

/** An in-process collection that evaluates the filters the adapter writes */
class expMongoDBQualifiedColumnCollection extends StubMongoCollection
{
    public static function matches( array $doc, array $filter )
    {
        foreach ( $filter as $key => $condition )
        {
            if ( $key === '$and' || $key === '$or' )
            {
                $results = array();
                foreach ( $condition as $branch )
                    $results[] = self::matches( $doc, $branch );
                if ( $key === '$and' ? in_array( false, $results, true ) : !in_array( true, $results, true ) )
                    return false;
                continue;
            }
            if ( $key === '$expr' )
            {
                // "1 = 0", which the adapter writes for a subquery without a row: two constants, nothing else
                if ( array_keys( $condition ) !== array( '$eq' ) || array_filter( $condition['$eq'], 'is_int' ) !== $condition['$eq'] )
                    throw new LogicException( 'no other $expr here' );
                if ( $condition['$eq'][0] !== $condition['$eq'][1] )
                    return false;
                continue;
            }
            $has = array_key_exists( $key, $doc );
            $value = $has ? $doc[$key] : null;
            if ( !is_array( $condition ) || !$condition || strpos( (string)key( $condition ), '$' ) !== 0 )
                $condition = array( '$eq' => $condition );
            foreach ( $condition as $operator => $operand )
            {
                switch ( $operator )
                {
                    case '$eq':  $ok = $operand === null ? $value === null : ( $has && $value === $operand ); break;
                    case '$ne':  $ok = $operand === null ? $value !== null : !( $has && $value === $operand ); break;
                    case '$in':  $ok = ( $has && in_array( $value, $operand, true ) ) || ( !$has && in_array( null, $operand, true ) ); break;
                    case '$nin': $ok = !( ( $has && in_array( $value, $operand, true ) ) || ( !$has && in_array( null, $operand, true ) ) ); break;
                    case '$gt':  $ok = $has && $value > $operand; break;
                    case '$lt':  $ok = $has && $value < $operand; break;
                    case '$exists': $ok = $operand ? $has : !$has; break;
                    default: throw new LogicException( "operator $operator" );
                }
                if ( !$ok )
                    return false;
            }
        }
        return true;
    }

    public function find( array $filter = array(), array $options = array() ): array
    {
        $result = array();
        foreach ( $this->rows as $row )
        {
            if ( !self::matches( $row, $filter ) )
                continue;
            if ( !empty( $options['projection'] ) && array_filter( $options['projection'] ) )
            {
                $projected = array();
                foreach ( $options['projection'] as $field => $on )
                {
                    if ( $on && array_key_exists( $field, $row ) )
                        $projected[$field] = $row[$field];
                }
                $row = $projected;
            }
            $result[] = new StubMongoDocument( $row );
        }
        if ( !empty( $options['skip'] ) || !empty( $options['limit'] ) )
            $result = array_slice( $result, isset( $options['skip'] ) ? (int)$options['skip'] : 0,
                                   !empty( $options['limit'] ) ? (int)$options['limit'] : null );
        return $result;
    }
}

class expMongoDBQualifiedColumnClient extends StubMongoClient
{
    private $all;

    public function __construct( array &$collections )
    {
        parent::__construct( $collections );
        $this->all = &$collections;
    }

    public function selectCollection( string $dbName, string $collName ): StubMongoCollection
    {
        if ( !isset( $this->all[$collName] ) )
            $this->all[$collName] = array();
        return new expMongoDBQualifiedColumnCollection( $this->all[$collName] );
    }
}

/** The adapter over the in-process client, recording the statements arrayQuery() was given */
class expMongoDBQualifiedColumnDriver extends expMongoDBTestable
{
    /** @var string the database name the constructor sets (declared: the stub base class has no such property) */
    public $DB;

    public $statements = array();

    public function getClient(): StubMongoClient
    {
        return new expMongoDBQualifiedColumnClient( $this->stubCollections );
    }

    public function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->statements[] = $sql;
        return parent::arrayQuery( $sql, $params, $server );
    }

    public function where( $sql, $table, $alias = null )
    {
        $method = new ReflectionMethod( 'expMongoDB', 'parseWhereClause' );
        if ( PHP_VERSION_ID < 80100 )
            $method->setAccessible( true );
        return $method->invoke( $this, $sql, $table, $alias );
    }

    public function expand( $sql, $table, $alias = null )
    {
        $property = new ReflectionProperty( 'expMongoDB', 'WhereTable' );
        $aliasProperty = new ReflectionProperty( 'expMongoDB', 'WhereAlias' );
        $method = new ReflectionMethod( 'expMongoDB', 'expandInSubqueries' );
        if ( PHP_VERSION_ID < 80100 )
        {
            $property->setAccessible( true );
            $aliasProperty->setAccessible( true );
            $method->setAccessible( true );
        }
        $property->setValue( $this, $table );
        $aliasProperty->setValue( $this, $alias );
        try
        {
            return $method->invoke( $this, $sql );
        }
        finally
        {
            $property->setValue( $this, null );
            $aliasProperty->setValue( $this, null );
        }
    }
}

class expMongoDBQualifiedColumnAndSubqueryTest extends PHPUnit\Framework\TestCase
{
    /** @var expMongoDBQualifiedColumnDriver */
    private $db;

    /** @var array name => saved value of the static properties a test changed */
    private $saved = array();

    /** @var callable|null */
    private $exceptionHandler = null;

    private static function exceptionHandler()
    {
        $handler = set_exception_handler( null );
        restore_exception_handler();
        return $handler;
    }

    private static function staticProperty( $name )
    {
        $property = new ReflectionProperty( 'expMongoDB', $name );
        if ( PHP_VERSION_ID < 80100 )
            $property->setAccessible( true );
        return $property;
    }

    private function setStatic( $name, $value )
    {
        $property = self::staticProperty( $name );
        if ( !array_key_exists( $name, $this->saved ) )
            $this->saved[$name] = $property->getValue();
        $property->setValue( null, $value );
    }

    protected function setUp(): void
    {
        $this->exceptionHandler = self::exceptionHandler();
        if ( !class_exists( 'MongoDB\\BSON\\Regex' ) )
            $this->markTestSkipped( 'the mongodb extension is not loaded' );
        $this->db = new expMongoDBQualifiedColumnDriver();
        // the SQL fallback off: every answer below is the adapter's own
        $this->setStatic( 'FallbackSettings', array( false, 200000, 2.0 ) );
        // no schema: the columns are typed by their values
        $this->setStatic( 'NumericColumns', array() );
        $this->setStatic( 'DeclaredColumns', array() );
    }

    protected function tearDown(): void
    {
        foreach ( $this->saved as $name => $value )
            self::staticProperty( $name )->setValue( null, $value );
        $this->saved = array();
        // reading the schema may set up the kernel's error handling
        for ( $i = 0; $i < 5 && self::exceptionHandler() !== $this->exceptionHandler; $i++ )
            restore_exception_handler();
    }

    /** QT-01 */
    public function testAColumnQualifiedByTheQueriedTableIsItsOwnField()
    {
        $this->assertSame( array( 'newsletter_user_id' => 5 ),
            $this->db->where( 'cjwnl_subscription.newsletter_user_id = 5', 'cjwnl_subscription' ) );
        $this->assertSame( array( 'newsletter_user_id' => 5 ),
            $this->db->where( 'CJWNL_Subscription.newsletter_user_id = 5', 'cjwnl_subscription' ) );
        $this->assertSame( array( 'newsletter_user_id' => 5 ),
            $this->db->where( 's.newsletter_user_id = 5', 'cjwnl_subscription', 's' ) );
        $this->assertSame( array( '$and' => array( array( 'list_contentobject_id' => 7 ), array( 'status' => array( '$in' => array( 1, 2 ) ) ) ) ),
            $this->db->where( 'cjwnl_subscription.list_contentobject_id = 7 AND s.status IN ( 1, 2 )', 'cjwnl_subscription', 's' ) );
        // a qualifier of another table stays: it is not this table's column
        $this->assertSame( array( 'u.id' => 5 ), $this->db->where( 'u.id = 5', 'cjwnl_subscription', 's' ) );
        $this->assertSame( array( 'cjwnl_user.id' => 5 ), $this->db->where( 'cjwnl_user.id = 5', 'cjwnl_subscription' ) );
        // without a known table nothing is taken off
        $this->assertSame( array( 'cjwnl_subscription.id' => 5 ), $this->db->where( 'cjwnl_subscription.id = 5', null ) );
    }

    /** QT-01, through arrayQuery(), query() and the alias of FROM */
    public function testQualifiedStatementsFindTheirDocuments()
    {
        $this->db->stubCollections['cjwnl_subscription'] = array(
            array( 'id' => 1, 'newsletter_user_id' => 5, 'status' => 2 ),
            array( 'id' => 2, 'newsletter_user_id' => 6, 'status' => 2 ) );
        $this->assertSame( array( array( 'id' => 1 ) ),
            $this->db->arrayQuery( 'SELECT cjwnl_subscription.id FROM cjwnl_subscription WHERE cjwnl_subscription.newsletter_user_id = 5' ) );
        $this->assertSame( array( array( 'id' => 2 ) ),
            $this->db->arrayQuery( 'SELECT s.id FROM cjwnl_subscription s WHERE s.newsletter_user_id = 6' ) );
        $this->assertSame( array( array( 'id' => 2 ) ),
            $this->db->arrayQuery( 'SELECT s.id FROM cjwnl_subscription AS s WHERE s.newsletter_user_id = 6 ORDER BY s.id' ) );
        // WHERE, ORDER, LIMIT after the table are no alias
        $this->assertSame( array( array( 'id' => 1 ), array( 'id' => 2 ) ),
            $this->db->arrayQuery( 'SELECT id FROM cjwnl_subscription ORDER BY id' ) );
        $this->assertSame( array( array( 'id' => 1 ) ),
            $this->db->arrayQuery( 'SELECT id FROM cjwnl_subscription LIMIT 1' ) );
    }

    /** QT-02 */
    public function testTheStatementHelpers()
    {
        $sql = "x IN ( SELECT a FROM t WHERE ( b = ')' OR c = 2 ) ) AND y = 1";
        $this->assertSame( strpos( $sql, ' AND y' ) - 1, expMongoDB::closingBracket( $sql, strpos( $sql, '(' ) ) );
        $this->assertFalse( expMongoDB::closingBracket( 'x IN ( SELECT a', 5 ) );
        $this->assertTrue( expMongoDB::insideQuotes( "a = 'IN ( SELECT' AND", 8 ) );
        $this->assertFalse( expMongoDB::insideQuotes( "a = 'x' AND b IN ( SELECT", 15 ) );
        $this->assertSame( array( 'a.k = b.k', "b.v = 'AND'", '( c = 1 OR c = 2 )' ),
            expMongoDB::topLevelAndTerms( "a.k = b.k AND b.v = 'AND' and ( c = 1 OR c = 2 )" ) );
        $this->assertFalse( expMongoDB::topLevelAndTerms( 'a = 1 AND b = 2 OR c = 3' ) );
        $this->assertSame( array( 'a.k = b.k', 'a.v = b.v', 'c = 1' ),
            expMongoDB::topLevelAndTerms( '( ( a.k = b.k AND a.v = b.v ) ) AND c = 1', true ) );
        $this->assertSame( array( 'band = 1', 'origin = 2' ), expMongoDB::topLevelAndTerms( 'band = 1 AND origin = 2' ) );
        $this->assertSame( "'it''s'", expMongoDB::subqueryLiteral( "it's" ) );
        $this->assertSame( '12', expMongoDB::subqueryLiteral( 12 ) );
        $this->assertNull( expMongoDB::subqueryLiteral( null ) );
    }

    /** QT-03 */
    public function testASubqueryWithBracketsIsReadToItsEnd()
    {
        $this->db->stubCollections['cjwnl_user'] = array( array( 'id' => 5, 'status' => 1 ), array( 'id' => 7, 'status' => 2 ), array( 'id' => 8, 'status' => 3 ) );
        $this->assertSame( 'newsletter_user_id IN ( 5, 7 ) AND status = 2',
            $this->db->expand( 'newsletter_user_id IN ( SELECT id FROM cjwnl_user WHERE ( status = 1 OR status = 2 ) ) AND status = 2', 'cjwnl_subscription' ) );
        $this->assertSame( "newsletter_user_id NOT IN ( 8 ) AND x = 'IN ( SELECT y )'",
            $this->db->expand( "newsletter_user_id NOT IN ( SELECT id FROM cjwnl_user WHERE status IN ( 3 ) ) AND x = 'IN ( SELECT y )'", 'cjwnl_subscription' ) );
        $this->assertFalse( $this->db->expand( 'a IN ( SELECT id FROM cjwnl_user WHERE ( status = 1 )', 'cjwnl_subscription' ) );
    }

    private function seedEditions()
    {
        $this->db->stubCollections['ezcontentobject'] = array(
            array( 'id' => 10, 'current_version' => 1 ), array( 'id' => 11, 'current_version' => 2 ),
            array( 'id' => 12, 'current_version' => 1 ), array( 'id' => 13, 'current_version' => 1 ) );
        // the send of object 12 holds its id as text, as a document written with a quoted value does
        $this->db->stubCollections['cjwnl_edition_send'] = array(
            array( 'id' => 1, 'edition_contentobject_id' => 10, 'edition_contentobject_version' => 1, 'status' => 1 ),
            array( 'id' => 2, 'edition_contentobject_id' => 11, 'edition_contentobject_version' => 1, 'status' => 1 ),
            array( 'id' => 3, 'edition_contentobject_id' => '12', 'edition_contentobject_version' => 1, 'status' => 3 ) );
        $this->db->stubCollections['ezcontentobject_tree'] = array(
            array( 'node_id' => 20, 'contentobject_id' => 10 ), array( 'node_id' => 21, 'contentobject_id' => 11 ),
            array( 'node_id' => 22, 'contentobject_id' => 12 ), array( 'node_id' => 23, 'contentobject_id' => 13 ) );
    }

    private function nodeIDs( $sql )
    {
        $ids = array();
        foreach ( (array)$this->db->arrayQuery( $sql ) as $row )
            $ids[] = $row['node_id'];
        sort( $ids );
        return $ids;
    }

    /** QT-04 */
    public function testASubqueryThatJoinsTwoTables()
    {
        $this->seedEditions();
        $join = "SELECT c.edition_contentobject_id FROM cjwnl_edition_send c, ezcontentobject e
                                 WHERE e.id = c.edition_contentobject_id
                                 AND e.current_version = c.edition_contentobject_version";
        $this->assertSame( array( 20 ), $this->nodeIDs( 'SELECT node_id FROM ezcontentobject_tree WHERE ezcontentobject_tree.contentobject_id IN ('
            . $join . ' AND ( c.status = 0 OR c.status = 1 OR c.status = 2 ) )' ) );
        // the side of the selected column is read first, the other one only for the joining values found
        $this->assertStringContainsString( 'SELECT e.id, e.current_version FROM ezcontentobject e WHERE e.id IN ( 10, \'10\', 11, \'11\' )',
            implode( "\n", $this->db->statements ) );
        $this->assertSame( array( 22 ), $this->nodeIDs( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id IN (' . $join . ' AND c.status = 3 )' ) );
        $this->assertSame( array( 21, 23 ), $this->nodeIDs( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id NOT IN (' . $join . ' )' ) );
        // INNER JOIN ... ON, the selected table second
        $this->assertSame( array( 20 ), $this->nodeIDs( 'SELECT t.node_id FROM ezcontentobject_tree t WHERE t.contentobject_id IN ( SELECT c.edition_contentobject_id '
            . 'FROM ezcontentobject AS e INNER JOIN cjwnl_edition_send AS c ON ( e.id = c.edition_contentobject_id AND e.current_version = c.edition_contentobject_version ) '
            . 'WHERE c.status IN ( 0, 1, 2 ) )' ) );
        // nothing selected: nothing joined
        $this->assertSame( array(), $this->nodeIDs( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id IN (' . $join . ' AND c.status = 9 )' ) );
    }

    /** QT-04: shapes it does not read go to arrayQuery() as before */
    public function testAJoinItCannotReadIsLeftAsBefore()
    {
        $method = new ReflectionMethod( 'expMongoDB', 'subqueryJoinRows' );
        if ( PHP_VERSION_ID < 80100 )
            $method->setAccessible( true );
        foreach ( array(
            'SELECT id FROM cjwnl_user WHERE status = 1',
            'SELECT c.id FROM t1 c, t2 e WHERE e.id = c.k OR c.status = 1',
            'SELECT c.id FROM t1 c, t2 e WHERE e.id = id',
            'SELECT c.id FROM t1 c, t2 e WHERE c.status = 1',
            'SELECT c.id FROM t1 c, t2 e WHERE e.id = c.k ORDER BY c.id',
            'SELECT c.id FROM t1 c LEFT JOIN t2 e ON e.id = c.k WHERE 1 = 1',
            'SELECT c.id FROM t1 c, t2 e, t3 f WHERE e.id = c.k AND f.id = c.k',
            'SELECT x.id FROM t1 c, t2 e WHERE e.id = c.k',
            'SELECT c.id FROM t1 c, t2 e WHERE e.id > c.k' ) as $sql )
            $this->assertFalse( $method->invoke( $this->db, $sql ), $sql );
    }

    /** QT-05 */
    public function testACorrelatedExistsIsAnInList()
    {
        $this->db->stubCollections['cjwnl_user'] = array( array( 'id' => 5, 'email' => 'a' ), array( 'id' => 7, 'email' => 'b' ) );
        $this->assertSame( 'newsletter_user_id IN ( 5, 7 )',
            $this->db->expand( 'EXISTS ( SELECT 1 FROM cjwnl_user WHERE cjwnl_user.id = cjwnl_subscription.newsletter_user_id )', 'cjwnl_subscription' ) );
        $this->assertSame( "list_contentobject_id = 1 AND newsletter_user_id NOT IN ( 7 )",
            $this->db->expand( "list_contentobject_id = 1 AND NOT EXISTS ( SELECT 1 FROM cjwnl_user u WHERE s.newsletter_user_id = u.id AND u.email = 'b' )", 'cjwnl_subscription', 's' ) );
        $this->assertSame( '1 = 0',
            $this->db->expand( "EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = s.newsletter_user_id AND u.email = 'c' )", 'cjwnl_subscription', 's' ) );
        $this->assertSame( '1 = 1',
            $this->db->expand( "NOT EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = s.newsletter_user_id AND u.email = 'c' )", 'cjwnl_subscription', 's' ) );
        // not correlated, correlated twice, a join inside, or the outer table named elsewhere: left for the fallback
        foreach ( array(
            'EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = 5 )',
            'EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = s.newsletter_user_id AND u.status = s.status )',
            'EXISTS ( SELECT 1 FROM cjwnl_user u INNER JOIN x ON x.id = u.id WHERE u.id = s.newsletter_user_id )',
            'EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = s.newsletter_user_id OR u.id = 1 )',
            'EXISTS ( SELECT 1 FROM cjwnl_subscription s WHERE s.id = s.newsletter_user_id )' ) as $sql )
            $this->assertSame( $sql, $this->db->expand( $sql, 'cjwnl_subscription', 's' ), $sql );

        $this->db->stubCollections['cjwnl_subscription'] = array( array( 'id' => 1, 'newsletter_user_id' => 5 ), array( 'id' => 2, 'newsletter_user_id' => 6 ) );
        $this->assertSame( array( array( 'id' => 2 ) ), $this->db->arrayQuery(
            'SELECT s.id FROM cjwnl_subscription s WHERE NOT EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = s.newsletter_user_id )' ) );
    }

    /** QT-06 */
    public function testWhetherATableExists()
    {
        $this->setStatic( 'DeclaredColumns', array( 'expmail_preference' => array( 'id' => array( 'type' => 'auto_increment', 'not_null' => true, 'default' => null ) ) ) );
        $this->db->stubCollections['exp_written'] = array( array( 'id' => 1 ) );
        $this->assertTrue( $this->db->tableExistsInSchema( 'expmail_preference' ) );
        $this->assertTrue( $this->db->tableExistsInSchema( 'exp_written' ) );
        $this->assertFalse( $this->db->tableExistsInSchema( 'exp_neither' ) );
        $this->assertFalse( $this->db->tableExistsInSchema( 'exp_written; drop' ) );
        $this->assertFalse( $this->db->tableExistsInSchema( '' ) );
    }

    /** QT-07 */
    public function testTheGeneratedKeyIsAnIntegerColumn()
    {
        $this->setStatic( 'NumericColumns', null );
        $this->setStatic( 'DeclaredColumns', null );
        if ( !expMongoDB::declaredColumns( 'ezcontentobject' ) )
            $this->markTestSkipped( 'share/db_schema.dba could not be read here' );
        $this->assertSame( 'auto_increment', expMongoDB::declaredColumns( 'ezcontentobject' )['id']['type'] );
        $this->assertSame( 'int', expMongoDB::numericColumns( 'ezcontentobject' )['id'] );
        $this->assertSame( 10, expMongoDB::castSqlLiteralForColumn( "'10'", 'ezcontentobject', 'id' ) );
    }
}
