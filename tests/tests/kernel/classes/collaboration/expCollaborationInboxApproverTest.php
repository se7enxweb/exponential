<?php
/**
 * File containing the expCollaborationInboxApproverTest class
 *
 * Whether the viewing user is an approver of a collaboration item: an active handler of another type than
 * ezapprove may say so through inboxIsApprover( $item, $userID ); otherwise the creator rule holds (the creator
 * is the author, everybody else an approver). No database: the items are built in memory.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

use PHPUnit\Framework\TestCase;

class expCollaborationInboxApproverTest extends TestCase
{
    const TYPE = 'csinboxapprover';
    const PLAIN_TYPE = 'csinboxapproverplain';

    /** @var array|null the active handlers before the test */
    private $active;

    protected function setUp(): void
    {
        $ini = eZINI::instance( 'collaboration.ini' );
        $this->active = (array)$ini->variable( 'HandlerSettings', 'Active' );
        if ( !isset( $GLOBALS['eZCollaborationHandlerObjectCache'] ) || !is_array( $GLOBALS['eZCollaborationHandlerObjectCache'] ) )
            $GLOBALS['eZCollaborationHandlerObjectCache'] = array();
        $GLOBALS['eZCollaborationHandlerObjectCache'][self::TYPE] = new CollaborationInboxApproverTestHandler( self::TYPE );
        $GLOBALS['eZCollaborationHandlerObjectCache'][self::PLAIN_TYPE] = new CollaborationInboxApproverTestPlainHandler( self::PLAIN_TYPE );
        CollaborationInboxApproverTestHandler::$answer = null;
        CollaborationInboxApproverTestHandler::$asked = 0;
        $ini->setVariable( 'HandlerSettings', 'Active', array_merge( $this->active, array( self::TYPE, self::PLAIN_TYPE ) ) );
    }

    protected function tearDown(): void
    {
        try
        {
            eZINI::instance( 'collaboration.ini' )->setVariable( 'HandlerSettings', 'Active', $this->active );
        }
        finally
        {
            unset( $GLOBALS['eZCollaborationHandlerObjectCache'][self::TYPE],
                   $GLOBALS['eZCollaborationHandlerObjectCache'][self::PLAIN_TYPE] );
        }
    }

    public function testHandlerAnsweringTrueMakesTheCreatorAnApprover()
    {
        CollaborationInboxApproverTestHandler::$answer = true;
        $item = eZCollaborationItem::create( self::TYPE, 14 );
        $this->assertTrue( expCollaborationInbox::isApprover( $item, 14 ) );
        $this->assertTrue( expCollaborationInbox::isApprover( $item, 15 ) );
        $this->assertSame( 2, CollaborationInboxApproverTestHandler::$asked );
        $this->assertSame( 15, CollaborationInboxApproverTestHandler::$lastUserID );
    }

    public function testHandlerAnsweringFalseMakesAnotherUserNoApprover()
    {
        CollaborationInboxApproverTestHandler::$answer = false;
        $item = eZCollaborationItem::create( self::TYPE, 14 );
        $this->assertFalse( expCollaborationInbox::isApprover( $item, 15 ) );
        $this->assertFalse( expCollaborationInbox::isApprover( $item, 14 ) );
    }

    public function testAnyOtherAnswerKeepsTheCreatorRule()
    {
        $item = eZCollaborationItem::create( self::TYPE, 14 );
        foreach ( array( null, 'x', 1, 0, 'true', array() ) as $answer )
        {
            CollaborationInboxApproverTestHandler::$answer = $answer;
            $this->assertFalse( expCollaborationInbox::isApprover( $item, 14 ), var_export( $answer, true ) );
            $this->assertTrue( expCollaborationInbox::isApprover( $item, 15 ), var_export( $answer, true ) );
        }
    }

    public function testHandlerWithoutTheMethodKeepsTheCreatorRule()
    {
        $item = eZCollaborationItem::create( self::PLAIN_TYPE, 14 );
        $this->assertFalse( expCollaborationInbox::isApprover( $item, 14 ) );
        $this->assertTrue( expCollaborationInbox::isApprover( $item, 15 ) );
    }

    public function testInactiveHandlerIsNeverAsked()
    {
        eZINI::instance( 'collaboration.ini' )->setVariable( 'HandlerSettings', 'Active', $this->active );
        CollaborationInboxApproverTestHandler::$answer = true;
        $item = eZCollaborationItem::create( self::TYPE, 14 );
        $this->assertFalse( expCollaborationInbox::isApprover( $item, 14 ) );
        $this->assertSame( 0, CollaborationInboxApproverTestHandler::$asked );
    }

    public function testApprovalItemKeepsTheCreatorRuleAndNoHandlerIsAsked()
    {
        // even a handler registered under ezapprove that would answer is not asked
        $previous = isset( $GLOBALS['eZCollaborationHandlerObjectCache']['ezapprove'] ) ? $GLOBALS['eZCollaborationHandlerObjectCache']['ezapprove'] : null;
        $GLOBALS['eZCollaborationHandlerObjectCache']['ezapprove'] = new CollaborationInboxApproverTestHandler( 'ezapprove' );
        try
        {
            CollaborationInboxApproverTestHandler::$answer = true;
            $item = eZCollaborationItem::create( 'ezapprove', 14 );
            $this->assertFalse( expCollaborationInbox::isApprover( $item, 14 ) );
            $this->assertTrue( expCollaborationInbox::isApprover( $item, 15 ) );
            $this->assertSame( 0, CollaborationInboxApproverTestHandler::$asked );
        }
        finally
        {
            if ( $previous === null )
                unset( $GLOBALS['eZCollaborationHandlerObjectCache']['ezapprove'] );
            else
                $GLOBALS['eZCollaborationHandlerObjectCache']['ezapprove'] = $previous;
        }
    }

    public function testCreatorRuleComparesIdsAsIntegers()
    {
        $item = eZCollaborationItem::create( self::PLAIN_TYPE, '14' );
        $this->assertFalse( expCollaborationInbox::isApprover( $item, 14 ) );
        $this->assertFalse( expCollaborationInbox::isApprover( $item, '14' ) );
        $this->assertTrue( expCollaborationInbox::isApprover( $item, 10 ) );
    }

    /** The waiting count follows the rule: an author the handler names approver counts as waiting for him */
    public function testWaitingCountFollowsTheRule()
    {
        $item = eZCollaborationItem::create( self::TYPE, 14 );
        CollaborationInboxApproverTestHandler::$answer = true;
        $this->assertSame( 'waiting_for_me', expCollaborationInbox::waitingCountKey( $item, 14 ) );
        CollaborationInboxApproverTestHandler::$answer = false;
        $this->assertSame( 'waiting_for_others', expCollaborationInbox::waitingCountKey( $item, 14 ) );
        CollaborationInboxApproverTestHandler::$answer = null;
        $this->assertSame( 'waiting_for_others', expCollaborationInbox::waitingCountKey( $item, 14 ) );
        $this->assertSame( 'waiting_for_me', expCollaborationInbox::waitingCountKey( $item, 15 ) );
    }
}

/** A collaboration handler that answers inboxIsApprover() with a value the test sets. */
class CollaborationInboxApproverTestHandler extends eZCollaborationItemHandler
{
    /** @var mixed */
    public static $answer = null;
    /** @var int */
    public static $asked = 0;
    /** @var mixed */
    public static $lastUserID = null;

    public function __construct( $type = 'csinboxapprover' )
    {
        parent::__construct( $type, 'Inbox approver test', array( 'use-messages' => false ) );
    }

    public function inboxIsApprover( $item, $userID )
    {
        ++self::$asked;
        self::$lastUserID = $userID;
        return self::$answer;
    }
}

/** A collaboration handler without inboxIsApprover(). */
class CollaborationInboxApproverTestPlainHandler extends eZCollaborationItemHandler
{
    public function __construct( $type = 'csinboxapproverplain' )
    {
        parent::__construct( $type, 'Inbox approver plain test', array( 'use-messages' => false ) );
    }
}

?>
