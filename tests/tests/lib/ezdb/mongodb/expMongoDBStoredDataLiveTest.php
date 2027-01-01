<?php
/**
 * What the MongoDB driver and its installer store, against a real server:
 *
 *  SD-L1 the keyword and preference counters of an imported database start after the highest id in use, and a
 *        counter is never lowered
 *  SD-L2 the installer stores a text that looks like a number ("2024", "007", "1.50") as text, a number as a number
 *  SD-L3 a text that looks like a number is found by SQL and by a native filter, also where an earlier installer
 *        stored it as a number
 *  SD-L4 bin/mongodb/create_indexes.js: the address of a second language shares the id of the first; the script
 *        corrects the unique index of an earlier run, runs on an installed database, and can run again
 *  SD-L5 the upgrade step 6.0.15-mongodb-corrections: the index, the counters and the texts of an existing site
 *  SD-L6 an INSERT without an id gets one also where the collection has no index named PRIMARY
 *  SD-L7 DELETE FROM a table without a WHERE empties it (the cleanup() of the kernel's classes)
 *  SD-L8 a unique index on a column that may be NULL allows several rows without a value and refuses the same value
 *        twice: the installer, CREATE TABLE, create_indexes.js and the upgrade step; a search still uses it
 *  SD-L9 on a database shared with a system that links keywords to single versions, a version keeps its own keywords
 *  SD-L10 the values of fields Exponential does not know in a content type's attribute are read and written back
 *  SD-L11 a stored object has no unsaved change: sync() writes it no second time; a refused write leaves it unsaved
 *
 * Needs a MongoDB server: EXP_TEST_MONGO_URI (a mongodb:// connection string). SD-L4 also needs the MongoDB shell:
 * EXP_TEST_MONGOSH, the command that starts it ("mongosh", "docker exec <container> mongosh"). Everything is written
 * to a database of its own, exp_test_sd_<pid>, which is dropped afterwards.
 *
 * Run: php vendor/bin/phpunit --testsuite mongodb-live
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb-live
 */

/** What eZKeyword::store() asks of a content object attribute */
class expMongoDBStoredDataAttribute
{
    private $id;
    private $version;

    public function __construct( $id, $version = 2 )
    {
        $this->id = $id;
        $this->version = $version;
    }

    public function attribute( $name )
    {
        return $name === 'object' ? $this : ( $name === 'id' ? $this->id : ( $name === 'version' ? $this->version : 2 ) );
    }
}

/** A row whose key the caller must give */
class expMongoDBStoredDataRow extends eZPersistentObject
{
    public $Code;
    public $Note;

    public static function definition()
    {
        return array( 'fields' => array( 'code' => array( 'name' => 'Code', 'datatype' => 'string', 'default' => null, 'required' => true ),
                                         'note' => array( 'name' => 'Note', 'datatype' => 'string', 'default' => '', 'required' => false ) ),
                      'keys' => array( 'code' ), 'class_name' => 'expMongoDBStoredDataRow', 'name' => 'exp_test_without_key' );
    }
}

#[\PHPUnit\Framework\Attributes\Group('mongodb-live')]
class expMongoDBStoredDataLiveTest extends PHPUnit\Framework\TestCase
{
    /** @var expMongoDB|null */
    private $db = null;

    /** @var array|null */
    private $savedGlobal = null;

    /** @var bool */
    private $replacedGlobal = false;

