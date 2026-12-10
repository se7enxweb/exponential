<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Token of an inbound workflow callback: unpadded base64url of HMAC-SHA256 over
 * "expwf-callback/1|<uuid>|<transition>|<entered>|<expires at>". Nothing is stored; a stage left or re-entered
 * changes `entered` and ends the token. D:add-workflow-inbound-callbacks/2
 * Kernel-free except key(), which reads expworkflow.ini when the kernel is there.
 */
class expWorkflowCallbackToken
{
    const MIN_KEY_BYTES = 32;
    const SIGNING_PREFIX = 'expwf-callback/1|';
    const TOKEN_LENGTH = 43;

    /**
     * @param string $key at least 32 bytes
     * @return string the token, 43 characters
     * @throws InvalidArgumentException on a short key, or an empty uuid/transition or one containing "|"
     */
    public static function make(
        // An attribute on a line of its own is a comment to PHP 7.4, which the kernel still parses
        #[\SensitiveParameter]
        string $key, string $uuid, string $transition, int $entered, int $expiresAt ): string
    {
        // Messages never carry the key.
        if ( strlen( $key ) < self::MIN_KEY_BYTES )
            throw new InvalidArgumentException( 'callback token key is shorter than ' . self::MIN_KEY_BYTES . ' bytes' );
        if ( !self::validField( $uuid ) || !self::validField( $transition ) )
            throw new InvalidArgumentException( 'callback token fields must be non-empty and free of "|"' );
        $mac = hash_hmac( 'sha256', self::SIGNING_PREFIX . $uuid . '|' . $transition . '|' . $entered . '|' . $expiresAt, $key, true );
        return rtrim( strtr( base64_encode( $mac ), '+/', '-_' ), '=' );
    }

    /**
     * @param mixed $token as received; anything but a 43-character string does not match
     * Does not check expiry: the caller compares $expiresAt with the clock, and casts request values to int first.
     * @return bool never throws for a bad $token
     */
    public static function matches(
        #[\SensitiveParameter]
        string $key, string $uuid, string $transition, int $entered, int $expiresAt,
        #[\SensitiveParameter]
        $token ): bool
    {
        if ( !is_string( $token ) || strlen( $token ) !== self::TOKEN_LENGTH )
            return false;
        if ( strlen( $key ) < self::MIN_KEY_BYTES || !self::validField( $uuid ) || !self::validField( $transition ) )
            return false;
        return hash_equals( self::make( $key, $uuid, $transition, $entered, $expiresAt ), $token );
    }

    /**
     * Resolves `[Callback] TokenKeyRef` like a webhook secret; under 32 bytes counts as unresolved.
     * D:add-workflow-inbound-callbacks/3
     * @return string|null null means callbacks are unavailable
     */
    public static function keyFromRef( string $ref, expWorkflowWebhookSecret $secrets ): ?string
    {
        $ref = trim( $ref );
        if ( $ref === '' )
            return null;
        $key = $secrets->resolve( $ref );
        return ( $key !== null && strlen( $key ) >= self::MIN_KEY_BYTES ) ? $key : null;
    }

    /** `[Callback] TokenKeyRef` from expworkflow.ini; null means unavailable. */
    public static function key(): ?string
    {
        $ref = '';
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'expworkflow.ini' );
            if ( $ini->hasVariable( 'Callback', 'TokenKeyRef' ) )
                $ref = (string) $ini->variable( 'Callback', 'TokenKeyRef' );
        }
        return self::keyFromRef( $ref, expWorkflowWebhookSecret::fromIni() );
    }

    // Fields are joined with "|": one inside a field would let two inputs sign the same string. D:add-workflow-inbound-callbacks/2
    private static function validField( string $value ): bool
    {
        return $value !== '' && strpos( $value, '|' ) === false;
    }
}
