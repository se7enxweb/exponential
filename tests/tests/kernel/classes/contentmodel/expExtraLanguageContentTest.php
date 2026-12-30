<?php
/**
 * Content in languages beyond the 62 that have a bit (expExtraLanguage): created, translated, published, copied and
 * removed through the kernel's classes, in the database of fixtures/language_test_database.php.
 *
 *  XC-01  a draft in an extra language: its attributes have the code and language_id 0, the version keeps the main
 *         language of the object and says which language it was made for
 *  XC-02  published: name, attributes and list of languages of the object, in the order of the siteaccess
 *  XC-03  two drafts of two languages, published one after the other: none loses the other's translation
 *  XC-04  a new version in the main language, a version with all languages and a copied object keep every language
 *  XC-05  the versions and drafts of a language are found, the ones of the main language without those of extra ones
 *  XC-06  removing a translation, a version and an object leaves nothing of it, and touches no other language
 *  XC-07  a translation cannot be the main language, nor always available, and content is not created in it
 *  XC-08  policies limited to languages
 *  XC-09  no id of an extra language is in any language column of the old tables
 *  XC-10  without extra languages none of their tables is asked, and the same is stored
 *  XC-11  a value that is not translatable is the same in every language after publishing
 *  XC-12  a translation that cannot be saved stops the saving
 *  XC-13  the table on MongoDB: numbers stay numbers, a failed read or write is noticed
 *  XC-14  classes: names in extra languages, stored, sorted by, removed; their main language has a bit
 *  XC-15  the class queries are the same as before where the siteaccess has no extra language
 *  XC-16  approval limited to languages: a draft in an extra language is one in that language, not in the main one
 *  XC-17  the same for the multiplexer, whose event has classes and languages in one column
 *  XC-18  the form of both events: what is chosen is stored, shown again and kept
 *  XC-19  object states and their groups: names in extra languages, stored, shown, changed and removed
 *  XC-20  their main language has a bit
 *  XC-21  without extra languages their table is not asked
 *  XC-22  the addresses of nodes: made when they are published, renamed, and gone with the translation
 *  XC-23  the languages page: counts, lists and what keeps a language
 *  XC-24  a package carries content and classes in these languages to another site
 *  XC-25  the import from the comparison of a package keeps and repairs them
 *  XC-33  states whose main language has one of the last places keep it, however often they are stored
 *  XC-34  a draft in an extra language outlives the main language it was made with
 *  XC-35  a package only in extra languages makes no new object, and says why; an object that is there gets them
 *  XC-36  the new files on a database without the new tables: everything works as before, and none of them is asked
 *  XC-37  language number 63 there: refused with the reason, and nothing is written
 *  XC-38  the upgrade step makes the tables, completes a half finished run, and does nothing the second time
 *  XC-39  a package limited to some languages: a version without any of them is left out
 *  XC-40  switching on waits 6 minutes by the clock of the database, with and without a Platform
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentmodel/expExtraLanguageContentTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/fixtures/own_cache_directory.php';
require_once __DIR__ . '/fixtures/language_test_database.php';

/** The database of the test, which records its statements; one with the text $fails fails */
class expExtraLanguageContentTestDB extends expLanguageTestDriver
{
    use expLanguageTestLog;
}

/** may do everything, or what the test says */
class expExtraLanguageContentTestUser extends eZUser
{
    public static $access = array( 'accessWord' => 'yes' );

    function hasAccessTo( $module, $function = false )
    {
        return self::$access;
    }

    function isAnonymous()
    {
        return true;
    }
}

/** MongoDB with one table in memory, as eZMongoDB answers: [] and an ErrorMessage where a read fails */
class expExtraLanguageContentTestMongo extends eZNullDB
{
    public $rows = array();
    public $fails = false;

    function __construct()
    {
        $this->ErrorMessage = '';
    }

    function databaseName()
    {
        return 'mongo';
    }

    function setError()
    {
        $this->ErrorMessage = '';
    }

    private static function matches( array $row, array $where )
    {
        return array_intersect_key( $row, $where ) == $where;
    }

    function aggregate( $table, $pipeline )
    {
        if ( $this->fails )
        {
            $this->ErrorMessage = 'not reachable';
            return array();
        }
        return array_values( array_filter( $this->rows, function ( $row ) use ( $pipeline ) { return self::matches( $row, $pipeline[0]['$match'] ); } ) );
    }

    function upsert( $table, $key, $row )
    {
        if ( $this->fails )
            return false;
        $this->deleteWhere( $table, $key );
        $this->rows[] = $row;
        return true;
    }

    function deleteWhere( $table, $where )
    {
        if ( $this->fails )
            return false;
        $this->rows = array_values( array_filter( $this->rows, function ( $row ) use ( $where ) { return !self::matches( $row, $where ); } ) );
        return true;
    }
}

/** notes that an approval was asked for, instead of asking */
class expExtraLanguageContentTestApprove extends eZApproveType
{
    public $asked = 0;

    function createApproveCollaboration( $process, $event, $userID, $contentobjectID, $contentobjectVersion, $editors )
    {
        $this->asked++;
        return true;
    }
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expExtraLanguageContentTest extends PHPUnit\Framework\TestCase
{
    use expContentLanguageOwnCacheDirectory;

    /** @var expExtraLanguageContentTestDB */
    private $db;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        if ( expLanguageTestDatabase::missing() !== null )
            $this->markTestSkipped( expLanguageTestDatabase::missing() );
        $this->useOwnCacheDirectory();
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        $this->database();
        $this->switchOn();
    }

    protected function tearDown(): void
    {
        $this->removeOwnCacheDirectory();
    }

    private function database()
    {
        $this->db = expLanguageTestDatabase::create( 'expExtraLanguageContentTestDB' );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        eZDB::setInstance( $this->db );
        foreach ( array( 2 => 'eng-US', 4 => 'ger-DE' ) as $id => $code )
            $this->insert( 'ezcontent_language', array( 'id' => $id, 'locale' => $code, 'name' => $code, 'disabled' => 0 ) );
        $this->insert( 'ezcontentclass', array( 'id' => 90, 'version' => 0, 'identifier' => 'page', 'contentobject_name' => '<title>', 'initial_language_id' => 2, 'language_mask' => 3,
                                                'serialized_name_list' => serialize( array( 'eng-US' => 'Page', 'always-available' => 'eng-US' ) ) ) );
        foreach ( array( 501 => array( 'title', 1 ), 502 => array( 'code', 0 ) ) as $id => $attribute )
            $this->insert( 'ezcontentclass_attribute', array( 'id' => $id, 'version' => 0, 'contentclass_id' => 90, 'identifier' => $attribute[0], 'data_type_string' => 'ezstring', 'placement' => $id,
                                                              'can_translate' => $attribute[1], 'serialized_name_list' => serialize( array( 'eng-US' => $attribute[0], 'always-available' => 'eng-US' ) ) ) );
        eZContentLanguage::expireCache();
        $this->newRequest();
    }

    private function switchOn()
    {
        $this->insert( 'ezsite_data', array( 'name' => expExtraLanguageState::NAME, 'value' => expExtraLanguageState::ENABLED ) );
        eZContentLanguage::expireCache();
        foreach ( array( 'gsw-CH', 'ita-IT' ) as $code )
            $this->assertInstanceOf( 'expExtraLanguage', eZContentLanguage::addLanguage( $code, $code, true ), $code . ': ' . eZContentLanguage::addLanguageError() );
        $this->site( array( 'gsw-CH', 'eng-US', 'ger-DE', 'ita-IT' ) );
    }

    /** The first step of switching on was so many seconds ago */
    private function firstStepWas( $seconds )
    {
        expExtraLanguageState::setValue( expExtraLanguageSwitch::PENDING_SINCE, (string)( expExtraLanguageState::databaseTime() - $seconds ) );
    }

    private function insert( $table, array $row )
    {
        $values = array();
        foreach ( $row as $value )
            $values[] = is_int( $value ) ? $value : "'" . $this->db->escapeString( $value ) . "'";
        $this->assertNotFalse( $this->db->query( "INSERT INTO $table ( " . implode( ', ', array_keys( $row ) ) . ' ) VALUES ( ' . implode( ', ', $values ) . ' )' ), $table );
    }

    private function site( array $codes )
    {
        eZContentLanguage::setPrioritizedLanguages( $codes );
        unset( $GLOBALS['eZContentObjectDefaultLanguage'] );
        $this->newRequest();
    }

    private function newRequest()
    {
        eZContentObject::clearCache();
        eZURLAliasML::$PathByActionListCache = array();
        foreach ( array( 'eZContentObjectVersionCache', 'eZContentObjectContentObjectCache', 'eZContentObjectDataMapCache' ) as $name )
            unset( $GLOBALS[$name] );
    }

    /** @return eZContentObject read again */
    private function object( $id )
    {
        $this->newRequest();
        return eZContentObject::fetch( $id );
    }

    private function write( eZContentObjectVersion $version, array $values )
    {
        foreach ( $version->contentObjectAttributes() as $attribute )
        {
            $identifier = $attribute->attribute( 'contentclass_attribute_identifier' );
            if ( isset( $values[$identifier] ) )
            {
                $attribute->setAttribute( 'data_text', $values[$identifier] );
                $attribute->store();
            }
        }
    }

    /** The steps of the operation content/publish that write languages, in its order */
    private function publish( $id, $version )
    {
        $this->newRequest();
        eZContentOperationCollection::copyTranslations( $id, $version );
        eZContentOperationCollection::setVersionStatus( $id, $version, eZContentObjectVersion::STATUS_PUBLISHED );
        eZContentOperationCollection::updateNontranslatableAttributes( $id, $version );
        eZContentOperationCollection::setObjectStatusPublished( $id, $version );
        $this->newRequest();
    }

    private function create( $title = 'Hello', $code = 'A1' )
    {
        $object = eZContentClass::fetch( 90 )->instantiateIn( 'eng-US', 14, 1 );
        $id = (int)$object->attribute( 'id' );
        $this->write( $object->version( 1 ), array( 'title' => $title, 'code' => $code ) );
        $this->publish( $id, 1 );
        return $id;
    }

    /** @return int the number of the draft */
    private function draft( $id, $language, $title, $from = 'eng-US' )
    {
        $version = $this->object( $id )->createNewVersionIn( $language, $from );
        $this->assertSame( $language, $version->initialLanguageCode() );
        $this->write( $version, array( 'title' => $title ) );
        return (int)$version->attribute( 'version' );
    }

    private function translate( $id, $language, $title )
    {
        $version = $this->draft( $id, $language, $title );
        $this->publish( $id, $version );
        return $version;
    }

    private function titles( $id, $version = false )
    {
        $object = $this->object( $id );
        $titles = array();
        foreach ( $object->version( $version ?: $object->attribute( 'current_version' ) )->translationList( false, false ) as $code )
        {
            $map = $object->fetchDataMap( $version, $code );
            $titles[$code] = $map['title']->attribute( 'data_text' );
        }
        return $titles;
    }

    private function rows( $id )
    {
        $rows = array();
        foreach ( $this->db->arrayQuery( "SELECT version, language_id, is_edited FROM exp_content_translation WHERE contentobject_id = $id ORDER BY version, language_id" ) as $row )
            $rows[] = $row['version'] . ':' . eZContentLanguage::fetch( $row['language_id'] )->attribute( 'locale' ) . ( $row['is_edited'] ? '*' : '' );
        return $rows;
    }

    /** XC-09 */
    protected function assertPostConditions(): void
    {
        foreach ( array( 'ezcontentobject' => array( 'language_mask', 'initial_language_id' ), 'ezcontentobject_version' => array( 'language_mask', 'initial_language_id' ),
                         'ezcontentobject_attribute' => array( 'language_id' ), 'ezcontentobject_name' => array( 'language_id' ) ) as $table => $columns )
            foreach ( $columns as $column )
                $this->assertSame( array(), $this->db->arrayQuery( "SELECT * FROM $table WHERE $column > 7 OR $column < 0" ), "$table.$column" );
    }

    /** XC-01, XC-02 */
    public function testTranslatingAndPublishing()
    {
        $id = $this->create();
        $version = $this->object( $id )->createNewVersionIn( 'gsw-CH', 'eng-US' );
        $this->assertSame( 2, (int)$version->attribute( 'initial_language_id' ) );
        $this->assertSame( 'gsw-CH', $version->attribute( 'initial_language' )->attribute( 'locale' ) );
        $this->assertSame( array( '2:gsw-CH*' ), $this->rows( $id ) );
        $attributes = $version->contentObjectAttributes();
        $this->assertCount( 2, $attributes );
        foreach ( $attributes as $attribute )
        {
            $this->assertSame( 'gsw-CH', $attribute->attribute( 'language_code' ) );
            $this->assertSame( 0, (int)$attribute->attribute( 'language_id' ) );
        }
        $this->assertSame( 'Hello', $attributes[0]->attribute( 'data_text' ), 'copied from English' );
        $this->write( $version, array( 'title' => 'Hoi' ) );
        $this->assertSame( array( 'eng-US' ), $this->object( $id )->availableLanguages(), 'the draft changes nothing' );

        $this->publish( $id, 2 );
        $object = $this->object( $id );
        $this->assertSame( array( 'gsw-CH', 'eng-US' ), $object->availableLanguages() );
        $this->assertSame( array( 'gsw-CH', 'eng-US' ), array_column( json_decode( $object->availableLanguagesJsArray(), true ), 'locale' ) );
        $this->assertSame( array( 'eng-US', 'gsw-CH' ), array_keys( $object->allLanguages() ) );
        $this->assertSame( 'gsw-CH', $object->currentLanguage() );
        $this->assertSame( 'Hoi', $object->attribute( 'name' ) );
        $this->assertSame( 'Hello', $object->name( false, 'eng-US' ) );
        $this->assertSame( 'Hello', $object->name( false, 'ita-IT' ), 'the main language where there is no translation' );
        $map = $object->dataMap();
        $this->assertSame( 'Hoi', $map['title']->attribute( 'data_text' ) );
        $this->assertSame( array( 'eng-US' => 'Hello', 'gsw-CH' => 'Hoi' ), $this->titles( $id ) );
        $this->assertSame( array( 'eng-US' => 'Hello' ), $this->titles( $id, 1 ) );

        $this->site( array( 'ger-DE', 'eng-US' ) );
        $object = $this->object( $id );
        $this->assertSame( array( 'eng-US' ), $object->availableLanguages() );
        $this->assertSame( 'Hello', $object->attribute( 'name' ) );
    }

