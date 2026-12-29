<?php
/**
 * The places that clear the content view cache or the user rights cache raise their counter in expiry.php before
 * they return, so a process that reads the stamps right after the call sees the clear.
 *
 * Runs on a SQLite database of its own with the clean data and a temporary VarDir below the system temp directory;
 * nothing of the checkout's var/ or cache directories is touched.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** SQLite connection that runs a callback once, just before the first query that reads ezuser_role. */
class eZUserCacheRoleChangeTestDB extends eZSQLite3DB
{
    public $onRoleRead = null;

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        if ( $this->onRoleRead !== null && stripos( $sql, 'ezuser_role' ) !== false )
        {
            $callback = $this->onRoleRead;
            $this->onRoleRead = null;
            $callback();
        }
        return parent::arrayQuery( $sql, $params, $server );
    }
}

#[RunTestsInSeparateProcesses]
class eZUserCacheRoleChangeTest extends PHPUnit\Framework\TestCase
{
    private $db;
    private $dir;
    private $varDir;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $root = dirname( __DIR__, 4 );
        $this->dir = sys_get_temp_dir() . '/user-cache-role-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        $this->varDir = $this->dir . '/var';
        mkdir( $this->varDir . '/cache', 0777, true );
        eZINI::instance()->setVariable( 'FileSettings', 'VarDir', $this->varDir );
        eZINI::instance()->setVariable( 'FileSettings', 'CacheDir', 'cache' );
        eZINI::instance()->setVariable( 'FileSettings', 'CacheVarDir', '' );
        $tempRoot = realpath( sys_get_temp_dir() );
        eZINI::instance()->setVariable( 'FileSettings', 'ExpiryDir', '' );
        $this->assertStringStartsWith( $tempRoot, realpath( $this->varDir ) . '/', 'the test works below the system temp directory' );
        $this->assertStringStartsWith( $tempRoot, realpath( $this->varDir . '/cache' ), 'the cache directory lies below the system temp directory' );
        $this->assertStringStartsWith( str_replace( '\\', '/', $this->varDir ), str_replace( '\\', '/', eZExpiryHandler::filePath() ), 'expiry.php lies in the test directory' );

