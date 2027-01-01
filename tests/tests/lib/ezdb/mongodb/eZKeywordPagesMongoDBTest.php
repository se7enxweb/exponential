<?php
/**
 * The pages with keywords on MongoDB, with more attributes than the SQL fallback may copy: the checks KP-1 to KP-5 of
 * eZKeywordPagesEngineChecks, and
 *
 *  KP-6 the limit counts the rows that a statement needs: with more of them it is refused and says so
 *  KP-7 the small copy is not used for another statement, and the conditions on object states find their rows
 *  KP-8 a column that only the next step needs is read too, and a step without its table is refused
 *
 * Needs a MongoDB server: EXP_TEST_MONGO_URI (a mongodb:// connection string). Everything is written to a database of its
 * own, which is dropped afterwards.
 *
 * Run: php vendor/bin/phpunit --testsuite mongodb-live --group mongodb-live --filter eZKeywordPagesMongoDBTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb-live
 */

require_once dirname( __DIR__, 4 ) . '/tests/kernel/datatypes/ezkeyword/eZKeywordPagesEngineChecks.php';

#[\PHPUnit\Framework\Attributes\Group('mongodb-live')]
class eZKeywordPagesMongoDBTest extends PHPUnit\Framework\TestCase
{
    use eZKeywordPagesEngineChecks;

    /** @var expMongoDB|null the database of the class */
    private static $mongo = null;

    /** @var string|null why the class is skipped */
    private static $skip = null;

    /** @var expMongoDB|null */
    private $db = null;

    public static function tearDownAfterClass(): void
    {
        if ( self::$mongo && self::$mongo->IsConnected && strpos( self::$mongo->DB, 'exp_test_kp_' ) === 0 )
            self::$mongo->getClient()->dropDatabase( self::$mongo->DB );
        self::$mongo = null;
        self::$skip = null;
        parent::tearDownAfterClass();
    }

