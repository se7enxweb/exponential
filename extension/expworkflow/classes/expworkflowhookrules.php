<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Pure checks on a webhook before it is saved: name, address, events, secret reference and payload template.
 * Kernel-free: the definition lookup, the secret resolver and the settings come in as arguments.
 * The address is judged by its text only; the resolved addresses are checked again before every send. D:add-workflow-webhooks-and-importers/4
 */
class expWorkflowHookRules
{
    const TARGET_HOOK = 'hook';

    /** @var string Pattern of a secret reference name (D3). */
    const SECRET_REF_PATTERN = '/^[A-Za-z0-9_.:-]{1,60}\z/';

    /** Sample values for checking a payload template (D7). */
    const SAMPLE_VALUES = array(
        'instance' => '5f0c1c2e-0000-4000-8000-000000000001', 'definition' => 'news_article', 'definition_version' => 1,
        'transition' => 'approve', 'from' => 'review', 'to' => 'published', 'fired_by' => 'user', 'user_id' => 14,
        'object_id' => 100, 'version' => 2, 'language' => 'ger-DE', 'time' => '2026-01-01T00:00:00+00:00',
        'note' => null, 'callbacks' => null, 'delivery' => '5f0c1c2e-0000-4000-8000-000000000002',
    );

    /** @var bool */
    protected $allowLoopbackHttp;

    /** @var callable|null fn( string $definition ): ?array with 'published' and 'draft', each null or array( 'stages' => ids, 'transitions' => ids ) */
    protected $definitionLookup;

    /** @var callable|null fn( string $ref ): ?string */
    protected $secretResolver;

    /** @var string|null `[Webhook] SecretEnvPrefix`; null skips the prefix check */
    protected $secretEnvPrefix;

    /** @var string[] references a hook may not sign with */
    protected $reservedRefs;

    /** @var expWorkflowSiteEvents|null null accepts no site event */
    protected $siteEvents;

    /**
     * @param bool          $allowLoopbackHttp `[Webhook] AllowLoopbackHttp=enabled`
     * @param callable|null $definitionLookup  Without it the events are checked for shape only.
     * @param callable|null $secretResolver    Without it the secret name is checked for its pattern only.
     * @param string|null   $secretEnvPrefix   `[Webhook] SecretEnvPrefix`; without it env: names are not checked.
     * @param string[]      $reservedRefs      References kept for other keys (`[MailApproval] LinkKeyRef`); empty entries are ignored.
     * @param expWorkflowSiteEvents|null $siteEvents Registry of site events a hook may subscribe to; without it none is accepted.
     */
    public function __construct( $allowLoopbackHttp = false, $definitionLookup = null, $secretResolver = null, ?string $secretEnvPrefix = null, array $reservedRefs = array(), ?expWorkflowSiteEvents $siteEvents = null )
    {
        $this->siteEvents = $siteEvents;
        $this->reservedRefs = array_values( array_filter( array_map( static function ( $ref ) { return trim( (string) $ref ); }, $reservedRefs ), 'strlen' ) );
        $this->allowLoopbackHttp = (bool) $allowLoopbackHttp;
        $this->definitionLookup = $definitionLookup;
        $this->secretResolver = $secretResolver;
        $this->secretEnvPrefix = $secretEnvPrefix;
    }

    /**
     * @param array $hook Keys: name, url, secret_ref, events (JSON string or list), payload_tpl.
     * @return array{errors: expWorkflowFinding[], warnings: expWorkflowFinding[]} Findings target the field name.
     */
    public function check( array $hook )
    {
        $errors = array();
        $warnings = array();

        $name = trim( (string) ( $hook['name'] ?? '' ) );
        if ( $name === '' || mb_strlen( $name ) > 100 )
            $errors[] = $this->finding( 'name', 'hook_name_invalid' );

        $key = $this->checkUrl( (string) ( $hook['url'] ?? '' ) );
        if ( $key !== null )
            $errors[] = $this->finding( 'url', $key );

        $ref = (string) ( $hook['secret_ref'] ?? '' );
        if ( !preg_match( self::SECRET_REF_PATTERN, $ref ) )
            $errors[] = $this->finding( 'secret_ref', 'hook_secret_ref_invalid' );
        // A hook signs a payload its author chooses; the link key signs nothing else. D:add-workflow-mail-approval-links/5
        elseif ( in_array( $ref, $this->reservedRefs, true ) )
            $errors[] = $this->finding( 'secret_ref', 'hook_secret_reserved' );
        // An error, not the unresolved warning: a warning still saves. D:fix-workflow-security-hardening/1
        elseif ( $this->secretEnvPrefix !== null && strpos( $ref, 'env:' ) === 0
            && !( new expWorkflowWebhookSecret( array(), $this->secretEnvPrefix ) )->envNameAllowed( substr( $ref, 4 ) ) )
            $errors[] = $this->finding( 'secret_ref', 'hook_secret_env_not_allowed', array( 'prefix' => $this->secretEnvPrefix ) );
        elseif ( $this->secretResolver !== null && call_user_func( $this->secretResolver, $ref ) === null )
            $warnings[] = $this->finding( 'secret_ref', 'hook_secret_unresolved', array( 'ref' => $ref ) );

        $hasSiteEvent = $this->checkEvents( $hook['events'] ?? array(), $errors, $warnings );

        $template = (string) ( $hook['payload_tpl'] ?? '' );
        // A site event has no instance, so the placeholders would be empty. D:add-newsletter-subscriber-webhooks/6
        if ( $template !== '' && $hasSiteEvent )
            $errors[] = $this->finding( 'payload_tpl', 'hook_tpl_site_event' );
        elseif ( $template !== '' && !$this->templateIsValid( $template ) )
            $errors[] = $this->finding( 'payload_tpl', 'hook_template_invalid' );

        return array( 'errors' => $errors, 'warnings' => $warnings );
    }

