<?php
/**
 * URL aliases in languages beyond the 62 that have a bit (expExtraLanguageURLAlias, table exp_urlalias), through the
 * functions of eZURLAliasML, in SQLite in memory with the tables of kernel/sql/sqlite/schema.sql.
 *
 *  XU-01  the address of a node in an extra language: stored, found, translated to the node and back
 *  XU-02  a new name: the old address leads to the new one
 *  XU-03  a moved node: its addresses in every language and the ones below it move with it
 *  XU-04  a text belongs to one destination, whatever the language; a former address gives way
 *  XU-05  custom aliases: with and without a redirect, taken ones, wrong links
 *  XU-06  removing an alias, a translation and a node; a place with something below it stays one
 *  XU-07  eZURLAliasQuery and eZPathElement: both tables in one list, page by page
 *  XU-08  a siteaccess without an extra language sees none, and the main language of an address has a bit
 *  XU-09  a wrong or too long destination is refused, a failed write is noticed
 *  XU-10  without extra languages their table is not asked, and the same is stored
 *  XU-11  what reads the tables on its own: static redirects, export of the addresses, columns of the subitems
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/urlalias/expExtraLanguageURLAliasTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** SQLite that records its statements; one with the text $fails fails */
class expExtraLanguageURLAliasTestDB extends eZSQLite3DB
{
    public $log = array();
    public $fails = '';

    function query( $sql, $server = false )
    {
        $this->log[] = $sql;
        return parent::query( $this->fails !== '' && strpos( $sql, $this->fails ) !== false ? 'DELETE FROM no_such_table' : $sql, $server );
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->log[] = $sql;
        return parent::arrayQuery( $sql, $params, $server );
    }
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expExtraLanguageURLAliasTest extends PHPUnit\Framework\TestCase
{
    const SWISS_SITE = array( 'gsw-CH', 'eng-US', 'ita-IT' );
    const DATABASE = 'expExtraLanguageURLAliasTestDB';

    /** what a former address below the same parent gives in a language with a bit, '' for a redirect */
    const FORMER_IN_THE_SAME_PLACE = '';

    /** @var expExtraLanguageURLAliasTestDB */
    protected $db;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        $this->database();
        $this->db->query( "INSERT INTO ezsite_data ( name, value ) VALUES ( '" . expExtraLanguageState::NAME . "', '" . expExtraLanguageState::ENABLED . "' )" );
        eZContentLanguage::expireCache();
        foreach ( array( 'gsw-CH', 'ita-IT' ) as $code )
            $this->assertInstanceOf( 'expExtraLanguage', eZContentLanguage::addLanguage( $code, $code, true ) );
        $this->start();
        eZContentLanguage::setPrioritizedLanguages( self::SWISS_SITE );
        // News (60) with the pages Team (61) and Jobs (62), and About (70)
        $this->named( 'News', 60 );
        $this->named( 'Neuigkeite', 60, 'gsw-CH' );
        $this->named( 'Team', 61, 'eng-US', 60 );
        $this->named( 'Mannschaft', 61, 'gsw-CH', 60 );
        $this->named( 'Jobs', 62, 'eng-US', 60 );
        $this->named( 'About', 70 );
    }

    protected function tearDown(): void
    {
        // the list of languages is in a file too, which the next test would read
        eZContentLanguage::expireCache();
    }

