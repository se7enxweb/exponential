<?php
/**
 * What creating, translating, publishing, copying and removing content asks and writes in an installation without extra
 * languages (expExtraLanguage): the numbers of statements and the rows are those of the kernel before these languages
 * existed. The test uses nothing newer, so it runs on both; the numbers were recorded on the older one. Everything is
 * done once before it is counted, so that no step pays for filling the caches of the user and of the classes. SQLite in
 * memory with the tables of kernel/sql/sqlite/schema.sql.
 *
 *  CS-01  the numbers of statements
 *  CS-02  the languages in the rows
 *
 * A change that needs another statement on purpose changes the number here and says why.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentmodel/expContentStatementCountTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** SQLite that records its statements */
class expContentStatementCountTestDB extends eZSQLite3DB
{
    public $log = array();

    function query( $sql, $server = false )
    {
        $this->log[] = $sql;
        return parent::query( $sql, $server );
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->log[] = $sql;
        return parent::arrayQuery( $sql, $params, $server );
    }
}

/** may do everything */
class expContentStatementCountTestUser extends eZUser
{
    function hasAccessTo( $module, $function = false )
    {
        return array( 'accessWord' => 'yes' );
    }

    function isAnonymous()
    {
        return true;
    }
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expContentStatementCountTest extends PHPUnit\Framework\TestCase
{
    /** step => number of statements */
    const COUNTS = array(
        // one more than before: the default states are read for every new object, see expObjectDefaultStatesTest
        'create' => 29,
        'publish' => 53,
        'translate ger-DE' => 26,
        'translate fre-FR' => 26,
        'publish ger-DE' => 73,
        'publish fre-FR' => 83,
        'new version' => 20,
        'read' => 4,
        'copy all versions' => 153,
        'copy' => 67,
        'remove translation' => 17,
        'remove version' => 13,
        'purge' => 43,
    );

    /** @var expContentStatementCountTestDB */
    private $db;

    private $counts = array();

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        $GLOBALS['eZUserGlobalInstance_'] = new expContentStatementCountTestUser( array( 'contentobject_id' => 14, 'login' => 'admin' ) );
        $this->db = new expContentStatementCountTestDB( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => ':memory:',
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        foreach ( explode( ";\n", (string)file_get_contents( 'kernel/sql/sqlite/schema.sql' ) ) as $sql )
            if ( preg_match( '/^\s*CREATE /im', $sql ) )
                $this->db->query( $sql );
        eZDB::setInstance( $this->db );
        foreach ( array( 2 => 'eng-US', 4 => 'ger-DE', 8 => 'fre-FR' ) as $id => $code )
            $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( $id, '$code', '$code', 0 )" );
        $name = serialize( array( 'eng-US' => 'Page', 'always-available' => 'eng-US' ) );
        $this->db->query( "INSERT INTO ezcontentclass ( id, version, identifier, contentobject_name, initial_language_id, language_mask, serialized_name_list ) VALUES ( 90, 0, 'page', '<title>', 2, 3, '$name' )" );
        foreach ( array( 501 => array( 'title', 1 ), 502 => array( 'code', 0 ) ) as $id => $attribute )
            $this->db->query( "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, placement, can_translate, serialized_name_list )
                               VALUES ( $id, 0, 90, '$attribute[0]', 'ezstring', $id, $attribute[1], '$name' )" );
        eZContentLanguage::expireCache();
        eZContentLanguage::setPrioritizedLanguages( array( 'ger-DE', 'eng-US', 'fre-FR' ) );
        eZContentLanguage::fetchList();
    }

    protected function tearDown(): void
    {
        // the list of languages is in a file too, which the next test would read
        eZContentLanguage::expireCache();
    }

    /** One step as in a request of its own: no object is in memory */
    private function step( $name, callable $do )
    {
        eZContentObject::clearCache();
        foreach ( array( 'eZContentObjectVersionCache', 'eZContentObjectContentObjectCache', 'eZContentObjectDataMapCache' ) as $cache )
            unset( $GLOBALS[$cache] );
        $before = count( $this->db->log );
        $result = $do();
        $this->counts[$name] = count( $this->db->log ) - $before;
        return $result;
    }

    private function publish( $id, $version )
    {
        eZContentOperationCollection::copyTranslations( $id, $version );
        eZContentOperationCollection::setVersionStatus( $id, $version, eZContentObjectVersion::STATUS_PUBLISHED );
        eZContentOperationCollection::updateNontranslatableAttributes( $id, $version );
        eZContentOperationCollection::setObjectStatusPublished( $id, $version );
    }

    /** @return int the id of an object in three languages, with a draft and old versions */
    private function work()
    {
        $id = $this->step( 'create', function () {
            $object = eZContentClass::fetch( 90 )->instantiateIn( 'eng-US', 14, 1 );
            $object->setAlwaysAvailableLanguageID( 2 );
            return (int)$object->attribute( 'id' );
        } );
        $this->step( 'publish', function () use ( $id ) { $this->publish( $id, 1 ); } );
        foreach ( array( 'ger-DE' => 2, 'fre-FR' => 3 ) as $code => $number )
            $this->step( "translate $code", function () use ( $id, $code ) { eZContentObject::fetch( $id )->createNewVersionIn( $code, 'eng-US' ); } );
        foreach ( array( 'ger-DE' => 2, 'fre-FR' => 3 ) as $code => $number )
            $this->step( "publish $code", function () use ( $id, $number ) { $this->publish( $id, $number ); } );
        $this->step( 'new version', function () use ( $id ) { eZContentObject::fetch( $id )->createNewVersionIn( 'ger-DE' ); } );
        $this->step( 'read', function () use ( $id ) {
            $object = eZContentObject::fetch( $id );
            $this->assertSame( array( 'ger-DE', 'eng-US', 'fre-FR' ), $object->availableLanguages() );
            $this->assertCount( 3, $object->allLanguages() );
            $this->assertSame( 'ger-DE', $object->currentLanguage() );
            $object->dataMap();
            $object->canRemoveTranslation( 8 );
            $object->versions( true, array( 'conditions' => array( 'language_code' => 'fre-FR' ) ) );
            eZContentObjectVersion::fetchLatestUserDraft( $id, 14, 4 );
        } );
        $copy = $this->step( 'copy all versions', function () use ( $id ) { return (int)eZContentObject::fetch( $id )->copy( true )->attribute( 'id' ); } );
        $this->step( 'copy', function () use ( $id ) { eZContentObject::fetch( $id )->copy( false ); } );
        $this->step( 'remove translation', function () use ( $id ) { $this->assertTrue( eZContentObject::fetch( $id )->removeTranslation( 8 ) ); } );
        $this->step( 'remove version', function () use ( $id ) { eZContentObject::fetch( $id )->version( 4 )->removeThis(); } );
        $this->step( 'purge', function () use ( $copy ) { eZContentObject::fetch( $copy )->purge(); } );
        return $id;
    }

    /** CS-01, CS-02 */
    public function testTheSameStatementsAsBefore()
    {
        $this->work();
        $this->db->log = array();
        $id = $this->work();
        $this->assertSame( array(), array_values( preg_grep( '/password_hash_type|exp_language|exp_content_translation|exp-extra/', $this->db->log ) ), 'nothing fills a cache or asks for extra languages' );
        $this->assertSame( self::COUNTS, $this->counts );

        $languages = function ( $sql ) {
            $rows = array();
            foreach ( $this->db->arrayQuery( $sql ) as $row )
                $rows[] = implode( ' ', $row );
            return $rows;
        };
        $this->assertSame( array(
            'ezcontentobject' => array( '3 2 7' ),
            // removing a translation takes the bit of always available from the versions too
            'ezcontentobject_version' => array( '1 2 2', '2 4 6', '3 2 6' ),
            'ezcontentobject_name' => array( '1 eng-US 3', '2 eng-US 3', '2 ger-DE 4', '3 eng-US 3', '3 ger-DE 4' ),
            'ezcontentobject_attribute' => array( '1 eng-US 3', '2 eng-US 3', '2 ger-DE 4', '3 eng-US 3', '3 ger-DE 4' ),
        ), array(
            'ezcontentobject' => $languages( "SELECT current_version, initial_language_id, language_mask FROM ezcontentobject WHERE id = $id" ),
            'ezcontentobject_version' => $languages( "SELECT version, initial_language_id, language_mask FROM ezcontentobject_version WHERE contentobject_id = $id ORDER BY version" ),
            'ezcontentobject_name' => $languages( "SELECT content_version, content_translation, language_id FROM ezcontentobject_name WHERE contentobject_id = $id ORDER BY content_version, language_id" ),
            'ezcontentobject_attribute' => $languages( "SELECT DISTINCT version, language_code, language_id FROM ezcontentobject_attribute WHERE contentobject_id = $id ORDER BY version, language_id" ),
        ) );
    }
}