    /** @return expMongoDB|null the database of the class, made by the first test; null with self::$skip set */
    private function mongo()
    {
        if ( self::$mongo || self::$skip !== null )
            return self::$mongo;
        if ( !extension_loaded( 'mongodb' ) )
            return $this->skipClass( 'MongoDB PHP extension not loaded' );
        if ( !class_exists( 'MongoDB\\Client' ) )
            return $this->skipClass( 'MongoDB library is not installed' );
        $uri = trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) );
        if ( $uri === '' )
            return $this->skipClass( 'EXP_TEST_MONGO_URI is not set (a mongodb:// connection string)' );
        $parts = parse_url( $uri );
        if ( !is_array( $parts ) || !isset( $parts['host'] ) )
            return $this->skipClass( 'EXP_TEST_MONGO_URI is not a mongodb:// connection string' );
        $db = new expMongoDB( array( 'server' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017,
                                     'user' => isset( $parts['user'] ) ? rawurldecode( $parts['user'] ) : '',
                                     'password' => isset( $parts['pass'] ) ? rawurldecode( $parts['pass'] ) : '',
                                     'database' => 'exp_test_kp_' . getmypid() . '_' . bin2hex( random_bytes( 3 ) ),
                                     'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                     'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                     'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                     'use_persistent_connection' => false, 'show_errors' => false ) );
        if ( !$db->IsConnected )
            return $this->skipClass( 'Cannot connect to MongoDB' );
        self::$mongo = $db;
        $this->runnerBegin( $db );
        $messages = array();
        $installed = expKernelTableSchema::install( array(), $db, self::runnerRoot() . '/share/db_schema.dba', $messages );
        $loaded = $installed && $db->insertFile( self::runnerRoot() . '/kernel/sql/common', 'cleandata.sql', false ) !== false;
        $this->runnerEnd();
        $this->assertTrue( $installed, 'the kernel schema: ' . implode( '; ', array_filter( $messages, function ( $m ) { return strpos( $m, 'created ' ) !== 0; } ) ) );
        $this->assertTrue( $loaded, 'the clean data loads' );
        $this->runnerBegin( $db );
        $this->fillKeywords();
        $this->runnerEnd();
        return $db;
    }

    private function skipClass( $reason )
    {
        self::$skip = $reason;
        return null;
    }

    protected function setUp(): void
    {
        $this->db = $this->mongo();
        if ( !$this->db )
            $this->markTestSkipped( self::$skip );
        $this->runnerBegin( $this->db );
        $this->limit( 200 );
        $this->beAdministrator();
    }

    /** The most rows of a table that the fallback copies; null: as set */
    private function limit( $rows )
    {
        $settings = new ReflectionProperty( 'expMongoDB', 'FallbackSettings' );
        if ( PHP_VERSION_ID < 80100 )
            $settings->setAccessible( true );
        $settings->setValue( null, $rows === null ? null : array( true, $rows, 2.0 ) );
        $this->db->fallbackInvalidate();
    }

    /** KP-6 */
    public function testTheLimitCountsTheNeededRows()
    {
        $this->limit( 6 );
        $this->assertSame( array(), $this->words( 'Ski', 85000, false, false ) );
        $this->assertStringContainsString( 'the statement needs more than MongoSQLFallbackMaxRows (6)', $this->db->errorMessage() );
        $this->limit( 200 );
        $this->assertCount( 5, $this->words( 'Ski', 85000, false, false ) );
        $this->assertSame( '', (string)$this->db->errorMessage() );
    }

    /** KP-7 */
    public function testTheSmallCopyIsForOneStatement()
    {
        $sql = 'SELECT COUNT( * ) AS n FROM ezkeyword_attribute_link l INNER JOIN ezcontentobject_attribute a ON a.id = l.objectattribute_id';
        $this->assertSame( 5, $this->number( 'Ski', 85000 ) );
        $this->assertFalse( $this->db->arrayQuery( $sql ), 'without the rows the whole table would be copied' );

        $this->db->insert( 'ezcobj_state_link', array( 'contentobject_id' => 85001, 'contentobject_state_id' => 85000 ) );
        $rows = $this->db->arrayQuery( "SELECT ezcontentobject.id FROM ezkeyword
            INNER JOIN ezkeyword_attribute_link ON ezkeyword_attribute_link.keyword_id = ezkeyword.id
            INNER JOIN ezcontentobject_attribute ON ezcontentobject_attribute.id = ezkeyword_attribute_link.objectattribute_id
            INNER JOIN ezcontentobject ON ezcontentobject.id = ezcontentobject_attribute.contentobject_id
            WHERE EXISTS ( SELECT 1 FROM ezcobj_state_link s WHERE s.contentobject_id = ezcontentobject.id AND s.contentobject_state_id = 85000 )",
            array( 'rows' => eZKeyword::neededRows( 'Ski' ) ) );
        $this->assertSame( array( array( 'id' => 85001 ) ), $rows );
    }

    /** KP-8 */
    public function testAStepNeverLeavesRowsOutQuietly()
    {
        // the next step needs contentobject_id of the first table, which the statement does not name
        $steps = array( array( 'table' => 'ezcontentobject_attribute', 'match' => array( 'id' => array( 85101, 85103 ) ) ),
                        array( 'table' => 'ezcontentobject', 'in' => array( 'id', 'ezcontentobject_attribute', 'contentobject_id' ) ) );
        $sql = 'SELECT COUNT( * ) AS n FROM ezcontentobject o INNER JOIN ezcontentobject_attribute a ON a.id = o.id + 100';
        $this->assertSame( array( array( 'n' => 2 ) ), $this->db->arrayQuery( $sql, array( 'rows' => $steps ) ) );

        $steps[1]['in'][1] = 'ezcontentobject_version';
        $this->assertFalse( $this->db->arrayQuery( $sql, array( 'rows' => $steps ) ) );
        $this->assertStringContainsString( 'depend on ezcontentobject_version', $this->db->errorMessage() );
    }

    protected function tearDown(): void
    {
        if ( $this->db )
        {
            $this->limit( null );
            $this->beWhoItWas();
        }
        $this->runnerEnd();
    }
}
