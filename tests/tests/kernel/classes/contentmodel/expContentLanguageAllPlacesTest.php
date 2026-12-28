<?php
/**
 * An installation with all the languages it can have (eZContentLanguage::maxCount(), 62 on 64 bit):
 *
 *  - sqlFilter() names exactly one row per object, the one in the most prioritized language the object has, also
 *    with a language put in front of the list, whose rank went one bit too far: into the sign of the number on
 *    SQLite and PostgreSQL, and into a rounded number with an exponent on Oracle
 *  - languagesSQLFilter() finds an object of any single language
 *  - decodeLanguageMask() and the URL alias list know the last language too, and a mask with all of them
 *
 * The SQL is run on an SQLite database in memory; the installation's database is not used.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/datatypes/eZDatatypeTestFixtures.php';

class expContentLanguageAllPlacesTestDatabase extends eZDatatypeTestNoDatabase
{
    public $engine = 'sqlite';

    function databaseName()
    {
        return $this->engine;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expContentLanguageAllPlacesTest extends PHPUnit\Framework\TestCase
{
    const GLOBAL_NAMES = array( 'eZDBGlobalInstance', 'eZContentLanguageList', 'eZContentLanguageMask', 'eZContentLanguagePrioritizedLanguages',
                                'eZContentLanguagePrioritizedLanguagesSet', 'eZContentLanguagePrioritizedLanguagesStack' );

    private $saved = array();

    /** @var expContentLanguageAllPlacesTestDatabase */
    private $db;

    /** @var SQLite3 */
    private $sqlite;

    protected function setUp(): void
    {
        if ( PHP_INT_SIZE < 8 )
            $this->markTestSkipped( 'needs 64 bit integers' );
        chdir( dirname( __DIR__, 5 ) );
        foreach ( self::GLOBAL_NAMES as $name )
        {
            if ( array_key_exists( $name, $GLOBALS ) )
                $this->saved[$name] = $GLOBALS[$name];
        }
        $this->db = new expContentLanguageAllPlacesTestDatabase();
        eZDB::setInstance( $this->db );

        // The languages by id; the last one added is the first one of the site
        $languages = array();
        for ( $place = 1; $place <= eZContentLanguage::maxCount(); $place++ )
        {
            $id = 1 << $place;
            $languages[$id] = new eZContentLanguage( array( 'id' => $id, 'locale' => 'l' . $place, 'name' => 'Language ' . $place, 'disabled' => 0 ) );
        }
        $GLOBALS['eZContentLanguageList'] = $languages;
        $GLOBALS['eZContentLanguagePrioritizedLanguages'] = array_values( array_reverse( $languages, true ) );
    }

    protected function tearDown(): void
    {
        foreach ( self::GLOBAL_NAMES as $name )
        {
            if ( array_key_exists( $name, $this->saved ) )
                $GLOBALS[$name] = $this->saved[$name];
            else
                unset( $GLOBALS[$name] );
        }
    }

    /**
     * The places (1 to 62) whose name row the filter picks for an object with the languages of $places.
     */
    private function pickedPlaces( array $places, $filter )
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'needs the sqlite3 extension' );
        if ( !$this->sqlite )
        {
            $this->sqlite = new SQLite3( ':memory:' );
            $this->sqlite->exec( 'CREATE TABLE o ( language_mask INTEGER ); CREATE TABLE n ( language_id INTEGER, place INTEGER )' );
        }
        $this->sqlite->exec( 'DELETE FROM o; DELETE FROM n' );
        $mask = 0;
        foreach ( $places as $place )
        {
            $mask |= 1 << $place;
            $this->sqlite->exec( 'INSERT INTO n VALUES ( ' . ( 1 << $place ) . ", $place )" );
        }
        $this->sqlite->exec( "INSERT INTO o VALUES ( $mask )" );
        $result = $this->sqlite->query( "SELECT n.place FROM o, n WHERE $filter ORDER BY n.place" );
        $picked = array();
        while ( $row = $result->fetchArray( SQLITE3_NUM ) )
            $picked[] = $row[0];
        return $picked;
    }

    public function testTheMostPrioritizedLanguageIsPicked()
    {
        $all = range( 1, eZContentLanguage::maxCount() );
        $filter = eZContentLanguage::sqlFilter( 'n', 'o' );
        $this->assertSame( array( 62 ), $this->pickedPlaces( $all, $filter ) );
        $this->assertSame( array( 61 ), $this->pickedPlaces( range( 1, 61 ), $filter ) );
        $this->assertSame( array( 2 ), $this->pickedPlaces( array( 1, 2 ), $filter ) );
    }

    public function testALanguageInFrontOfAllOthersIsPicked()
    {
        $all = range( 1, eZContentLanguage::maxCount() );
        foreach ( $all as $place )
        {
            $filter = eZContentLanguage::sqlFilter( 'n', 'o', 'language_id', 'language_mask', 'l' . $place );
            $this->assertSame( array( $place ), $this->pickedPlaces( $all, $filter ), "language $place in front, an object in all languages" );
            $this->assertSame( array( $place ), $this->pickedPlaces( array( $place ), $filter ), "language $place in front, an object in it only" );
            $others = array_values( array_diff( $all, array( $place ) ) );
            $this->assertSame( array( max( $others ) ), $this->pickedPlaces( $others, $filter ), "language $place in front, an object in all others" );
        }
    }

    public function testALanguageInFrontKeepsTheOrderOfTheOthers()
    {
        $language = $GLOBALS['eZContentLanguageList'];
        $GLOBALS['eZContentLanguagePrioritizedLanguages'] = array( $language[2], $language[8], $language[4] );
        $filter = eZContentLanguage::sqlFilter( 'n', 'o', 'language_id', 'language_mask', 'l2' );
        $this->assertSame( array( 2 ), $this->pickedPlaces( array( 1, 2, 3 ), $filter ) );
        $this->assertSame( array( 1 ), $this->pickedPlaces( array( 1, 3 ), $filter ) );
        // a language that is not in the list is put in front as well
        $filter = eZContentLanguage::sqlFilter( 'n', 'o', 'language_id', 'language_mask', 'l5' );
        $this->assertSame( array( 5 ), $this->pickedPlaces( array( 1, 2, 3, 5 ), $filter ) );
        $this->assertCount( 3, eZContentLanguage::prioritizedLanguages(), 'the list itself stays as it is' );
    }

    public function testTheNumbersInTheFilterAreWholeOnOracle()
    {
        $this->db->engine = 'oracle';
        $filter = eZContentLanguage::sqlFilter( 'n', 'o', 'language_id', 'language_mask', 'l1' );
        $this->assertDoesNotMatchRegularExpression( '/\d\.\d|E\+/', $filter );
        $this->assertStringContainsString( ' * ' . ( 1 << 61 ), $filter );
    }

    public function testAnObjectOfAnySingleLanguageIsFound()
    {
        $filter = eZContentLanguage::languagesSQLFilter( 'o' );
        foreach ( array( 1, 31, 32, 61, 62 ) as $place )
            $this->assertSame( array( $place ), $this->pickedPlaces( array( $place ), $filter ) );
    }

    public function testDecodingKnowsTheLastLanguage()
    {
        $this->assertSame( array( 'always_available' => 0, 'language_list' => array( 1 << 62 ) ), eZContentLanguage::decodeLanguageMask( 1 << 62 ) );
        $this->assertSame( array( 'always_available' => 1, 'language_list' => array( 'l1', 'l62' ) ),
                           eZContentLanguage::decodeLanguageMask( 1 << 62 | 1 << 1 | 1, true ) );
        $all = eZContentLanguage::decodeLanguageMask( PHP_INT_MAX, true );
        $this->assertCount( 62, $all['language_list'] );
        $this->assertSame( 1, $all['always_available'] );
    }

    public function testTheUrlAliasListKnowsTheLastLanguage()
    {
        $row = array( 'id' => 1, 'parent' => 0, 'link' => 1, 'text' => 'a', 'text_md5' => md5( 'a' ), 'action' => 'eznode:2', 'action_type' => 'eznode',
                      'is_original' => 1, 'is_alias' => 0, 'alias_redirects' => 1, 'lang_mask' => 1 << 62 | 1 << 1 | 1 );
        $masks = array();
        foreach ( eZURLAliasQuery::makeList( array( $row ) ) as $element )
            $masks[] = (int)$element->attribute( 'lang_mask' );
        $this->assertSame( array( 1 << 1, 1 << 62 ), $masks );
    }
}
