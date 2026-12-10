<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Signed link token of an approval mail: base64url( json claims ) . '.' . base64url( HMAC-SHA256 ).
 * Claims: i instance uuid, e stage entry time, u user id, t transition id, x expiry time.
 * Kernel-free except key() and lifetimeHours(), which read expworkflow.ini when the kernel is there.
 * parse() checks shape and signature only; expiry is the service's check. D:add-workflow-mail-approval-links/5
 */
class expWorkflowMailLinkToken
{
    const MAX_LENGTH = 512;
    const MIN_KEY_BYTES = 32;
    const SIGNING_PREFIX = 'expwf-mail/1|';
    const DEFAULT_LIFETIME = 72;
    const MAX_LIFETIME = 720;

    /**
     * @param string $key at least 32 bytes
     * @param array $claims exactly i, e, u, t, x
     * @return string the token
     * @throws InvalidArgumentException on a short key, claims of the wrong shape or a token over 512 characters
     */
    public static function make( string $key, array $claims ): string
    {
        // Messages never carry the key or the token.
        if ( strlen( $key ) < self::MIN_KEY_BYTES )
            throw new InvalidArgumentException( 'mail link key is shorter than ' . self::MIN_KEY_BYTES . ' bytes' );
        if ( !self::validClaims( $claims ) )
            throw new InvalidArgumentException( 'mail link claims are not of the expected shape' );
        $claimsPart = self::encode( json_encode( $claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR ) );
        $token = $claimsPart . '.' . self::encode( self::signature( $key, $claimsPart ) );
        if ( strlen( $token ) > self::MAX_LENGTH )
            throw new InvalidArgumentException( 'mail link token would exceed ' . self::MAX_LENGTH . ' characters' );
        return $token;
    }

    /**
     * @return array|null the claims, or null for anything malformed, too long or wrongly signed (expiry not checked)
     */
    public static function parse( string $key, string $token ): ?array
    {
        if ( strlen( $key ) < self::MIN_KEY_BYTES || $token === '' || strlen( $token ) > self::MAX_LENGTH )
            return null;
        $parts = explode( '.', $token );
        if ( count( $parts ) !== 2 )
            return null;
        list( $claimsPart, $signaturePart ) = $parts;
        $json = self::decode( $claimsPart );
        $signature = self::decode( $signaturePart );
        if ( $json === null || $signature === null )
            return null;
        // Signature before json_decode: unsigned input never reaches the parser. D:add-workflow-mail-approval-links/5
        if ( !hash_equals( self::signature( $key, $claimsPart ), $signature ) )
            return null;
        $claims = json_decode( $json, true, 4 );
        if ( !is_array( $claims ) || !self::validClaims( $claims ) )
            return null;
        return $claims;
    }

    /**
     * The link key unless it is missing, shorter than 32 bytes or the callback key (one key per purpose).
     */
    public static function keyFromSecrets( ?string $linkKey, ?string $callbackKey ): ?string
    {
        if ( $linkKey === null || strlen( $linkKey ) < self::MIN_KEY_BYTES )
            return null;
        if ( $callbackKey !== null && $callbackKey !== '' && hash_equals( $callbackKey, $linkKey ) )
            return null;
        return $linkKey;
    }

    /** Resolves both references like webhook secrets; an empty reference resolves to nothing. */
    public static function keyWith( expWorkflowWebhookSecret $secrets, string $linkKeyRef, string $callbackKeyRef ): ?string
    {
        $linkKey = $linkKeyRef === '' ? null : $secrets->resolve( $linkKeyRef );
        $callbackKey = $callbackKeyRef === '' ? null : $secrets->resolve( $callbackKeyRef );
        return self::keyFromSecrets( $linkKey, $callbackKey );
    }

    /** `[MailApproval] LinkKeyRef`, refused when it equals `[Callback] TokenKeyRef`; null means unavailable. */
    public static function key(): ?string
    {
        $linkRef = '';
        $callbackRef = '';
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'expworkflow.ini' );
            if ( $ini->hasVariable( 'MailApproval', 'LinkKeyRef' ) )
                $linkRef = trim( (string) $ini->variable( 'MailApproval', 'LinkKeyRef' ) );
            if ( $ini->hasVariable( 'Callback', 'TokenKeyRef' ) )
                $callbackRef = trim( (string) $ini->variable( 'Callback', 'TokenKeyRef' ) );
        }
        return self::keyWith( expWorkflowWebhookSecret::fromIni(), $linkRef, $callbackRef );
    }

    /** Hours a link stays valid: default 72, clamped to 1..720. */
    public static function clampLifetime( $value ): int
    {
        if ( is_int( $value ) )
            $hours = $value;
        elseif ( is_string( $value ) && preg_match( '/^\s*-?\d+\s*\z/', $value ) )
            $hours = (int) $value;
        else
            return self::DEFAULT_LIFETIME;
        return max( 1, min( self::MAX_LIFETIME, $hours ) );
    }

    /** `[MailApproval] LinkLifetime` in hours. */
    public static function lifetimeHours(): int
    {
        $value = null;
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'expworkflow.ini' );
            if ( $ini->hasVariable( 'MailApproval', 'LinkLifetime' ) )
                $value = $ini->variable( 'MailApproval', 'LinkLifetime' );
        }
        return self::clampLifetime( $value );
    }

    private static function validClaims( array $claims ): bool
    {
        $keys = array_keys( $claims );
        sort( $keys );
        if ( $keys !== array( 'e', 'i', 't', 'u', 'x' ) )
            return false;
        return is_string( $claims['i'] ) && $claims['i'] !== ''
            && is_int( $claims['e'] ) && $claims['e'] >= 0
            && is_int( $claims['u'] ) && $claims['u'] > 0
            && is_string( $claims['t'] ) && $claims['t'] !== ''
            && is_int( $claims['x'] ) && $claims['x'] >= 0;
    }

    private static function signature( string $key, string $claimsPart ): string
    {
        return hash_hmac( 'sha256', self::SIGNING_PREFIX . $claimsPart, $key, true );
    }

    private static function encode( string $data ): string
    {
        return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
    }

    /** Strict base64url without padding; null for any other character or an impossible length. */
    private static function decode( string $data ): ?string
    {
        if ( $data === '' || !preg_match( '/^[A-Za-z0-9_-]+\z/', $data ) || strlen( $data ) % 4 === 1 )
            return null;
        $decoded = base64_decode( strtr( $data, '-_', '+/' ), true );
        // Non-canonical trailing bits would give a second spelling of the same token. D:add-workflow-mail-approval-links/5
        if ( $decoded === false || self::encode( $decoded ) !== $data )
            return null;
        return $decoded;
    }
}
