<?php
/**
 * File containing the eZSQLite3FailedQueryLogTest class.
 *
 * A failed statement on SQLite is logged without its values: string literals (a trailing backslash does not escape
 * the quote, SQLite reads it literally), numbers and the statement left out because another write holds the
 * database all show as "?".
 *
 * Database: SQLite in a file of var/tmp, removed afterwards.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */
class eZSQLite3FailedQueryLogTest extends PHPUnit\Framework\TestCase
{
    const ADDRESS = 'jane@example.invalid';

    /** @var string */
    private $file;

    /** @var array the debug globals before the test */
    private $savedDebug = array();

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        if ( !method_exists( 'eZDebug', 'createAccumulatorGroup' ) )
            $this->markTestSkipped( 'eZDebug is a stand-in declared by another test of this run' );
        foreach ( array( 'eZDebugGlobalInstance', 'eZDebugEnabled' ) as $key )
            $this->savedDebug[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
        $GLOBALS['eZDebugGlobalInstance'] = new eZDebug();
        $GLOBALS['eZDebugEnabled'] = true;
        $dir = dirname( __DIR__, 4 ) . '/var/tmp';
        if ( !is_dir( $dir ) )
            mkdir( $dir, 0775, true );
        $this->file = $dir . '/sqlite-failed-query-' . getmypid() . '-' . mt_rand() . '.db';
    }

    protected function tearDown(): void
    {
        foreach ( array( '', '-wal', '-shm', '-journal', '.writer-lock', '.writer-queue' ) as $suffix )
            if ( is_file( $this->file . $suffix ) )
                unlink( $this->file . $suffix );
        foreach ( $this->savedDebug as $key => $value )
        {
            if ( $value === null )
                unset( $GLOBALS[$key] );
            else
                $GLOBALS[$key] = $value[0];
        }
    }

    private function db()
    {
        $db = new eZSQLite3DB( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => $this->file,
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled',
            'show_errors' => false ) );
        $this->assertTrue( $db->isConnected() );
        $db->query( 'CREATE TABLE ezt_user ( id INTEGER PRIMARY KEY, path TEXT, email TEXT UNIQUE, password_hash TEXT )' );
        $db->query( "INSERT INTO ezt_user ( id, email ) VALUES ( 1, 'other@example.invalid' )" );
        $GLOBALS['eZDebugGlobalInstance']->DebugStrings = array();
        return $db;
    }

    private function logged()
    {
        $logged = '';
        foreach ( $GLOBALS['eZDebugGlobalInstance']->DebugStrings as $entry )
            $logged .= $entry['String'] . "\n";
        return $logged;
    }

    public function testBackslashAtTheEndOfAStringDoesNotHideTheNextValue()
    {
        $db = $this->db();
        $this->assertFalse( $db->query( "INSERT INTO ezt_missing ( path, email ) VALUES ( 'C:\\', '" . self::ADDRESS . "' )" ) );

        $logged = $this->logged();
        $this->assertStringContainsString( 'VALUES ( ?, ? )', $logged );
        $this->assertStringNotContainsString( self::ADDRESS, $logged );
        $this->assertStringNotContainsString( 'C:', $logged );
        $this->assertStringNotContainsString( self::ADDRESS, (string)$db->errorMessage() );
    }

    public function testFailedUpdateOfAPasswordHash()
    {
        $db = $this->db();
        $this->assertFalse( $db->query( "UPDATE ezt_missing SET password_hash='\$2y\$10\$abc' WHERE id=14" ) );

        $logged = $this->logged();
        $this->assertStringContainsString( 'UPDATE ezt_missing SET password_hash=? WHERE id=?', $logged );
        $this->assertStringNotContainsString( '$2y$10$abc', $logged );
        $this->assertStringNotContainsString( '14', $logged );
    }

    public function testFailedReadAndConstraintReasonCarryNoValues()
    {
        $db = $this->db();
        $this->assertFalse( $db->arrayQuery( "SELECT * FROM ezt_missing WHERE email = '" . self::ADDRESS . "'" ) );
        $this->assertFalse( $db->query( "INSERT INTO ezt_user ( id, email ) VALUES ( 2, 'other@example.invalid' )" ) );

        $logged = $this->logged();
        $this->assertStringContainsString( 'Query failed:', $logged );
        $this->assertStringNotContainsString( 'example.invalid', $logged );
        $this->assertStringNotContainsString( 'example.invalid', (string)$db->errorMessage() );
    }

    public function testStatementLeftOutBecauseAnotherWriteHoldsTheDatabaseIsLoggedWithoutValues()
    {
        $db = $this->db();
        $other = new SQLite3( $this->file );
        $other->busyTimeout( 100 );
        $other->exec( 'BEGIN IMMEDIATE' );
        try
        {
            $this->assertFalse( $db->queryUnlessBusy( "UPDATE ezt_user SET email='" . self::ADDRESS . "' WHERE id=1" ) );
        }
        finally
        {
            $other->exec( 'ROLLBACK' );
            $other->close();
        }

        $logged = $this->logged();
        $this->assertStringContainsString( 'Left out, another write holds the database', $logged );
        $this->assertStringContainsString( 'SET email=? WHERE id=?', $logged );
        $this->assertStringNotContainsString( self::ADDRESS, $logged );
    }
}