    /** XC-03 */
    public function testTwoDraftsKeepEachOther()
    {
        $id = $this->create();
        $swiss = $this->draft( $id, 'gsw-CH', 'Hoi' );
        $german = $this->draft( $id, 'ger-DE', 'Hallo' );
        $italian = $this->draft( $id, 'ita-IT', 'Ciao' );
        $this->publish( $id, $german );
        $this->publish( $id, $swiss );
        $this->publish( $id, $italian );
        $this->assertSame( array( 'eng-US' => 'Hello', 'ger-DE' => 'Hallo', 'gsw-CH' => 'Hoi', 'ita-IT' => 'Ciao' ), $this->titles( $id ) );
        $this->assertSame( 'ita-IT', $this->object( $id )->version( $italian )->initialLanguageCode() );
        $names = array();
        foreach ( array( 'eng-US', 'ger-DE', 'gsw-CH', 'ita-IT' ) as $code )
            $names[] = $this->object( $id )->name( false, $code );
        $this->assertSame( array( 'Hello', 'Hallo', 'Hoi', 'Ciao' ), $names );
    }

    /** XC-04 */
    public function testNewVersionsAndCopiesKeepEveryLanguage()
    {
        $id = $this->create();
        $this->translate( $id, 'gsw-CH', 'Hoi' );
        $this->translate( $id, 'eng-US', 'Hello again' );
        $all = array( 'eng-US' => 'Hello again', 'gsw-CH' => 'Hoi' );
        $this->assertSame( $all, $this->titles( $id ) );
        $this->assertSame( array( '2:gsw-CH*', '3:gsw-CH' ), $this->rows( $id ) );

        // a version with every language, as a copy of the object makes it
        $source = $this->object( $id );
        $copy = $source->copy( false );
        $this->assertSame( $all, $this->titles( (int)$copy->attribute( 'id' ) ) );
        $this->assertSame( array( 'gsw-CH', 'eng-US' ), $this->object( (int)$copy->attribute( 'id' ) )->availableLanguages() );
        $history = $this->object( $id )->copy( true );
        $this->assertSame( array( '2:gsw-CH*', '3:gsw-CH' ), $this->rows( (int)$history->attribute( 'id' ) ) );
        $this->assertSame( $all, $this->titles( $id ), 'the source is as it was' );
    }

    /** XC-05 */
    public function testTheVersionsOfALanguage()
    {
        $id = $this->create();
        $swiss = $this->draft( $id, 'gsw-CH', 'Hoi' );
        $english = $this->draft( $id, 'eng-US', 'Hello 2' );
        $versions = function ( $code ) use ( $id ) {
            $numbers = array();
            foreach ( $this->object( $id )->versions( true, array( 'conditions' => array( 'language_code' => $code ) ) ) as $version )
                $numbers[] = (int)$version->attribute( 'version' );
            sort( $numbers );
            return $numbers;
        };
        $this->assertSame( array( $swiss ), $versions( 'gsw-CH' ) );
        $this->assertSame( array( 1, $english ), $versions( 'eng-US' ) );
        $this->assertSame( array(), $versions( 'ita-IT' ) );
        $user = (int)$this->object( $id )->version( $swiss )->attribute( 'creator_id' );
        foreach ( array( 'gsw-CH' => $swiss, 'eng-US' => $english ) as $code => $number )
            $this->assertSame( $number, (int)eZContentObjectVersion::fetchLatestUserDraft( $id, $user, eZContentLanguage::idByLocale( $code ) )->attribute( 'version' ), $code );
        $this->assertNull( eZContentObjectVersion::fetchLatestUserDraft( $id, $user, eZContentLanguage::idByLocale( 'ita-IT' ) ) );
    }

    /** XC-06 */
    public function testRemoving()
    {
        $id = $this->create();
        $other = $this->create( 'Other' );
        foreach ( array( $id, $other ) as $object )
        {
            $this->translate( $object, 'gsw-CH', 'Hoi' );
            $this->translate( $object, 'ita-IT', 'Ciao' );
        }
        $draft = $this->draft( $id, 'gsw-CH', 'Hoi 2' );
        $swiss = eZContentLanguage::fetchByLocale( 'gsw-CH' );
        $this->assertFalse( $swiss->removeThis(), 'in use' );

        $this->assertTrue( $this->object( $id )->languageSet()->has( 'gsw-CH' ) );
        $object = $this->object( $id );
        $this->assertTrue( $this->withAccess( function () use ( $object, $swiss ) { return $object->removeTranslation( $swiss->attribute( 'id' ) ); } ) );
        $this->assertEmpty( $this->object( $id )->version( $draft ), 'a draft in the language goes' );
        $this->assertSame( array( 'eng-US' => 'Hello', 'ita-IT' => 'Ciao' ), $this->titles( $id ) );
        $this->assertSame( array( '3:ita-IT*' ), $this->rows( $id ) );
        foreach ( array( 'ezcontentobject_attribute' => 'language_code', 'ezcontentobject_name' => 'content_translation' ) as $table => $column )
            $this->assertSame( array(), $this->db->arrayQuery( "SELECT * FROM $table WHERE contentobject_id = $id AND $column = 'gsw-CH'" ), $table );
        $this->assertSame( array( 'eng-US' => 'Other', 'gsw-CH' => 'Hoi', 'ita-IT' => 'Ciao' ), $this->titles( $other ) );

        $draft = $this->draft( $id, 'ita-IT', 'Ciao 2' );
        $this->object( $id )->version( $draft )->removeThis();
        $this->assertSame( array( '3:ita-IT*' ), $this->rows( $id ) );
        $this->object( $id )->purge();
        $this->assertSame( array(), $this->rows( $id ) );
        $this->object( $other )->purge();
        $this->assertTrue( $swiss->removeThis() );
    }

    /** XC-34 */
    public function testADraftWhoseMainLanguageIsRemoved()
    {
        $id = $this->create();
        $this->translate( $id, 'ger-DE', 'Hallo' );
        $draft = $this->draft( $id, 'gsw-CH', 'Hoi' );
        $main = function () use ( $id, $draft ) { return (int)$this->db->arrayQuery( "SELECT initial_language_id FROM ezcontentobject_version WHERE contentobject_id = $id AND version = $draft" )[0]['initial_language_id']; };
        $this->assertSame( 2, $main() );
        $object = $this->object( $id );
        $object->setAttribute( 'initial_language_id', 4 );
        $object->store();
        $object = $this->object( $id );
        $this->assertTrue( $this->withAccess( function () use ( $object ) { return $object->removeTranslation( 2 ); } ) );

        $this->assertSame( 4, $main(), 'the main language of the object' );
        $this->assertSame( array(), $this->db->arrayQuery( "SELECT * FROM ezcontentobject_version WHERE contentobject_id = $id AND initial_language_id = 2" ) );
        $version = $this->object( $id )->version( $draft );
        $this->assertSame( 'gsw-CH', $version->initialLanguageCode(), 'still a draft in Swiss German' );
        $this->assertSame( array( 'gsw-CH' => 'Hoi' ), $this->titles( $id, $draft ) );

        // edited, published, and the next draft made from it
        $this->write( $version, array( 'title' => 'Hoi zäme' ) );
        $this->publish( $id, $draft );
        $this->assertEquals( array( 'ger-DE' => 'Hallo', 'gsw-CH' => 'Hoi zäme' ), $this->titles( $id ) );
        $object = $this->object( $id );
        $this->assertSame( array( 4, 4 ), array( (int)$object->attribute( 'initial_language_id' ), (int)$object->attribute( 'language_mask' ) & ~1 ) );
        $this->assertSame( 'Hallo', $object->name( false, 'ger-DE' ) );
        $this->translate( $id, 'gsw-CH', 'Hoi 2' );
        $this->assertEquals( array( 'ger-DE' => 'Hallo', 'gsw-CH' => 'Hoi 2' ), $this->titles( $id ) );
    }

    /** as a user who may do everything */
    private function withAccess( callable $do )
    {
        $user = new expExtraLanguageContentTestUser( array( 'contentobject_id' => 14, 'login' => 'admin' ) );
        $before = array_key_exists( 'eZUserGlobalInstance_', $GLOBALS ) ? $GLOBALS['eZUserGlobalInstance_'] : null;
        $GLOBALS['eZUserGlobalInstance_'] = $user;
        try
        {
            return $do();
        }
        finally
        {
            $GLOBALS['eZUserGlobalInstance_'] = $before;
            if ( $before === null )
                unset( $GLOBALS['eZUserGlobalInstance_'] );
        }
    }

    /** XC-07 */
    public function testAnExtraLanguageIsNeverTheMainOne()
    {
        $this->assertSame( 'eng-US', eZContentObject::defaultLanguage() );
        $count = $this->db->arrayQuery( 'SELECT COUNT(*) AS count FROM ezcontentobject' );
        try
        {
            eZContentClass::fetch( 90 )->instantiateIn( 'gsw-CH', 14, 1 );
            $this->fail( 'an object was created in an extra language' );
        }
        catch ( InvalidArgumentException $e )
        {
            $this->assertStringContainsString( 'gsw-CH', $e->getMessage() );
        }
        $this->assertSame( $count, $this->db->arrayQuery( 'SELECT COUNT(*) AS count FROM ezcontentobject' ) );
        $class = eZContentClass::fetch( 90 );
        $class->setCanInstantiateLanguages( array( 'gsw-CH', 'eng-US', 'ger-DE' ) );
        $this->assertSame( array( 'eng-US', 'ger-DE' ), array_values( $class->canInstantiateLanguages() ) );

        $id = $this->create();
        $this->translate( $id, 'gsw-CH', 'Hoi' );
        $swiss = (int)eZContentLanguage::idByLocale( 'gsw-CH' );
        eZContentOperationCollection::updateInitialLanguage( $id, $swiss );
        $this->object( $id )->setAlwaysAvailableLanguageID( $swiss );
        $object = $this->object( $id );
        $this->assertSame( 'eng-US', $object->initialLanguageCode() );
        $this->assertFalse( (bool)$object->isAlwaysAvailable() );
        $object->setAlwaysAvailableLanguageID( 2 );
        $this->assertSame( array( 'gsw-CH', 'eng-US' ), $this->object( $id )->availableLanguages() );
        $this->translate( $id, 'ger-DE', 'Hallo' );
        $this->assertSame( array( 'eng-US' => 'Hello', 'ger-DE' => 'Hallo', 'gsw-CH' => 'Hoi' ), $this->titles( $id ) );
    }

    /** XC-08 */
    public function testPoliciesLimitedToLanguages()
    {
        $swiss = (int)eZContentLanguage::idByLocale( 'gsw-CH' );
        $this->assertTrue( expExtraLanguage::isAllowedBy( $swiss, array( 'ger-DE', 'gsw-CH' ) ) );
        $this->assertFalse( expExtraLanguage::isAllowedBy( $swiss, array( 'ger-DE', 'ita-IT' ) ) );
        $this->assertTrue( expExtraLanguage::isAllowedBy( false, array( 'gsw-CH' ) ) );
        $this->assertNull( expExtraLanguage::isAllowedBy( false, array( 'ger-DE' ) ), 'the bits say it' );
        $this->assertNull( expExtraLanguage::isAllowedBy( 4, array( 'gsw-CH' ) ), 'the bits say it' );

        $id = $this->create();
        $this->translate( $id, 'gsw-CH', 'Hoi' );
        $drafts = array( 'gsw-CH' => $this->draft( $id, 'gsw-CH', 'Hoi 2' ), 'eng-US' => $this->draft( $id, 'eng-US', 'Hello 2' ) );
        foreach ( array( 'gsw-CH', 'eng-US', 'ita-IT' ) as $allowed )
        {
            expExtraLanguageContentTestUser::$access = array( 'accessWord' => 'limited', 'policies' => array( array( 'Language' => array( $allowed ) ) ) );
            $this->withAccess( function () use ( $id, $drafts, $allowed ) {
                $object = $this->object( $id );
                foreach ( array( 'gsw-CH', 'eng-US', 'ita-IT', 'ger-DE' ) as $code )
                    $this->assertSame( $code === $allowed, (bool)$object->checkAccess( 'edit', false, false, false, $code ), "object, $code with $allowed" );
                $this->assertTrue( (bool)$object->checkAccess( 'edit' ), $allowed );
                foreach ( $drafts as $code => $number )
                {
                    $version = $object->version( $number );
                    $this->assertSame( $code === $allowed, (bool)$version->checkAccess( 'versionread' ), "draft in $code with $allowed" );
                    $this->assertSame( $code === $allowed, (bool)$version->checkAccess( 'versionread', false, false, false, $code ), "draft in $code with $allowed" );
                }
            } );
        }
    }

