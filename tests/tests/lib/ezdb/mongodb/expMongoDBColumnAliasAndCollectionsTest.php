<?php
/**
 * Two things the SQL engines answer and the MongoDB driver did not, both seen in a site package install on MongoDB
 * (the installer's checks reported "159 of 159 declared tables missing" and "257 class or attribute names stored
 * without a language", while the site was fine):
 *
 *  MA-01 - "SELECT column AS name": the column is projected and the row answers to the name; the column itself is
 *          left out unless it is selected under its own name as well
 *  MA-02 - ORDER BY an alias sorts by its column
 *  MA-03 - A schema reader made from a connection (expMongoSchema without a .dba schema) lists the database's
 *          collections as tables, instead of none
 *  MA-04 - SELECT DISTINCT gives each combination of the columns once, and LIMIT counts those
 *  MA-05 - a UNION is no SELECT from its last table: as a subquery of NOT IN it gave no value, so every row matched
 *  MA-06 - a write that failed leaves its message, as the other calls of the driver do
 *
 * No server needed: an in-process collection records the find() options and applies the projection.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb
 */

require_once __DIR__ . '/stubs.php';
foreach ( array( 'lib/ezdbschema/classes/ezdbschemainterface.php', 'lib/ezdbschema/classes/expmongoschema.php' ) as $file )
    require_once dirname( __DIR__, 5 ) . '/' . $file;

/** A collection that keeps the options of the last find() and applies its projection */
class expMongoDBColumnAliasCollection
{
    public static $lastOptions = array();
    public $rows;

    public function __construct( array &$rows )
    {
        $this->rows = &$rows;
    }

    public function find( array $filter = array(), array $options = array() )
    {
        self::$lastOptions = $options;
        $result = array();
        foreach ( $this->rows as $row )
        {
            if ( !empty( $options['projection'] ) )
            {
                $projected = array();
                foreach ( $options['projection'] as $field => $on )
                {
                    if ( $on && array_key_exists( $field, $row ) )
                        $projected[$field] = $row[$field];
                }
                $row = $projected;
            }
            $result[] = new StubMongoDocument( $row );
        }
        return $result;
    }
}

/** A collection the server refuses to write into */
class expMongoDBColumnAliasRefusingClient
{
    public function selectCollection( $dbName, $collName )
    {
        return $this;
    }

    public function __call( $name, $arguments )
    {
        throw new RuntimeException( "$name refused", 121 );
    }
}

class expMongoDBColumnAliasClient
{
    private $collections;

    public function __construct( array &$collections )
    {
        $this->collections = &$collections;
    }

    public function selectCollection( $dbName, $collName )
    {
        if ( !isset( $this->collections[$collName] ) )
            $this->collections[$collName] = array();
        return new expMongoDBColumnAliasCollection( $this->collections[$collName] );
    }

    public function selectDatabase( $dbName )
    {
        return $this;
    }

    public function listCollectionNames()
    {
        return array_merge( array_keys( $this->collections ), array( 'system.views' ) );
    }
}

/** The driver with the recording client (getClient() of the testable driver is typed to its own stub) */
class expMongoDBColumnAliasRecordingDriver extends expMongoDB
{
    public $stubCollections = array();
    public $refuses = false;
    public $fallback = array();
    public $asked = array();
    public $DB;

    public function __construct()
    {
        $this->TransactionCounter = 0;
        $this->IsConnected = true;
        $this->OutputSQL = false;
        $this->DB = 'mongo';
    }

    /** the statements that reach the SQL fallback, which has its own test */
    function sqlFallback( $sql, $params, &$handled )
    {
        $handled = true;
        $this->asked[] = $sql;
        return $this->fallback;
    }

    public function getClient()
    {
        return $this->refuses ? new expMongoDBColumnAliasRefusingClient() : new expMongoDBColumnAliasClient( $this->stubCollections );
    }
}

class expMongoDBColumnAliasAndCollectionsTest extends PHPUnit\Framework\TestCase
{
    /** @var array the driver's schema statics before the test (it reads the .dba files of an installation) */
    private $saved = array();

    protected function setUp(): void
    {
        foreach ( array( 'DeclaredColumns', 'NumericColumns' ) as $name )
        {
            if ( !property_exists( 'expMongoDB', $name ) )
                continue;
            $property = new ReflectionProperty( 'expMongoDB', $name );
            if ( PHP_VERSION_ID < 80100 )
                $property->setAccessible( true );
            $this->saved[$name] = $property->getValue();
            $property->setValue( null, array() );
        }
    }

    protected function tearDown(): void
    {
        foreach ( $this->saved as $name => $value )
        {
            $property = new ReflectionProperty( 'expMongoDB', $name );
            if ( PHP_VERSION_ID < 80100 )
                $property->setAccessible( true );
            $property->setValue( null, $value );
        }
    }

