<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenario: the review options together. Author-selected reviewers (min 2), quorum 2 on approve, veto on send_back,
 * reviewers_may_edit and a notify action listening to votes. The author picks two reviewers and sends for publishing, one
 * approves, the other edits as reviewer (copy and rebase clear the vote), both approve on the new version, the cron re-run
 * of the gate publishes the reviewer's version. Measured 01.12.2026 on a throwaway database (exp_test account): the assertions below hold. D:add-workflow-review-options/2
 *
 * @group database
 */
class expWorkflowReviewOptionsEndToEndTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;
    const OTHER = 10;

    /** @var eZContentObject */
    private $object;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueSchema' ) )
            self::markTestSkipped( 'expqueue is not active' );
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_reviewer', 'expwf_binding', 'expwf_definition', 'expqueue_job' ) as $table )
        {
            if ( $db->arrayQuery( "SHOW TABLES LIKE '" . $table . "'" ) )
                $db->query( 'DELETE FROM ' . $table );
        }
        expWorkflowStateSync::resetCache();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );
        $class = eZContentClass::fetchByIdentifier( 'folder' );
        self::assertNotNull( $class, 'cleandata holds the folder class' );
        $this->object = eZContentObject::createWithNodeAssignment( eZContentObjectTreeNode::fetch( 2 ), (int) $class->attribute( 'id' ), 'eng-GB' );
        $this->object->setAttribute( 'section_id', 1 );
        $this->object->store();
        $version = $this->object->currentVersion();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->store();
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'rev_opts', 'name' => 'Review options', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting',
                    'on_enter' => array( array( 'action' => 'notify', 'to' => array( 'author' ), 'on' => array( 'vote' ) ) ) ),
                array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person',
                    'quorum' => array( 'min' => 2 ), 'reviewers_may_edit' => true,
                    'author_selects' => array( 'from_groups' => array( 12 ), 'min' => 2, 'max' => 3 ) ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'veto' => true ),
            ),
        ) );
    }

    /** Published definition and a binding for the folder class, the way expWorkflowGateTypeTest installs them. */
    private function install( expWorkflowDefinition $definition ): void
    {
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('rev_opts', 1, 'published', 'Review options', '"
            . $db->escapeString( $definition->toJson() ) . "', " . self::ADMIN . ', 1000, 1000)' );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'rev_opts', 'class' => 'folder' ) ) );
    }

    private function runGate( $process ): int
    {
        return ( new expWorkflowGateType() )->execute( $process, null );
    }

    private function process( int $version ): eZWorkflowProcess
    {
        $process = eZWorkflowProcess::create( uniqid( 'gate', true ), array( 'workflow_id' => 0, 'object_id' => (int) $this->object->attribute( 'id' ), 'version' => $version ) );
        $process->store();
        return $process;
    }

    /** @return string[] payloads of the notify jobs in the queue */
    private function notifyJobs(): array
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT payload FROM expqueue_job WHERE type = 'expworkflow.action' AND payload LIKE '%\"notify\"%'" );
        return array_column( $rows ?: array(), 'payload' );
    }

    private function vote( expWorkflowEngine $engine, expWorkflowDbInstanceRepository $repository, string $uuid, expWorkflowDefinition $definition, int $userId )
    {
        return $engine->fire( $repository->loadByUuid( $uuid ), $definition, 'approve', 'person', array(
            'userId' => $userId, 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array() ) );
    }

    /**
     * Measured 01.12.2026 on a throwaway database (exp_test account): the assertions below hold
     * (version statuses and the number of notify jobs).
     */
    public function testAuthorPicksTwoOneApprovesOtherEditsBothApproveCronRerunPublishes(): void
    {
        $definition = $this->definition();
        $this->install( $definition );
        $repository = new expWorkflowDbInstanceRepository();
        $objectId = (int) $this->object->attribute( 'id' );
        $oldNo = (int) $this->object->attribute( 'current_version' );

        // The author picks two reviewers: starts the instance in draft and stores the choice for the stage "review".
        $effects = new expWorkflowKernelStageEffects();
        $engine = new expWorkflowEngine( $repository, $effects );
        $actions = new expWorkflowRuntimeActions( $engine, $repository, function ( $i ) use ( $definition ) { return $definition; }, function ( $k ) { return $k; } );
        $store = new expWorkflowDefinitionStore();
        $lookup = function ( $identifier ) use ( $store ) {
            $row = $store->fetch( $identifier );
            return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
        };
        $facts = array( 'class' => 'folder', 'paths' => array(), 'section' => 1, 'language' => 'eng-GB', 'objectId' => $objectId, 'version' => $oldNo );
        $answer = $actions->chooseReviewers( ( new expWorkflowBindingStore() )->listRules(), $facts, $lookup, self::ADMIN, array( self::ADMIN, self::OTHER ),
            function ( array $groups ) { return array( self::ADMIN, self::OTHER, 22 ); } );
        self::assertTrue( $answer['ok'], $answer['error'] );
        $uuid = $answer['instance'];

        // Sending for publishing: the gate submits and defers in review with the stored choice.
        $oldProcess = $this->process( $oldNo );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->runGate( $oldProcess ) );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( array( self::ADMIN, self::OTHER ), $repository->reviewers( $instance->id, 'review' ) );
        self::assertSame( array(), $this->notifyJobs(), 'no vote yet, so no notify job (the action lists only "vote")' );

        // One reviewer approves: 1 of 2, the instance stays, the vote is notified.
        $first = $this->vote( $engine, $repository, $uuid, $definition, self::OTHER );
        self::assertSame( 'voted', $first->outcome, $first->reason );
        self::assertSame( 1, $first->votes );
        self::assertSame( 2, $first->needed );
        self::assertSame( 'review', $repository->loadByUuid( $uuid )->stage );
        $jobs = $this->notifyJobs();
        self::assertCount( 1, $jobs );
        self::assertStringContainsString( 'vote', $jobs[0] );

        // The other reviewer edits: the copy is theirs, the gate rebases the instance onto it and clears the vote.
        $edit = expWorkflowKernelReviewerEdit::logic()->start( $uuid, self::ADMIN, $this->object->canEdit() );
        self::assertTrue( $edit['ok'], $edit['error'] );
        $newNo = (int) $edit['version'];
        $newProcess = $this->process( $newNo );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->runGate( $newProcess ) );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( $newNo, $instance->version );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( 0, $repository->countVotes( $instance->id, 'review', 'approve' ), 'the rebase cleared the vote' );

        // Both approve on the new version; the second vote moves the instance.
        $one = $this->vote( $engine, $repository, $uuid, $definition, self::ADMIN );
        self::assertSame( 'voted', $one->outcome, $one->reason );
        $two = $this->vote( $engine, $repository, $uuid, $definition, self::OTHER );
        self::assertSame( 'fired', $two->outcome, $two->reason );
        self::assertSame( 'done', $repository->loadByUuid( $uuid )->stage );
        self::assertCount( 3, $this->notifyJobs(), 'one notify job per vote: the first, and the two on the new version' );

        // History: votes are kind vote, the submit and the final move are kind fire.
        $kinds = array();
        $instance = $repository->loadByUuid( $uuid );
        foreach ( $repository->history( $instance->id ) as $entry )
            $kinds[] = $entry->kind;
        self::assertSame( 3, count( array_filter( $kinds, static function ( $k ) { return $k === 'vote'; } ) ) );
        self::assertGreaterThanOrEqual( 2, count( array_filter( $kinds, static function ( $k ) { return $k === 'fire'; } ) ) );

        // The author's deferred process is superseded and archives the author's version.
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->runGate( $oldProcess ) );

        // The cron re-run accepts the reviewer's version, which then publishes.
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->runGate( $newProcess ) );
        $copy = $this->object->version( $newNo );
        $copy->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $copy->sync();
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectId, 'version' => $newNo ) );
        eZContentObject::clearCache( array( $objectId ) );
        $object = eZContentObject::fetch( $objectId );
        self::assertSame( $newNo, (int) $object->attribute( 'current_version' ) );
        self::assertSame( eZContentObjectVersion::STATUS_PUBLISHED, (int) $object->version( $newNo )->attribute( 'status' ) );
        self::assertSame( eZContentObjectVersion::STATUS_ARCHIVED, (int) $object->version( $oldNo )->attribute( 'status' ) );
    }

    /** Measured 01.12.2026: one chosen reviewer's send_back fires at once (veto) although approve needs two votes. */
    public function testVetoSendsBackOnOneChoiceAndClearsNothingForOutsiders(): void
    {
        $definition = $this->definition();
        $this->install( $definition );
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $actions = new expWorkflowRuntimeActions( $engine, $repository, function ( $i ) use ( $definition ) { return $definition; }, function ( $k ) { return $k; } );
        $store = new expWorkflowDefinitionStore();
        $lookup = function ( $identifier ) use ( $store ) {
            $row = $store->fetch( $identifier );
            return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
        };
        $oldNo = (int) $this->object->attribute( 'current_version' );
        $facts = array( 'class' => 'folder', 'paths' => array(), 'section' => 1, 'language' => 'eng-GB',
            'objectId' => (int) $this->object->attribute( 'id' ), 'version' => $oldNo );
        $answer = $actions->chooseReviewers( ( new expWorkflowBindingStore() )->listRules(), $facts, $lookup, self::ADMIN, array( self::ADMIN, self::OTHER ),
            function ( array $groups ) { return array( self::ADMIN, self::OTHER, 22 ); } );
        self::assertTrue( $answer['ok'], $answer['error'] );
        $uuid = $answer['instance'];
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->runGate( $this->process( $oldNo ) ) );

        $fire = function ( int $userId ) use ( $engine, $repository, $uuid, $definition ) {
            return $engine->fire( $repository->loadByUuid( $uuid ), $definition, 'send_back', 'person', array(
                'userId' => $userId, 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array() ) );
        };
        $refused = $fire( 22 );
        self::assertNotSame( 'fired', $refused->outcome, 'a user who is not a chosen reviewer may not veto' );
        self::assertSame( 'review', $repository->loadByUuid( $uuid )->stage );

        $result = $fire( self::OTHER );
        self::assertSame( 'fired', $result->outcome );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'draft', $instance->stage );
        self::assertSame( 0, $repository->countVotes( $instance->id, 'review', 'approve' ) );
    }
}