    /** XC-13 */
    public function testTheTableOnMongoDB()
    {
        $swiss = (int)eZContentLanguage::idByLocale( 'gsw-CH' );
        $italian = (int)eZContentLanguage::idByLocale( 'ita-IT' );
        $mongo = new expExtraLanguageContentTestMongo();
        eZDB::setInstance( $mongo );
        try
        {
            expContentTranslation::store( 7, 2, array( $swiss, $italian ), $italian );
            expContentTranslation::store( 8, 2, array( $swiss ) );
            $this->assertSame( array( $swiss, $italian ), expContentTranslation::ids( '7', '2' ), 'numbers, also where a caller has text' );
            $this->assertSame( $italian, expContentTranslation::editedID( 7, 2 ) );
            expContentTranslation::copy( 7, 2, 7, 3 );
            expContentTranslation::add( 7, 1, $swiss );
            $this->assertSame( array( 2, 3 ), expContentTranslation::versionsMadeFor( 7, $italian ) );
            expContentTranslation::store( 7, 3, array( $swiss ) );
            $this->assertSame( 0, expContentTranslation::editedID( 7, 3 ) );
            foreach ( $mongo->rows as $row )
                $this->assertSame( array( 'integer' ), array_values( array_unique( array_map( 'gettype', $row ) ) ) );
            $before = $mongo->rows;
            $mongo->fails = true;
            foreach ( array( function () { expContentTranslation::ids( 7, 2 ); }, function () { expContentTranslation::removeObject( 7 ); },
                             function () use ( $swiss ) { expContentTranslation::store( 7, 9, array( $swiss ) ); } ) as $do )
            {
                try
                {
                    $do();
                    $this->fail( 'the failure was not noticed' );
                }
                catch ( RuntimeException $e )
                {
                    $this->assertNotInstanceOf( 'PHPUnit\\Framework\\Exception', $e );
                }
            }
            $mongo->fails = false;
            $this->assertSame( $before, $mongo->rows );
            expContentTranslation::removeLanguage( 7, $swiss );
            expContentTranslation::removeVersion( 8, 2 );
            $this->assertCount( 1, $mongo->rows );
            expContentTranslation::removeObject( 7 );
            $this->assertSame( array(), $mongo->rows );
        }
        finally
        {
            eZDB::setInstance( $this->db );
        }
    }

    private function classRows( $id )
    {
        $rows = array();
        foreach ( $this->db->arrayQuery( "SELECT contentclass_version, language_id, name FROM exp_class_translation WHERE contentclass_id = $id ORDER BY contentclass_version, language_id" ) as $row )
            $rows[] = $row['contentclass_version'] . ':' . eZContentLanguage::fetch( $row['language_id'] )->attribute( 'locale' ) . ':' . $row['name'];
        return $rows;
    }

    private function newClass( $identifier, array $names )
    {
        $class = eZContentClass::create( 14, array( 'version' => 0, 'identifier' => $identifier, 'name' => reset( $names ) ), key( $names ) );
        foreach ( $names as $code => $name )
            $class->setName( $name, $code );
        $class->store();
        return $class;
    }

    /** XC-14 */
    public function testClasses()
    {
        $swiss = eZContentLanguage::fetchByLocale( 'gsw-CH' );
        $apple = $this->newClass( 'apple', array( 'eng-US' => 'Apple', 'gsw-CH' => 'Öpfel', 'ita-IT' => 'Mela' ) );
        $id = (int)$apple->attribute( 'id' );
        $this->assertSame( array( 2, 3 ), array( (int)$apple->attribute( 'initial_language_id' ), (int)$apple->attribute( 'language_mask' ) ) );
        $this->assertSame( array( '0:gsw-CH:Öpfel', '0:ita-IT:Mela' ), $this->classRows( $id ) );
        $this->assertCount( 1, $this->db->arrayQuery( "SELECT * FROM ezcontentclass_name WHERE contentclass_id = $id" ) );
        $pear = $this->newClass( 'pear', array( 'eng-US' => 'Pear', 'gsw-CH' => "Bire's" ) );
        $this->newClass( 'zebra', array( 'eng-US' => 'Aaa' ) );
        $this->newClass( 'cherry', array( 'eng-US' => 'Cherry', 'ger-DE' => 'Kirsche', 'ita-IT' => 'Aciliegia' ) );
        $this->db->query( 'DELETE FROM ezcontentclass WHERE id = 90' );
        $list = function ( $asObject ) {
            $names = array();
            foreach ( eZContentClass::fetchList( 0, $asObject, false, array( 'name' => 'asc' ) ) as $class )
                $names[] = $asObject ? $class->attribute( 'name' ) : $class['name'];
            if ( $this->db->databaseName() === 'mongo' )
                sort( $names ); // there the list is in the order of the identifiers, in every language
            return $names;
        };
        // gsw-CH, eng-US, ger-DE, ita-IT: a better language with a bit wins over Italian
        foreach ( array( true, false ) as $asObject )
            $this->assertSame( array( 'Aaa', "Bire's", 'Cherry', 'Öpfel' ), $list( $asObject ) );
        $this->site( array( 'ita-IT', 'ger-DE', 'gsw-CH' ) );
        foreach ( array( true, false ) as $asObject )
            $this->assertSame( array( 'Aaa', 'Aciliegia', "Bire's", 'Mela' ), $list( $asObject ) );
        $this->site( array( 'ger-DE', 'ita-IT' ) );
        $this->assertSame( array( 'Aaa', 'Kirsche', 'Mela', 'Pear' ), $list( false ) );

        // the draft of a class and its publishing
        $class = eZContentClass::fetch( $id );
        $class->setVersion( eZContentClass::VERSION_STATUS_TEMPORARY );
        $class->setName( 'Mela 2', 'ita-IT' );
        $class->store();
        $this->assertSame( array( '0:gsw-CH:Öpfel', '0:ita-IT:Mela', '1:gsw-CH:Öpfel', '1:ita-IT:Mela 2' ), $this->classRows( $id ) );
        $class->setVersion( eZContentClass::VERSION_STATUS_DEFINED );
        $class->store();
        eZContentClassName::removeClassName( $id, 1 );
        $this->assertSame( array( '0:gsw-CH:Öpfel', '0:ita-IT:Mela 2' ), $this->classRows( $id ) );

        $this->assertSame( 2, (int)$swiss->classCount() );
        $this->assertFalse( $swiss->removeThis(), 'in use by classes' );
        $this->assertTrue( $class->removeTranslation( $swiss->attribute( 'id' ) ) );
        $this->assertSame( array( '0:ita-IT:Mela 2' ), $this->classRows( $id ) );
        $class = eZContentClass::fetch( $id );
        $this->assertFalse( $class->hasNameInLanguage( 'gsw-CH' ) );
        $this->assertSame( 'Apple', $class->name( 'eng-US' ) );
        $this->assertSame( 3, (int)$class->attribute( 'language_mask' ) );
        eZContentClassNameList::remove( $class );
        $this->assertSame( array(), $this->classRows( $id ) );

        // the main language
        $pear = eZContentClass::fetch( (int)$pear->attribute( 'id' ) );
        $pear->setAlwaysAvailableLanguageID( $swiss->attribute( 'id' ) );
        $this->assertSame( 'eng-US', $pear->alwaysAvailableLanguageLocale() );
        $names = new eZContentClassNameList( serialize( array( 'gsw-CH' => 'A', 'ger-DE' => 'B' ) ) );
        $names->updateAlwaysAvailable();
        $this->assertSame( 'ger-DE', $names->alwaysAvailableLanguageLocale() );
        $this->site( array( 'gsw-CH', 'ger-DE' ) );
        $class = eZContentClass::create( 14, array( 'name' => 'New' ) );
        $this->assertSame( 4, (int)$class->attribute( 'initial_language_id' ) );
        $this->expectException( 'InvalidArgumentException' );
        eZContentClass::create( 14, array( 'name' => 'Neu' ), 'gsw-CH' );
    }

    /** XC-15 */
    public function testTheClassQueriesWithoutAnExtraLanguage()
    {
        $this->site( array( 'ger-DE', 'eng-US' ) );
        foreach ( array( eZContentClassName::sqlFilter( 'cc' ), eZContentClassName::sqlAppendFilter( 'cc' ) ) as $filter )
        {
            $this->assertSame( 'ezcontentclass_name.name', ltrim( $filter['nameField'], ', ' ) );
            $this->assertSame( 'ezcontentclass_name.name', $filter['orderBy'] );
            $this->assertStringNotContainsString( 'exp_', implode( $filter ) );
        }
        $this->assertSame( 'ezcontentclass_name.name', eZContentClassName::sqlFilter( 'cc' )['selectField'] );
    }

    /** @return int[] language => number of a draft in it */
    private function drafts( $id )
    {
        $drafts = array();
        foreach ( array( 'eng-US', 'ger-DE', 'gsw-CH', 'ita-IT' ) as $code )
            $drafts[$code] = $this->draft( $id, $code, "In $code" );
        return $drafts;
    }

    /** what an event is limited to => the drafts it applies to; mask, codes */
    public static function limits()
    {
        return array(
            'all languages' => array( 0, '', array( 'eng-US', 'ger-DE', 'gsw-CH', 'ita-IT' ) ),
            'English' => array( 2, '', array( 'eng-US' ) ),
            'English and German' => array( 6, '', array( 'eng-US', 'ger-DE' ) ),
            'Swiss German' => array( 0, 'gsw-CH', array( 'gsw-CH' ) ),
            'German and Swiss German' => array( 4, 'gsw-CH', array( 'ger-DE', 'gsw-CH' ) ),
            'a language that was removed' => array( 0, 'por-PT', array() ),
        );
    }

    /** XC-16 */
    #[\PHPUnit\Framework\Attributes\DataProvider('limits')]
    public function testApproval( $mask, $codes, array $expected )
    {
        $id = $this->create();
        foreach ( $this->drafts( $id ) as $code => $number )
        {
            $type = new expExtraLanguageContentTestApprove();
            $event = new eZWorkflowEvent( array( 'id' => 1, 'version' => 0, 'workflow_id' => 1, 'workflow_type_string' => 'event_ezapprove', 'data_text1' => '-1', 'data_text2' => '', 'data_text3' => '14',
                                                 'data_text4' => '', 'data_text5' => $codes, 'data_int2' => $mask, 'data_int3' => 3 ) );
            $process = eZWorkflowProcess::create( "approve-$number", array( 'object_id' => $id, 'version' => $number, 'user_id' => 14, 'workflow_id' => 1 ) );
            $process->store();
            $this->withAccess( function () use ( $type, $process, $event ) { $type->execute( $process, $event ); } );
            $this->assertSame( in_array( $code, $expected, true ) ? 1 : 0, $type->asked, "draft in $code" );
        }
    }

    /** XC-17 */
    #[\PHPUnit\Framework\Attributes\DataProvider('limits')]
    public function testMultiplexer( $mask, $codes, array $expected )
    {
        $id = $this->create();
        $this->insert( 'ezworkflow', array( 'id' => 77, 'version' => 0, 'is_enabled' => 1, 'workflow_type_string' => 'group_ezserial', 'name' => 'Inner' ) );
        $drafts = $this->drafts( $id );
        foreach ( array( '-1' => true, '90' => true, '12,90' => true, '12' => false, '' => false ) as $classes => $classMatches )
        {
            foreach ( $drafts as $code => $number )
            {
                $type = new eZMultiplexerType();
                $event = new eZWorkflowEvent( array( 'id' => 1, 'version' => 0, 'workflow_id' => 1, 'workflow_type_string' => 'event_ezmultiplexer', 'data_text1' => '-1', 'data_text2' => '',
                                                     'data_text5' => implode( ',', array_filter( array( (string)$classes, $codes ), 'strlen' ) ), 'data_int1' => 77, 'data_int2' => $mask, 'data_int3' => 3 ) );
                $process = eZWorkflowProcess::create( "multiplexer-$classes-$number", array( 'object_id' => $id, 'version' => $number, 'user_id' => 14, 'workflow_id' => 1 ) );
                $process->store();
                $this->db->log = array();
                $this->withAccess( function () use ( $type, $process, $event ) { $type->execute( $process, $event ); } );
                $this->assertCount( $classMatches && in_array( $code, $expected, true ) ? 1 : 0, preg_grep( '/INSERT .*ezworkflow_process/', $this->db->log ), "draft in $code, classes '$classes'" );
            }
        }
    }

    /** XC-18 */
    public function testTheFormsOfTheEvents()
    {
        $swiss = (int)eZContentLanguage::idByLocale( 'gsw-CH' );
        foreach ( array( 'ezapprove' => new eZApproveType(), 'ezmultiplexer' => new eZMultiplexerType() ) as $name => $type )
        {
            $event = new eZWorkflowEvent( array( 'id' => 5, 'version' => 1, 'workflow_id' => 1, 'workflow_type_string' => "event_$name", 'data_text5' => '', 'data_int2' => 0 ) );
            $send = function ( array $languages, $classes = null ) use ( $type, $event, $name ) {
                $_POST = array( 'StoreButton' => 'OK' );
                if ( $languages )
                    $_POST["WorkflowEvent_event_{$name}_languages_5"] = array_map( 'strval', $languages );
                if ( $classes && $name === 'ezmultiplexer' )
                    $_POST['WorkflowEvent_event_ezmultiplexer_class_ids_5'] = $classes;
                $type->fetchHTTPInput( eZHTTPTool::instance(), 'WorkflowEvent', $event );
                return array( (int)$event->attribute( 'data_int2' ), (string)$event->attribute( 'data_text5' ), array_keys( $type->attributeDecoder( $event, 'language_list' ) ) );
            };
            $classes = $name === 'ezmultiplexer' ? '12,90' : '';
            $withClasses = function ( $codes ) use ( $classes ) { return implode( ',', array_filter( array( $classes, $codes ), 'strlen' ) ); };
            $this->assertSame( array( 4, $withClasses( 'gsw-CH' ), array( 4, $swiss ) ), $send( array( 4, $swiss ), array( '12', '90' ) ), $name );
            $this->assertSame( array( 4, $withClasses( 'gsw-CH' ), array( 4, $swiss ) ), $send( array() ), "$name: nothing sent changes nothing" );
            if ( $name === 'ezmultiplexer' )
                $this->assertSame( array( '12', '90' ), $type->attributeDecoder( $event, 'selected_classes' ) );
            $this->assertSame( array( 2, $classes, array( 2 ) ), $send( array( 2 ) ), $name );
            $this->assertSame( array( 0, $withClasses( 'gsw-CH' ), array( $swiss ) ), $send( array( $swiss ) ), $name );
            $this->assertSame( array( 0, $classes, array() ), $send( array( -1 ) ), "$name: all languages" );
        }
        $this->assertSame( array( 'por-PT' => 'por-PT' ), expWorkflowEventLanguages::names( 0, array( 'por-PT' ) ) );
        // the column has 32 bits: a language from bit 31 on is stored by its code too
        $this->insert( 'ezcontent_language', array( 'id' => 2147483648, 'locale' => 'por-PT', 'name' => 'Portuguese', 'disabled' => 0 ) );
        eZContentLanguage::expireCache();
        $this->assertSame( array( 2, array( 'por-PT', 'gsw-CH' ) ), expWorkflowEventLanguages::split( array( '2', '2147483648', (string)$swiss ) ) );
    }

