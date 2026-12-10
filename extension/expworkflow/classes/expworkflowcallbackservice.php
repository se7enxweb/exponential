<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Decides an inbound workflow callback (kernel-free; the kernel comes in through expWorkflowCallbackPorts).
 * The order of the checks and their answers lives only here; the view wires the ports and sends what handle()
 * returns. D:add-workflow-inbound-callbacks/6
 */
class expWorkflowCallbackService
{
    /** The fixed list of reason codes of the log. D:add-workflow-inbound-callbacks/9 */
    const REASONS = array( 'disabled', 'rate_address', 'rate_instance', 'method', 'body', 'instance', 'signature', 'skew', 'token', 'expired', 'stage_left', 'used' );

    const MAX_NOTE = 1000;
    const UUID_PATTERN = '/^[A-Za-z0-9-]{1,36}\z/';
    const REQUEST_ID_PATTERN = '/^[A-Za-z0-9-]{1,36}\z/';

    // One byte string per answer: a refusal must not differ in any byte. D:add-workflow-inbound-callbacks/6
    const NOT_FOUND = '{"error":"not_found"}';
    const TOO_MANY = '{"error":"too_many"}';
    const INVALID = '{"error":"invalid_request"}';
    const NOT_VALID = '{"error":"not_valid"}';

    /** @var expWorkflowCallbackPorts */
    protected $ports;

    public function __construct( expWorkflowCallbackPorts $ports )
    {
        $this->ports = $ports;
    }

    /**
     * @param array $headers header name => value, any case
     * @return array `status` (HTTP), `body` (JSON text), `reason` ('' when fired; else one of REASONS)
     */
    public function handle( $method, $address, array $headers, $body, $instanceUuid, $now )
    {
        $address = (string) $address;
        $uuid = is_string( $instanceUuid ) && preg_match( self::UUID_PATTERN, $instanceUuid ) ? $instanceUuid : '';
        $now = (int) $now;

        // 1. Off or no key: as if the view did not exist.
        $key = $this->ports->enabled() ? $this->ports->tokenKey() : null;
        if ( !is_string( $key ) || strlen( $key ) < expWorkflowCallbackToken::MIN_KEY_BYTES )
            return $this->refuse( 404, self::NOT_FOUND, 'disabled', $address, $uuid, false );
        // 2 and 3: before any signature or token is looked at.
        if ( !$this->ports->allowAddress( $address ) )
            return $this->refuse( 429, self::TOO_MANY, 'rate_address', $address, $uuid, false );
        if ( $uuid !== '' && $this->ports->instanceFailuresExceeded( $uuid ) )
            return $this->refuse( 429, self::TOO_MANY, 'rate_instance', $address, $uuid, false );

        $normal = array();
        foreach ( $headers as $name => $value )
            $normal[strtolower( (string) $name )] = is_array( $value ) ? (string) reset( $value ) : (string) $value;
        $body = (string) $body;

        $checked = $this->verifyRequest( $method, $normal, $body, $uuid, $now, $key );
        if ( isset( $checked['reason'] ) )
            return $this->refuse( 401, self::INVALID, $checked['reason'], $address, $uuid, true );

        // 5. Token, expiry and the stage entry, against the instance as it is now.
        $instance = $checked['instance'];
        $data = $checked['data'];
        $transition = $checked['transition'];
        $expiresAt = $this->intOrNull( $data['expires_at'] ?? null );
        if ( ( $transition['from'] ?? null ) !== $instance->stage )
            return $this->refuse( 409, self::NOT_VALID, 'stage_left', $address, $uuid, true );
        if ( $expiresAt === null || !is_string( $data['token'] ?? null )
            || !expWorkflowCallbackToken::matches( $key, (string) $instance->uuid, (string) $transition['id'], (int) $instance->entered, $expiresAt, $data['token'] ) )
            return $this->refuse( 409, self::NOT_VALID, 'token', $address, $uuid, true );
        if ( $expiresAt <= $now )
            return $this->refuse( 409, self::NOT_VALID, 'expired', $address, $uuid, true );

        // 6. Fire; the engine claims the row once per transition and stage entry. D:add-workflow-inbound-callbacks/7
        $requestId = (string) ( $normal['x-expworkflow-request-id'] ?? '' );
        if ( !preg_match( self::REQUEST_ID_PATTERN, $requestId ) )
            $requestId = self::uuid4();
        $result = $this->ports->fire( $instance, $checked['definition'], (string) $transition['id'], array(
            'callbackEntered' => (int) $instance->entered, 'requestId' => $requestId,
            'comment' => self::cleanNote( $data['note'] ?? '' ), 'hook' => $checked['hook'], 'now' => $now ) );
        if ( !$result->ok )
            return $this->refuse( 409, self::NOT_VALID, self::engineReason( $result->reason ), $address, $uuid, true );

        return array( 'status' => 200, 'reason' => '', 'body' => json_encode( array(
            'result' => 'fired', 'instance' => (string) $instance->uuid, 'stage' => (string) $result->instance->stage ) ) );
    }