    private function driver()
    {
        $db = new expMongoDBColumnAliasRecordingDriver();
        $db->stubCollections['ezcontentclass'] = array(
            array( 'id' => 2, 'version' => 0, 'identifier' => 'folder', 'serialized_name_list' => 'a:1:{s:6:"eng-US";s:6:"Folder";}' ),
            array( 'id' => 1, 'version' => 0, 'identifier' => 'article', 'serialized_name_list' => 'a:1:{s:6:"eng-US";s:7:"Article";}' ),
        );
        $db->stubCollections['ezcontentclass_attribute'] = array();
        return $db;
    }

    public function testColumnAlias()
    {
        $rows = $this->driver()->arrayQuery( 'SELECT serialized_name_list AS s FROM ezcontentclass WHERE version = 0' );
        $this->assertSame( array( '_id' => 0, 'serialized_name_list' => 1 ), expMongoDBColumnAliasCollection::$lastOptions['projection'] );
        $this->assertCount( 2, $rows );
        $this->assertSame( array( 's' ), array_keys( $rows[0] ) );
        $this->assertSame( 'a:1:{s:6:"eng-US";s:6:"Folder";}', $rows[0]['s'] );

        $rows = $this->driver()->arrayQuery( 'SELECT identifier, identifier AS i, ezcontentclass.id AS class_id FROM ezcontentclass' );
        $this->assertSame( array( 'identifier' => 'folder', 'i' => 'folder', 'class_id' => 2 ), $rows[0] );
    }

    public function testOrderByAlias()
    {
        $this->driver()->arrayQuery( 'SELECT identifier AS name FROM ezcontentclass ORDER BY name DESC' );
        $this->assertSame( array( 'identifier' => -1 ), expMongoDBColumnAliasCollection::$lastOptions['sort'] );
    }

    public function testSchemaReaderListsCollections()
    {
        $schema = new expMongoSchema( array( 'instance' => $this->driver() ) );
        $tables = $schema->schema( array( 'format' => 'local' ) );
        $this->assertSame( array( 'ezcontentclass', 'ezcontentclass_attribute' ), array_keys( $tables ) );
        $this->assertSame( array(), $tables['ezcontentclass']['fields'] );

        $given = new expMongoSchema( array( 'instance' => $this->driver(), 'schema' => array( 'eztags' => array( 'fields' => array() ) ) ) );
        $this->assertSame( array( 'eztags' ), array_keys( $given->schema() ), 'a reader given a .dba schema returns that schema' );
    }

    public function testDistinct()
    {
        $db = $this->driver();
        $db->stubCollections['ezcontentobject_attribute'] = array();
        foreach ( array( array( 1, 'eng-US' ), array( 2, 'eng-US' ), array( 1, 'ger-DE' ), array( 2, 'ger-DE' ), array( 1, 'eng-US' ) ) as $row )
            $db->stubCollections['ezcontentobject_attribute'][] = array( 'id' => $row[0], 'version' => 1, 'language_code' => $row[1] );
        $codes = function ( $sql, $params = array() ) use ( $db ) { return array_column( $db->arrayQuery( $sql, $params ), 'language_code' ); };
        $this->assertSame( array( 'eng-US', 'ger-DE' ), $codes( 'SELECT DISTINCT language_code FROM ezcontentobject_attribute WHERE version = 1' ) );
        $this->assertCount( 4, $codes( 'SELECT DISTINCT id, language_code FROM ezcontentobject_attribute' ) );
        $this->assertCount( 5, $codes( 'SELECT id, language_code FROM ezcontentobject_attribute' ) );
        $this->assertSame( array( 'ger-DE' ), $codes( 'SELECT DISTINCT language_code FROM ezcontentobject_attribute LIMIT 1, 1' ) );
        $this->assertSame( array( 'ger-DE' ), $codes( 'SELECT DISTINCT language_code FROM ezcontentobject_attribute', array( 'limit' => 5, 'offset' => 1 ) ) );
        $this->assertArrayNotHasKey( 'limit', expMongoDBColumnAliasCollection::$lastOptions );
    }

    public function testAUnionIsNotTheLastTable()
    {
        $db = $this->driver();
        $db->fallback = array( array( 'id' => 7 ) );
        $union = 'SELECT id FROM ezcontentclass UNION SELECT id FROM ezcontentclass_attribute';
        $this->assertSame( array( array( 'id' => 7 ) ), $db->arrayQuery( $union ) );
        $this->assertSame( array( $union ), $db->asked );
    }

    public function testAFailedWriteLeavesItsMessage()
    {
        $db = $this->driver();
        $db->refuses = true;
        foreach ( array( 'updateOne' => function () use ( $db ) { return $db->upsert( 'exp_urlalias', array( 'parent' => 1 ), array( 'text' => 'a' ) ); },
                         'insertOne' => function () use ( $db ) { return $db->insert( 'exp_urlalias', array( 'id' => 1, 'text' => 'a' ) ); } ) as $call => $do )
        {
            $db->setError();
            $this->assertFalse( $do() );
            $this->assertSame( array( "$call refused", 121 ), array( $db->ErrorMessage, $db->ErrorNumber ) );
        }
    }
}
