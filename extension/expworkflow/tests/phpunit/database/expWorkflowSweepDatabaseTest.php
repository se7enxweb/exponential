<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The cron script's function on the throwaway database: one overdue timer row without a live job is fired by the
 * sweep. Skipped without the exp_test account, like its siblings. D:add-workflow-jobs-and-timers/9
 *
 * @group database
 */
class expWorkflowSweepDatabaseTest extends expWorkflowDatabaseTestCase
{
    const SYSTEM_USER = 14;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) )
            self::markTestSkipped( 'expqueue is not active' );
        require_once dirname( __DIR__, 3 ) . '/cronjobs/expworkflow.php';
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_timer', 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
    }

    public function testSweepFiresOneOverdueTimer(): void
    {
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_sweep', 'name' => 'Sweep', 'start' => 'published',
            'stages' => array( array( 'id' => 'published', 'kind' => 'waiting' ), array( 'id' => 'expired', 'kind' => 'closed' ) ),
            'transitions' => array( array( 'id' => 'expire', 'from' => 'published', 'to' => 'expired', 'by' => 'timer',
                                           'at' => array( 'attribute' => 'expiry' ) ) ) ) );
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_sweep', 1, 'published', 'Sweep', '"
            . $db->escapeString( $definition->toJson() ) . "', " . self::SYSTEM_USER . ', 1000, 1000)' );
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Sweep ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );

        $repository = new expWorkflowDbInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        $instance->definitionId = $definitionId;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'published';
        $instance->entered = $instance->created = $instance->modified = time() - 7200;
        $instance = $repository->insert( $instance );
        // Overdue by two hours, no job: the sweep must fire it.
        $rowId = $repository->insertTimer( $instance->id, 'expire', time() - 7200, 'fire' );

        $counts = expWorkflowCronRun( $db );
        self::assertNotNull( $counts );
        self::assertSame( 1, $counts['timers'] );
        self::assertSame( 'expired', $repository->loadByUuid( $instance->uuid )->stage );
        self::assertSame( 'fired', $repository->timerRow( $rowId )['state'] );
    }

    /** Scenario: Lost job. The cron sweep fires a fact transition whose check job was lost. D:add-workflow-object-state-trigger/7 */
    public function testSweepFiresAStateTransitionWhoseCheckJobWasLost(): void
    {
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_sweep_state', 'name' => 'Sweep state', 'start' => 'rights_check',
            'stages' => array( array( 'id' => 'rights_check', 'kind' => 'waiting' ), array( 'id' => 'ready', 'kind' => 'closed' ) ),
            'transitions' => array( array( 'id' => 'cleared', 'from' => 'rights_check', 'to' => 'ready', 'by' => 'state',
                                           'state' => array( 'group' => 'sweep_rights', 'state' => 'cleared' ) ) ) ) );
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_sweep_state', 1, 'published', 'Sweep state', '"
            . $db->escapeString( $definition->toJson() ) . "', " . self::SYSTEM_USER . ', 1000, 1000)' );
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Sweep state ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        // The state group the editors set by hand: a definition's stage group stands in for it.
        expWorkflowStateSync::ensure( new expWorkflowDefinition( array(
            'identifier' => 'expwf_sweep_rights', 'name' => 'Rights', 'start' => 'pending', 'state_group' => 'sweep_rights',
            'stages' => array( array( 'id' => 'pending' ), array( 'id' => 'cleared' ) ) ) ) );
        $cleared = eZContentObjectStateGroup::fetchByIdentifier( 'sweep_rights' )->stateByIdentifier( 'cleared' );
        eZContentOperationCollection::updateObjectState( (int) $object->attribute( 'id' ), array( (int) $cleared->attribute( 'id' ) ) );

        $repository = new expWorkflowDbInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        $instance->definitionId = $definitionId;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'rights_check';
        $instance->entered = $instance->created = $instance->modified = time() - 7200;
        $instance = $repository->insert( $instance );

        $counts = expWorkflowCronRun( $db );
        self::assertNotNull( $counts );
        self::assertSame( 1, $counts['checked'] );
        self::assertSame( 'ready', $repository->loadByUuid( $instance->uuid )->stage );
        $second = expWorkflowCronRun( $db );
        self::assertSame( 0, $second['checked'], 'a finished instance is no candidate' );
    }

    /** Scenario: Many drafts in the way. D:fix-workflow-runtime-robustness/9 */
    public function testThePublisherFindsACandidateBehindAFullWindow(): void
    {
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_pages', 'name' => 'Pages', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'live', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'live', 'by' => 'person', 'submit' => true ) ) ) );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Pages ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $repository = new expWorkflowDbInstanceRepository();
        $liveId = 0;
        // limit 1 reads 5 rows per page: six newer instances in the draft stage fill the first page.
        for ( $n = 0; $n < 7; $n++ )
        {
            $version = $object->createNewVersion();
            $instance = new expWorkflowInstance();
            $instance->uuid = bin2hex( random_bytes( 16 ) );
            $instance->definitionId = 1;
            $instance->objectId = (int) $object->attribute( 'id' );
            $instance->version = (int) $version->attribute( 'version' );
            $instance->stage = $n === 0 ? 'live' : 'draft';
            $instance->entered = $instance->created = $instance->modified = 1000 + $n;
            $stored = $repository->insert( $instance );
            if ( $n === 0 )
                $liveId = $stored->id;
        }
        $publisher = new expWorkflowStagePublisher( static function () use ( $definition ) { return $definition; } );
        $found = $publisher->candidates( 1 );
        self::assertSame( array( $liveId ), array_map( static function ( $i ) { return $i->id; }, $found ) );
    }
}
