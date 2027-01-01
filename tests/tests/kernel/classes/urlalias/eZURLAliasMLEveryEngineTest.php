<?php
/**
 * Addresses and object states with several languages: the same on every database, in the one of
 * fixtures/language_test_database.php. MongoDB has code of its own for them, so it is the engine to run this with:
 * EXP_LANGUAGE_TEST_DSN=mongodb://127.0.0.1:27017/language_test
 *
 *  UE-01  a new name: the former address redirects to the new one, also twice and back to the first name
 *  UE-02  two languages with the same address: a new name in one of them leaves the address to the other
 *  UE-03  custom aliases redirect or show the page, as chosen; one address for two languages; the place of a former
 *         address or of a folder can be taken; a new name of the page does not touch them
 *  UE-04  an address in a language the site does not have is not found; one that is always available is
 *  UE-05  an object state and its group come back once, in the first language of the site they have
 *  UE-06  the address of a page below one whose address is always available while its name, or the object itself, is not
 *         (the start page in a database the platform's installer made), on a site without the language of that page
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/urlalias/eZURLAliasMLEveryEngineTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/../contentmodel/fixtures/own_cache_directory.php';
require_once __DIR__ . '/../contentmodel/fixtures/language_test_database.php';

class eZURLAliasMLEveryEngineTestDB extends expLanguageTestDriver
{
    use expLanguageTestLog;
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class eZURLAliasMLEveryEngineTest extends PHPUnit\Framework\TestCase
{
    use expContentLanguageOwnCacheDirectory;

    private $db;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        if ( expLanguageTestDatabase::missing() !== null )
            $this->markTestSkipped( expLanguageTestDatabase::missing() );
        $this->useOwnCacheDirectory();
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        $this->db = expLanguageTestDatabase::create( 'eZURLAliasMLEveryEngineTestDB' );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        eZDB::setInstance( $this->db );
        foreach ( array( 2 => 'eng-US', 4 => 'ger-DE', 8 => 'fre-FR' ) as $id => $code )
            $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( $id, '$code', '$code', 0 )" );
        eZContentLanguage::expireCache();
        eZContentLanguage::setPrioritizedLanguages( array( 'eng-US', 'ger-DE' ) );
    }

    protected function tearDown(): void
    {
        $this->removeOwnCacheDirectory();
    }

    /** Stores the address a node gets from its name */
    private function named( $text, $node, $code = 'eng-US', $parentID = 0, $always = false )
    {
        $result = eZURLAliasML::storePath( $text, "eznode:$node", eZContentLanguage::fetchByLocale( $code ), false, $always, $parentID, false );
        $this->assertTrue( $result['status'], "$text: " . json_encode( $result ) );
    }

    private function alias( $path, $node, $code, $redirects, $adjust = false )
    {
        return eZURLAliasML::storePath( $path, "eznode:$node", eZContentLanguage::fetchByLocale( $code ), $this->elementID( $node ), false, false, false, $adjust, false, $redirects );
    }

    private function elementID( $node )
    {
        return (int)$this->db->arrayQuery( "SELECT id FROM ezurlalias_ml WHERE action = 'eznode:$node' AND is_original = 1 AND is_alias = 0" )[0]['id'];
    }

    /** @return string|false where a path leads: the number of a node, "-> path" for a redirect, or false */
    private function open( $path )
    {
        $uri = $path;
        $result = eZURLAliasML::translate( $uri );
        return is_string( $result ) ? "-> $result" : ( $result ? str_replace( 'content/view/full/', '', $uri ) : false );
    }

    private function inSite( array $codes, $path )
    {
        eZContentLanguage::setPrioritizedLanguages( $codes );
        $result = $this->open( $path );
        eZContentLanguage::setPrioritizedLanguages( array( 'eng-US', 'ger-DE' ) );
        return $result;
    }

    /** @return string[] text => languages, "h" for a former address, "a" for an alias */
    private function rows( $node )
    {
        $rows = array();
        foreach ( $this->db->arrayQuery( "SELECT * FROM ezurlalias_ml WHERE action = 'eznode:$node'" ) as $row )
        {
            $this->assertArrayNotHasKey( $row['text'], $rows );
            $rows[$row['text']] = (int)$row['lang_mask'] . ( $row['is_original'] ? '' : 'h' ) . ( $row['is_alias'] ? 'a' : '' );
            $this->assertSame( (bool)$row['is_original'], (int)$row['id'] === (int)$row['link'], $row['text'] . ': only a former address links to another one' );
        }
        ksort( $rows );
        return $rows;
    }

    /** UE-01 */
    public function testANewNameRedirectsTheFormerAddress()
    {
        $this->named( 'News', 60 );
        $this->named( 'Team', 61, 'eng-US', $this->elementID( 60 ) );
        $this->assertSame( '61', $this->open( 'News/Team' ) );

        $this->named( 'Latest', 60 );
        $this->assertSame( array( 'Latest' => '2', 'News' => '2h' ), $this->rows( 60 ) );
        $this->assertSame( array( '60', '-> Latest', '61', '-> Latest/Team' ), array_map( array( $this, 'open' ), array( 'Latest', 'News', 'Latest/Team', 'News/Team' ) ) );

        $this->named( 'Today', 60 );
        $this->assertSame( array( 'Latest' => '2h', 'News' => '2h', 'Today' => '2' ), $this->rows( 60 ) );
        $this->assertSame( array( '60', '-> Today', '-> Today', '-> Today/Team' ), array_map( array( $this, 'open' ), array( 'Today', 'News', 'Latest', 'News/Team' ) ) );

        $this->named( 'News', 60 );
        $this->assertSame( array( 'Latest' => '2h', 'News' => '2', 'Today' => '2h' ), $this->rows( 60 ) );
        $this->assertSame( array( '60', '-> News', '-> News', '61' ), array_map( array( $this, 'open' ), array( 'News', 'Today', 'Latest', 'News/Team' ) ) );
        // stored again: nothing changes
        $before = $this->db->arrayQuery( 'SELECT id, link, parent, text, lang_mask, is_original FROM ezurlalias_ml ORDER BY id' );
        $this->named( 'News', 60 );
        $this->assertEquals( $before, $this->db->arrayQuery( 'SELECT id, link, parent, text, lang_mask, is_original FROM ezurlalias_ml ORDER BY id' ) );
    }

    /** UE-02 */
    public function testTwoLanguagesWithOneAddress()
    {
        $this->named( 'Team', 61, 'eng-US', 0, true );
        $this->named( 'Team', 61, 'ger-DE', 0, true );
        $this->assertSame( array( 'Team' => '7' ), $this->rows( 61 ), 'the address of both' );
        $this->named( 'Mannschaft', 61, 'ger-DE' );
        $this->assertSame( array( 'Mannschaft' => '4', 'Team' => '3' ), $this->rows( 61 ) );
        $this->assertSame( array( '61', '61' ), array( $this->open( 'Team' ), $this->open( 'Mannschaft' ) ) );
        $this->named( 'Leute', 61, 'ger-DE' );
        $this->assertSame( array( 'Leute' => '4', 'Mannschaft' => '4h', 'Team' => '3' ), $this->rows( 61 ) );
        $this->assertSame( array( '61', '61', false ), array( $this->open( 'Team' ), $this->open( 'Leute' ), $this->open( 'Nobody' ) ) );
        $this->assertStringStartsWith( '-> ', $this->open( 'Mannschaft' ) );
    }

    /** UE-03 */
    public function testCustomAliases()
    {
        $this->named( 'Team', 61 );
        $this->named( 'Jobs', 62 );
        $this->assertTrue( $this->alias( 'people', 61, 'eng-US', false )['status'] );
        $this->assertTrue( $this->alias( 'crew', 61, 'eng-US', true )['status'] );
        $this->assertSame( array( '61', '-> Team' ), array( $this->open( 'people' ), $this->open( 'crew' ) ) );
        $this->assertTrue( $this->alias( 'people', 61, 'ger-DE', false )['status'], 'the same address in another language' );
        $this->assertSame( array( 'Team' => '2', 'crew' => '2a', 'people' => '6a' ), $this->rows( 61 ) );
        $this->assertSame( eZURLAliasML::LINK_ALREADY_TAKEN, $this->alias( 'people', 62, 'eng-US', false )['status'] );

        $this->named( 'Everybody', 61 );
        $this->assertSame( array( 'Everybody' => '2', 'Team' => '2h', 'crew' => '2a', 'people' => '6a' ), $this->rows( 61 ) );
        $this->assertSame( array( '61', '-> Everybody', '-> Everybody' ), array_map( array( $this, 'open' ), array( 'people', 'crew', 'Team' ) ) );

        // a former address gives way, and so does a folder that was only made for an alias below it
        $this->assertTrue( $this->alias( 'Team', 62, 'eng-US', false )['status'] );
        $this->assertSame( '62', $this->open( 'Team' ) );
        $this->assertTrue( $this->alias( 'a/b', 62, 'eng-US', false )['status'] );
        $this->assertTrue( $this->alias( 'a', 61, 'eng-US', false )['status'] );
        $this->assertSame( array( '61', '62' ), array( $this->open( 'a' ), $this->open( 'a/b' ) ) );
    }

    /** UE-04 */
    public function testAnAddressInALanguageTheSiteDoesNotHave()
    {
        $this->named( 'Team', 61 );
        $this->named( 'Equipe', 61, 'fre-FR' );
        $this->named( 'Toujours', 62, 'fre-FR', 0, true );
        $this->assertFalse( $this->open( 'Equipe' ) );
        $this->assertSame( '61', $this->inSite( array( 'fre-FR' ), 'Equipe' ), 'not remembered from the site before' );
        $this->assertFalse( $this->inSite( array( 'fre-FR' ), 'Team' ) );
        $this->assertSame( array( '62', '61', false ), array( $this->open( 'Toujours' ), $this->open( 'Team' ), $this->open( 'Equipe' ) ) );
    }

    /** UE-05 */
    public function testStatesInSeveralLanguages()
    {
        $this->db->query( "INSERT INTO ezcobj_state_group ( id, identifier, language_mask, default_language_id ) VALUES ( 5, 'review', 7, 2 )" );
        $this->db->query( "INSERT INTO ezcobj_state_group ( id, identifier, language_mask, default_language_id ) VALUES ( 6, 'french', 8, 8 )" );
        foreach ( array( array( 5, 3, 2, 'Review' ), array( 5, 4, 4, 'Prüfung' ), array( 6, 8, 8, 'Revue' ) ) as list( $group, $language, $real, $name ) )
            $this->db->query( "INSERT INTO ezcobj_state_group_language ( contentobject_state_group_id, language_id, real_language_id, name, description ) VALUES ( $group, $language, $real, '$name', 'x' )" );
        foreach ( array( array( 11, 'open', 1, 7, 2 ), array( 12, 'done', 2, 13, 4 ), array( 13, 'last', 3, 3, 2 ) ) as list( $id, $identifier, $priority, $mask, $main ) )
            $this->db->query( "INSERT INTO ezcobj_state ( id, group_id, identifier, priority, language_mask, default_language_id ) VALUES ( $id, 5, '$identifier', $priority, $mask, $main )" );
        foreach ( array( array( 11, 3, 'Open' ), array( 11, 4, 'Offen' ), array( 12, 5, 'Fertig' ), array( 12, 8, 'Fini' ), array( 13, 3, 'Last' ) ) as list( $state, $language, $name ) )
            $this->db->query( "INSERT INTO ezcobj_state_language ( contentobject_state_id, language_id, name, description ) VALUES ( $state, $language, '$name', 'x' )" );
        $names = function ( $items ) { return array_map( function ( $item ) { return $item->attribute( 'current_translation' )->attribute( 'name' ); }, $items ); };
        $expected = array( 'eng-US,ger-DE' => array( array( 'Review' ), array( 'Open', 'Fertig', 'Last' ) ),
                           'ger-DE,eng-US' => array( array( 'Prüfung' ), array( 'Offen', 'Fertig', 'Last' ) ),
                           'fre-FR,ger-DE' => array( array( 'Prüfung', 'Revue' ), array( 'Offen', 'Fini', 'Last' ) ),
                           'fre-FR' => array( array( 'Review', 'Revue' ), array( 'Open', 'Fini', 'Last' ) ) );
        foreach ( $expected as $codes => list( $groups, $states ) )
        {
            eZContentLanguage::setPrioritizedLanguages( explode( ',', $codes ) );
            $found = $names( eZContentObjectStateGroup::fetchByOffset( false, false ) );
            sort( $found );
            $this->assertSame( $groups, $found, $codes );
            $this->assertSame( $states, $names( eZContentObjectState::fetchByGroup( 5 ) ), $codes );
            $this->assertSame( array( $states[1] ), $names( eZContentObjectState::fetchByGroup( 5, 1, 1 ) ), "$codes: the second of them" );
            $this->assertSame( $states[0], $names( array( eZContentObjectState::fetchByIdentifier( 'open', 5 ) ) )[0], $codes );
        }
    }

    /** UE-06 */
    public function testAPageBelowOneThatHasNoNameForTheSite()
    {
        $this->named( 'News', 60, 'eng-US', 0, true );
        $this->named( 'Team', 61, 'eng-US', $this->elementID( 60 ), true );
        $this->assertSame( array( array( 'News' => '3' ), array( 'Team' => '3' ) ), array( $this->rows( 60 ), $this->rows( 61 ) ) );
        // object and name of the upper page: as they should be, the name not always available, neither of them
        foreach ( array( array( 3, 3 ), array( 3, 2 ), array( 2, 2 ) ) as $i => list( $mask, $name ) )
        {
            $this->db->query( 'DELETE FROM ezcontentobject_tree' );
            foreach ( array( array( 60, $mask, $name ), array( 61, 3, 3 ) ) as list( $node, $objectMask, $nameLanguage ) )
            {
                $id = $node + 100 * ( $i + 1 );
                $this->db->query( "INSERT INTO ezcontentobject ( id, contentclass_id, current_version, status, name, remote_id, language_mask, initial_language_id ) VALUES ( $id, 1, 1, 1, 'n', 'ue$id', $objectMask, 2 )" );
                $this->db->query( "INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, language_id, name ) VALUES ( $id, 1, 'eng-US', 'eng-US', $nameLanguage, 'n' )" );
                $this->db->query( "INSERT INTO ezcontentobject_tree ( node_id, contentobject_id, contentobject_version, path_string ) VALUES ( $node, $id, 1, '/$node/' )" );
            }
            foreach ( array( 'eng-US', 'fre-FR' ) as $code )
            {
                eZContentLanguage::setPrioritizedLanguages( array( $code ) );
                eZURLAliasML::$PathByActionListCache = array();
                $this->assertSame( 'News/Team', eZURLAliasML::fetchPathByActionList( 'eznode', array( 60, 61 ) ), "$code, object $mask, name $name" );
            }
        }
        // without the "always available" bit of the address there is no path for the site
        $this->db->query( "UPDATE ezurlalias_ml SET lang_mask = 2 WHERE action = 'eznode:61'" );
        eZURLAliasML::$PathByActionListCache = array();
        $this->assertNull( eZURLAliasML::fetchPathByActionList( 'eznode', array( 60, 61 ) ) );
    }
}
