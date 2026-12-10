<?php
/**
 * The hide operation (eZContentOperationCollection::changeHideStatus()) raises the event content/hide with the node
 * id and the new state: true when it hid the node, false when it showed it, once per call. Listeners can react to a
 * node becoming visible without a workflow configured on the hide triggers.
 *
 * Run: EXP_TEST_DB_USER=... EXP_TEST_DB_PASSWORD=... php vendor/bin/phpunit --no-coverage --group database tests/tests/kernel/content/eZContentHideEventTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentHideEventTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var array[] the arguments of every content/hide call */
    public static $calls = array();

    private $listenerId = null;

    public static function record( $nodeId, $hidden )
    {
        self::$calls[] = array( $nodeId, $hidden );
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::$calls = array();
        $this->listenerId = ezpEvent::getInstance()->attach( 'content/hide', array( __CLASS__, 'record' ) );
    }

    protected function tearDown(): void
    {
        if ( $this->listenerId !== null )
            ezpEvent::getInstance()->detach( 'content/hide', $this->listenerId );
        self::$calls = array();
        parent::tearDown();
    }

    public function testHideAndShowRaiseTheEvent()
    {
        $folder = new ezpObject( 'folder', 2 );
        $folder->name = __FUNCTION__;
        $folder->publish();
        $nodeId = (int)eZContentObject::fetch( (int)$folder->object->attribute( 'id' ) )->attribute( 'main_node_id' );
        $this->assertGreaterThan( 0, $nodeId );

        $result = eZOperationHandler::execute( 'content', 'hide', array( 'node_id' => $nodeId ), null, true );
        $this->assertSame( eZModuleOperationInfo::STATUS_CONTINUE, $result['status'] );
        $this->assertSame( 1, (int)eZContentObjectTreeNode::fetch( $nodeId )->attribute( 'is_hidden' ) );
        $this->assertSame( array( array( $nodeId, true ) ), self::$calls );

        self::$calls = array();
        $result = eZOperationHandler::execute( 'content', 'hide', array( 'node_id' => $nodeId ), null, true );
        $this->assertSame( eZModuleOperationInfo::STATUS_CONTINUE, $result['status'] );
        $this->assertSame( 0, (int)eZContentObjectTreeNode::fetch( $nodeId )->attribute( 'is_hidden' ) );
        $this->assertSame( array( array( $nodeId, false ) ), self::$calls );
    }

    /** Runs the main step of the content job hide or reveal on a node. */
    private function runJob( $hide, $nodeId )
    {
        $type = $hide ? new expContentJobHideSubtree() : new expContentJobRevealSubtree();
        $step = new ReflectionMethod( $type, 'mainStep' );
        $cp = array( 'changed' => 0 );
        $args = array( new expContentJob( array( 'params' => array( 'node_id' => $nodeId ) ) ), &$cp );
        return $step->invokeArgs( $type, $args );
    }

    /** The content jobs hide and reveal raise content/hide as the operation does; reveal asks the filter content/show. */
    public function testTheContentJobsRaiseTheEventAndAskBeforeShowing()
    {
        $folder = new ezpObject( 'folder', 2 );
        $folder->name = __FUNCTION__;
        $folder->publish();
        $nodeId = (int)eZContentObject::fetch( (int)$folder->object->attribute( 'id' ) )->attribute( 'main_node_id' );

        $this->runJob( true, $nodeId );
        $this->assertSame( 1, (int)eZContentObjectTreeNode::fetch( $nodeId )->attribute( 'is_hidden' ) );
        $this->assertSame( array( array( $nodeId, true ) ), self::$calls );

        self::$calls = array();
        $keep = ezpEvent::getInstance()->attach( 'content/show', function ( $allowed, $node ) { return false; } );
        try
        {
            $this->runJob( false, $nodeId );
            $this->fail( 'the reveal job showed a node the filter keeps hidden' );
        }
        catch ( expContentJobException $e )
        {
            $this->assertSame( 1, (int)eZContentObjectTreeNode::fetch( $nodeId )->attribute( 'is_hidden' ) );
            $this->assertSame( array(), self::$calls );
        }
        finally
        {
            ezpEvent::getInstance()->detach( 'content/show', $keep );
        }

        $this->runJob( false, $nodeId );
        $this->assertSame( 0, (int)eZContentObjectTreeNode::fetch( $nodeId )->attribute( 'is_hidden' ) );
        $this->assertSame( array( array( $nodeId, false ) ), self::$calls );
    }

    /** Creating a reveal job is refused up front when the filter keeps the node hidden (the worker has no listeners). */
    public function testRevealJobValidationAsksTheFilter()
    {
        $folder = new ezpObject( 'folder', 2 );
        $folder->name = __FUNCTION__;
        $folder->publish();
        $nodeId = (int)eZContentObject::fetch( (int)$folder->object->attribute( 'id' ) )->attribute( 'main_node_id' );
        $type = new expContentJobRevealSubtree();
        $validate = new ReflectionMethod( $type, 'validateParams' );
        $user = eZUser::currentUser();
        $keep = ezpEvent::getInstance()->attach( 'content/show', function ( $allowed, $node ) { return false; } );
        try
        {
            $validate->invoke( $type, array( 'node_id' => $nodeId ), $user );
            $this->fail( 'the job was accepted for a node the filter keeps hidden' );
        }
        catch ( expContentJobException $e )
        {
            $this->assertStringContainsString( (string)$nodeId, $e->getMessage() );
        }
        finally
        {
            ezpEvent::getInstance()->detach( 'content/show', $keep );
        }
    }
}
