<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowExpQueue against the throwaway database. D:add-workflow-jobs-and-timers/7
 *
 * @group database
 */
class expWorkflowExpQueueTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) )
            self::markTestSkipped( 'expqueue is not active' );
        expQueueSchema::ensure( eZDB::instance() );
        eZDB::instance()->query( 'DELETE FROM expqueue_job' );
        expQueue::setHandler( 'expworkflow.test', new expWorkflowExpQueueTestHandler() );
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.test', null );
        parent::tearDown();
    }

    public function testRealEnqueueAndState(): void
    {
        $q = new expWorkflowExpQueue();
        self::assertTrue( $q->available() );
        $uuid = $q->enqueue( 'expworkflow.test', array( 'a' => 1 ) );
        self::assertMatchesRegularExpression( '/^[0-9a-f-]{36}$/', $uuid );
        self::assertContains( $q->state( $uuid ), array( 'queued', 'ready' ) );
        $q->cancel( $uuid );
        self::assertSame( 'cancelled', $q->state( $uuid ) );
        self::assertNull( $q->state( '11111111-1111-4111-8111-111111111111' ) );
    }

    public function testDuplicateKeyReturnsTheFirstUuid(): void
    {
        $q = new expWorkflowExpQueue();
        $first = $q->enqueue( 'expworkflow.test', array(), array( 'idempotency_key' => 'expwf:k' ) );
        self::assertSame( $first, $q->enqueue( 'expworkflow.test', array(), array( 'idempotency_key' => 'expwf:k' ) ) );
    }
}

class expWorkflowExpQueueTestHandler extends expQueueHandlerBase
{
    public function run( expQueueJob $job, expQueueContext $context ) { return expQueueResult::done(); }
}
