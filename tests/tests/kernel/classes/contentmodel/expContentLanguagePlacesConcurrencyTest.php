<?php
/**
 * Two administrators add a content language at the same moment, on MySQL and PostgreSQL with two real connections: a
 * second process has added a language on the lowest free place and not committed yet, so eZContentLanguage::addLanguage()
 * here chooses the same place, and then waits for its lock on ezcontent_language. When the second process commits, the
 * language added here must get the next place, and both must exist.
 *
 * Runs only in the database jobs, which name the server (tests/runtests.php --dsn ... --db-per-test); not in the group
 * "database", which phpunit.xml leaves out there as well. The rules without a server: expContentLanguagePlacesTest.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
require_once __DIR__ . '/fixtures/own_cache_directory.php';

class expContentLanguagePlacesConcurrencyTest extends PHPUnit\Framework\TestCase
{
    use expContentLanguageOwnCacheDirectory;

    /** @var eZDBInterface|null */
    private $db = null;

    /** @var array|null */
    private $savedGlobal = null;

    protected function setUp(): void
    {
        if ( !ezpTestRunner::dbPerTest() )
            $this->markTestSkipped( 'Needs a database job: tests/runtests.php --dsn <server> --db-per-test' );
        if ( !in_array( ezpTestRunner::dsn()->dbsyntax, array( 'mysql', 'mysqli', 'postgresql' ), true ) )
            $this->markTestSkipped( 'Needs MySQL or PostgreSQL' );
        $this->useOwnCacheDirectory();
        $this->savedGlobal = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        $this->db = ezpTestDatabaseHelper::create( ezpTestRunner::dsn() );
        eZDB::setInstance( $this->db );
        expKernelTableSchema::reset();
        $tables = array_diff( array_keys( expContentLanguagePlaces::COLUMNS ), expContentLanguagePlaces::OPTIONAL_TABLES );
        $tables[] = 'ezcontent_language';
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( $tables, $this->db, null, $messages ), implode( '; ', $messages ) );
        $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( 2, 'eng-GB', 'English', 0 )" );
        $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( 4, 'ger-DE', 'German', 0 )" );
        eZContentLanguage::expireCache();
    }

    protected function tearDown(): void
    {
        if ( $this->db === null )
            return;
        $this->removeOwnCacheDirectory();
        expKernelTableSchema::reset();
        $this->db->close();
        if ( $this->savedGlobal === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $this->savedGlobal[0];
    }

    public function testTheSecondLanguageWaitsAndGetsTheNextPlace()
    {
        $process = proc_open( array( PHP_BINARY, __DIR__ . '/fixtures/second_administrator.php' ),
                              array( array( 'pipe', 'r' ), array( 'pipe', 'w' ), array( 'pipe', 'w' ) ), $pipes );
        $this->assertIsResource( $process );
        fwrite( $pipes[0], json_encode( array(
            'engine' => $this->db->databaseName(), 'host' => $this->db->Server ?: '127.0.0.1',
            'port' => (int)$this->db->Port, 'user' => (string)$this->db->User, 'password' => (string)$this->db->Password,
            'database' => $this->db->DB, 'id' => 8 ) ) . "\n" );
        fclose( $pipes[0] );
        if ( fgets( $pipes[1] ) !== "added\n" )
        {
            $error = stream_get_contents( $pipes[2] );
            proc_close( $process );
            $this->fail( 'the second process did not add its language: ' . $error );
        }

        $french = eZContentLanguage::addLanguage( 'fre-FR', 'French' );
        $reason = eZContentLanguage::addLanguageError();

        $waited = fgets( $pipes[1] );
        $error = stream_get_contents( $pipes[2] );
        proc_close( $process );
        $this->assertSame( "waited\n", $waited, 'the server reported this connection as waiting for the lock. ' . $error );
        $this->assertInstanceOf( 'eZContentLanguage', $french, $reason );
        $this->assertSame( 16, (int)$french->attribute( 'id' ) );
        $locales = array();
        foreach ( $this->db->arrayQuery( 'SELECT id, locale FROM ezcontent_language' ) as $row )
            $locales[(int)$row['id']] = $row['locale'];
        ksort( $locales );
        $this->assertSame( array( 2 => 'eng-GB', 4 => 'ger-DE', 8 => 'nor-NO', 16 => 'fre-FR' ), $locales );
    }
}
