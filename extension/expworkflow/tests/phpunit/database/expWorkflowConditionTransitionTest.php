<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Condition transitions through the real listener, expqueue and worker on the throwaway database: a stored version of
 * the instance queues one check, another version queues nothing, a rebase onto a complete reviewer copy fires, and the
 * sweep fires when the check job is lost. Skipped without the exp_test account, like its siblings.
 * D:add-workflow-condition-transitions/5
 *
 * @group database
 */
class expWorkflowConditionTransitionTest extends expWorkflowDatabaseTestCase
{
    const USER = 14;

    /** @var eZContentObject */
    private $object;
    /** @var expWorkflowDbInstanceRepository */
    private $repo;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        require_once dirname( __DIR__, 3 ) . '/cronjobs/expworkflow.php';
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_timer', 'expwf_history', 'expwf_reviewer', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job' ) as $table )
        {
            if ( $db->arrayQuery( "SHOW TABLES LIKE '" . $table . "'" ) )
                $db->query( "DELETE FROM $table" );
        }
        expWorkflowStateSync::resetCache();
        expQueue::setHandler( 'expworkflow.check', new expWorkflowCheckHandler() );
        $this->repo = new expWorkflowDbInstanceRepository();

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::USER ), self::USER, eZUser::NO_SESSION_REGENERATE );
        $class = eZContentClass::fetchByIdentifier( 'folder' );
        self::assertNotNull( $class, 'cleandata holds the folder class' );
        $this->object = eZContentObject::createWithNodeAssignment( eZContentObjectTreeNode::fetch( 2 ), (int) $class->attribute( 'id' ), 'eng-GB' );
        $this->object->setAttribute( 'section_id', 1 );
        $this->object->store();
        $version = $this->object->currentVersion();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->store();
        $this->fillName( (int) $version->attribute( 'version' ), '' ); // the fixture starts incomplete
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.check', null );
        parent::tearDown();
    }

    /** Completes the article: the condition is that the name is filled. */
    private function definition(): array
    {
        $definition = expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'cond_save', 'name' => 'Condition', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting', 'assignee' => array( 'users' => array( self::USER ) ) ),
                array( 'id' => 'done', 'name' => 'Done', 'kind' => 'closed' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person', 'reviewers_may_edit' => true ),
                array( 'id' => 'complete', 'from' => 'review', 'to' => 'done', 'by' => 'condition',
                       'when' => array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'name' ) ) ) ),
            ),
        ) ) );
        ( new expWorkflowDefinitionStore() )->save( $definition );
        expWorkflowStateSync::ensure( $definition );
        $row = ( new expWorkflowDefinitionStore() )->fetch( 'cond_save', 1 );
        return array( $definition, (int) $row['id'] );
    }

    private function instance( int $definitionId, int $version, int $entered = 0 ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = bin2hex( random_bytes( 16 ) );
        $i->definitionId = $definitionId;
        $i->objectId = (int) $this->object->attribute( 'id' );
        $i->version = $version;
        $i->stage = 'review';
        $i->entered = $i->created = $i->modified = $entered ?: time() - 7200;
        return $this->repo->insert( $i );
    }

    private function fillName( int $version, string $name = 'Finished article' ): void
    {
        $map = $this->object->fetchDataMap( $version, 'eng-GB' );
        $map['name']->setAttribute( 'data_text', $name );
        $map['name']->store();
    }

    private function store( int $version ): void
    {
        ezpEvent::getInstance()->notify( 'content/cache/version', array( (int) $this->object->attribute( 'id' ), $version ) );
    }

    private function work(): void
    {
        for ( $i = 0; $i < 6; $i++ )
            ( new expQueueWorker( array( 'once' => true ) ) )->run();
    }

    private function jobCount(): int
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM expqueue_job WHERE type = 'expworkflow.check'" );
        return (int) $rows[0]['n'];
    }

    /** Scenario: Author completes the article */
    public function testStoreOfTheInstancesVersionQueuesOneCheckAndTheWorkerFires(): void
    {
        list( , $definitionId ) = $this->definition();
        $versionNo = (int) $this->object->attribute( 'current_version' );
        $instance = $this->instance( $definitionId, $versionNo );

        $this->store( $versionNo ); // incomplete
        self::assertSame( 1, $this->jobCount() );
        $this->work();
        self::assertSame( 'review', $this->repo->loadByUuid( $instance->uuid )->stage, 'the name is still empty' );

        $this->fillName( $versionNo );
        sleep( 1 ); // the key carries the time
        $this->store( $versionNo );
        self::assertSame( 2, $this->jobCount() );
        $this->work();
        $fresh = $this->repo->loadByUuid( $instance->uuid );
        self::assertSame( 'done', $fresh->stage );
        $history = $this->repo->history( $fresh->id );
        self::assertSame( 'condition', end( $history )->firedBy );
    }

    public function testStoreOfAnotherVersionQueuesNothing(): void
    {
        list( , $definitionId ) = $this->definition();
        $versionNo = (int) $this->object->attribute( 'current_version' );
        $this->instance( $definitionId, $versionNo );
        $this->store( $versionNo + 1 );
        self::assertSame( 0, $this->jobCount() );
    }

    /** Scenario: Author completes the article, through a reviewer's copy that is rebased onto */
    public function testRebaseOntoACompleteReviewerCopyFires(): void
    {
        list( , $definitionId ) = $this->definition();
        $versionNo = (int) $this->object->attribute( 'current_version' );
        $instance = $this->instance( $definitionId, $versionNo );
        $answer = expWorkflowKernelReviewerEdit::logic()->start( $instance->uuid, self::USER, true );
        self::assertTrue( $answer['ok'], $answer['error'] );
        $copyNo = (int) $answer['version'];
        $this->fillName( $copyNo );

        $process = eZWorkflowProcess::create( uniqid( 'gate', true ), array( 'object_id' => (int) $this->object->attribute( 'id' ), 'version' => $copyNo ) );
        $process->store();
        ( new expWorkflowGateType() )->execute( $process, null );
        self::assertSame( $copyNo, $this->repo->loadByUuid( $instance->uuid )->version, 'rebased' );
        self::assertSame( 1, $this->jobCount() );
        $this->work();
        self::assertSame( 'done', $this->repo->loadByUuid( $instance->uuid )->stage );
    }

    /** Scenario: Lost job (sweep) */
    public function testSweepFiresWhenTheCheckJobWasDropped(): void
    {
        list( , $definitionId ) = $this->definition();
        $versionNo = (int) $this->object->attribute( 'current_version' );
        $instance = $this->instance( $definitionId, $versionNo );
        $this->fillName( $versionNo );
        $this->store( $versionNo );
        eZDB::instance()->query( "DELETE FROM expqueue_job WHERE type = 'expworkflow.check'" );

        $counts = expWorkflowCronRun( eZDB::instance() );
        self::assertNotNull( $counts );
        self::assertSame( 1, $counts['checked'] );
        self::assertSame( 'done', $this->repo->loadByUuid( $instance->uuid )->stage );
    }
}
