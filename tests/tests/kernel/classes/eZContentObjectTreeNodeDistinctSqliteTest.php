<?php
/**
 * site.ini [ContentSettings] NodeListDistinct on SQLite: a database file of its own with the kernel schema and the
 * clean data, the fixture of eZContentObjectTreeNodeDistinctEngineChecks, every list and count of the matrix with
 * auto and with always. No installation needed.
 *
 *  NS-1 ND-1, ND-2 the matrix: the same nodes, order and counts in both modes
 *  NS-2 ND-3 subTreeMultiPaths()
 *  NS-3 ND-4 a name in a language that is not prioritized, through the always available flag
 *
 *     php vendor/bin/phpunit tests/tests/kernel/classes/eZContentObjectTreeNodeDistinctSqliteTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/eZContentObjectTreeNodeDistinctEngineChecks.php';

class eZContentObjectTreeNodeDistinctSqliteTest extends PHPUnit\Framework\TestCase
{
    use eZContentObjectTreeNodeDistinctEngineChecks;

    /** @var eZSQLite3DB|null */
    private $db;

    /** @var string|null */
    private $dir;

    /** @var array|null */
    private $saved;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $root = dirname( __DIR__, 4 );
        chdir( $root );
        $this->dir = $root . '/var/tmp/node-list-distinct-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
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
        $this->distinctBegin( $this->db );
    }

    protected function tearDown(): void
    {
        if ( $this->db )
            $this->distinctEnd( $this->db );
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

    /** NS-1 */
    public function testMatrix()
    {
        $this->checkDistinctMatrix();
    }

    /** NS-2 */
    public function testMultiPaths()
    {
        $this->checkDistinctMultiPaths();
    }

    /** NS-3 */
    public function testLanguageFallback()
    {
        $this->checkDistinctLanguageFallback();
    }
}
