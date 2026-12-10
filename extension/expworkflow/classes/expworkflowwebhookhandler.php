<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Job type `expworkflow.webhook`: one signed POST per attempt, one `expwf_delivery` row per attempt.
 * 2xx is done, a permanent defect fails, everything else retries (expqueue's backoff then dead-letters it).
 * D:add-workflow-webhooks-and-importers/9
 */
class expWorkflowWebhookHandler extends expQueueHandlerBase
{
    /** Shortest piece of a cut token that is still masked. */
    const MIN_TOKEN_PIECE = 8;

    /** @var expWorkflowHookSource|null */
    protected $hooks;
    /** @var expWorkflowHttpSender|null */
    protected $sender;
    /** @var expWorkflowWebhookSecret|null */
    protected $secrets;
    /** @var callable|null fn( expWorkflowDelivery ) */
    protected $store;
    /** @var callable|null fn(): int */
    protected $clock;
    /** @var callable|null fn( string $instanceUuid ): int */
    protected $instanceIdOf;
    /** @var expWorkflowOutwardGate|null */
    protected $gate;
    /** @var callable|null fn( string $instanceUuid ): ?array with 'instance' (expWorkflowInstance) and 'definition' (expWorkflowDefinition) */
    protected $callbackSource;
    /** @var callable|null fn(): array with 'enabled' (bool), 'key' (?string), 'baseUrl' (string) */
    protected $callbackSettings;

    /** Without arguments everything comes from the database and the ini; tests pass fakes. */
    public function __construct( ?expWorkflowHookSource $hooks = null, ?expWorkflowHttpSender $sender = null,
                                 ?expWorkflowWebhookSecret $secrets = null, ?callable $store = null,
                                 ?callable $clock = null, ?callable $instanceIdOf = null,
                                 ?expWorkflowOutwardGate $gate = null,
                                 ?callable $callbackSource = null, ?callable $callbackSettings = null )
    {
        $this->callbackSource = $callbackSource;
        $this->callbackSettings = $callbackSettings;
        $this->gate = $gate;
        $this->hooks = $hooks;
        $this->sender = $sender;
        $this->secrets = $secrets;
        $this->store = $store;
        $this->clock = $clock;
        $this->instanceIdOf = $instanceIdOf;
    }

    public function run( expQueueJob $job, expQueueContext $context )
    {
        $payload = $job->payloadArray();
        // A site event name must still be a valid, storable name: nothing else reaches a header or the log column.
        // D:add-newsletter-subscriber-webhooks/5
        if ( array_key_exists( 'site_event', $payload ) && ( !is_string( $payload['site_event'] ) || strlen( $payload['site_event'] ) > 100
            || !preg_match( expWorkflowSiteEvents::NAME_PATTERN, $payload['site_event'] ) ) )
        {
            $this->log( 'job payload has an invalid site event name' );
            return expQueueResult::fail( 'job payload has an invalid site event name', 'bad_site_event' );
        }
        $hooks = $this->hooks ?? new expWorkflowDbHookSource();
        $hook = $hooks->fetchById( (int) ( $payload['hook'] ?? 0 ) );
        if ( $hook === null )
            return expQueueResult::done( array(), 'hook deleted' );
        if ( !$hook->enabled )
            return expQueueResult::done( array(), 'hook disabled' );

        // Every outward delivery passes the gate. D:add-workflow-outward-action-safeguards/2
        // Gate only: a hook delivery is not ledgered, a retry after a non-2xx must send again (repeat-safe, at-least-once).
        // The mode is never passed: test runs do not enqueue hook jobs.
        // A site event has no instance and names itself in the row. D:add-newsletter-subscriber-webhooks/5
        $siteEvent = (string) ( $payload['site_event'] ?? '' );
        $instanceId = $siteEvent !== '' ? 0 : $this->instanceId( (string) ( $payload['instance'] ?? '' ) );
        $gate = $this->gate ?? new expWorkflowOutwardGate( new expWorkflowDbOutwardLedger() );
        $answer = $gate->decide( $instanceId, 'hook:' . (int) $hook->id,
            'hook:' . (int) $hook->id, array( 'suppressed' => (string) ( $payload['suppressed'] ?? '' ), 'jobUuid' => (string) $job->attribute( 'uuid' ) ) );
        if ( $answer !== expWorkflowOutwardGate::DELIVER )
        {
            if ( $answer === expWorkflowOutwardGate::OFF || strpos( $answer, expWorkflowOutwardGate::SUPPRESSED ) === 0 )
            {
                $off = $answer === expWorkflowOutwardGate::OFF;
                $this->record( new expWorkflowDelivery( array(
                    'hook_id' => $hook->id, 'instance_id' => $instanceId,
                    'job_uuid' => (string) $job->attribute( 'uuid' ), 'status_code' => 0, 'attempt' => $context->attempt(),
                    'response_excerpt' => $off ? 'outward delivery off' : 'suppressed by ' . substr( $answer, strlen( expWorkflowOutwardGate::SUPPRESSED ) ),
                    'created' => $this->clock !== null ? (int) call_user_func( $this->clock ) : time(),
                    'outcome' => $off ? 'off' : 'suppressed', 'event' => $siteEvent,
                ) ) );
            }
            return expQueueResult::done( array(), 'not sent: ' . $answer );
        }

        $snapshot = $payload['snapshot'] ?? null;
        if ( !is_array( $snapshot ) )
            return expQueueResult::fail( 'job payload has no snapshot', 'no_snapshot' );

        $secrets = $this->secrets ?? expWorkflowWebhookSecret::fromIni();
        $secret = $secrets->resolve( $hook->secretRef );
        if ( $secret === null )
            return expQueueResult::fail( "secret reference '{$hook->secretRef}' does not resolve", 'no_secret' );

        // The token is computed here, per send, and never reaches the queue payload. D:add-workflow-inbound-callbacks/2
        // A site event has no stage to answer to, so no callbacks and no body template. D:add-newsletter-subscriber-webhooks/5
        $callbacks = $siteEvent !== '' ? array() : $this->callbacks( $snapshot, $hook, $secret );
        if ( $callbacks !== array() )
            $snapshot['callbacks'] = $callbacks;

        $uuid = (string) $job->attribute( 'uuid' );
        $body = $hook->payloadTpl !== '' && $siteEvent === ''
            ? expWorkflowWebhookPayload::render( $hook->payloadTpl, $snapshot, $uuid )
            : expWorkflowWebhookPayload::body( $snapshot, $uuid );
        $headers = expWorkflowWebhookPayload::headers( $body, $secret, $uuid, $siteEvent !== ''
            ? $siteEvent : (string) ( $snapshot['definition'] ?? '' ) . '/' . (string) ( $snapshot['transition'] ?? '' ) );

        $sender = $this->sender ?? expWorkflowHttpSender::fromIni();
        $answer = $sender->send( $hook->url, $body, $headers );
        $status = (int) $answer['status_code'];
        $excerpt = $status === 0 ? $answer['error'] : $answer['excerpt'];
        // An offered token is as good as a credential: it is never stored readable. D:add-workflow-inbound-callbacks/2
        $tokens = array_column( $callbacks, 'token' );
        $excerpt = substr( $this->maskTokens( $secrets->mask( (string) $excerpt, $secret ), $tokens ), 0, expWorkflowHttpSender::EXCERPT_BYTES );

        $delivery = new expWorkflowDelivery( array(
            'hook_id' => $hook->id, 'instance_id' => $instanceId,
            'job_uuid' => $uuid, 'status_code' => $status, 'attempt' => $context->attempt(),
            'response_excerpt' => $excerpt, 'created' => $this->clock !== null ? (int) call_user_func( $this->clock ) : time(),
            'outcome' => $status >= 200 && $status < 300 ? 'sent' : 'failed', 'event' => $siteEvent,
        ) );
        $this->record( $delivery );

        if ( $delivery->succeeded() )
            return expQueueResult::done( array( 'status_code' => $status ) );
        return expQueueResult::retry( $status === 0
            ? $this->maskTokens( $secrets->mask( (string) $answer['error'], $secret ), $tokens ) : "receiver answered $status" );
    }

    /**
     * Replaces each token, and a piece of at least MIN_TOKEN_PIECE bytes cut off by the excerpt limit: the token's head
     * at the end of the text or its tail at the start. D:add-workflow-inbound-callbacks/2
     * @param string[] $tokens
     */
    protected function maskTokens( string $text, array $tokens ): string
    {
        foreach ( $tokens as $token )
        {
            if ( $token === '' )
                continue;
            $text = str_replace( $token, expWorkflowWebhookSecret::MASK, $text );
            for ( $n = min( strlen( $token ) - 1, strlen( $text ) ); $n >= self::MIN_TOKEN_PIECE; $n-- )
            {
                if ( substr( $text, -$n ) === substr( $token, 0, $n ) )
                {
                    $text = substr( $text, 0, -$n ) . expWorkflowWebhookSecret::MASK;
                    break;
                }
            }
            for ( $n = min( strlen( $token ) - 1, strlen( $text ) ); $n >= self::MIN_TOKEN_PIECE; $n-- )
            {
                if ( substr( $text, 0, $n ) === substr( $token, -$n ) )
                {
                    $text = expWorkflowWebhookSecret::MASK . substr( $text, $n );
                    break;
                }
            }
        }
        return $text;
    }

    /**
     * The `callbacks` offers for this delivery; empty (no block) when callbacks are off, the key is missing or equals
     * the hook secret, BaseURL is empty, or the instance left the stage. While `[Callback] Enabled` is off the block is
     * omitted silently, the endpoint answers 404 then. D:add-workflow-inbound-callbacks/4a
     * See also D:add-workflow-inbound-callbacks/3 and D:add-workflow-inbound-callbacks/12.
     * @return array[]
     */
    protected function callbacks( array $snapshot, expWorkflowHook $hook, string $secret ): array
    {
        $settings = $this->callbackSettings !== null ? call_user_func( $this->callbackSettings ) : $this->iniCallbackSettings();
        if ( empty( $settings['enabled'] ) )
            return array();
        $key = $settings['key'] ?? null;
        if ( !is_string( $key ) || $key === '' )
        {
            $this->log( 'callbacks not offered to hook ' . $hook->name . ': the token key does not resolve', 'warning' );
            return array();
        }
        if ( hash_equals( $key, $secret ) )
        {
            $this->log( 'token key equals the secret of hook ' . $hook->name );
            return array();
        }
        if ( trim( (string) ( $settings['baseUrl'] ?? '' ) ) === '' )
        {
            $this->log( 'callbacks not offered to hook ' . $hook->name . ': [Callback] BaseURL is empty', 'warning' );
            return array();
        }
        try
        {
            $loaded = $this->callbackSource !== null
                ? call_user_func( $this->callbackSource, (string) ( $snapshot['instance'] ?? '' ) )
                : $this->dbCallbackSource( (string) ( $snapshot['instance'] ?? '' ) );
        }
        catch ( Throwable $e )
        {
            $this->log( 'callbacks not offered to hook ' . $hook->name . ': the instance could not be read (' . get_class( $e ) . ')', 'warning' );
            return array();
        }
        if ( !is_array( $loaded ) || !( $loaded['instance'] ?? null ) instanceof expWorkflowInstance
            || !( $loaded['definition'] ?? null ) instanceof expWorkflowDefinition )
        {
            $this->log( 'callbacks not offered to hook ' . $hook->name . ': the instance or its definition could not be loaded', 'warning' );
            return array();
        }
        $instance = $loaded['instance'];
        if ( !$instance->isRunning() || $instance->stage !== (string) ( $snapshot['to'] ?? '' ) )
            return array();
        return expWorkflowCallbackOffer::forDelivery( $loaded['definition'], $instance, $hook, $key, (string) $settings['baseUrl'] );
    }

    protected function iniCallbackSettings(): array
    {
        $enabled = false;
        $baseUrl = '';
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'expworkflow.ini' );
            $enabled = $ini->hasVariable( 'Callback', 'Enabled' ) && $ini->variable( 'Callback', 'Enabled' ) === 'enabled';
            $baseUrl = $ini->hasVariable( 'Callback', 'BaseURL' ) ? (string) $ini->variable( 'Callback', 'BaseURL' ) : '';
        }
        return array( 'enabled' => $enabled, 'baseUrl' => $baseUrl, 'key' => $enabled ? expWorkflowCallbackToken::key() : null );
    }

    /** The instance and the definition version it is pinned to. @return array|null */
    protected function dbCallbackSource( string $uuid ): ?array
    {
        try
        {
            $instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
            if ( $instance === null )
                return null;
            $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
            return $rows ? array( 'instance' => $instance, 'definition' => expWorkflowDefinition::fromJson( $rows[0]['body'] ) ) : null;
        }
        catch ( Throwable $e )
        {
            return null;
        }
    }

    protected function log( string $message, string $level = 'error' ): void
    {
        if ( !class_exists( 'eZDebug', false ) )
            return;
        if ( $level === 'warning' )
            eZDebug::writeWarning( $message, 'expworkflow webhook' );
        else
            eZDebug::writeError( $message, 'expworkflow webhook' );
    }

    protected function record( expWorkflowDelivery $delivery )
    {
        if ( $this->store !== null )
            call_user_func( $this->store, $delivery );
        else
            $delivery->store();
    }

    protected function instanceId( $uuid )
    {
        if ( $this->instanceIdOf !== null )
            return (int) call_user_func( $this->instanceIdOf, $uuid );
        try
        {
            $instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
            return $instance === null ? 0 : (int) $instance->id;
        }
        catch ( Throwable $e )
        {
            return 0;
        }
    }

    public function describe( expQueueJob $job )
    {
        return 'Workflow webhook';
    }
}
