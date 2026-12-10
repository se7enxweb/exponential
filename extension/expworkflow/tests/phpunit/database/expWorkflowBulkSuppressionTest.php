<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Bulk suppression through the real queue and the database ledger: twenty instances entering a stage whose on-enter
 * action calls a webhook, fired inside expWorkflowBulk::during( 'import' ), send nothing and record "suppressed by
 * import" in each history; one fired outside the scope afterwards sends exactly once. The gate switch is injected
 * ON, so suppression is what blocks. Skipped without the exp_test account. D:add-workflow-outward-action-safeguards/6
 *
 * @group database
 */
class expWorkflowBulkSuppressionTest extends expWorkflowDatabaseTestCase
{
    const SYSTEM_USER = 14;
    const COUNT = 20;

    /** @var int */
    private $calls = 0;
    /** @var expWorkflowDefinition */
    private $definition;
    /** @var int */
    private $definitionId;
    /** @var expWorkflowActionRegistry */
    private $registry;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job', 'expwf_outward', 'expwf_delivery', 'expwf_hook' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        $this->calls = 0;

        $hook = new expWorkflowHook( array( 'name' => 'bulk-hook', 'url' => 'https://hooks.example/in', 'secret_ref' => 'main',
            'enabled' => true, 'payload_tpl' => '', 'events' => array( array( 'definition' => '*' ) ) ) );
        $hook->save();

        // The transport is the only fake: no network, real store, real queue, real gate, real ledger.
        $transport = function ( $url, $body, $headers, $timeout, $address )
        {
            $this->calls++;
            return array( 200, 'ok', '' );
        };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        $ledger = new expWorkflowDbOutwardLedger( $db );
        $gate = new expWorkflowOutwardGate( $ledger, function () { return true; } );
        $instanceIdOf = static function ( $uuid )
        {
            $rows = eZDB::instance()->arrayQuery( "SELECT id FROM expwf_instance WHERE uuid = '" . eZDB::instance()->escapeString( $uuid ) . "'" );
            return $rows ? (int) $rows[0]['id'] : 0;
        };
        $this->registry = new expWorkflowActionRegistry( array( 'webhook' ), array( 'webhook' => 'expWorkflowWebhookAction' ) );
        expQueue::setHandler( 'expworkflow.action', new expWorkflowActionHandler( null, $this->registry, $ledger, $gate ) );
        expQueue::setHandler( 'expworkflow.webhook', new expWorkflowWebhookHandler( null, $sender,
            new expWorkflowWebhookSecret( array( 'main' => 'topsecret-value' ) ), null, null, $instanceIdOf, $gate ) );

        $this->definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_bulk', 'name' => 'Bulk', 'start' => 'draft', 'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'published', 'kind' => 'published',
                       'on_enter' => array( array( 'action' => 'webhook', 'hook' => 'bulk-hook' ) ) ),
            ),
            'transitions' => array( array( 'id' => 'publish', 'from' => 'draft', 'to' => 'published', 'by' => 'person' ) ),
        ) );
        expWorkflowStateSync::ensure( $this->definition );
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_bulk', 1, 'published', 'Bulk', '"
            . $db->escapeString( $this->definition->toJson() ) . "', " . self::SYSTEM_USER . ', 1000, 1000)' );
        $this->definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.action', null );
        expQueue::setHandler( 'expworkflow.webhook', null );
        parent::tearDown();
    }

    /** Creates an object and its instance, fires "publish"; returns the instance uuid. */
    private function publish( expWorkflowDbInstanceRepository $repository ): string
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Bulk ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $instance = new expWorkflowInstance();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        $instance->definitionId = $this->definitionId;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'draft';
        $instance->entered = $instance->created = $instance->modified = time();
        $instance = $repository->insert( $instance );
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( null, $this->registry ) );
        $result = $engine->fire( $instance, $this->definition, 'publish', 'system', array( 'userId' => self::SYSTEM_USER ) );
        self::assertTrue( $result->ok, $result->reason );
        return $instance->uuid;
    }

    /** Runs the queue until nothing is open (the action jobs, then any webhook job they queued). */
    private function work(): void
    {
        for ( $i = 0; $i < 100; $i++ )
        {
            ( new expQueueWorker( array( 'once' => true ) ) )->run();
            $open = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM expqueue_job WHERE state NOT IN ( 'done', 'dead', 'cancelled' )" );
            if ( (int) $open[0]['n'] === 0 )
                return;
        }
    }

    private function deliveryNotes( expWorkflowDbInstanceRepository $repository, $uuid ): array
    {
        $notes = array();
        foreach ( $repository->history( $repository->loadByUuid( $uuid )->id ) as $entry )
        {
            if ( $entry->kind === 'delivery' )
                $notes[] = $entry->note;
        }
        return $notes;
    }

    public function testImportIsSuppressedAndASinglePublishAfterwardsIsDelivered(): void
    {
        $repository = new expWorkflowDbInstanceRepository();
        $uuids = array();
        expWorkflowBulk::during( 'import', function () use ( $repository, &$uuids )
        {
            for ( $i = 0; $i < self::COUNT; $i++ )
                $uuids[] = $this->publish( $repository );
        } );
        $this->work();

        // Scenario: Import of many articles
        self::assertSame( 0, $this->calls, 'the transport is never called during the import' );
        foreach ( $uuids as $uuid )
            self::assertSame( array( 'suppressed by import' ), $this->deliveryNotes( $repository, $uuid ) );
        $rows = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM expwf_delivery WHERE outcome = 'suppressed'" );
        self::assertSame( self::COUNT, (int) $rows[0]['n'], 'the subscription path logs one suppressed delivery per publish' );
        $rows = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM expwf_delivery WHERE outcome <> 'suppressed'" );
        self::assertSame( 0, (int) $rows[0]['n'] );

        // Scenario: Single publish after the import
        $single = $this->publish( $repository );
        $this->work();
        self::assertSame( 1, $this->calls, 'the webhook is called once outside the scope' );
        self::assertSame( array(), $this->deliveryNotes( $repository, $single ) );
        $rows = eZDB::instance()->arrayQuery( "SELECT status_code, outcome FROM expwf_delivery WHERE outcome <> 'suppressed'" );
        self::assertCount( 1, $rows );
        self::assertSame( 200, (int) $rows[0]['status_code'] );
        self::assertSame( 'sent', $rows[0]['outcome'] );
    }
}
