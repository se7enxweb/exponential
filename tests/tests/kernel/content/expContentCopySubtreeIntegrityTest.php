<?php
/**
 * The content operations with the trigger pre_publish cancelling the publication of the object named $haltName.
 */
class expContentCopySubtreeHalt extends eZModuleOperationInfo
{
    public $haltName = '';
    public $halted = 0;

    function executeTrigger( &$bodyReturnValue, $body,
                             $operationParameterDefinitions, $operationParameters,
                             &$bodyCallCount, $currentLoopData,
                             $triggerRestored, $operationName, &$operationKeys )
    {
        if ( $body['name'] === 'pre_publish' && $this->haltName !== '' )
        {
            $object = eZContentObject::fetch( (int)$operationParameters['object_id'] );
            if ( $object instanceof eZContentObject && $object->attribute( 'name' ) === $this->haltName )
            {
                ++$this->halted;
                return eZModuleOperationInfo::STATUS_CANCELLED;
            }
        }
        return parent::executeTrigger( $bodyReturnValue, $body, $operationParameterDefinitions, $operationParameters,
                                       $bodyCallCount, $currentLoopData, $triggerRestored, $operationName, $operationKeys );
    }
}

/**
 * The subtree copy pairs every source object with its copy by position in two lists. When the publication of one
 * copy fails (a workflow cancels it), the copy is purged and its source ID must not stay in the list of source IDs,
 * or every later copy is paired with the wrong source: the relations and links of a copied object then point at
 * object 0 or at a copy of another object.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class expContentCopySubtreeIntegrityTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    private $previousUser;
    private $previousOperationList = null;
    private $hadOperationList = false;
    private $warnings = array();

    private $target;
    private $root;
    private $a;
    private $a1;
    private $b;
    private $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousUser = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        $this->hadOperationList = isset( $GLOBALS['eZGlobalModuleOperationList'] );
        $this->previousOperationList = $this->hadOperationList ? $GLOBALS['eZGlobalModuleOperationList'] : null;
        $this->warnings = array();

        $this->target = self::folder( 'X1 target', 2 );
        $this->root = self::folder( 'X1 root', 2 );
        $rootNodeID = (int)$this->root->main_node_id;
        $this->a = self::folder( 'X1 A', $rootNodeID );
        $this->b = self::folder( 'X1 B', $rootNodeID );
        $this->c = self::folder( 'X1 C', $rootNodeID );
        $this->a1 = self::folder( 'X1 A1', (int)$this->a->main_node_id );

        // B relates to C and links to it from its description, in a new version
        $cID = (int)$this->c->object->attribute( 'id' );
        $object = eZContentObject::fetch( (int)$this->b->object->attribute( 'id' ) );
        $version = $object->createNewVersion();
        $object->addContentObjectRelation( $cID, $version->attribute( 'version' ) );
        $dataMap = $version->dataMap();
        $parser = new eZSimplifiedXMLInputParser( $object->attribute( 'id' ) );
        $parser->ParseLineBreaks = true;
        $dom = $parser->process( '<paragraph><link href="ezobject://' . $cID . '">c</link></paragraph>' );
        $this->assertNotFalse( $dom, implode( '; ', (array)$parser->getMessages() ) );
        $xml = eZXMLTextType::domString( $dom );
        $dataMap['description']->setAttribute( 'data_text', $xml );
        $dataMap['description']->store();
        ezpObject::publishContentObject( $object, $version );
        eZContentObject::clearCache();

        // the copy order below depends on A being listed before B and C
        $order = array();
        foreach ( eZContentObjectTreeNode::subTreeByNodeID( array(), $rootNodeID ) as $node )
        {
            $order[] = (int)$node->attribute( 'contentobject_id' );
        }
        $ids = array( (int)$this->a->object->attribute( 'id' ), (int)$this->b->object->attribute( 'id' ), $cID );
        $this->assertLessThan( array_search( $ids[1], $order ), array_search( $ids[0], $order ) );
        $this->assertLessThan( array_search( $cID, $order ), array_search( $ids[0], $order ) );
    }

    protected function tearDown(): void
    {
        if ( $this->hadOperationList )
        {
            $GLOBALS['eZGlobalModuleOperationList'] = $this->previousOperationList;
        }
        else
        {
            unset( $GLOBALS['eZGlobalModuleOperationList'] );
        }
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        parent::tearDown();
    }

    private static function folder( $name, $parentNodeID, $description = null )
    {
        $folder = new ezpObject( 'folder', $parentNodeID );
        $folder->name = $name;
        if ( $description !== null )
        {
            $folder->description = $description;
        }
        $folder->publish();
        return $folder;
    }

    /** The object below the copied root whose name equals the source's, or null. */
    private function copyOf( $sourceObjectID, $newParentNodeID )
    {
        $source = eZContentObject::fetch( (int)$sourceObjectID );
        foreach ( eZContentObjectTreeNode::subTreeByNodeID( array(), (int)$newParentNodeID ) as $node )
        {
            if ( $node->attribute( 'name' ) === $source->attribute( 'name' ) )
            {
                return eZContentObject::fetch( (int)$node->attribute( 'contentobject_id' ) );
            }
        }
        return null;
    }

    private function copyRoot( &$notifications )
    {
        if ( !class_exists( 'Exponential\\View\\Kernel\\Content\\Copysubtree' ) )
        {
            $this->fail( 'the subtree copy view is not loaded' );
        }
        $notifications = array( 'Warnings' => array() );
        $this->warnings = array();
        set_error_handler( function ( $number, $message ) { $this->warnings[] = $message; return true; },
                           E_WARNING | E_NOTICE | E_DEPRECATED );
        try
        {
            expModuleViewContentCopySubtreeCopySubtree( (int)$this->root->main_node_id, (int)$this->target->main_node_id,
                                                        $notifications, false, false, false );
        }
        finally
        {
            restore_error_handler();
        }
        eZContentObject::clearCache();
        // the copy of the root: the child of the target
        $children = eZContentObjectTreeNode::subTreeByNodeID( array( 'Depth' => 1, 'DepthOperator' => 'eq' ), (int)$this->target->main_node_id );
        $this->assertCount( 1, $children );
        return (int)$children[0]->attribute( 'node_id' );
    }

    private function linkedObjectID( eZContentObject $object )
    {
        $dataMap = $object->dataMap();
        $this->assertSame( 1, preg_match( '/object_id="(\d+)"/', (string)$dataMap['description']->attribute( 'data_text' ), $match ) );
        return (int)$match[1];
    }

    public function testAFailedPublishDoesNotShiftTheCopies()
    {
        $halt = new expContentCopySubtreeHalt( 'content' );
        $halt->loadDefinition();
        $halt->haltName = 'X1 A';
        $GLOBALS['eZGlobalModuleOperationList']['content'] = $halt;

        $copyRootNodeID = $this->copyRoot( $notifications );

        $this->assertSame( array(), $this->warnings, 'no warning while copying' );
        $this->assertSame( 1, $halt->halted );
        $this->assertNull( $this->copyOf( $this->a->object->attribute( 'id' ), $copyRootNodeID ), 'A is not copied' );
        $this->assertNull( $this->copyOf( $this->a1->object->attribute( 'id' ), $copyRootNodeID ), 'A1 is not copied' );

        $copyB = $this->copyOf( $this->b->object->attribute( 'id' ), $copyRootNodeID );
        $copyC = $this->copyOf( $this->c->object->attribute( 'id' ), $copyRootNodeID );
        $this->assertInstanceOf( 'eZContentObject', $copyB );
        $this->assertInstanceOf( 'eZContentObject', $copyC );
        $related = array();
        foreach ( $copyB->relatedContentObjectList() as $relatedObject )
        {
            $related[] = (int)$relatedObject->attribute( 'id' );
        }
        $this->assertSame( array( (int)$copyC->attribute( 'id' ) ), $related );
        $this->assertSame( (int)$copyC->attribute( 'id' ), $this->linkedObjectID( $copyB ) );

        // the messages are translated: look for the IDs they name, not for their wording
        $messages = $notifications['Warnings'];
        $this->assertNotEmpty( $messages );
        $text = implode( "\n", $messages );
        $this->assertStringContainsString( (string)(int)$this->a->object->attribute( 'id' ), $messages[0], 'the failed publish names object A' );
        $this->assertMatchesRegularExpression( '/\b' . (int)$this->a1->main_node_id . '\b.*\b' . (int)$this->a->main_node_id . '\b/', $text,
                                               'the node below A is reported with its parent node' );
    }

    public function testRelationsAndLinksPointToTheCopies()
    {
        $copyRootNodeID = $this->copyRoot( $notifications );

        $this->assertSame( array(), $this->warnings, 'no warning while copying' );
        $this->assertInstanceOf( 'eZContentObject', $this->copyOf( $this->a->object->attribute( 'id' ), $copyRootNodeID ) );
        $this->assertInstanceOf( 'eZContentObject', $this->copyOf( $this->a1->object->attribute( 'id' ), $copyRootNodeID ) );
        $copyB = $this->copyOf( $this->b->object->attribute( 'id' ), $copyRootNodeID );
        $copyC = $this->copyOf( $this->c->object->attribute( 'id' ), $copyRootNodeID );
        $this->assertInstanceOf( 'eZContentObject', $copyB );
        $this->assertInstanceOf( 'eZContentObject', $copyC );
        $related = array();
        foreach ( $copyB->relatedContentObjectList() as $relatedObject )
        {
            $related[] = (int)$relatedObject->attribute( 'id' );
        }
        $this->assertSame( array( (int)$copyC->attribute( 'id' ) ), $related );
        $this->assertSame( (int)$copyC->attribute( 'id' ), $this->linkedObjectID( $copyB ) );
    }

    /**
     * An object whose current version has a location under a parent that is not copied yet is abandoned for this
     * pass: its half-made copy must not keep the transaction open, and a later pass copies it once.
     */
    public function testAnAbandonedCopyLeavesNoTransactionOpen()
    {
        $r = self::folder( 'X1 R', 2 );
        $rID = (int)$r->main_node_id;
        $p1 = self::folder( 'X1 P1', $rID );
        $p2 = self::folder( 'X1 P2', $rID );
        $x = self::folder( 'X1 X', (int)$p1->main_node_id );
        $xObject = eZContentObject::fetch( (int)$x->object->attribute( 'id' ) );
        // a location of X below P2 that has no node yet: the copy of X is reached before the copy of P2 exists
        $xObject->currentVersion()->assignToNode( (int)$p2->main_node_id, 0, 0, null, null, 'x1-stale-' . uniqid() );
        // P2 is never copied (its publication is cancelled), so X is copied by a later pass without that location
        $halt = new expContentCopySubtreeHalt( 'content' );
        $halt->loadDefinition();
        $halt->haltName = 'X1 P2';
        $GLOBALS['eZGlobalModuleOperationList']['content'] = $halt;
        eZContentObject::clearCache();

        // the abandoned pass needs X to be listed before P2
        $order = array();
        foreach ( eZContentObjectTreeNode::subTreeByNodeID( array(), $rID ) as $node )
        {
            $order[] = (int)$node->attribute( 'contentobject_id' );
        }
        $this->assertLessThan( array_search( (int)$p2->object->attribute( 'id' ), $order ),
                               array_search( (int)$x->object->attribute( 'id' ), $order ) );

        $db = eZDB::instance();
        $before = $db->transactionCounter();
        $this->root = $r;
        $copyRootNodeID = $this->copyRoot( $notifications );

        $this->assertSame( $before, $db->transactionCounter(), 'no transaction is left open' );
        $copyP1 = $this->copyOf( $p1->object->attribute( 'id' ), $copyRootNodeID );
        $this->assertInstanceOf( 'eZContentObject', $copyP1 );
        $copyX = $this->copyOf( $x->object->attribute( 'id' ), $copyRootNodeID );
        $this->assertInstanceOf( 'eZContentObject', $copyX, 'X is copied on a later pass' );
        $parents = array();
        foreach ( $copyX->assignedNodes() as $node )
        {
            $parents[] = (int)$node->attribute( 'parent_node_id' );
        }
        $this->assertContains( (int)$copyP1->attribute( 'main_node_id' ), $parents );
        $count = (int)$db->arrayQuery( "SELECT COUNT(*) AS c FROM ezcontentobject WHERE name = 'X1 X'" )[0]['c'];
        $this->assertSame( 2, $count, 'the source and exactly one copy' );
    }
}
