<?php
/**
 * File containing the expOAuthJwt class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * JSON Web Tokens (RFC 7519) signed with JSON Web Signature (RFC 7515, compact form), as OpenID Connect needs them for
 * the ID token: RS256 (RSA PKCS#1 v1.5 with SHA-256) and ES256 (ECDSA P-256 with SHA-256), both through openssl. Also
 * the public half of a key as a JSON Web Key (RFC 7517) for the JWKS document, and verification of a token against a
 * key set (the id_token_hint of the end-session end point, and the tests).
 *
 * "none" and the HMAC algorithms are never accepted: a token is verified only with the public key of its kid and of
 * the algorithm that key was made for, so a token cannot choose a weaker algorithm (RFC 8725, section 3.1).
 *
 * No database: tested in tests/tests/kernel/private/oauth/expOAuthOpenIDConnectTest.php.
 *
 * @since 6.0.15
 */
class expOAuthJwt
{
    const RS256 = 'RS256';
    const ES256 = 'ES256';

    /**
     * The algorithms a key can be made for.
     *
     * @return string[]
     */
    public static function algorithms()
    {
        return array( self::RS256, self::ES256 );
    }

    /**
     * base64url without padding (RFC 7515, section 2).
     *
     * @param string $data
     * @return string
     */
    public static function base64UrlEncode( $data )
    {
        return rtrim( strtr( base64_encode( (string)$data ), '+/', '-_' ), '=' );
    }

    /**
     * @param string $data
     * @return string|false false when it is no base64url text
     */
    public static function base64UrlDecode( $data )
    {
        $data = (string)$data;
        if ( !preg_match( '/^[A-Za-z0-9_-]*$/', $data ) )
            return false;
        $padding = strlen( $data ) % 4;
        if ( $padding === 1 )
            return false;
        if ( $padding )
            $data .= str_repeat( '=', 4 - $padding );
        return base64_decode( strtr( $data, '-_', '+/' ), true );
    }

    /**
     * A signed token.
     *
     * @param array $claims the payload
     * @param string $privateKeyPem the PEM of the private key
     * @param string $alg RS256 or ES256, the algorithm the key was made for
     * @param string $kid the key's id, named in the header
     * @return string header.payload.signature
     * @throws RuntimeException when openssl cannot sign
     */
    public static function encode( array $claims, $privateKeyPem, $alg, $kid )
    {
        if ( !in_array( $alg, self::algorithms(), true ) )
            throw new RuntimeException( "JWT: unsupported algorithm $alg" );
        $header = array( 'alg' => $alg, 'typ' => 'JWT', 'kid' => (string)$kid );
        $input = self::base64UrlEncode( self::json( $header ) ) . '.' . self::base64UrlEncode( self::json( $claims ) );
        $key = openssl_pkey_get_private( (string)$privateKeyPem );
        if ( $key === false )
            throw new RuntimeException( 'JWT: the signing key cannot be read' );
        $signature = '';
        if ( !openssl_sign( $input, $signature, $key, OPENSSL_ALGO_SHA256 ) )
            throw new RuntimeException( 'JWT: openssl could not sign' );
        if ( $alg === self::ES256 )
            $signature = self::derToRaw( $signature, 32 );
        return $input . '.' . self::base64UrlEncode( $signature );
    }

    /**
     * The header and claims of a token whose signature one of $jwks verifies; null when none does, when the token is
     * malformed, or when its algorithm is not the one of the key with its kid. Expiry and the other claims are not
     * checked here (the caller decides: an id_token_hint may have expired).
     *
     * @param string $token
     * @param array $jwks a JWK set: array( 'keys' => array( jwk, ... ) ), as self::publicJwk() makes them
     * @return array|null array( 'header' => array, 'claims' => array )
     */
    public static function decodeVerified( $token, array $jwks )
    {
        if ( !is_string( $token ) || strlen( $token ) > 16384 )
            return null;
        $parts = explode( '.', $token );
        if ( count( $parts ) !== 3 )
            return null;
        $header = json_decode( (string)self::base64UrlDecode( $parts[0] ), true );
        $claims = json_decode( (string)self::base64UrlDecode( $parts[1] ), true );
        $signature = self::base64UrlDecode( $parts[2] );
        if ( !is_array( $header ) || !is_array( $claims ) || $signature === false || $signature === ''
             || !isset( $header['alg'] ) || !is_string( $header['alg'] ) || !in_array( $header['alg'], self::algorithms(), true ) )
            return null;
        $kid = isset( $header['kid'] ) && is_string( $header['kid'] ) ? $header['kid'] : null;
        $keys = isset( $jwks['keys'] ) && is_array( $jwks['keys'] ) ? $jwks['keys'] : array();
        foreach ( $keys as $jwk )
        {
            if ( !is_array( $jwk ) || !isset( $jwk['alg'] ) || $jwk['alg'] !== $header['alg'] )
                continue;
            if ( $kid !== null && ( !isset( $jwk['kid'] ) || !hash_equals( (string)$jwk['kid'], $kid ) ) )
                continue;
            $pem = self::jwkToPem( $jwk );
            if ( $pem === null )
                continue;
            $raw = $signature;
            if ( $header['alg'] === self::ES256 )
            {
                if ( strlen( $raw ) !== 64 )
                    continue;
                $raw = self::rawToDer( $raw );
            }
            if ( openssl_verify( $parts[0] . '.' . $parts[1], $raw, $pem, OPENSSL_ALGO_SHA256 ) === 1 )
                return array( 'header' => $header, 'claims' => $claims );
        }
        return null;
    }

