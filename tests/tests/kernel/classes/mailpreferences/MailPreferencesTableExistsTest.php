<?php
/**
 * expMailPreferencesService::tableExists() on every engine, without a database: stand-in connections answer the way
 * the engines do. A driver that answers tableExistsInSchema() decides; otherwise the engine's own catalogue
 * (expKernelTableSchema), so MongoDB sees its expmail_* collections, which its eZTableList() does not list.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/mailpreferences/MailPreferencesTableExistsTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class MailPreferencesTableExistsStandInDB extends eZNullDB
{
    /** @var string */
    public $engine;

    /** @var string[] the tables (collections) the catalogue lists */
    public $tables;

    /** @var bool|null what tableExistsInSchema() answers */
    public $schemaAnswer = null;

    public function __construct( $engine, array $tables )
    {
        $this->engine = $engine;
        $this->tables = $tables;
    }

    function databaseName() { return $this->engine; }

    public function tableExistsInSchema( $table ) { return $this->schemaAnswer; }

    /** The catalogue queries of the SQL engines: a count for one named table, else one row per table. */
    function arrayQuery( $sql, $params = array(), $server = false )
    {
        if ( !preg_match( '/sqlite_master|information_schema|pg_tables|user_tables/i', $sql ) )
            return array();
        if ( preg_match( "/(?:\\bname|table_name) = '([^']*)'/", $sql, $m ) )
            return array( array( 'c' => in_array( $m[1], $this->tables, true ) ? 1 : 0 ) );
        $rows = array();
        foreach ( $this->tables as $table )
            $rows[] = array( 'name' => $table );
        return $rows;
    }

    /** The tables of the connection, as the SQL drivers list them. */
    function eZTableList( $server = eZDBInterface::SERVER_MASTER ) { return array_fill_keys( $this->tables, eZDBInterface::RELATION_TABLE ); }
}

class MailPreferencesTableExistsStandInMongoDB extends MailPreferencesTableExistsStandInDB
{
    public function listCollectionNames() { return $this->tables; }

    /** Like MongoDB's driver: only the kernel's ez* collections, without the expmail_* ones. */
    function eZTableList( $server = eZDBInterface::SERVER_MASTER )
    {
        return array_fill_keys( preg_grep( '/^ez/', $this->tables ), eZDBInterface::RELATION_TABLE );
    }
}

class MailPreferencesTableExistsTest extends PHPUnit\Framework\TestCase
{
    /** @var mixed */
    protected $previousDB;

    protected function setUp(): void
    {
        $this->previousDB = $GLOBALS['eZDBGlobalInstance'] ?? null;
    }

    protected function tearDown(): void
    {
        eZDB::setInstance( $this->previousDB );
    }

    protected function exists( eZDBInterface $db, $table )
    {
        eZDB::setInstance( $db );
        return expMailPreferencesService::tableExists( $table );
    }

    public function testMongoDBSeesItsCollections()
    {
        $db = new MailPreferencesTableExistsStandInMongoDB( 'mongo', array( 'ezcontentobject', 'expmail_preference', 'expmail_consent_log' ) );
        $this->assertTrue( $this->exists( $db, 'expmail_preference' ) );
        $this->assertTrue( $this->exists( $db, 'expmail_consent_log' ) );
        $this->assertFalse( $this->exists( $db, 'expmail_missing' ) );
    }

    public function testTheSQLEnginesKeepTheirAnswer()
    {
        foreach ( array( 'sqlite', 'mysql', 'mysqli', 'postgresql', 'oracle' ) as $engine )
        {
            $db = new MailPreferencesTableExistsStandInDB( $engine, array( 'ezcontentobject', 'expmail_preference' ) );
            $this->assertTrue( $this->exists( $db, 'expmail_preference' ), $engine );
            $db = new MailPreferencesTableExistsStandInDB( $engine, array( 'ezcontentobject' ) );
            $this->assertFalse( $this->exists( $db, 'expmail_preference' ), $engine . ': missing' );
        }
    }

    public function testADriverThatAnswersItselfDecides()
    {
        $db = new MailPreferencesTableExistsStandInDB( 'sqlite', array( 'expmail_preference' ) );
        $db->schemaAnswer = false;
        $this->assertFalse( $this->exists( $db, 'expmail_preference' ) );
        $db = new MailPreferencesTableExistsStandInDB( 'sqlite', array() );
        $db->schemaAnswer = true;
        $this->assertTrue( $this->exists( $db, 'expmail_preference' ) );
    }

    public function testWithoutACatalogueTheDriversTableListAnswers()
    {
        // no listCollectionNames(): the catalogue cannot tell, the driver's eZTableList() answers as before
        $db = new MailPreferencesTableExistsStandInDB( 'mongo', array( 'expmail_preference' ) );
        $this->assertTrue( $this->exists( $db, 'expmail_preference' ) );
        $this->assertFalse( $this->exists( $db, 'expmail_missing' ) );
    }

    public function testATableCreatedLaterIsSeen()
    {
        $db = new MailPreferencesTableExistsStandInMongoDB( 'mongo', array() );
        $this->assertFalse( $this->exists( $db, 'expmail_preference' ) );
        $db->tables[] = 'expmail_preference';
        $this->assertTrue( $this->exists( $db, 'expmail_preference' ), 'not answered from a cache of the process' );
    }
}

?>
