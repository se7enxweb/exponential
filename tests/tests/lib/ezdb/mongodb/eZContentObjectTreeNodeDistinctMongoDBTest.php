<?php
/**
 * site.ini [ContentSettings] NodeListDistinct on MongoDB through the kernel's driver (expMongoDB): a database of its own
 * for the class, exp_test_node_list_distinct_<pid>_<random>, with every collection of the kernel schema and the clean
 * data, dropped after the last test. subTreeByNodeID() and subTreeCountByNodeID() run as aggregation pipelines there
 * and never had DISTINCT; subTreeMultiPaths() goes through the SQL adapter, which must read the query with and
 * without DISTINCT alike. No database of an installation is opened.
 *
 *  NM-1 ND-1, ND-2 the matrix: the same nodes, order and counts in both modes
 *  NM-2 ND-3 subTreeMultiPaths() through the SQL adapter
 *  NM-3 ND-4 a name in a language that is not prioritized, through the always available flag
 *
 * Needs a MongoDB server: EXP_TEST_MONGO_URI (a mongodb:// connection string); skipped without.
 * Run: php vendor/bin/phpunit --testsuite mongodb-live
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb-live
 */

require_once dirname( __DIR__, 4 ) . '/tests/kernel/classes/eZContentObjectTreeNodeDistinctEngineChecks.php';

#[\PHPUnit\Framework\Attributes\Group('mongodb-live')]
class eZContentObjectTreeNodeDistinctMongoDBTest extends PHPUnit\Framework\TestCase
{
    use eZContentObjectTreeNodeDistinctEngineChecks;

    /** @var expMongoDB|null the database of the class */
    private static $mongo = null;

    /** @var string|null why the class is skipped */
    private static $skip = null;

    /** @var array|null the database instance before the test */
    private $saved = null;

    /** @var callable|null the exception handler before the test */
    private $handler = null;

    public static function tearDownAfterClass(): void
    {
        if ( self::$mongo && self::$mongo->IsConnected && strpos( self::$mongo->DB, 'exp_test_node_list_distinct_' ) === 0 )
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
        try
        {
            // the library from vendor/mongodb/mongodb when Composer's autoloader does not know it
            expMongoDB::requireClientLibrary();
        }
        catch ( RuntimeException $e )
        {
            return $this->skipClass( $e->getMessage() );
        }
        if ( !class_exists( 'MongoDB\\Client' ) )
            return $this->skipClass( 'MongoDB PHP extension or library not available' );
        $uri = trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) );
        $parts = $uri === '' ? false : parse_url( $uri );
        if ( !is_array( $parts ) || !isset( $parts['host'] ) )
            return $this->skipClass( 'EXP_TEST_MONGO_URI is not set to a mongodb:// connection string' );
        $db = new expMongoDB( array( 'server' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017,
                                     'user' => isset( $parts['user'] ) ? rawurldecode( $parts['user'] ) : '',
                                     'password' => isset( $parts['pass'] ) ? rawurldecode( $parts['pass'] ) : '',
                                     'database' => 'exp_test_node_list_distinct_' . getmypid() . '_' . bin2hex( random_bytes( 3 ) ),
                                     'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                     'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                     'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                     'use_persistent_connection' => false, 'show_errors' => false ) );
        if ( !$db->IsConnected )
            return $this->skipClass( 'Cannot connect to MongoDB' );
        self::$mongo = $db;
        $root = dirname( __DIR__, 5 );
        $previous = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        $GLOBALS['eZDBGlobalInstance'] = $db;
        $messages = array();
        $installed = expKernelTableSchema::install( array(), $db, $root . '/share/db_schema.dba', $messages );
        $loaded = $installed && $db->insertFile( $root . '/kernel/sql/common', 'cleandata.sql', false ) !== false;
        if ( $previous === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $previous[0];
        $this->assertTrue( $installed, 'the kernel schema' );
        $this->assertTrue( $loaded, 'the clean data loads' );
        return $db;
    }

    private function skipClass( $reason )
    {
        self::$skip = $reason;
        return null;
    }

    protected function setUp(): void
    {
        // the driver may install an exception handler while it connects; tearDown() removes what is new
        $this->handler = set_exception_handler( null );
        restore_exception_handler();
        $db = $this->mongo();
        if ( !$db )
            $this->markTestSkipped( self::$skip );
        chdir( dirname( __DIR__, 5 ) );
        $this->saved = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : array( null );
        $GLOBALS['eZDBGlobalInstance'] = $db;
        eZContentLanguage::expireCache( false );
        eZContentObject::clearCache();
        $this->distinctBegin( $db );
    }

    protected function tearDown(): void
    {
        if ( self::$mongo )
            $this->distinctEnd( self::$mongo );
        if ( $this->saved !== null )
        {
            if ( $this->saved[0] === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                $GLOBALS['eZDBGlobalInstance'] = $this->saved[0];
        }
        eZContentLanguage::expireCache( false );
        eZContentObject::clearCache();
        for ( $i = 0; $i < 5; $i++ )
        {
            $now = set_exception_handler( null );
            restore_exception_handler();
            if ( $now === $this->handler )
                break;
            restore_exception_handler();
        }
    }

    /** NM-1 */
    public function testMatrix()
    {
        $this->assertSame( 'mongodb', expKernelTableSchema::type( self::$mongo ) );
        $this->checkDistinctMatrix();
    }

    /** NM-2 */
    public function testMultiPaths()
    {
        $this->checkDistinctMultiPaths();
    }

    /** NM-3 */
    public function testLanguageFallback()
    {
        $this->checkDistinctLanguageFallback();
    }
}