    /**
     * A new private key for $alg, as PEM.
     *
     * @param string $alg RS256 (RSA 2048 bits) or ES256 (P-256)
     * @return string
     * @throws RuntimeException
     */
    public static function generatePrivateKey( $alg )
    {
        if ( $alg === self::ES256 )
            $options = array( 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' );
        elseif ( $alg === self::RS256 )
            $options = array( 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048 );
        else
            throw new RuntimeException( "JWT: unsupported algorithm $alg" );
        $key = openssl_pkey_new( $options );
        $pem = '';
        if ( $key === false || !openssl_pkey_export( $key, $pem ) )
            throw new RuntimeException( 'JWT: openssl could not make a key (' . (string)openssl_error_string() . ')' );
        return $pem;
    }

    /**
     * The public JSON Web Key of a private key.
     *
     * @param string $privateKeyPem
     * @param string $alg
     * @param string $kid
     * @return array|null null when the key cannot be read or is not of $alg's type
     */
    public static function publicJwk( $privateKeyPem, $alg, $kid )
    {
        $key = openssl_pkey_get_private( (string)$privateKeyPem );
        if ( $key === false )
            return null;
        $details = openssl_pkey_get_details( $key );
        if ( $alg === self::RS256 && isset( $details['rsa']['n'], $details['rsa']['e'] ) )
            return array( 'kty' => 'RSA', 'use' => 'sig', 'alg' => $alg, 'kid' => (string)$kid,
                          'n' => self::base64UrlEncode( $details['rsa']['n'] ),
                          'e' => self::base64UrlEncode( $details['rsa']['e'] ) );
        if ( $alg === self::ES256 && isset( $details['ec']['x'], $details['ec']['y'] ) )
            return array( 'kty' => 'EC', 'use' => 'sig', 'alg' => $alg, 'kid' => (string)$kid, 'crv' => 'P-256',
                          'x' => self::base64UrlEncode( str_pad( $details['ec']['x'], 32, "\0", STR_PAD_LEFT ) ),
                          'y' => self::base64UrlEncode( str_pad( $details['ec']['y'], 32, "\0", STR_PAD_LEFT ) ) );
        return null;
    }

    /**
     * The key id of a public JWK: its RFC 7638 thumbprint (SHA-256, base64url), so the same key always has the same id.
     *
     * @param array $jwk
     * @return string
     */
    public static function thumbprint( array $jwk )
    {
        if ( isset( $jwk['kty'] ) && $jwk['kty'] === 'EC' )
            $members = array( 'crv' => $jwk['crv'], 'kty' => 'EC', 'x' => $jwk['x'], 'y' => $jwk['y'] );
        else
            $members = array( 'e' => $jwk['e'], 'kty' => 'RSA', 'n' => $jwk['n'] );
        return self::base64UrlEncode( hash( 'sha256', self::json( $members ), true ) );
    }

    /**
     * The PEM of the public key a JWK describes.
     *
     * @param array $jwk
     * @return string|null
     */
    public static function jwkToPem( array $jwk )
    {
        if ( isset( $jwk['kty'], $jwk['n'], $jwk['e'] ) && $jwk['kty'] === 'RSA' )
        {
            $n = self::base64UrlDecode( $jwk['n'] );
            $e = self::base64UrlDecode( $jwk['e'] );
            if ( $n === false || $e === false || $n === '' || $e === '' )
                return null;
            $rsaPublicKey = self::derSequence( self::derInteger( $n ) . self::derInteger( $e ) );
            // AlgorithmIdentifier rsaEncryption (1.2.840.113549.1.1.1), NULL parameters
            $algorithm = self::derSequence( "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00" );
            $der = self::derSequence( $algorithm . "\x03" . self::derLength( strlen( $rsaPublicKey ) + 1 ) . "\x00" . $rsaPublicKey );
        }
        elseif ( isset( $jwk['kty'], $jwk['crv'], $jwk['x'], $jwk['y'] ) && $jwk['kty'] === 'EC' && $jwk['crv'] === 'P-256' )
        {
            $x = self::base64UrlDecode( $jwk['x'] );
            $y = self::base64UrlDecode( $jwk['y'] );
            if ( $x === false || $y === false || strlen( $x ) !== 32 || strlen( $y ) !== 32 )
                return null;
            // AlgorithmIdentifier id-ecPublicKey (1.2.840.10045.2.1) with the curve prime256v1 (1.2.840.10045.3.1.7)
            $algorithm = self::derSequence( "\x06\x07\x2a\x86\x48\xce\x3d\x02\x01" . "\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07" );
            $point = "\x04" . $x . $y;
            $der = self::derSequence( $algorithm . "\x03" . self::derLength( strlen( $point ) + 1 ) . "\x00" . $point );
        }
        else
            return null;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $der ), 64, "\n" ) . "-----END PUBLIC KEY-----\n";
    }

    /**
     * An ECDSA signature as openssl makes it (DER: SEQUENCE of two INTEGERs) in the JWS form, r and s of $size bytes each.
     *
     * @param string $der
     * @param int $size
     * @return string
     * @throws RuntimeException
     */
    public static function derToRaw( $der, $size )
    {
        $offset = 0;
        if ( self::readByte( $der, $offset ) !== 0x30 )
            throw new RuntimeException( 'JWT: not an ECDSA signature' );
        self::readLength( $der, $offset );
        $raw = '';
        for ( $i = 0; $i < 2; $i++ )
        {
            if ( self::readByte( $der, $offset ) !== 0x02 )
                throw new RuntimeException( 'JWT: not an ECDSA signature' );
            $length = self::readLength( $der, $offset );
            $integer = ltrim( substr( $der, $offset, $length ), "\0" );
            $offset += $length;
            if ( strlen( $integer ) > $size )
                throw new RuntimeException( 'JWT: not an ECDSA signature' );
            $raw .= str_pad( $integer, $size, "\0", STR_PAD_LEFT );
        }
        return $raw;
    }

    /**
     * A JWS ECDSA signature (r and s, the same length) as the DER openssl verifies.
     *
     * @param string $raw
     * @return string
     */
    public static function rawToDer( $raw )
    {
        $half = (int)( strlen( $raw ) / 2 );
        return self::derSequence( self::derInteger( substr( $raw, 0, $half ) ) . self::derInteger( substr( $raw, $half ) ) );
    }

    /** JSON as the tokens carry it: no escaped slashes, UTF-8 as it is */
    public static function json( $value )
    {
        return (string)json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    }

    protected static function derInteger( $bytes )
    {
        $bytes = ltrim( (string)$bytes, "\0" );
        if ( $bytes === '' || ord( $bytes[0] ) > 0x7f )
            $bytes = "\0" . $bytes;
        return "\x02" . self::derLength( strlen( $bytes ) ) . $bytes;
    }

    protected static function derSequence( $content )
    {
        return "\x30" . self::derLength( strlen( $content ) ) . $content;
    }

    protected static function derLength( $length )
    {
        if ( $length < 0x80 )
            return chr( $length );
        $bytes = ltrim( pack( 'N', $length ), "\0" );
        return chr( 0x80 | strlen( $bytes ) ) . $bytes;
    }

    protected static function readByte( $data, &$offset )
    {
        if ( $offset >= strlen( $data ) )
            throw new RuntimeException( 'JWT: truncated signature' );
        return ord( $data[$offset++] );
    }

    protected static function readLength( $data, &$offset )
    {
        $length = self::readByte( $data, $offset );
        if ( $length < 0x80 )
            return $length;
        $count = $length & 0x7f;
        if ( $count < 1 || $count > 2 )
            throw new RuntimeException( 'JWT: unsupported length' );
        $length = 0;
        for ( $i = 0; $i < $count; $i++ )
            $length = ( $length << 8 ) | self::readByte( $data, $offset );
        return $length;
    }
}
