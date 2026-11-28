<?php
/**
 * The SQLite driver's SQLCipher key ([DatabaseSettings] SQLiteEncryptionKey), the place of its lock files
 * (SQLiteLockDirectory) and what it does on a LiteFS replica (a .primary file next to the database).
 *
 *  SCL-01  resolveEncryptionKey(): env:, file:, secret: (missing: ''), a raw x'<hex>' key and a passphrase
 *  SCL-02  keyPragma(): a raw key unquoted in double quotes, a passphrase quoted with its quotes doubled
 *  SCL-03  a key on a PHP whose SQLite is not SQLCipher: the file is not opened, the error says why
 *  SCL-04  with SQLCipher (skipped without it): an encrypted file opens with its key, not without it, not with another
 *  SCL-05  lockFilePath(): next to the database by default, in SQLiteLockDirectory when set
 *  SCL-06  liteFSPrimary(): '' without a .primary file, the primary's name with one; queryUnlessBusy() leaves the
 *          write out on a replica
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZSQLite3CipherAndLiteFSTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $this->dir = dirname( __DIR__, 4 ) . '/var/tmp/sqlite-cipher-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir, 0775, true );
    }

    protected function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        foreach ( (array)glob( $this->dir . '/{,.}*', GLOB_BRACE ) as $file )
        {
            if ( is_file( $file ) )
                unlink( $file );
        }
        if ( is_dir( $this->dir . '/locks' ) )
        {
            foreach ( (array)glob( $this->dir . '/locks/*' ) as $file )
                unlink( $file );
            rmdir( $this->dir . '/locks' );
        }
        if ( is_dir( $this->dir ) )
            rmdir( $this->dir );
    }

    private function connect( $file )
    {
        return new eZSQLite3DB( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => $file,
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
    }

    private static function hasSQLCipher()
    {
        $probe = new SQLite3( ':memory:' );
        $version = @$probe->querySingle( 'PRAGMA cipher_version' );
        $probe->close();
        return is_string( $version ) && $version !== '';
    }

    /** SCL-01 */
    public function testResolveEncryptionKey()
    {
        putenv( 'EXP_TEST_SQLCIPHER_KEY=from env' );
        $this->assertSame( 'from env', eZSQLite3DB::resolveEncryptionKey( 'env:EXP_TEST_SQLCIPHER_KEY' ) );
        putenv( 'EXP_TEST_SQLCIPHER_KEY' );
        $this->assertSame( '', eZSQLite3DB::resolveEncryptionKey( 'env:EXP_TEST_SQLCIPHER_KEY' ) );
        file_put_contents( $this->dir . '/key', "from file\nsecond line\n" );
        $this->assertSame( 'from file', eZSQLite3DB::resolveEncryptionKey( 'file:' . $this->dir . '/key' ) );
        $this->assertSame( '', eZSQLite3DB::resolveEncryptionKey( 'file:' . $this->dir . '/missing' ) );
        $this->assertSame( '', eZSQLite3DB::resolveEncryptionKey( 'secret:no_such_secret_' . mt_rand() ) );
        $raw = "x'" . str_repeat( 'ab', 32 ) . "'";
        $this->assertSame( $raw, eZSQLite3DB::resolveEncryptionKey( $raw ) );
        $this->assertSame( 'a passphrase', eZSQLite3DB::resolveEncryptionKey( ' a passphrase ' ) );
        $this->assertSame( '', eZSQLite3DB::resolveEncryptionKey( '' ) );
    }

    /** SCL-02 */
    public function testKeyPragma()
    {
        $raw = "x'" . str_repeat( '0f', 32 ) . "'";
        $this->assertSame( 'PRAGMA key = "' . $raw . '"', eZSQLite3DB::keyPragma( $raw ) );
        $this->assertSame( "PRAGMA key = 'it''s'", eZSQLite3DB::keyPragma( "it's" ) );
    }

    /** SCL-03 */
    public function testKeyWithoutSQLCipherRefusesToOpen()
    {
        if ( self::hasSQLCipher() )
            $this->markTestSkipped( 'This PHP\'s SQLite is SQLCipher' );
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteEncryptionKey', 'a passphrase' );
        try
        {
            $this->connect( $this->dir . '/plain.db' );
            $this->fail( 'a key on a SQLite without SQLCipher must not open the file' );
        }
        catch ( eZDBNoConnectionException $e )
        {
            $this->assertStringContainsString( 'not SQLCipher', $e->getMessage() );
        }
    }

    /** SCL-04 */
    public function testEncryptedFileOpensWithItsKeyOnly()
    {
        if ( !self::hasSQLCipher() )
            $this->markTestSkipped( 'PHP\'s sqlite3 is not linked against SQLCipher' );
        $file = $this->dir . '/secret.db';
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteEncryptionKey', 'the right key' );
        $db = $this->connect( $file );
        $this->assertTrue( $db->isConnected() );
        $this->assertNotSame( '', $db->CipherVersion );
        $db->query( 'CREATE TABLE t ( id INTEGER PRIMARY KEY, name TEXT )' );
        $db->query( "INSERT INTO t ( name ) VALUES ( 'hidden text' )" );
        $db->close();
        $this->assertStringNotContainsString( 'hidden text', (string)file_get_contents( $file ) );
        $this->assertStringNotContainsString( 'SQLite format 3', (string)file_get_contents( $file, false, null, 0, 16 ) );

        $db = $this->connect( $file );
        $rows = $db->arrayQuery( 'SELECT name FROM t' );
        $this->assertSame( 'hidden text', $rows[0]['name'] );
        $db->close();

        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteEncryptionKey', 'a wrong key' );
        try
        {
            $this->connect( $file );
            $this->fail( 'a wrong key must not open the file' );
        }
        catch ( eZDBNoConnectionException $e )
        {
            $this->assertStringContainsString( 'could not open', $e->getMessage() );
        }
    }

    /** SCL-05 */
    public function testLockFilePath()
    {
        $this->assertSame( '/srv/a/site.db.writer-lock', eZSQLite3DB::lockFilePath( '/srv/a/site.db', 'writer-lock' ) );
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteLockDirectory', $this->dir . '/locks' );
        $path = eZSQLite3DB::lockFilePath( '/srv/a/site.db', 'writer-queue' );
        $this->assertStringStartsWith( $this->dir . '/locks/site.db-', $path );
        $this->assertStringEndsWith( '.writer-queue', $path );
        $this->assertNotSame( $path, eZSQLite3DB::lockFilePath( '/srv/b/site.db', 'writer-queue' ), 'two databases of one name' );
        $this->assertDirectoryExists( $this->dir . '/locks' );

        // a LiteFS mount (a .lag file) without the setting: var/sqlite-locks, never the mount
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteLockDirectory', '' );
        file_put_contents( $this->dir . '/.lag', "0\n" );
        $path = eZSQLite3DB::lockFilePath( $this->dir . '/site.db', 'writer-lock' );
        $this->assertStringStartsWith( eZSQLite3DB::LITEFS_LOCK_DIRECTORY . '/site.db-', $path );
        unlink( $this->dir . '/.lag' );
    }

    /** SCL-06 */
    public function testLiteFSReplica()
    {
        $file = $this->dir . '/site.db';
        $db = $this->connect( $file );
        $db->query( 'CREATE TABLE seen ( id INTEGER PRIMARY KEY, at INTEGER )' );
        $this->assertSame( '', $db->liteFSPrimary() );
        $this->assertTrue( $db->queryUnlessBusy( 'INSERT INTO seen ( at ) VALUES ( 1 )' ) );
        file_put_contents( $this->dir . '/.primary', "node-a\n" );
        $this->assertSame( 'node-a', $db->liteFSPrimary() );
        $this->assertFalse( $db->queryUnlessBusy( 'INSERT INTO seen ( at ) VALUES ( 2 )' ) );
        $rows = $db->arrayQuery( 'SELECT count(*) AS n FROM seen' );
        $this->assertSame( 1, (int)$rows[0]['n'] );
        $db->close();
    }
}
