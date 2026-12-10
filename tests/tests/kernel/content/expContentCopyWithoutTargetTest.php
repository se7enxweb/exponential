<?php
/**
 * The content/copy view, action CopyNode: the browse page can return without a usable target node (nothing
 * selected, or no valid ID). The view then goes back to the parent of the object, like Cancel: no copy,
 * no version choice, no PHP warning.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class expContentCopyWithoutTargetTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    private $previousUser;
    private $previousView = null;
    private $hadView = false;
    private $previousPost;
    private $previousVersionHandling;
    private $previousErrorHandler = false;
    private $warnings = array();
    private $sourcesBefore = 0;

    private $parent;
    private $source;
    private $target;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousUser = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        $this->hadView = isset( $GLOBALS['eZModuleCurrentView'] );
        $this->previousView = $this->hadView ? $GLOBALS['eZModuleCurrentView'] : null;
        $this->previousPost = $_POST;
        $this->previousVersionHandling = eZINI::instance( 'content.ini' )->variable( 'CopySettings', 'VersionHandling' );
        $this->warnings = array();
        $warnings = &$this->warnings;
        $this->previousErrorHandler = set_error_handler( function ( $no, $message ) use ( &$warnings ) {
            $warnings[] = $message;
            return true;
        } );

        $this->parent = self::folder( 'X1 parent', 2 );
        $this->source = self::folder( 'X1 source', (int)$this->parent->main_node_id );
        $this->target = self::folder( 'X1 target', 2 );
    }

    protected function tearDown(): void
    {
        restore_error_handler();
        $_POST = $this->previousPost;
        eZINI::instance( 'content.ini' )->setVariable( 'CopySettings', 'VersionHandling', $this->previousVersionHandling );
        if ( $this->hadView )
        {
            $GLOBALS['eZModuleCurrentView'] = $this->previousView;
        }
        else
        {
            unset( $GLOBALS['eZModuleCurrentView'] );
        }
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        parent::tearDown();
    }

    private static function folder( $name, $parentNodeID )
    {
        $folder = new ezpObject( 'folder', $parentNodeID );
        $folder->name = $name;
        $folder->publish();
        return $folder;
    }

    /** @return array the module and what the view returned */
    private function runCopyNode( $versionHandling, $selection )
    {
        eZINI::instance( 'content.ini' )->setVariable( 'CopySettings', 'VersionHandling', $versionHandling );
        unset( $_POST['SelectedNodeIDArray'] );
        if ( $selection !== null )
        {
            $_POST['SelectedNodeIDArray'] = $selection;
        }
        $this->sourcesBefore = $this->countNamed( 'X1 source' );
        $module = eZModule::exists( 'content' );
        $GLOBALS['eZModuleCurrentView'] = array( 'module' => 'content', 'view' => 'copy' );
        $module->setCurrentAction( 'CopyNode' );
        $returned = \Exponential\View\Kernel\Content\Copy::create()->run( array(
            'Params' => array( 'Module' => $module, 'ObjectID' => (int)$this->source->object->attribute( 'id' ) ) ) );
        return array( $module, $returned );
    }

    private function countNamed( $name )
    {
        $count = 0;
        foreach ( eZContentObjectTreeNode::subTreeByNodeID( array(), 2 ) as $node )
        {
            if ( $node->attribute( 'name' ) === $name )
            {
                ++$count;
            }
        }
        return $count;
    }

    private function assertBackAtParent( $module, $returned )
    {
        $this->assertSame( '/content/view/full/' . (int)$this->parent->main_node_id, $module->redirectURI() );
        $this->assertFalse( is_array( $returned ) && isset( $returned['content'] ), 'no version choice is rendered' );
        $this->assertSame( $this->sourcesBefore, $this->countNamed( 'X1 source' ), 'nothing is copied' );
        $this->assertSame( array(), $this->warnings );
    }

    public static function versionHandlings()
    {
        return array( array( 'last-published' ), array( 'user-defined' ) );
    }

    /** @dataProvider versionHandlings */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'versionHandlings' )]
    public function testBrowseConfirmedWithoutSelection( $versionHandling )
    {
        list( $module, $returned ) = $this->runCopyNode( $versionHandling, null );
        $this->assertBackAtParent( $module, $returned );
    }

    public function testVersionChoiceWithOnlyInvalidIDs()
    {
        list( $module, $returned ) = $this->runCopyNode( 'user-defined', array( 'x' ) );
        $this->assertBackAtParent( $module, $returned );
    }

    public function testValidSelectionUnchanged()
    {
        $targetNodeID = (int)$this->target->main_node_id;

        list( $module, $returned ) = $this->runCopyNode( 'last-published', array( $targetNodeID ) );
        $this->assertSame( '/content/view/full/' . $targetNodeID, $module->redirectURI() );
        $this->assertSame( 1, $this->countUnder( $targetNodeID, 'X1 source' ) );
        $this->assertSame( $this->sourcesBefore + 1, $this->countNamed( 'X1 source' ) );

        list( $module, $returned ) = $this->runCopyNode( 'user-defined', array( $targetNodeID ) );
        $this->assertIsArray( $returned );
        $this->assertNotEmpty( $returned['content'] );
        $this->assertSame( '', (string)$module->redirectURI() );
        $this->assertSame( array(), $this->warnings );
    }

    private function countUnder( $nodeID, $name )
    {
        $count = 0;
        foreach ( eZContentObjectTreeNode::subTreeByNodeID( array(), $nodeID ) as $node )
        {
            if ( $node->attribute( 'name' ) === $name )
            {
                ++$count;
            }
        }
        return $count;
    }
}