    /** @return eZContentObjectStateGroup|eZContentObjectState as it is after reading it again */
    private function named( $item, array $names, $main = 'eng-US' )
    {
        $item->setAttribute( 'default_language_id', (int)eZContentLanguage::idByLocale( $main ) );
        $item->allTranslations();
        foreach ( $names as $code => $name )
        {
            $item->translationByLocale( $code )->setAttribute( 'name', $name );
            $item->translationByLocale( $code )->setAttribute( 'description', $name === '' ? '' : "About $name" );
        }
        $messages = array();
        $this->assertTrue( $item->isValid( $messages ), implode( ' ', $messages ) );
        $item->store();
        return $item instanceof eZContentObjectState ? eZContentObjectState::fetchById( $item->attribute( 'id' ) ) : eZContentObjectStateGroup::fetchById( $item->attribute( 'id' ) );
    }

    private function names( $item )
    {
        $names = array();
        foreach ( $item->allTranslations() as $translation )
            if ( $translation->hasData() )
                $names[$translation->language()->attribute( 'locale' )] = $translation->attribute( 'name' );
        ksort( $names );
        return $names;
    }

    /** XC-19 */
    public function testObjectStates()
    {
        $this->site( array( 'gsw-CH', 'ger-DE', 'eng-US' ) );
        $swiss = (int)eZContentLanguage::idByLocale( 'gsw-CH' );
        $group = $this->named( new eZContentObjectStateGroup( array( 'identifier' => 'review' ) ), array( 'eng-US' => 'Review', 'gsw-CH' => 'Prüefig', 'ita-IT' => 'Revisione' ) );
        $first = $this->named( $group->newState( 'open' ), array( 'eng-US' => 'Open', 'ger-DE' => 'Offen' ) );
        $second = $this->named( $group->newState( 'done' ), array( 'eng-US' => 'Done', 'ger-DE' => 'Fertig', 'gsw-CH' => "Fertig 'gsw'" ) );

        $this->assertSame( 'Prüefig', $group->currentTranslation()->attribute( 'name' ) );
        $this->assertSame( $swiss, (int)$group->currentTranslation()->realLanguageID() );
        $this->assertSame( 'gsw-CH', $group->currentTranslation()->language()->attribute( 'locale' ) );
        $this->assertSame( 'About Prüefig', $group->currentTranslation()->attribute( 'description' ) );
        $this->assertSame( array( 'gsw-CH', 'eng-US' ), $group->availableLanguages() );
        $this->assertSame( array( 'eng-US' => 'Review', 'gsw-CH' => 'Prüefig', 'ita-IT' => 'Revisione' ), $this->names( $group ) );
        $this->assertSame( 3, (int)$group->attribute( 'language_mask' ) );
        $names = function () use ( $group ) {
            $names = array();
            foreach ( $group->states( true ) as $state )
                $names[$state->attribute( 'identifier' )] = $state->currentTranslation()->attribute( 'name' );
            return $names;
        };
        $this->assertSame( array( 'open' => 'Offen', 'done' => "Fertig 'gsw'" ), $names() );
        $this->assertSame( array( 'gsw-CH', 'ger-DE', 'eng-US' ), $second->availableLanguages() );
        $this->assertTrue( $second->setCurrentLanguage( 'gsw-CH' ) );
        $this->assertCount( count( eZContentLanguage::fetchList() ), $second->allTranslations() );

        // the order of the siteaccess decides, and one without extra languages sees none
        $this->site( array( 'ita-IT', 'ger-DE', 'gsw-CH', 'eng-US' ) );
        $this->assertSame( array( 'open' => 'Offen', 'done' => 'Fertig' ), $names() );
        $this->assertSame( 'Revisione', eZContentObjectStateGroup::fetchByIdentifier( 'review' )->currentTranslation()->attribute( 'name' ) );
        $this->site( array( 'fre-FR' ) );
        $this->assertSame( array( 'open' => 'Open', 'done' => 'Done' ), $names() );
        $this->site( array( 'gsw-CH', 'eng-US' ) );
        $this->assertSame( array( 'open' => 'Open', 'done' => "Fertig 'gsw'" ), $names() );

        // changed and emptied
        $second = $this->named( $second, array( 'gsw-CH' => 'Gmacht' ) );
        $this->assertSame( array( 'eng-US' => 'Done', 'ger-DE' => 'Fertig', 'gsw-CH' => 'Gmacht' ), $this->names( $second ) );
        $this->db->log = array();
        $this->named( $second, array() );
        $this->assertSame( array(), array_values( preg_grep( '/(INSERT|UPDATE|DELETE).*exp_state_translation/s', $this->db->log ) ), 'nothing changed, nothing is written' );
        $second = $this->named( $second, array( 'gsw-CH' => '' ) );
        $this->assertSame( array( 'eng-US' => 'Done', 'ger-DE' => 'Fertig' ), $this->names( $second ) );
        $this->assertSame( array(), $this->db->arrayQuery( 'SELECT * FROM ezcobj_state_language WHERE language_id > 1000000000' ) );
        $this->assertSame( array(), $this->db->arrayQuery( 'SELECT * FROM ezcobj_state_group_language WHERE real_language_id > 1000000000' ) );

        // a failed read or write is no empty result
        $this->db->fails = 'FROM exp_state_translation';
        try
        {
            eZContentObjectStateGroup::fetchByIdentifier( 'review' );
            $this->fail( 'a failed read went unnoticed' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'exp_state_translation', $e->getMessage() );
        }
        $this->db->fails = '';

        $second = $this->named( $second, array( 'gsw-CH' => 'Gmacht' ) );
        $snapshot = expMigrationDiff::snapshot( expMigrationDiff::queryOf( $this->db ), array( 'states', 'languages' ) );
        $this->named( $second, array( 'gsw-CH' => 'Anders' ) );
        $later = expMigrationDiff::snapshot( expMigrationDiff::queryOf( $this->db ), array( 'states', 'languages' ) );
        $this->assertNotSame( $snapshot['kinds']['states'], $later['kinds']['states'] );
        $this->assertArrayHasKey( 'gsw-CH', $snapshot['kinds']['languages'] );

        $group->removeStatesByID( array( $second->attribute( 'id' ) ) );
        $this->assertSame( array( 2 ), array_map( 'intval', array_column( $this->db->arrayQuery( 'SELECT DISTINCT owner_type FROM exp_state_translation' ), 'owner_type' ) ) );
        eZContentObjectStateGroup::removeByID( $group->attribute( 'id' ) );
        $this->assertSame( array(), $this->db->arrayQuery( 'SELECT * FROM exp_state_translation' ) );
    }

    /** the last places have ids beyond those of the first extra languages, and "always available" makes them odd */
    public static function lastPlaces()
    {
        $cases = array();
        foreach ( array( 30, 31, 62 ) as $place )
            foreach ( array( 'on' => true, 'off' => false ) as $name => $on )
                $cases["2^$place, extra languages $name"] = array( 1 << $place, $on );
        return $cases;
    }

    /** XC-33 */
    #[\PHPUnit\Framework\Attributes\DataProvider('lastPlaces')]
    public function testAStateWithAMainLanguageOnOneOfTheLastPlaces( $id, $on )
    {
        if ( !$on )
            $this->database();
        $this->insert( 'ezcontent_language', array( 'id' => $id, 'locale' => 'fre-FR', 'name' => 'French', 'disabled' => 0 ) );
        eZContentLanguage::expireCache();
        $this->site( array( 'fre-FR', 'eng-US' ) );
        $this->assertSame( $on, eZContentLanguage::extraIDs() !== array() );
        $names = array( 'fre-FR' => 'Revue', 'eng-US' => 'Review' ) + ( $on ? array( 'gsw-CH' => 'Prüefig' ) : array() );
        $group = $this->named( new eZContentObjectStateGroup( array( 'identifier' => 'review' ) ), $names, 'fre-FR' );
        $state = $this->named( $group->newState( 'open' ), $names, 'fre-FR' );
        ksort( $names );
        foreach ( array( 'stored once', 'stored twice', 'stored three times' ) as $time )
        {
            if ( $time !== 'stored once' )
            {
                $group = $this->named( $group, array(), 'fre-FR' );
                $state = $this->named( $state, array(), 'fre-FR' );
            }
            foreach ( array( 'ezcobj_state_group_language' => array( $group, 'contentobject_state_group_id' ), 'ezcobj_state_language' => array( $state, 'contentobject_state_id' ) ) as $table => list( $item, $key ) )
            {
                $this->assertSame( $names, $this->names( $item ), "$table, $time" );
                $this->assertSame( $id | 3, (int)$item->attribute( 'language_mask' ), "$table, $time" );
                $this->assertSame( $id, (int)$item->attribute( 'default_language_id' ), "$table, $time" );
                $this->assertSame( array( 'fre-FR', 'eng-US' ), $item->availableLanguages(), "$table, $time" );
                $this->assertSame( 'Revue', $item->currentTranslation()->attribute( 'name' ), "$table, $time" );
                $this->assertSame( 'fre-FR', $item->currentTranslation()->language()->attribute( 'locale' ), "$table, $time" );
                $rows = array_map( 'intval', array_column( $this->db->arrayQuery( "SELECT language_id FROM $table WHERE $key = " . (int)$item->attribute( 'id' ) . ' ORDER BY language_id' ), 'language_id' ) );
                $this->assertSame( array( 2, $id | 1 ), $rows, "$table, $time" );
            }
        }
        if ( $on )
            $this->assertCount( 2, $this->db->arrayQuery( 'SELECT * FROM exp_state_translation' ), 'only the Swiss German ones' );
    }

    /** XC-20 */
    public function testTheMainLanguageOfAStateHasABit()
    {
        $swiss = (int)eZContentLanguage::idByLocale( 'gsw-CH' );
        foreach ( array( 'chosen' => array( $swiss, array( 'eng-US' => 'Review', 'gsw-CH' => 'Prüefig' ) ), 'the only one' => array( 0, array( 'gsw-CH' => 'Prüefig' ) ) ) as $case => $given )
        {
            $group = new eZContentObjectStateGroup( array( 'identifier' => 'review', 'default_language_id' => $given[0] ) );
            foreach ( $given[1] as $code => $name )
                $group->translationByLocale( $code )->setAttribute( 'name', $name );
            $messages = array();
            $this->assertFalse( $group->isValid( $messages ), $case );
            $this->assertStringContainsString( 'main language', implode( ' ', $messages ), $case );
            try
            {
                $group->store();
                $this->fail( "$case: stored" );
            }
            catch ( InvalidArgumentException $e )
            {
                $this->assertStringContainsString( 'gsw-CH', $e->getMessage() );
            }
        }
        $this->assertSame( array(), $this->db->arrayQuery( 'SELECT * FROM ezcobj_state_group' ) );
        $this->assertSame( 0, $this->db->transactionCounter() );
        // without a choice it is the first with a bit
        $group = new eZContentObjectStateGroup( array( 'identifier' => 'review' ) );
        foreach ( array( 'eng-US' => 'Review', 'gsw-CH' => 'Prüefig' ) as $code => $name )
        {
            $group->translationByLocale( $code )->setAttribute( 'name', $name );
            $group->translationByLocale( $code )->setAttribute( 'description', '' );
        }
        $group->store();
        $this->assertSame( 2, (int)$group->attribute( 'default_language_id' ) );
    }

    /** a node of the object below another one */
    private function node( $nodeID, $objectID, $parentID, $path )
    {
        $this->insert( 'ezcontentobject_tree', array( 'node_id' => $nodeID, 'main_node_id' => $nodeID, 'parent_node_id' => $parentID, 'contentobject_id' => $objectID,
                                                      'contentobject_version' => 1, 'contentobject_is_published' => 1, 'depth' => substr_count( $path, '/' ) - 1,
                                                      'path_string' => $path, 'remote_id' => "node$nodeID" ) );
    }

    /** the address of a node, and the node this address leads to, on a site in these languages */
    private function address( $nodeID, array $codes )
    {
        $this->site( $codes );
        $path = eZContentObjectTreeNode::fetch( $nodeID )->pathWithNames();
        $uri = $path;
        eZURLAliasML::translate( $uri );
        $this->assertSame( "content/view/full/$nodeID", $uri, $path );
        return $path;
    }

