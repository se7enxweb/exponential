<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The test button: one synchronous send of a sample payload with the handler's signature, headers, secret
 * resolution and address rules, and one delivery row (instance 0, no job). Kernel-free: sender, secrets, store and
 * clock are injectable. D:add-workflow-webhooks-and-importers/8
 */
class expWorkflowHookTester
{
    private $sender;
    private $secrets;
    private $store;
    private $clock;
    private $siteEvents;

    /**
     * @param callable|null $store fn( expWorkflowDelivery ); @param callable|null $clock fn(): int
     * @param expWorkflowSiteEvents|null $siteEvents registry for the sample of a site event hook; null reads the INI
     */
    public function __construct( ?expWorkflowHttpSender $sender = null, ?expWorkflowWebhookSecret $secrets = null,
                                 ?callable $store = null, ?callable $clock = null, ?expWorkflowSiteEvents $siteEvents = null )
    {
        $this->siteEvents = $siteEvents;
        $this->sender = $sender;
        $this->secrets = $secrets;
        $this->store = $store;
        $this->clock = $clock;
    }

    /** @return array array( status_code, excerpt ); status 0 on a refusal, a transport error or a missing secret */
    public function test( expWorkflowHook $hook ): array
    {
        $secrets = $this->secrets ?? expWorkflowWebhookSecret::fromIni();
        $secret = $secrets->resolve( $hook->secretRef );
        if ( $secret === null ) // No request without a secret. D:add-workflow-webhooks-and-importers/8
            return array( 'status_code' => 0, 'excerpt' => "secret reference '{$hook->secretRef}' does not resolve, nothing was sent" );

        // A hook of site events only sends the sample of its first event; a body template does not apply. D:add-newsletter-subscriber-webhooks/5
        $siteEvent = $this->firstSiteEvent( $hook );
        if ( $siteEvent !== '' )
        {
            $registry = $this->siteEvents ?? expWorkflowSiteEvents::fromIni();
            $sample = $registry->registered()[$siteEvent]['sample'] ?? array();
            $snapshot = array_merge( is_array( $sample ) ? $sample : array(), array( 'event' => $siteEvent, 'test' => true, 'version' => 1 ) );
            $body = expWorkflowWebhookPayload::body( $snapshot, '' );
            $headers = expWorkflowWebhookPayload::headers( $body, $secret, '', $siteEvent );
        }
        else
        {
            $snapshot = array_merge( expWorkflowHookRules::SAMPLE_VALUES, array( 'instance' => 'test', 'fired_by' => 'test' ) );
            unset( $snapshot['delivery'] );
            $body = $hook->payloadTpl !== ''
                ? expWorkflowWebhookPayload::render( $hook->payloadTpl, $snapshot, '' )
                : expWorkflowWebhookPayload::body( $snapshot, '' );
            $headers = expWorkflowWebhookPayload::headers( $body, $secret, '',
                (string) $snapshot['definition'] . '/' . (string) $snapshot['transition'] );
        }

        $sender = $this->sender ?? expWorkflowHttpSender::fromIni();
        $answer = $sender->send( $hook->url, $body, $headers );
        $status = (int) $answer['status_code'];
        $excerpt = $status === 0 ? $answer['error'] : $answer['excerpt'];
        $excerpt = substr( $secrets->mask( (string) $excerpt, $secret ), 0, expWorkflowHttpSender::EXCERPT_BYTES );

        $delivery = new expWorkflowDelivery( array(
            'hook_id' => $hook->id, 'instance_id' => 0, 'job_uuid' => '', 'status_code' => $status, 'attempt' => 1,
            'response_excerpt' => $excerpt, 'event' => $siteEvent,
            'created' => $this->clock !== null ? (int) call_user_func( $this->clock ) : time(),
        ) );
        if ( $this->store !== null )
            call_user_func( $this->store, $delivery );
        else
            $delivery->store();

        return array( 'status_code' => $status, 'excerpt' => $excerpt );
    }

    /** @return string the first event name when every entry of the hook is a site event, else '' */
    private function firstSiteEvent( expWorkflowHook $hook ): string
    {
        $first = '';
        foreach ( $hook->events() as $entry )
        {
            if ( !isset( $entry['event'] ) || !is_string( $entry['event'] ) )
                return '';
            if ( $first === '' )
                $first = $entry['event'];
        }
        return $first;
    }
}
