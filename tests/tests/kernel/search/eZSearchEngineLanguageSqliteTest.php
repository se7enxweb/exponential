<?php
/**
 * The language of the words in the search index on SQLite in process: a SQLite file under var/tmp with the kernel schema of
 * kernel/sql/sqlite/schema.sql and the clean data, removed afterwards. No server and no installation's database.
 * The checks WL-1 to WL-3 of eZSearchEngineLanguageEngineChecks, and WL-4.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/eZSearchEngineLanguageEngineChecks.php';

/** Notes the statements that write words */
class eZSearchEngineLanguageSqliteTestDB extends eZSQLite3DB
{
    public $written = array();

    public function query( $sql, $server = false )
    {
        if ( strpos( $sql, 'INSERT INTO ezsearch_object_word_link' ) !== false )
            $this->written[] = $sql;
        return parent::query( $sql, $server );
    }
}

/** A database whose words are written one by one; it runs nothing */
class eZSearchEngineLanguageOneByOneDB extends eZNullDB
{
    public $written = array();

    public function databaseName()
    {
        return 'one by one';
    }

    public function query( $sql, $server = false )
    {
        $this->written[] = preg_replace( '/\s+/', ' ', trim( $sql ) );
        return true;
    }
}

class eZSearchEngineLanguageSqliteTest extends PHPUnit\Framework\TestCase
{
    use eZSearchEngineLanguageEngineChecks;

    const COLUMNS = 'word_id, contentobject_id, frequency, placement, next_word_id, prev_word_id, contentclass_id, contentclass_attribute_id, published, section_id, identifier, integer_value';

    /** @var eZSearchEngineLanguageSqliteTestDB|null */
    private $db;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->db = new eZSearchEngineLanguageSqliteTestDB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->runnerDir() . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->runnerBegin( $this->db );
        foreach ( array( 'schema.sql', 'cleandata.sql' ) as $sql )
            $this->assertNotFalse( $this->db->insertFile( self::runnerRoot() . '/kernel/sql/sqlite', $sql, false ), "kernel/sql/sqlite/$sql loads" );
        $this->db->written = array();
    }

    protected function tearDown(): void
    {
        $this->forgetColumn();
        if ( $this->db )
            $this->db->close();
        $this->runnerEnd();
    }

    /** WL-4 */
    public function testWithoutTheColumnNothingChanges()
    {
        $this->fillPage();
        $this->index();
        $ids = array_column( $this->db->arrayQuery( 'SELECT id, word FROM ezsearch_word' ), 'id', 'word' );
        $rows = $this->db->arrayQuery( 'SELECT * FROM ezsearch_object_word_link WHERE contentobject_id = 9100 ORDER BY placement' );
        $this->assertArrayNotHasKey( 'language_mask', $rows[0] );
        $this->assertSame( $ids['apple'], $rows[0]['word_id'] );
        $values = array();
        foreach ( $rows as $i => $row )
            $values[] = " ( '{$row['word_id']}', '9100', '0', '$i', '" . ( isset( $rows[$i + 1] ) ? $rows[$i + 1]['word_id'] : 0 ) . "', '" . ( $i ? $rows[$i - 1]['word_id'] : 0 )
                      . "', '9100', '9101', '5', '1', '{$row['identifier']}', '{$row['integer_value']}' ) ";
        $this->assertSame( array( 'INSERT INTO ezsearch_object_word_link ( ' . self::COLUMNS . ' ) VALUES ' . implode( ', ', $values ) ), $this->db->written );

        $this->db->written = array();
        $this->withDelayedIndexing( 'enabled', function () { eZContentOperationCollection::updateAlwaysAvailable( 9100, false ); } );
        $this->withDelayedIndexing( 'disabled', function () { eZContentOperationCollection::updateAlwaysAvailable( 9100, true ); } );
        $this->assertSame( array(), $this->pending() );
        $this->assertSame( array(), $this->db->written );
    }

    /** WL-4 */
    public function testWithoutTheColumnOneByOne()
    {
        $db = new eZSearchEngineLanguageOneByOneDB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => 'none', 'use_slave_server' => false,
                                                             'slave_server' => '', 'slave_port' => false, 'slave_user' => '', 'slave_password' => '', 'slave_database' => '',
                                                             'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => false, 'builtin_encoding' => false,
                                                             'connect_retries' => 0, 'use_persistent_connection' => false, 'show_errors' => false ) );
        $object = new eZContentObject( array( 'id' => 5, 'contentclass_id' => 6, 'section_id' => 1, 'published' => 7 ) );
        eZDB::setInstance( $db );
        try
        {
            ( new eZSearchEngine() )->indexWords( $object, array( array( 'Word' => 'apple', 'ContentClassAttributeID' => 8, 'identifier' => 'title', 'integer_value' => 0, 'language_mask' => 3 ) ), array( 'apple' => 9 ) );
        }
        finally
        {
            eZDB::setInstance( $this->db );
        }
        $this->assertSame( array( 'INSERT INTO ezsearch_object_word_link ( ' . self::COLUMNS . " ) VALUES ( '9', '5', '0', '0', '0', '0', '6', '8', '7', '1', 'title', '0' )" ), $db->written );
    }
}
