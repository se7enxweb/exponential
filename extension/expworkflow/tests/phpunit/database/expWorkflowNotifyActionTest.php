<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowNotifyAction::run() against the throwaway database. D:add-workflow-integrations/2
 *
 * @group database
 */
class expWorkflowNotifyActionTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        // the tests of this class share one database and one instance id: count only this test's items
        eZDB::instance()->query( "DELETE FROM ezcollab_item WHERE type_identifier = 'expworkflow'" );
    }

    private function instance()
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Notified page' ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $instance = new expWorkflowInstance();
        $instance->id = 9001;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'published';
        return $instance;
    }

    private function items( $instanceId )
    {
        return eZDB::instance()->arrayQuery( "SELECT id FROM ezcollab_item WHERE type_identifier = 'expworkflow' AND data_text2 = 'notify' AND data_int3 = " . (int) $instanceId );
    }

    public function testAuthorIsInformedOnce(): void
    {
        $instance = $this->instance();
        $action = new expWorkflowNotifyAction();
        $params = array( 'to' => array( 'author' ), '_job' => 77 );
        $action->run( $instance, $params );
        $action->run( $instance, $params ); // the retried job
        $rows = $this->items( $instance->id );
        self::assertCount( 1, $rows );
        $item = eZCollaborationItem::fetch( (int) $rows[0]['id'] );
        self::assertSame( eZCollaborationItem::STATUS_INACTIVE, (int) $item->attribute( 'status' ) );
        self::assertStringContainsString( 'Notified page', $item->attribute( 'data_text3' ) );
        self::assertStringContainsString( 'published', $item->attribute( 'data_text3' ) );
        $links = eZDB::instance()->arrayQuery( 'SELECT participant_id FROM ezcollab_item_participant_link WHERE collaboration_id = ' . (int) $item->attribute( 'id' ) );
        self::assertSame( array( self::ADMIN ), array_map( 'intval', array_column( $links, 'participant_id' ) ) );
        $events = eZDB::instance()->arrayQuery( "SELECT id FROM eznotificationevent WHERE event_type_string = 'ezcollaboration' AND data_int1 = " . (int) $item->attribute( 'id' ) );
        self::assertNotEmpty( $events );
        self::assertSame( 'closed', expCollaborationInbox::stateOf( $item ) );
    }

    public function testAnotherJobCreatesAnotherItem(): void
    {
        $instance = $this->instance();
        $action = new expWorkflowNotifyAction();
        $action->run( $instance, array( 'to' => array( 'author' ), '_job' => 1 ) );
        $action->run( $instance, array( 'to' => array( 'author' ), '_job' => 2 ) );
        self::assertCount( 2, $this->items( $instance->id ) );
    }

    /** Scenario: Two days before expiry, run with the real class: the reminder's `to` is one string token. */
    public function testReminderWithStringRecipientNotifiesOwner(): void
    {
        $instance = $this->instance();
        $action = new expWorkflowNotifyAction();
        $action->run( $instance, array( 'to' => 'owner', 'on' => 'remind', 'transition' => 'expire', 'due' => time() + 172800, '_job' => 55 ) );
        $rows = $this->items( $instance->id );
        self::assertCount( 1, $rows );
        $links = eZDB::instance()->arrayQuery( 'SELECT participant_id FROM ezcollab_item_participant_link WHERE collaboration_id = ' . (int) $rows[0]['id'] );
        self::assertSame( array( self::ADMIN ), array_map( 'intval', array_column( $links, 'participant_id' ) ) );
    }
}
