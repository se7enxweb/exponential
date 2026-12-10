<?php
/**
 * The built-in search engine (eZSearchEngine::search()) limited to subtrees whose nodes do not exist.
 *
 *  MS-01 - A subtree filter naming only a node that does not exist returns no hits and logs no database error
 *  MS-02 - A subtree filter naming an existing node finds what it did before
 *  MS-03 - A missing node next to an existing one: the existing one still limits the search
 *  MS-04 - A list without a valid node id still means "no subtree filter"
 *  MS-05 - The MongoDB branch returns the empty result when no anchor node is found (source assertion)
 *
 * Live database, nothing kept: a folder with a child is created inside a database transaction that is rolled back
 * at the end. The built-in engine indexes into the ezsearch_* tables of that database, never into Solr.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentmodel/eZSearchEngineMissingSubtreeTest.php
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZSearchEngineMissingSubtreeTest extends PHPUnit\Framework\TestCase
{
    /** @var string|null */
    private static $unavailable;

    /** @var bool */
    private $inTransaction = false;

    /** @var array|null array( ini value ) or null when it was not set */
    private $delayedBackup;

    /** @var string */
    private $engineKey;

    /** @var array|null array( engine ) or null when there was none */
    private $engineBackup;

    /** @var string */
    private $word;

    /** @var int */
    private $folderNodeID;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$unavailable = ezpLiveInstallation::unavailableReason();
    }

    protected function setUp(): void
    {
        parent::setUp();
        if ( self::$unavailable !== null )
            $this->markTestSkipped( self::$unavailable );
        $admin = eZUser::fetchByName( 'admin' );
        if ( !$admin instanceof eZUser )
            $this->markTestSkipped( 'needs the admin user' );
        if ( !eZContentClass::fetchByIdentifier( 'folder' ) )
            $this->markTestSkipped( 'needs the folder class' );
        eZUser::setCurrentlyLoggedInUser( $admin, $admin->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );

        $this->engineKey = 'eZSearchPlugin_' . $GLOBALS['eZCurrentAccess']['name'];
        $this->engineBackup = isset( $GLOBALS[$this->engineKey] ) ? array( $GLOBALS[$this->engineKey] ) : null;
        $GLOBALS[$this->engineKey] = new eZSearchEngine();
        $ini = eZINI::instance();
        $this->delayedBackup = $ini->hasVariable( 'SearchSettings', 'DelayedIndexing' )
            ? array( $ini->variable( 'SearchSettings', 'DelayedIndexing' ) ) : null;
        $ini->setVariable( 'SearchSettings', 'DelayedIndexing', 'disabled' );

        $db = eZDB::instance();
        $db->begin();
        $this->inTransaction = true;
        $letters = '';
        foreach ( str_split( substr( md5( uniqid( '', true ) ), 0, 8 ) ) as $c )
            $letters .= chr( ord( 'a' ) + hexdec( $c ) );
        $this->word = 'kqzm' . $letters;
        $folder = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder',
            'attributes' => array( 'name' => 'Missing subtree folder' ) ) );
        $this->assertInstanceOf( 'eZContentObject', $folder );
        $this->folderNodeID = (int)$folder->attribute( 'main_node_id' );
        $child = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => $this->folderNodeID, 'class_identifier' => 'folder',
            'attributes' => array( 'name' => 'Child ' . $this->word ) ) );
        $this->assertInstanceOf( 'eZContentObject', $child );
    }

    protected function tearDown(): void
    {
        if ( $this->inTransaction )
        {
            eZDB::instance()->rollback();
            $this->inTransaction = false;
        }
        if ( $this->delayedBackup !== null || $this->engineKey !== null )
        {
            $ini = eZINI::instance();
            if ( $this->delayedBackup === null )
                $ini->removeSetting( 'SearchSettings', 'DelayedIndexing' );
            else
                $ini->setVariable( 'SearchSettings', 'DelayedIndexing', $this->delayedBackup[0] );
        }
        if ( $this->engineKey !== null )
        {
            if ( $this->engineBackup === null )
                unset( $GLOBALS[$this->engineKey] );
            else
                $GLOBALS[$this->engineKey] = $this->engineBackup[0];
        }
        eZContentObject::clearCache();
        parent::tearDown();
    }

    /** @return array array( hit count, number of database errors logged during the search ) */
    private function search( array $subTree )
    {
        $debug = eZDebug::instance();
        $before = $this->errorCount( $debug );
        $result = ( new eZSearchEngine() )->search( $this->word, array( 'SearchSubTreeArray' => $subTree, 'SearchLimit' => 50 ) );
        $this->assertIsArray( $result );
        return array( (int)$result['SearchCount'], $this->errorCount( $debug ) - $before );
    }

    private function errorCount( eZDebug $debug )
    {
        $count = 0;
        foreach ( $debug->DebugStrings as $entry )
        {
            if ( isset( $entry['Level'] ) && $entry['Level'] === eZDebug::LEVEL_ERROR )
                $count++;
        }
        return $count;
    }

    public function testASubtreeThatDoesNotExistFindsNothing()
    {
        $this->assertGreaterThan( 0, $this->search( array() )[0], 'the word is indexed' );
        $this->assertSame( array( 0, 0 ), $this->search( array( 999999999 ) ) );
    }

    public function testAnExistingSubtreeFindsTheSame()
    {
        $all = $this->search( array() )[0];
        $this->assertSame( array( $all, 0 ), $this->search( array( $this->folderNodeID ) ) );
    }

    public function testAMissingNodeNextToAnExistingOneIsIgnored()
    {
        $all = $this->search( array() )[0];
        $this->assertSame( array( $all, 0 ), $this->search( array( 999999999, $this->folderNodeID ) ) );
    }

    public function testAListWithoutAValidIdIsNoFilter()
    {
        $all = $this->search( array() )[0];
        $this->assertSame( array( $all, 0 ), $this->search( array( '' ) ) );
    }

    public function testTheMongoBranchReturnsNothingWithoutAnAnchor()
    {
        $source = file_get_contents( __DIR__ . '/../../../../../kernel/search/plugins/ezsearchengine/ezsearchengine.php' );
        $this->assertMatchesRegularExpression(
            '/\$subTreeNodeIDs\s*=\s*self::subTreeNodeIDList\(.*?if\s*\(\s*empty\(\s*\$anchorPaths\s*\)\s*\)\s*return\s+array\(\s*"SearchResult"\s*=>\s*array\(\)/s',
            $source, 'the MongoDB branch returns the empty result when no anchor path is found' );
    }
}
