<?php
/**
 * The SQL translation of the MongoDB adapter (expMongoDB) against a real server, for the statements the newsletter
 * (cjw_newsletter) and the kernel's e-mail preferences write the same way on every engine:
 *
 *  QT-L1 a condition on a column qualified by the queried table ("cjwnl_subscription.newsletter_user_id = 5") or by
 *        its alias matches as the bare column does, in SELECT, COUNT, UPDATE and DELETE
 *  QT-L2 a qualifier of a joined table keeps working (the join is answered as before)
 *  QT-L3 a table the schema declares exists on MongoDB before its collection was first written
 *        (tableExistsInSchema(), expMailPreferencesService::tableExists()); an unknown one does not
 *  QT-L4 "x IN ( SELECT a.id FROM t1 a, t2 b WHERE a.k = b.k AND ( ... OR ... ) )": the sub-select joins two
 *        tables and holds brackets of its own (the newsletter's edition filter); IN and NOT IN, in a single-table
 *        statement and in a node fetch's join
 *  QT-L5 a correlated EXISTS and NOT EXISTS
 *  QT-L6 QT-L4 and QT-L5 with the SQL fallback turned off: the adapter answers them itself
 *  QT-L7 the places of the content languages (expContentLanguagePlaces): the rows of every language column by value,
 *        and a new language on the lowest place nothing uses; the unique index decides between two at the same time
 *
 * Needs a MongoDB server: EXP_TEST_MONGO_URI (a mongodb:// connection string); skipped without it. Everything is
 * written to a database of its own, exp_test_qt_<pid>, which is dropped afterwards.
 *
 * Run: php vendor/bin/phpunit --testsuite mongodb-live
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb-live
 */

#[\PHPUnit\Framework\Attributes\Group('mongodb-live')]
class expMongoDBQueryTranslationLiveTest extends PHPUnit\Framework\TestCase
{
    /** @var expMongoDB|null */
    private $db = null;

    /** @var array|null */
    private $savedGlobal = null;

    /** @var bool */
    private $replacedGlobal = false;

    /** @var callable|null */
    private $exceptionHandler = null;

    /** @var array|null the SQL fallback settings before a test turned the fallback off */
    private $savedFallbackSettings = null;

    /** Turns the SQL fallback off for this test (MongoSQLFallback=disabled) */
    private function withoutSqlFallback()
    {
        $property = new ReflectionProperty( 'expMongoDB', 'FallbackSettings' );
        if ( PHP_VERSION_ID < 80100 )
            $property->setAccessible( true );
        $this->savedFallbackSettings = array( $property->getValue() );
        $property->setValue( null, array( false, 200000, 2.0 ) );
        $this->assertFalse( expMongoDB::sqlFallbackAvailable() );
    }

    private static function exceptionHandler()
    {
        $handler = set_exception_handler( null );
        restore_exception_handler();
        return $handler;
    }

