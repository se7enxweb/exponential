<?php
/**
 * Which place (bit) of the language masks a new content language gets. In SQLite in memory, with the tables of
 * kernel/sql/sqlite/schema.sql.
 *
 *  LP-01  a language is removed while an old draft still has a translation in it; the next language added must not
 *         take over that draft
 *  LP-02  a freed place nobody uses is given away again, the lowest first; the first language of all is id 2
 *  LP-03  every language column of every table keeps a place from being given away; the tables of
 *         share/db_schema.dba have no language column that expContentLanguagePlaces::COLUMNS lacks
 *  LP-04  only places with leftovers left: no language, and the reason names tables, rows and the command
 *  LP-05  two administrators at the same time: another language on the place, or the same one, added after the places
 *         were read; an insert that fails changes no other language
 *  LP-06  the places are read without a lock; only ezcontent_language is locked, and only for the insert
 *  LP-07  exp:language:purge-leftovers lists without changing anything; with --apply it removes the draft or only the
 *         translation, names, aliases and state names, keeps what exists in a removed language only, frees the place,
 *         and finds nothing the second time
 *  LP-08  a failed read on MongoDB frees no place
 *  LP-09  whichever read or write fails while the leftovers are removed: the run ends and says so, what exists in a
 *         removed language only is still there, and the next run finishes; the same on MongoDB
 *  LP-10  a version whose object is gone is removed and counted apart
 *  LP-11  an approval or multiplexer event keeps the place of its languages and loses a removed one; one that would then
 *         apply to every language stays and is listed; the forms of every design send the languages the events read
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentmodel/expContentLanguagePlacesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** SQLite that records its statements and runs a callback when a table is locked */
class expContentLanguagePlacesTestDB extends eZSQLite3DB
{
    public $log = array();
    public $onLock = null;
    public $failInsert = false;

    /** The n-th read or write from now on fails, as the driver fails; 0: none */
    public $failRead = 0;
    public $failWrite = 0;

    function lock( $table )
    {
        $this->log[] = "LOCK $table";
        if ( $this->onLock )
            call_user_func( $this->onLock );
    }

    function unlock()
    {
        $this->log[] = 'UNLOCK';
    }

    function query( $sql, $server = false )
    {
        $this->log[] = $sql;
        if ( $this->failInsert && strpos( $sql, 'INSERT INTO ezcontent_language' ) === 0 )
            return false;
        if ( $this->failWrite > 0 && preg_match( '/^\s*(UPDATE|DELETE|INSERT|COMMIT)\b/i', $sql ) && --$this->failWrite === 0 )
        {
            $this->log[] = 'FAILED';
            $sql = 'DELETE FROM no_such_table';
        }
        return parent::query( $sql, $server );
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->log[] = $sql;
        if ( $this->failRead > 0 && --$this->failRead === 0 )
        {
            $this->log[] = 'FAILED';
            $sql = 'SELECT * FROM no_such_table';
        }
        return parent::arrayQuery( $sql, $params, $server );
    }
}

/** Answers the pipelines of the two classes from the SQLite tables, as the MongoDB driver does it; the n-th read fails */
class expContentLanguagePlacesTestMongo
{
    public $ErrorMessage = '';
    public $reads = 0;
    public $writes = array();
    private $rows;
    private $fails;

    public function __construct( $rows, $fails )
    {
        $this->rows = $rows;
        $this->fails = $fails;
    }

    function databaseName()
    {
        return 'mongo';
    }

    function setError()
    {
        $this->ErrorMessage = '';
    }

    function escapeString( $text )
    {
        return $text;
    }

    function bitAnd( $a, $b )
    {
        return "( $a & $b )";
    }

    function aggregate( $table, $pipeline )
    {
        if ( ++$this->reads === $this->fails )
        {
            $this->ErrorMessage = 'not primary';
            return array();
        }
        if ( strpos( $table, 'eztags' ) === 0 )
            return array();
        $only = '';
        if ( isset( $pipeline[1]['$group'] ) )
        {
            foreach ( array_shift( $pipeline )['$match'] as $name => $values )
                $only .= ( $only === '' ? ' WHERE ' : ' AND ' ) . "$name IN ( '" . implode( "', '", $values['$in'] ) . "' )";
        }
        if ( isset( $pipeline[0]['$group'] ) )
        {
            $column = substr( $pipeline[0]['$group']['_id'], 1 );
            return $this->rows->arrayQuery( "SELECT $column, COUNT(*) AS row_count FROM $table$only GROUP BY $column" ) ?: array();
        }
        $where = array();
        foreach ( $pipeline[0]['$match'] as $column => $value )
            $where[] = is_array( $value ) ? "( $column & {$value['$bitsAnySet']} ) > 0" : "$column = '$value'";
        unset( $pipeline[1]['$project']['_id'] );
        // a collection that does not exist is empty
        return $this->rows->arrayQuery( 'SELECT ' . implode( ', ', array_keys( $pipeline[1]['$project'] ) ) . " FROM $table WHERE " . implode( ' AND ', $where ) ) ?: array();
    }

