<?php
/**
 * The indexing cronjob (cronjobs/indexcontent.php, \Exponential\Cronjob\Kernel\Indexcontent) reindexes the
 * subtree of a moved object. A child the search engine refuses must not be lost.
 *
 *  IM-01 - Children of a moved subtree that fail to index stay queued as entries of their own, the moved-node
 *          entry is removed, and one warning names the failed objects
 *  IM-02 - A subtree that indexes completely leaves nothing queued and gives no warning
 *  IM-03 - When the moved object itself is rejected, its moved-node entry stays and no entry per child is queued
 *          (the next run reindexes the whole subtree), the warning says so
 *
 * Live database, nothing kept: a throwaway folder with ten child folders is created inside a database transaction
 * that is rolled back at the end. The search engine and the command line output are recording doubles.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/runnable/IndexcontentMovedSubtreeTest.php
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class IndexcontentMovedSubtreeTest extends PHPUnit\Framework\TestCase
{
    /** @var string|null */
    private static $unavailable;

    /** @var bool */
    private $inTransaction = false;

    /** @var array settings changed by the test: array( file, block, name, had, old value ) */
    private $settings = array();

    /** @var string */
    private $engineKey;

    /** @var array|null array( engine ) or null when there was none */
    private $engineBackup;

    /** @var int */
    private $folderID;

    /** @var int[] */
    private $childIDs = array();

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
    }

    protected function tearDown(): void
    {
        if ( $this->inTransaction )
        {
            eZDB::instance()->rollback();
            $this->inTransaction = false;
        }
        foreach ( array_reverse( $this->settings ) as $s )
        {
            list( $file, $block, $name, $had, $old ) = $s;
            $ini = eZINI::instance( $file );
            if ( $had )
                $ini->setVariable( $block, $name, $old );
            else
                $ini->removeSetting( $block, $name );
        }
        $this->settings = array();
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

    private function setting( $file, $block, $name, $value )
    {
        $ini = eZINI::instance( $file );
        $had = $ini->hasVariable( $block, $name );
        $this->settings[] = array( $file, $block, $name, $had, $had ? $ini->variable( $block, $name ) : null );
        $ini->setVariable( $block, $name, $value );
    }

    /**
     * Creates a folder with ten child folders inside the test transaction and queues the folder as a moved node
     * only: the entries the publishing made are deleted.
     */
    private function publishTree()
    {
        $db = eZDB::instance();
        $db->begin();
        $this->inTransaction = true;
        $this->setting( 'site.ini', 'SearchSettings', 'DelayedIndexing', 'enabled' );

        $folder = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder',
            'attributes' => array( 'name' => 'Indexcontent moved subtree ' . getmypid() ) ) );
        $this->assertInstanceOf( 'eZContentObject', $folder );
        $this->folderID = (int)$folder->attribute( 'id' );
        $folderNodeID = (int)$folder->attribute( 'main_node_id' );

        $this->childIDs = array();
        for ( $i = 1; $i <= 10; $i++ )
        {
            $child = eZContentFunctions::createAndPublishObject( array(
                'parent_node_id' => $folderNodeID, 'class_identifier' => 'folder',
                'attributes' => array( 'name' => "Child $i" ) ) );
            $this->assertInstanceOf( 'eZContentObject', $child );
            $this->childIDs[$i] = (int)$child->attribute( 'id' );
        }

        $ids = implode( ', ', array_merge( array( $this->folderID ), $this->childIDs ) );
        $db->query( "DELETE FROM ezpending_actions WHERE param IN ( $ids )" );
        $db->query( "INSERT INTO ezpending_actions( action, created, param ) VALUES ( 'index_moved_node', " . time() . ", '{$this->folderID}' )" );
        $this->assertSame( array( 'index_moved_node' ), $this->queuedActions() );
    }

    /** @return string[] actions queued for the folder or one of its children */
    private function queuedActions( $action = null )
    {
        $ids = implode( ', ', array_merge( array( $this->folderID ), $this->childIDs ) );
        $rows = eZDB::instance()->arrayQuery( "SELECT action FROM ezpending_actions WHERE param IN ( $ids )"
            . ( $action !== null ? " AND action = '$action'" : '' ) );
        return array_column( $rows, 'action' );
    }

    /** @return int[] the ids of the objects with an index_object entry */
    private function queuedObjectIDs()
    {
        $ids = implode( ', ', array_merge( array( $this->folderID ), $this->childIDs ) );
        $rows = eZDB::instance()->arrayQuery( "SELECT param FROM ezpending_actions WHERE action = 'index_object' AND param IN ( $ids )" );
        $result = array_map( 'intval', array_column( $rows, 'param' ) );
        sort( $result );
        return $result;
    }

    /**
     * Runs the cronjob part with a recording engine that refuses the given object ids.
     *
     * @return array array( engine, cli )
     */
    private function runCronjob( array $refuse )
    {
        $engine = new class extends eZSearchEngine {
            public $refuse = array();
            public $added = array();
            public function addObject( $contentObject, $commit = true )
            {
                $id = (int)$contentObject->attribute( 'id' );
                $this->added[] = $id;
                return !in_array( $id, $this->refuse, true );
            }
            public function needRemoveWithUpdate()
            {
                return false;
            }
            public function commit()
            {
            }
        };
        $engine->refuse = $refuse;
        $GLOBALS[$this->engineKey] = $engine;

        $cli = new class extends eZCLI {
            public $warnings = array();
            public $lines = array();
            public function output( $string = false, $addEOL = true )
            {
                $this->lines[] = (string)$string;
            }
            public function warning( $string = false, $addEOL = true )
            {
                $this->warnings[] = (string)$string;
            }
            public function error( $string = false, $addEOL = true )
            {
                $this->lines[] = (string)$string;
            }
        };

        $part = \Exponential\Cronjob\Kernel\Indexcontent::create( 'cronjobs/indexcontent.php' );
        $part->run( array( 'cli' => $cli, 'script' => eZScript::instance(), 'isQuiet' => true ) );
        return array( $engine, $cli );
    }

    /** IM-01 */
    public function testFailedChildrenStayQueued()
    {
        $this->publishTree();
        $failed = array( $this->childIDs[3], $this->childIDs[7] );
        list( , $cli ) = $this->runCronjob( $failed );

        sort( $failed );
        $this->assertSame( $failed, array_values( array_unique( $this->queuedObjectIDs() ) ) );
        $this->assertSame( array(), $this->queuedActions( 'index_moved_node' ) );
        // the two entries are reached again at the end of the run and warn once more each, as any failed entry does
        $subtreeWarnings = array_values( array_filter( $cli->warnings, static function ( $w ) {
            return strpos( $w, 'below the moved object' ) !== false;
        } ) );
        $this->assertCount( 1, $subtreeWarnings );
        foreach ( $failed as $id )
            $this->assertStringContainsString( "#$id", $subtreeWarnings[0] );
    }

    /** IM-02 */
    public function testACompleteSubtreeLeavesNothingQueued()
    {
        $this->publishTree();
        list( $engine, $cli ) = $this->runCronjob( array() );

        $this->assertSame( array(), $this->queuedActions() );
        $this->assertSame( array(), $cli->warnings );
        foreach ( $this->childIDs as $id )
            $this->assertContains( $id, $engine->added );
    }

    /** IM-03 */
    public function testARejectedMovedObjectQueuesNoChildren()
    {
        $this->publishTree();
        $failed = array( $this->childIDs[3], $this->childIDs[7] );
        list( , $cli ) = $this->runCronjob( array_merge( array( $this->folderID ), $failed ) );

        $this->assertSame( array( 'index_moved_node' ), $this->queuedActions() );
        $childWarnings = array_filter( $cli->warnings, static function ( $w ) use ( $failed ) {
            foreach ( $failed as $id )
                if ( strpos( $w, "#$id" ) === false )
                    return false;
            return true;
        } );
        $this->assertCount( 1, $childWarnings, 'one warning names both failed children' );
    }
}