    /**
     * @return string|null message key of the first problem, null when the address is acceptable
     */
    public function checkUrl( $url )
    {
        $url = trim( (string) $url );
        $parts = preg_match( '/[\x00-\x20\x7f]/', $url ) ? false : parse_url( $url );
        if ( $parts === false || empty( $parts['scheme'] ) || !isset( $parts['host'] ) || $parts['host'] === '' )
            return 'hook_url_no_host';
        if ( isset( $parts['user'] ) || isset( $parts['pass'] ) )
            return 'hook_url_credentials';
        $scheme = strtolower( $parts['scheme'] );
        if ( $scheme === 'https' )
            return null;
        if ( $scheme !== 'http' )
            return 'hook_url_scheme';
        return ( $this->allowLoopbackHttp && self::isLoopbackHost( $parts['host'] ) ) ? null : 'hook_url_http';
    }

    /** @return bool the host text names the local machine: localhost, 127.0.0.0/8 or ::1 */
    public static function isLoopbackHost( $host )
    {
        $host = strtolower( trim( (string) $host, '[]' ) );
        if ( $host === 'localhost' || $host === '::1' )
            return true;
        return filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) !== false && strpos( $host, '127.' ) === 0;
    }

    /** @return bool the template with sample values encoded in place of its placeholders is valid JSON */
    public function templateIsValid( $template )
    {
        $replace = array();
        foreach ( self::SAMPLE_VALUES as $key => $value )
            $replace['{{' . $key . '}}'] = json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        $json = strtr( (string) $template, $replace );
        if ( preg_match( '/\{\{\s*\w*\s*\}\}/', $json ) )
            return false; // unknown placeholder
        json_decode( $json );
        return json_last_error() === JSON_ERROR_NONE;
    }

    /** @return bool the list holds at least one site event entry */
    protected function checkEvents( $events, array &$errors, array &$warnings )
    {
        if ( is_string( $events ) )
            $events = json_decode( $events, true );
        if ( !is_array( $events ) || $events === array() )
        {
            $errors[] = $this->finding( 'events', 'hook_events_invalid' );
            return false;
        }
        $hasSiteEvent = false;
        foreach ( $events as $event )
        {
            // Site event entry: {event, scope?} and nothing else. D:add-newsletter-subscriber-webhooks/3
            if ( is_array( $event ) && array_key_exists( 'event', $event ) )
            {
                $hasSiteEvent = true;
                $this->checkSiteEvent( $event, $errors );
                continue;
            }
            $definition = is_array( $event ) ? ( $event['definition'] ?? null ) : null;
            $transition = is_array( $event ) && array_key_exists( 'transition', $event ) ? $event['transition'] : null;
            $stage = is_array( $event ) && array_key_exists( 'stage', $event ) ? $event['stage'] : null;
            if ( !is_string( $definition ) || $definition === ''
                || ( $transition !== null && !is_string( $transition ) ) || ( $stage !== null && !is_string( $stage ) )
                || ( $transition !== null && $stage !== null ) || ( $definition === '*' && ( $transition !== null || $stage !== null ) ) )
            {
                $errors[] = $this->finding( 'events', 'hook_events_invalid' );
                continue;
            }
            if ( $definition === '*' || $this->definitionLookup === null )
                continue;
            $known = call_user_func( $this->definitionLookup, $definition );
            if ( !is_array( $known ) || ( empty( $known['published'] ) && empty( $known['draft'] ) ) )
            {
                $errors[] = $this->finding( 'events', 'hook_event_unknown_definition', array( 'definition' => $definition ) );
                continue;
            }
            $id = $transition ?? $stage;
            if ( $id === null )
                continue;
            $list = $transition !== null ? 'transitions' : 'stages';
            $params = array( 'definition' => $definition, 'id' => $id );
            if ( in_array( $id, (array) ( $known['published'][$list] ?? array() ), true ) )
                continue;
            if ( in_array( $id, (array) ( $known['draft'][$list] ?? array() ), true ) )
                $warnings[] = $this->finding( 'events', 'hook_event_only_in_draft', $params );
            else
                $errors[] = $this->finding( 'events', 'hook_event_unknown_id', $params );
        }
        return $hasSiteEvent;
    }

    protected function checkSiteEvent( array $entry, array &$errors )
    {
        if ( array_diff( array_keys( $entry ), array( 'event', 'scope' ) ) !== array() )
        {
            $errors[] = $this->finding( 'events', 'hook_events_invalid' );
            return;
        }
        $name = $entry['event'];
        if ( !is_string( $name ) || $this->siteEvents === null || !$this->siteEvents->isRegistered( $name ) )
        {
            $errors[] = $this->finding( 'events', 'hook_event_unknown_event', array( 'event' => is_string( $name ) ? $name : '' ) );
            return;
        }
        if ( array_key_exists( 'scope', $entry )
            && ( !is_string( $entry['scope'] ) || $entry['scope'] === '' || mb_strlen( $entry['scope'] ) > 100 ) )
            $errors[] = $this->finding( 'events', 'hook_event_scope_invalid' );
    }

    protected function finding( $field, $key, array $params = array() )
    {
        return new expWorkflowFinding( self::TARGET_HOOK, $field, $key, $params );
    }
}