    protected function setUp(): void
    {
        $uri = trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) );
        if ( !extension_loaded( 'mongodb' ) || $uri === '' )
            $this->markTestSkipped( 'needs the PHP extension mongodb and EXP_TEST_MONGO_URI (a mongodb:// connection string)' );
        $parts = parse_url( $uri );
        $this->savedGlobal = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        $this->replacedGlobal = true;
        $this->db = new expMongoDB( array( 'server' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017,
                                           'user' => isset( $parts['user'] ) ? rawurldecode( $parts['user'] ) : '',
                                           'password' => isset( $parts['pass'] ) ? rawurldecode( $parts['pass'] ) : '',
                                           'database' => 'exp_test_sd_' . getmypid(),
                                           'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                           'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                           'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                           'use_persistent_connection' => false, 'show_errors' => false ) );
        if ( !$this->db->IsConnected )
            $this->markTestSkipped( 'Cannot connect to MongoDB' );
        $this->db->getClient()->dropDatabase( $this->db->DB );
        eZDB::setInstance( $this->db );
    }

    protected function tearDown(): void
    {
        if ( $this->db && $this->db->IsConnected && strpos( $this->db->DB, 'exp_test_sd_' ) === 0 )
        {
            $this->db->fallbackInvalidate();
            $this->db->getClient()->dropDatabase( $this->db->DB );
        }
        if ( $this->replacedGlobal )
        {
            if ( $this->savedGlobal === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                $GLOBALS['eZDBGlobalInstance'] = $this->savedGlobal[0];
        }
    }

    private function collection( $name )
    {
        return $this->db->getClient()->selectCollection( $this->db->DB, $name );
    }

    /** @return array the first document of the filter as an array */
    private function document( $collection, array $filter )
    {
        $document = $this->collection( $collection )->findOne( $filter );
        $this->assertNotNull( $document, "$collection has no document " . json_encode( $filter ) );
        return $document->getArrayCopy();
    }

    private function counter( $name )
    {
        $document = $this->collection( 'ezsequence' )->findOne( array( '_id' => $name ) );
        return $document === null ? null : (int)$document['seq'];
    }

    /** Installs the named kernel tables with rows, as the setup does */
    private function install( array $tables, array $data )
    {
        $schema = array_intersect_key( eZDbSchema::readArray( 'share/db_schema.dba' ), array_flip( $tables ) );
        $this->assertCount( count( $tables ), $schema );
        $handler = new expMongoSchema( array( 'instance' => $this->db, 'schema' => $schema, 'data' => $data ) );
        $this->assertTrue( $handler->insertSchema( array( 'schema' => true, 'data' => (bool)$data ) ) );
    }

    /** SD-L7 */
    public function testADeleteWithoutAWhereEmptiesTheTable()
    {
        $this->collection( 'ezsearch_word' )->insertMany( array( array( 'id' => 1, 'word' => 'one' ), array( 'id' => 2, 'word' => 'two' ) ) );
        $this->assertTrue( $this->db->query( 'DELETE FROM ezsearch_word' ) );
        $this->assertSame( 0, $this->collection( 'ezsearch_word' )->countDocuments() );
        // a WHERE that cannot be read still deletes nothing
        $this->collection( 'ezsearch_word' )->insertOne( array( 'id' => 1, 'word' => 'one' ) );
        $this->assertFalse( $this->db->query( 'DELETE FROM ezsearch_word WHERE' ) );
        $this->assertSame( 1, $this->collection( 'ezsearch_word' )->countDocuments() );
    }

    /** SD-L11 */
    public function testAStoredObjectIsNotWrittenAgain()
    {
        $section = new eZSection( array( 'name' => 'First', 'navigation_part_identifier' => 'ezcontentnavigationpart' ) );
        $section->setAttribute( 'name', 'Second' );
        $this->assertTrue( $section->hasDirtyData() );
        $section->store();
        $this->assertFalse( $section->hasDirtyData(), 'after the insert' );
        $id = (int)$section->attribute( 'id' );
        $this->assertGreaterThan( 0, $id );

        // what somebody else writes now stays: there is nothing to sync
        $this->collection( 'ezsection' )->updateOne( array( 'id' => $id ), array( '$set' => array( 'name' => 'Third' ) ) );
        $section->sync();
        $this->assertSame( 'Third', $this->document( 'ezsection', array( 'id' => $id ) )['name'] );

        $section->setAttribute( 'name', 'Fourth' );
        $this->assertTrue( $section->hasDirtyData(), 'changed' );
        $section->sync();
        $this->assertSame( 'Fourth', $this->document( 'ezsection', array( 'id' => $id ) )['name'] );
        $this->assertFalse( $section->hasDirtyData(), 'after the update' );
    }

    /** SD-L11 */
    public function testARefusedWriteLeavesTheObjectUnsaved()
    {
        $link = new expMongoDBStoredDataRow( array() );
        $link->setAttribute( 'note', 'x' );
        $link->store();
        $this->assertTrue( $link->hasDirtyData() );
        $this->assertSame( 0, $this->collection( 'exp_test_without_key' )->countDocuments() );
    }

    /** SD-L1 */
    public function testANewKeywordOfAnImportedDatabaseGetsAnIdNotInUse()
    {
        $this->collection( 'ezkeyword' )->insertMany( array( array( 'id' => 1, 'keyword' => 'one', 'class_id' => 2 ),
                                                             array( 'id' => 500, 'keyword' => 'imported', 'class_id' => 2 ) ) );
        $this->collection( 'ezkeyword_attribute_link' )->insertMany( array( array( 'id' => 1, 'keyword_id' => 1, 'objectattribute_id' => 10 ),
                                                                            array( 'id' => 2, 'keyword_id' => 500, 'objectattribute_id' => 10 ) ) );
        $keyword = new eZKeyword();
        $keyword->setKeywordArray( array( 'new' ) );
        $keyword->store( new expMongoDBStoredDataAttribute( 11 ) );
        $this->assertSame( 501, $this->document( 'ezkeyword', array( 'keyword' => 'new' ) )['id'] );
        $this->assertSame( 'one', $this->document( 'ezkeyword', array( 'id' => 1 ) )['keyword'] );
    }

    /** SD-L9 */
    public function testAVersionKeepsItsOwnKeywords()
    {
        $this->collection( 'ezkeyword' )->insertMany( array( array( 'id' => 1, 'keyword' => 'alpha', 'class_id' => 2 ), array( 'id' => 2, 'keyword' => 'beta', 'class_id' => 2 ) ) );
        $this->collection( 'ezkeyword_attribute_link' )->insertMany( array( array( 'id' => 1, 'keyword_id' => 1, 'objectattribute_id' => 10, 'version' => 1 ),
                                                                            array( 'id' => 2, 'keyword_id' => 2, 'objectattribute_id' => 10, 'version' => 1 ) ) );
        $second = new expMongoDBStoredDataAttribute( 10, 2 );
        eZKeyword::copyToVersion( $second, new expMongoDBStoredDataAttribute( 10, 1 ) );
        $this->assertSame( array( 'alpha', 'beta' ), $this->keywords( 10, 2 ), 'a new version' );

        $this->storeKeywords( $second, array( 'beta', 'gamma' ) );
        $this->assertSame( array( 'beta', 'gamma' ), $this->keywords( 10, 2 ), 'changed' );
        $this->assertSame( array( 'alpha', 'beta' ), $this->keywords( 10, 1 ), 'the version before' );

        $this->storeKeywords( $second, array() );
        $this->assertSame( array(), $this->keywords( 10, 2 ), 'emptied' );
        $this->assertSame( array( 'alpha', 'beta' ), $this->keywords( 10, 1 ), 'the version before' );

        eZKeyword::copyToVersion( new expMongoDBStoredDataAttribute( 10, 3 ), new expMongoDBStoredDataAttribute( 10, 1 ) );
        eZKeyword::removeVersion( 10, 3 );
        $this->assertSame( array(), $this->keywords( 10, 3 ), 'discarded' );
        $this->assertSame( array( 'alpha', 'beta' ), $this->keywords( 10, 1 ), 'the version before' );

        $this->storeKeywords( new expMongoDBStoredDataAttribute( 12, 4 ), array( 'delta' ) );
        $this->assertSame( array( 'delta' ), $this->keywords( 12, 4 ), 'the first keywords of a field' );
        $this->assertSame( array(), $this->keywords( 12, 1 ), 'the version before' );
    }

    /** SD-L9 */
    public function testLinksForAllVersionsBecomeThoseOfTheOtherVersions()
    {
        $this->collection( 'ezcontentobject_attribute' )->insertMany( array( array( 'id' => 10, 'version' => 1 ), array( 'id' => 10, 'version' => 2 ), array( 'id' => 10, 'version' => 3 ) ) );
        $this->collection( 'ezkeyword' )->insertOne( array( 'id' => 1, 'keyword' => 'alpha', 'class_id' => 2 ) );
        $this->collection( 'ezkeyword_attribute_link' )->insertMany( array( array( 'id' => 1, 'keyword_id' => 1, 'objectattribute_id' => 10, 'version' => 0 ),
                                                                            array( 'id' => 2, 'keyword_id' => 1, 'objectattribute_id' => 10, 'version' => 1 ) ) );
        $this->storeKeywords( new expMongoDBStoredDataAttribute( 10, 3 ), array() );
        $this->assertSame( array(), $this->keywords( 10, 3 ) );
        $this->assertSame( array( 'alpha' ), $this->keywords( 10, 2 ) );
        $this->assertSame( array( 'alpha' ), $this->keywords( 10, 1 ) );
        $this->assertSame( 0, $this->collection( 'ezkeyword_attribute_link' )->countDocuments( array( 'version' => 0 ) ) );
    }

    /** SD-L10 */
    public function testFieldsExponentialDoesNotKnowAreReadAndWrittenBack()
    {
        $this->collection( 'ezcontentclass_attribute' )->insertMany( array(
            array( 'id' => 7, 'version' => 0, 'contentclass_id' => 5, 'identifier' => 'picture', 'is_thumbnail' => 1 ),
            array( 'id' => 7, 'version' => 1, 'contentclass_id' => 5, 'identifier' => 'picture' ),
            array( 'id' => 8, 'version' => 0, 'contentclass_id' => 6, 'identifier' => 'other', 'is_thumbnail' => 1 ) ) );
        $fetch = new ReflectionMethod( 'eZPersistentObject', 'fetchUndefinedColumns' );
        $store = new ReflectionMethod( 'eZPersistentObject', 'storeUndefinedColumns' );
        $definition = eZContentClassAttribute::definition();
        $found = $fetch->invoke( null, $definition, array( 'contentclass_id' => 5, 'version' => array( array( 0, 1 ) ) ) );
        $this->assertCount( 1, $found );
        $this->assertSame( array( 'is_thumbnail' => 1 ), $found[0]['unknown'] );

        $store->invoke( null, $definition, array( 'id' => 7, 'version' => 1 ), $found[0]['unknown'] );
        $row = $this->document( 'ezcontentclass_attribute', array( 'id' => 7, 'version' => 1 ) );
        $this->assertSame( array( 1, 'picture' ), array( $row['is_thumbnail'], $row['identifier'] ) );
        $this->assertSame( 3, $this->collection( 'ezcontentclass_attribute' )->countDocuments() );
    }

    private function storeKeywords( $attribute, array $keywords )
    {
        $keyword = new eZKeyword();
        $keyword->setKeywordArray( $keywords );
        $keyword->store( $attribute );
    }

    /** @return array what Exponential shows in this version */
    private function keywords( $attributeID, $version )
    {
        $keyword = new eZKeyword();
        $attribute = new expMongoDBStoredDataAttribute( $attributeID, $version );
        $keyword->fetch( $attribute );
        $words = array_values( (array)$keyword->attribute( 'keywords' ) );
        sort( $words );
        return $words;
    }

    /** SD-L1 */
    public function testANewPreferenceOfAnImportedDatabaseGetsAnIdNotInUse()
    {
        $this->collection( 'ezuser' )->insertOne( array( 'contentobject_id' => 14, 'login' => 'admin', 'email' => 'admin@example.invalid', 'password_hash' => '', 'password_hash_type' => 2 ) );
        $this->collection( 'ezpreferences' )->insertOne( array( 'id' => 70, 'user_id' => 10, 'name' => 'imported', 'value' => '1' ) );
        eZPreferences::setValue( 'exp_test_sd', 'x', 14 );
        $this->assertSame( 71, $this->document( 'ezpreferences', array( 'name' => 'exp_test_sd' ) )['id'] );
    }

    /** SD-L1: the SQL path and the native path of one table share one counter; data loaded later raises it */
    public function testOneCounterPerTableThatIsRaisedAndNeverLowered()
    {
        $this->install( array( 'ezpreferences' ), array() );
        $this->assertSame( 1, $this->db->nextAtomicID( 'ezpreferences', 'ezpreferences', 'id' ) );
        $this->assertTrue( $this->db->query( "INSERT INTO ezpreferences ( user_id, name, value ) VALUES ( 14, 'a', 'b' )" ) );
        $this->assertSame( 2, $this->document( 'ezpreferences', array( 'name' => 'a' ) )['id'] );
        $fields = array( 'id', 'user_id', 'name', 'value' );
        $this->install( array( 'ezpreferences' ), array( 'ezpreferences' => array( 'fields' => $fields, 'rows' => array( array( '40', '14', 'c', 'd' ) ) ) ) );
        $this->assertSame( 41, $this->db->nextAtomicID( 'ezpreferences', 'ezpreferences', 'id' ) );
        $this->install( array( 'ezpreferences' ), array( 'ezpreferences' => array( 'fields' => $fields, 'rows' => array( array( '7', '14', 'e', 'f' ) ) ) ) );
        $this->assertSame( 42, $this->db->nextAtomicID( 'ezpreferences', 'ezpreferences', 'id' ) );
    }

    /** SD-L2, SD-L3 */
    public function testTheInstallerKeepsTextsThatLookLikeNumbers()
    {
        $this->install( array( 'ezcontentobject', 'ezuser' ), array(
            'ezcontentobject' => array( 'fields' => array( 'id', 'name', 'remote_id', 'section_id', 'status' ),
                                        'rows' => array( array( '5', '2024', '007', '1', '1' ), array( '6', '1.50', 'a5', '1', '1' ), array( '7', '-3', '7', '1', '1' ) ) ),
            'ezuser' => array( 'fields' => array( 'contentobject_id', 'login', 'email' ), 'rows' => array( array( '5', '12345', 'five@example.invalid' ) ) ) ) );
        $row = $this->document( 'ezcontentobject', array( 'id' => 5 ) );
        $this->assertSame( array( '2024', '007', 1 ), array( $row['name'], $row['remote_id'], $row['section_id'] ) );
        $this->assertSame( '1.50', $this->document( 'ezcontentobject', array( 'id' => 6 ) )['name'] );
        $this->assertSame( '-3', $this->document( 'ezcontentobject', array( 'id' => 7 ) )['name'] );
        $user = eZUser::fetchByName( '12345', false );
        $this->assertIsArray( $user );
        $this->assertSame( 5, (int)$user['contentobject_id'] );
        foreach ( array( "remote_id = '007'", "remote_id = '007' AND status = '1'", "name = '2024'", "name IN ( '2024', 'x' )", "name != '1.50' AND id < 7" ) as $where )
        {
            $rows = $this->db->arrayQuery( 'SELECT id FROM ezcontentobject WHERE ' . $where );
            $this->assertSame( array( 5 ), array_map( 'intval', array_column( (array)$rows, 'id' ) ), $where );
        }
    }

    /** SD-L3: a site installed before the correction holds numbers until its upgrade */
    public function testANumberInATextColumnIsStillFoundBySql()
    {
        $this->collection( 'ezcontentobject' )->insertMany( array( array( 'id' => 5, 'name' => 2024 ), array( 'id' => 6, 'name' => '2024' ), array( 'id' => 7, 'name' => 'x' ) ) );
        foreach ( array( "name = '2024'", "name IN ( '2024' )", 'name = 2024' ) as $where )
            $this->assertCount( 2, $this->db->arrayQuery( 'SELECT id FROM ezcontentobject WHERE ' . $where ), $where );
        $this->assertCount( 1, $this->db->arrayQuery( "SELECT id FROM ezcontentobject WHERE name != '2024'" ) );
        $this->assertCount( 1, $this->db->arrayQuery( "SELECT id FROM ezcontentobject WHERE name NOT IN ( '2024' )" ) );
        $this->assertTrue( $this->db->query( 'UPDATE ezcontentobject SET name = 2025 WHERE id = 7' ) );
        $this->assertSame( '2025', $this->document( 'ezcontentobject', array( 'id' => 7 ) )['name'] );
    }

    /** @return array key as JSON => unique */
    private function indexes( $collection )
    {
        $indexes = array();
        foreach ( $this->collection( $collection )->listIndexes() as $index )
            $indexes[json_encode( $index->getKey() )] = $index->isUnique();
        return $indexes;
    }

    private function runIndexScript()
    {
        $shell = trim( (string)getenv( 'EXP_TEST_MONGOSH' ) );
        if ( $shell === '' )
            $this->markTestSkipped( 'EXP_TEST_MONGOSH is not set (the command that starts the MongoDB shell)' );
        $uri = 'mongodb://' . $this->db->Server . ':' . ( $this->db->Port ? $this->db->Port : 27017 ) . '/' . $this->db->DB;
        exec( $shell . ' ' . escapeshellarg( $uri ) . ' --quiet --eval ' . escapeshellarg( file_get_contents( 'bin/mongodb/create_indexes.js' ) ) . ' 2>&1', $output, $status );
        $this->assertSame( 0, $status, implode( "\n", $output ) );
        return implode( "\n", $output );
    }

    /** One address in two languages: two rows with one id */
    private function storeAddressInTwoLanguages()
    {
        $first = $this->db->insert( 'ezurlalias_ml', array( 'id' => 90, 'parent' => 0, 'text' => 'news', 'text_md5' => md5( 'news' ), 'lang_mask' => 2, 'link' => 90 ) );
        $second = $this->db->insert( 'ezurlalias_ml', array( 'id' => 90, 'parent' => 0, 'text' => 'nachrichten', 'text_md5' => md5( 'nachrichten' ), 'lang_mask' => 4, 'link' => 90 ) );
        return array( $first, $second );
    }

    /** SD-L4 */
    public function testTheIndexScriptAllowsAnAddressInASecondLanguage()
    {
        // what an earlier version of the script made
        $this->collection( 'ezurlalias_ml' )->createIndex( array( 'id' => 1 ), array( 'unique' => true ) );
        $this->runIndexScript();
        $this->assertSame( array( true, true ), $this->storeAddressInTwoLanguages() );
        $indexes = $this->indexes( 'ezurlalias_ml' );
        $this->assertFalse( $indexes['{"id":1}'] );
        $this->assertTrue( $indexes['{"parent":1,"text_md5":1}'] );
        $this->assertNotContains( 'ezcontentlanguage', $this->db->listCollectionNames() );
        $this->assertArrayHasKey( '{"locale":1}', $this->indexes( 'ezcontent_language' ) );
        // the same address twice is still refused
        $this->assertFalse( $this->db->insert( 'ezurlalias_ml', array( 'id' => 91, 'parent' => 0, 'text' => 'news', 'text_md5' => md5( 'news' ) ) ) );
    }

    /** SD-L4: the installer has made the indexes of the schema, under other names than MongoDB's own */
    public function testTheIndexScriptRunsOnAnInstalledDatabaseAndAgain()
    {
        $this->install( array( 'ezcontentobject', 'ezurlalias_ml', 'ezcontent_language', 'ezsearch_word' ), array() );
        $before = $this->indexes( 'ezurlalias_ml' );
        $this->runIndexScript();
        $this->assertSame( array(), array_diff_assoc( $before, $this->indexes( 'ezurlalias_ml' ) ) );
        // indexes of collections the installer did not make here: the script went through to its end
        $this->assertArrayHasKey( '{"node_id":1}', $this->indexes( 'ezcontentobject_tree' ) );
        $after = $this->indexes( 'ezcontentobject_tree' );
        $this->runIndexScript();
        $this->assertSame( $after, $this->indexes( 'ezcontentobject_tree' ) );
        $this->assertSame( array( true, true ), $this->storeAddressInTwoLanguages() );
    }

    /** SD-L5 */
    public function testTheUpgradeStepCorrectsAnExistingSite()
    {
        $this->collection( 'ezurlalias_ml' )->createIndex( array( 'id' => 1 ), array( 'unique' => true ) );
        $this->collection( 'ezurlalias_ml' )->insertOne( array( 'id' => 90, 'parent' => 0, 'text' => 2024, 'text_md5' => md5( '2024' ), 'link' => 90 ) );
        $this->collection( 'ezkeyword' )->insertOne( array( 'id' => 500, 'keyword' => 2024, 'class_id' => 2 ) );
        $this->collection( 'ezsequence' )->insertMany( array( array( '_id' => 'ezkeyword', 'seq' => 3 ), array( '_id' => 'ezurlalias_ml', 'seq' => 200 ) ) );
        $this->collection( 'ezcollab_notification_rule' )->insertOne( array( 'id' => 1, 'user_id' => 14, 'collab_identifier' => 'x' ) );
        $this->collection( 'ezcontentobject' )->createIndex( array( 'remote_id' => 1 ), array( 'unique' => true, 'name' => 'ezcontentobject_remote_id' ) );
        $context = new expUpgradeContext( $this->db, true );
        $step = new expUpgradeStepMongoDBCorrections();
        $this->assertSame( expUpgradeStep::MISSING, $step->detect( $context )['effect'] );
        $this->assertCount( 5, $step->plan( $context ), implode( "\n", $step->plan( $context ) ) );
        // the dry run changed nothing
        $this->assertSame( 3, $this->counter( 'ezkeyword' ) );
        $this->assertCount( 5, $step->apply( $context ) );
        $this->assertSame( array( 500, 200 ), array( $this->counter( 'ezkeyword' ), $this->counter( 'ezurlalias_ml' ) ) );
        $this->assertSame( '2024', $this->document( 'ezkeyword', array( 'id' => 500 ) )['keyword'] );
        $this->assertSame( '2024', $this->document( 'ezurlalias_ml', array( 'id' => 90 ) )['text'] );
        // read as a number by its class: left as it is
        $this->assertSame( 14, $this->document( 'ezcollab_notification_rule', array( 'id' => 1 ) )['user_id'] );
        $this->assertFalse( $this->indexes( 'ezurlalias_ml' )['{"id":1}'] );
        $this->assertSame( expUpgradeStep::PRESENT, $step->detect( $context )['effect'] );
        $this->assertRemoteIdIndex();
    }

    /** Rows without a remote id are stored, the same remote id twice is refused, and the search uses the index */
    private function assertRemoteIdIndex()
    {
        $objects = $this->collection( 'ezcontentobject' );
        $objects->insertMany( array( array( 'id' => 9001 ), array( 'id' => 9002 ), array( 'id' => 9003, 'remote_id' => null ),
                                     array( 'id' => 9004, 'remote_id' => null ), array( 'id' => 9005, 'remote_id' => 'abc' ) ) );
        try
        {
            $objects->insertOne( array( 'id' => 9006, 'remote_id' => 'abc' ) );
            $this->fail( 'the same remote id was stored twice' );
        }
        catch ( MongoDB\Driver\Exception\BulkWriteException $e )
        {
            $this->assertStringContainsString( 'ezcontentobject_remote_id', $e->getMessage() );
        }
        $plan = json_encode( $this->db->getClient()->selectDatabase( $this->db->DB )->command( array(
            'explain' => array( 'find' => 'ezcontentobject', 'filter' => array( 'remote_id' => 'abc' ) ) ) )->toArray() );
        $this->assertStringContainsString( 'IXSCAN', $plan );
        $this->assertSame( array( '9005' ), array_map( 'strval', array_column( $this->db->arrayQuery( "SELECT id FROM ezcontentobject WHERE remote_id = 'abc'" ), 'id' ) ) );
    }

    /** SD-L8 */
    public function testTheInstallerAllowsSeveralObjectsWithoutARemoteId()
    {
        $this->install( array( 'ezcontentobject' ), array() );
        $this->assertRemoteIdIndex();
    }

    /** SD-L8 */
    public function testTheIndexScriptReplacesThePlainIndexOfTheRemoteId()
    {
        $this->collection( 'ezcontentobject' )->createIndex( array( 'remote_id' => 1 ), array( 'unique' => true, 'name' => 'ezcontentobject_remote_id' ) );
        $this->assertStringContainsString( 'Dropped the unique index ezcontentobject_remote_id', $this->runIndexScript() );
        $this->assertStringNotContainsString( 'Dropped', $this->runIndexScript() );
        $this->assertRemoteIdIndex();
    }

    /** SD-L8: an existing plain index of the same name is no error of CREATE TABLE IF NOT EXISTS */
    public function testCreateTableAllowsSeveralRowsWithoutAValue()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS exp_sd_part ( id int(11) NOT NULL auto_increment, code varchar(20) DEFAULT NULL, rank int(11), PRIMARY KEY ( id ), UNIQUE KEY code ( code ), UNIQUE KEY rank ( rank ) )';
        $this->assertTrue( $this->db->query( $sql ) );
        $this->assertTrue( $this->db->query( $sql ) );
        $this->assertTrue( $this->db->insert( 'exp_sd_part', array( 'id' => 1 ) ) );
        $this->assertTrue( $this->db->insert( 'exp_sd_part', array( 'id' => 2 ) ) );
        $this->assertTrue( $this->db->insert( 'exp_sd_part', array( 'id' => 3, 'code' => 'a', 'rank' => -5 ) ) );
        $this->assertFalse( $this->db->insert( 'exp_sd_part', array( 'id' => 4, 'code' => 'b', 'rank' => -5 ) ) );
        $this->collection( 'exp_sd_old' )->createIndex( array( 'code' => 1 ), array( 'unique' => true, 'name' => 'code' ) );
        $this->assertTrue( $this->db->query( 'CREATE TABLE IF NOT EXISTS exp_sd_old ( id int(11) NOT NULL, code varchar(20) DEFAULT NULL, UNIQUE KEY code ( code ) )' ) );
    }

    /** SD-L6 */
    public function testAnInsertWithoutAnIdGetsOneInAnImportedCollection()
    {
        $this->collection( 'ezcontentobject' )->insertOne( array( 'id' => 30, 'name' => 'imported' ) );
        $this->assertTrue( $this->db->query( "INSERT INTO ezcontentobject ( name ) VALUES ( 'new' )" ) );
        $this->assertSame( 31, $this->document( 'ezcontentobject', array( 'name' => 'new' ) )['id'] );
        $this->assertSame( 31, (int)$this->db->lastSerialID( 'ezcontentobject', 'id' ) );
    }
}
