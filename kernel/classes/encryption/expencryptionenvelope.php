<?php
/**
 * File containing the expEncryptionEnvelope class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The stored form of an encrypted value: self-describing ASCII text that fits every engine's text column and
 * survives XML and JSON export unchanged.
 *
 *   $expenc$1$<driver>$<algorithm>$<key id>$<context>$<flags>$<payload>
 *
 *   1           the format version
 *   driver      [a-z0-9_]{1,32}          the driver that wrote it (sodium, openpgp, ssh, x509 ...)
 *   algorithm   [a-z0-9_.-]{1,48}        xchacha20poly1305, sealedbox-x25519 ...
 *   key id      [A-Za-z0-9_.:*-]{1,64}   the key the payload was made for (* = several, named in the payload)
 *   context     [A-Za-z0-9_.:-]{0,64}    what the value belongs to (cca:<class attribute id>, ica:<id>, mail ...)
 *   flags       [a-z,]{0,16}             z = deflated before encryption
 *   payload     base64url without padding, the driver's bytes
 *
 * The header (everything before the payload) is the associated data of the encryption: a changed driver, key id or
 * context makes the payload undecryptable. A value that does not start with PREFIX is plain text, which is the one
 * test the hot path makes (looksLike()).
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionEnvelope
{
    const PREFIX = '$expenc$';
    const VERSION = 1;
    const PATTERN = '/^\$expenc\$([0-9]{1,3})\$([a-z0-9_]{1,32})\$([a-z0-9_.-]{1,48})\$([A-Za-z0-9_.:*-]{1,64})\$([A-Za-z0-9_.:-]{0,64})\$([a-z,]{0,16})\$([A-Za-z0-9_-]*)$/';

    /** @var int */
    public $version = self::VERSION;
    /** @var string */
    public $driver = '';
    /** @var string */
    public $algorithm = '';
    /** @var string */
    public $keyID = '';
    /** @var string */
    public $context = '';
    /** @var string[] */
    public $flags = array();
    /** @var string the driver's bytes (binary) */
    public $payload = '';

    /**
     * @param string $driver
     * @param string $algorithm
     * @param string $keyID
     * @param string $context
     * @param string[] $flags
     * @param string $payload
     */
    public function __construct( $driver = '', $algorithm = '', $keyID = '', $context = '', array $flags = array(), $payload = '' )
    {
        $this->driver = (string)$driver;
        $this->algorithm = (string)$algorithm;
        $this->keyID = (string)$keyID;
        $this->context = (string)$context;
        $this->flags = array_values( array_unique( array_map( 'strval', $flags ) ) );
        $this->payload = (string)$payload;
    }

    /**
     * Whether a stored value is an envelope (by its prefix only: the cheap test of every read).
     *
     * @param mixed $value
     * @return bool
     */
    public static function looksLike( $value )
    {
        return is_string( $value ) && strncmp( $value, self::PREFIX, 8 ) === 0;
    }

    /**
     * Whether a field of the header is valid.
     *
     * @param string $field driver, algorithm, key, context, flag
     * @param string $value
     * @return bool
     */
    public static function validField( $field, $value )
    {
        $patterns = array( 'driver' => '/^[a-z0-9_]{1,32}$/', 'algorithm' => '/^[a-z0-9_.-]{1,48}$/', 'key' => '/^[A-Za-z0-9_.:*-]{1,64}$/',
                           'context' => '/^[A-Za-z0-9_.:-]{0,64}$/', 'flag' => '/^[a-z]$/' );
        return isset( $patterns[$field] ) && is_string( $value ) && preg_match( $patterns[$field], $value ) === 1;
    }

    /**
     * The header: the associated data of the encryption.
     *
     * @return string
     * @throws InvalidArgumentException when a field is not valid
     */
    public function header()
    {
        foreach ( array( 'driver' => $this->driver, 'algorithm' => $this->algorithm, 'key' => $this->keyID, 'context' => $this->context ) as $field => $value )
        {
            if ( !self::validField( $field, $value ) )
                throw new InvalidArgumentException( "expEncryptionEnvelope: the $field is not valid" );
        }
        foreach ( $this->flags as $flag )
        {
            if ( !self::validField( 'flag', $flag ) )
                throw new InvalidArgumentException( 'expEncryptionEnvelope: a flag is not valid' );
        }
        return self::PREFIX . (int)$this->version . '$' . $this->driver . '$' . $this->algorithm . '$' . $this->keyID . '$' .
               $this->context . '$' . implode( ',', $this->flags ) . '$';
    }

    /** @return string the stored text */
    public function toString()
    {
        return $this->header() . self::base64UrlEncode( $this->payload );
    }

    /**
     * @param string $flag
     * @return bool
     */
    public function hasFlag( $flag )
    {
        return in_array( (string)$flag, $this->flags, true );
    }

    /**
     * Reads a stored text; null when it is not a valid envelope of a version this kernel reads.
     *
     * @param mixed $text
     * @return expEncryptionEnvelope|null
     */
    public static function parse( $text )
    {
        if ( !self::looksLike( $text ) || preg_match( self::PATTERN, $text, $m ) !== 1 )
            return null;
        if ( (int)$m[1] !== self::VERSION )
            return null;
        $payload = self::base64UrlDecode( $m[7] );
        if ( $payload === null )
            return null;
        $envelope = new self( $m[2], $m[3], $m[4], $m[5], $m[6] === '' ? array() : explode( ',', $m[6] ), $payload );
        $envelope->version = (int)$m[1];
        return $envelope;
    }

    /**
     * The header fields of a stored text without decoding the payload (for listings and the re-encryption job).
     *
     * @param mixed $text
     * @return array|null driver, algorithm, key, context, flags, version
     */
    public static function describe( $text )
    {
        if ( !self::looksLike( $text ) || preg_match( self::PATTERN, $text, $m ) !== 1 )
            return null;
        return array( 'version' => (int)$m[1], 'driver' => $m[2], 'algorithm' => $m[3], 'key' => $m[4], 'context' => $m[5],
                      'flags' => $m[6] === '' ? array() : explode( ',', $m[6] ) );
    }

    /**
     * @param string $bytes
     * @return string
     */
    public static function base64UrlEncode( $bytes )
    {
        return rtrim( strtr( base64_encode( (string)$bytes ), '+/', '-_' ), '=' );
    }

    /**
     * @param string $text
     * @return string|null
     */
    public static function base64UrlDecode( $text )
    {
        $text = (string)$text;
        if ( preg_match( '/^[A-Za-z0-9_-]*$/', $text ) !== 1 || strlen( $text ) % 4 === 1 )
            return null;
        $decoded = base64_decode( strtr( $text, '-_', '+/' ) . str_repeat( '=', ( 4 - strlen( $text ) % 4 ) % 4 ), true );
        return $decoded === false ? null : $decoded;
    }
}

?>
