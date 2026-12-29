<?php
/**
 * Languages beyond the 62 that have a bit (expExtraLanguage): their tables, the list, the language set and the two
 * filters. In the database of fixtures/language_test_database.php.
 *
 *  XL-01  the five tables are in share/db_schema.dba, in the schema of every engine, in the update files and in the
 *         upgrade step; names fit Oracle; the id column is 64 bits wide
 *  XL-02  while switched off exp_language is never read, no extra language can be added, and the 63rd is refused as before
 *  XL-03  switched on: the ids, one locale once, the place after the 62nd; a language in use is not removed
 *  XL-04  an extra language is in no mask, whatever makes it, also not in one of all languages
 *  XL-05  expContentLanguageSet
 *  XL-06  the filters give a siteaccess without an extra language the same text, whether the others exist or not
 *  XL-07  sqlFilter() and languagesSQLFilter() with extra languages find the rows the rule names, for names and
 *         attributes, for objects and versions, compared with the rule written in PHP
 *  XL-08  with extra languages no object has, they find what the bit arithmetic finds
 *  XL-09  every call of the filters in the kernel and its extensions names a known table or its kind
 *  XL-10  the pipelines for MongoDB: unchanged without an extra language, ranked by code with one
 *  XL-11  a database that does not answer is not "switched off": the list is not stored, and content is not saved
 *  XL-12  the id of a removed language is not given again, also not one that a leftover row has
 *  XL-13  a URL alias whose action does not fit is refused, not cut
 *  XL-14  the keywords of the extension eztags: found by code when published, and they keep the language in use
 *  XL-15  the bit of a language, with and without the 0th bit, is never the id of an extra language
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentmodel/expExtraLanguageTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/fixtures/own_cache_directory.php';
require_once __DIR__ . '/fixtures/language_test_database.php';

/** The database of the test, which records its statements */
class expExtraLanguageTestDB extends expLanguageTestDriver
{
    use expLanguageTestLog;