    function begin()
    {
    }

    function commit()
    {
        return true;
    }

    function transactionCounter()
    {
        return 0;
    }

    function deleteWhere( $table, $filter )
    {
        $this->writes[] = "delete $table";
        return true;
    }

    function mongoUpdateMany( $table, $filter, $update )
    {
        $this->writes[] = "update $table";
        return true;
    }
}

require_once __DIR__ . '/fixtures/own_cache_directory.php';

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expContentLanguagePlacesTest extends PHPUnit\Framework\TestCase
{
    use expContentLanguageOwnCacheDirectory;

    /** @var eZSQLite3DB */
    private $db;

    protected function setUp(): void
    {
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $this->useOwnCacheDirectory();
        $this->database();
    }

    protected function tearDown(): void
    {
        $this->removeOwnCacheDirectory();
    }

    private function database()
    {
        $this->db = new expContentLanguagePlacesTestDB( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => ':memory:',
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        foreach ( explode( ";\n", (string)file_get_contents( dirname( __DIR__, 5 ) . '/kernel/sql/sqlite/schema.sql' ) ) as $sql )
            if ( preg_match( '/CREATE TABLE (?:IF NOT EXISTS )?["`]?(ezcont\w+|ezcobj_state\w*|ezurlalias_ml\w*|eznode_assignment|ezsite_data|ezworkflow_event)\b/i', $sql ) )
                $this->db->query( $sql );
        eZDB::setInstance( $this->db );
        $this->language( 2, 'eng-US' );
        $this->language( 4, 'ger-DE' );
        // object 10: published in English; version 2 is a draft that also has a German translation
        $this->insert( 'ezcontentobject', array( 'id' => 10, 'contentclass_id' => 1, 'current_version' => 1, 'initial_language_id' => 2, 'language_mask' => 3, 'status' => 1, 'name' => 'Page' ) );
        $this->insert( 'ezcontentobject_version', array( 'id' => 21, 'contentobject_id' => 10, 'version' => 1, 'initial_language_id' => 2, 'language_mask' => 3, 'status' => 1 ) );
        $this->attribute( 31, 1, 'eng-US', 3 );
        eZContentLanguage::expireCache();
    }

    private function insert( $table, array $row )
    {
        $values = array();
        foreach ( $row as $value )
            $values[] = is_int( $value ) ? $value : "'" . $this->db->escapeString( $value ) . "'";
        $this->assertNotFalse( $this->db->query( "INSERT INTO $table ( " . implode( ', ', array_keys( $row ) ) . ' ) VALUES ( ' . implode( ', ', $values ) . ' )' ), $table );
    }

    private function language( $id, $locale )
    {
        $this->insert( 'ezcontent_language', array( 'id' => $id, 'locale' => $locale, 'name' => $locale, 'disabled' => 0 ) );
    }

    private function attribute( $id, $version, $locale, $languageID )
    {
        $this->insert( 'ezcontentobject_attribute', array( 'id' => $id, 'contentobject_id' => 10, 'version' => $version, 'contentclassattribute_id' => 1,
                                                           'data_type_string' => 'ezstring', 'data_text' => $locale, 'language_code' => $locale, 'language_id' => $languageID ) );
    }

    private function germanDraft()
    {
        $this->insert( 'ezcontentobject_version', array( 'id' => 22, 'contentobject_id' => 10, 'version' => 2, 'initial_language_id' => 4, 'language_mask' => 7, 'status' => 0 ) );
        $this->attribute( 31, 2, 'eng-US', 3 );
        $this->attribute( 32, 2, 'ger-DE', 4 );
    }

    /** LP-01 */
    public function testAnOldDraftDoesNotTurnUpInTheNewLanguage()
    {
        $this->germanDraft();
        $this->assertTrue( eZContentLanguage::removeLanguage( 4 ), 'the draft does not keep the language from being removed, as before' );

        $french = eZContentLanguage::addLanguage( 'fre-FR', 'French' );
        $this->assertInstanceOf( 'eZContentLanguage', $french );

        $draft = eZContentObjectVersion::fetchVersion( 2, 10 );
        $this->assertArrayNotHasKey( 'fre-FR', eZContentLanguage::languagesByMask( $draft->attribute( 'language_mask' ) ), 'the German draft is listed as French' );
        $this->assertNotSame( 'fre-FR', $draft->initialLanguageCode(), 'the main language of the German draft is French' );
        $this->assertSame( 8, (int)$french->attribute( 'id' ) );
    }

    private function ids()
    {
        eZContentLanguage::expireCache();
        $ids = array_keys( eZContentLanguage::fetchList( true ) );
        sort( $ids );
        return $ids;
    }

    private function value( $sql )
    {
        $rows = $this->db->arrayQuery( $sql );
        return $rows ? (int)reset( $rows[0] ) : null;
    }

    private function tagTables()
    {
        $this->db->query( 'CREATE TABLE eztags ( id integer PRIMARY KEY, language_mask integer NOT NULL DEFAULT 0, main_language_id integer NOT NULL DEFAULT 0 )' );
        $this->db->query( 'CREATE TABLE eztags_keyword ( keyword_id integer, locale varchar(20), language_id integer NOT NULL DEFAULT 0, PRIMARY KEY ( keyword_id, locale ) )' );
        $this->db->query( 'CREATE TABLE ezcontentclass_attribute_ml ( contentclass_attribute_id integer, version integer, language_id integer, PRIMARY KEY ( contentclass_attribute_id, language_id, version ) )' );
    }

    /** LP-02 */
    public function testAFreedPlaceNobodyUsesIsGivenAwayAgain()
    {
        $this->language( 8, 'nor-NO' );
        eZContentLanguage::expireCache();
        $this->assertTrue( eZContentLanguage::removeLanguage( 4 ) );
        $this->assertSame( 4, (int)eZContentLanguage::addLanguage( 'fre-FR', 'French' )->attribute( 'id' ) );
        $this->assertSame( 16, (int)eZContentLanguage::addLanguage( 'ger-DE', 'German' )->attribute( 'id' ) );
        $this->assertSame( '', eZContentLanguage::addLanguageError() );
        $this->assertSame( array( 2, 4, 8, 16 ), $this->ids() );
    }

    /** LP-02 */
    public function testTheFirstLanguageTakesTheBaseData()
    {
        $this->db->query( 'DELETE FROM ezcontent_language' );
        eZContentLanguage::expireCache();
        $this->assertSame( 2, (int)eZContentLanguage::addLanguage( 'eng-GB', 'English' )->attribute( 'id' ) );
    }

    public static function columns()
    {
        $cases = array();
        foreach ( expContentLanguagePlaces::COLUMNS as $table => $columns )
            foreach ( $columns as $column )
                $cases["$table.$column"] = array( $table, $column );
        return $cases;
    }

    /** LP-03 */
    #[\PHPUnit\Framework\Attributes\DataProvider('columns')]
    public function testEveryLanguageColumnKeepsAPlace( $table, $column )
    {
        $this->tagTables();
        $texts = array( 'ezurlalias_ml' => array( 'text' => 'a', 'action' => 'nop:' ), 'ezcobj_state_language' => array( 'description' => '' ), 'ezcobj_state_group_language' => array( 'description' => '' ),
                        'ezworkflow_event' => array( 'workflow_type_string' => 'event_ezapprove' ) );
        $this->insert( $table, array( $column => 5 ) + ( isset( $texts[$table] ) ? $texts[$table] : array() ) );
        $places = new expContentLanguagePlaces( $this->db );
        $this->assertSame( array( 4 => array( $table => 1 ) ), $places->leftovers( array( 2, 8 ) ) );
        $this->assertSame( array( 16, 32 ), array_slice( $places->free( array( 2, 8 ) ), 0, 2 ) );
    }

    /** LP-03 */
    public function testNoLanguageColumnIsMissing()
    {
        $schema = null;
        include dirname( __DIR__, 5 ) . '/share/db_schema.dba';
        $this->assertIsArray( $schema );
        $known = array();
        foreach ( expContentLanguagePlaces::COLUMNS as $table => $columns )
            // the mask of a workflow event is in a column that has other data for other events
            if ( !in_array( $table, expContentLanguagePlaces::OPTIONAL_TABLES, true ) && !isset( expContentLanguagePlaces::ROWS[$table] ) )
                foreach ( $columns as $column )
                    $known[] = "$table.$column";
        $found = array();
        // the tables of the languages without a bit have ids that are no places
        foreach ( array_diff_key( $schema, array_flip( expExtraLanguage::TABLES ) ) as $table => $definition )
            foreach ( isset( $definition['fields'] ) ? $definition['fields'] : array() as $column => $field )
                if ( preg_match( '/^(lang_mask|language_mask|\w*language_id)$/', $column ) && in_array( $field['type'], array( 'int', 'bigint' ), true ) )
                    $found[] = "$table.$column";
        sort( $known );
        sort( $found );
        $this->assertSame( $known, $found );
    }

    /** LP-04 */
    public function testNoPlaceWithoutLeftoversIsRefusedWithTheReason()
    {
        $this->germanDraft();
        foreach ( expContentLanguagePlaces::all() as $i => $bit )
            if ( $bit > 4 )
                $this->language( $bit, sprintf( 'x%02d-ZZ', $i ) );
        eZContentLanguage::expireCache();
        $this->assertTrue( eZContentLanguage::removeLanguage( 4 ) );
        $this->assertFalse( eZContentLanguage::addLanguage( 'fre-FR', 'French' ) );
        $error = eZContentLanguage::addLanguageError();
        $this->assertStringContainsString( '61 of 62 places', $error );
        $this->assertStringContainsString( 'ezcontentobject_version (1 row), ezcontentobject_attribute (1 row)', $error );
        $this->assertStringContainsString( './console exp:language:purge-leftovers', $error );
        $this->assertCount( 61, $this->ids(), 'nothing was added' );
        $this->assertSame( 7, $this->value( 'SELECT language_mask FROM ezcontentobject_version WHERE id=22' ), 'nothing was cleaned' );

        expContentLanguageLeftovers::purge( true, $this->db );
        $french = eZContentLanguage::addLanguage( 'fre-FR', 'French' );
        $this->assertInstanceOf( 'eZContentLanguage', $french, eZContentLanguage::addLanguageError() );
        $this->assertSame( 4, (int)$french->attribute( 'id' ) );
        $this->assertFalse( eZContentLanguage::addLanguage( 'ger-DE', 'German' ) );
        $this->assertStringContainsString( 'Too many languages', eZContentLanguage::addLanguageError() );
    }

    /** LP-05 */
    public function testTwoLanguagesAtTheSameTimeGetTwoPlaces()
    {
        $this->db->onLock = function () { $this->language( 8, 'nor-NO' ); };
        $this->assertSame( 16, (int)eZContentLanguage::addLanguage( 'fre-FR', 'French' )->attribute( 'id' ) );
        $this->assertSame( array( 2, 4, 8, 16 ), $this->ids() );
        $this->assertSame( 'nor-NO', eZContentLanguage::fetch( 8 )->attribute( 'locale' ) );
    }

    /** LP-05 */
    public function testTheSameLanguageAtTheSameTimeIsThereOnce()
    {
        $this->db->onLock = function () { $this->language( 8, 'fre-FR' ); };
        $this->assertSame( 8, (int)eZContentLanguage::addLanguage( 'fre-FR', 'French' )->attribute( 'id' ) );
        $this->assertSame( array( 2, 4, 8 ), $this->ids() );
    }

    /** LP-05 */
    public function testAnInsertThatFailsChangesNothing()
    {
        $this->db->failInsert = true;
        $this->assertFalse( eZContentLanguage::addLanguage( 'fre-FR', 'French' ) );
        $this->assertStringContainsString( 'at the same time', eZContentLanguage::addLanguageError() );
        $this->assertSame( array( 2, 4 ), $this->ids() );
    }

    /** LP-06 */
    public function testOnlyTheLanguageTableIsLocked()
    {
        $this->db->log = array();
        $this->assertNotFalse( eZContentLanguage::addLanguage( 'fre-FR', 'French' ) );
        $lock = array_search( 'LOCK ezcontent_language', $this->db->log, true );
        $unlock = array_search( 'UNLOCK', $this->db->log, true );
        $this->assertCount( 1, preg_grep( '/^LOCK /', $this->db->log ) );
        foreach ( array_slice( $this->db->log, $lock + 1, $unlock - $lock - 1 ) as $sql )
            $this->assertMatchesRegularExpression( '/ (FROM|INTO) ezcontent_language\b/', $sql );
        $grouped = preg_grep( '/GROUP BY/', $this->db->log );
        $this->assertCount( 18, $grouped, 'one statement for each installed language column' );
        $this->assertLessThan( $lock, max( array_keys( $grouped ) ) );
    }

    /** LP-07 */
    public function testTheCommandRemovesWhatIsLeftOver()
    {
        $this->tagTables();
        $this->germanDraft();
        // a draft in German only, a published object in German only (written past the kernel), names, a state, an alias, tags
        $this->insert( 'ezcontentobject_version', array( 'id' => 23, 'contentobject_id' => 10, 'version' => 3, 'initial_language_id' => 4, 'language_mask' => 4, 'status' => 0 ) );
        $this->attribute( 32, 3, 'ger-DE', 4 );
        foreach ( array( 2 => 4, 3 => 5 ) as $version => $languageID )
            $this->insert( 'ezcontentobject_name', array( 'contentobject_id' => 10, 'content_version' => $version, 'content_translation' => 'ger-DE', 'real_translation' => 'ger-DE', 'language_id' => $languageID, 'name' => 'Seite' ) );
        $this->insert( 'ezcobj_state', array( 'id' => 1, 'group_id' => 1, 'identifier' => 'draft', 'language_mask' => 6, 'default_language_id' => 4 ) );
        $this->insert( 'ezcobj_state_language', array( 'contentobject_state_id' => 1, 'language_id' => 4, 'name' => 'Entwurf', 'description' => '' ) );
        $this->insert( 'ezcobj_state_language', array( 'contentobject_state_id' => 1, 'language_id' => 2, 'name' => 'Draft', 'description' => '' ) );
        $this->insert( 'ezurlalias_ml', array( 'id' => 5, 'parent' => 0, 'text' => 'seite', 'text_md5' => md5( 'seite' ), 'lang_mask' => 4, 'action' => 'eznode:9', 'action_type' => 'eznode', 'link' => 5 ) );
        $this->insert( 'ezurlalias_ml', array( 'id' => 6, 'parent' => 0, 'text' => 'page', 'text_md5' => md5( 'page' ), 'lang_mask' => 6, 'action' => 'eznode:9', 'action_type' => 'eznode', 'link' => 6 ) );
        $this->insert( 'eztags', array( 'id' => 1, 'language_mask' => 6, 'main_language_id' => 4 ) );
        $this->insert( 'eztags', array( 'id' => 2, 'language_mask' => 4, 'main_language_id' => 4 ) );
        foreach ( array( 1, 2 ) as $tag )
            $this->insert( 'eztags_keyword', array( 'keyword_id' => $tag, 'locale' => 'ger-DE', 'language_id' => 4 ) );
        $this->assertTrue( eZContentLanguage::removeLanguage( 4 ) );

        $state = $this->state();
        $dry = expContentLanguageLeftovers::purge( false, $this->db );
        $this->assertSame( $state, $this->state(), 'the dry run changes nothing' );
        $this->assertSame( array( 4 ), array_keys( $dry['leftovers'] ) );
        $this->assertSame( 1, $dry['changes']['versions and drafts removed'] );
        $this->assertSame( array( 'tag 2 exists in a removed language only' ), $dry['kept'] );
        $this->assertSame( array( 10 => 1 ), $dry['objects'], 'object 10 loses one draft' );
        $lines = implode( "\n", Exponential\Command\Kernel\Explanguagepurgeleftovers::lines( $dry, false ) );
        $this->assertStringContainsString( 'WARN objects that would lose a version or draft: 1 (1 in all); --apply makes a backup first', $lines );
        $this->assertStringContainsString( 'WARN stays: tag 2 ', $lines );

        $done = expContentLanguageLeftovers::purge( true, $this->db );
        $this->assertSame( $dry['kept'], $done['kept'] );
        $this->assertSame( 2, $this->value( 'SELECT COUNT(*) FROM ezcontentobject_version' ), 'the draft in German only is removed' );
        $this->assertSame( 3, $this->value( 'SELECT language_mask FROM ezcontentobject_version WHERE id=22' ) );
        $this->assertSame( 2, $this->value( 'SELECT initial_language_id FROM ezcontentobject_version WHERE id=22' ) );
        $this->assertSame( 0, $this->value( "SELECT COUNT(*) FROM ezcontentobject_attribute WHERE language_code='ger-DE'" ) );
        $this->assertSame( 2, $this->value( "SELECT COUNT(*) FROM ezcontentobject_attribute WHERE language_code='eng-US'" ) );
        $this->assertSame( 0, $this->value( 'SELECT COUNT(*) FROM ezcontentobject_name' ) );
        $this->assertSame( 2, $this->value( 'SELECT language_mask FROM ezcobj_state' ) );
        $this->assertSame( 2, $this->value( 'SELECT default_language_id FROM ezcobj_state' ) );
        $this->assertSame( 1, $this->value( 'SELECT COUNT(*) FROM ezcobj_state_language' ) );
        $this->assertSame( 1, $this->value( 'SELECT COUNT(*) FROM ezurlalias_ml' ) );
        $this->assertSame( 2, $this->value( 'SELECT lang_mask FROM ezurlalias_ml' ) );
        $this->assertSame( 2, $this->value( 'SELECT main_language_id FROM eztags WHERE id=1' ) );
        $this->assertSame( 1, $this->value( 'SELECT COUNT(*) FROM eztags_keyword' ), 'the tag in German only keeps its name' );
        $this->assertSame( array( 'eztags' => 1, 'eztags_keyword' => 1 ), expContentLanguageLeftovers::purge( false, $this->db )['leftovers'][4] );

        $this->db->query( 'DELETE FROM eztags WHERE id=2' );
        $this->db->query( 'DELETE FROM eztags_keyword WHERE keyword_id=2' );
        $this->assertSame( array( 'leftovers' => array(), 'changes' => array(), 'kept' => array(), 'objects' => array(), 'error' => null ), expContentLanguageLeftovers::purge( true, $this->db ) );
        $this->assertSame( 4, (int)eZContentLanguage::addLanguage( 'fre-FR', 'French' )->attribute( 'id' ) );
    }

    private function event( $id, $type, $mask, $version = 0 )
    {
        $this->insert( 'ezworkflow_event', array( 'id' => $id, 'version' => $version, 'workflow_id' => 3, 'workflow_type_string' => $type, 'data_int2' => $mask ) );
    }

    /** LP-11: a workflow event loses the removed language, but never becomes one for all languages */
    public function testWorkflowEvents()
    {
        $this->event( 1, 'event_ezapprove', 6 );
        $this->event( 1, 'event_ezapprove', 6, 1 );
        $this->event( 2, 'event_ezmultiplexer', 4 );
        $this->event( 2, 'event_ezmultiplexer', 4, 1 );
        $this->event( 3, 'event_ezapprove', 0 );
        $this->event( 4, 'event_ezwaituntildate', 4 );
        $this->event( 5, 'event_ezapprove', 2147483647 );
        $this->event( 6, 'event_ezapprove', 2 );
        $this->assertTrue( eZContentLanguage::removeLanguage( 4 ) );
        $this->assertSame( array( 'ezworkflow_event' => 5 ), ( new expContentLanguagePlaces( $this->db ) )->leftovers( $this->ids() )[4], 'the event of another type has no languages' );

        $state = $this->state();
        $dry = expContentLanguageLeftovers::purge( false, $this->db );
        $this->assertSame( $state, $this->state() );
        $this->assertSame( array( 'workflow events kept without the removed language' => 2 ), $dry['changes'] );
        $kept = array( 'workflow event 2 of workflow 3 is limited to a removed language only', 'workflow event 5 of workflow 3 has lost the languages chosen for it, its column could not store them' );
        $this->assertSame( $kept, $dry['kept'], 'once for each event, not for each version' );
        $this->assertStringContainsString( 'WARN stays: ' . $kept[0] . '; choose its languages in the workflow (without one it applies to every language), then run the command again',
                                           implode( "\n", Exponential\Command\Kernel\Explanguagepurgeleftovers::lines( $dry, false ) ) );

        $done = expContentLanguageLeftovers::purge( true, $this->db );
        $this->assertNull( $done['error'] );
        $this->assertSame( $kept, $done['kept'] );
        $values = array();
        foreach ( $this->db->arrayQuery( 'SELECT id, version, data_int2 FROM ezworkflow_event ORDER BY id, version' ) as $row )
            $values[] = (int)$row['id'] . '.' . (int)$row['version'] . '=' . (int)$row['data_int2'];
        $this->assertSame( array( '1.0=2', '1.1=2', '2.0=4', '2.1=4', '3.0=0', '4.0=4', '5.0=2147483647', '6.0=2' ), $values );

        $this->assertSame( 2147483648, (int)eZContentLanguage::addLanguage( 'fre-FR', 'French' )->attribute( 'id' ), 'French does not take over the events of German' );
        $this->db->query( 'UPDATE ezworkflow_event SET data_int2 = 2 WHERE id IN ( 2, 5 )' );
        $this->assertSame( 4, (int)eZContentLanguage::addLanguage( 'ita-IT', 'Italian' )->attribute( 'id' ) );
    }

    /** LP-11: the fields of the forms are the ones the events read */
    public function testTheFormsOfTheEventsSendTheirLanguages()
    {
        $root = dirname( __DIR__, 5 );
        foreach ( array( 'ezapprove', 'ezmultiplexer' ) as $type )
        {
            $this->assertStringContainsString( "\"_event_{$type}_languages_\"", (string)file_get_contents( "$root/kernel/classes/workflowtypes/event/$type/{$type}type.php" ) );
            foreach ( glob( "$root/design/*/templates/workflow/eventtype/edit/event_$type.tpl" ) as $form )
            {
                $text = (string)file_get_contents( $form );
                $this->assertStringContainsString( "WorkflowEvent_event_{$type}_languages_{\$event.id}[]", $text, $form );
                $this->assertDoesNotMatchRegularExpression( '/_event_\w+_language_\{/', $text, $form );
            }
        }
    }

    /** LP-07 */
    public function testAPublishedObjectInARemovedLanguageStays()
    {
        $this->insert( 'ezcontentobject', array( 'id' => 11, 'contentclass_id' => 1, 'current_version' => 1, 'initial_language_id' => 4, 'language_mask' => 4, 'status' => 1, 'name' => 'Seite' ) );
        $this->insert( 'ezcontentobject_version', array( 'id' => 24, 'contentobject_id' => 11, 'version' => 1, 'initial_language_id' => 4, 'language_mask' => 4, 'status' => 1 ) );
        $this->insert( 'ezcontentobject_name', array( 'contentobject_id' => 11, 'content_version' => 1, 'content_translation' => 'ger-DE', 'real_translation' => 'ger-DE', 'language_id' => 4, 'name' => 'Seite' ) );
        $this->db->query( 'DELETE FROM ezcontent_language WHERE id=4' );
        $state = $this->state();
        $done = expContentLanguageLeftovers::purge( true, $this->db );
        $this->assertSame( array( 'object 11, version 1, exists in a removed language only' ), $done['kept'] );
        $this->assertSame( $state, $this->state() );
    }

    private function state()
    {
        $state = array();
        foreach ( ( new expContentLanguagePlaces( $this->db ) )->tables() as $table )
            $state[$table] = $this->db->arrayQuery( "SELECT * FROM $table" );
        return $state;
    }

    /** LP-08: MongoDB answers a failed read with an empty result, which is no proof that every place is free */
    public function testAFailedReadOnMongoDBFreesNoPlace()
    {
        $db = new class()
        {
            public $ErrorMessage = '';
            public $answer = '';

            function databaseName()
            {
                return 'mongo';
            }

            function setError()
            {
                $this->ErrorMessage = '';
            }

            function aggregate( $table, $pipeline )
            {
                $this->ErrorMessage = $this->answer;
                return array();
            }
        };
        $this->assertCount( 61, ( new expContentLanguagePlaces( $db ) )->free( array( 2 ) ) );
        $db->answer = 'connection refused';
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'could not be read: connection refused' );
        ( new expContentLanguagePlaces( $db ) )->free( array( 2 ) );
    }

    /** Object 10 with drafts, names, aliases and a state to clean; object 11 in the removed language only; a version without an object */
    private function leftovers()
    {
        $this->database();
        $this->germanDraft();
        $this->insert( 'ezcontentobject_version', array( 'id' => 23, 'contentobject_id' => 10, 'version' => 3, 'initial_language_id' => 4, 'language_mask' => 4, 'status' => 0 ) );
        $this->attribute( 32, 3, 'ger-DE', 4 );
        $this->insert( 'ezcontentobject_name', array( 'contentobject_id' => 10, 'content_version' => 1, 'content_translation' => 'eng-US', 'real_translation' => 'eng-US', 'language_id' => 3, 'name' => 'Page' ) );
        $this->insert( 'ezcontentobject_name', array( 'contentobject_id' => 10, 'content_version' => 2, 'content_translation' => 'ger-DE', 'real_translation' => 'ger-DE', 'language_id' => 4, 'name' => 'Seite' ) );
        $this->insert( 'ezcobj_state', array( 'id' => 1, 'group_id' => 1, 'identifier' => 'draft', 'language_mask' => 6, 'default_language_id' => 4 ) );
        $this->insert( 'ezurlalias_ml', array( 'id' => 5, 'parent' => 0, 'text' => 'seite', 'text_md5' => md5( 'seite' ), 'lang_mask' => 4, 'action' => 'eznode:9', 'action_type' => 'eznode', 'link' => 5 ) );
        $this->germanObject();
        $this->insert( 'ezcontentobject_version', array( 'id' => 29, 'contentobject_id' => 99, 'version' => 1, 'initial_language_id' => 4, 'language_mask' => 4, 'status' => 0 ) );
        $this->db->query( 'DELETE FROM ezcontent_language WHERE id=4' );
        eZContentLanguage::expireCache();
        eZContentObject::clearCache();
        $this->db->log = array();
    }

    private function germanObject()
    {
        $this->insert( 'ezcontentobject', array( 'id' => 11, 'contentclass_id' => 1, 'current_version' => 1, 'initial_language_id' => 4, 'language_mask' => 4, 'status' => 1, 'name' => 'Seite' ) );
        $this->insert( 'ezcontentobject_version', array( 'id' => 24, 'contentobject_id' => 11, 'version' => 1, 'initial_language_id' => 4, 'language_mask' => 4, 'status' => 1 ) );
        $this->insert( 'ezcontentobject_attribute', array( 'id' => 41, 'contentobject_id' => 11, 'version' => 1, 'contentclassattribute_id' => 1, 'data_type_string' => 'ezstring', 'data_text' => 'Seite', 'language_code' => 'ger-DE', 'language_id' => 4 ) );
        $this->insert( 'ezcontentobject_name', array( 'contentobject_id' => 11, 'content_version' => 1, 'content_translation' => 'ger-DE', 'real_translation' => 'ger-DE', 'language_id' => 4, 'name' => 'Seite' ) );
    }

    /** What must be there after every run: object 11, and the English page */
    private function mustStay()
    {
        $rows = array( $this->db->arrayQuery( 'SELECT * FROM ezcontentobject WHERE id = 11' ), $this->value( 'SELECT COUNT(*) FROM ezcontentobject WHERE id = 10' ) );
        foreach ( array( 'ezcontentobject_version' => 'version', 'ezcontentobject_attribute' => 'id', 'ezcontentobject_name' => 'content_version' ) as $table => $order )
            $rows[] = $this->db->arrayQuery( "SELECT * FROM $table WHERE contentobject_id = 11 ORDER BY $order" );
        $rows[] = $this->db->arrayQuery( "SELECT * FROM ezcontentobject_attribute WHERE language_code = 'eng-US' ORDER BY id, version" );
        $rows[] = $this->db->arrayQuery( "SELECT * FROM ezcontentobject_name WHERE content_translation = 'eng-US'" );
        return $rows;
    }

    public static function failing()
    {
        return array( 'reads' => array( 'failRead' ), 'writes' => array( 'failWrite' ) );
    }

    /**
     * LP-09
     *
     * @dataProvider failing
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('failing')]
    public function testAFailureNeverCostsWhatIsToStay( $which )
    {
        $this->leftovers();
        $before = $this->mustStay();
        $done = expContentLanguageLeftovers::purge( true, $this->db );
        $this->assertNull( $done['error'] );
        $this->assertSame( array( 'object 11, version 1, exists in a removed language only' ), $done['kept'] );
        $this->assertSame( $before, $this->mustStay() );
        $complete = $this->state();

        for ( $n = 1; $n < 500; $n++ )
        {
            $this->leftovers();
            $this->db->$which = $n;
            $done = expContentLanguageLeftovers::purge( true, $this->db );
            $left = $this->db->$which;
            $this->db->$which = 0;
            if ( $left > 0 )
                break;
            $this->assertSame( $before, $this->mustStay(), "$which $n" );
            if ( $done['error'] === null )
                $this->assertSame( $complete, $this->state(), "$which $n is not reported" );
            else
            {
                $after = array_slice( $this->db->log, array_search( 'FAILED', $this->db->log, true ) + 1 );
                if ( $which === 'failRead' )
                    $this->assertSame( array(), preg_grep( '/^\s*COMMIT\b/i', $after ), "$which $n: something is written after the error" );
                $lines = implode( "\n", Exponential\Command\Kernel\Explanguagepurgeleftovers::lines( $done + array( 'backup' => 'var/backup/upgrade/1' ), true ) );
                $this->assertStringContainsString( 'FAIL: stopped, ', $lines );
                if ( $done['leftovers'] )
                    $this->assertStringContainsString( 'The state before is in the backup var/backup/upgrade/1', $lines );
            }
            $this->assertNull( expContentLanguageLeftovers::purge( true, $this->db )['error'] );
            $this->assertSame( $complete, $this->state(), "$which $n: the next run finishes" );
        }
        $this->assertGreaterThan( $which === 'failRead' ? 30 : 10, $n, 'every one was made to fail' );
        $this->assertLessThan( 500, $n );
    }

    /** LP-09: MongoDB answers a failed read with an empty array */
    public function testAFailedReadOnMongoDBRemovesNothing()
    {
        $this->germanObject();
        $this->db->query( 'DELETE FROM ezcontent_language WHERE id=4' );
        eZContentLanguage::expireCache();
        for ( $n = 0; $n < 200; $n++ )
        {
            $mongo = new expContentLanguagePlacesTestMongo( $this->db, $n );
            $done = expContentLanguageLeftovers::purge( true, $mongo );
            $this->assertSame( array(), $mongo->writes, "read $n" );
            if ( $n > 0 && $mongo->reads < $n )
                break;
            $this->assertSame( $n > 0, $done['error'] !== null, "read $n" );
        }
        $this->assertGreaterThan( 30, $n );
    }

    /** LP-10 */
    public function testAVersionWithoutAnObjectIsRemoved()
    {
        $this->leftovers();
        $dry = expContentLanguageLeftovers::purge( false, $this->db );
        $this->assertSame( 1, $dry['changes']['versions without an object removed'] );
        $this->assertSame( array( 10 => 1 ), $dry['objects'] );
        $this->assertSame( 1, $this->value( 'SELECT COUNT(*) FROM ezcontentobject_version WHERE contentobject_id = 99' ) );
        $this->assertSame( $dry, expContentLanguageLeftovers::purge( true, $this->db ) );
        $this->assertSame( 0, $this->value( 'SELECT COUNT(*) FROM ezcontentobject_version WHERE contentobject_id = 99' ) );
    }
}