    private function database()
    {
        $class = static::DATABASE;
        $this->db = new $class( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => ':memory:',
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        foreach ( explode( ";\n", (string)file_get_contents( 'kernel/sql/sqlite/schema.sql' ) ) as $sql )
            if ( preg_match( '/^\s*CREATE /im', $sql ) )
                $this->db->query( $sql );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        eZDB::setInstance( $this->db );
        foreach ( array( 2 => 'eng-US', 4 => 'ger-DE' ) as $id => $code )
            $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( $id, '$code', '$code', 0 )" );
        eZContentLanguage::expireCache();
    }

    /** The languages are there; from here on the database is the one to test */
    protected function start()
    {
    }

    private function language( $code )
    {
        return eZContentLanguage::fetchByLocale( $code );
    }

    /** Stores the address a node gets from its name, as eZContentObjectTreeNode::updateSubTreePath() does */
    private function named( $text, $node, $code = 'eng-US', $parent = 0 )
    {
        $parentID = $parent ? (int)eZURLAliasML::fetchByAction( 'eznode', $parent )[0]->attribute( 'link' ) : 0;
        $result = eZURLAliasML::storePath( eZURLAliasML::findUniqueText( $parentID, $text, "eznode:$node" ), "eznode:$node", $this->language( $code ), false, false, $parentID, false );
        $this->assertTrue( $result['status'], "$text: " . json_encode( $result ) );
        return $result;
    }

    private function alias( $path, $node, $code = 'gsw-CH', $redirects = true, $adjust = false )
    {
        return eZURLAliasML::storePath( $path, "eznode:$node", $this->language( $code ), $this->elementID( $node ), false, false, true, $adjust, false, $redirects );
    }

    private function elementID( $node )
    {
        return (int)$this->db->arrayQuery( "SELECT id FROM ezurlalias_ml WHERE action = 'eznode:$node' AND is_original = 1 AND is_alias = 0" )[0]['id'];
    }

    /** @return string|bool where a path leads: the number of a node, "-> path" for a redirect, or false */
    private function open( $path )
    {
        $uri = $path;
        $result = eZURLAliasML::translate( $uri );
        if ( is_string( $result ) )
            return "-> $result";
        return $result ? str_replace( 'content/view/full/', '', $uri ) : false;
    }

    private function path( $node )
    {
        $uri = "content/view/full/$node";
        eZURLAliasML::translate( $uri, true );
        return $uri;
    }

    /** @return string[] text (id of parent, h: former, a: alias) for each row of exp_urlalias */
    private function rows( $where = '1 = 1' )
    {
        $rows = array();
        foreach ( $this->db->arrayQuery( "SELECT * FROM exp_urlalias WHERE $where ORDER BY action, text, language_id" ) as $row )
        {
            $this->assertSame( md5( eZURLAliasML::strtolower( $row['text'] ) ), $row['text_md5'] );
            $this->assertSame( explode( ':', $row['action'] )[0], $row['action_type'] );
            $rows[] = $row['text'] . ( $row['is_original'] ? '' : ' h' ) . ( $row['is_alias'] ? ' a' : '' );
        }
        return $rows;
    }

    private function inSite( array $codes, callable $do )
    {
        eZContentLanguage::setPrioritizedLanguages( $codes );
        try
        {
            return $do();
        }
        finally
        {
            eZContentLanguage::setPrioritizedLanguages( self::SWISS_SITE );
        }
    }

    /** The rules of the two tables, after every test: one destination for a text, and nothing that leads nowhere */
    protected function assertPostConditions(): void
    {
        $this->assertSame( array(), $this->db->arrayQuery( 'SELECT * FROM ezurlalias_ml WHERE lang_mask > 7' ), 'the id of an extra language in a mask' );
        $this->assertSame( array(), $this->db->arrayQuery( "SELECT e.text FROM exp_urlalias e, ezurlalias_ml m WHERE e.parent = m.parent AND e.text_md5 = m.text_md5 AND e.is_original = 1 AND m.is_original = 1 AND e.action <> m.action AND m.action <> 'nop:'" ) );
        $this->assertSame( array(), $this->db->arrayQuery( 'SELECT a.text FROM exp_urlalias a, exp_urlalias b WHERE a.parent = b.parent AND a.text_md5 = b.text_md5 AND a.is_original = 1 AND b.is_original = 1 AND a.action <> b.action' ) );
        $all = 'SELECT id FROM ezurlalias_ml UNION SELECT id FROM exp_urlalias';
        foreach ( array( 'ezurlalias_ml', 'exp_urlalias' ) as $table )
            $this->assertSame( array(), $this->db->arrayQuery( "SELECT text FROM $table WHERE parent <> 0 AND parent NOT IN ( $all )" ), "$table: a parent that is not there" );
        $this->assertSame( array(), $this->db->arrayQuery( 'SELECT text FROM exp_urlalias WHERE is_original = 1 AND is_alias = 0 AND id NOT IN ( SELECT id FROM ezurlalias_ml )' ), 'an address with another element than the main language' );
        $this->assertSame( 0, $this->db->transactionCounter() );
    }

    /** XU-01 */
    public function testTheAddressOfANode()
    {
        $this->assertSame( array( 'Neuigkeite', 'Mannschaft' ), $this->rows() );
        $row = $this->db->arrayQuery( "SELECT * FROM exp_urlalias WHERE text = 'Mannschaft'" )[0];
        $this->assertSame( array( $this->elementID( 61 ), $this->elementID( 61 ), $this->elementID( 60 ), (int)$this->language( 'gsw-CH' )->attribute( 'id' ) ),
                           array( (int)$row['id'], (int)$row['link'], (int)$row['parent'], (int)$row['language_id'] ) );
        foreach ( array( 'Neuigkeite/Mannschaft', 'News/Team', 'News/Mannschaft', 'Neuigkeite/Team' ) as $path )
            $this->assertSame( '61', $this->open( $path ), $path );
        $this->assertSame( '62', $this->open( 'Neuigkeite/Jobs' ), 'not translated' );
        $this->assertSame( '-> Neuigkeite/Mannschaft', $this->open( 'neuigkeite/mannschaft' ), 'as with other languages: the right letters' );
        $this->assertFalse( $this->open( 'Neuigkeite/Nobody' ) );
        $this->assertFalse( $this->open( 'Mannschaft' ) );

        $this->assertSame( 'Neuigkeite/Mannschaft', $this->path( 61 ) );
        $this->assertSame( 'Neuigkeite/Jobs', $this->path( 62 ) );
        $this->assertSame( 'About', $this->path( 70 ) );
        $elements = eZURLAliasML::fetchByAction( 'eznode', 61, true, true );
        $this->assertCount( 1, $elements );
        $this->assertInstanceOf( 'expExtraLanguageURLAlias', $elements[0] );
        $this->assertSame( 'Neuigkeite/Mannschaft', $elements[0]->attribute( 'path' ) );
        $this->assertSame( 0, $elements[0]->attribute( 'lang_mask' ) );
        $texts = function ( $elements ) { return array_map( function ( $element ) { return $element->attribute( 'text' ); }, $elements ); };
        $this->assertSame( array( 'Team', 'Mannschaft' ), $texts( eZURLAliasML::fetchByAction( 'eznode', 61 ) ), 'the main language first' );
        $this->assertSame( array( 'Mannschaft' ), $texts( eZURLAliasML::fetchByAction( 'eznode', 61, 'gsw-CH' ) ) );
        $this->assertSame( array( 'Team' ), $texts( eZURLAliasML::fetchByAction( 'eznode', 61, 'eng-US' ) ) );
        $this->assertSame( array(), $texts( eZURLAliasML::fetchByAction( 'eznode', 61, 'ita-IT' ) ) );
        $children = $texts( eZURLAliasML::fetchByParentID( $this->elementID( 60 ), true, true ) );
        sort( $children );
        $this->assertSame( array( 'Jobs', 'Mannschaft' ), $children );
        $this->assertSame( array( 'Mannschaft' ), $texts( eZURLAliasML::fetchByPath( 'Neuigkeite/Mannschaft' ) ) );
        $this->assertSame( array( 'Mannschaft' ), $texts( eZURLAliasML::fetchByPath( 'Neuigkeite', 'Mann' ) ) );
        $this->assertSame( array( 'Neuigkeite' ), $texts( eZURLAliasML::fetchByPath( '', 'Neui' ) ) );
        $this->assertSame( 'Neuigkeite/Mannschaft', eZURLAliasML::fetchPathByActionList( 'eznode', array( 60, 61 ) ) );
        $this->assertSame( 'Neuigkeite/Jobs', eZURLAliasML::fetchPathByActionList( 'eznode', array( 60, 62 ) ) );
        // the same text in two languages is one address
        $this->named( 'Jobs', 62, 'gsw-CH', 60 );
        $this->named( 'Jobs', 62, 'ita-IT', 60 );
        $this->assertSame( '62', $this->open( 'Neuigkeite/Jobs' ) );
        // stored again, nothing changes
        $before = $this->db->arrayQuery( 'SELECT * FROM exp_urlalias ORDER BY id, language_id' );
        $this->named( 'Mannschaft', 61, 'gsw-CH', 60 );
        $this->assertSame( $before, $this->db->arrayQuery( 'SELECT * FROM exp_urlalias ORDER BY id, language_id' ) );
    }

    /** XU-02 */
    public function testANewName()
    {
        $this->named( 'Lüüt', 61, 'gsw-CH', 60 );
        $this->assertSame( array( 'Lüüt', 'Mannschaft h' ), $this->rows( "action = 'eznode:61'" ) );
        $this->assertSame( '61', $this->open( 'Neuigkeite/Lüüt' ) );
        $this->assertSame( '-> Neuigkeite/Lüüt', $this->open( 'Neuigkeite/Mannschaft' ) );
        $this->assertSame( '61', $this->open( 'News/Team' ) );
        $this->named( 'Aktuells', 60, 'gsw-CH' );
        $this->assertSame( '-> Aktuells/Lüüt', $this->open( 'Neuigkeite/Lüüt' ) );
        $this->assertSame( '-> Aktuells/Lüüt', $this->open( 'Neuigkeite/Mannschaft' ) );
        // the name of the main language changes: the others stay
        $this->named( 'Latest', 60 );
        $this->assertSame( '61', $this->open( 'Latest/Lüüt' ) );
        $this->assertSame( static::FORMER_IN_THE_SAME_PLACE ?: '-> Aktuells/Lüüt', $this->open( 'News/Lüüt' ) );
        $this->assertSame( 'Aktuells/Lüüt', $this->path( 61 ) );
        // back to the first name
        $this->named( 'Mannschaft', 61, 'gsw-CH', 60 );
        $this->assertSame( array( 'Lüüt h', 'Mannschaft' ), $this->rows( "action = 'eznode:61'" ) );
        $this->assertSame( '61', $this->open( 'Aktuells/Mannschaft' ) );
        $this->assertSame( '-> Aktuells/Mannschaft', $this->open( 'Aktuells/Lüüt' ) );
        // only the letters change
        $this->named( 'MANNSCHAFT', 61, 'gsw-CH', 60 );
        $this->assertSame( array( 'Lüüt h', 'MANNSCHAFT' ), $this->rows( "action = 'eznode:61'" ) );
    }

    /** XU-03 */
    public function testAMovedNode()
    {
        $this->named( 'Board', 63, 'eng-US', 61 );
        $this->named( 'Vorstand', 63, 'gsw-CH', 61 );
        $this->named( 'Chefin', 64, 'eng-US', 63 );
        $this->named( 'Über üs', 70, 'gsw-CH' );
        $this->assertSame( '63', $this->open( 'Neuigkeite/Mannschaft/Vorstand' ) );
        // Team goes below About. Its main language is stored first: the others are there already
        $this->named( 'Team', 61, 'eng-US', 70 );
        $this->assertSame( 'Über üs/Mannschaft', $this->path( 61 ) );
        $this->assertSame( '61', $this->open( 'Über üs/Mannschaft' ) );
        $this->assertSame( '63', $this->open( 'Über üs/Mannschaft/Vorstand' ) );
        $this->assertSame( '63', $this->open( 'About/Team/Board' ) );
        $this->assertSame( '64', $this->open( 'Über üs/Mannschaft/Vorstand/Chefin' ) );
        $this->assertSame( '-> Über üs/Mannschaft', $this->open( 'Neuigkeite/Mannschaft' ) );
        $this->assertSame( '-> Über üs/Mannschaft', $this->open( 'News/Team' ) );
        $this->assertSame( '-> Über üs/Mannschaft/Vorstand', $this->open( 'Neuigkeite/Mannschaft/Vorstand' ) );
        $before = $this->rows();
        $this->named( 'Mannschaft', 61, 'gsw-CH', 70 );
        $this->assertSame( $before, $this->rows(), 'its own name after that changes nothing' );
        // and back again: the former address is in use once more
        $this->named( 'Team', 61, 'eng-US', 60 );
        $this->assertSame( '61', $this->open( 'Neuigkeite/Mannschaft' ) );
        $this->assertSame( '63', $this->open( 'Neuigkeite/Mannschaft/Vorstand' ) );
        $this->assertSame( '-> Neuigkeite/Mannschaft', $this->open( 'Über üs/Mannschaft' ) );
        // where it goes somebody else has the name
        $this->named( 'Us', 72, 'eng-US', 70 );
        $this->named( 'Mannschaft', 72, 'gsw-CH', 70 );
        $this->named( 'Team', 61, 'eng-US', 70 );
        $this->assertSame( '72', $this->open( 'Über üs/Mannschaft' ) );
        $this->assertSame( 'Über üs/Mannschaft2', $this->path( 61 ) );
        $this->assertSame( '63', $this->open( 'Über üs/Mannschaft2/Vorstand' ) );
    }

    /** XU-04 */
    public function testATextBelongsToOneDestination()
    {
        // an extra language after another one, a bit after an extra one, an extra one after a bit
        $this->assertSame( 'Neuigkeite2', $this->named( 'Neuigkeite', 71, 'eng-US' )['path'] );
        $this->assertSame( 'News2', $this->named( 'News', 71, 'gsw-CH' )['path'] );
        $this->assertSame( 'Neuigkeite3', $this->named( 'Neuigkeite', 70, 'ita-IT' )['path'] );
        $this->assertSame( 'News', $this->named( 'News', 60, 'ita-IT' )['path'], 'its own' );
        // without asking for a free one: storePath() refuses, or finds one
        $parent = $this->elementID( 60 );
        foreach ( array( 'ger-DE' => 72, 'ita-IT' => 72 ) as $code => $node )
        {
            if ( $code === 'ita-IT' )
                $this->named( 'Page', 72, 'eng-US', 60 );
            foreach ( array( 'Mannschaft', 'mannschaft' ) as $text )
            {
                $refused = eZURLAliasML::storePath( $text, "eznode:$node", $this->language( $code ), false, false, $parent, false, false, false );
                $this->assertSame( eZURLAliasML::LINK_ALREADY_TAKEN, $refused['status'], $code );
            }
            $found = eZURLAliasML::storePath( 'Mannschaft', "eznode:$node", $this->language( $code ), false, false, $parent, false, true, false );
            $this->assertSame( array( true, 'Mannschaft2' ), array( $found['status'], $found['path'] ), $code );
        }
        $this->assertSame( 'Mannschaft3', eZURLAliasML::findUniqueText( $parent, 'Mannschaft', 'eznode:99' ) );
        $this->assertSame( 'Mannschaft', eZURLAliasML::findUniqueText( $parent, 'Mannschaft', 'eznode:61' ) );
        // a former address gives way
        $this->named( 'Lüüt', 61, 'gsw-CH', 60 );
        $this->named( 'Mannschaft', 62, 'gsw-CH', 60 );
        $this->assertSame( '62', $this->open( 'Neuigkeite/Mannschaft' ) );
        $this->assertSame( '61', $this->open( 'Neuigkeite/Lüüt' ) );
        $this->named( 'Gruppe', 62, 'gsw-CH', 60 );
        $this->named( 'Mannschaft', 70, 'eng-US', 60 );
        $this->assertSame( '70', $this->open( 'Neuigkeite/Mannschaft' ), 'to a language with a bit too' );
    }

    /** XU-05 */
    public function testCustomAliases()
    {
        $this->assertTrue( $this->alias( 'lüüt', 61 )['status'] );
        $this->assertTrue( $this->alias( 'team/chum mit', 61, 'gsw-CH', false )['status'] );
        $stored = $this->db->arrayQuery( "SELECT text FROM exp_urlalias WHERE is_alias = 1 ORDER BY id" );
        $this->assertCount( 2, $stored );
        $this->assertSame( '-> Neuigkeite/Mannschaft', $this->open( $stored[0]['text'] ) );
        $this->assertSame( '61', $this->open( 'team/' . $stored[1]['text'] ) );
        $this->assertSame( array( 'team' ), array_column( $this->db->arrayQuery( "SELECT text FROM ezurlalias_ml WHERE action = 'nop:'" ), 'text' ), 'a place without a page' );
        $this->assertSame( 'Neuigkeite/Mannschaft', $this->path( 61 ), 'the address stays' );
        // taken: by another node, and by itself in the same language
        $this->assertSame( eZURLAliasML::LINK_ALREADY_TAKEN, $this->alias( 'About', 61 )['status'] );
        $this->assertSame( eZURLAliasML::LINK_ALREADY_TAKEN, $this->alias( $stored[0]['text'], 62 )['status'] );
        $this->assertSame( eZURLAliasML::LINK_ALREADY_TAKEN, $this->alias( $stored[0]['text'], 62, 'ger-DE' )['status'] );
        $this->assertSame( eZURLAliasML::LINK_ALREADY_TAKEN, $this->alias( $stored[0]['text'], 61 )['status'] );
        $this->assertSame( 'about2', $this->alias( 'About', 61, 'gsw-CH', true, true )['path'] );
        // the same in a second language is the same element
        $this->assertTrue( $this->alias( $stored[0]['text'], 61, 'ita-IT' )['status'] );
        $this->assertCount( 1, $this->db->arrayQuery( "SELECT DISTINCT id FROM exp_urlalias WHERE is_alias = 1 AND text = '" . $stored[0]['text'] . "'" ) );
        $languages = array( $this->language( 'gsw-CH' ), 'eznode:61' );
        $this->assertSame( eZURLAliasML::LINK_ID_NOT_FOUND, eZURLAliasML::storePath( 'x', $languages[1], $languages[0], 9999, false, false, true, false, false )['status'] );
        $this->assertSame( eZURLAliasML::LINK_ID_WRONG_ACTION, eZURLAliasML::storePath( 'x', $languages[1], $languages[0], $this->elementID( 70 ), false, false, true, false, false )['status'] );
        // to a module, with no element behind it
        $this->assertTrue( eZURLAliasML::storePath( 'aamelde', 'module:user/login', $languages[0], true )['status'] );
        $uri = 'aamelde';
        $this->assertSame( array( 'user/login', 'error/301' ), array( eZURLAliasML::translate( $uri ), $uri ) );
        // a new name leaves the aliases, a move takes them along
        $this->named( 'Lüüt vo üs', 61, 'gsw-CH', 60 );
        $this->named( 'Team', 61, 'eng-US', 70 );
        $this->assertSame( '-> About/' . $this->rows( "action = 'eznode:61' AND is_alias = 0 AND is_original = 1" )[0], $this->open( $stored[0]['text'] ) );
    }

    /** XU-06 */
    public function testRemoving()
    {
        $swiss = $this->language( 'gsw-CH' );
        $this->alias( 'lueg', 61 );
        $this->alias( 'lueg', 61, 'ita-IT' );
        $this->alias( 'lueg/da', 62 );
        $this->assertSame( '-> Neuigkeite/Jobs', $this->open( 'lueg/da' ) );
        $this->assertFalse( eZURLAliasML::removeSingleEntry( 0, md5( 'nobody' ), $swiss ) );
        $this->assertNotFalse( eZURLAliasML::removeSingleEntry( 0, md5( 'lueg' ), $swiss ) );
        $this->assertSame( '-> Neuigkeite/Mannschaft', $this->open( 'lueg' ), 'still in Italian' );
        $this->assertNotFalse( eZURLAliasML::removeSingleEntry( 0, md5( 'lueg' ), 'ita-IT' ) );
        $this->assertSame( array(), $this->rows( "action = 'eznode:61' AND is_alias = 1" ) );
        $this->assertSame( '-> Neuigkeite/Jobs', $this->open( 'lueg/da' ), 'what is below it can still be reached' );
        // an entry of a language with a bit, below which only an extra language has something
        $this->named( 'Hello', 75 );
        $place = $this->db->arrayQuery( "SELECT * FROM ezurlalias_ml WHERE action = 'eznode:75'" )[0];
        $this->assertTrue( $this->alias( $place['text'] . '/da', 62 )['status'] );
        eZURLAliasML::removeSingleEntry( 0, $place['text_md5'], 'eng-US' );
        $this->assertSame( '-> Neuigkeite/Jobs', $this->open( $place['text'] . '/da' ) );

        // a translation: its address and the former ones, not the aliases
        $this->alias( 'zu-üs', 61 );
        $this->named( 'Lüüt', 61, 'gsw-CH', 60 );
        $this->assertCount( 3, $this->rows( "action = 'eznode:61'" ) );
        expExtraLanguageURLAlias::removeAction( 'eznode:61', (int)$swiss->attribute( 'id' ) );
        $this->assertCount( 1, $this->rows( "action = 'eznode:61'" ) );
        $this->assertSame( 'Neuigkeite/Team', $this->path( 61 ) );
        $this->assertFalse( $this->open( 'Neuigkeite/Lüüt' ) );
        // the node
        eZURLAliasML::removeByAction( 'eznode', 61 );
        $this->assertSame( array(), $this->rows( "action = 'eznode:61'" ) );
        $this->assertFalse( $this->open( 'News/Team' ) );
        $this->assertSame( '60', $this->open( 'Neuigkeite' ) );
    }

    private function listed( array $properties )
    {
        $query = new eZURLAliasQuery();
        foreach ( $properties + array( 'type' => 'name', 'languages' => false, 'limit' => false ) as $name => $value )
            $query->$name = $value;
        $list = array();
        foreach ( $query->fetchAll() as $element )
            $list[] = $element->attribute( 'text' ) . ' ' . $element->attribute( 'language_object' )->attribute( 'locale' );
        $this->assertSame( $query->fetchAll(), $query->attribute( 'items' ) );
        return array( $list, (int)$query->count() );
    }

    /** XU-07 */
    public function testLists()
    {
        $this->named( 'Squadra', 61, 'ita-IT', 60 );
        $all = array( 'About eng-US', 'Jobs eng-US', 'News eng-US', 'Team eng-US', 'Mannschaft gsw-CH', 'Neuigkeite gsw-CH', 'Squadra ita-IT' );
        $this->assertSame( array( $all, 7 ), $this->listed( array() ) );
        for ( $offset = 0; $offset < 9; $offset++ )
            foreach ( array( 1, 3, 9 ) as $limit )
                $this->assertSame( array( array_slice( $all, $offset, $limit ), 7 ), $this->listed( array( 'offset' => $offset, 'limit' => $limit ) ), "$offset, $limit" );
        $this->assertSame( array( array( 'Team eng-US', 'Mannschaft gsw-CH', 'Squadra ita-IT' ), 3 ), $this->listed( array( 'actions' => array( 'eznode:61' ) ) ) );
        $this->assertSame( array( array( 'Neuigkeite gsw-CH' ), 1 ), $this->listed( array( 'text' => 'neuigkeite', 'paren' => 0 ) ) );
        $this->assertSame( array( array( 'Squadra ita-IT' ), 1 ), $this->listed( array( 'search' => 'QUAD' ) ) );
        $this->assertSame( array( array(), 0 ), $this->listed( array( 'actions' => array() ) ) );
        $this->inSite( array( 'ita-IT', 'eng-US' ), function () {
            $this->assertSame( array( array( 'Team eng-US', 'Squadra ita-IT' ), 2 ), $this->listed( array( 'languages' => true, 'actions' => array( 'eznode:61' ) ) ) );
        } );
        $this->inSite( array( 'eng-US' ), function () use ( $all ) {
            $this->assertSame( array( array_slice( $all, 0, 4 ), 4 ), $this->listed( array( 'languages' => true ) ) );
        } );
        // the only alias to a module is in an extra language
        eZURLAliasML::storePath( 'aamelde', 'module:user/login', $this->language( 'gsw-CH' ), true );
        $this->assertSame( array( array( 'aamelde gsw-CH' ), 1 ), $this->listed( array( 'type' => 'alias', 'actionTypesEx' => array( 'eznode', 'nop' ) ) ) );
        // one element
        $this->alias( 'us', 61 );
        $this->assertCount( 1, eZPathElement::fetchNamedByParentID( 0, 'us' ) );
        $query = new eZURLAliasQuery();
        foreach ( array( 'type' => 'name', 'paren' => $this->elementID( 60 ), 'text' => 'mannschaft' ) as $name => $value )
            $query->$name = $value;
        $elements = $query->fetchAll();
        $this->assertCount( 1, $elements );
        $this->assertSame( 'Neuigkeite/Mannschaft', $elements[0]->attribute( 'path' ) );
        $path = $elements[0]->attribute( 'path_array' );
        $this->assertSame( array( 'gsw-CH', 'gsw-CH' ), array_map( function ( $element ) { return $element->attribute( 'language_object' )->attribute( 'locale' ); }, $path ) );
        $this->assertFalse( (bool)$elements[0]->attribute( 'always_available' ) );
    }

    /** XU-08 */
    public function testASiteaccessWithoutAnExtraLanguage()
    {
        $this->inSite( array( 'ger-DE', 'eng-US' ), function () {
            $this->db->log = array();
            $this->assertSame( '61', $this->open( 'News/Team' ) );
            $this->assertFalse( $this->open( 'Neuigkeite/Mannschaft' ) );
            $this->assertFalse( $this->open( 'News/Mannschaft' ) );
            $this->assertSame( 'News/Team', $this->path( 61 ) );
            $this->assertSame( 'News/Team', eZURLAliasML::fetchPathByActionList( 'eznode', array( 60, 61 ) ) );
            $this->assertSame( array(), preg_grep( '/exp_urlalias/', $this->db->log ) );
        } );
        // without a language given it is the first one of the siteaccess that has a bit
        $result = eZURLAliasML::storePath( 'Contact', 'eznode:80' );
        $this->assertTrue( $result['status'] );
        $this->assertSame( array( 2 ), array_map( 'intval', array_column( $this->db->arrayQuery( "SELECT lang_mask FROM ezurlalias_ml WHERE action = 'eznode:80'" ), 'lang_mask' ) ) );
        // a translation before its main language has an address
        $result = eZURLAliasML::storePath( 'Kontakt', 'eznode:81', $this->language( 'gsw-CH' ), false, false, false, true, false, false );
        $this->assertNotSame( true, $result['status'] );
        $this->assertSame( array(), $this->rows( "action = 'eznode:81'" ) );
    }

    /** XU-09 */
    public function testWhatCannotBeStored()
    {
        $swiss = $this->language( 'gsw-CH' );
        $this->assertSame( eZURLAliasML::ACTION_INVALID, eZURLAliasML::storePath( 'x', 'nothing', $swiss, true )['status'] );
        $before = $this->rows();
        try
        {
            eZURLAliasML::storePath( 'a/b/lang', 'module:' . str_repeat( 'x', 249 ), $swiss, true );
            $this->fail( 'stored' );
        }
        catch ( InvalidArgumentException $e )
        {
            $this->assertStringContainsString( '256 bytes', $e->getMessage() );
        }
        $this->assertSame( array(), $this->db->arrayQuery( "SELECT * FROM ezurlalias_ml WHERE action = 'nop:'" ), 'no places for an alias that is not stored' );
        foreach ( array( 'INSERT INTO exp_urlalias' => function () { $this->alias( 'neu', 61 ); }, 'UPDATE exp_urlalias' => function () { $this->named( 'Lüüt', 61, 'gsw-CH', 60 ); },
                         'DELETE FROM exp_urlalias' => function () { eZURLAliasML::removeByAction( 'eznode', 61 ); } ) as $sql => $do )
        {
            $this->db->fails = $sql;
            $this->db->begin();
            try
            {
                $do();
                $this->fail( $sql );
            }
            catch ( eZDBException | RuntimeException $e )
            {
                $this->assertNotSame( '', $e->getMessage() );
            }
            $this->db->fails = '';
            $this->db->rollback();
            $this->assertSame( $before, $this->rows(), $sql );
        }
    }

    /** XU-10 */
    public function testWithoutExtraLanguagesTheirTableIsNotAsked()
    {
        $this->database();
        eZContentLanguage::setPrioritizedLanguages( array( 'ger-DE', 'eng-US' ) );
        eZContentLanguage::fetchList();
        $this->start();
        $this->db->log = array();
        $this->named( 'News', 60 );
        $this->named( 'Nachrichten', 60, 'ger-DE' );
        $this->named( 'Team', 61, 'eng-US', 60 );
        $this->named( 'About', 70 );
        $this->named( 'Team', 61, 'eng-US', 70 );
        $this->assertTrue( $this->alias( 'people', 61, 'ger-DE' )['status'] );
        $this->assertSame( '-> About/Team', $this->open( 'Nachrichten/Team' ) );
        $this->assertSame( '-> About/Team', $this->open( 'people' ) );
        $this->assertSame( 'About/Team', $this->path( 61 ) );
        $this->listed( array() );
        eZURLAliasML::fetchByPath( 'About', 'T' );
        eZURLAliasML::fetchByParentID( 0, true, true );
        eZURLAliasML::removeSingleEntry( 0, md5( 'people' ), 'ger-DE' );
        eZURLAliasML::removeByAction( 'eznode', 61 );
        expStaticRedirects::rows( $this->db );
        $this->assertSame( array(), preg_grep( '/\bexp_urlalias\b/', $this->db->log ) );
        $this->assertSame( array(), $this->rows() );
    }

    /** XU-11 */
    public function testWhatReadsTheTables()
    {
        $this->alias( 'zu-eus', 61 );
        $this->named( 'Leute', 61, 'gsw-CH', 60 );
        $stubs = expStaticRedirects::stubs( expStaticRedirects::rows( $this->db ), array( 61 => '/News/Team' ), function () { return false; } );
        $this->assertSame( array( '/News/Mannschaft' => 'history', '/zu-eus' => 'alias' ), array_column( array_map( function ( $from, $stub ) {
            return array( $from, $stub['source'] );
        }, array_keys( $stubs ), $stubs ), 1, 0 ) );
        $rows = array();
        foreach ( ( new expUrlMapExporter() )->export( array( 'kinds' => array( 'alias' ), 'include_node_aliases' => true ) ) as $row )
            $rows[] = array( $row->oldUrl(), $row->newUrl(), $row->language() );
        $this->assertSame( array( array( '/zu-eus', 'node:61', 'gsw-CH' ) ), $rows );
    }
}
