<?php
/**
 * File containing the eZURLAliasMLMoveChildrenTest class
 *
 * When the entry of an action moves, eZURLAliasML::storePath() moves the rows below the action's old entries to the
 * new entry:
 *
 *  - a stale row (a history row with nothing below it) at the new place gives way to a moving row with its text;
 *  - a live row at the new place is kept, the moving row stays below the old entry and a warning names both;
 *  - an old ID that a live entry of another action shares keeps its rows, a history row of another action does not.
 *
 * Every test builds its rows with storePath() in the throwaway database. Actions use high node numbers and texts a
 * random prefix, so tests do not meet each other's rows.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZURLAliasMLMoveChildrenTest extends ezpDatabaseTestCase
{
    /** @var eZContentLanguage eng-US */
    private $eng;

    /** @var eZContentLanguage nor-NO, added in setUp() */
    private $nor;

    /** @var string the internal charset before the test */
    private $charset;

    /** @var array the debug globals before the test */
    private $savedGlobals = array();

    /** @var string random prefix of the texts */
    private $prefix;

    /** @var int base of the node numbers of the actions */
    private $nodeBase;

    public function setUp(): void
    {
        parent::setUp();
        $this->nor = eZContentLanguage::addLanguage( 'nor-NO', 'Norsk' );
        $this->eng = eZContentLanguage::fetchByLocale( 'eng-US' );
        eZContentLanguage::setPrioritizedLanguages( array( 'eng-US', 'nor-NO' ) );

        $this->charset = $GLOBALS['eZTextCodecInternalCharsetReal'];
        $GLOBALS['eZTextCodecInternalCharsetReal'] = 'utf-8';

        foreach ( array( 'eZDebugGlobalInstance', 'eZDebugEnabled' ) as $name )
            $this->savedGlobals[$name] = $GLOBALS[$name] ?? null;
        $debug = new eZDebug();
        $debug->GlobalLogFileEnabled = false;
        $GLOBALS['eZDebugGlobalInstance'] = $debug;
        $GLOBALS['eZDebugEnabled'] = true;

        $this->prefix = 'mc' . bin2hex( random_bytes( 3 ) ) . '-';
        $this->nodeBase = 900000000 + random_int( 0, 90000000 );
    }

    public function tearDown(): void
    {
        foreach ( $this->savedGlobals as $name => $value )
        {
            if ( $value === null )
                unset( $GLOBALS[$name] );
            else
                $GLOBALS[$name] = $value;
        }
        $this->savedGlobals = array();
        ezpINIHelper::restoreINISettings();
        eZContentLanguage::clearPrioritizedLanguages();
        $GLOBALS['eZTextCodecInternalCharsetReal'] = $this->charset;
        eZContentLanguage::removeLanguage( $this->nor->ID );
        parent::tearDown();
    }

    public function testMoveBackOverAStaleHistoryRow()
    {
        $p1 = $this->stored( 'p1', $this->action( 1 ), $this->eng );
        $p2 = $this->stored( 'p2', $this->action( 2 ), $this->eng );
        $nodeAction = $this->action( 3 );
        $childAction = $this->action( 4 );

        $old = $this->stored( 'n', $nodeAction, $this->eng, $p1 );
        $this->stored( 'c', $childAction, $this->eng, $old );
        $this->stored( 'd', $childAction, $this->nor, $old );
        // A row of both languages moves whole
        $bothAction = $this->action( 6 );
        $this->stored( 'e', $bothAction, $this->eng, $old );
        $this->stored( 'e', $bothAction, $this->nor, $old );

        // A history row below the old entry that only has the second language, with a text the child has.
        $otherAction = $this->action( 5 );
        $this->stored( 'x', $otherAction, $this->nor, $old );
        $this->stored( 'x-new', $otherAction, $this->nor, $old );

        $this->assertStatusTrue( $this->store( 'n', $nodeAction, $this->eng, $p2 ) );
        $new = $this->entryID( $nodeAction, $this->eng );
        $this->assertNotEquals( $old, $new );
        $this->assertSame( $new, $this->parentOf( $childAction, 'c' ) );
        $this->assertSame( $new, $this->parentOf( $bothAction, 'e' ) );
        // The second language does not move with the first.
        $this->assertSame( $old, $this->parentOf( $childAction, 'd' ) );
        $this->assertSame( $old, $this->parentOf( $otherAction, 'x' ) );

        // While the node is away, a history row with the text of the child appears below the old entry.
        $this->stored( 'c', $otherAction, $this->nor, $old );
        $this->stored( 'c-new', $otherAction, $this->nor, $old );

        $this->assertStatusTrue( $this->store( 'n', $nodeAction, $this->eng, $p1 ) );
        $this->assertSame( $old, $this->entryID( $nodeAction, $this->eng ) );

        $this->assertSame( 'content/view/full/' . $this->nodeNumber( $childAction ), $this->resolve( 'p1/n/c' ) );
        $this->assertSame( 0, $this->countRows( $otherAction, 'c' ), 'the stale row is gone' );
        $this->assertSame( 'content/view/full/' . $this->nodeNumber( $childAction ), $this->resolve( 'p1/n/d' ) );
        $this->assertSame( 'content/view/full/' . $this->nodeNumber( $bothAction ), $this->resolve( 'p1/n/e' ) );
        $this->assertSame( $old, $this->parentOf( $bothAction, 'e' ) );
    }

    public function testSeveralRowsStayAndAHistoryRowStaysSilently()
    {
        $p2 = $this->stored( 'p2', $this->action( 2 ), $this->eng );
        $p1 = $this->stored( 'p1', $this->action( 1 ), $this->eng );
        $nodeAction = $this->action( 3 );
        $liveOne = $this->action( 4 );
        $liveTwo = $this->action( 5 );
        $liveHistory = $this->action( 6 );
        $historyAction = $this->action( 7 );
        $movable = $this->action( 8 );
        $kOne = $this->action( 9 );
        $kTwo = $this->action( 10 );

        $old = $this->stored( 'n', $nodeAction, $this->eng, $p1 );
        $new = $this->stored( 'n', $nodeAction, $this->eng, $p2 );
        $this->assertNotEquals( $old, $new );

        // Live rows below the new entry
        $this->stored( 'k1', $liveOne, $this->eng, $new );
        $this->stored( 'k2', $liveTwo, $this->eng, $new );
        $this->stored( 'h', $liveHistory, $this->eng, $new );

        // Below the old entry: live rows with the same texts, a history row with the text 'h', one row without counterpart
        $this->stored( 'k1', $kOne, $this->eng, $old );
        $this->stored( 'k2', $kTwo, $this->eng, $old );
        $this->stored( 'h', $historyAction, $this->eng, $old );
        $this->stored( 'h-new', $historyAction, $this->eng, $old );
        $this->stored( 'm', $movable, $this->eng, $old );

        $this->assertStatusTrue( $this->store( 'n', $nodeAction, $this->eng, $p2 ) );

        $this->assertSame( $old, $this->parentOf( $kOne, 'k1' ) );
        $this->assertSame( $old, $this->parentOf( $kTwo, 'k2' ) );
        $this->assertSame( $old, $this->parentOf( $historyAction, 'h' ) );
        $this->assertSame( $new, $this->parentOf( $historyAction, 'h-new' ) );
        $this->assertSame( $new, $this->parentOf( $movable, 'm' ) );
        $this->assertSame( $new, $this->parentOf( $liveOne, 'k1' ) );
        // One warning for each live row, none for the history row
        $this->assertCount( 2, $this->warnings() );
    }

    public function testLiveRowAtTheTargetIsKeptWithAWarning()
    {
        $p1 = $this->stored( 'p1', $this->action( 1 ), $this->eng );
        $p2 = $this->stored( 'p2', $this->action( 2 ), $this->eng );
        $nodeAction = $this->action( 3 );
        $childAction = $this->action( 4 );
        $liveAction = $this->action( 5 );

        $old = $this->stored( 'n', $nodeAction, $this->eng, $p1 );
        $this->stored( 'c', $childAction, $this->eng, $old );
        $this->assertStatusTrue( $this->store( 'n', $nodeAction, $this->eng, $p2 ) );
        $middle = $this->entryID( $nodeAction, $this->eng );
        $this->assertSame( $middle, $this->parentOf( $childAction, 'c' ) );

        $liveID = $this->alias( 'c', $liveAction, $this->eng, $old );

        // One publish only: a second one would meet the kept row again and warn again.
        $this->assertStatusTrue( $this->store( 'n', $nodeAction, $this->eng, $p1 ) );
        $this->assertSame( $old, $this->entryID( $nodeAction, $this->eng ) );

        $this->assertSame( 'content/view/full/' . $this->nodeNumber( $liveAction ), $this->resolve( 'p1/n/c' ) );
        $this->assertSame( $middle, $this->parentOf( $childAction, 'c' ) );
        $childID = $this->idOf( $childAction, 'c' );
        $warnings = $this->warnings();
        $this->assertCount( 1, $warnings );
        $this->assertStringContainsString( "element $childID)", $warnings[0] );
        $this->assertStringContainsString( "element $liveID)", $warnings[0] );
        $this->assertStringContainsString( "of '$nodeAction' already has that text", $warnings[0] );
    }

    public function testHistoryIDTakenOverByAnotherActionKeepsItsRows()
    {
        $target = $this->stored( 't', $this->action( 1 ), $this->eng );
        $nodeAction = $this->action( 2 );
        $otherAction = $this->action( 3 );
        $childAction = $this->action( 4 );

        $old = $this->stored( 'n-first', $nodeAction, $this->eng );
        $this->assertSame( $old, $this->stored( 'n-second', $nodeAction, $this->nor ) );
        $this->assertStatusTrue( $this->store( 'n-first', $nodeAction, $this->eng, $target ) );
        $this->assertStatusTrue( $this->store( 'n-second', $nodeAction, $this->nor, $target ) );

        // Another action takes over the history row of the second language with its ID, a row hangs below it.
        $this->assertSame( $old, $this->alias( 'n-second', $otherAction, $this->nor ) );
        $this->alias( 'n-second/child', $childAction, $this->nor );
        $this->assertSame( $old, $this->parentOf( $childAction, 'child' ) );

        $this->assertStatusTrue( $this->store( 'n-second', $nodeAction, $this->nor, $target ) );

        $this->assertSame( $old, $this->parentOf( $childAction, 'child' ) );
        $this->assertSame( 'content/view/full/' . $this->nodeNumber( $childAction ), $this->resolve( 'n-second/child' ) );
    }

    public function testHistoryRowOfAnotherActionOnTheOldIDDoesNotKeepTheRows()
    {
        $movedTarget = $this->stored( 'target-one', $this->action( 1 ), $this->eng );
        $nodeTarget = $this->stored( 'target-two', $this->action( 2 ), $this->eng );
        $moved = $this->action( 3 );
        $node = $this->action( 4 );
        $childAction = $this->action( 5 );

        // An entry of another action has one ID in two languages; it moves away and leaves history rows.
        $old = $this->stored( 'old-first', $moved, $this->eng );
        $this->assertSame( $old, $this->stored( 'old-second', $moved, $this->nor ) );
        $this->assertStatusTrue( $this->store( 'old-first', $moved, $this->eng, $movedTarget ) );
        $this->assertStatusTrue( $this->store( 'old-second', $moved, $this->nor, $movedTarget ) );

        // The node takes over the history row of the first language with its ID and adds the second language.
        $this->assertSame( $old, $this->stored( 'old-first', $node, $this->eng ) );
        $this->assertSame( $old, $this->stored( 'node-second', $node, $this->nor ) );
        $this->stored( 'child', $childAction, $this->nor, $old );

        // The history row of the other action on that ID does not own the row below it.
        $new = $this->stored( 'node-second', $node, $this->nor, $nodeTarget );

        $this->assertNotEquals( $old, $new );
        $this->assertSame( $new, $this->parentOf( $childAction, 'child' ) );
    }

    public function testAlwaysAvailableLiveEntryOfAnotherActionKeepsItsRows()
    {
        $target = $this->stored( 't', $this->action( 1 ), $this->eng );
        $node = $this->action( 2 );
        $other = $this->action( 3 );
        $childAction = $this->action( 4 );

        $old = $this->stored( 'node-first', $node, $this->eng );
        $this->assertSame( $old, $this->stored( 'node-second', $node, $this->nor ) );
        $this->assertStatusTrue( $this->store( 'node-first', $node, $this->eng, $target ) );
        $this->assertStatusTrue( $this->store( 'node-second', $node, $this->nor, $target ) );

        // Another action, always available and in the second language only, takes over the history row of the
        // second language with its ID; a row of the first language below it is reached through that entry.
        $this->assertStatusTrue( $this->store( 'node-second', $other, $this->nor, false, true ) );
        $this->assertSame( $old, $this->idOf( $other, 'node-second' ) );
        $this->stored( 'child', $childAction, $this->eng, $old );

        $this->assertStatusTrue( $this->store( 'node-first', $node, $this->eng, $target ) );

        $this->assertSame( $old, $this->parentOf( $childAction, 'child' ) );
    }

    public function testRenameOntoAPlaceholderPathKeepsTheAliasesBelowIt()
    {
        $nodeAction = $this->action( 1 );
        $childAction = $this->action( 2 );
        $aliasAction = $this->action( 3 );

        $this->alias( 'b/c/x', $aliasAction, $this->eng );
        $node = $this->stored( 'a', $nodeAction, $this->eng );
        $this->stored( 'c', $childAction, $this->eng, $node );

        $this->assertStatusTrue( $this->store( 'b', $nodeAction, $this->eng ) );

        $this->assertPlaceholderPathResolves( $nodeAction, $childAction, $aliasAction );
    }

    public function testMoveUnderAPlaceholderPathKeepsTheAliasesBelowIt()
    {
        $parentAction = $this->action( 1 );
        $nodeAction = $this->action( 2 );
        $childAction = $this->action( 3 );
        $aliasAction = $this->action( 4 );

        $this->alias( 'b/c/x', $aliasAction, $this->eng );
        $parent = $this->stored( 'q', $parentAction, $this->eng );
        $node = $this->stored( 'b', $nodeAction, $this->eng, $parent );
        $this->stored( 'c', $childAction, $this->eng, $node );

        $this->assertStatusTrue( $this->store( 'b', $nodeAction, $this->eng ) );

        $this->assertPlaceholderPathResolves( $nodeAction, $childAction, $aliasAction );
    }

    public function testPlaceholderSharingItsIDWithALiveRowIsNotHandedOn()
    {
        $nodeAction = $this->action( 1 );
        $childAction = $this->action( 2 );
        $belowAction = $this->action( 3 );
        $liveAction = $this->action( 4 );
        $otherParentAction = $this->action( 5 );

        $node = $this->stored( 'a', $nodeAction, $this->eng );
        $this->stored( 'c', $childAction, $this->eng, $node );
        $otherParent = $this->stored( 'z', $otherParentAction, $this->eng );

        // A placeholder whose ID a live row of another language carries, with a row below that ID.
        $db = eZDB::instance();
        $placeholder = (int)$db->arrayQuery( 'SELECT MAX(id) AS m FROM ezurlalias_ml', array( 'column' => 'm' ) )[0] + 1000;
        $this->insertRow( $placeholder, $placeholder, 0, 1, 'b', 'nop:', 'nop' );
        $this->insertRow( $placeholder + 1, $placeholder + 1, $placeholder, (int)$this->eng->attribute( 'id' ), 'y', $belowAction, 'eznode' );
        $this->insertRow( $placeholder, $placeholder, $otherParent, (int)$this->nor->attribute( 'id' ), 'live', $liveAction, 'eznode' );

        $this->assertStatusTrue( $this->store( 'b', $nodeAction, $this->eng ) );

        $this->assertSame( $placeholder, $this->parentOf( $belowAction, 'y' ) );
        $this->assertSame( $placeholder, $this->idOf( $liveAction, 'live' ) );
        $this->assertSame( $otherParent, $this->parentOf( $liveAction, 'live' ) );
        $rows = $db->arrayQuery( "SELECT id FROM ezurlalias_ml WHERE parent = $node", array( 'column' => 'id' ) );
        $this->assertCount( 1, $rows, 'only the row of the child is below the entry of the node' );
    }

    public function testPlaceholderHandOnStopsAtMaxPathDepth()
    {
        $parentAction = $this->action( 1 );
        $nodeAction = $this->action( 2 );
        $childAction = $this->action( 3 );
        $grandAction = $this->action( 4 );
        $aliasAction = $this->action( 5 );

        $this->alias( 'b/c/d/x', $aliasAction, $this->eng );
        $parent = $this->stored( 'q', $parentAction, $this->eng );
        $node = $this->stored( 'b', $nodeAction, $this->eng, $parent );
        $child = $this->stored( 'c', $childAction, $this->eng, $node );
        $this->stored( 'd', $grandAction, $this->eng, $child );
        $placeholder = $this->idOf( 'nop:', 'd' );
        $below = $this->idOf( $aliasAction, 'x' );

        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'MaxPathDepth', 2 );
        $this->assertStatusTrue( $this->store( 'b', $nodeAction, $this->eng ) );

        $warnings = $this->warnings( 'URL alias placeholder' );
        $this->assertCount( 1, $warnings );
        $this->assertStringContainsString( "element $placeholder", $warnings[0] );
        $this->assertCount( 0, $this->warnings() );
        $this->assertSame( 1, $this->countRows( 'nop:', 'd' ), 'the placeholder stays' );
        $this->assertSame( $placeholder, $this->parentOf( $aliasAction, 'x' ) );
        $this->assertSame( $below, $this->idOf( $aliasAction, 'x' ) );
    }

    private function assertPlaceholderPathResolves( $nodeAction, $childAction, $aliasAction )
    {
        $this->assertSame( 'content/view/full/' . $this->nodeNumber( $nodeAction ), $this->resolve( 'b' ) );
        $this->assertSame( 'content/view/full/' . $this->nodeNumber( $childAction ), $this->resolve( 'b/c' ) );
        $this->assertSame( 'content/view/full/' . $this->nodeNumber( $aliasAction ), $this->resolve( 'b/c/x' ) );
        $this->assertSame( 0, $this->countRows( 'nop:', 'b' ), 'no placeholder b is left' );
        $this->assertSame( 0, $this->countRows( 'nop:', 'c' ), 'no placeholder c is left' );
    }

    private function insertRow( $id, $link, $parent, $langMask, $text, $action, $actionType )
    {
        $db = eZDB::instance();
        $text = $this->prefix . $text;
        $res = $db->query( "INSERT INTO ezurlalias_ml ( id, link, parent, lang_mask, text, text_md5, action, action_type, is_original, is_alias ) " .
                           "VALUES ( $id, $link, $parent, $langMask, '" . $db->escapeString( $text ) . "', " .
                           $db->md5( "'" . $db->escapeString( strtolower( $text ) ) . "'" ) . ", '" . $db->escapeString( $action ) . "', '$actionType', 1, 0 )" );
        $this->assertNotFalse( $res, 'row inserted' );
    }

    private function action( $offset )
    {
        return 'eznode:' . ( $this->nodeBase + $offset );
    }

    private function nodeNumber( $action )
    {
        return (int)substr( $action, 7 );
    }

    /**
     * Stores a system entry below $rootID and returns the whole storePath() result.
     */
    private function store( $text, $action, $language, $rootID = false, $alwaysAvailable = false )
    {
        $path = preg_replace( '/(^|\/)/', '$1' . $this->prefix, $text );
        return eZURLAliasML::storePath( $path, $action, $language, false, $alwaysAvailable, $rootID );
    }

    private function assertStatusTrue( $result )
    {
        $this->assertSame( true, $result['status'], 'storePath() status' );
    }

    /**
     * Stores a system entry and returns the ID of the entry of the action in that language.
     */
    private function stored( $text, $action, $language, $rootID = false )
    {
        $this->assertStatusTrue( $this->store( $text, $action, $language, $rootID ) );
        return $this->entryID( $action, $language );
    }

    /**
     * The ID of the entry of the action in the language.
     */
    private function entryID( $action, $language )
    {
        $db = eZDB::instance();
        $bitAnd = $db->bitAnd( 'lang_mask', (int)$language->attribute( 'id' ) );
        $rows = $db->arrayQuery( "SELECT id FROM ezurlalias_ml WHERE action = '" . $db->escapeString( $action ) .
                                 "' AND is_original = 1 AND is_alias = 0 AND $bitAnd > 0", array( 'column' => 'id' ) );
        $this->assertCount( 1, $rows, "'$action' has one entry in the language" );
        return (int)$rows[0];
    }

    /**
     * Stores a custom alias without redirect and returns the ID of its row.
     */
    private function alias( $text, $action, $language, $rootID = false )
    {
        $path = preg_replace( '/(^|\/)/', '$1' . $this->prefix, $text );
        $result = eZURLAliasML::storePath( $path, $action, $language, true, false, $rootID, true, false, true, false );
        $this->assertStatusTrue( $result );
        return (int)$result['element']->attribute( 'id' );
    }

    /**
     * The URI that translate() leaves for the path, or false.
     */
    private function resolve( $path )
    {
        $path = preg_replace( '/(^|\/)/', '$1' . $this->prefix, $path );
        $uri = $path;
        return eZURLAliasML::translate( $uri ) === true ? $uri : false;
    }

    private function rowCondition( $action, $text )
    {
        $db = eZDB::instance();
        return "action = '" . $db->escapeString( $action ) . "' AND text = '" . $db->escapeString( strtolower( $this->prefix . $text ) ) . "'";
    }

    private function parentOf( $action, $text )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT parent FROM ezurlalias_ml WHERE ' . $this->rowCondition( $action, $text ),
                                              array( 'column' => 'parent' ) );
        $this->assertCount( 1, $rows, "'$action' has one row '$text'" );
        return (int)$rows[0];
    }

    private function idOf( $action, $text )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT id FROM ezurlalias_ml WHERE ' . $this->rowCondition( $action, $text ),
                                              array( 'column' => 'id' ) );
        $this->assertCount( 1, $rows, "'$action' has one row '$text'" );
        return (int)$rows[0];
    }

    private function countRows( $action, $text )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS n FROM ezurlalias_ml WHERE ' . $this->rowCondition( $action, $text ),
                                              array( 'column' => 'n' ) );
        return (int)$rows[0];
    }

    /**
     * The texts of the URL alias warnings written since setUp().
     */
    private function warnings( $needle = 'URL alias element' )
    {
        $found = array();
        foreach ( $GLOBALS['eZDebugGlobalInstance']->DebugStrings as $message )
        {
            if ( $message['Level'] === eZDebug::LEVEL_WARNING && strpos( $message['String'], $needle ) !== false )
                $found[] = $message['String'];
        }
        return $found;
    }
}
