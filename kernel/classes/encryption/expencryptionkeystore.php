<?php
/**
 * File containing the expEncryptionKeyStore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The keys of expEncryption:
 *
 *   - what a key is and its public part: the table exp_encryption_key (expEncryptionKeyRecord);
 *   - its secret part: the kernel's secret store (expSecrets, scope "encryption", name encryption.key.<key id>),
 *     encrypted there with the store's key, which every node holds (EXP_SECRET_KEY or the key file, synced like every
 *     other secret) and the database does not: a database dump alone decrypts nothing;
 *   - the keyring directory outside the web root for the drivers that need one (GnuPG's home), encryption.ini
 *     [KeySettings] KeyringDirectory;
 *   - an external KMS/HSM through expEncryptionKmsProvider (later drivers).
 *
 * A store in memory (memory()) holds keys and their secret parts in this process only: for tests and for tools that
 * bring their own keys.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionKeyStore
{
    const SECRET_SCOPE = 'encryption';
    const SECRET_PREFIX = 'encryption.key.';

    /** @var bool */
    protected $inMemory = false;

    /** @var expEncryptionKey[] id => key, for a store in memory and as the request's cache of a database store */
    protected $keys = array();

    /** @var bool whether $keys holds every key of the table */
    protected $loaded = false;

    /**
     * A store kept in this process only.
     *
     * @param expEncryptionKey[] $keys
     * @return expEncryptionKeyStore
     */
    public static function memory( array $keys = array() )
    {
        $store = new self();
        $store->inMemory = true;
        $store->loaded = true;
        foreach ( $keys as $key )
            $store->keys[$key->id] = $key;
        return $store;
    }

    /** @return bool whether this store lives in memory only */
    public function isMemory()
    {
        return $this->inMemory;
    }

    /**
     * Whether keys can be kept: the table exists and the secret store works (or the store is in memory).
     *
     * @param bool $fresh
     * @return bool
     */
    public function installed( $fresh = false )
    {
        if ( $this->inMemory )
            return true;
        try
        {
            return expKernelTableSchema::exists( expEncryptionKeyRecord::TABLE, null, $fresh ) === true && expSecrets::installed( $fresh );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * Every key, oldest first.
     *
     * @return expEncryptionKey[] id => key
     */
    public function all()
    {
        if ( !$this->loaded )
        {
            $this->loaded = true;
            if ( $this->installed() )
            {
                foreach ( expEncryptionKeyRecord::fetchList() as $row )
                {
                    $key = $row->toKey();
                    if ( !isset( $this->keys[$key->id] ) )
                        $this->keys[$key->id] = $this->withLoader( $key );
                }
            }
        }
        return $this->keys;
    }

    /**
     * @param string $id
     * @return expEncryptionKey|null
     */
    public function get( $id )
    {
        $id = (string)$id;
        if ( isset( $this->keys[$id] ) )
            return $this->keys[$id];
        if ( $this->inMemory || $this->loaded || !$this->installed() )
            return null;
        $row = expEncryptionKeyRecord::fetchByKeyID( $id );
        if ( !$row instanceof expEncryptionKeyRecord )
            return null;
        return $this->keys[$id] = $this->withLoader( $row->toKey() );
    }

    /**
     * The newest active key of a driver, kind and owner.
     *
     * @param string $driver
     * @param string $kind
     * @param string $owner
     * @return expEncryptionKey|null
     */
    public function active( $driver, $kind = expEncryptionKey::KIND_SECRET, $owner = 'site' )
    {
        $found = null;
        foreach ( $this->all() as $key )
        {
            if ( $key->driver === $driver && $key->kind === $kind && $key->owner === $owner && $key->isActive() )
            {
                if ( $found === null || $key->created >= $found->created )
                    $found = $key;
            }
        }
        return $found;
    }

    /**
     * Keeps a key: its secret part into the secret store (when it has one in memory), the rest into the table.
     *
     * @param expEncryptionKey $key
     * @return bool
     */
    public function add( expEncryptionKey $key )
    {
        if ( !expEncryptionEnvelope::validField( 'key', $key->id ) || strpos( $key->id, '*' ) !== false )
            return false;
        if ( $this->inMemory )
        {
            $this->keys[$key->id] = $key;
            if ( $key->secret() !== null )
                $this->escrow( $key, (string)$key->secret() );
            return true;
        }
        if ( !$this->installed() )
            return false;
        $secret = $key->secret();
        if ( $secret !== null )
        {
            $name = self::SECRET_PREFIX . $key->id;
            $description = 'expEncryption ' . $key->driver . ' ' . $key->kind . ' key ' . $key->id . ( $key->label !== '' ? ' (' . $key->label . ')' : '' );
            // with a KMS/HSM ([KeySettings] KmsProvider) only its wrapped form is kept
            $kms = self::kms();
            $stored = $kms !== null ? 'kms:' . $kms->name() . ':' . $kms->wrap( $secret, $key->id ) : base64_encode( $secret );
            if ( !expSecrets::set( $name, $stored, self::SECRET_SCOPE, $description ) )
                return false;
            $key->secretName = $name;
            $this->escrow( $key, $secret );
        }
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $row = expEncryptionKeyRecord::fromKey( $key, expEncryptionKeyRecord::fetchByKeyID( $key->id ) );
            $row->store();
        }
        catch ( Throwable $e )
        {
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        $this->keys[$key->id] = $this->withLoader( $key );
        return true;
    }

    /**
     * Changes the status of a key (active, retired, revoked).
     *
     * @param string $id
     * @param string $status
     * @return bool
     */
    public function setStatus( $id, $status )
    {
        if ( !in_array( $status, array( expEncryptionKey::STATUS_ACTIVE, expEncryptionKey::STATUS_RETIRED, expEncryptionKey::STATUS_REVOKED ), true ) )
            return false;
        $key = $this->get( $id );
        if ( $key === null )
            return false;
        $key->status = $status;
        if ( $this->inMemory )
            return true;
        $row = expEncryptionKeyRecord::fetchByKeyID( $key->id );
        if ( !$row instanceof expEncryptionKeyRecord )
            return false;
        $row->setAttribute( 'status', $status );
        $row->setAttribute( 'modified', time() );
        $row->store();
        return true;
    }

    /** Forgets the keys read in this request (and wipes their secret parts from memory). */
    public function reset()
    {
        if ( $this->inMemory )
            return;
        foreach ( $this->keys as $key )
            $key->forgetSecret();
        $this->keys = array();
        $this->loaded = false;
    }

    /**
     * A stored secret part: base64, or "kms:<provider>:<wrapped>" unwrapped by the KMS/HSM.
     *
     * @param string|null $value
     * @param string $keyID
     * @return string|null
     */
    public static function readSecret( $value, $keyID )
    {
        if ( $value === null )
            return null;
        if ( strncmp( $value, 'kms:', 4 ) === 0 )
        {
            $parts = explode( ':', $value, 3 );
            $kms = self::kms();
            if ( count( $parts ) !== 3 || $kms === null || $kms->name() !== $parts[1] )
                return null;
            return $kms->unwrap( $parts[2], $keyID );
        }
        // a key wrapped by another key of the system (an order's data key under its shop key): an envelope of key:<id>
        if ( strncmp( $value, 'wrapped:', 8 ) === 0 )
        {
            $envelope = substr( $value, 8 );
            $inner = expEncryptionAccess::asSystem( function () use ( $envelope, $keyID ) {
                return expEncryption::instance()->decrypt( $envelope, array( 'context' => 'key:' . $keyID ) );
            } );
            $decoded = $inner === null ? false : base64_decode( $inner, true );
            return $decoded === false ? null : $decoded;
        }
        $decoded = base64_decode( $value, true );
        return $decoded === false ? null : $decoded;
    }

    /**
     * Keeps a key whose secret part is wrapped by another key of the system (an envelope of the context key:<id>
     * under $wrapKey), so it is read only through that key, and can be destroyed on its own (shred()).
     *
     * @param expEncryptionKey $key with its secret part in memory
     * @param expEncryptionKey $wrapKey
     * @return bool
     */
    public function addWrapped( expEncryptionKey $key, expEncryptionKey $wrapKey )
    {
        $secret = $key->secret();
        if ( $secret === null || !expEncryptionEnvelope::validField( 'key', $key->id ) )
            return false;
        $wrapped = 'wrapped:' . expEncryption::instance()->encrypt( base64_encode( $secret ), array( 'key' => $wrapKey, 'context' => 'key:' . $key->id ) );
        if ( $this->inMemory )
        {
            $this->keys[$key->id] = $key;
            $this->wrappedForTest[$key->id] = $wrapped;
            return true;
        }
        if ( !$this->installed() )
            return false;
        $name = self::SECRET_PREFIX . $key->id;
        if ( !expSecrets::set( $name, $wrapped, self::SECRET_SCOPE, 'expEncryption ' . $key->kind . ' key ' . $key->id . ' wrapped by ' . $wrapKey->id ) )
            return false;
        $key->secretName = $name;
        $row = expEncryptionKeyRecord::fromKey( $key, expEncryptionKeyRecord::fetchByKeyID( $key->id ) );
        $row->store();
        $this->keys[$key->id] = $this->withLoader( $key );
        return true;
    }

    /** @var array key id => wrapped secret, of a store in memory */
    protected $wrappedForTest = array();

    /**
     * Destroys the secret part of a key (crypto-shredding): every value encrypted with it can no longer be read here.
     * The key stays listed, revoked.
     *
     * @param string $id
     * @return bool
     */
    public function shred( $id )
    {
        $key = $this->get( $id );
        if ( $key === null )
            return false;
        if ( !$this->inMemory && $key->secretName !== '' )
            expSecrets::remove( $key->secretName );
        unset( $this->wrappedForTest[$id] );
        $key->setSecretLoader( null );
        $key->forgetSecret();
        $this->setStatus( $id, expEncryptionKey::STATUS_REVOKED );
        expEncryptionAudit::record( 'key.shred', array( 'key' => (string)$id, 'driver' => $key->driver ) );
        return true;
    }

    /** @var expEncryptionKmsProvider|false|null the provider of this process (false: none) */
    protected static $kms = null;

    /**
     * The KMS/HSM of encryption.ini [KeySettings] KmsProvider (a class implementing expEncryptionKmsProvider), or null.
     *
     * @return expEncryptionKmsProvider|null
     */
    public static function kms()
    {
        if ( self::$kms === null )
        {
            self::$kms = false;
            $class = trim( (string)expEncryption::setting( 'KeySettings', 'KmsProvider', '' ) );
            if ( $class !== '' && class_exists( $class ) )
            {
                $provider = new $class();
                if ( $provider instanceof expEncryptionKmsProvider )
                    self::$kms = $provider;
            }
        }
        return self::$kms === false ? null : self::$kms;
    }

    /**
     * Uses this provider (tests), or forgets it (null).
     *
     * @param expEncryptionKmsProvider|null $provider
     */
    public static function setKms( ?expEncryptionKmsProvider $provider = null )
    {
        self::$kms = $provider === null ? null : $provider;
    }

    /**
     * Keeps a copy of a secret part sealed to the recovery key ([KeySettings] RecoveryKey: the id of a sodium key pair
     * or public key whose secret part is kept offline), so the key can be recovered when the secret store key is lost.
     * Off by default.
     *
     * @param expEncryptionKey $key
     * @param string $secret
     * @return bool whether a copy was made
     */
    public function escrow( expEncryptionKey $key, $secret )
    {
        $recoveryID = trim( (string)expEncryption::setting( 'KeySettings', 'RecoveryKey', '' ) );
        if ( $recoveryID === '' || $recoveryID === $key->id || !function_exists( 'sodium_crypto_box_seal' ) )
            return false;
        $recovery = $this->get( $recoveryID );
        if ( $recovery === null || $recovery->driver !== 'sodium' || strlen( $recovery->publicKey ) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES )
            return false;
        $sealed = base64_encode( sodium_crypto_box_seal( 'expEncryption escrow|' . $key->id . '|' . $secret, $recovery->publicKey ) );
        if ( $this->inMemory )
        {
            $this->escrowed[$key->id] = $sealed;
            return true;
        }
        $ok = expSecrets::set( 'encryption.escrow.' . $key->id, $sealed, self::SECRET_SCOPE, 'expEncryption recovery copy of ' . $key->id . ' (sealed to ' . $recoveryID . ')' );
        if ( $ok )
            expEncryptionAudit::record( 'key.escrow', array( 'key' => $key->id, 'details' => array( 'recovery' => $recoveryID ) ) );
        return $ok;
    }

    /** @var array key id => sealed copy, of a store in memory */
    protected $escrowed = array();

    /**
     * Recovers the secret part of a key from its escrow copy with the recovery key pair, and keeps it again.
     *
     * @param string $keyID
     * @param string $recoveryKeyPair the 64 bytes of the recovery key pair (secret . public)
     * @return bool
     */
    public function recover( $keyID, $recoveryKeyPair )
    {
        $key = $this->get( $keyID );
        $sealed = $this->inMemory ? ( $this->escrowed[$keyID] ?? null ) : expSecrets::get( 'encryption.escrow.' . $keyID );
        if ( $key === null || $sealed === null || strlen( (string)$recoveryKeyPair ) !== SODIUM_CRYPTO_BOX_KEYPAIRBYTES )
            return false;
        $opened = @sodium_crypto_box_seal_open( (string)base64_decode( $sealed ), (string)$recoveryKeyPair );
        $prefix = 'expEncryption escrow|' . $keyID . '|';
        if ( !is_string( $opened ) || strncmp( $opened, $prefix, strlen( $prefix ) ) !== 0 )
            return false;
        $key->setSecret( substr( $opened, strlen( $prefix ) ) );
        $ok = $this->inMemory ? true : $this->add( $key );
        expEncryptionAudit::record( 'key.recover', array( 'result' => $ok ? 'ok' : 'failed', 'key' => $keyID ) );
        return $ok;
    }

    /**
     * The keyring directory of the drivers that keep files (GnuPG), absolute, outside the web root.
     *
     * @return string
     */
    public static function keyringDirectory()
    {
        $dir = 'var/encryption/keyring';
        try
        {
            $ini = eZINI::instance( 'encryption.ini' );
            if ( $ini->hasVariable( 'KeySettings', 'KeyringDirectory' ) && trim( (string)$ini->variable( 'KeySettings', 'KeyringDirectory' ) ) !== '' )
                $dir = trim( (string)$ini->variable( 'KeySettings', 'KeyringDirectory' ) );
        }
        catch ( Throwable $e )
        {
        }
        if ( !eZDir::isAbsolutePath( $dir ) )
            $dir = rtrim( eZSys::rootDir(), '/' ) . '/' . $dir;
        return $dir;
    }

    /**
     * @param expEncryptionKey $key
     * @return expEncryptionKey
     */
    protected function withLoader( expEncryptionKey $key )
    {
        if ( $key->secretName !== '' )
        {
            $key->setSecretLoader( function ( expEncryptionKey $key ) {
                return self::readSecret( expSecrets::get( $key->secretName ), $key->id );
            } );
        }
        return $key;
    }
}

?>
