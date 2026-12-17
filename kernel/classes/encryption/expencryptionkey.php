<?php
/**
 * File containing the expEncryptionKey class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * One key of expEncryption, as a value: what it is (id, driver, kind, algorithm), whose it is (owner), whether new
 * values use it (status), its public part and where its secret part is (the name of a secret in expSecrets).
 *
 * The secret part is never an attribute, never serialized and never logged. It is in memory only while a key is
 * being made (generateKey() of a driver) or after the key store loaded it for an operation (secret()).
 *
 *   kind   secret  a symmetric key (XChaCha20-Poly1305): encrypts and decrypts
 *          box     a key pair for sealed boxes (X25519): anyone with the public part encrypts, the secret part decrypts
 *          sign    a signing key pair (Ed25519)
 *          public  the public part of somebody else's key (a user's OpenPGP/SSH/X.509 key): encrypt to it, verify with it
 *   status active (new values), retired (decrypts what it wrote, nothing new), revoked (nothing)
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionKey
{
    const KIND_SECRET = 'secret';
    const KIND_BOX = 'box';
    const KIND_SIGN = 'sign';
    const KIND_PUBLIC = 'public';

    const STATUS_ACTIVE = 'active';
    const STATUS_RETIRED = 'retired';
    const STATUS_REVOKED = 'revoked';

    /** @var string */
    public $id = '';
    /** @var string */
    public $driver = '';
    /** @var string */
    public $kind = self::KIND_SECRET;
    /** @var string */
    public $algorithm = '';
    /** @var string site, user:<id>, form:<id> */
    public $owner = 'site';
    /** @var string */
    public $status = self::STATUS_ACTIVE;
    /** @var string */
    public $label = '';
    /** @var string the public part (binary for sodium, armored text for the others) */
    public $publicKey = '';
    /** @var string the name of the secret part in expSecrets ('' for a public key) */
    public $secretName = '';
    /** @var string */
    public $fingerprint = '';
    /** @var int */
    public $created = 0;

    /** @var string|null the secret part, while it is in memory */
    private $secret = null;

    /** @var callable|null loads the secret part on first use: function ( expEncryptionKey $key ) : ?string */
    private $loader = null;

    /**
     * @param array $values id, driver, kind, algorithm, owner, status, label, public_key, secret_name, fingerprint, created
     */
    public function __construct( array $values = array() )
    {
        foreach ( array( 'id' => 'id', 'driver' => 'driver', 'kind' => 'kind', 'algorithm' => 'algorithm', 'owner' => 'owner',
                         'status' => 'status', 'label' => 'label', 'public_key' => 'publicKey', 'secret_name' => 'secretName',
                         'fingerprint' => 'fingerprint' ) as $from => $to )
        {
            if ( isset( $values[$from] ) )
                $this->$to = (string)$values[$from];
        }
        if ( isset( $values['created'] ) )
            $this->created = (int)$values['created'];
    }

    /**
     * The secret part (loaded through the key store on first use), or null when there is none here.
     *
     * @return string|null
     */
    public function secret()
    {
        if ( $this->secret === null && $this->loader !== null )
        {
            $loader = $this->loader;
            $value = $loader( $this );
            $this->secret = is_string( $value ) && $value !== '' ? $value : null;
        }
        return $this->secret;
    }

    /** @return bool whether a secret part is in memory or can be loaded */
    public function hasSecret()
    {
        return $this->secret !== null || ( $this->loader !== null && $this->secretName !== '' );
    }

    /**
     * Puts the secret part in memory (a driver making a key, the key store loading one).
     *
     * @param string|null $secret
     */
    public function setSecret( $secret )
    {
        $this->forgetSecret();
        $this->secret = $secret === null ? null : (string)$secret;
    }

    /**
     * @param callable|null $loader
     */
    public function setSecretLoader( $loader )
    {
        $this->loader = $loader;
    }

    /** Wipes the secret part from memory (it is loaded again when needed). */
    public function forgetSecret()
    {
        if ( $this->secret !== null && function_exists( 'sodium_memzero' ) )
        {
            try
            {
                sodium_memzero( $this->secret );
            }
            catch ( Throwable $e )
            {
            }
        }
        $this->secret = null;
    }

    /** @return bool whether new values may use it */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** @return bool whether it may decrypt (active or retired) */
    public function canDecrypt()
    {
        return $this->status !== self::STATUS_REVOKED;
    }

    /** @return array the key without its secret part (for listings, JSON and the audit) */
    public function describe()
    {
        return array( 'id' => $this->id, 'driver' => $this->driver, 'kind' => $this->kind, 'algorithm' => $this->algorithm,
                      'owner' => $this->owner, 'status' => $this->status, 'label' => $this->label, 'fingerprint' => $this->fingerprint,
                      'has_secret' => $this->secretName !== '', 'created' => $this->created );
    }

    public function __debugInfo()
    {
        return $this->describe();
    }

    public function __serialize(): array
    {
        return $this->describe() + array( 'public_key' => base64_encode( $this->publicKey ), 'secret_name' => $this->secretName );
    }

    public function __unserialize( array $data ): void
    {
        $data['public_key'] = isset( $data['public_key'] ) ? (string)base64_decode( (string)$data['public_key'] ) : '';
        $this->__construct( $data );
    }

    public function __destruct()
    {
        $this->forgetSecret();
    }
}

?>
