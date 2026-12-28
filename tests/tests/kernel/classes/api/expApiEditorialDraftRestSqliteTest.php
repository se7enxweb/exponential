<?php
/**
 * The REST operations that write into a draft (editorial.drafts.update, If-Match, editorial.drafts.publish with
 * expectedVersion) on SQLite: a database file of its own with the kernel schema and the clean data, so the cases run
 * in the suite without a database as well. The cases are expApiEditorialDraftRestCases;
 * expApiEditorialDraftRestDatabaseTest runs them on MySQL and PostgreSQL.
 *
 *     php vendor/bin/phpunit --filter expApiEditorialDraftRestSqliteTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expApiEditorialDraftRestCases.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expApiEditorialDraftRestSqliteTest extends PHPUnit\Framework\TestCase
{
    use expApiEditorialDraftRestCases;

    /** @var eZSQLite3DB|null */
    private $db;

    /** @var string|null */
    private $dir;

    /** @var array|null */
    private $saved;

    protected function database()
    {
        return $this->db;
    }

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->noteSession();
        $root = dirname( __DIR__, 5 );
        $this->dir = $root . '/var/tmp/editorial-rest-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0775, true );
        $handler = set_exception_handler( null );
        restore_exception_handler();
        // nothing here may ask the installation's database: a run without one (the DB-less suite) has none
        $this->saved = array( 'db' => array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null, 'handler' => $handler );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->dir . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->saved['access'] = array_key_exists( 'eZCurrentAccess', $GLOBALS ) ? array( $GLOBALS['eZCurrentAccess'] ) : null;
        if ( $this->saved['access'] === null )
            $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        // content/publish is read from the kernel's modules
        $this->saved['modules'] = eZModule::globalPathList();
        eZModule::setGlobalPathList( array( 'kernel' ) );
        $GLOBALS['eZDBGlobalInstance'] = $this->db;
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, $root . '/share/db_schema.dba', $messages ), 'the kernel schema' );
        $this->assertNotFalse( $this->db->insertFile( $root . '/kernel/sql/sqlite', 'cleandata.sql', false ), 'kernel/sql/sqlite/cleandata.sql loads' );
        eZContentLanguage::expireCache( false );
        eZContentObject::clearCache();
        eZRole::expireCache();
    }

    protected function tearDown(): void
    {
        // what the test published is noted for the end of the process, when its database is gone: the kernel would open
        // the default connection of settings/site.ini to complete the notes
        expGraphQLEventListener::reset();
        if ( $this->saved !== null )
        {
            if ( $this->saved['access'] === null )
                unset( $GLOBALS['eZCurrentAccess'] );
            eZModule::setGlobalPathList( $this->saved['modules'] );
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
        $this->leaveSession();
        expApiOperationCatalogue::reset();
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
}

?>