    protected function setUp(): void
    {
        $this->exceptionHandler = self::exceptionHandler();
        if ( !extension_loaded( 'mongodb' ) )
            $this->markTestSkipped( 'MongoDB PHP extension not loaded' );
        try
        {
            // the library copied into vendor/ without Composer knowing it, as the adapter itself loads it
            expMongoDB::requireClientLibrary();
        }
        catch ( RuntimeException $e )
        {
        }
        if ( !class_exists( 'MongoDB\\Client' ) )
            $this->markTestSkipped( 'MongoDB library is not installed' );
        $uri = trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) );
        if ( $uri === '' )
            $this->markTestSkipped( 'EXP_TEST_MONGO_URI is not set (a mongodb:// connection string)' );
        $parts = parse_url( $uri );
        if ( !is_array( $parts ) || !isset( $parts['host'] ) )
            $this->markTestSkipped( 'EXP_TEST_MONGO_URI is not a mongodb:// connection string' );
        $this->savedGlobal = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        $this->replacedGlobal = true;
        $this->db = new expMongoDB( array( 'server' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017,
                                           'user' => isset( $parts['user'] ) ? rawurldecode( $parts['user'] ) : '',
                                           'password' => isset( $parts['pass'] ) ? rawurldecode( $parts['pass'] ) : '',
                                           'database' => 'exp_test_qt_' . getmypid(),
                                           'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                           'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                           'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                           'use_persistent_connection' => false, 'show_errors' => false ) );
        if ( !$this->db->IsConnected )
            $this->markTestSkipped( 'Cannot connect to MongoDB' );
        $this->db->getClient()->dropDatabase( $this->db->DB );
        eZDB::setInstance( $this->db );
        expKernelTableSchema::reset();
    }

    protected function tearDown(): void
    {
        if ( $this->db && $this->db->IsConnected && strpos( $this->db->DB, 'exp_test_qt_' ) === 0 )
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
        if ( $this->savedFallbackSettings !== null )
        {
            $property = new ReflectionProperty( 'expMongoDB', 'FallbackSettings' );
            if ( PHP_VERSION_ID < 80100 )
                $property->setAccessible( true );
            $property->setValue( null, $this->savedFallbackSettings[0] );
        }
        expKernelTableSchema::reset();
        for ( $i = 0; $i < 5 && self::exceptionHandler() !== $this->exceptionHandler; $i++ )
            restore_exception_handler();
    }

    /** Subscribers 5 and 6 (6 removed from cjwnl_user), subscriptions 1 to 3 of list 100 */
    private function seedSubscriptions()
    {
        $this->assertTrue( $this->db->query( "INSERT INTO cjwnl_user ( id, email ) VALUES ( 5, 'five@example.invalid' ), ( 7, 'seven@example.invalid' )" ) );
        $this->assertTrue( $this->db->query( "INSERT INTO cjwnl_subscription ( id, list_contentobject_id, newsletter_user_id, status ) VALUES "
                                             . "( 1, 100, 5, 2 ), ( 2, 100, 6, 2 ), ( 3, 100, 7, 1 )" ) );
    }

    /** @return int[] the ids of the rows, sorted */
    private static function ids( $rows, $column = 'id' )
    {
        $ids = array();
        foreach ( (array)$rows as $row )
            $ids[] = (int)$row[$column];
        sort( $ids );
        return $ids;
    }

    /** QT-L1 */
    public function testAConditionQualifiedByTheQueriedTableMatches()
    {
        $this->seedSubscriptions();
        $this->assertSame( array( 1 ), self::ids( $this->db->arrayQuery( 'SELECT id FROM cjwnl_subscription WHERE cjwnl_subscription.newsletter_user_id = 5' ) ) );
        $this->assertSame( array( 1, 3 ), self::ids( $this->db->arrayQuery(
            'SELECT cjwnl_subscription.id FROM cjwnl_subscription WHERE list_contentobject_id = 100 AND cjwnl_subscription.newsletter_user_id IN ( SELECT id FROM cjwnl_user )' ) ) );
        $this->assertSame( array( 1 ), self::ids( $this->db->arrayQuery(
            "SELECT * FROM cjwnl_subscription WHERE list_contentobject_id = '100' AND status = '2' AND cjwnl_subscription.newsletter_user_id IN ( SELECT id FROM cjwnl_user ) ORDER BY cjwnl_subscription.id ASC" ) ) );
        $count = $this->db->arrayQuery( "SELECT COUNT( cjwnl_subscription.id ) AS row_count FROM cjwnl_subscription WHERE list_contentobject_id = '100' AND cjwnl_subscription.newsletter_user_id IN ( SELECT id FROM cjwnl_user )" );
        $this->assertSame( 2, (int)$count[0]['row_count'] );
        // the alias of the queried table, with and without AS
        $this->assertSame( array( 1 ), self::ids( $this->db->arrayQuery( 'SELECT s.id FROM cjwnl_subscription s WHERE s.newsletter_user_id = 5' ) ) );
        $this->assertSame( array( 3 ), self::ids( $this->db->arrayQuery( 'SELECT s.id FROM cjwnl_subscription AS s WHERE s.status = 1 ORDER BY s.id' ) ) );
        // UPDATE and DELETE
        $this->assertTrue( $this->db->query( 'UPDATE cjwnl_subscription SET status = 4 WHERE cjwnl_subscription.id = 2' ) );
        $this->assertSame( array( 2 ), self::ids( $this->db->arrayQuery( 'SELECT id FROM cjwnl_subscription WHERE status = 4' ) ) );
        $this->assertTrue( $this->db->query( 'DELETE FROM cjwnl_subscription WHERE cjwnl_subscription.id = 2' ) );
        $this->assertSame( array( 1, 3 ), self::ids( $this->db->arrayQuery( 'SELECT id FROM cjwnl_subscription' ) ) );
    }

    /** QT-L2 */
    public function testAQualifierOfAJoinedTableKeepsWorking()
    {
        $this->seedSubscriptions();
        $this->assertSame( array( 1, 3 ), self::ids( $this->db->arrayQuery(
            'SELECT s.id FROM cjwnl_subscription s, cjwnl_user u WHERE u.id = s.newsletter_user_id ORDER BY s.id' ) ) );
        $this->assertSame( array( 3 ), self::ids( $this->db->arrayQuery(
            "SELECT cjwnl_subscription.id FROM cjwnl_subscription, cjwnl_user WHERE cjwnl_user.id = cjwnl_subscription.newsletter_user_id AND cjwnl_user.email = 'seven@example.invalid'" ) ) );
        // a qualifier that names neither the table nor its alias is not taken for the table's own column
        $this->assertSame( array(), self::ids( (array)$this->db->arrayQuery( 'SELECT id FROM cjwnl_subscription WHERE other.newsletter_user_id = 5' ) ) );
    }

    /** QT-L3 */
    public function testADeclaredTableExistsBeforeItsCollection()
    {
        $declared = expMongoDB::declaredColumns( 'expmail_preference' );
        if ( !$declared )
            $this->markTestSkipped( 'share/db_schema.dba could not be read here' );
        $this->assertNotContains( 'expmail_preference', $this->db->listCollectionNames() );
        $this->assertTrue( $this->db->tableExistsInSchema( 'expmail_preference' ) );
        $this->assertTrue( expMailPreferencesService::tableExists( 'expmail_preference' ) );
        $this->assertTrue( expMailPreferencesService::tableExists( 'expmail_consent_log' ) );
        $this->assertFalse( $this->db->tableExistsInSchema( 'exp_no_such_table' ) );
        $this->assertFalse( expMailPreferencesService::tableExists( 'exp_no_such_table' ) );
        // a collection the schema does not declare exists once it was written
        $this->assertTrue( $this->db->query( 'INSERT INTO exp_undeclared_qt ( id ) VALUES ( 1 )' ) );
        $this->assertTrue( $this->db->tableExistsInSchema( 'exp_undeclared_qt' ) );
    }

    /** Objects 10 to 13 at versions 1, 2, 1, 1; edition sends of objects 10 (status 1), 11 (old version), 12 (status 3) */
    private function seedEditions()
    {
        $this->assertTrue( $this->db->query( 'INSERT INTO ezcontentobject ( id, current_version ) VALUES ( 10, 1 ), ( 11, 2 ), ( 12, 1 ), ( 13, 1 )' ) );
        $this->assertTrue( $this->db->query( 'INSERT INTO ezcontentobject_tree ( node_id, contentobject_id, main_node_id ) VALUES ( 20, 10, 20 ), ( 21, 11, 21 ), ( 22, 12, 22 ), ( 23, 13, 23 )' ) );
        $this->assertTrue( $this->db->query( 'INSERT INTO cjwnl_edition_send ( id, edition_contentobject_id, edition_contentobject_version, status ) VALUES '
                                             . '( 1, 10, 1, 1 ), ( 2, 11, 1, 1 ), ( 3, 12, 1, 3 )' ) );
    }

    private static function editionSubselect( $statusCondition )
    {
        return "SELECT c.edition_contentobject_id FROM cjwnl_edition_send c, ezcontentobject e
                                 WHERE e.id = c.edition_contentobject_id
                                 AND e.current_version = c.edition_contentobject_version" . $statusCondition;
    }

    /** QT-L4 */
    public function testASubselectThatJoinsTwoTables()
    {
        $this->seedEditions();
        $process = self::editionSubselect( ' AND ( c.status = 0 OR c.status = 1 OR c.status = 2 )' );
        $archive = self::editionSubselect( ' AND c.status = 3' );
        $any = self::editionSubselect( ' ' );

        $this->assertSame( array( 10 ), self::ids( $this->db->arrayQuery( $process ), 'edition_contentobject_id' ) );
        $this->assertSame( array( 20 ), self::ids( $this->db->arrayQuery(
            'SELECT node_id FROM ezcontentobject_tree WHERE ezcontentobject_tree.contentobject_id IN (' . $process . ' )' ), 'node_id' ) );
        $this->assertSame( array( 22 ), self::ids( $this->db->arrayQuery(
            'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id IN (' . $archive . ' )' ), 'node_id' ) );
        $this->assertSame( array( 21, 23 ), self::ids( $this->db->arrayQuery(
            'SELECT node_id FROM ezcontentobject_tree WHERE ezcontentobject_tree.contentobject_id NOT IN (' . $any . ' )' ), 'node_id' ) );

        // as a node fetch builds it from the extended attribute filter: the tree joined to the object
        $this->assertSame( array( 20 ), self::ids( $this->db->arrayQuery(
            'SELECT DISTINCT ezcontentobject_tree.node_id FROM ezcontentobject_tree INNER JOIN ezcontentobject ON ( ezcontentobject_tree.contentobject_id = ezcontentobject.id ) '
            . 'WHERE ezcontentobject_tree.contentobject_id IN (' . $process . ' ) AND 1 = 1' ), 'node_id' ) );
        $this->assertSame( array( 21, 23 ), self::ids( $this->db->arrayQuery(
            'SELECT DISTINCT ezcontentobject_tree.node_id FROM ezcontentobject_tree INNER JOIN ezcontentobject ON ( ezcontentobject_tree.contentobject_id = ezcontentobject.id ) '
            . 'WHERE ezcontentobject_tree.contentobject_id NOT IN (' . $any . ' ) AND 1 = 1' ), 'node_id' ) );
    }

    /** QT-L5 */
    public function testACorrelatedExists()
    {
        $this->seedSubscriptions();
        $this->assertSame( array( 1, 3 ), self::ids( $this->db->arrayQuery(
            'SELECT id FROM cjwnl_subscription WHERE EXISTS ( SELECT 1 FROM cjwnl_user WHERE cjwnl_user.id = cjwnl_subscription.newsletter_user_id )' ) ) );
        $this->assertSame( array( 2 ), self::ids( $this->db->arrayQuery(
            'SELECT s.id FROM cjwnl_subscription s WHERE s.list_contentobject_id = 100 AND NOT EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = s.newsletter_user_id )' ) ) );
    }

    /** QT-L6 */
    public function testSubselectsWithoutTheSqlFallback()
    {
        $this->withoutSqlFallback();
        $this->seedEditions();
        $process = self::editionSubselect( ' AND ( c.status = 0 OR c.status = 1 OR c.status = 2 )' );
        $any = self::editionSubselect( ' ' );
        $this->assertSame( array( 20 ), self::ids( $this->db->arrayQuery(
            'SELECT node_id FROM ezcontentobject_tree WHERE ezcontentobject_tree.contentobject_id IN (' . $process . ' )' ), 'node_id' ) );
        $this->assertSame( array( 21, 23 ), self::ids( $this->db->arrayQuery(
            'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id NOT IN (' . $any . ' )' ), 'node_id' ) );
        // written with INNER JOIN ... ON, and with the selected table second
        $this->assertSame( array( 20 ), self::ids( $this->db->arrayQuery(
            'SELECT t.node_id FROM ezcontentobject_tree t WHERE t.contentobject_id IN ( SELECT c.edition_contentobject_id FROM ezcontentobject e '
            . 'INNER JOIN cjwnl_edition_send c ON ( e.id = c.edition_contentobject_id AND e.current_version = c.edition_contentobject_version ) WHERE c.status IN ( 0, 1, 2 ) )' ), 'node_id' ) );

        $this->seedSubscriptions();
        $this->assertSame( array( 1, 3 ), self::ids( $this->db->arrayQuery(
            'SELECT id FROM cjwnl_subscription WHERE EXISTS ( SELECT 1 FROM cjwnl_user WHERE cjwnl_user.id = cjwnl_subscription.newsletter_user_id )' ) ) );
        $this->assertSame( array( 2 ), self::ids( $this->db->arrayQuery(
            'SELECT s.id FROM cjwnl_subscription s WHERE s.list_contentobject_id = 100 AND NOT EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = s.newsletter_user_id )' ) ) );
        $this->assertSame( array(), self::ids( $this->db->arrayQuery(
            "SELECT id FROM cjwnl_subscription WHERE EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = cjwnl_subscription.newsletter_user_id AND u.email = 'nobody@example.invalid' )" ) ) );
        $this->assertSame( array( 1, 2, 3 ), self::ids( $this->db->arrayQuery(
            "SELECT id FROM cjwnl_subscription WHERE NOT EXISTS ( SELECT 1 FROM cjwnl_user u WHERE u.id = cjwnl_subscription.newsletter_user_id AND u.email = 'nobody@example.invalid' )" ) ) );
    }

    /** QT-L7 */
    public function testANewContentLanguageGetsThePlaceNothingUses()
    {
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array( 'ezcontent_language' ), $this->db, null, $messages ), implode( '; ', $messages ) );
        $this->assertTrue( $this->db->insert( 'ezcontent_language', array( 'id' => 2, 'locale' => 'eng-GB', 'name' => 'English', 'disabled' => 0 ) ) );
        // the languages 4 and 8 were removed: 4 is left in two versions, 8 in the keyword of a tag
        $this->assertTrue( $this->db->insert( 'ezcontentobject_version', array( 'id' => 1, 'contentobject_id' => 1, 'language_mask' => 7, 'initial_language_id' => 2 ) ) );
        $this->assertTrue( $this->db->insert( 'ezcontentobject_version', array( 'id' => 2, 'contentobject_id' => 1, 'language_mask' => 7, 'initial_language_id' => 4 ) ) );
        $this->assertTrue( $this->db->insert( 'ezcontentobject_version', array( 'id' => 3, 'contentobject_id' => 1, 'language_mask' => 3, 'initial_language_id' => 2 ) ) );
        $this->assertTrue( $this->db->insert( 'eztags_keyword', array( 'keyword_id' => 1, 'language_id' => 9, 'keyword' => 'x', 'locale' => 'nor-NO' ) ) );

        $places = new expContentLanguagePlaces( $this->db );
        $usage = $places->usage();
        ksort( $usage['ezcontentobject_version']['language_mask'] );
        $this->assertSame( array( 3 => 1, 7 => 2 ), $usage['ezcontentobject_version']['language_mask'] );
        $this->assertSame( array(), $usage['ezurlalias_ml']['lang_mask'], 'a collection that does not exist yet' );
        $this->assertSame( array( 4 => array( 'ezcontentobject_version' => 2 ), 8 => array( 'eztags_keyword' => 1 ) ), $places->leftovers( array( 2 ) ) );

        eZContentLanguage::expireCache();
        $language = eZContentLanguage::addLanguage( 'fre-FR', 'French' );
        $this->assertInstanceOf( 'eZContentLanguage', $language, eZContentLanguage::addLanguageError() );
        $this->assertSame( 16, (int)$language->attribute( 'id' ) );
        // lock() does nothing on MongoDB: a second language on the same place is refused by the index
        $this->assertFalse( $this->db->insert( 'ezcontent_language', array( 'id' => 16, 'locale' => 'nor-NO', 'name' => 'Norsk', 'disabled' => 0 ) ) );
        eZContentLanguage::expireCache();
    }
}