    /** XC-22 */
    public function testTheAddressesOfNodes()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'WordSeparator', 'dash' );
        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'TransformationGroup', 'urlalias' );
        $swiss = array( 'gsw-CH', 'eng-US' );
        $english = array( 'eng-US' );
        $news = $this->create( 'News' );
        $team = $this->create( 'Team' );
        $this->node( 60, $news, 1, '/1/60/' );
        $this->node( 61, $team, 60, '/1/60/61/' );
        $update = function ( $nodeID ) {
            $this->newRequest();
            $this->assertNotFalse( eZContentObjectTreeNode::fetch( $nodeID )->updateSubTreePath() );
        };
        $update( 61 );
        $this->assertSame( 'news/team', $this->address( 61, $swiss ) );

        $this->translate( $news, 'gsw-CH', 'Neuigkeite' );
        $update( 60 );
        $this->translate( $team, 'gsw-CH', 'Mannschaft' );
        $update( 61 );
        $old = $this->db->arrayQuery( 'SELECT * FROM ezurlalias_ml ORDER BY parent, text_md5' );
        $this->assertCount( 2, $old, 'the old table has no row for the extra language' );
        $this->assertSame( 'neuigkeite/mannschaft', $this->address( 61, $swiss ) );
        $this->assertSame( 'news/team', $this->address( 61, $english ) );

        $this->translate( $team, 'gsw-CH', 'Lüüt' );
        $update( 61 );
        $renamed = $this->address( 61, $swiss );
        $this->assertNotSame( 'neuigkeite/mannschaft', $renamed );
        $this->assertStringStartsWith( 'neuigkeite/', $renamed );
        $this->assertSame( 'news/team', $this->address( 61, $english ) );

        $this->site( $swiss );
        $language = eZContentLanguage::fetchByLocale( 'gsw-CH' );
        $object = $this->object( $team );
        $this->assertTrue( $this->withAccess( function () use ( $object, $language ) { return $object->removeTranslation( $language->attribute( 'id' ) ); } ) );
        $this->assertSame( array(), $this->db->arrayQuery( "SELECT * FROM exp_urlalias WHERE action = 'eznode:61'" ) );
        $this->assertCount( 1, $this->db->arrayQuery( "SELECT * FROM exp_urlalias WHERE action = 'eznode:60'" ), 'the other node keeps its address' );
        $this->assertSame( 'neuigkeite/team', $this->address( 61, $swiss ) );
        $this->assertSame( $old, $this->db->arrayQuery( 'SELECT * FROM ezurlalias_ml ORDER BY parent, text_md5' ), 'the old table is untouched' );
    }

    /** XC-26 an address map with these languages: the address of a page stays, an alias is imported, replaced and put back */
    public function testTheImportOfAnAddressMap()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'WordSeparator', 'dash' );
        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'TransformationGroup', 'urlalias' );
        foreach ( array( 'News' => 60, 'Team' => 61 ) as $title => $nodeID )
        {
            $id = $this->create( $title );
            $this->node( $nodeID, $id, 1, "/1/$nodeID/" );
            if ( $nodeID === 60 )
                $this->translate( $id, 'gsw-CH', 'Neuigkeite' );
            $this->newRequest();
            eZContentObjectTreeNode::fetch( $nodeID )->updateSubTreePath();
        }
        $tables = function () {
            $out = array();
            foreach ( array( 'ezurlalias_ml', 'exp_urlalias' ) as $table )
                $out[$table] = $this->db->arrayQuery( "SELECT * FROM $table WHERE action <> 'nop:' ORDER BY parent, text_md5" );
            return $out;
        };
        $import = function ( $old, $target, $language, $state ) {
            $plan = ( new expUrlMapPlanner() )->plan( array( new expUrlMapRow( $old, $target, '', '', '', '', 1, '' ) ),
                                                     array( 'siteaccess' => '*', 'language' => $language, 'on_conflict' => 'overwrite', 'source_name' => 'test.csv', 'format' => 'csv' ) );
            $this->assertSame( array( $state ), array_column( $plan->items(), 'state' ), json_encode( $plan->items() ) );
            $importer = new expUrlMapImporter( array( 'db' => $this->db, 'user_id' => 14, 'audit' => function () {} ) );
            $result = $importer->apply( $plan );
            $this->assertSame( 0, $result['counts']['failed'] );
            return $result['batch_id'];
        };
        $undo = function ( $batchID ) {
            return ( new expUrlMapImporter( array( 'db' => $this->db, 'user_id' => 14, 'audit' => function () {} ) ) )->undo( $batchID )['state'];
        };
        $leadsTo = function ( $path ) {
            $this->newRequest();
            $uri = $path;
            eZURLAliasML::translate( $uri );
            return $uri;
        };
        $this->site( array( 'gsw-CH', 'eng-US' ) );
        $import( '/neuigkeite', 'node:61', 'eng-US', 'conflict' );
        $start = $tables();

        $first = $import( '/old/page.html', 'node:60', 'gsw-CH', 'new' );
        $withAlias = $tables();
        $this->assertCount( count( $start['exp_urlalias'] ) + 1, $withAlias['exp_urlalias'] );
        $this->assertSame( $start['ezurlalias_ml'], $withAlias['ezurlalias_ml'] );
        $import( '/old/page.html', 'node:60', 'gsw-CH', 'unchanged' );
        $this->assertNotSame( 'old/page.html', $leadsTo( 'old/page.html' ) );

        // the same address for another page, in a language with a bit: the alias of before is in the undo
        $second = $import( '/old/page.html', 'node:61', 'eng-US', 'changed' );
        $this->assertSame( $start['exp_urlalias'], $tables()['exp_urlalias'] );
        $this->assertCount( count( $start['ezurlalias_ml'] ) + 1, $tables()['ezurlalias_ml'] );
        $this->assertSame( 'undone', $undo( $second ) );
        $this->assertSame( $withAlias, $tables() );
        $this->assertSame( 'undone', $undo( $first ) );
        $this->assertSame( $start, $tables() );

        $urls = array_column( $start['exp_urlalias'], 'text' );
        $this->assertSame( array( 'neuigkeite' ), array_map( 'strtolower', $urls ) );
    }

    /** XC-27 switching on and off: what stands against it, the two steps with a Platform, not off while there is one */
    public function testSwitchingOnAndOff()
    {
        $this->database();
        $this->site( array( 'eng-US' ) );
        $refused = function ( $what, $text ) {
            try
            {
                call_user_func_array( array( 'expExtraLanguageSwitch', $what[0] ), array_slice( $what, 1 ) );
                $this->fail( "$what[0] was not refused: $text" );
            }
            catch ( RuntimeException $e )
            {
                $this->assertStringContainsString( $text, $e->getMessage() );
            }
        };
        $this->assertSame( array(), expExtraLanguageSwitch::obstacles() );
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable() );
        $this->firstStepWas( 360 );
        $this->assertSame( 'enabled', expExtraLanguageSwitch::enable( false, true ) );
        $this->assertSame( 'enabled', expExtraLanguageSwitch::enable() );
        $this->assertCount( 1, $this->db->arrayQuery( "SELECT * FROM ezsite_data WHERE name = 'exp-extra-languages'" ) );
        expExtraLanguageSwitch::disable();
        expExtraLanguageSwitch::disable();
        $this->assertSame( '', expExtraLanguageState::read() );
        $this->assertFalse( eZContentLanguage::addLanguage( 'gsw-CH', 'gsw-CH', true ) );

        // a Platform on the database: one that does not know them, one that says only the release all lines have, one that
        // names its line and version
        $this->insert( 'ezsite_data', array( 'name' => 'ibexa-release', 'value' => '4.6' ) );
        $refused( array( 'enable', true ), 'has not said' );
        foreach ( array( '4.6', '6.x', '6.x ', ' 6.0.1', "6.x 6.0.1\n" ) as $entry )
        {
            expExtraLanguageState::setValue( 'exp-extra-languages-platform', $entry );
            $refused( array( 'enable', true, true ), 'not which line and version' );
            $this->assertSame( '', expExtraLanguageSwitch::registeredPlatform() );
        }
        $this->assertSame( '', expExtraLanguageState::read() );
        expExtraLanguageState::setValue( 'exp-extra-languages-platform', '6.x 6.0.1' );
        $this->assertSame( '6.x 6.0.1', expExtraLanguageSwitch::registeredPlatform() );
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable( true ), 'its cache was cleared too early' );
        $this->assertFalse( eZContentLanguage::addLanguage( 'gsw-CH', 'gsw-CH', true ) );
        $this->firstStepWas( 360 );
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable(), 'nobody said that its cache was cleared' );
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable( true ), 'another Platform would not be noticed, so the cache alone is not enough' );
        $this->assertSame( 'enabled', expExtraLanguageSwitch::enable( false, true ) );
        $swiss = eZContentLanguage::addLanguage( 'gsw-CH', 'gsw-CH', true );
        $this->assertInstanceOf( 'expExtraLanguage', $swiss );

        $refused( array( 'disable' ), 'gsw-CH' );
        $swiss->removeThis();
        eZContentLanguage::expireCache();
        $this->insert( 'exp_content_translation', array( 'contentobject_id' => 1, 'version' => 1, 'language_id' => 1000000001, 'is_edited' => 1 ) );
        $refused( array( 'disable' ), 'not empty' );
        $this->assertSame( 'enabled', expExtraLanguageState::read() );

        $this->db->query( 'DROP TABLE exp_urlalias' );
        expKernelTableSchema::reset();
        $this->assertStringContainsString( 'exp_urlalias', implode( expExtraLanguageSwitch::obstacles() ) );
    }

    /** XC-40 the second step has to wait, whoever does it and whether a Platform is noted or not */
    public function testSwitchingOnWaitsByTheClockOfTheDatabase()
    {
        $this->database();
        $this->site( array( 'eng-US' ) );
        $since = function () { return expExtraLanguageState::value( expExtraLanguageSwitch::PENDING_SINCE ); };
        $tooEarly = function ( $cleared = false ) {
            try
            {
                expExtraLanguageSwitch::enable( $cleared );
            }
            catch ( RuntimeException $e )
            {
                $this->assertSame( 'pending', expExtraLanguageState::read() );
                $this->assertMatchesRegularExpression( '/^it can be finished in \d:\d\d minutes;/', $e->getMessage() );
                return substr( $e->getMessage(), 22, 4 );
            }
            $this->fail( 'the second step did not wait' );
        };

        $this->assertSame( 0, expExtraLanguageSwitch::secondsLeft() );
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable() );
        $noted = $since();
        $this->assertEqualsWithDelta( expExtraLanguageState::databaseTime(), (int)$noted, 5 );
        $this->assertFalse( eZContentLanguage::addLanguage( 'gsw-CH', 'gsw-CH', true ) );
        $tooEarly();
        $tooEarly( true );
        $this->assertSame( $noted, $since(), 'a second step that comes too early does not start the wait again' );

        $this->firstStepWas( 300 );
        $this->assertContains( $tooEarly( true ), array( '1:00', '0:59', '0:58', '0:57' ) );

        // the clock was set back, or the state is from a version that did not note the time: the whole wait, from now on
        $this->firstStepWas( -86400 );
        $this->assertSame( 360, expExtraLanguageSwitch::secondsLeft() );
        $tooEarly();
        $this->assertEqualsWithDelta( expExtraLanguageState::databaseTime(), (int)$since(), 5 );
        expExtraLanguageState::setValue( expExtraLanguageSwitch::PENDING_SINCE, '' );
        $tooEarly();
        $this->assertEqualsWithDelta( expExtraLanguageState::databaseTime(), (int)$since(), 5 );

        // no Platform is noted here: nobody can tell that there is none, so a person has to say it
        $this->firstStepWas( 360 );
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable() );
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable( true ), 'the option for the cache is not enough on its own' );
        $this->assertSame( 'pending', expExtraLanguageState::read() );
        $this->assertSame( 'enabled', expExtraLanguageSwitch::enable( false, true ) );
        $this->assertSame( '', $since() );

        // a time that was left behind does not count for the next first step
        expExtraLanguageSwitch::disable();
        expExtraLanguageState::setValue( expExtraLanguageSwitch::PENDING_SINCE, '1000000000' );
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable() );
        $this->assertGreaterThan( 350, expExtraLanguageSwitch::secondsLeft() );
        expExtraLanguageSwitch::disable();
        $this->assertSame( '', expExtraLanguageState::read() . $since() );

        // without the time of the database nothing is finished
        $this->assertSame( 'pending', expExtraLanguageSwitch::enable() );
        $this->firstStepWas( 360 );
        if ( $this->db->databaseName() === 'mongo' )
            return; // the clock is not read with a statement there
        $this->db->fails = 'database_time';
        try
        {
            expExtraLanguageSwitch::enable( true, true );
            $this->fail( 'finished without the time' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'the time of the database could not be read', $e->getMessage() );
        }
        $this->db->fails = '';
        $this->assertSame( 'pending', expExtraLanguageState::read() );
    }

    /** XC-31 the same switch on the languages page */
    public function testTheSwitchOnTheLanguagesPage()
    {
        $this->database();
        $this->site( array( 'eng-US' ) );
        $page = 'Exponential\\View\\Kernel\\Content\\Translations';
        $this->assertSame( array( 'state' => '', 'obstacles' => array(), 'count' => 0, 'minutes' => 0, 'platform' => false ), $page::extraSwitch() );
        $this->insert( 'ezsite_data', array( 'name' => 'ibexa-release', 'value' => '4.6' ) );
        $result = $page::switchExtra( 'ExtraEnable' );
        $this->assertFalse( $result['ok'] );
        $this->assertStringContainsString( 'has not said', $result['message'] );
        $this->assertCount( 1, $page::extraSwitch()['obstacles'] );
        expExtraLanguageState::setValue( 'exp-extra-languages-platform', '6.x 6.0.1' );
        $this->assertTrue( $page::switchExtra( 'ExtraEnable' )['ok'] );
        $this->assertSame( array( 'state' => 'pending', 'obstacles' => array(), 'count' => 0, 'minutes' => 6, 'platform' => true ), $page::extraSwitch() );
        $result = $page::switchExtra( 'ExtraCleared', true );
        $this->assertFalse( $result['ok'] );
        $this->assertStringContainsString( 'it can be finished in', $result['message'] );
        $this->assertSame( 'pending', $page::extraSwitch()['state'] );
        $this->firstStepWas( 360 );
        $this->assertSame( 0, $page::extraSwitch()['minutes'] );
        $result = $page::switchExtra( 'ExtraCleared' );
        $this->assertFalse( $result['ok'], 'the box is not ticked, also where a Platform is noted' );
        $this->assertStringContainsString( 'tick the box', $result['message'] );
        $this->assertSame( 'pending', $page::extraSwitch()['state'] );
        $this->assertTrue( $page::switchExtra( 'ExtraCleared', true )['ok'] );
        $swiss = eZContentLanguage::addLanguage( 'gsw-CH', 'gsw-CH', true );
        $this->assertSame( array( 'state' => 'enabled', 'obstacles' => array(), 'count' => 1, 'minutes' => 0, 'platform' => true ), $page::extraSwitch() );
        $this->assertFalse( $page::switchExtra( 'ExtraDisable' )['ok'] );
        $swiss->removeThis();
        eZContentLanguage::expireCache();
        $this->assertTrue( $page::switchExtra( 'ExtraDisable' )['ok'] );
        $this->assertSame( '', expExtraLanguageState::read() );
        $this->db->fails = 'FROM ezsite_data';
        $this->assertSame( 'unknown', $page::extraSwitch()['state'] );
    }

    /** XC-28 what the command shows, and which files it lists */
    public function testWhatTheSwitchCommandShows()
    {
        $command = 'Exponential\\Command\\Kernel\\Explanguageextra';
        $this->assertSame( array( 'Languages beyond the 62nd: off', 'Stands against switching on: X' ), $command::lines( '', array( 'X' ), 0, array(), false ) );
        $pending = implode( ' ', $command::lines( 'pending', array(), 0, array(), false, 125, true ) );
        $this->assertStringContainsString( 'in 2:05 minutes, run: ./console exp:language:extra enable --confirm-other-software With this option you confirm: no other software', $pending );
        $pending = implode( ' ', $command::lines( 'pending', array(), 0, array(), false ) );
        $this->assertStringContainsString( 'If a Platform uses this database', $pending );
        $this->assertStringContainsString( 'Then run: ./console exp:language:extra enable --confirm-other-software With this option', $pending );
        $this->assertStringNotContainsString( 'would not be noticed', $pending );
        $pending = implode( ' ', $command::lines( 'pending', array(), 0, array(), false, 0, true, '6.x 6.0.1' ) );
        $this->assertStringContainsString( 'The Platform 6.x 6.0.1 says that it knows these languages. Another Platform on this database would not be noticed', $pending );
        $this->assertSame( array( 'Languages beyond the 62nd: on, 3 of them without a place', '1 files of extensions and settings read the 62 places themselves and do not see the other languages:', '  a.php: 2' ),
                           $command::lines( 'enabled', array(), 3, array( 'a.php' => 2 ), true ) );
        $files = expExtraLanguageSwitch::filesReadingMasks( array( 'extension/ezjscore', 'no/such/directory' ) );
        $this->assertArrayHasKey( 'extension/ezjscore/classes/ezjscajaxcontent.php', $files );
        $this->assertSame( array(), array_filter( array_keys( $files ), function ( $file ) { return !preg_match( '/\.(php|tpl|twig|ini)$/', $file ); } ) );
    }

    /** XC-29 what was edited last: a version for one of these languages is not one of the main language */
    public function testWhenALanguageWasEditedLast()
    {
        $id = $this->create();
        $this->translate( $id, 'gsw-CH', 'Grüezi' );
        foreach ( array( 1, 2 ) as $version )
            $this->db->query( "UPDATE ezcontentobject_version SET modified = {$version}00 WHERE version = $version" );
        $swiss = (int)eZContentLanguage::fetchByLocale( 'gsw-CH' )->attribute( 'id' );
        $edited = expContentLanguageStates::lastEdited( array( $id ), null, expContentTranslation::editedVersions( array( $id ) ) );
        $this->assertSame( array( 2, $swiss ), array_keys( $edited[$id] ) );
        $this->assertGreaterThan( $edited[$id][2], $edited[$id][$swiss] );
        $states = array();
        foreach ( expContentLanguageStates::forObject( $this->object( $id ) ) as $state )
            $states[$state['locale']] = array( $state['state'], $state['outdated'] );
        $this->assertSame( array( 'gsw-CH' => array( 'present', false ), 'eng-US' => array( 'main', false ), 'ger-DE' => array( 'missing', false ), 'ita-IT' => array( 'missing', false ) ), $states );
    }

    /** XC-30 the database copied with the schema commands (ezsqldumpschema, ezsqlinsertschema): nothing of these languages is lost */
    public function testACopyOfTheDatabase()
    {
        if ( $this->db->databaseName() === 'mongo' )
            $this->markTestSkipped( 'These commands do not read a MongoDB database, its own tools copy all collections' );
        $id = $this->create();
        $this->translate( $id, 'gsw-CH', 'Grüezi' );
        $swiss = (int)eZContentLanguage::fetchByLocale( 'gsw-CH' )->attribute( 'id' );
        $this->insert( 'exp_class_translation', array( 'contentclass_id' => 90, 'contentclass_version' => 0, 'language_id' => $swiss, 'name' => 'Sytä' ) );
        $this->insert( 'exp_state_translation', array( 'owner_type' => 1, 'owner_id' => 7, 'language_id' => $swiss, 'name' => 'Offe', 'description' => "Zwo\nZyyle" ) );
        $this->insert( 'exp_urlalias', array( 'id' => 5, 'link' => 5, 'parent' => 0, 'text' => 'Lüüt', 'text_md5' => md5( 'lüüt' ), 'action' => 'eznode:9', 'action_type' => 'eznode',
                                              'is_original' => 1, 'is_alias' => 0, 'alias_redirects' => 1, 'language_id' => $swiss ) );
        $read = function ( $db ) {
            $out = array();
            foreach ( array_merge( array( 'exp_language', 'ezsite_data', 'ezcontentobject_name', 'ezcontentobject_attribute' ), expExtraLanguage::TABLES ) as $table )
            {
                $rows = array_map( function ( $row ) { ksort( $row ); return array_map( 'strval', $row ); }, $db->arrayQuery( "SELECT * FROM $table" ) );
                sort( $rows );
                $out[$table] = $rows;
            }
            return $out;
        };
        $file = 'var/tmp/expExtraLanguageContentTest-' . getmypid() . '.dba';
        @mkdir( 'var/tmp', 0777, true );
        try
        {
            $this->assertTrue( (bool)eZDbSchema::instance( $this->db )->writeArraySchemaFile( $file, array( 'schema' => true, 'data' => true ) ) );
            $copied = eZDbSchema::read( $file, true );
        }
        finally
        {
            @unlink( $file );
        }
        $before = $read( $this->db );
        foreach ( expExtraLanguage::TABLES as $table )
            $this->assertNotEmpty( $before[$table], $table );

        // another database in memory, or the emptied one of the server
        $target = expLanguageTestDatabase::withoutTables( 'expExtraLanguageContentTestDB', $this->db );
        $schema = eZDbSchema::instance( array( 'type' => $target->databaseName(), 'instance' => $target, 'schema' => $copied['schema'], 'data' => $copied['data'] ) );
        $this->assertTrue( $schema->insertSchema( array( 'schema' => true, 'data' => true ) ) );
        $this->assertSame( $before, $read( $target ) );
    }

    /** XC-10 */
    public function testWithoutExtraLanguagesTheTablesAreNotAsked()
    {
        $this->database();
        $this->site( array( 'ger-DE', 'eng-US' ) );
        eZContentLanguage::fetchList();
        $this->db->log = array();
        $id = $this->create();
        $this->translate( $id, 'ger-DE', 'Hallo' );
        $this->object( $id )->copy( true );
        $object = $this->object( $id );
        $this->assertSame( array( 'ger-DE', 'eng-US' ), $object->availableLanguages() );
        $this->assertSame( 'Hallo', $object->attribute( 'name' ) );
        $german = eZContentLanguage::fetchByLocale( 'ger-DE' );
        $this->assertTrue( $this->withAccess( function () use ( $object, $german ) { return $object->removeTranslation( $german->attribute( 'id' ) ); } ) );
        $this->object( $id )->purge();
        // XC-21
        $group = $this->named( new eZContentObjectStateGroup( array( 'identifier' => 'review' ) ), array( 'eng-US' => 'Review', 'ger-DE' => 'Prüfung' ) );
        $state = $this->named( $group->newState( 'open' ), array( 'eng-US' => 'Open' ) );
        $this->assertSame( array( 'Prüfung', 'Open' ), array( $group->currentTranslation()->attribute( 'name' ), $state->currentTranslation()->attribute( 'name' ) ) );
        $this->assertSame( array( 'ger-DE', 'eng-US' ), $group->availableLanguages() );
        eZContentObjectStateGroup::removeByID( $group->attribute( 'id' ) );
        $this->assertSame( array(), array_values( preg_grep( '/exp_(language|content_translation|class_translation|state_translation|urlalias)|exp-extra/', $this->db->log ) ) );
    }

    const NEW_TABLES = array( 'exp_language', 'exp_content_translation', 'exp_class_translation', 'exp_state_translation', 'exp_urlalias' );

    /** The database of an installation that has the new files and not yet the new tables */
    private function withoutTheNewTables()
    {
        $this->database();
        $this->assertSame( self::NEW_TABLES, ( new expUpgradeStepExtraLanguageTables() )->tables() );
        foreach ( self::NEW_TABLES as $table )
            $this->db->query( "DROP TABLE $table" );
        expKernelTableSchema::reset();
        foreach ( self::NEW_TABLES as $table )
            $this->assertFalse( expKernelTableSchema::exists( $table, $this->db, true ), $table );
        eZContentLanguage::expireCache();
        $this->site( array( 'ger-DE', 'eng-US' ) );
        $this->db->log = array();
    }

    /** @return string[] the statements that name one of the new tables */
    private function statementsOnTheNewTables()
    {
        return array_values( preg_grep( '/\b(' . implode( '|', self::NEW_TABLES ) . ')\b/i', $this->db->log ) );
    }

    /** XC-36; every failed statement is an exception here */
    public function testNewFilesOnADatabaseWithoutTheNewTables()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'WordSeparator', 'dash' );
        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'TransformationGroup', 'urlalias' );
        $this->withoutTheNewTables();
        $both = array( 'ger-DE', 'eng-US' );

        // publishing, and the pages by their addresses
        $news = $this->create( 'News' );
        $team = $this->create( 'Team' );
        $this->node( 60, $news, 1, '/1/60/' );
        $this->node( 61, $team, 60, '/1/60/61/' );
        $this->translate( $news, 'ger-DE', 'Neuigkeiten' );
        foreach ( array( 60, 61 ) as $nodeID )
        {
            $this->newRequest();
            $this->assertNotFalse( eZContentObjectTreeNode::fetch( $nodeID )->updateSubTreePath() );
        }
        $this->assertSame( 'neuigkeiten/team', $this->address( 61, $both ) );
        $this->assertSame( 'news/team', $this->address( 61, array( 'eng-US' ) ) );
        $this->site( $both );
        $node = eZContentObjectTreeNode::fetch( 60 );
        $this->assertSame( 'Neuigkeiten', $node->attribute( 'name' ) );
        $this->assertSame( 'Neuigkeiten', $node->dataMap()['title']->attribute( 'data_text' ) );
        $children = eZContentObjectTreeNode::subTreeByNodeID( array( 'Depth' => 1, 'SortBy' => array( 'name', true ), 'Limitation' => array() ), 60 );
        $this->assertSame( array( 'Team' ), array_map( function ( $child ) { return $child->attribute( 'name' ); }, $children ) );
        $this->assertSame( 1, (int)eZContentObjectTreeNode::subTreeCountByNodeID( array( 'Depth' => 1, 'Limitation' => array() ), 60 ) );

        // a class is made and edited
        $class = $this->newClass( 'apple', array( 'eng-US' => 'Apple', 'ger-DE' => 'Apfel' ) );
        $class = eZContentClass::fetch( $class->attribute( 'id' ) );
        $class->setName( 'Birne', 'ger-DE' );
        $class->store();
        $this->assertSame( array( 'Apple', 'Birne' ), array( $class->name( 'eng-US' ), $class->name( 'ger-DE' ) ) );
        $this->assertContains( 'Birne', array_map( function ( $item ) { return $item->attribute( 'name' ); }, eZContentClass::fetchAllClasses() ) );
        $class->remove( true );

        // a state
        $group = $this->named( new eZContentObjectStateGroup( array( 'identifier' => 'review' ) ), array( 'eng-US' => 'Review', 'ger-DE' => 'Prüfung' ) );
        $this->assertSame( 'Prüfung', $group->currentTranslation()->attribute( 'name' ) );
        eZContentObjectStateGroup::removeByID( $group->attribute( 'id' ) );

        // the languages page
        $page = 'Exponential\\View\\Kernel\\Content\\Translations';
        eZContentLanguage::fetchList( true );
        $this->assertSame( array(), expExtraLanguage::usage() );
        $this->assertSame( array( 1, 0 ), array( $page::languageCounts( 4 )['objects'], $page::languageCounts( 4 )['objects_main'] ) );
        $this->assertSame( array( $news ), array_column( $page::objectsInLanguage( 4, 5 ), 'id' ) );
        $page::classesInLanguage( 4 );
        $switch = $page::extraSwitch();
        $this->assertSame( array( '', 0 ), array( $switch['state'], $switch['count'] ) );
        $this->assertSame( array( 'missing in the database: ' . implode( ', ', self::NEW_TABLES ) . '; run ./console exp:upgrade --apply' ), $switch['obstacles'] );

        // copies and removals
        $copy = $this->object( $news )->copy( true );
        $copyID = (int)$copy->attribute( 'id' );
        $this->publish( $copyID, (int)$copy->attribute( 'current_version' ) );
        $this->assertEquals( array( 'eng-US' => 'News', 'ger-DE' => 'Neuigkeiten' ), $this->titles( $copyID ) );
        $object = $this->object( $news );
        $this->assertTrue( $this->withAccess( function () use ( $object ) { return $object->removeTranslation( 4 ); } ) );
        $this->assertSame( array( 'eng-US' => 'News' ), $this->titles( $news ) );
        $draft = $this->draft( $team, 'ger-DE', 'Mannschaft' );
        $this->object( $team )->version( $draft )->removeThis();
        foreach ( array( $team, $news, $copyID ) as $id )
            $this->object( $id )->purge();
        $this->assertSame( array(), $this->db->arrayQuery( 'SELECT id FROM ezcontentobject' ) );

        // languages come and go within the 62
        $french = eZContentLanguage::addLanguage( 'fre-FR', 'French' );
        $this->assertSame( 8, (int)$french->attribute( 'id' ), eZContentLanguage::addLanguageError() );
        $this->assertTrue( eZContentLanguage::removeLanguage( 8 ) );

        $this->assertSame( array(), $this->statementsOnTheNewTables() );
        $this->assertSame( 0, $this->db->transactionCounter() );
    }

    /** XC-37 */
    public function testLanguage63WithoutTheNewTables()
    {
        $this->withoutTheNewTables();
        for ( $place = 3; $place <= 62; $place++ )
            $this->insert( 'ezcontent_language', array( 'id' => 1 << $place, 'locale' => "l$place", 'name' => "l$place", 'disabled' => 0 ) );
        eZContentLanguage::expireCache();
        $this->assertCount( 62, eZContentLanguage::fetchList( true ) );
        $stored = function () {
            return array( $this->db->arrayQuery( 'SELECT id, locale FROM ezcontent_language ORDER BY id' ), $this->db->arrayQuery( 'SELECT name, value FROM ezsite_data ORDER BY name' ) );
        };
        $before = $stored();

        $this->assertFalse( eZContentLanguage::addLanguage( 'gsw-CH' ) );
        $this->assertSame( 'Too many languages, cannot add more!', eZContentLanguage::addLanguageError() );
        $this->assertFalse( eZContentLanguage::addLanguage( 'gsw-CH', null, true ) );
        $this->assertSame( 'More than 62 languages are not switched on.', eZContentLanguage::addLanguageError() );
        try
        {
            expExtraLanguageSwitch::enable();
            $this->fail( 'switched on without the tables' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertSame( 'missing in the database: ' . implode( ', ', self::NEW_TABLES ) . '; run ./console exp:upgrade --apply', $e->getMessage() );
        }
        $this->assertSame( $before, $stored() );
        $this->assertSame( array(), $this->statementsOnTheNewTables() );
        $this->assertSame( 0, $this->db->transactionCounter() );

        if ( $this->db->databaseName() === 'mongo' )
            return; // a collection that is missing is an empty one there, and is made with the first row
        // switched on all the same: a database that was restored without these tables
        $this->insert( 'ezsite_data', array( 'name' => expExtraLanguageState::NAME, 'value' => expExtraLanguageState::ENABLED ) );
        eZContentLanguage::expireCache();
        $before = $stored();
        $this->assertFalse( eZContentLanguage::addLanguage( 'gsw-CH' ) );
        $this->assertStringContainsString( 'could not be read', eZContentLanguage::addLanguageError() );
        $this->assertSame( $before, $stored() );
        $this->assertSame( 0, $this->db->transactionCounter() );
    }

    /** XC-38 */
    public function testTheUpgradeStepMakesTheNewTables()
    {
        $this->withoutTheNewTables();
        $step = new expUpgradeStepExtraLanguageTables();
        $this->assertSame( array( '6.0.15-extra-language-tables', 'database' ), array( $step->id(), $step->stage() ) );
        $context = function ( $apply ) { return new expUpgradeContext( $this->db, $apply ); };
        $found = $step->detect( $context( false ) );
        $this->assertSame( expUpgradeStep::MISSING, $found['effect'] );
        $this->assertCount( 5, $step->apply( $context( true ) ) );
        $this->assertSame( expUpgradeStep::PRESENT, $step->detect( $context( false ) )['effect'] );

        // from here on it works, and number 63 gets in
        for ( $place = 3; $place <= 62; $place++ )
            $this->insert( 'ezcontent_language', array( 'id' => 1 << $place, 'locale' => "l$place", 'name' => "l$place", 'disabled' => 0 ) );
        $this->assertSame( expExtraLanguageState::PENDING, expExtraLanguageSwitch::enable() );
        $this->firstStepWas( expExtraLanguageSwitch::WAIT );
        $this->assertSame( expExtraLanguageState::ENABLED, expExtraLanguageSwitch::enable( false, true ) );
        $swiss = eZContentLanguage::addLanguage( 'gsw-CH' );
        $this->assertInstanceOf( 'expExtraLanguage', $swiss, eZContentLanguage::addLanguageError() );
        $this->site( array( 'gsw-CH', 'eng-US' ) );
        $id = $this->create();
        $this->translate( $id, 'gsw-CH', 'Hoi' );
        $rows = $this->rows( $id );
        $this->assertSame( array( '2:gsw-CH*' ), $rows );

        // again, and after a run that stopped half way
        $this->assertSame( array(), $step->apply( $context( true ) ), 'a second run does nothing' );
        $this->assertSame( $rows, $this->rows( $id ) );
        $this->db->query( 'DROP TABLE exp_urlalias' );
        expKernelTableSchema::reset();
        $this->assertCount( 1, $step->apply( $context( true ) ) );
        $this->assertSame( expUpgradeStep::PRESENT, $step->detect( $context( false ) )['effect'] );
        $this->assertSame( $rows, $this->rows( $id ) );
    }

    /** XC-11 */
    public function testANotTranslatableValueIsTheSameEverywhere()
    {
        $id = $this->create();
        $this->translate( $id, 'gsw-CH', 'Hoi' );
        $version = $this->object( $id )->createNewVersionIn( 'eng-US' );
        $this->write( $version, array( 'title' => 'Hello', 'code' => 'B2' ) );
        $this->publish( $id, (int)$version->attribute( 'version' ) );
        $object = $this->object( $id );
        foreach ( array( 'eng-US', 'gsw-CH' ) as $code )
        {
            $map = $object->fetchDataMap( false, $code );
            $this->assertSame( 'B2', $map['code']->attribute( 'data_text' ), $code );
        }
    }

    /** XC-23 */
    public function testTheLanguagesPage()
    {
        $page = 'Exponential\View\Kernel\Content\Translations';
        $swiss = (int)eZContentLanguage::idByLocale( 'gsw-CH' );
        $italian = (int)eZContentLanguage::idByLocale( 'ita-IT' );
        $none = array( 'objects' => 0, 'classes' => 0, 'in_use' => false );
        $this->assertSame( array( $swiss => $none, $italian => $none ), expExtraLanguage::usage() );

        $first = $this->create( 'One' );
        $second = $this->create( 'Two' );
        $only = $page::languageCounts( 2 )['objects_only'];
        $this->translate( $first, 'gsw-CH', 'Eis' );
        $this->draft( $second, 'ita-IT', 'Due' );
        $class = $this->newClass( 'apple', array( 'eng-US' => 'Apple', 'gsw-CH' => 'Öpfel' ) );
        $this->newRequest();

        $this->assertSame( array( $swiss => array( 'objects' => 1, 'classes' => 1, 'in_use' => true ), $italian => array( 'objects' => 0, 'classes' => 0, 'in_use' => true ) ), expExtraLanguage::usage() );
        $this->assertSame( array( 'objects' => 1, 'classes' => 1, 'in_use' => true, 'objects_main' => 0, 'objects_only' => 0 ), $page::languageCounts( $swiss ) );
        $this->assertSame( $only - 1, $page::languageCounts( 2 )['objects_only'], 'an object with a translation without a bit is not only in English' );

        // the condition the translation status and the coverage count with
        $having = function ( $code ) {
            return array_map( 'intval', array_column( $this->db->arrayQuery( 'SELECT o.id AS id FROM ezcontentobject o WHERE ' . eZContentLanguage::fetchByLocale( $code )->objectSQL( 'o' ) . ' ORDER BY o.id' ), 'id' ) );
        };
        $this->assertSame( array( array( $first ), array(), array( $first, $second ) ), array( $having( 'gsw-CH' ), $having( 'ita-IT' ), $having( 'eng-US' ) ) );

        $objects = $page::objectsInLanguage( $swiss, 5 );
        $this->assertSame( array( $first ), array_column( $objects, 'id' ) );
        $this->assertSame( array( 'eng-US', 'gsw-CH' ), $objects[0]['languages'] );
        $this->assertSame( array( false, 'eng-US' ), array( $objects[0]['is_main'], $objects[0]['main_locale'] ) );
        $this->assertSame( array(), $page::objectsInLanguage( $italian, 5 ), 'a draft is not listed' );
        $this->assertSame( array( (int)$class->attribute( 'id' ) ), array_column( $page::classesInLanguage( $swiss ), 'id' ) );
        $this->assertSame( array(), $page::classesInLanguage( $italian ) );

        $rows = array();
        foreach ( eZContentLanguage::fetchList() as $language )
            $rows[$language->attribute( 'locale' )] = $page::overviewRow( $page::languageArray( $language ), $page::languageCounts( $language->attribute( 'id' ), expExtraLanguage::usage() ), array(), 'eng-US', 'eng-US' );
        $this->assertSame( array( true, 0, array( 'objects', 'classes' ) ), array( $rows['gsw-CH']['is_extra'], $rows['gsw-CH']['bit'], $rows['gsw-CH']['blockers'] ) );
        $this->assertSame( array( array( 'other' ), false, '' ), array( $rows['ita-IT']['blockers'], $rows['ita-IT']['removable'], $rows['ita-IT']['hint'] ) );
        $this->assertFalse( (bool)eZContentLanguage::removeLanguage( $italian ) );
        $summary = $page::summary( array_values( $rows ), 62, 'eng-US' );
        $this->assertSame( array( count( $rows ), 2, 64 - count( $rows ) ), array( $summary['languages'], $summary['extra'], $summary['free'] ), 'they take no place' );
    }

    /** XC-24 */
    public function testAPackage()
    {
        $id = $this->create( 'Hello' );
        $this->translate( $id, 'ger-DE', 'Hallo' );
        $this->translate( $id, 'ita-IT', 'Ciao' );
        $class = $this->newClass( 'apple', array( 'eng-US' => 'Apple', 'ita-IT' => 'Mela' ) );
        $class->setDescription( 'Un frutto', 'ita-IT' );
        $class->store();

        // the import sets "always available" through the operation of the module
        eZModule::setGlobalPathList( array( 'kernel' ) );
        $options = array( 'node_assignment' => 'none', 'related_objects' => 'none', 'embed_objects' => 'none', 'versions' => 'current', 'language_array' => array( 'eng-US', 'ger-DE', 'ita-IT' ) );
        $node = $this->object( $id )->serialize( eZPackage::create( 'languages', array( 'summary' => 'languages' ) ), false, $options );
        $xml = $node->ownerDocument->saveXML( $node );
        $this->assertStringContainsString( 'language="ita-IT"', $xml );
        $classNode = eZContentClassPackageHandler::classDOMTree( eZContentClass::fetch( $class->attribute( 'id' ) ) );
        $classXML = $classNode->ownerDocument->saveXML( $classNode );

        // another site, first one that has none of these languages, then one with the main language only as an extra one
        foreach ( array( 'the languages are added' => array(), 'they are there' => array( 'ita-IT' ) ) as $name => $codes )
        {
            $this->database();
            $this->insert( 'ezsite_data', array( 'name' => expExtraLanguageState::NAME, 'value' => expExtraLanguageState::ENABLED ) );
            $this->db->query( 'DELETE FROM ezcontent_language WHERE id = 4' );
            for ( $bit = 2; $bit < 63; $bit++ )
                $this->insert( 'ezcontent_language', array( 'id' => 1 << $bit, 'locale' => sprintf( 'x%s%s-XX', chr( 97 + intdiv( $bit, 26 ) ), chr( 97 + $bit % 26 ) ), 'name' => "Language $bit", 'disabled' => 0 ) );
            eZContentLanguage::expireCache();
            foreach ( $codes as $code )
                $this->assertTrue( eZContentLanguage::addLanguage( $code, $code, true )->isExtra() );
            $this->site( array( 'eng-US' ) );
            $dom = new DOMDocument();
            $dom->loadXML( $xml );
            $installed = $options + array( 'language_map' => array(), 'restore_dates' => false, 'top_nodes_map' => array(), 'site_access_map' => array() );
            $this->assertNotFalse( eZContentObject::unserialize( eZPackage::create( 'languages', array( 'summary' => 'languages' ) ), $dom->documentElement, $installed, 14 ), $name );
            $newID = (int)$this->db->arrayQuery( 'SELECT MAX( id ) AS id FROM ezcontentobject' )[0]['id'];
            $version = (int)$this->db->arrayQuery( "SELECT MAX( version ) AS version FROM ezcontentobject_version WHERE contentobject_id = $newID" )[0]['version'];
            $this->publish( $newID, $version );
            $titles = $this->titles( $newID );
            ksort( $titles );
            $this->assertSame( array( 'eng-US' => 'Hello', 'ger-DE' => 'Hallo', 'ita-IT' => 'Ciao' ), $titles, $name );
            $this->assertSame( 'Ciao', $this->object( $newID )->name( false, 'ita-IT' ) );
            // no place was free: German, a language with a bit where the package was made, has none here
            foreach ( array( 'ger-DE', 'ita-IT' ) as $code )
                $this->assertTrue( eZContentLanguage::fetchByLocale( $code )->isExtra(), "$name: $code" );
            $rows = $this->rows( $newID );
            sort( $rows );
            $this->assertSame( array( '2:ger-DE', '3:ger-DE', '3:ita-IT' ), $rows, $name );
            $this->assertSame( 2, (int)$this->object( $newID )->attribute( 'initial_language_id' ) );

            $dom = new DOMDocument();
            $dom->loadXML( $classXML );
            $parameters = array( 'user_id' => 14 );
            $data = array();
            $this->assertTrue( ( new eZContentClassPackageHandler() )->install( eZPackage::create( 'languages', array( 'summary' => 'languages' ) ), 'install', array(), false, false, false, false, $dom->documentElement, $parameters, $data ), $name );
            $apple = eZContentClass::fetch( $data['classid_list'][0] );
            $this->assertSame( array( 'Mela', 'Un frutto' ), array( $apple->name( 'ita-IT' ), $apple->description( 'ita-IT' ) ), $name );
            $this->assertSame( array( '0:ita-IT:Mela' ), $this->classRows( (int)$apple->attribute( 'id' ) ), $name );
        }
        $this->db->query( 'DELETE FROM ezcontentobject_name WHERE language_id > 7' );
    }

    /** XC-39; also without extra languages */
    #[\PHPUnit\Framework\Attributes\DataProvider('packagedLanguages')]
    public function testAPackageWhoseVersionsLackTheLanguage( $code, $extra )
    {
        if ( !$extra )
        {
            $this->database();
            $this->site( array( 'eng-US', 'ger-DE' ) );
        }
        $id = $this->create( 'Hello' );
        $this->translate( $id, $code, 'Eins' );
        $this->translate( $id, $code, 'Zwei' );
        eZModule::setGlobalPathList( array( 'kernel' ) );
        $options = array( 'node_assignment' => 'none', 'related_objects' => 'none', 'embed_objects' => 'none', 'versions' => 'all', 'language_array' => array( $code ) );
        $node = $this->object( $id )->serialize( eZPackage::create( 'languages', array( 'summary' => 'languages' ) ), false, $options );
        $counts = array();
        foreach ( $node->getElementsByTagName( 'version' ) as $version )
            $counts[] = $version->getElementsByTagName( 'object-translation' )->length;
        $this->assertSame( array( 0, 1, 1 ), $counts, 'the first version is only in English' );
        $warnings = array();
        set_error_handler( function ( $number, $message ) use ( &$warnings ) { if ( error_reporting() & $number ) $warnings[] = $message; return true; }, E_WARNING );
        $install = function () use ( $node, $options ) {
            $installed = $options + array( 'language_map' => array(), 'restore_dates' => false, 'top_nodes_map' => array(), 'site_access_map' => array(), 'non-interactive' => true );
            $this->newRequest();
            $this->assertNotFalse( eZContentObject::unserialize( eZPackage::create( 'languages', array( 'summary' => 'languages' ) ), $node, $installed, 14 ) );
        };
        $versions = function ( $id ) { return array_map( 'intval', array_column( $this->db->arrayQuery( "SELECT version FROM ezcontentobject_version WHERE contentobject_id = $id ORDER BY version" ), 'version' ) ); };
        try
        {
            // the object is there: two new versions, not three
            $install();
            $this->assertSame( array(), $warnings );
            $this->assertSame( array( 1, 2, 3, 4, 5 ), $versions( $id ) );
            $this->assertSame( 'Eins', $this->titles( $id, 4 )[$code] );
            $this->assertSame( 'Zwei', $this->titles( $id, 5 )[$code] );

            // it is not there; an object only in an extra language is refused (XC-35)
            if ( !$extra )
            {
                $this->object( $id )->purge();
                $install();
                $this->assertSame( array(), $warnings );
                $new = (int)$this->db->arrayQuery( 'SELECT MAX( id ) AS id FROM ezcontentobject' )[0]['id'];
                $this->assertSame( array( 1, 2 ), $versions( $new ) );
                $this->assertSame( array( array( $code => 'Eins' ), array( $code => 'Zwei' ) ), array( $this->titles( $new, 1 ), $this->titles( $new, 2 ) ) );
            }
        }
        finally
        {
            restore_error_handler();
        }
    }

    public static function packagedLanguages()
    {
        return array( 'one of the 62' => array( 'ger-DE', false ), 'an extra language' => array( 'ita-IT', true ) );
    }

    /** XC-35 */
    public function testAPackageOnlyInExtraLanguages()
    {
        $id = $this->create( 'Hello' );
        $this->translate( $id, 'ita-IT', 'Ciao' );
        eZModule::setGlobalPathList( array( 'kernel' ) );
        $options = array( 'node_assignment' => 'none', 'related_objects' => 'none', 'embed_objects' => 'none', 'versions' => 'current', 'language_array' => array( 'ita-IT' ) );
        $node = $this->object( $id )->serialize( eZPackage::create( 'languages', array( 'summary' => 'languages' ) ), true, $options );
        $this->assertSame( 1, $node->getElementsByTagName( 'object-translation' )->length );
        $remoteID = $node->getAttribute( 'remote_id' );
        $objects = function () { return array_map( 'intval', array_column( $this->db->arrayQuery( 'SELECT id FROM ezcontentobject ORDER BY id' ), 'id' ) ); };
        $install = function ( array $more = array() ) use ( $node, $options ) {
            $installed = $options + $more + array( 'language_map' => array(), 'restore_dates' => false, 'top_nodes_map' => array(), 'site_access_map' => array() );
            $this->newRequest();
            $result = eZContentObject::unserialize( eZPackage::create( 'languages', array( 'summary' => 'languages' ) ), $node, $installed, 14 );
            return array( $result, isset( $installed['error'] ) ? $installed['error'] : array() );
        };
        $refused = function ( array $answer, $case ) use ( $remoteID ) {
            $this->assertFalse( $answer[0], $case );
            $this->assertSame( array( eZContentObject::PACKAGE_ERROR_NO_MAIN_LANGUAGE, $remoteID ), array( $answer[1]['error_code'], $answer[1]['element_id'] ), $case );
            $this->assertStringContainsString( 'only in ita-IT', $answer[1]['description'], $case );
            $this->assertStringContainsString( 'main language', $answer[1]['description'], $case );
            $this->assertSame( 0, $this->db->transactionCounter(), $case );
        };

        // it is there: to replace it or to make a second one needs a main language, and it stays as it is
        foreach ( array( 'replace' => eZContentObject::PACKAGE_REPLACE, 'new' => eZContentObject::PACKAGE_NEW ) as $case => $action )
        {
            $refused( $install( array( 'error' => array( 'error_code' => eZContentObject::PACKAGE_ERROR_EXISTS, 'choosen_action' => $action ) ) ), $case );
            $this->assertSame( array( $id ), $objects(), $case );
            $this->assertSame( $remoteID, $this->object( $id )->attribute( 'remote_id' ), $case );
            $this->assertEquals( array( 'eng-US' => 'Hello', 'ita-IT' => 'Ciao' ), $this->titles( $id ), $case );
        }

        // an update brings the translation
        $title = $node->getElementsByTagName( 'object-translation' )->item( 0 )->getElementsByTagName( 'text' );
        $this->assertGreaterThan( 0, $title->length );
        $title->item( 0 )->nodeValue = 'Ciao 2';
        $this->assertNotFalse( $install( array( 'non-interactive' => true ) )[0] );
        $version = (int)$this->db->arrayQuery( "SELECT MAX( version ) AS version FROM ezcontentobject_version WHERE contentobject_id = $id" )[0]['version'];
        $this->publish( $id, $version );
        $this->assertSame( array( $id ), $objects() );
        $this->assertEquals( array( 'eng-US' => 'Hello', 'ita-IT' => 'Ciao 2' ), $this->titles( $id ) );

        // it is not there
        $this->object( $id )->purge();
        foreach ( array( 'install' => array(), 'without questions' => array( 'non-interactive' => true ), 'as drafts' => array( 'as_drafts' => true ) ) as $case => $more )
        {
            $refused( $install( $more ), $case );
            $this->assertSame( array(), $objects(), $case );
        }
    }

    /** XC-25 */
    public function testTheImportOfAComparisonKeepsThem()
    {
        $id = $this->create( 'Hello' );
        $this->translate( $id, 'gsw-CH', 'Grüezi' );
        $remoteID = $this->object( $id )->attribute( 'remote_id' );
        $before = eZPackageComparisonImport::languageState( $remoteID );
        $this->assertSame( array( array( 'eng-US', 'gsw-CH' ), 1 ), array( $before['languages'], count( $before['extra_ids'] ) ) );
        $this->assertFalse( (bool)eZPackageComparisonImport::languageMaskMismatch( $before ) );
        $this->assertFalse( eZPackageComparisonImport::repairLanguageMask( $before ) );

        // the list of the version lacks the language, its values are there
        $rows = $this->rows( $id );
        $this->db->query( "DELETE FROM exp_content_translation WHERE contentobject_id = $id AND version = {$before['version']}" );
        $this->newRequest();
        $broken = eZPackageComparisonImport::languageState( $remoteID );
        $this->assertTrue( (bool)eZPackageComparisonImport::languageMaskMismatch( $broken ) );
        $this->assertTrue( eZPackageComparisonImport::repairLanguageMask( $broken ) );
        $this->assertSame( array( str_replace( '*', '', $rows[0] ) ), $this->rows( $id ) );

        // the installer made a version without the translation
        $version = $this->object( $id )->createNewVersionIn( 'eng-US' );
        $number = (int)$version->attribute( 'version' );
        $this->db->query( "DELETE FROM ezcontentobject_attribute WHERE contentobject_id = $id AND version = $number AND language_code = 'gsw-CH'" );
        $this->db->query( "UPDATE ezcontentobject SET current_version = $number WHERE id = $id" );
        $this->newRequest();
        $error = '';
        $this->assertTrue( eZPackageComparisonImport::restoreLanguageState( $before, array( 'eng-US' ), $error ), $error );
        $this->assertSame( array( 'eng-US' => 'Hello', 'gsw-CH' => 'Grüezi' ), $this->titles( $id ) );
        $this->assertContains( "$number:gsw-CH", $this->rows( $id ) );
    }

    /** XC-32 publishing copies the other translations in one transaction: all of them or none */
    public function testTheOtherTranslationsAreCopiedTogether()
    {
        if ( $this->db->databaseName() === 'mongo' )
            $this->markTestSkipped( 'The driver of MongoDB has no transactions' );
        $id = $this->create();
        $this->translate( $id, 'gsw-CH', 'Hoi' );
        $this->translate( $id, 'ita-IT', 'Ciao' );
        $version = $this->draft( $id, 'eng-US', 'Hello 2' );
        $read = "SELECT id, language_code FROM ezcontentobject_attribute WHERE contentobject_id = $id AND version = $version ORDER BY id, language_code";
        $before = $this->db->arrayQuery( $read );
        $this->newRequest();
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        $this->db->log = array();
        $this->db->fails = 'Ciao';
        try
        {
            eZContentOperationCollection::copyTranslations( $id, $version );
            $this->fail( 'copied without a translation' );
        }
        catch ( eZDBException $e )
        {
            $this->assertNotEmpty( preg_grep( '/INSERT INTO ezcontentobject_attribute.*Hoi/s', $this->db->log ), 'one was copied before' );
        }
        $this->db->fails = '';
        $this->assertSame( $before, $this->db->arrayQuery( $read ) );

        // a fault in the code, which is no Exception
        $this->newRequest();
        $this->db->breaks = 'INSERT INTO exp_content_translation';
        try
        {
            eZContentOperationCollection::copyTranslations( $id, $version );
            $this->fail( 'copied without a translation' );
        }
        catch ( TypeError $e )
        {
            $this->assertSame( 'broken by the test', $e->getMessage() );
        }
        $this->db->breaks = '';
        $this->assertSame( 0, $this->db->transactionCounter() );
        $this->assertSame( $before, $this->db->arrayQuery( $read ) );
        $this->publish( $id, $version );
        $this->assertSame( array( 'eng-US' => 'Hello 2', 'gsw-CH' => 'Hoi', 'ita-IT' => 'Ciao' ), $this->titles( $id ) );
    }

    /** XC-12 */
    public function testATranslationThatCannotBeSavedStopsTheSaving()
    {
        $id = $this->create();
        $versions = $this->db->arrayQuery( "SELECT * FROM ezcontentobject_version WHERE contentobject_id = $id" );
        foreach ( array( 'INSERT INTO exp_content_translation', 'FROM exp_content_translation' ) as $fails )
        {
            $object = $this->object( $id );
            $this->db->fails = $fails;
            try
            {
                $object->createNewVersionIn( 'gsw-CH', 'eng-US' );
                $this->fail( 'saved without its language' );
            }
            catch ( Exception $e )
            {
                $this->assertNotInstanceOf( 'PHPUnit\Framework\Exception', $e );
            }
            $this->db->fails = '';
            if ( $this->db->transactionCounter() > 0 )
                $this->db->rollback(); // the end of the request
            if ( $this->db->databaseName() === 'mongo' && !$this->db->transactionSupport()['active'] )
                continue; // a standalone server: what was written before the failure stays
            $this->assertSame( $versions, $this->db->arrayQuery( "SELECT * FROM ezcontentobject_version WHERE contentobject_id = $id" ), $fails );
            $this->assertSame( array(), $this->rows( $id ) );
        }
    }
}