        $this->db = new eZUserCacheRoleChangeTestDB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->dir . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $GLOBALS['eZDBGlobalInstance'] = $this->db;
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, $root . '/share/db_schema.dba', $messages ), 'the kernel schema' );
        $this->assertNotFalse( $this->db->insertFile( $root . '/kernel/sql/sqlite', 'cleandata.sql', false ), 'the clean data loads' );
        eZContentLanguage::expireCache( false );
        eZContentObject::clearCache();
    }

    protected function tearDown(): void
    {
        if ( $this->db )
            $this->db->close();
        if ( $this->dir !== null && strpos( $this->dir, sys_get_temp_dir() ) === 0 )
            eZDir::recursiveDelete( $this->dir );
        parent::tearDown();
    }

    private function counter( $key )
    {
        $values = eZExpiryHandler::currentValues( array( $key ) );
        return (int)$values[$key];
    }

    public static function clearCalls()
    {
        $view = 'content-view-cache-sequence';
        $rights = 'user-info-cache-sequence';
        return array(
            'content cache cleanup of a node' => array( 'cleanupNode', $view ),
            'expireAllViewCache' => array( 'expireAllViewCache', $view ),
            'expireAllCache' => array( 'expireAllCache', $view ),
            'clearContentCache' => array( 'clearContentCache', $view ),
            'clearUserInfoCache' => array( 'clearUserInfoCache', $rights ),
            'user cleanupCache' => array( 'userCleanup', $rights ),
            'role revertFromTemporaryVersion' => array( 'roleRevert', $rights ),
        );
    }

    private function call( $call )
    {
        switch ( $call )
        {
            case 'cleanupNode':
                eZContentCache::cleanup( array( 2 ) );
                break;
            case 'expireAllViewCache':
                eZContentObject::expireAllViewCache();
                break;
            case 'expireAllCache':
                eZContentObject::expireAllCache();
                break;
            case 'clearContentCache':
                eZCache::clearContentCache( eZCache::fetchByID( 'content' ) );
                break;
            case 'clearUserInfoCache':
                eZCache::clearUserInfoCache( eZCache::fetchByID( 'user_info_cache' ) );
                break;
            case 'userCleanup':
                eZUser::cleanupCache();
                break;
            case 'roleRevert':
                $rows = $this->db->arrayQuery( 'SELECT id FROM ezrole WHERE version = 0 ORDER BY id' );
                $this->assertNotEmpty( $rows, 'the clean data has a role' );
                $role = eZRole::fetch( (int)$rows[0]['id'] );
                $role->createTemporaryVersion();
                $role->revertFromTemporaryVersion();
                break;
        }
    }

    #[DataProvider( 'clearCalls' )]
    public function testClearRaisesItsCounter( $call, $key )
    {
        $before = $this->counter( $key );
        $this->call( $call );
        $this->assertSame( $before + 1, $this->counter( $key ), "$call raises $key by one on disk" );
    }

    public function testCleanupOfNoNodeLeavesTheCounter()
    {
        $before = $this->counter( 'content-view-cache-sequence' );
        eZContentCache::cleanup( array() );
        $this->assertSame( $before, $this->counter( 'content-view-cache-sequence' ) );
    }

    public function testRoleEditDuringGenerationIsReturnedButNotStored()
    {
        $this->db->onRoleRead = function () { eZExpiryHandler::increment( 'user-info-cache-sequence' ); };
        $result = eZUser::generateUserCacheForFile( false, 14 );
        $this->assertIsArray( $result );
        $this->assertNotEmpty( $result['content'], 'the generated rights are returned' );
        $this->assertFalse( $result['store'] );
    }

    public function testStampOnlyChangeDuringGenerationIsNotStored()
    {
        $this->db->onRoleRead = function () {
            $handler = eZExpiryHandler::instance();
            $handler->setTimestamp( 'user-info-cache', time() + 5 );
            $handler->store();
        };
        $result = eZUser::generateUserCacheForFile( false, 14 );
        $this->assertIsArray( $result );
        $this->assertFalse( $result['store'] );
    }

    public function testGenerationWithoutChangeIsStored()
    {
        $result = eZUser::generateUserCacheForFile( false, 14 );
        $this->assertIsArray( $result );
        $this->assertTrue( $result['store'] );
        $this->assertSame( 'mark', array_key_first( $result['content'] ), 'the mark is at the start of the file' );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{16}$/', $result['content']['mark'] );
    }

    public function testAFileWrittenInTheSecondOfAClearingIsNotUsed()
    {
        eZINI::instance()->setVariable( 'RoleSettings', 'EnableCaching', 'true' );
        $file = eZUser::getCacheDir( 14 ) . '/user-data-14.cache.php';
        $this->assertNotEmpty( ( new eZUser( array( 'contentobject_id' => 14 ) ) )->getUserCache()['roles'] );
        $this->assertFileExists( $file );
        $this->db->query( 'DELETE FROM ezuser_role' );
        $written = file_get_contents( $file );
        ( new eZUser( array( 'contentobject_id' => 14 ) ) )->getUserCache();
        $this->assertSame( $written, file_get_contents( $file ), 'without a clearing the file stays in use' );

        eZUser::cleanupCache();
        touch( $file, eZExpiryHandler::instance()->timestamp( 'user-info-cache' ) );
        clearstatcache();
        $this->assertSame( array(), ( new eZUser( array( 'contentobject_id' => 14 ) ) )->getUserCache()['roles'] );

        $written = file_get_contents( $file );
        ( new eZUser( array( 'contentobject_id' => 14 ) ) )->getUserCache();
        $this->assertSame( $written, file_get_contents( $file ), 'the new file stays in use' );
    }
}
