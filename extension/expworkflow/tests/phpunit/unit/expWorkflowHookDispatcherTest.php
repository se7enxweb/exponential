<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Subscription dispatch after a fire: notifyHooks() and the dispatcher, without database.
 * D:add-workflow-webhooks-and-importers/5
 */
use PHPUnit\Framework\TestCase;

class expWorkflowHookDispatcherTest extends TestCase
{
    private function source( array $hooks ): expWorkflowHookSource
    {
        return new class( $hooks ) implements expWorkflowHookSource {
            private array $hooks;
            public function __construct( array $hooks ) { $this->hooks = $hooks; }
            public function fetchByName( $name )
            {
                foreach ( $this->hooks as $h )
                    if ( $h->name === $name )
                        return $h;
                return null;
            }
            public function fetchById( $id )
            {
                foreach ( $this->hooks as $h )
                    if ( $h->id === (int) $id )
                        return $h;
                return null;
            }
            public function enabledMatching( $identifier, $transition, $stage )
            {
                return array_values( array_filter( $this->hooks, fn( $h ) => $h->enabled && $h->matches( $identifier, $transition, $stage ) ) );
            }
            public function enabledMatchingSiteEvent( string $event, string $scope ): array
            {
                return array_values( array_filter( $this->hooks, fn( $h ) => $h->enabled && $h->matchesSiteEvent( $event, $scope ) ) );
            }
        };
    }

    private function hook( int $id, string $name, array $events, bool $enabled = true ): expWorkflowHook
    {
        return new expWorkflowHook( array( 'id' => $id, 'name' => $name, 'url' => 'https://' . $name . '.example/in',
                                           'enabled' => $enabled, 'events' => $events ) );
    }

    /** @return array{expWorkflowKernelStageEffects, expWorkflowArrayQueue, expWorkflowInstance, expWorkflowArrayInstanceRepository} */
    private function setUp2( array $hooks ): array
    {
        $queue = new expWorkflowArrayQueue();
        $repo = new expWorkflowArrayInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = 'u-1';
        $repo->insert( $instance );
        $dispatcher = new expWorkflowHookDispatcher( $queue, $this->source( $hooks ), fn() => 'news_article' );
        return array( new expWorkflowKernelStageEffects( $queue, null, $dispatcher, $repo ), $queue, $instance, $repo );
    }

    private function fire( expWorkflowArrayInstanceRepository $repo, expWorkflowInstance $instance, string $transition, string $to ): int
    {
        $e = new expWorkflowHistoryEntry();
        $e->instanceId = $instance->id;
        $e->transition = $transition;
        $e->toStage = $to;
        return (int) $repo->appendHistory( $e )->id;
    }

    public function testSubscribeToApprovals(): void
    {
        $hook = $this->hook( 1, 'newsroom', array( array( 'definition' => 'news_article', 'transition' => 'approve' ) ) );
        list( $effects, $queue, $instance, $repo ) = $this->setUp2( array( $hook ) );
        $id = $this->fire( $repo, $instance, 'approve', 'published' );
        $effects->notifyHooks( $instance, array( 'historyId' => $id ) );
        self::assertCount( 1, $queue->jobs );
        $job = array_values( $queue->jobs )[0];
        self::assertSame( 'expworkflow.webhook', $job['type'] );
        self::assertSame( 1, $job['payload']['hook'] );

        $id2 = $this->fire( $repo, $instance, 'send_back', 'draft' );
        $effects->notifyHooks( $instance, array( 'historyId' => $id2 ) );
        self::assertCount( 1, $queue->jobs, 'send_back queues nothing' );
    }

    public function testStageSubscriptionAndDisabledHook(): void
    {
        $stage = $this->hook( 1, 'stage', array( array( 'definition' => 'news_article', 'stage' => 'published' ) ) );
        $off = $this->hook( 2, 'off', array( array( 'definition' => '*' ) ), false );
        list( $effects, $queue, $instance, $repo ) = $this->setUp2( array( $stage, $off ) );
        $id = $this->fire( $repo, $instance, 'whatever', 'published' );
        $effects->notifyHooks( $instance, array( 'historyId' => $id ) );
        self::assertCount( 1, $queue->jobs );
        self::assertSame( 1, array_values( $queue->jobs )[0]['payload']['hook'] );
    }

    public function testSubscriptionPlusActionGiveOneJob(): void
    {
        $hook = $this->hook( 1, 'newsroom', array( array( 'definition' => '*' ) ) );
        $queue = new expWorkflowArrayQueue();
        list( , , $instance, $repo ) = $this->setUp2( array( $hook ) );
        $source = $this->source( array( $hook ) );
        $dispatcher = new expWorkflowHookDispatcher( $queue, $source, fn() => 'news_article' );
        $effects = new expWorkflowKernelStageEffects( $queue, null, $dispatcher, $repo );
        $id = $this->fire( $repo, $instance, 'approve', 'published' );
        $effects->notifyHooks( $instance, array( 'historyId' => $id ) );
        self::assertCount( 1, $queue->jobs, 'the subscription alone queues the job' );
        $action = new expWorkflowWebhookAction( $source, $dispatcher, $repo );
        $action->run( $instance, array( 'hook' => 'newsroom', '_history' => $id ) );
        self::assertCount( 1, $queue->jobs );
        $job = array_values( $queue->jobs )[0];
        self::assertSame( 'expwf:u-1:' . $id . ':hook:1', $job['options']['idempotency_key'] );
        self::assertSame( 'webhook:newsroom.example', $job['options']['resource'] );
    }

    public function testStartWithoutHistoryQueuesNothing(): void
    {
        $hook = $this->hook( 1, 'newsroom', array( array( 'definition' => '*' ) ) );
        list( $effects, $queue, $instance ) = $this->setUp2( array( $hook ) );
        $effects->notifyHooks( $instance, array( 'historyId' => 0 ) );
        self::assertCount( 0, $queue->jobs );
    }

    public function testOnlyOneDispatcherClass(): void
    {
        $n = 0;
        foreach ( glob( __DIR__ . '/../../../classes/*.php' ) as $f )
            $n += preg_match_all( '/^\s*class expWorkflowHookDispatcher\b/m', file_get_contents( $f ) );
        self::assertSame( 1, $n );
    }
}
