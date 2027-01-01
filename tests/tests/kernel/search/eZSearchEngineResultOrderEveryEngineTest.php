<?php
/**
 * The order of the built-in search engine's results (site.ini [SearchSettings] DefaultSortOrder), the same on every
 * database: SQLite in memory, or with EXP_LANGUAGE_TEST_DSN MySQL, PostgreSQL, Oracle or MongoDB (see
 * ../classes/contentmodel/fixtures/language_test_database.php).
 *
 *  RO-01 - All search words in the title come first, then the search text word after word, then the rest; the newest
 *          change first within each
 *  RO-02 - The title is what the class makes the object name of, whatever the attribute is called
 *  RO-03 - Page by page every object comes once, in the same order as in one list; the count does not change
 *  RO-04 - The phrase is the exact one: four words with another one in between, or in another order, are none; a word
 *          may come twice in it; the quotes of a search do not matter
 *  RO-05 - A word too frequent to be searched for does not keep a title from being one, and its place in the phrase counts
 *  RO-06 - DefaultSortOrder=date is the order as before; an order asked for is always the one given, also "score"
 *  RO-07 - A wildcard counts as one word of the title
 *  RO-08 - A search leaves no temporary table behind, and one for a single order makes none for the rank
 *  RO-09 - Name patterns and sort arrays (no database)
 *  RO-10 - A filter that leaves out most of the objects does not change the order of the others, page by page
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/search/eZSearchEngineResultOrderEveryEngineTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/../classes/contentmodel/fixtures/own_cache_directory.php';
require_once __DIR__ . '/../classes/contentmodel/fixtures/language_test_database.php';

class eZSearchEngineResultOrderTestDB extends expLanguageTestDriver
{
    use expLanguageTestLog;

    /** @var string[] the temporary tables made and dropped; the drivers do it in ways of their own */
    public $made = array();
    public $dropped = array();

    function createTempTable( $createTableQuery = '', $server = self::SERVER_SLAVE )
    {
        $this->made[] = preg_replace( '/^.*(ezsearch_tmp_\w+).*$/is', '$1', $createTableQuery );
        return parent::createTempTable( $createTableQuery, $server );
    }

    function dropTempTableList( $tableList, $server = self::SERVER_SLAVE )
    {
        $this->dropped = array_merge( $this->dropped, array_values( $tableList ) );
        return parent::dropTempTableList( $tableList, $server );
    }
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class eZSearchEngineResultOrderEveryEngineTest extends PHPUnit\Framework\TestCase
{
    use expContentLanguageOwnCacheDirectory;

    /** class id => name pattern, and class attribute id => identifier */
    const CLASSES = array( 1 => array( '<title>', array( 11 => 'title', 12 => 'body' ) ),
                           2 => array( '<short_name|name>', array( 21 => 'name', 22 => 'short_name', 23 => 'title' ) ) );

    private $db;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        if ( expLanguageTestDatabase::missing() !== null )
            $this->markTestSkipped( expLanguageTestDatabase::missing() );
        $this->useOwnCacheDirectory();
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'DefaultSortOrder', 'relevance' );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'EnableWildcard', 'false' );
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        $this->db = expLanguageTestDatabase::create( 'eZSearchEngineResultOrderTestDB' );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        eZDB::setInstance( $this->db );
        $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( 2, 'eng-US', 'eng-US', 0 )" );
        eZContentLanguage::expireCache();
        eZContentLanguage::setPrioritizedLanguages( array( 'eng-US' ) );
        foreach ( self::CLASSES as $classID => list( $pattern, $attributes ) )
        {
            $this->db->query( "INSERT INTO ezcontentclass ( id, version, identifier, contentobject_name, serialized_name_list, initial_language_id, language_mask ) VALUES ( $classID, 0, 'c$classID', '$pattern', 'a:0:{}', 2, 3 )" );
            foreach ( $attributes as $id => $identifier )
                $this->db->query( "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, is_searchable, serialized_name_list ) VALUES ( $id, 0, $classID, '$identifier', 'ezstring', 1, 'a:0:{}' )" );
        }
        // a word of every object is too frequent to be searched for: one without the words of the tests
        $this->page( 90, 1, array( 11 => 'Something', 12 => 'else' ), 'Something' );
    }

    protected function tearDown(): void
    {
        $this->removeOwnCacheDirectory();
    }

    private function onMongoDB()
    {
        return $this->db->databaseName() === 'mongo';
    }

    /**
     * A published page with its words in the index, as the engine puts them there.
     *
     * @param int $id also its age: published at 1000 + id
     * @param int $modified
     * @param array $texts class attribute id => text
     * @param string $name the object name
     */
    private function page( $id, $modified, array $texts, $name, $classID = 1 )
    {
        $published = 1000 + $id;
        $node = 100 + $id;
        $this->db->query( "INSERT INTO ezcontentobject ( id, contentclass_id, current_version, initial_language_id, language_mask, modified, published, name, owner_id, remote_id, section_id, status ) VALUES ( $id, $classID, 1, 2, 3, $modified, $published, '$name', 14, 'o$id', 1, 1 )" );
        $this->db->query( "INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, language_id, name ) VALUES ( $id, 1, 'eng-US', 'eng-US', 3, '$name' )" );
        $this->db->query( "INSERT INTO ezcontentobject_tree ( node_id, main_node_id, parent_node_id, contentobject_id, contentobject_version, contentobject_is_published, path_string, path_identification_string, depth, is_hidden, is_invisible, modified_subnode, priority, remote_id, sort_field, sort_order ) VALUES ( $node, $node, 2, $id, 1, 1, '/1/2/$node/', 'p$id', 2, 0, 0, $modified, 0, 'n$id', 1, 1 )" );
        $words = array();
        foreach ( $texts as $attributeID => $text )
        {
            if ( $this->onMongoDB() ) // it searches the texts themselves
                $this->db->query( "INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, data_type_string, data_text, language_code, language_id ) VALUES ( " . ( $id * 100 + $attributeID ) . ", 1, $id, $attributeID, 'ezstring', '$text', 'eng-US', 3 )" );
            foreach ( explode( ' ', ( new eZSearchEngine() )->normalizeText( $text, true ) ) as $word )
                $words[] = array( 'Word' => $word, 'ContentClassAttributeID' => $attributeID, 'identifier' => '', 'integer_value' => 0 );
        }
        if ( $this->onMongoDB() )
            return;
        $engine = new eZSearchEngine();
        $object = new eZContentObject( array( 'id' => $id, 'contentclass_id' => $classID, 'section_id' => 1, 'published' => $published ) );
        $engine->indexWords( $object, $words, $engine->buildWordIDArray( array_keys( array_flip( array_column( $words, 'Word' ) ) ) ) );
    }

    /** @return int[] the object ids in the order of the results */
    private function search( $text, array $params = array(), &$count = null )
    {
        $result = ( new eZSearchEngine() )->search( $text, $params + array( 'SearchLimit' => 50, 'Limitation' => array() ) );
        $count = (int)$result['SearchCount'];
        $ids = array();
        foreach ( $result['SearchResult'] as $node )
            $ids[] = (int)$node->attribute( 'contentobject_id' );
        return $ids;
    }

    /** Six pages with "content" and "language", the best ones changed the longest time ago */
    private function sixPages()
    {
        $this->page( 1, 9006, array( 11 => 'News', 12 => 'a language for the content' ), 'News' );
        $this->page( 2, 9005, array( 11 => 'Content', 12 => 'one language' ), 'Content' );
        $this->page( 3, 9004, array( 11 => 'Install', 12 => 'pick the content language here' ), 'Install' );
        $this->page( 4, 9003, array( 11 => 'Setup', 12 => 'the content language' ), 'Setup' );
        $this->page( 5, 9002, array( 11 => 'Language of the content', 12 => 'text' ), 'Language of the content' );
        $this->page( 6, 9001, array( 11 => 'Content language', 12 => 'text' ), 'Content language' );
        $this->page( 7, 9999, array( 11 => 'Language only', 12 => 'text' ), 'Language only' );
    }

    /** RO-01 */
    public function testTitleThenPhraseThenDate()
    {
        $this->sixPages();
        $this->assertSame( array( 5, 6, 3, 4, 1, 2 ), $this->search( 'content language', array(), $count ) );
        $this->assertSame( 6, $count );
        $this->assertSame( array( 5, 6, 3, 4, 1, 2 ), $this->search( 'CONTENT  Language' ) );
        $this->assertSame( array( 5, 6, 1, 2, 3, 4 ), $this->search( 'language content' ), 'nobody has this phrase' );
        // one word: the title, then the date
        $this->assertSame( array( 2, 5, 6, 1, 3, 4 ), $this->search( 'content' ) );
    }

    /** RO-02 */
    public function testTheTitleIsWhatTheNameIsMadeOf()
    {
        $this->page( 1, 9009, array( 11 => 'Other', 12 => 'red apple' ), 'Other' );
        $this->page( 2, 9001, array( 21 => 'Red Apple', 23 => 'x' ), 'Red Apple', 2 );
        $this->page( 3, 9002, array( 21 => 'long', 22 => 'Apple red' ), 'Apple red', 2 );
        $this->page( 4, 9003, array( 21 => 'Pear', 23 => 'red apple' ), 'Pear', 2 );
        $this->assertSame( array( 3, 2, 1, 4 ), $this->search( 'red apple' ), 'title of class 2 is an attribute like any other' );
    }

    /** RO-03 */
    public function testPages()
    {
        for ( $i = 1; $i <= 23; ++$i )
            $this->page( $i, $i % 3 ? 9000 : 9100, array( 11 => $i % 5 ? 'Page' : 'Blue sea', 12 => $i % 4 ? 'blue sea' : 'sea blue' ), $i % 5 ? 'Page' : 'Blue sea' );
        $all = $this->search( 'blue sea', array(), $count );
        $this->assertSame( 23, $count );
        $this->assertCount( 23, array_unique( $all ) );
        $this->assertSame( array( 15, 20, 10, 5, 21, 18 ), array_slice( $all, 0, 6 ), 'the last change, then the newer object' );
        $this->assertSame( array( 16, 8, 4 ), array_slice( $all, -3 ) );
        $pages = array();
        for ( $offset = 0; $offset < 25; $offset += 5 )
        {
            $pages = array_merge( $pages, $this->search( 'blue sea', array( 'SearchOffset' => $offset, 'SearchLimit' => 5 ), $count ) );
            $this->assertSame( 23, $count );
        }
        $this->assertSame( $all, $pages );
    }

    /** RO-10 */
    public function testAFilterThatLeavesMostOfThemOut()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'StopWordThresholdValue', '1000' );
        for ( $i = 1; $i <= 120; ++$i )
            $this->page( 100 + $i, 9000 + $i, array( 11 => $i % 2 ? 'Page' : 'Blue sea', 12 => 'blue sea' ), $i % 2 ? 'Page' : 'Blue sea' );
        $nodes = array( 201, 202, 203, 204, 320 );
        $this->assertSame( array( 220, 104, 102, 103, 101 ), $this->search( 'blue sea', array( 'SearchSubTreeArray' => $nodes ) ) );
        $this->assertSame( array( 102, 103 ), $this->search( 'blue sea', array( 'SearchSubTreeArray' => $nodes, 'SearchOffset' => 2, 'SearchLimit' => 2 ) ) );
    }

    /** RO-04 */
    public function testThePhraseIsTheExactOne()
    {
        $this->page( 1, 9001, array( 12 => 'how many green doors' ), 'x' );
        $this->page( 2, 9005, array( 12 => 'how many big green doors' ), 'x' );
        $this->page( 3, 9004, array( 12 => 'green doors how many' ), 'x' );
        // every pair of neighbours is there, the phrase is not
        $this->page( 4, 9006, array( 12 => 'how many x many green x green doors' ), 'x' );
        $this->assertSame( array( 1, 4, 2, 3 ), $this->search( 'how many green doors' ) );
        $this->page( 5, 9001, array( 12 => 'a day by day plan' ), 'x' );
        $this->page( 6, 9002, array( 12 => 'by day the day' ), 'x' );
        $this->assertSame( array( 5, 6 ), $this->search( 'day by day' ) );
        if ( !$this->onMongoDB() ) // where a search with quotes looks for the quotes too
            $this->assertSame( array( 1, 4, 2, 3 ), $this->search( '"how many" green doors' ), 'the whole text is the phrase' );
    }

    /** RO-05 */
    public function testFrequentWords()
    {
        if ( $this->onMongoDB() )
            $this->markTestSkipped( 'MongoDB leaves no word out' );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'StopWordThresholdValue', '3' );
        $this->page( 1, 9001, array( 11 => 'State art', 12 => 'of the' ), 'State art' );
        $this->page( 2, 9002, array( 11 => 'One', 12 => 'state of the art' ), 'One' );
        $this->page( 3, 9003, array( 11 => 'Two', 12 => 'the art of state' ), 'Two' );
        for ( $i = 4; $i < 12; ++$i )
            $this->page( $i, 9000 + $i, array( 11 => 'More', 12 => 'of the' ), 'More' );
        $this->assertSame( array( 1, 2, 3 ), $this->search( 'state of the art' ) );
        $result = ( new eZSearchEngine() )->search( 'state of the art', array( 'Limitation' => array() ) );
        $words = array_map( 'strval', array_column( $result['StopWordArray'], 'word' ) );
        sort( $words );
        $this->assertSame( array( 'of', 'the' ), $words );
        $this->assertSame( array(), $this->search( 'of the' ), 'nothing left to search for' );
    }

    /** RO-06 */
    public function testTheOrderOfBeforeAndOrdersAskedFor()
    {
        $this->sixPages();
        $byName = array( 'SortArray' => array( array( 'modified', true ) ) );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'DefaultSortOrder', 'date' );
        $this->assertSame( array( 5, 6, 3, 4, 1, 2 ), $this->search( 'content language', array( 'SortArray' => array( array( 'score', false ) ) ) ) );
        $this->assertSame( array( 5, 6, 3, 4, 1, 2 ), $this->search( 'content language', array( 'SortArray' => array( 'relevance', true ) ) ) );
        if ( $this->onMongoDB() ) // it knows no order but the relevance
        {
            $found = $this->search( 'content language' );
            sort( $found );
            $this->assertSame( array( 1, 2, 3, 4, 5, 6 ), $found );
            return;
        }
        $this->assertSame( array( 1, 2, 3, 4, 5, 6 ), $this->search( 'content language' ), 'the oldest publication first' );
        $this->assertSame( array( 6, 5, 4, 3, 2, 1 ), $this->search( 'content language', $byName ) );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'DefaultSortOrder', 'relevance' );
        $this->assertSame( array( 6, 5, 4, 3, 2, 1 ), $this->search( 'content language', $byName ) );
        $this->assertSame( array( 6, 5, 4, 3, 2, 1 ), $this->search( 'content language', array( 'SortArray' => array( 'published', false ) ) ) );
        // without words: by date, with nothing to rank
        $this->assertSame( array( 7, 1, 2, 3, 4, 5, 6, 90 ), $this->search( '', array( 'AllowEmptySearch' => true, 'SearchSectionID' => 1, 'SortArray' => array( array( 'score', false ) ) ) ) );
        $this->assertSame( array( 1, 2, 3, 4, 5, 6, 7, 90 ), $this->search( '', array( 'AllowEmptySearch' => true, 'SearchSectionID' => 1 ) ), 'as before' );
    }

    /** RO-07 */
    public function testWildcards()
    {
        if ( $this->onMongoDB() )
            $this->markTestSkipped( 'MongoDB has no wildcards' );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'EnableWildcard', 'true' );
        $this->sixPages();
        $this->assertSame( array( 5, 6, 1, 2, 3, 4 ), $this->search( 'content langu*' ) );
        $this->assertSame( array( 7, 5, 6, 1, 2, 3, 4 ), $this->search( 'langu*' ) );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'StopWordThresholdValue', '3' );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'StopWordThresholdPercent', '90' );
        $this->assertSame( array( 2, 5, 6, 1, 3, 4 ), $this->search( 'content langu*' ), 'words of a wildcard too frequent to be searched for' );
    }

    /** RO-08 */
    public function testNoTemporaryTableIsLeft()
    {
        if ( $this->onMongoDB() )
            $this->markTestSkipped( 'MongoDB makes no temporary tables' );
        $this->sixPages();
        foreach ( array( array( 'content language', array(), 3 ), array( 'content language', array( 'SortArray' => array( array( 'name', true ) ) ), 2 ),
                         array( 'content nowhere', array(), 1 ) ) as list( $text, $params, $tables ) )
        {
            $this->db->made = $this->db->dropped = array();
            $this->search( $text, $params );
            $this->assertCount( $tables, array_unique( $this->db->made ), $text );
            $this->assertSame( $this->db->made, $this->db->dropped, $text );
        }
    }

    /** RO-09 */
    public function testNamePatternsAndSortArrays()
    {
        $this->assertSame( array( 'title' ), eZSearchEngine::namePatternIdentifiers( '<title>' ) );
        $this->assertSame( array( 'short_name', 'name', 'number' ), eZSearchEngine::namePatternIdentifiers( 'Page <short_name|name> (<number>)' ) );
        $this->assertSame( array( 'title', 'first', 'last' ), eZSearchEngine::namePatternIdentifiers( '<title|(<first> <last>)>' ) );
        $this->assertSame( array(), eZSearchEngine::namePatternIdentifiers( null ) );
        foreach ( array( array( 'score', false ), array( array( 'relevance', true ) ), array( array( 'name', true ), array( 'score', false ) ) ) as $sort )
            $this->assertTrue( eZSearchEngine::sortsByRelevance( $sort ), json_encode( $sort ) );
        foreach ( array( array(), false, null, array( 'name', true ), array( array( 'modified', false ) ), array( array() ) ) as $sort )
            $this->assertFalse( eZSearchEngine::sortsByRelevance( $sort ), json_encode( $sort ) );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'DefaultSortOrder', 'unknown' );
        $this->assertSame( 'relevance', eZSearchEngine::defaultSortOrder() );
        ezpINIHelper::setINISetting( 'site.ini', 'SearchSettings', 'DefaultSortOrder', 'date' );
        $this->assertSame( 'date', eZSearchEngine::defaultSortOrder() );
    }
}
