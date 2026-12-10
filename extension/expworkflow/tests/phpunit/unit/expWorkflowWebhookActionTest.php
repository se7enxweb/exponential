<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Webhook action, dispatcher and handler without database. D:add-workflow-integrations/4
 */
use PHPUnit\Framework\TestCase;

class expWorkflowWebhookActionTest extends TestCase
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

    private function hook( int $id, string $name, string $url, bool $enabled = true ): expWorkflowHook
    {
        return new expWorkflowHook( array( 'id' => $id, 'name' => $name, 'url' => $url, 'enabled' => $enabled,
                                           'events' => array( array( 'definition' => '*' ) ) ) );
    }

    private function entry(): expWorkflowHistoryEntry
    {
        $e = new expWorkflowHistoryEntry();
        $e->id = 7;
        $e->transition = 'approve';
        $e->toStage = 'published';
        return $e;
    }

    private function instance(): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->id = 3;
        $i->uuid = 'abc';
        return $i;
    }

    private function dispatcher( expWorkflowArrayQueue $queue, array $hooks ): expWorkflowHookDispatcher
    {
        return new expWorkflowHookDispatcher( $queue, $this->source( $hooks ), fn() => 'news' );
    }

    public function testNamedHookQueuesOneJob(): void
    {
        $queue = new expWorkflowArrayQueue();
        $hooks = array( $this->hook( 1, 'newsroom', 'https://Hooks.Example.org/in' ), $this->hook( 2, 'other', 'https://b.example/x' ) );
        $uuids = $this->dispatcher( $queue, $hooks )->dispatch( $this->instance(), $this->entry(), 'newsroom' );
        self::assertCount( 1, $uuids );
        $job = $queue->jobs[$uuids[0]];
        self::assertSame( 'expworkflow.webhook', $job['type'] );
        self::assertSame( array( 'instance' => 'abc', 'history' => 7, 'hook' => 1 ), $job['payload'] );
        self::assertSame( 'expwf:abc:7:hook:1', $job['options']['idempotency_key'] );
        self::assertSame( 'webhook:hooks.example.org', $job['options']['resource'] );
    }

    public function testDisabledNamedHookQueuesNothing(): void
    {
        $queue = new expWorkflowArrayQueue();
        self::assertSame( array(), $this->dispatcher( $queue, array( $this->hook( 1, 'off', 'https://a.example', false ) ) )
            ->dispatch( $this->instance(), $this->entry(), 'off' ) );
        self::assertSame( array(), $queue->jobs );
    }

    public function testTwoMatchingHooksQueueTwoJobs(): void
    {
        $queue = new expWorkflowArrayQueue();
        $hooks = array( $this->hook( 1, 'a', 'https://a.example' ), $this->hook( 2, 'b', 'https://b.example' ), $this->hook( 3, 'c', 'https://c.example', false ) );
        self::assertCount( 2, $this->dispatcher( $queue, $hooks )->dispatch( $this->instance(), $this->entry() ) );
        self::assertCount( 2, $queue->jobs );
    }

    public function testSameHistoryEntryQueuesNoSecondJob(): void
    {
        $queue = new expWorkflowArrayQueue();
        $d = $this->dispatcher( $queue, array( $this->hook( 1, 'a', 'https://a.example' ) ) );
        $first = $d->dispatch( $this->instance(), $this->entry() );
        $second = $d->dispatch( $this->instance(), $this->entry(), 'a' );
        self::assertSame( $first, $second );
        self::assertCount( 1, $queue->jobs );
    }

    public function testUnknownHookIsAFinding(): void
    {
        $action = new expWorkflowWebhookAction( $this->source( array( $this->hook( 1, 'newsroom', 'https://a.example' ) ) ) );
        self::assertSame( 'webhook_unknown_hook', $action->validate( array( 'hook' => 'missing' ), array() ) );
        self::assertSame( 'webhook_unknown_hook', $action->validate( array( 'hook' => '' ), array() ) );
        self::assertNull( $action->validate( array( 'hook' => 'newsroom' ), array() ) );
        self::assertNull( $action->validate( array(), array() ) );
        self::assertFalse( $action->isJob() );
    }

    public function testRunDispatchesForNewestHistoryEntry(): void
    {
        $queue = new expWorkflowArrayQueue();
        $repo = new expWorkflowArrayInstanceRepository();
        $instance = $this->instance();
        $repo->insert( $instance );
        $entry = $this->entry();
        $entry->instanceId = $instance->id;
        $entry->id = 0;
        $saved = $repo->appendHistory( $entry );
        $action = new expWorkflowWebhookAction( null, $this->dispatcher( $queue, array( $this->hook( 1, 'a', 'https://a.example' ) ) ), $repo );
        $action->run( $instance, array( 'hook' => 'a' ) );
        self::assertCount( 1, $queue->jobs );
        self::assertSame( (int) $saved->id, array_values( $queue->jobs )[0]['payload']['history'] );
    }

    public function testRunUsesHistoryParamToPickTheTriggeringEntry(): void
    {
        $queue = new expWorkflowArrayQueue();
        $repo = new expWorkflowArrayInstanceRepository();
        $instance = $this->instance();
        $repo->insert( $instance );
        $ids = array();
        foreach ( array( 'approve', 'publish' ) as $t )
        {
            $e = $this->entry();
            $e->instanceId = $instance->id;
            $e->id = 0;
            $e->transition = $t;
            $ids[] = (int) $repo->appendHistory( $e )->id;
        }
        $action = new expWorkflowWebhookAction( null, $this->dispatcher( $queue, array( $this->hook( 1, 'a', 'https://a.example' ) ) ), $repo );
        $action->run( $instance, array( 'hook' => 'a', '_history' => $ids[0] ) );
        self::assertSame( $ids[0], array_values( $queue->jobs )[0]['payload']['history'] );
        $action->run( $instance, array( 'hook' => 'a' ) );
        self::assertCount( 2, $queue->jobs );
    }

    public function testRunWithoutHistoryReturnsEarly(): void
    {
        $queue = new expWorkflowArrayQueue();
        $action = new expWorkflowWebhookAction( null, $this->dispatcher( $queue, array( $this->hook( 1, 'a', 'https://a.example' ) ) ),
            new expWorkflowArrayInstanceRepository() );
        $action->run( $this->instance(), array( 'hook' => 'a', '_history' => 5 ) );
        self::assertSame( array(), $queue->jobs );
    }

    private function outwardSetup( array $hooks, ?array &$queueOut = null ): array
    {
        $queue = new expWorkflowArrayQueue();
        $repo = new expWorkflowArrayInstanceRepository();
        $instance = $this->instance();
        $repo->insert( $instance );
        $e = $this->entry();
        $e->instanceId = $instance->id;
        $e->id = 0;
        $saved = $repo->appendHistory( $e );
        $snapshot = fn() => array( 'instance' => 'abc', 'definition' => 'news', 'transition' => 'approve', 'to' => 'published' );
        $action = new expWorkflowWebhookAction( $this->source( $hooks ), $this->dispatcher( $queue, $hooks ), $repo, fn() => 'news', $snapshot );
        return array( $action, $instance, $queue, $saved );
    }

    public function testRecipientsAreHookKeysOfNamedOrMatchingHooks(): void
    {
        $hooks = array( $this->hook( 1, 'a', 'https://a.example' ), $this->hook( 2, 'b', 'https://b.example' ), $this->hook( 3, 'c', 'https://c.example', false ) );
        list( $action, $instance ) = $this->outwardSetup( $hooks );
        self::assertTrue( $action->isOutward() );
        self::assertFalse( $action->sendsMail() );
        self::assertTrue( $action->repeatSafe() );
        self::assertSame( array( 'hook:1', 'hook:2' ), $action->recipients( $instance, array() ) );
        self::assertSame( array( 'hook:2' ), $action->recipients( $instance, array( 'hook' => 'b' ) ) );
        self::assertSame( array(), $action->recipients( $instance, array( 'hook' => 'c' ) ) );
    }

    public function testDeliverDispatchesThroughTheDispatcherAndTestModeSendsNothing(): void
    {
        list( $action, $instance, $queue ) = $this->outwardSetup( array( $this->hook( 1, 'a', 'https://a.example' ), $this->hook( 2, 'b', 'https://b.example' ) ) );
        self::assertTrue( $action->deliver( $instance, array(), 'hook:1', expWorkflowDeliveryMode::test() )->isDelivered() );
        self::assertSame( array(), $queue->jobs );
        self::assertTrue( $action->deliver( $instance, array(), 'hook:2', expWorkflowDeliveryMode::live() )->isDelivered() );
        self::assertCount( 1, $queue->jobs );
        self::assertSame( 2, array_values( $queue->jobs )[0]['payload']['hook'] );
        self::assertFalse( $action->deliver( $instance, array(), 'hook:99', expWorkflowDeliveryMode::live() )->isDelivered() );
    }

    public function testPreviewEqualsTheBodyTheHandlerWouldSend(): void
    {
        $hook = $this->hook( 1, 'a', 'https://a.example' );
        list( $action, $instance ) = $this->outwardSetup( array( $hook ) );
        $preview = $action->preview( $instance, array(), 'hook:1' );
        $snapshot = array( 'instance' => 'abc', 'definition' => 'news', 'transition' => 'approve', 'to' => 'published' );
        self::assertSame( expWorkflowWebhookPayload::body( $snapshot, 'preview' ), $preview['body'] );
        self::assertSame( 'https://a.example', $preview['url'] );
        $secret = $this->hook( 5, 's', 'https://user:pw@s.example/in/TOKEN?k=1' );
        list( $a2, $i2 ) = $this->outwardSetup( array( $secret ) );
        self::assertSame( 'https://s.example', $a2->preview( $i2, array(), 'hook:5' )['url'] );
        self::assertSame( array(), $action->preview( $instance, array(), 'hook:99' ) );
    }

    public function testPreviewRendersThePayloadTemplateAndDisabledHookIsNotDelivered(): void
    {
        $hook = new expWorkflowHook( array( 'id' => 1, 'name' => 'a', 'url' => 'https://a.example', 'enabled' => true,
            'events' => array( array( 'definition' => '*' ) ), 'payload_tpl' => '{"t":{{transition}}}' ) );
        $off = $this->hook( 2, 'off', 'https://b.example', false );
        list( $action, $instance ) = $this->outwardSetup( array( $hook, $off ) );
        self::assertSame( '{"t":"approve"}', $action->preview( $instance, array(), 'hook:1' )['body'] );
        self::assertFalse( $action->deliver( $instance, array(), 'hook:2', expWorkflowDeliveryMode::live() )->isDelivered() );
    }

    public function testTestRunPreviewOfInstanceZeroUsesTheInMemoryEntryAndWritesNothing(): void
    {
        $hook = new expWorkflowHook( array( 'id' => 1, 'name' => 'a', 'url' => 'https://user:pw@a.example/p?s=1', 'enabled' => true,
            'events' => array( array( 'definition' => '*' ) ), 'payload_tpl' => '{"t":{{transition}}}' ) );
        $repository = $this->createMock( expWorkflowInstanceRepository::class );
        $repository->expects( self::never() )->method( self::anything() );
        $action = new expWorkflowWebhookAction( $this->source( array( $hook ) ), null, $repository );
        $instance = new expWorkflowInstance();
        $instance->id = 0;
        $instance->uuid = 'test-1';
        $entry = $this->entry();
        $definition = new expWorkflowDefinition( array( 'identifier' => 'doc', 'stages' => array(), 'transitions' => array() ) );
        $params = array( '_preview' => array( 'entry' => $entry, 'definition' => $definition ) );
        self::assertSame( array( 'hook:1' ), $action->recipients( $instance, $params ) );
        $preview = $action->preview( $instance, $params, 'hook:1' );
        self::assertSame( 'https://a.example', $preview['url'] );
        self::assertSame( '{"t":"approve"}', $preview['body'] );
    }

    public function testDeliverIgnoresThePreviewShortcut(): void
    {
        $hook = new expWorkflowHook( array( 'id' => 1, 'name' => 'a', 'url' => 'https://a.example', 'enabled' => true,
            'events' => array( array( 'definition' => '*' ) ) ) );
        $repository = $this->createMock( expWorkflowInstanceRepository::class );
        $repository->expects( self::once() )->method( 'history' )->willReturn( array() );
        $action = new expWorkflowWebhookAction( $this->source( array( $hook ) ), null, $repository );
        $instance = new expWorkflowInstance();
        $instance->id = 0;
        $params = array( '_preview' => array( 'entry' => $this->entry(), 'definition' => null ) );
        $result = $action->deliver( $instance, $params, 'hook:1', expWorkflowDeliveryMode::live() );
        self::assertFalse( $result->isDelivered() );
    }

    public function testRegisteredInIni(): void
    {
        $ini = file_get_contents( dirname( __DIR__, 3 ) . '/settings/expworkflow.ini.append.php' );
        self::assertMatchesRegularExpression( '/\[Action_webhook\]\s*\nClass=expWorkflowWebhookAction/', $ini );
    }
}
