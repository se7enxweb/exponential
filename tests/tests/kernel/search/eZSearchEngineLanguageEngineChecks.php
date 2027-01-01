<?php
/**
 * The words in the index of the built-in search engine are stored with the language of their field where the table has
 * the column language_mask, as in a database shared with Exponential Platform. The checks run on every engine the same
 * way: SQLite (eZSearchEngineLanguageSqliteTest), MySQL and PostgreSQL (eZSearchEngineLanguageDatabaseTest), MongoDB
 * (eZSearchEngineLanguageMongoDBTest).
 *
 *  WL-1 each word has the bit of its language, the main language of an always available object also 1; a word in a
 *       language without a bit has 0
 *  WL-2 "always available" and the main language changed: the object is indexed again
 *  WL-3 the same with delayed indexing: one entry for the cronjob, and the words stay as they are until it runs
 *  WL-4 a table without the column: the statement is the one without the language, and a change indexes nothing (SQL)
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/classes/migration/expMigrationRunnerEngineChecks.php';

trait eZSearchEngineLanguageEngineChecks
{
    use expMigrationRunnerEngineChecks;

    /** An always available page in English (main language), German and a language without a bit */
    private function fillPage()
    {
        foreach ( array( 'ezcobj_state_link' => 'contentobject_id', 'ezsearch_object_word_link' => 'contentobject_id', 'ezcontentobject_attribute' => 'contentobject_id', 'ezcontentobject_name' => 'contentobject_id',
                         'ezcontentobject_version' => 'contentobject_id', 'ezcontentobject_tree' => 'contentobject_id', 'ezcontentobject' => 'id', 'ezcontentclass_attribute' => 'contentclass_id', 'ezcontentclass' => 'id' ) as $table => $column )
            $this->assertNotFalse( eZDB::instance()->query( "DELETE FROM $table WHERE $column = 9100" ) );
        eZDB::instance()->query( "DELETE FROM ezpending_actions WHERE param = '9100'" );
        if ( !eZContentLanguage::fetchByLocale( 'ger-DE' ) )
            eZContentLanguage::addLanguage( 'ger-DE', 'Deutsch' );
        unset( $GLOBALS['eZContentLanguageList'], $GLOBALS['eZContentLanguageMask'] );
        $english = (int)eZContentLanguage::idByLocale( 'eng-US' );
        $german = (int)eZContentLanguage::idByLocale( 'ger-DE' );
        $mask = $english | $german | 1;
        $main = $english | 1;
        $names = serialize( array( 'eng-US' => 'Page', 'always-available' => 'eng-US' ) );
        $sql = array( "INSERT INTO ezcontentclass ( id, version, identifier, contentobject_name, initial_language_id, language_mask, serialized_name_list ) VALUES ( 9100, 0, 'word_page', '<title>', $english, $main, '$names' )",
                      "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, placement, can_translate, is_searchable, serialized_name_list ) VALUES ( 9101, 0, 9100, 'title', 'ezstring', 1, 1, 1, '$names' )",
                      "INSERT INTO ezcontentobject ( id, contentclass_id, current_version, initial_language_id, language_mask, modified, published, name, owner_id, remote_id, section_id, status ) VALUES ( 9100, 9100, 1, $english, $mask, 5, 5, 'apple', 14, 'word-page', 1, 1 )",
                      "INSERT INTO ezcontentobject_version ( id, contentobject_id, version, creator_id, created, modified, status, initial_language_id, language_mask ) VALUES ( 9100, 9100, 1, 14, 5, 5, 1, $english, $mask )",
                      "INSERT INTO ezcontentobject_tree ( node_id, main_node_id, parent_node_id, contentobject_id, contentobject_version, contentobject_is_published, path_string, path_identification_string, depth, is_hidden, is_invisible, modified_subnode, priority, remote_id, sort_field, sort_order ) VALUES ( 9100, 9100, 2, 9100, 1, 1, '/1/2/9100/', 'apple', 2, 0, 0, 5, 0, 'word-node', 1, 1 )" );
        foreach ( array( array( 9111, 'eng-US', $main, 'apple www.pear.example 7' ), array( 9112, 'ger-DE', $german, 'birne' ), array( 9113, 'gsw-CH', 0, 'chriesi' ) ) as $field )
        {
            list( $id, $code, $language, $text ) = $field;
            $sql[] = "INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, data_type_string, data_text, language_code, language_id, attribute_original_id, sort_key_int, sort_key_string ) VALUES ( $id, 1, 9100, 9101, 'ezstring', '$text', '$code', $language, 0, 0, '' )";
            $sql[] = "INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, language_id, name ) VALUES ( 9100, 1, '$code', '$code', $language, '$text' )";
        }
        foreach ( $sql as $statement )
            $this->assertNotFalse( eZDB::instance()->query( $statement ), $statement );
        eZContentObject::clearCache();
        $this->forgetColumn();
        return array( $english, $german );
    }

    private function forgetColumn()
    {
        $property = new ReflectionProperty( 'eZSearchEngine', 'storesLanguage' );
        if ( PHP_VERSION_ID < 80100 )
            $property->setAccessible( true );
        $property->setValue( null, array() );
    }

    /** Gives the table the column of the Platform; the databases of a test class may have it already */
    private function addColumn()
    {
        if ( eZDB::instance()->databaseName() !== 'mongo' && !expUpgradeCatalog::hasColumn( eZDB::instance(), 'ezsearch_object_word_link', 'language_mask' ) )
            $this->assertNotFalse( eZDB::instance()->query( 'ALTER TABLE ezsearch_object_word_link ADD language_mask BIGINT DEFAULT 0 NOT NULL' ) );
        $this->forgetColumn();
    }

    private function index()
    {
        $engine = new eZSearchEngine();
        $engine->removeObjectById( 9100 );
        $this->assertTrue( $engine->addObject( eZContentObject::fetch( 9100 ) ) );
    }

    /** @return array word => language_mask, in the order of the text */
    private function words()
    {
        $words = array();
        foreach ( eZDB::instance()->arrayQuery( 'SELECT * FROM ezsearch_object_word_link WHERE contentobject_id = 9100 ORDER BY placement' ) as $row )
        {
            $word = eZDB::instance()->arrayQuery( 'SELECT word FROM ezsearch_word WHERE id = ' . (int)$row['word_id'] );
            $words[$word[0]['word']] = (int)$row['language_mask'];
        }
        return $words;
    }

    /** A setting of site.ini [SearchSettings] during $do */
    private function withDelayedIndexing( $value, callable $do )
    {
        $ini = eZINI::instance( 'site.ini' );
        $before = $ini->variable( 'SearchSettings', 'DelayedIndexing' );
        $ini->setVariable( 'SearchSettings', 'DelayedIndexing', $value );
        try
        {
            return $do();
        }
        finally
        {
            $ini->setVariable( 'SearchSettings', 'DelayedIndexing', $before );
        }
    }

    private function pending()
    {
        return array_column( eZDB::instance()->arrayQuery( "SELECT action FROM ezpending_actions WHERE param = '9100'" ), 'action' );
    }

    /** WL-1 */
    public function testEachWordHasItsLanguage()
    {
        list( $english, $german ) = $this->fillPage();
        $this->addColumn();
        $this->index();
        $words = $this->words();
        $this->assertSame( $english | 1, $words['apple'] );
        $this->assertSame( $english | 1, $words['7'] );
        $this->assertSame( $german, $words['birne'] );
        $this->assertSame( 0, $words['chriesi'] );
        $this->assertSame( array( $english | 1, $german, 0 ), array_values( array_unique( array_values( $words ) ) ), 'the order of the words stays' );
    }

    /** WL-2 */
    public function testAChangeOfTheAlwaysAvailableLanguage()
    {
        list( $english, $german ) = $this->fillPage();
        $this->addColumn();
        $this->index();
        $this->withDelayedIndexing( 'disabled', function () use ( $english, $german ) {
            eZContentOperationCollection::updateAlwaysAvailable( 9100, false );
            $words = $this->words();
            $this->assertSame( array( $english, $german, 0 ), array( $words['apple'], $words['birne'], $words['chriesi'] ), 'switched off' );

            eZContentOperationCollection::updateAlwaysAvailable( 9100, true );
            $words = $this->words();
            $this->assertSame( array( $english | 1, $german, 0 ), array( $words['apple'], $words['birne'], $words['chriesi'] ), 'switched on' );

            eZContentOperationCollection::updateInitialLanguage( 9100, $german );
            $words = $this->words();
            $this->assertSame( array( $english, $german | 1, 0 ), array( $words['apple'], $words['birne'], $words['chriesi'] ), 'another main language' );
        } );
        $this->assertSame( array(), $this->pending() );
    }

    /** WL-3 */
    public function testDelayedIndexing()
    {
        list( $english ) = $this->fillPage();
        $this->addColumn();
        $this->index();
        $this->withDelayedIndexing( 'enabled', function () {
            eZContentOperationCollection::updateAlwaysAvailable( 9100, false );
        } );
        $this->assertSame( array( 'index_object' ), $this->pending() );
        $this->assertSame( $english | 1, $this->words()['apple'] );
    }
}
