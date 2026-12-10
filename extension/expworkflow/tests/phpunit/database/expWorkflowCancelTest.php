<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * expWorkflowEngine::cancel() with the kernel effects against the throwaway database: the pending version goes back
 * to draft, the collaboration item is closed with outcome cancelled, the stage's timer rows are cancelled and a queued
 * wait job is cancelled. The queue is the in-memory port, so no expqueue job is written. Skipped without the
 * exp_test account, like its siblings.
 *
 * @group database
 */
class expWorkflowCancelTest extends expWorkflowDatabaseTestCase
{
    const GROUP = 12;
    const ADMIN = 14;

    /** @var eZContentObject */
    private $object;

    /** @var expWorkflowDbInstanceRepository */
    private $repository;

    /** @var expWorkflowArrayQueue */
    private $queue;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_timer' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );
        eZCollaborationItemHandler::instantiate( 'expworkflow' );
        $class = eZContentClass::fetchByIdentifier( 'folder' );
        self::assertNotNull( $class, 'cleandata holds the folder class' );
        $this->object = eZContentObject::createWithNodeAssignment( eZContentObjectTreeNode::fetch( 2 ), (int) $class->attribute( 'id' ), 'eng-GB' );
        $this->object->setAttribute( 'section_id', 1 );
        $this->object->store();
        $version = $this->object->currentVersion();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->store();
        $this->repository = new expWorkflowDbInstanceRepository();
        $this->queue = new expWorkflowArrayQueue();
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_cancel', 'name' => 'Cancel', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'In review', 'kind' => 'waiting', 'assignee' => array( 'groups' => array( self::GROUP ) ) ),
                array( 'id' => 'done', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person' ),
                array( 'id' => 'remind', 'from' => 'review', 'to' => 'review', 'by' => 'timer' ),
            ),
        ) );
    }

    private function engine(): expWorkflowEngine
    {
        return new expWorkflowEngine( $this->repository, new expWorkflowKernelStageEffects( $this->queue, null, null, $this->repository ) );
    }

    /** An instance waiting in "In review" with its inbox task, a pending reminder timer and a queued wait job. */
    private function waitingForReview(): expWorkflowInstance
    {
        $instance = new expWorkflowInstance();
        $instance->uuid = md5( uniqid( '', true ) );
        $instance->definitionId = 1;
        $instance->objectId = (int) $this->object->attribute( 'id' );
        $instance->version = (int) $this->object->attribute( 'current_version' );
        $instance->language = 'eng-GB';
        $instance->stage = 'review';
        $instance->modified = 1000;
        $instance->entered = 1000;
        $instance = $this->repository->insert( $instance );
        self::assertSame( 'running', $instance->status );
        $item = expWorkflowCollaborationHandler::createTask( $instance, $this->definition()->stage( 'review' ), self::ADMIN );
        self::assertNotNull( $item );
        $instance->collabId = (int) $item->attribute( 'id' );
        $instance->waitJob = $this->queue->enqueue( 'expworkflow.action' );
        $this->repository->save( $instance );
        $this->repository->insertTimer( $instance->id, 'remind', time() + 3600, 'fire' );
        return $this->repository->load( $instance->id );
    }

    public function testWaitingForReviewIsCancelled(): void
    {
        $instance = $this->waitingForReview();
        $collabId = (int) $instance->collabId;
        $waitJob = $instance->waitJob;

        $result = $this->engine()->cancel( $instance, $this->definition(), self::ADMIN, 'Not needed any more' );
        self::assertTrue( $result->ok, $result->reason );
        self::assertSame( 'cancelled', $result->outcome );

        $stored = $this->repository->load( $instance->id );
        self::assertSame( 'cancelled', $stored->status );
        self::assertSame( 'review', $stored->stage );
        self::assertSame( 0, (int) $stored->collabId );
        self::assertSame( '', $stored->waitJob );

        // the reminder no longer fires
        self::assertFalse( $this->repository->pendingTimer( $instance->id, 'remind' ) );
        $states = eZDB::instance()->arrayQuery( 'SELECT state FROM expwf_timer WHERE instance_id = ' . (int) $instance->id );
        self::assertSame( array( 'cancelled' ), array_column( $states, 'state' ) );
        self::assertSame( 'cancelled', $this->queue->state( $waitJob ) );

        // the inbox task is closed
        $item = eZCollaborationItem::fetch( $collabId );
        self::assertSame( 'cancelled', (string) $item->attribute( 'data_text1' ) );
        self::assertSame( eZCollaborationItem::STATUS_INACTIVE, (int) $item->attribute( 'status' ) );
        self::assertSame( 'closed', expCollaborationInbox::stateOf( $item ) );

        // the version is a draft again
        $version = eZContentObjectVersion::fetchVersion( $instance->version, $instance->objectId );
        self::assertSame( eZContentObjectVersion::STATUS_DRAFT, (int) $version->attribute( 'status' ) );

        $history = $this->repository->history( $instance->id );
        self::assertCount( 1, $history );
        self::assertSame( array( 'cancel', self::ADMIN, 'Not needed any more', 'person' ),
            array( $history[0]->kind, (int) $history[0]->userId, $history[0]->note, $history[0]->firedBy ) );
    }

    public function testCancellingAChangeInstanceLeavesThePublishedVersion(): void
    {
        $version = $this->object->currentVersion();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PUBLISHED );
        $version->store();
        $instance = new expWorkflowInstance();
        $instance->uuid = md5( uniqid( '', true ) );
        $instance->definitionId = 1;
        $instance->objectId = (int) $this->object->attribute( 'id' );
        $instance->version = (int) $this->object->attribute( 'current_version' );
        $instance->language = 'eng-GB';
        $instance->stage = 'review';
        $instance->operation = 'hide';
        $instance->modified = 1000;
        $instance->entered = 1000;
        $instance = $this->repository->insert( $instance );
        self::assertSame( 'running', $instance->status );

        $result = $this->engine()->cancel( $instance, $this->definition(), self::ADMIN, 'Not needed any more' );
        self::assertTrue( $result->ok, $result->reason );
        self::assertSame( 'cancelled', $this->repository->load( $instance->id )->status );
        $stored = eZContentObjectVersion::fetchVersion( $instance->version, $instance->objectId );
        self::assertSame( eZContentObjectVersion::STATUS_PUBLISHED, (int) $stored->attribute( 'status' ) );
    }

    public function testAlreadyFinishedIsRefusedAndStaysFinished(): void
    {
        $instance = $this->waitingForReview();
        self::assertTrue( $this->repository->setStatus( $instance, 'finished' ) );

        $result = $this->engine()->cancel( $instance, $this->definition(), self::ADMIN, 'x' );
        self::assertFalse( $result->ok );
        self::assertSame( 'not_running', $result->reason );
        self::assertSame( 'finished', $this->repository->load( $instance->id )->status );
        self::assertSame( array(), $this->repository->history( $instance->id ) );
        self::assertTrue( $this->repository->pendingTimer( $instance->id, 'remind' ) );
        $version = eZContentObjectVersion::fetchVersion( $instance->version, $instance->objectId );
        self::assertSame( eZContentObjectVersion::STATUS_PENDING, (int) $version->attribute( 'status' ) );
    }

    public function testTwoCancelsOfOneStaleObjectInTheSameSecondCancelOnce(): void
    {
        $instance = $this->waitingForReview();
        $first = clone $instance;
        $second = clone $instance;
        $effects = new class( $this->queue, null, null, $this->repository ) extends expWorkflowKernelStageEffects {
            public $closed = 0;
            public function closeTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
            {
                $this->closed++;
                parent::closeTask( $instance, $definition, $stage );
            }
        };
        $engine = new expWorkflowEngine( $this->repository, $effects );
        $now = array( 'now' => time() );

        self::assertTrue( $engine->cancel( $first, $this->definition(), self::ADMIN, 'first', $now )->ok );
        $result = $engine->cancel( $second, $this->definition(), self::ADMIN, 'second', $now );
        self::assertFalse( $result->ok );
        self::assertContains( $result->reason, array( 'changed', 'not_running' ) );

        $rows = eZDB::instance()->arrayQuery( "SELECT note FROM expwf_history WHERE kind = 'cancel' AND instance_id = " . (int) $instance->id );
        self::assertSame( array( 'first' ), array_column( $rows, 'note' ) );
        self::assertSame( 1, $effects->closed );
    }

    public function testVersionThatIsNotPendingIsLeftAlone(): void
    {
        $version = $this->object->currentVersion();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PUBLISHED );
        $version->store();
        $instance = $this->waitingForReview();

        self::assertTrue( $this->engine()->cancel( $instance, $this->definition(), self::ADMIN, 'x' )->ok );
        $version = eZContentObjectVersion::fetchVersion( $instance->version, $instance->objectId );
        self::assertSame( eZContentObjectVersion::STATUS_PUBLISHED, (int) $version->attribute( 'status' ) );
    }

    public function testStaleInstanceIsRefusedAsChanged(): void
    {
        $instance = $this->waitingForReview();
        $stale = clone $instance;
        eZDB::instance()->query( 'UPDATE expwf_instance SET modified = modified + 5 WHERE id = ' . (int) $instance->id );

        $result = $this->engine()->cancel( $stale, $this->definition(), self::ADMIN, 'x' );
        self::assertSame( 'changed', $result->reason );
        self::assertSame( 'running', $this->repository->load( $instance->id )->status );
        self::assertTrue( $this->repository->pendingTimer( $instance->id, 'remind' ) );
    }
}