    /** also below a lock, where MySQL and PostgreSQL would end the transaction at a missing table */
    protected function failsWithFalse()
    {
        return true;
    }
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expExtraLanguageTest extends PHPUnit\Framework\TestCase
{
    use expContentLanguageOwnCacheDirectory;

    const TABLES = array( 'exp_language', 'exp_content_translation', 'exp_class_translation', 'exp_state_translation', 'exp_urlalias' );

    /** @var expExtraLanguageTestDB */
    private $db;

    protected function setUp(): void
    {
        chdir( self::root() );
        if ( expLanguageTestDatabase::missing() !== null )
            $this->markTestSkipped( expLanguageTestDatabase::missing() );
        $this->useOwnCacheDirectory();
        $this->db = expLanguageTestDatabase::create( 'expExtraLanguageTestDB' );
        eZDB::setInstance( $this->db );
        $this->insert( 'ezcontent_language', array( 'id' => 2, 'locale' => 'eng-US', 'name' => 'English', 'disabled' => 0 ) );
        $this->insert( 'ezcontent_language', array( 'id' => 4, 'locale' => 'ger-DE', 'name' => 'German', 'disabled' => 0 ) );
        $this->insert( 'ezcontent_language', array( 'id' => 8, 'locale' => 'fre-FR', 'name' => 'French', 'disabled' => 0 ) );
        eZContentLanguage::expireCache();
    }

    protected function tearDown(): void
    {
        $this->removeOwnCacheDirectory();
    }

    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    private static function read( $file )
    {
        return (string)file_get_contents( self::root() . '/' . $file );
    }

    private function insert( $table, array $row )
    {
        $values = array();
        foreach ( $row as $value )
            $values[] = is_int( $value ) ? $value : "'" . $this->db->escapeString( $value ) . "'";
        $this->assertNotFalse( $this->db->query( "INSERT INTO $table ( " . implode( ', ', array_keys( $row ) ) . ' ) VALUES ( ' . implode( ', ', $values ) . ' )' ), $table );
    }

    private function switchOn( $state = expExtraLanguageState::ENABLED )
    {
        $this->db->query( "DELETE FROM ezsite_data WHERE name = '" . expExtraLanguageState::NAME . "'" );
        $this->insert( 'ezsite_data', array( 'name' => expExtraLanguageState::NAME, 'value' => $state ) );
        eZContentLanguage::expireCache();
    }

    /** the siteaccess's languages, the most prioritized first */
    private function site( array $codes )
    {
        unset( $GLOBALS['eZContentLanguagePrioritizedLanguages'] );
        $GLOBALS['eZContentLanguagePrioritizedLanguages'] = array_map( array( 'eZContentLanguage', 'fetchByLocale' ), $codes );
    }

    /** XL-01 what the installer makes from share/db_schema.dba: an index on a text needs a length on MySQL and no CLOB on Oracle */
    public function testTheTextOfAnAddressCanBeIndexed()
    {
        $schema = eZDbSchema::read( 'share/db_schema.dba', true );
        $schema['schema'] = array_intersect_key( $schema['schema'], array( '_info' => 1, 'exp_urlalias' => 1, 'ezurlalias_ml' => 1 ) );
        $mysql = new eZMysqlSchema( $schema + array( 'instance' => expKernelTableSchema::nullDB() ) );
        $sql = $mysql->generateSchemaFile( $mysql->schema( array( 'format' => 'local' ) ), array( 'table_type' => 'innodb' ) );
        $this->assertMatchesRegularExpression( '/KEY ezurlalias_ml_text \(\s*text\(\s*32\s*\)/', $sql );
        $this->assertMatchesRegularExpression( '/KEY exp_urlalias_text \(\s*text\(\s*32\s*\)/', $sql );
        $rules = eZINI::instance( 'dbschema.ini' )->group( 'oracle' );
        $this->assertSame( 'longtext;varchar(3000)', $rules['ColumnTypeTranslation']['exp_urlalias.text'] );
    }

    public static function engineFiles()
    {
        $files = array();
        foreach ( glob( self::root() . '/kernel/sql/*/{kernel_schema,schema}.sql', GLOB_BRACE ) as $path )
            $files[basename( dirname( $path ) )] = array( 'kernel/sql/' . basename( dirname( $path ) ) . '/' . basename( $path ) );
        foreach ( array( 'mysql', 'postgresql', 'sqlite' ) as $engine )
            $files["update $engine"] = array( "update/database/$engine/6.0/dbupdate-6.0.0-6.0.15.sql" );
        return $files;
    }

    /** XL-01 */
    #[\PHPUnit\Framework\Attributes\DataProvider('engineFiles')]
    public function testEveryEngineHasTheTables( $file )
    {
        $sql = self::read( $file );
        foreach ( self::TABLES as $table )
        {
            $definition = expKernelTableSchema::read( self::root() . '/share/db_schema.dba' )[$table];
            $this->assertSame( 1, preg_match( '/CREATE (?:COLUMN )?TABLE (?:IF NOT EXISTS )?' . $table . ' \((.*?)\n\s*\)/s', $sql, $m ), "$file $table" );
            foreach ( array_keys( $definition['fields'] ) as $column )
                $this->assertMatchesRegularExpression( '/^\s*["\[]?' . $column . '["\]]? /mi', $m[1], "$file $table $column" );
            foreach ( $definition['indexes'] as $name => $index )
            {
                $this->assertLessThanOrEqual( 30, strlen( $name ), "Oracle names: $name" );
                if ( $index['type'] === 'primary' )
                    $this->assertMatchesRegularExpression( '/PRIMARY KEY\s*\(\s*' . implode( '\s*,\s*', array_map( function ( $c ) { return '["\[]?' . $c . '["\]]?'; }, $index['fields'] ) ) . '\s*\)/i', $sql, "$file $table" );
                else
                    $this->assertMatchesRegularExpression( '/' . $name . '\b/i', $sql, "$file $name" );
            }
        }
        $this->assertSame( 'bigint', $definition['fields']['language_id']['type'] );
    }

    /** XL-01 */
    public function testTheUpgradeStep()
    {
        $step = new expUpgradeStepExtraLanguageTables();
        $this->assertSame( self::TABLES, $step->tables() );
        $this->assertSame( array_merge( array( 'exp_language' ), expExtraLanguage::TABLES ), self::TABLES );
        $this->assertStringContainsString( "\nStepList[]=expUpgradeStepExtraLanguageTables\n", self::read( 'settings/upgrade.ini' ) );
    }

    /** XL-02 */
    public function testSwitchedOffNothingIsReadOrAdded()
    {
        $this->insert( 'exp_language', array( 'id' => expExtraLanguage::FIRST_ID, 'locale' => 'gsw-CH', 'name' => 'Swiss German', 'disabled' => 0 ) );
        foreach ( array( null, expExtraLanguageState::PENDING ) as $state )
        {
            if ( $state !== null )
                $this->switchOn( $state );
            $this->db->log = array();
            $this->assertSame( array( 2, 8, 4 ), array_keys( eZContentLanguage::fetchList( true ) ) );
            $this->assertCount( 2, $this->db->log, "the languages and the state:\n" . implode( "\n", $this->db->log ) );
            $this->assertFalse( eZContentLanguage::addLanguage( 'ita-IT', 'Italian', true ) );
            $this->assertSame( 'More than 62 languages are not switched on.', eZContentLanguage::addLanguageError() );
            $this->assertStringNotContainsString( 'exp_language', implode( "\n", $this->db->log ) );
        }
        for ( $place = 4; $place <= 62; $place++ )
            $this->insert( 'ezcontent_language', array( 'id' => 1 << $place, 'locale' => "l$place", 'name' => "l$place", 'disabled' => 0 ) );
        $this->assertFalse( eZContentLanguage::addLanguage( 'ita-IT', 'Italian' ) );
        $this->assertSame( 'Too many languages, cannot add more!', eZContentLanguage::addLanguageError() );
    }

    /** XL-03 */
    public function testAddingAndRemoving()
    {
        $this->switchOn();
        $first = eZContentLanguage::addLanguage( 'ita-IT', 'Italian', true );
        $this->assertInstanceOf( 'expExtraLanguage', $first );
        $this->assertSame( 1000000001, (int)$first->attribute( 'id' ) );
        $this->assertSame( 0, $first->attribute( 'mask' ) );
        $this->assertTrue( $first->attribute( 'is_extra' ) );
        $this->assertSame( 1000000003, (int)eZContentLanguage::addLanguage( 'dut-NL', 'Dutch', true )->attribute( 'id' ) );
        $this->assertSame( 1000000001, (int)eZContentLanguage::addLanguage( 'ita-IT', 'Italian' )->attribute( 'id' ), 'a locale exists once' );
        $this->assertSame( 16, (int)eZContentLanguage::addLanguage( 'esl-ES', 'Spanish' )->attribute( 'id' ), 'a free bit first' );
        $this->assertSame( array( 2, 8, 4, 16, 1000000003, 1000000001 ), array_keys( eZContentLanguage::fetchList( true ) ) );
        $this->assertInstanceOf( 'expExtraLanguage', eZContentLanguage::fetch( 1000000001 ) );

        for ( $place = 5; $place <= 62; $place++ )
            $this->insert( 'ezcontent_language', array( 'id' => 1 << $place, 'locale' => "l$place", 'name' => "l$place", 'disabled' => 0 ) );
        $this->assertSame( 1000000005, (int)eZContentLanguage::addLanguage( 'pol-PL', 'Polish' )->attribute( 'id' ), 'no bit is free' );

        $rows = array( 'exp_content_translation' => array( 'contentobject_id' => 1, 'version' => 1 ), 'exp_class_translation' => array( 'contentclass_id' => 1 ),
                       'exp_state_translation' => array( 'owner_type' => 1, 'owner_id' => 1 ), 'exp_urlalias' => array( 'parent' => 0, 'text' => 'a', 'text_md5' => md5( 'a' ) ) );
        $this->assertSame( expExtraLanguage::TABLES, array_keys( $rows ) );
        foreach ( $rows as $table => $row )
        {
            $this->insert( $table, $row + array( 'language_id' => 1000000001 ) );
            $this->assertFalse( eZContentLanguage::removeLanguage( 1000000001 ), $table );
            $this->db->query( "DELETE FROM $table" );
        }
        $this->assertTrue( eZContentLanguage::removeLanguage( 1000000001 ) );
        $this->assertFalse( eZContentLanguage::fetchByLocale( 'ita-IT' ) );
        $this->assertInstanceOf( 'eZContentLanguage', eZContentLanguage::fetchByLocale( 'esl-ES' ) );
    }

    /** four extra languages after the three with a bit */
    private function extraLanguages()
    {
        $this->switchOn();
        foreach ( array( 'gsw-CH', 'ita-IT', "o'x-XX", 'dut-NL' ) as $code )
            $this->assertInstanceOf( 'expExtraLanguage', eZContentLanguage::addLanguage( $code === "o'x-XX" ? 'esl-ES' : $code, $code, true ) );
        // a code that has to be escaped
        $this->db->query( "UPDATE exp_language SET locale = 'o''x-XX' WHERE locale = 'esl-ES'" );
        eZContentLanguage::expireCache();
    }

    /** as the kernel writes it for this database */
    private function maskFilter( $mask )
    {
        return $this->db->databaseName() === 'oracle' ? "bitand( ezcontentobject.language_mask, $mask ) > 0" : "ezcontentobject.language_mask & $mask > 0";
    }

    /** XL-04 */
    public function testNoMaskHasAnExtraLanguage()
    {
        $this->extraLanguages();
        $all = array( 'eng-US', 'ger-DE', 'fre-FR', 'gsw-CH', 'ita-IT', 'dut-NL' );
        $this->site( $all );
        $this->assertSame( 15, eZContentLanguage::maskForRealLanguages() );
        $this->assertSame( 14, eZContentLanguage::maskByLocale( $all ) );
        $this->assertSame( 0, eZContentLanguage::maskByLocale( 'gsw-CH' ) );
        $this->assertSame( 1, eZContentLanguage::maskByLocale( 'gsw-CH', true ) );
        $this->assertStringContainsString( $this->maskFilter( 15 ), eZContentLanguage::languagesSQLFilter( 'ezcontentobject' ) );
        // the ids of the extra languages have the bits of the first languages and many others
        $this->assertSame( array( 'eng-US', 'fre-FR', 'ger-DE' ), array_keys( eZContentLanguage::languagesByMask( PHP_INT_MAX ) ) );
        $this->assertSame( array( 'eng-US', 'ger-DE', 'fre-FR' ), array_keys( eZContentLanguage::prioritizedLanguagesByMask( PHP_INT_MAX ) ) );
        $this->site( array( 'gsw-CH', 'fre-FR' ) );
        $this->assertSame( 'fre-FR', eZContentLanguage::topPriorityLanguageByMask( PHP_INT_MAX )->attribute( 'locale' ) );
        $this->assertSame( array( 'fre-FR' ), eZContentLanguage::decodeLanguageMask( 1, true )['language_list'], 'the default language has a bit' );
        $this->assertSame( 'gsw-CH', eZContentLanguage::topPriorityLanguage()->attribute( 'locale' ) );
    }

    /** XL-05 */
    public function testTheLanguageSet()
    {
        $this->extraLanguages();
        $extra = (int)eZContentLanguage::idByLocale( 'gsw-CH' );
        $set = expContentLanguageSet::fromMask( 3 );
        $more = $set->with( 'gsw-CH' )->with( 4 )->with( $extra )->with( 'xxx-XX' );
        $this->assertSame( array(), $set->extraIDs(), 'a set never changes' );
        $this->assertSame( array( 7, array( $extra ) ), array( $more->mask(), $more->extraIDs() ) );
        $this->assertTrue( $more->isAlwaysAvailable() );
        $this->assertTrue( $more->has( 'gsw-CH' ) && $more->has( $extra ) && $more->has( 'ger-DE' ) && $more->has( eZContentLanguage::fetch( 2 ) ) );
        $this->assertFalse( $more->has( 'fre-FR' ) || $more->has( 'ita-IT' ) || $more->has( 'xxx-XX' ) || $more->has( 1 ) );
        $this->assertSame( array( 'eng-US', 'ger-DE', 'gsw-CH' ), $more->codes() );
        $this->assertTrue( $more->without( 'gsw-CH' )->without( 'ger-DE' )->equals( $set ) );
        $this->assertTrue( expContentLanguageSet::fromLanguages( array( 'gsw-CH', 'eng-US' ), true )->union( expContentLanguageSet::fromMask( 4 ) )->equals( $more ) );
        $this->assertTrue( expContentLanguageSet::fromMask( 1 )->isEmpty() );
        $this->assertFalse( expContentLanguageSet::fromMask( 0, array( $extra ) )->isEmpty() );
        $this->expectException( InvalidArgumentException::class );
        expContentLanguageSet::fromMask( 1, array( 4 ) );
    }

    /** XL-06 */
    public function testTheTextIsTheSameWithoutAnExtraLanguageInTheSiteaccess()
    {
        $texts = array();
        foreach ( array( false, true ) as $withExtra )
        {
            if ( $withExtra )
                $this->extraLanguages();
            $this->site( array( 'ger-DE', 'eng-US' ) );
            foreach ( array( false, 'fre-FR' ) as $lang )
                $texts[$withExtra][] = eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject', 'language_id', 'language_mask', $lang );
            $texts[$withExtra][] = eZContentLanguage::sqlFilter( 'a0', 'ezcontentobject' );
            $texts[$withExtra][] = eZContentLanguage::languagesSQLFilter( 'ezcontentobject' );
            $texts[$withExtra][] = eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' );
        }
        $this->assertSame( $texts[false], $texts[true] );
        $this->assertSame( "\n " . $this->maskFilter( 7 ) . " \n", $texts[true][3] );
        $this->assertStringNotContainsString( 'CASE', implode( '', $texts[true] ) );

        // with an extra language put in front the codes are ranked; tables with bits only keep the bits
        $this->assertStringContainsString( 'CASE', eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject', 'language_id', 'language_mask', 'gsw-CH' ) );
        $class = eZContentLanguage::sqlFilter( 'ezcontentclass_name', 'cc' );
        $this->site( array( 'gsw-CH', 'ger-DE', 'ita-IT', 'eng-US' ) );
        $this->assertSame( $class, eZContentLanguage::sqlFilter( 'ezcontentclass_name', 'cc' ) );
        $this->assertSame( $texts[true][4], eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' ) );
        $this->assertSame( $texts[true][2], eZContentLanguage::sqlFilter( 'a0', 'ezcontentobject' ), 'an unknown alias keeps the bits' );
    }

    /**
     * Objects in many combinations of the languages. Each has two attributes and an old version in English only.
     *
     * @return array object id => array( codes, the always available code or false )
     */
    private function objects( array $codes )
    {
        $objects = array();
        $attributeID = 1;
        for ( $bits = 1; $bits < 1 << count( $codes ); $bits++ )
        {
            $has = array();
            foreach ( $codes as $index => $code )
                if ( $bits & 1 << $index )
                    $has[] = $code;
            $main = false;
            foreach ( $has as $code )
                if ( $main === false && !eZContentLanguage::fetchByLocale( $code )->isExtra() )
                    $main = $code;
            // the main language always has a bit
            if ( $main === false )
                continue;
            foreach ( array( false, $main ) as $always )
            {
                $id = count( $objects ) + 1;
                $objects[$id] = array( $has, $always );
                $set = expContentLanguageSet::fromLanguages( $has, $always !== false );
                $this->insert( 'ezcontentobject', array( 'id' => $id, 'current_version' => 2, 'language_mask' => $set->mask(), 'initial_language_id' => eZContentLanguage::idByLocale( $main ), 'name' => '' ) );
                foreach ( array( 1 => array( 'eng-US' ), 2 => $has ) as $version => $versionCodes )
                {
                    $versionSet = $version === 2 ? $set : expContentLanguageSet::fromLanguages( $versionCodes );
                    $this->insert( 'ezcontentobject_version', array( 'id' => 10 * $id + $version, 'contentobject_id' => $id, 'version' => $version, 'language_mask' => $versionSet->mask() ) );
                    foreach ( $versionSet->extraIDs() as $extraID )
                        $this->insert( 'exp_content_translation', array( 'contentobject_id' => $id, 'version' => $version, 'language_id' => $extraID ) );
                    foreach ( $versionCodes as $code )
                    {
                        $languageID = eZContentLanguage::fetchByLocale( $code )->mask() | ( $version === 2 && $code === $always ? 1 : 0 );
                        $this->insert( 'ezcontentobject_name', array( 'contentobject_id' => $id, 'content_version' => $version, 'content_translation' => $code, 'real_translation' => $code, 'language_id' => $languageID, 'name' => $code ) );
                        foreach ( array( 1, 2 ) as $classAttributeID )
                            $this->insert( 'ezcontentobject_attribute', array( 'id' => $attributeID++, 'contentobject_id' => $id, 'version' => $version, 'contentclassattribute_id' => $classAttributeID, 'language_code' => $code, 'language_id' => $languageID ) );
                    }
                }
            }
        }
        return $objects;
    }

    private function found( $sql )
    {
        $rows = $this->db->arrayQuery( $sql );
        $this->assertIsArray( $rows, $sql );
        $found = array();
        foreach ( $rows as $row )
            $found[(int)$row['object_id']][] = (string)$row['code'];
        ksort( $found );
        return $found;
    }

    /** the rule: the first of the siteaccess's languages, else the always available one, else none */
    private static function expected( array $objects, array $site, $times = 1 )
    {
        $expected = array();
        foreach ( $objects as $id => list( $has, $always ) )
        {
            $wanted = array_values( array_intersect( $site, $has ) );
            $code = $wanted ? $wanted[0] : $always;
            if ( $code !== false )
                $expected[$id] = array_fill( 0, $times, $code );
        }
        return $expected;
    }

    private function names()
    {
        return $this->found( "SELECT con.contentobject_id AS object_id, con.content_translation AS code FROM ezcontentobject co
                              INNER JOIN ezcontentobject_name con ON co.id = con.contentobject_id AND co.current_version = con.content_version
                              WHERE " . eZContentLanguage::sqlFilter( 'con', 'co', 'language_id', 'language_mask', false, expExtraLanguageFilter::NAME ) );
    }

    /** XL-07 */
    public function testTheFiltersWithExtraLanguages()
    {
        $this->extraLanguages();
        $objects = $this->objects( array( 'eng-US', 'ger-DE', 'fre-FR', 'gsw-CH', "o'x-XX" ) );
        $this->assertCount( 56, $objects );
        $sites = array( array( 'gsw-CH' ), array( 'gsw-CH', 'ger-DE', 'eng-US' ), array( 'ger-DE', 'gsw-CH' ), array( "o'x-XX", 'fre-FR', 'gsw-CH', 'eng-US' ),
                        array( 'ita-IT', 'fre-FR' ), array( 'eng-US', 'ger-DE', 'fre-FR', 'gsw-CH', "o'x-XX", 'ita-IT', 'dut-NL' ) );
        foreach ( $sites as $site )
        {
            $this->site( $site );
            $text = implode( ', ', $site );
            $this->assertSame( self::expected( $objects, $site ), $this->names(), $text );

            $attributes = "SELECT ezcontentobject_attribute.contentobject_id AS object_id, ezcontentobject_attribute.language_code AS code
                           FROM ezcontentobject_attribute, ezcontentobject_version
                           WHERE ezcontentobject_attribute.contentobject_id = ezcontentobject_version.contentobject_id AND
                                 ezcontentobject_attribute.version = ezcontentobject_version.version AND ezcontentobject_version.version = 2 AND ";
            $this->assertSame( self::expected( $objects, $site, 2 ),
                               $this->found( $attributes . eZContentLanguage::sqlFilter( 'ezcontentobject_attribute', 'ezcontentobject_version' ) ), $text );
            $this->assertSame( array_keys( self::expected( $objects, $site ) ),
                               array_keys( $this->found( "SELECT id AS object_id, '' AS code FROM ezcontentobject WHERE " . eZContentLanguage::languagesSQLFilter( 'ezcontentobject' ) ) ), $text );
            $this->assertSame( array_keys( self::expected( $objects, $site ) ),
                               array_keys( $this->found( "SELECT contentobject_id AS object_id, '' AS code FROM ezcontentobject_version WHERE version = 2 AND " . eZContentLanguage::languagesSQLFilter( 'ezcontentobject_version' ) ) ), $text );
            // the old version exists in English only
            $this->assertCount( in_array( 'eng-US', $site, true ) ? 56 : 0,
                                $this->db->arrayQuery( 'SELECT id FROM ezcontentobject_version WHERE version = 1 AND ' . eZContentLanguage::languagesSQLFilter( 'ezcontentobject_version' ) ), $text );
        }
        // one language put in front
        $this->site( array( 'eng-US' ) );
        $this->assertSame( self::expected( $objects, array( 'gsw-CH', 'eng-US' ) ),
                           $this->found( "SELECT ezcontentobject.id AS object_id, content_translation AS code FROM ezcontentobject, ezcontentobject_name
                                          WHERE ezcontentobject.id = contentobject_id AND current_version = content_version AND " .
                                         eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject', 'language_id', 'language_mask', 'gsw-CH' ) ) );
    }

    /** XL-14 */
    public function testKeywordsOfTags()
    {
        $this->extraLanguages();
        $this->db->query( 'CREATE TABLE eztags ( id INTEGER PRIMARY KEY, main_language_id INTEGER, language_mask INTEGER )' );
        $this->db->query( 'CREATE TABLE eztags_keyword ( keyword_id INTEGER, language_id INTEGER, keyword VARCHAR(255), locale VARCHAR(20), status INTEGER )' );
        $tags = array( 1 => array( 'eng-US' => 1 ), 2 => array( 'eng-US' => 1, 'gsw-CH' => 1 ), 3 => array( 'eng-US' => 1, 'gsw-CH' => 0 ) );
        foreach ( $tags as $id => $keywords )
        {
            $this->insert( 'eztags', array( 'id' => $id, 'main_language_id' => 2, 'language_mask' => 2 ) );
            foreach ( $keywords as $code => $status )
                $this->insert( 'eztags_keyword', array( 'keyword_id' => $id, 'language_id' => eZContentLanguage::fetchByLocale( $code )->mask(), 'keyword' => $code, 'locale' => $code, 'status' => $status ) );
        }
        $expected = array( 'gsw-CH' => array( 2 => array( 'gsw-CH' ) ),
                           'gsw-CH,eng-US' => array( 1 => array( 'eng-US' ), 2 => array( 'gsw-CH' ), 3 => array( 'eng-US' ) ),
                           'eng-US,gsw-CH' => array( 1 => array( 'eng-US' ), 2 => array( 'eng-US' ), 3 => array( 'eng-US' ) ) );
        foreach ( $expected as $site => $found )
        {
            $this->site( explode( ',', $site ) );
            $this->assertSame( $found, $this->found( 'SELECT eztags.id AS object_id, eztags_keyword.locale AS code FROM eztags, eztags_keyword WHERE eztags.id = eztags_keyword.keyword_id AND ' .
                eZContentLanguage::languagesSQLFilter( 'eztags' ) . ' AND ' . eZContentLanguage::sqlFilter( 'eztags_keyword', 'eztags' ) ), $site );
        }

        // a draft would show nothing without its language either
        $id = eZContentLanguage::fetchByLocale( 'gsw-CH' )->attribute( 'id' );
        $this->assertFalse( (bool)eZContentLanguage::removeLanguage( $id ) );
        $this->db->query( 'DELETE FROM eztags_keyword WHERE language_id = 0 AND status = 1' );
        $this->assertFalse( (bool)eZContentLanguage::removeLanguage( $id ) );
        $this->db->query( 'DELETE FROM eztags_keyword WHERE language_id = 0' );
        $this->assertTrue( (bool)eZContentLanguage::removeLanguage( $id ) );
    }

    /** XL-08 */
    public function testExtraLanguagesNoObjectHasChangeNothing()
    {
        $this->extraLanguages();
        $this->objects( array( 'eng-US', 'ger-DE', 'fre-FR' ) );
        foreach ( array( array( 'ger-DE' ), array( 'fre-FR', 'eng-US' ), array( 'eng-US', 'ger-DE', 'fre-FR' ) ) as $site )
        {
            $this->site( $site );
            $bits = $this->names();
            $this->site( array_merge( array( 'dut-NL' ), $site ) );
            $this->assertSame( $bits, $this->names(), implode( ', ', $site ) );
        }
    }

    /** XL-09 */
    public function testEveryCallNamesAKnownTableOrItsKind()
    {
        // a variable with one of the names of URL alias tables, or ezcontentclass_name
        $known = array( 'kernel/classes/ezurlaliasml.php' => array( '$table' ), 'kernel/classes/ezcontentclassname.php' => array( '$languageListTable' ) );
        $calls = 0;
        $files = new RegexIterator( new RecursiveIteratorIterator( new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator( self::root() . '/kernel', FilesystemIterator::SKIP_DOTS ), function ( $file ) { return !$file->isLink(); } ) ), '/\.php$/' );
        foreach ( $files as $file )
        {
            $path = str_replace( '\\', '/', substr( $file->getPathname(), strlen( self::root() ) + 1 ) );
            if ( $path === 'kernel/classes/ezcontentlanguage.php' )
                continue;
            $code = '';
            foreach ( token_get_all( file_get_contents( $file->getPathname() ) ) as $token )
                $code .= is_array( $token ) ? ( in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ? ' ' : $token[1] ) : $token;
            preg_match_all( '/eZContentLanguage::(?:languagesSQLFilter|sqlFilter)\(\s*([^,)]+?)\s*([,)][^;]*)/', $code, $matches, PREG_SET_ORDER );
            foreach ( $matches as $match )
            {
                $calls++;
                $table = trim( $match[1], "'\"" );
                $this->assertTrue( isset( expExtraLanguageFilter::TABLES[$table] ) || strpos( $match[2], 'expExtraLanguageFilter::' ) !== false ||
                                   ( isset( $known[$path] ) && in_array( $table, $known[$path], true ) ), "$path: the filter for $table" );
            }
        }
        $this->assertGreaterThan( 40, $calls );
    }

    /** XL-10 */
    public function testThePipelinesForMongoDB()
    {
        $this->extraLanguages();
        $this->site( array( 'ger-DE', 'eng-US' ) );
        $info = eZContentObjectTreeNode::mongoLanguageInfo();
        $this->assertSame( array( 'mask' => 7, 'ids' => array( 4, 2 ) ), $info );
        $this->assertSame( array( array( '$match' => array( 'language_mask' => array( '$bitsAnySet' => 7 ) ) ) ), eZContentObjectTreeNode::mongoLanguageStages( $info ) );
        $this->assertStringContainsString( '$switch', json_encode( eZContentObjectTreeNode::mongoNameLookupPipeline( $info ) ) );

        $this->site( array( 'ger-DE', 'gsw-CH', 'eng-US' ) );
        $info = eZContentObjectTreeNode::mongoLanguageInfo();
        $id = eZContentLanguage::idByLocale( 'gsw-CH' );
        $this->assertSame( array( 'mask' => 7, 'ids' => array( 4, 2 ), 'extra' => array( $id ), 'codes' => array( 'ger-DE', 'gsw-CH', 'eng-US' ) ), $info );
        $stages = eZContentObjectTreeNode::mongoLanguageStages( $info );
        $this->assertSame( 'exp_content_translation', $stages[0]['$lookup']['from'] );
        $this->assertCount( 2, $stages[1]['$match']['$or'] );
        $name = json_encode( eZContentObjectTreeNode::mongoNameLookupPipeline( $info ) );
        $this->assertStringContainsString( '"$indexOfArray":[{"$literal":["ger-DE","gsw-CH","eng-US"]},"$content_translation"]', $name );
    }

    public static function unreadable()
    {
        return array( 'the state' => array( 'FROM ezsite_data' ), 'the languages' => array( 'FROM exp_language' ) );
    }

    /**
     * XL-11
     *
     * @dataProvider unreadable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('unreadable')]
    public function testAFailedReadIsNotSwitchedOff( $table )
    {
        $this->extraLanguages();
        $cache = eZSys::cacheDirectory() . '/ezcontentlanguage_cache.php';
        $handler = eZClusterFileHandler::instance( $cache );
        $handler->fileDelete( $cache );
        eZContentLanguage::expireCache();

        $this->db->fails = $table;
        $this->assertSame( array( 2, 8, 4 ), array_keys( eZContentLanguage::fetchList() ) );
        $this->assertFalse( $handler->fileExists( $cache ), 'the list is not stored' );
        $this->assertFalse( eZContentLanguage::addLanguage( 'pol-PL', 'Polish' ) );
        $this->assertStringContainsString( 'could not be read', eZContentLanguage::addLanguageError() );
        try
        {
            eZContentLanguage::requireCompleteList();
            $this->fail( 'content would be saved' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'nothing was saved', $e->getMessage() );
        }

        // it answers again
        $this->db->fails = '';
        eZContentLanguage::requireCompleteList();
        $this->assertCount( 7, eZContentLanguage::fetchList() );
        $this->assertCount( 4, eZContentLanguage::extraIDs() );
        $this->assertTrue( $handler->fileExists( $cache ) );
    }

    /** XL-11 */
    public function testNoRowIsSwitchedOff()
    {
        $this->assertSame( '', expExtraLanguageState::read() );
        eZContentLanguage::requireCompleteList();
        $this->assertSame( array(), eZContentLanguage::extraIDs() );
        $this->assertTrue( eZClusterFileHandler::instance()->fileExists( eZSys::cacheDirectory() . '/ezcontentlanguage_cache.php' ) );
    }

    /** XL-15 */
    public function testNoBitOfALanguageIsTakenForAnExtraLanguage()
    {
        for ( $place = 0; $place <= 62; $place++ )
            foreach ( array( 1 << $place, 1 << $place | 1 ) as $value )
            {
                $this->assertFalse( expExtraLanguage::isExtraID( $value ), "$value" );
                $this->assertFalse( expExtraLanguage::isExtraID( (string)$value ), "'$value'" );
            }
        foreach ( array( expExtraLanguage::FIRST_ID, 1000000003, 1073741823, 1073741827, 2147483647, 2147483651, PHP_INT_MAX ) as $id )
            $this->assertTrue( expExtraLanguage::isExtraID( $id ), "$id" );
        foreach ( array( 0, -1, 3, 999999999, 1000000002, false, '' ) as $value )
            $this->assertFalse( expExtraLanguage::isExtraID( $value ), var_export( $value, true ) );

        // and no language gets such an id
        $this->switchOn();
        foreach ( array( 1073741821 => 1073741823, 1073741823 => 1073741827, 2147483647 => 2147483651, 4294967295 => 4294967299 ) as $highest => $next )
            $this->assertSame( $next, expExtraLanguage::takeID( array( $highest ) ) );
    }

    /** XL-12 */
    public function testAnIDIsNeverGivenTwice()
    {
        $this->switchOn();
        $id = function ( $code ) { return (int)eZContentLanguage::addLanguage( $code, $code, true )->attribute( 'id' ); };
        $this->assertSame( 1000000001, $id( 'ita-IT' ) );
        $this->assertTrue( eZContentLanguage::removeLanguage( 1000000001 ) );
        $this->assertSame( 1000000003, $id( 'dut-NL' ), 'the only one was removed' );

        // a save at the moment of the removal left a row; also when the note in ezsite_data is gone
        $rows = array( 'exp_content_translation' => array( 'contentobject_id' => 1, 'version' => 1 ), 'exp_class_translation' => array( 'contentclass_id' => 1 ),
                       'exp_state_translation' => array( 'owner_type' => 1, 'owner_id' => 1 ), 'exp_urlalias' => array( 'parent' => 0, 'text' => 'a', 'text_md5' => md5( 'a' ) ) );
        $last = 1000000003;
        foreach ( $rows as $table => $row )
        {
            $this->insert( $table, $row + array( 'language_id' => $last + 2 ) );
            $this->db->query( "DELETE FROM ezsite_data WHERE name = '" . expExtraLanguage::LAST_ID_NAME . "'" );
            $new = $id( 'pol-PL' );
            $this->assertSame( $last + 4, $new, $table );
            $this->assertTrue( eZContentLanguage::removeLanguage( $new ) );
            $last = $new;
        }

        // the note cannot be read: no language rather than an id twice
        $this->db->fails = expExtraLanguage::LAST_ID_NAME;
        $this->assertFalse( eZContentLanguage::addLanguage( 'pol-PL', 'Polish', true ) );
        $this->assertStringContainsString( 'could not be read', eZContentLanguage::addLanguageError() );
    }

    /** XL-13 */
    public function testAnActionThatDoesNotFitIsRefused()
    {
        $fits = 'module:' . str_repeat( 'a', 248 );
        $this->assertSame( $fits, expExtraLanguageURLAlias::checkedAction( $fits ) );
        foreach ( array( $fits . 'a', str_repeat( "\u{e4}", 128 ) ) as $action )
        {
            try
            {
                expExtraLanguageURLAlias::checkedAction( $action );
                $this->fail( 'an action was accepted that would be cut' );
            }
            catch ( InvalidArgumentException $e )
            {
                $this->assertStringContainsString( '256 bytes', $e->getMessage() );
            }
        }
    }
}