    /**
     * The note as the history keeps it: at most MAX_NOTE characters; control characters except newline, C1 controls
     * and direction marks/overrides (they reorder or hide text where the note is shown) removed.
     */
    public static function cleanNote( $note )
    {
        if ( !is_string( $note ) )
            return '';
        $note = (string) preg_replace( '/[\x00-\x09\x0B-\x1F\x7F]/', '', $note );
        $clean = preg_replace( '/[\x{0080}-\x{009F}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $note );
        // Not UTF-8: only the byte rules above apply.
        $note = is_string( $clean ) ? $clean : $note;
        return function_exists( 'mb_substr' ) ? mb_substr( $note, 0, self::MAX_NOTE, 'UTF-8' ) : substr( $note, 0, self::MAX_NOTE );
    }

    /**
     * Step 4 of D6: every failure ends in one answer, and the signature is always computed (with a dummy secret when
     * the real one is not known), so timing does not tell an unknown instance from a wrong signature.
     * @return array `reason` of the first failure, or `instance`, `definition`, `transition`, `hook` (name), `data`
     */
    protected function verifyRequest( $method, array $headers, $body, $uuid, $now, $key )
    {
        $reason = '';
        if ( strtoupper( (string) $method ) !== 'POST' )
            $reason = 'method';
        $data = null;
        if ( strlen( $body ) > (int) $this->ports->maxBodyBytes() )
            $reason = $reason ?: 'body';
        else
        {
            $data = json_decode( $body, true );
            if ( !is_array( $data ) || ( $data !== array() && array_is_list( $data ) ) )
            {
                $data = null;
                $reason = $reason ?: 'body';
            }
        }
        $data = is_array( $data ) ? $data : array();

        $instance = $definition = $transition = $hook = null;
        if ( $uuid === '' )
            $reason = $reason ?: 'instance';
        else
        {
            $instance = $this->ports->instance( $uuid );
            $definition = $instance ? $this->ports->definition( $instance ) : null;
            if ( $instance === null || $definition === null || !$instance->isRunning() )
                $reason = $reason ?: 'instance';
        }
        $secret = null;
        if ( $definition !== null )
        {
            $transition = is_string( $data['transition'] ?? null ) ? $this->callbackTransition( $definition, $data['transition'] ) : null;
            $hook = $transition !== null ? $this->ports->hook( (string) $transition['hook'] ) : null;
            if ( $hook !== null && $hook->enabled )
                $secret = $this->ports->secret( $hook->secretRef );
            // A hook secret equal to the token key would let the receiver mint tokens. D:add-workflow-inbound-callbacks/3
            if ( $transition === null || $hook === null || !$hook->enabled || !is_string( $secret ) || $secret === ''
                || hash_equals( $key, $secret ) )
            {
                $secret = null;
                $reason = $reason ?: 'instance';
            }
        }

        $timestamp = (string) ( $headers['x-expworkflow-timestamp'] ?? '' );
        $skewed = !preg_match( '/^[0-9]{1,12}\z/', $timestamp ) || abs( $now - (int) $timestamp ) > (int) $this->ports->clockSkew();
        if ( $skewed )
            $reason = $reason ?: 'skew';

        // Dummy secret when unknown: same work either way. D:add-workflow-inbound-callbacks/6
        $expected = 'sha256=' . hash_hmac( 'sha256', $timestamp . '.' . $body, $secret ?? str_repeat( "\0", 32 ) );
        $given = (string) ( $headers['x-expworkflow-signature'] ?? '' );
        $matches = hash_equals( $expected, $given );
        if ( !$matches || $secret === null )
            $reason = $reason ?: 'signature';

        if ( $reason !== '' )
            return array( 'reason' => $reason );
        return array( 'instance' => $instance, 'definition' => $definition, 'transition' => $transition, 'hook' => $hook->name, 'data' => $data );
    }

    /** @return array|null a callback transition of the definition with this id and a hook name */
    protected function callbackTransition( expWorkflowDefinition $definition, $transitionId )
    {
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['id'] ?? null ) === $transitionId && ( $t['by'] ?? null ) === 'callback' && is_string( $t['hook'] ?? null ) && $t['hook'] !== '' )
                return $t;
        }
        return null;
    }

    protected function intOrNull( $value )
    {
        if ( is_int( $value ) )
            return $value;
        return is_string( $value ) && preg_match( '/^[0-9]{1,12}\z/', $value ) ? (int) $value : null;
    }

    /** An engine refusal mapped onto the fixed list. */
    protected static function engineReason( $reason )
    {
        switch ( $reason )
        {
            case 'stale':
                return 'used';
            case 'not_running':
            case 'unknown_transition':
                return 'instance';
        }
        return 'stage_left';
    }

    /** A request id of our own: a uuid v4, 36 characters. */
    protected static function uuid4()
    {
        $b = random_bytes( 16 );
        $b[6] = chr( ( ord( $b[6] ) & 0x0f ) | 0x40 );
        $b[8] = chr( ( ord( $b[8] ) & 0x3f ) | 0x80 );
        return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $b ), 4 ) );
    }

    /** Counts a failure for a well-formed instance from step 4 on, writes the log line, returns the answer. */
    protected function refuse( $status, $body, $reason, $address, $uuid, $count )
    {
        try
        {
            // The counter files (and the prune drawn with them) must not turn a refusal into a 500.
            if ( $count && $uuid !== '' )
                $this->ports->recordInstanceFailure( $uuid );
        }
        catch ( Throwable $e )
        {
        }
        try
        {
            // Status, reason, address and uuid only: never token, signature, body or note. D:add-workflow-inbound-callbacks/9
            $this->ports->log( $status, $reason, $address, $uuid );
        }
        catch ( Throwable $e )
        {
            // A broken log must not change the answer.
        }
        return array( 'status' => $status, 'body' => $body, 'reason' => $reason );
    }
}
