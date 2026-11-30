<?php
/**
 * File containing the eZContentObjectTreeNodeLikeFilterSqliteTest class
 *
 * The like and not_like attribute filter of eZContentObjectTreeNode on SQLite, an engine with no default LIKE escape
 * character: a database file of its own with the kernel schema and the clean data, object names set to the fixture
 * texts of each test, fetched with subTreeByNodeID() and a name filter. No installation needed.
 *
 *     php vendor/bin/phpunit --filter eZContentObjectTreeNodeLikeFilterSqliteTest
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

use PHPUnit\Framework\TestCase;

class eZContentObjectTreeNodeLikeFilterSqliteTest extends TestCase
{
    /** @var eZSQLite3DB|null */
    private $db;

    /** @var string */
    private $dir;

    /** @var array|null */
    private $saved;

    /** @var int[] ids of the objects whose names the tests may set */
    private $objectIDs = array();

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $root = dirname( __DIR__, 4 );
        $this->dir = $root . '/var/tmp/like-filter-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0775, true );
        $handler = set_exception_handler( null );
        restore_exception_handler();
        $this->saved = array( 'db' => array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null, 'handler' => $handler );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->dir . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $GLOBALS['eZDBGlobalInstance'] = $this->db;
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, $root . '/share/db_schema.dba', $messages ), 'the kernel schema' );
        $this->assertNotFalse( $this->db->insertFile( $root . '/kernel/sql/sqlite', 'cleandata.sql', false ), 'kernel/sql/sqlite/cleandata.sql loads' );
        eZContentLanguage::expireCache( false );
        eZContentObject::clearCache();

        $rows = $this->db->arrayQuery( 'SELECT o.id FROM ezcontentobject o, ezcontentobject_tree t WHERE t.contentobject_id = o.id'
                                       . ' AND t.node_id = t.main_node_id AND o.status = 1 ORDER BY o.id' );
        foreach ( $rows as $row )
            $this->objectIDs[] = (int)$row['id'];
        $this->assertGreaterThanOrEqual( 6, count( $this->objectIDs ), 'the clean data has enough objects for the fixtures' );
    }

    protected function tearDown(): void
    {
        if ( $this->saved !== null )
        {
            if ( $this->saved['db'] === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                $GLOBALS['eZDBGlobalInstance'] = $this->saved['db'][0];
            for ( $i = 0; $i < 5; $i++ )
            {
                $now = set_exception_handler( null );
                restore_exception_handler();
                if ( $now === $this->saved['handler'] )
                    break;
                restore_exception_handler();
            }
        }
        eZContentObject::clearCache();
        eZContentLanguage::expireCache( false );
        if ( $this->db )
            $this->db->close();
        if ( $this->dir !== null && is_dir( $this->dir ) )
        {
            foreach ( array_diff( (array)scandir( $this->dir ), array( '.', '..' ) ) as $file )
                @unlink( $this->dir . '/' . $file );
            @rmdir( $this->dir );
        }
        parent::tearDown();
    }

    /**
     * Gives the first objects the fixture texts and every other object a name no pattern of the tests matches.
     */
    private function setNames( array $texts )
    {
        $texts = array_values( $texts );
        $this->assertLessThanOrEqual( count( $this->objectIDs ), count( $texts ) );
        foreach ( $this->objectIDs as $i => $id )
        {
            $name = isset( $texts[$i] ) ? $texts[$i] : 'unrelated item ' . $i;
            $this->db->query( "UPDATE ezcontentobject_name SET name = '" . $this->db->escapeString( $name ) . "' WHERE contentobject_id = $id" );
            $this->db->query( "UPDATE ezcontentobject SET name = '" . $this->db->escapeString( $name ) . "' WHERE id = $id" );
        }
        eZContentObject::clearCache();
    }

    private function fetchNames( $type, $value )
    {
        $rows = eZContentObjectTreeNode::subTreeByNodeID( array( 'AttributeFilter' => array( array( 'name', $type, $value ) ),
                                                                 'Limitation' => array(),
                                                                 'AsObject' => false,
                                                                 'SortBy' => array( 'name', true ) ), 1 );
        $names = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $names[] = $row['name'];
        sort( $names, SORT_STRING );
        return $names;
    }

    public function testFragmentEndsInEscapeClause()
    {
        $filter = array( array( 'name', 'like', '*100%*' ) );
        $sortingInfo = array( 'sortCount' => 0, 'attributeJoinCount' => 0 );
        $sql = eZContentObjectTreeNode::createAttributeFilterSQLStrings( $filter, $sortingInfo );
        $this->assertIsArray( $sql );
        $this->assertMatchesRegularExpression( "/LIKE '[^']*' ESCAPE '!'\\s*\\)\\s*AND\\s*\$/", $sql['where'] );
        $filter = array( array( 'name', 'not_like', '*100%*' ) );
        $sortingInfo = array( 'sortCount' => 0, 'attributeJoinCount' => 0 );
        $sql = eZContentObjectTreeNode::createAttributeFilterSQLStrings( $filter, $sortingInfo );
        $this->assertMatchesRegularExpression( "/NOT LIKE '[^']*' ESCAPE '!'\\s*\\)\\s*AND\\s*\$/", $sql['where'] );
    }

    public function testLiteralPercentIsNotAWildcard()
    {
        $this->setNames( array( 'sale 100% sure', 'sale 1000 sure', 'plain' ) );
        $this->assertSame( array( 'sale 100% sure' ), $this->fetchNames( 'like', '*100%*' ) );
    }

    public function testNotLikeWithLiteralPercent()
    {
        $this->setNames( array( 'sale 100% sure', 'sale 1000 sure' ) );
        $names = $this->fetchNames( 'not_like', '*100%*' );
        $this->assertNotContains( 'sale 100% sure', $names );
        $this->assertContains( 'sale 1000 sure', $names );
    }

    public function testEscapedAndPlainAsterisk()
    {
        $this->setNames( array( 'a*bcd', 'axbcd', 'a*b' ) );
        $this->assertSame( array( 'a*b', 'a*bcd' ), $this->fetchNames( 'like', 'a\*b*' ) );
    }

    public function testDoubleAsteriskMatchesEverything()
    {
        $this->setNames( array( 'one', 'two' ) );
        $all = $this->fetchNames( 'like', '*' );
        $this->assertContains( 'one', $all );
        $this->assertSame( $all, $this->fetchNames( 'like', '**' ) );
    }

    public function testPercentLiteralAndUnderscoreSingleCharacter()
    {
        $this->setNames( array( '50%_off', '50%xoff', '50abcoff' ) );
        $this->assertSame( array( '50%_off', '50%xoff' ), $this->fetchNames( 'like', '50%_off' ) );
    }

    public function testEscapedPercentAndUnderscore()
    {
        $this->setNames( array( '50%_off', '50%xoff', '50abcoff' ) );
        $this->assertSame( array( '50%_off' ), $this->fetchNames( 'like', '50\%\_off' ) );
    }

    public function testBackslashBeforeOtherCharacterIsKept()
    {
        $this->setNames( array( 'c:\temp one', 'c:temp one' ) );
        $this->assertSame( array( 'c:\temp one' ), $this->fetchNames( 'like', 'c:\temp*' ) );
    }

    public function testBackslashBeforeQuote()
    {
        $this->setNames( array( "d\\'arc", "d'arc", 'darc' ) );
        $this->assertSame( array( "d\\'arc" ), $this->fetchNames( 'like', "d\\'arc" ) );
        $names = $this->fetchNames( 'not_like', "d\\'arc" );
        $this->assertNotContains( "d\\'arc", $names );
        $this->assertContains( "d'arc", $names );
    }

    public function testTrailingBackslash()
    {
        $this->setNames( array( 'ends with \\', 'ends with x' ) );
        $this->assertSame( array( 'ends with \\' ), $this->fetchNames( 'like', 'ends with \\' ) );
    }

    public function testArrayValueMatchesOnlyEmptyNames()
    {
        $this->setNames( array( 'one', 'two', 'three' ) );
        $debug = eZDebug::instance();
        $before = count( $debug->DebugStrings );
        // Force the stored-message state so the log assertion always runs
        $oldGlobals = array();
        foreach ( array( 'eZDebugEnabled' => true, 'eZDebugLogOnly' => false ) as $key => $value )
        {
            $oldGlobals[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
            $GLOBALS[$key] = $value;
        }
        $oldOutput = $debug->MessageOutput;
        $debug->MessageOutput = eZDebug::OUTPUT_MESSAGE_STORE;
        // The value must be handled as a value, not converted to a string behind a PHP warning
        $warnings = array();
        set_error_handler( function ( $no, $message ) use ( &$warnings ) { $warnings[] = $message; return true; } );
        try
        {
            $names = $this->fetchNames( 'like', array( 'one' ) );
        }
        finally
        {
            restore_error_handler();
            $debug->MessageOutput = $oldOutput;
            foreach ( $oldGlobals as $key => $old )
            {
                if ( $old === null )
                    unset( $GLOBALS[$key] );
                else
                    $GLOBALS[$key] = $old[0];
            }
        }
        $this->assertSame( array(), $warnings, 'no PHP warning while the array value is read' );
        $this->assertSame( array(), $names, 'an array value is read as the empty pattern' );
        $logged = array_slice( $debug->DebugStrings, $before );
        $this->assertNotEmpty( array_filter( $logged, function ( $entry ) { return strpos( $entry['String'], 'like/not_like filter value must be a string' ) !== false; } ), 'the error is logged' );
    }
}
