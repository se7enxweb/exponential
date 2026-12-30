<?php
/**
 * A class that another installation on the same database has added is found without clearing a cache.
 *
 * The lists of class and class attribute identifiers are kept in cache files. A change made by this installation
 * expires them, a change made by another one (a second Exponential, or the Platform) does not: a new object of
 * such a class had no name until the caches were cleared.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class eZContentClassUnknownIdentifierTest extends PHPUnit\Framework\TestCase
{
    /** @var array|null the database instance of before the test */
    private $savedGlobal = null;

    /** @var float|null */
    private $savedTime = null;

    /** @var int|null when the lists expired before the test */
    private $savedExpiry = null;

    /** @var int how many requests the tests of this class have had */
    private static $requests = 0;

    /** @var string */
    private $file = '';

    /** @var expUnknownIdentifierCountingDB */
    private $db;

    public static function setUpBeforeClass(): void
    {
        // the kernel installs its exception handler once per process: here, not inside a test
        eZExecution::registerShutdownHandler();
    }

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->savedGlobal = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        $this->savedTime = $_SERVER['REQUEST_TIME_FLOAT'] ?? null;
        // another test may have expired the lists for the next second: cache files written now have to count
        $expiry = eZExpiryHandler::instance();
        $this->savedExpiry = $expiry->hasTimestamp( 'class-identifier-cache' ) ? $expiry->timestamp( 'class-identifier-cache' ) : 0;
        $expiry->setTimestamp( 'class-identifier-cache', time() - 60 );
        // a database name of its own, and with it cache files of its own
        $this->file = (string)tempnam( sys_get_temp_dir(), 'exp-class-list-' );
        $this->db = new expUnknownIdentifierCountingDB( array(
            'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->file,
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
            'use_persistent_connection' => false, 'show_errors' => false ) );
        eZDB::setInstance( $this->db );
        $this->db->query( 'CREATE TABLE ezcontentclass ( id INTEGER, version INTEGER, identifier TEXT )' );
        $this->db->query( 'CREATE TABLE ezcontentclass_attribute ( id INTEGER, version INTEGER, contentclass_id INTEGER, identifier TEXT )' );
        $this->addClass( 1, 'folder', 4, 'name' );
        $this->request();
        $this->assertSame( 1, (int)eZContentClass::classIDByIdentifier( 'folder' ) );
        $this->assertSame( 4, (int)eZContentClassAttribute::classAttributeIDByIdentifier( 'folder/name' ) );
        $this->request();
    }

    protected function tearDown(): void
    {
        if ( $this->file === '' )
            return;
        foreach ( array( 'classidentifiers_', 'classattributeidentifiers_' ) as $name )
        {
            $path = eZSys::cacheDirectory() . '/' . $name . md5( $this->file ) . '.php';
            if ( is_file( $path ) )
                unlink( $path );
        }
        foreach ( array( '', '-wal', '-shm' ) as $end )
        {
            if ( is_file( $this->file . $end ) )
                unlink( $this->file . $end );
        }
        $this->forget();
        eZExpiryHandler::instance()->setTimestamp( 'class-identifier-cache', $this->savedExpiry );
        if ( $this->savedTime === null )
            unset( $_SERVER['REQUEST_TIME_FLOAT'] );
        else
            $_SERVER['REQUEST_TIME_FLOAT'] = $this->savedTime;
        if ( $this->savedGlobal === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $this->savedGlobal[0];
    }

    /** Written straight into the database, as another installation does it */
    private function addClass( $id, $identifier, $attributeID, $attribute )
    {
        $this->db->query( "INSERT INTO ezcontentclass VALUES ( $id, 0, '$identifier' )" );
        $this->db->query( "INSERT INTO ezcontentclass_attribute VALUES ( $attributeID, 0, $id, '$attribute' )" );
    }

    private function forget()
    {
        foreach ( array( 'eZContentClass', 'eZContentClassAttribute' ) as $class )
        {
            $property = new ReflectionProperty( $class, 'identifierHash' );
            if ( PHP_VERSION_ID < 80100 )
                $property->setAccessible( true );
            $property->setValue( null, null );
        }
    }

    /**
     * The next request: the lists come from their cache files again. Its time was not used before in this process,
     * as the classes remember the request in which they read a list once more, over the end of a test too.
     */
    private function request()
    {
        $_SERVER['REQUEST_TIME_FLOAT'] = 1000.5 + ( ++self::$requests );
        $this->forget();
        $this->db->reads = 0;
    }

    public function testClassOfAnotherInstallationIsFound()
    {
        $this->addClass( 2, 'proof_item', 5, 'headline' );

        $this->assertSame( 2, (int)eZContentClass::classIDByIdentifier( 'proof_item' ) );
        $this->assertSame( 'headline', eZContentClassAttribute::classAttributeIdentifierByID( 5 ) );
        $this->assertSame( 2, $this->db->reads, 'each list is read once' );

        $this->request();
        $this->assertSame( 'proof_item', eZContentClass::classIdentifierByID( 2 ) );
        $this->assertSame( 5, (int)eZContentClassAttribute::classAttributeIDByIdentifier( 'proof_item/headline' ) );
        $this->assertSame( 0, $this->db->reads, 'the cache files hold the new class' );
    }

    public function testClassInAListOfIdentifiersIsFound()
    {
        $this->addClass( 2, 'proof_item', 5, 'headline' );

        $this->assertEquals( array( 1, 2, 77 ), eZContentClass::classIDByIdentifier( array( 'folder', 'proof_item', 77 ) ) );
    }

    public function testWrongIdentifierCostsOneReadPerRequest()
    {
        for ( $i = 0; $i < 5; ++$i )
        {
            $this->assertFalse( eZContentClass::classIDByIdentifier( 'wrong' . $i ) );
            $this->assertFalse( eZContentClass::classIdentifierByID( 900 + $i ) );
        }
        $this->assertSame( 1, $this->db->reads );
        $this->assertSame( 1, (int)eZContentClass::classIDByIdentifier( 'folder' ) );

        $this->request();
        $this->assertFalse( eZContentClass::classIDByIdentifier( 'wrong' ) );
        $this->assertSame( 1, $this->db->reads, 'the next request may look once more' );
    }

    public function testKnownAndEmptyIdentifiersCostNoRead()
    {
        $this->assertSame( 1, (int)eZContentClass::classIDByIdentifier( 'folder' ) );
        $this->assertSame( 'folder', eZContentClass::classIdentifierByID( 1 ) );
        $this->assertSame( 'name', eZContentClassAttribute::classAttributeIdentifierByID( 4 ) );
        $this->assertFalse( eZContentClass::classIDByIdentifier( '' ) );
        $this->assertFalse( eZContentClass::classIdentifierByID( 0 ) );
        $this->assertFalse( eZContentClassAttribute::classAttributeIdentifierByID( 0 ) );
        $this->assertSame( 0, $this->db->reads );
    }

    /** @return array<string, array{string}> how the second read goes wrong */
    public static function failures()
    {
        return array( 'query error' => array( 'false' ), 'lost connection' => array( 'exception' ), 'empty result' => array( 'empty' ) );
    }

    /**
     * @dataProvider failures
     */
    #[PHPUnit\Framework\Attributes\DataProvider( 'failures' )]
    public function testKnownListsStayWhenTheSecondReadFails( $failure )
    {
        $files = array();
        foreach ( array( 'classidentifiers_', 'classattributeidentifiers_' ) as $name )
        {
            $path = eZSys::cacheDirectory() . '/' . $name . md5( $this->file ) . '.php';
            $files[$path] = file_get_contents( $path );
        }
        $this->db->failure = $failure;

        $this->assertFalse( eZContentClass::classIDByIdentifier( 'wrong' ) );
        $this->assertFalse( eZContentClassAttribute::classAttributeIDByIdentifier( 'folder/wrong' ) );
        $this->assertSame( 2, $this->db->reads, 'each list was read once more' );

        $this->assertSame( 1, (int)eZContentClass::classIDByIdentifier( 'folder' ) );
        $this->assertSame( 'name', eZContentClassAttribute::classAttributeIdentifierByID( 4 ) );
        foreach ( $files as $path => $content )
            $this->assertSame( $content, file_get_contents( $path ), 'the cache file stays as it was' );

        $this->request();
        $this->assertSame( 'folder', eZContentClass::classIdentifierByID( 1 ) );
        $this->assertSame( 4, (int)eZContentClassAttribute::classAttributeIDByIdentifier( 'folder/name' ) );
        $this->assertSame( 0, $this->db->reads );
    }
}

/** SQLite, counting how often the lists are read from it */
class expUnknownIdentifierCountingDB extends eZSQLite3DB
{
    /** @var int */
    public $reads = 0;

    /** @var string|null how reading the lists fails: false, exception or empty */
    public $failure = null;

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        if ( strpos( $sql, 'ezcontentclass' ) !== false )
        {
            ++$this->reads;
            if ( $this->failure === 'exception' )
                throw new RuntimeException( 'The connection is lost' );
            if ( $this->failure !== null )
                return $this->failure === 'empty' ? array() : false;
        }
        return parent::arrayQuery( $sql, $params, $server );
    }
}
