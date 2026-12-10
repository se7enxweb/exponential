<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The notification emitter wired into the task item, the timer and the change gate, against the throwaway database.
 * Uses the group "Administrator users" (12) of the clean data, whose member is the admin (14).
 * D:add-notification-channels/14
 *
 * @group database
 */
class expWorkflowNotificationsWiringTest extends expWorkflowDatabaseTestCase
{
    const GROUP = 12;
    const MEMBER = 14;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expUserNotificationService' ) )
            self::markTestSkipped( 'the kernel has no user notification service' );
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_definition', 'expwf_binding', 'expwf_timer', 'expusernotif', 'expusernotif_delivery' ) as $table )
            eZDB::instance()->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        expWorkflowNotifications::setInstanceForTest( null );
        eZCollaborationItemHandler::instantiate( 'expworkflow' );
        // The actor is no recipient: the recipients are 14, so run as the anonymous user (10).
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 10 ), 10 );
        $this->calls = array();
    }

    /** @var array[] what the spy sender received */
    private $calls = array();

    /** Installs an emitter whose sender records instead of notifying. */
    private function spy( bool $available = true, ?bool $switch = false, bool $throw = false ): void
    {
        expWorkflowNotifications::setInstanceForTest( new expWorkflowNotifications( function ( $type, $recipients, $data, $options ) use ( $throw )
        {
            $this->calls[] = compact( 'type', 'recipients', 'data', 'options' );
            if ( $throw )
                throw new RuntimeException( 'boom' );
        }, $available, $switch ) );
    }

    private function open( expWorkflowInstance $instance ): void
    {
        ( new expWorkflowKernelStageEffects() )->openTask( $instance, $this->definition(), $this->definition()->stage( 'review' ) );
    }

    protected function tearDown(): void
    {
        expWorkflowNotifications::setInstanceForTest( null );
        parent::tearDown();
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_notif', 'name' => 'Notif', 'start' => 'review',
            'stages' => array(
                array( 'id' => 'review', 'name' => 'In review', 'kind' => 'waiting', 'assignee' => array( 'groups' => array( self::GROUP ) ) ),
                array( 'id' => 'live', 'kind' => 'published' ),
                array( 'id' => 'rejected', 'kind' => 'closed' ),
            ),
            'transitions' => array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'reject', 'from' => 'review', 'to' => 'rejected', 'by' => 'person' ),
                array( 'id' => 'expire', 'from' => 'review', 'to' => 'rejected', 'by' => 'timer' ),
            ),
        ) );
    }

    private function instance( $operation = 'publish' ): expWorkflowInstance
    {
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, language_code, stage, status, operation, created, modified, entered ) VALUES ( '"
            . md5( uniqid( '', true ) ) . "', 1, 1, 1, 'eng-GB', 'review', 'running', '" . $operation . "', 1, 1, 1 )" );
        return ( new expWorkflowDbInstanceRepository() )->load( (int) $db->lastSerialID( 'expwf_instance', 'id' ) );
    }

    /** @return string[] owner:type of every stored notification, sorted */
    private function rows( $type = '' ): array
    {
        $out = array();
        $where = $type !== '' ? " WHERE type = '" . eZDB::instance()->escapeString( $type ) . "'" : '';
        foreach ( eZDB::instance()->arrayQuery( 'SELECT owner_id, type FROM expusernotif' . $where ) as $row )
            $out[] = $row['owner_id'] . ':' . $row['type'];
        sort( $out );
        return $out;
    }

    /** Scenario: Task waiting */
    public function testWaitingStageNotifiesTheApprovers(): void
    {
        $instance = $this->instance();
        ( new expWorkflowKernelStageEffects() )->openTask( $instance, $this->definition(), $this->definition()->stage( 'review' ) );
        self::assertGreaterThan( 0, $instance->collabId );
        self::assertSame( array( self::MEMBER . ':workflow.task_waiting' ), $this->rows() );
    }

    /** Scenario: Registration waiting */
    public function testRegisterOperationUsesTheRegistrationType(): void
    {
        ( new expWorkflowKernelStageEffects() )->openTask( $this->instance( 'register' ), $this->definition(), $this->definition()->stage( 'review' ) );
        self::assertSame( array( self::MEMBER . ':workflow.registration_waiting' ), $this->rows() );
    }

    /** Scenario: Timer expired */
    public function testTimerFireNotifiesTheAssigneesOfTheLeftStage(): void
    {
        $instance = $this->instance();
        $db = eZDB::instance();
        $db->query( 'INSERT INTO expwf_timer ( instance_id, transition, due, job_uuid, state, kind ) VALUES ( ' . $instance->id . ", 'expire', 1, '', 'pending', 'fire' )" );
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $handler = new expWorkflowTimerHandler( null, new expWorkflowArrayQueue(), null, static function () use ( $definition ) { return $definition; }, self::MEMBER );
        $result = $handler->execute( array( 'instance' => $instance->uuid, 'timer' => (int) $db->arrayQuery( "SELECT MAX(id) AS id FROM expwf_timer" )[0]["id"] ) );
        self::assertSame( 'rejected', ( new expWorkflowDbInstanceRepository() )->load( $instance->id )->stage );
        self::assertSame( array( "fired" => "expire" ), $result->data );
        self::assertSame( array( self::MEMBER . ':workflow.timer_expired' ), $this->rows() );
    }

    /** @return array [ gate, process ] of a delete request whose instance is rejected, before the refusing run */
    private function rejectedDeletion(): array
    {
        $definition = $this->definition();
        $db = eZDB::instance();
        expWorkflowStateSync::ensure( $definition );
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_notif', 1, 'published', 'Notif', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'expwf_notif', 'class' => 'folder', 'operation' => 'delete' ) ) );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => 14,
            'attributes' => array( 'name' => 'Notif ' . uniqid() ) ) );
        $process = eZWorkflowProcess::create( uniqid( 'notif', true ), array(
            'module_name' => 'content', 'module_function' => 'delete', 'user_id' => 14,
            'node_id_list' => array( (int) $object->attribute( 'main_node_id' ) ), 'move_to_trash' => 1 ) );
        $process->store();
        $gate = new expWorkflowChangeGateType();
        $gate->execute( $process, null );
        $repository = new expWorkflowDbInstanceRepository();
        $row = $db->arrayQuery( "SELECT id FROM expwf_instance WHERE operation = 'delete'" );
        $fired = ( new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() ) )
            ->fire( $repository->load( (int) $row[0]['id'] ), $definition, 'reject', 'person', array( 'gate' => true, 'userId' => 14 ) );
        self::assertTrue( $fired->ok, $fired->reason );
        $db->query( 'DELETE FROM expusernotif' );
        return array( $gate, $process );
    }

    /** Scenario: Gate refused */
    public function testRefusedDeletionNotifiesTheRequester(): void
    {
        list( $gate, $process ) = $this->rejectedDeletion();
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $gate->execute( $process, null ) );
        self::assertSame( array( '14:workflow.request_refused' ), $this->rows( 'workflow.request_refused' ) );
    }

    public function testRefusedDeletionRunTwiceStoresOneRow(): void
    {
        list( $gate, $process ) = $this->rejectedDeletion();
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $gate->execute( $process, null ) );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $gate->execute( $process, null ) );
        self::assertSame( array( '14:workflow.request_refused' ), $this->rows( 'workflow.request_refused' ) );
    }

    public function testFailingNotificationDoesNotChangeTheGateAnswer(): void
    {
        list( $gate, $process ) = $this->rejectedDeletion();
        $this->spy( true, false, true );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $gate->execute( $process, null ) );
        self::assertCount( 1, $this->calls );
        expWorkflowNotifications::setInstanceForTest( $this->throwingAvailable() );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $gate->execute( $process, null ) );
    }

    /** Scenario: Workflow outward switch off (and on) */
    public function testOutwardFlagFollowsTheWorkflowSwitch(): void
    {
        self::assertFalse( expWorkflowOutwardGate::switchFromIni() );
        foreach ( array( false, true ) as $switch )
        {
            $this->calls = array();
            $this->spy( true, $switch );
            $this->open( $this->instance() );
            self::assertCount( 1, $this->calls );
            self::assertSame( 'workflow.task_waiting', $this->calls[0]['type'] );
            self::assertSame( array( self::MEMBER ), $this->calls[0]['recipients'] );
            self::assertSame( $switch, $this->calls[0]['options']['outward'] );
        }
    }

    /** Without the switch the real service stores the notification but queues nothing for email. */
    public function testRealServiceQueuesNoEmailWhileTheSwitchIsOff(): void
    {
        $this->open( $this->instance() );
        self::assertNotEmpty( $this->rows() );
        self::assertSame( array(), eZDB::instance()->arrayQuery( "SELECT id FROM expusernotif_delivery WHERE channel = 'email'" ) );
    }

    /** Scenario: Service missing */
    public function testMissingServiceLeavesTheWorkflowAsItWas(): void
    {
        $this->spy( false );
        $instance = $this->instance();
        $this->open( $instance );
        self::assertGreaterThan( 0, $instance->collabId );
        self::assertSame( array(), $this->calls );
        self::assertSame( array(), $this->rows() );
    }

    public function testFailingSenderDoesNotBreakTheTask(): void
    {
        $this->spy( true, false, true );
        $instance = $this->instance();
        $this->open( $instance );
        self::assertGreaterThan( 0, $instance->collabId );
        self::assertCount( 1, $this->calls );
    }

    /** An emitter whose available() throws, which the emitter itself would not catch there. */
    private function throwingAvailable(): expWorkflowNotifications
    {
        return new class extends expWorkflowNotifications
        {
            public function available()
            {
                throw new RuntimeException( 'boom' );
            }
        };
    }

    public function testThrowingAvailableDoesNotBreakTheTask(): void
    {
        expWorkflowNotifications::setInstanceForTest( $this->throwingAvailable() );
        $instance = $this->instance();
        $this->open( $instance );
        self::assertGreaterThan( 0, $instance->collabId );
    }

    private function fireTimer( expWorkflowDefinition $definition, string $kind )
    {
        $instance = $this->instance();
        $db = eZDB::instance();
        $db->query( 'INSERT INTO expwf_timer ( instance_id, transition, due, job_uuid, state, kind ) VALUES ( ' . $instance->id . ", 'expire', 1, '', 'pending', '" . $kind . "' )" );
        expWorkflowStateSync::ensure( $this->definition() );
        $handler = new expWorkflowTimerHandler( null, new expWorkflowArrayQueue(), null, static function () use ( $definition ) { return $definition; }, self::MEMBER );
        $result = $handler->execute( array( 'instance' => $instance->uuid, 'timer' => (int) $db->arrayQuery( 'SELECT MAX(id) AS id FROM expwf_timer' )[0]['id'] ) );
        return array( $instance, $result );
    }

    public function testFailingSenderDoesNotChangeTheTimerResult(): void
    {
        $this->spy( true, false, true );
        list( $instance, $result ) = $this->fireTimer( $this->definition(), 'fire' );
        self::assertCount( 1, $this->calls );
        self::assertSame( array( 'fired' => 'expire' ), $result->data );
        self::assertSame( 'rejected', ( new expWorkflowDbInstanceRepository() )->load( $instance->id )->stage );
    }

    public function testThrowingAvailableDoesNotChangeTheTimerResult(): void
    {
        expWorkflowNotifications::setInstanceForTest( $this->throwingAvailable() );
        list( $instance, $result ) = $this->fireTimer( $this->definition(), 'fire' );
        self::assertSame( array( 'fired' => 'expire' ), $result->data );
        self::assertSame( 'rejected', ( new expWorkflowDbInstanceRepository() )->load( $instance->id )->stage );
    }

    public function testReminderRowSendsNoTimerNotification(): void
    {
        $this->spy();
        list( $instance, $result ) = $this->fireTimer( $this->definition(), 'remind' );
        self::assertSame( array( 'reminded' => 'expire' ), $result->data);
        self::assertSame( array(), $this->calls );
    }

    public function testRefusedTimerFireSendsNothing(): void
    {
        $this->spy();
        $data = $this->definition()->toArray();
        foreach ( $data['transitions'] as $k => $t )
            if ( $t['id'] === 'expire' )
                $data['transitions'][$k]['to'] = 'nowhere';
        list( $instance, $result ) = $this->fireTimer( new expWorkflowDefinition( $data ), 'fire' );
        self::assertSame( 'review', ( new expWorkflowDbInstanceRepository() )->load( $instance->id )->stage );
        self::assertArrayHasKey( 'refused', $result->data );
        self::assertSame( array(), $this->calls );
    }

    /** Binds a submit workflow to class $class (null: unbound) and returns [ gate, process ] of a draft of class folder. */
    private function publishProcess( $bound ): array
    {
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_notif_sub', 'name' => 'Sub', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'review', 'name' => 'In review', 'kind' => 'waiting' ),
                               array( 'id' => 'live', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                                    array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ) ),
        ) );
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_notif_sub', 1, 'published', 'Sub', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        if ( $bound )
            ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'expwf_notif_sub', 'class' => 'folder' ) ) );
        $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => 14,
                                                                     'attributes' => array( 'name' => 'Notice ' . uniqid() ) ) );
        $version = $object->createNewVersion();
        $process = eZWorkflowProcess::create( uniqid( 'gate', true ), array( 'object_id' => (int) $object->attribute( 'id' ), 'version' => (int) $version->attribute( 'version' ) ) );
        $process->store();
        return array( new expWorkflowGateType(), $process );
    }

    /** Scenario: Article sent into review: one unlisted browser notice for the author; the cron re-run adds none */
    public function testPublishDeferredByTheGateStoresOneUnlistedNoticeForTheAuthor(): void
    {
        $db = eZDB::instance();
        $db->query( 'DELETE FROM expwf_binding' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::MEMBER ), self::MEMBER );
        list( $gate, $process ) = $this->publishProcess( true );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $gate->execute( $process, null ) );
        self::assertSame( array( self::MEMBER . ':workflow.submitted' ), $this->rows( 'workflow.submitted' ) );
        $row = $db->arrayQuery( "SELECT listed FROM expusernotif WHERE type = 'workflow.submitted'" );
        self::assertSame( 0, (int) $row[0]['listed'] );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $gate->execute( $process, null ) );
        self::assertCount( 1, $this->rows( 'workflow.submitted' ) );
    }

    /** Scenario: Publish without a workflow: an accepted publish stores no notice */
    public function testAcceptedPublishStoresNoSubmitNotice(): void
    {
        $db = eZDB::instance();
        $db->query( 'DELETE FROM expwf_binding' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::MEMBER ), self::MEMBER );
        list( $gate, $process ) = $this->publishProcess( false );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $gate->execute( $process, null ) );
        self::assertSame( array(), $this->rows( 'workflow.submitted' ) );
    }
}
